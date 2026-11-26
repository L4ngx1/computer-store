<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $hashed = User::hashApiToken($token);

        $user = User::query()
            ->where('api_token', $hashed)
            ->first();

        if (! $user || ! hash_equals((string) $user->api_token, $hashed)) {
            return response()->json(['message' => 'Invalid API token.'], 401);
        }

        if ($user->is_locked) {
            return response()->json(['message' => 'Tài khoản của bạn đã bị khóa.'], 403);
        }

        if ($user->api_token_expires_at && $user->api_token_expires_at->isPast()) {
            return response()->json(['message' => 'API token has expired.'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
