<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Quên mật khẩu');
    }

    public function test_reset_code_can_be_requested(): void
    {
        Mail::fake();

        $this->createUser([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
        ]);

        $response = $this->post('/forgot-password', [
            'email' => 'test@example.com',
        ]);

        $response->assertRedirect('/reset-password?email=test%40example.com');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'test@example.com',
        ]);

        $tokenRecord = DB::table('password_reset_tokens')->where('email', 'test@example.com')->first();
        $this->assertNotNull($tokenRecord);
        $this->assertTrue(Hash::check($tokenRecord->token, $tokenRecord->token) === false);

        // Cooldown prevents rapid duplicate requests (uniformly for any email)
        $cooldownResponse = $this->post('/forgot-password', [
            'email' => 'test@example.com',
        ]);
        $cooldownResponse->assertSessionHas('error');
    }

    public function test_password_can_be_reset_with_valid_otp_and_revokes_api_token(): void
    {
        $otp = '123456';

        $user = $this->createUser([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => 'customer',
        ]);
        $user->issueApiToken();

        DB::table('password_reset_tokens')->insert([
            'email' => 'test@example.com',
            'token' => Hash::make($otp),
            'attempts' => 0,
            'created_at' => now(),
        ]);

        $response = $this->post('/reset-password', [
            'email' => 'test@example.com',
            'code' => $otp,
            'password' => 'NewSecure123',
            'password_confirmation' => 'NewSecure123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NewSecure123', $user->password));
        $this->assertNull($user->api_token);

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'test@example.com',
        ]);
    }

    public function test_password_cannot_be_reset_with_invalid_or_expired_otp(): void
    {
        $user = $this->createUser([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => 'customer',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => 'test@example.com',
            'token' => Hash::make('123456'),
            'attempts' => 0,
            'created_at' => now(),
        ]);

        $response = $this->post('/reset-password', [
            'email' => 'test@example.com',
            'code' => '000000',
            'password' => 'NewSecure123',
            'password_confirmation' => 'NewSecure123',
        ]);

        $response->assertSessionHasErrors(['code']);

        $record = DB::table('password_reset_tokens')->where('email', 'test@example.com')->first();
        $this->assertEquals(1, (int) $record->attempts);

        // Expired OTP is removed and rejected
        DB::table('password_reset_tokens')->where('email', 'test@example.com')->update([
            'created_at' => now()->subMinutes(20),
        ]);

        $expiredResp = $this->post('/reset-password', [
            'email' => 'test@example.com',
            'code' => '123456',
            'password' => 'NewSecure123',
            'password_confirmation' => 'NewSecure123',
        ]);
        $expiredResp->assertSessionHasErrors(['code']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'test@example.com']);

        $user->refresh();
        $this->assertFalse(Hash::check('NewSecure123', $user->password));
    }
}
