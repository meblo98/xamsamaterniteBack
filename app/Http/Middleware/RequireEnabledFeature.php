<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireEnabledFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(config('features.'.$feature, false), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}
