<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->status->isActive()) {
            abort(403, 'This account is not active.');
        }

        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken && ! $user->sessions()->whereKey($token->getKey())->where('expires_at', '>', now())->exists()) {
            abort(401, 'This API session is no longer active.');
        }

        return $next($request);
    }
}
