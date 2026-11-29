<?php

namespace App\Http\Middleware;

use App\Support\IntegrationResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Kahit may token pa, bawal na kapag naging false ang can_login (F1). */
class EnsureCanLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->can_login) {
            $request->user()->tokens()->delete();

            return IntegrationResponse::error('Hindi na aktibo ang account na ito', [], 401);
        }

        return $next($request);
    }
}
