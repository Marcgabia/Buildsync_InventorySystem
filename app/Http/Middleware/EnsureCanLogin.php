<?php

namespace App\Http\Middleware;

use App\Support\IntegrationResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Blocks existing tokens as soon as can_login becomes false (F1). */
class EnsureCanLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->can_login) {
            $request->user()->tokens()->delete();

            return IntegrationResponse::error('This account is no longer active', [], 401);
        }

        return $next($request);
    }
}
