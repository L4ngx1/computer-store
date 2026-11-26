<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiEmailVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng xác minh địa chỉ email trước khi thực hiện thao tác này.',
            ], 403);
        }

        return $next($request);
    }
}
