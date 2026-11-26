<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dịch vụ đặt lại mật khẩu bằng mã OTP 6 chữ số gửi qua Brevo.
 */
class PasswordResetService
{
    private const OTP_TTL_MINUTES = 15;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    private const GENERIC_SENT_MESSAGE = 'Nếu email của bạn tồn tại trong hệ thống, mã OTP gồm 6 chữ số đã được gửi đến email của bạn.';

    public function __construct(private BrevoMailService $mailer)
    {
    }

    /**
     * Tạo và gửi mã OTP đến email. Luôn trả về thông báo chung chung để chống dò email.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendOtp(string $email): array
    {
        $email = strtolower(trim($email));
        $cooldownKey = 'otp_cooldown:' . sha1($email);

        $cooldownUntil = Cache::get($cooldownKey);
        if ($cooldownUntil && $cooldownUntil > now()->timestamp) {
            $remaining = $cooldownUntil - now()->timestamp;

            return [
                'ok' => false,
                'message' => 'Vui lòng đợi ' . (int) $remaining . ' giây trước khi yêu cầu mã OTP mới.',
            ];
        }

        Cache::put($cooldownKey, now()->timestamp + self::RESEND_COOLDOWN_SECONDS, self::RESEND_COOLDOWN_SECONDS);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || $user->is_locked) {
            return [
                'ok' => true,
                'message' => self::GENERIC_SENT_MESSAGE,
            ];
        }

        $otp = $this->generateOtp();

        $sent = $this->mailer->sendHtml(
            $user->email,
            $user->name,
            'Mã xác nhận OTP đặt lại mật khẩu - Computer Store',
            view('emails.otp-reset-password', [
                'otp' => $otp,
                'expiresMinutes' => self::OTP_TTL_MINUTES,
                'userName' => $user->name,
            ])->render()
        );

        if (! $sent) {
            Cache::forget($cooldownKey);

            return [
                'ok' => false,
                'message' => 'Không thể gửi email lúc này. Vui lòng thử lại sau ít phút.',
            ];
        }

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'attempts' => 0,
                'created_at' => now(),
            ]
        );

        return [
            'ok' => true,
            'message' => self::GENERIC_SENT_MESSAGE,
        ];
    }

    /**
     * Kiểm tra OTP người dùng nhập (trong transaction có lockForUpdate).
     *
     * @return array{ok: bool, message: string}
     */
    public function verifyOtp(string $email, string $otp): array
    {
        $email = strtolower(trim($email));

        return DB::transaction(fn () => $this->verifyOtpLocked($email, $otp));
    }

    /**
     * Đặt lại mật khẩu sau khi OTP hợp lệ. OTP bị vô hiệu sau khi thành công.
     *
     * @return array{ok: bool, message: string}
     */
    public function resetPassword(string $email, string $otp, string $newPassword): array
    {
        $email = strtolower(trim($email));

        return DB::transaction(function () use ($email, $otp, $newPassword) {
            $verification = $this->verifyOtpLocked($email, $otp);

            if (! $verification['ok']) {
                return $verification;
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();

            if (! $user || $user->is_locked) {
                return ['ok' => false, 'message' => 'Mã xác nhận OTP không đúng hoặc đã hết hạn.'];
            }

            $user->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
                'api_token' => null,
                'api_token_expires_at' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return ['ok' => true, 'message' => 'Mật khẩu đã đặt lại thành công! Bạn có thể đăng nhập bằng mật khẩu mới.'];
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function verifyOtpLocked(string $email, string $otp): array
    {
        $record = DB::table('password_reset_tokens')->where('email', $email)->lockForUpdate()->first();

        if (! $record || ! $record->created_at) {
            return ['ok' => false, 'message' => 'Mã xác nhận OTP không đúng hoặc đã hết hạn.'];
        }

        if ((int) $record->attempts >= self::MAX_ATTEMPTS) {
            return ['ok' => false, 'message' => 'Bạn đã nhập sai quá nhiều lần. Vui lòng yêu cầu mã OTP mới.'];
        }

        if (Carbon::parse($record->created_at)->addMinutes(self::OTP_TTL_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return ['ok' => false, 'message' => 'Mã xác nhận OTP đã hết hạn. Vui lòng yêu cầu mã mới.'];
        }

        if (! Hash::check($otp, $record->token)) {
            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->increment('attempts');

            $remaining = self::MAX_ATTEMPTS - ((int) $record->attempts + 1);

            return [
                'ok' => false,
                'message' => 'Mã xác nhận OTP không đúng.' . ($remaining > 0
                    ? ' Bạn còn ' . $remaining . ' lần thử.'
                    : ' Vui lòng yêu cầu mã OTP mới.'),
            ];
        }

        return ['ok' => true, 'message' => ''];
    }

    private function generateOtp(): string
    {
        return (string) random_int(100000, 999999);
    }
}
