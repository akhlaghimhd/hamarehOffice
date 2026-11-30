<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $normalizedEmail = mb_strtolower(trim($credentials['email']));
        if (! Auth::attempt([
            'email' => $normalizedEmail,
            'password' => $credentials['password'],
            'status' => 'active',
        ], $request->boolean('remember'))) {
            $failedUser = User::where('email', $normalizedEmail)->first();
            LoginHistory::create(['user_id' => $failedUser?->id, 'email' => $normalizedEmail, 'status' => 'failed', 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 2000), 'attempted_at' => now()]);
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();
        $user = $request->user();
        LoginHistory::create(['user_id' => $user->id, 'email' => $user->email, 'status' => 'success', 'session_hash' => hash('sha256', $request->session()->getId()), 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 2000), 'attempted_at' => now()]);
        AuditLogger::record($user, 'auth.login', 'user', $user->id, 'ورود موفق به سامانه ثبت شد.');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $sessionHash = hash('sha256', $request->session()->getId());
        LoginHistory::where('session_hash', $sessionHash)->whereNull('logged_out_at')->update(['logged_out_at' => now()]);
        if ($user) AuditLogger::record($user, 'auth.logout', 'user', $user->id, 'خروج از سامانه ثبت شد.');
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
