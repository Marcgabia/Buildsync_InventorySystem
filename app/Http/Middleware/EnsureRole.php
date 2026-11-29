<?php

namespace App\Http\Middleware;

use App\Support\IntegrationResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Gamit: ->middleware('role:Admin,Manager') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user() || ! in_array($request->user()->role, $roles, true)) {
            return IntegrationResponse::error('Forbidden: kailangan ng role na '.implode(' o ', $roles), [], 403);
        }

        return $next($request);
    }
}
