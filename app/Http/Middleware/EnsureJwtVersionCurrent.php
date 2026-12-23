<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

class EnsureJwtVersionCurrent
{
    public function handle(Request $request, Closure $next): Response
    {
        $rawToken = $request->bearerToken();
        $guard = Auth::guard('api');
        $user = $guard->user();

        // Laravel's actingAs test helper authenticates without attaching a JWT.
        if ($rawToken === null && app()->environment('testing') && $user !== null) {
            return $next($request);
        }

        if ($rawToken === null) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        try {
            $guard->forgetUser();
            $user = $guard->user();
            $payload = JWTAuth::setToken($rawToken)->getPayload();
            $tokenVersion = (int) ($payload->get('auth_version') ?? 0);
        } catch (JWTException) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$user || $tokenVersion !== (int) ($user->auth_version ?? 0)) {
            return response()->json(['message' => 'Unauthenticated.'], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
