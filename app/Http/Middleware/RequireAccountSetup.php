<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAccountSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) return $next($request);

        $routeName = (string) $request->route()?->getName();
        $allowedDuringSetup = [
            'verification.notice',
            'verification.verify',
            'verification.send',
            'password.force',
            'password.force.update',
            'logout',
        ];

        if (in_array($routeName, $allowedDuringSetup, true)) return $next($request);

        if ($user->must_change_password) {
            return redirect()->route('password.force');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
