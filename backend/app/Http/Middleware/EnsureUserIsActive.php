<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }

            throw new ApiException(401, 'UNAUTHENTICATED', __('api.auth.unauthenticated'));
        }

        return $next($request);
    }
}
