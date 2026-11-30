<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()
                    ? $request->user()->only('id', 'name', 'last_name', 'email', 'user_type')
                    : null,
                'canViewAudit' => $request->user()?->user_type === 'admin' || $request->user()?->hasPermission('audit.view'),
                'canViewLoginHistory' => $request->user()?->user_type === 'admin' || $request->user()?->hasPermission('login_history.view'),
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
