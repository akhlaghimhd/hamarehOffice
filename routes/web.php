<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Audit\AuditLogController;
use App\Http\Controllers\Audit\LoginHistoryController;
use App\Http\Controllers\Agencies\AgencyController;
use App\Http\Controllers\Agencies\AgencyBusinessController;
use App\Http\Controllers\Roles\RoleManagementController;
use App\Http\Controllers\Permissions\PermissionPoolController;
use App\Http\Controllers\Users\UserCrudController;
use App\Http\Controllers\Users\UserIndexController;
use App\Http\Controllers\Users\UserExportController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

Route::post('/email/verification-notification', function (Request $request) {
    $user = $request->user();
    if (! $user) {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = mb_strtolower(trim($data['email']));
        $user = User::query()->where('email', $email)->whereNull('email_verified_at')->first();
    }

    if ($user && ! $user->hasVerifiedEmail()) {
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            Log::warning('Activation email resend failed.', ['exception' => $exception->getMessage()]);
        }
    }

    return back()->with('status', 'اگر این ایمیل حساب تأییدنشده‌ای داشته باشد، لینک فعال‌سازی جدید ارسال می‌شود. صندوق ایمیل را بررسی کنید.');
})->middleware('throttle:3,1')->name('verification.send');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.store');
});

// Compatibility for activation links generated before the clean token URL was introduced.
Route::get('/email/verify/{id}/{hash}', function () {
    return Inertia::render('Auth/ActivateAccount', [
        'email' => null,
        'activationUrl' => null,
        'linkValid' => false,
        'message' => 'این لینک قدیمی است یا اعتبار آن پایان یافته است. ایمیل خود را وارد کنید تا لینک فعال‌سازی تازه‌ای دریافت کنید.',
    ]);
})->name('verification.verify');

Route::get('/activate/{token}', function (string $token) {
    $userId = Cache::get('account_activation:'.hash('sha256', $token));
    $user = $userId ? User::query()->find($userId) : null;
    $linkValid = $user && (! $user->hasVerifiedEmail() || $user->must_change_password);

    return Inertia::render('Auth/ActivateAccount', [
        'email' => $linkValid ? $user->email : null,
        'activationUrl' => $linkValid ? route('account.activate.complete', ['token' => $token]) : null,
        'linkValid' => (bool) $linkValid,
        'message' => $linkValid ? null : 'لینک فعال‌سازی نامعتبر یا منقضی شده است. ایمیل خود را وارد کنید تا لینک تازه‌ای ارسال شود.',
    ]);
})->middleware('throttle:10,1')->name('account.activate');

Route::post('/activate/{token}', function (Request $request, string $token) {
    $cacheKey = 'account_activation:'.hash('sha256', $token);
    $userId = Cache::get($cacheKey);
    abort_unless($userId, 403, 'لینک فعال‌سازی نامعتبر یا منقضی شده است.');

    $data = $request->validate([
        'password' => ['required', 'confirmed', PasswordRule::defaults()],
    ]);

    // Atomically claim the one-time token after validation, preventing concurrent replay.
    $claimedUserId = Cache::pull($cacheKey);
    abort_unless($claimedUserId && (string) $claimedUserId === (string) $userId, 403, 'لینک فعال‌سازی قبلاً استفاده شده یا اعتبار آن پایان یافته است.');

    $activatedUser = DB::transaction(function () use ($userId, $data) {
        $user = User::query()->lockForUpdate()->findOrFail($userId);
        $user->forceFill([
            'password' => Hash::make($data['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'must_change_password' => false,
        ])->save();

        return $user;
    });
    if ($activatedUser->status !== 'active') {
        return redirect()->route('login')->with('status', 'ایمیل و رمز عبور ثبت شد. حساب شما هنوز غیرفعال است؛ برای ورود با مدیر سامانه تماس بگیرید.');
    }

    Auth::login($activatedUser);
    $request->session()->regenerate();

    return redirect()->route('dashboard')->with('success', 'حساب هماره‌یار شما فعال شد. خوش آمدید!');
})->middleware('throttle:5,1')->name('account.activate.complete');

Route::middleware(['auth', 'account.setup'])->group(function () {
    Route::get('/email/verify', fn (Request $request) => Inertia::render('Auth/VerifyEmail', ['status' => $request->session()->get('status')]))->name('verification.notice');
    Route::get('/force-password', fn () => Inertia::render('Auth/ForcePassword'))->name('password.force');
    Route::post('/force-password', function (Request $request) {
        $request->validate([
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $request->user()->forceFill([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
        ])->save();
        return redirect()->route('dashboard')->with('success', 'رمز عبور شما با موفقیت تنظیم شد.');
    })->name('password.force.update');
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');

    Route::get('/dashboard', function () {
        $actor = request()->user();
        $usersQuery = DB::table('users')->whereNull('deleted_at');
        $rolesQuery = DB::table('roles')->whereNull('deleted_at');
        if ($actor->user_type !== 'admin') {
            if ($actor->agency_id !== null) {
                $usersQuery->where('agency_id', $actor->agency_id);
                $rolesQuery->where('scope', 'agency')->where('agency_id', $actor->agency_id);
            } else {
                $usersQuery->whereNull('agency_id');
                $rolesQuery->where('scope', 'company')->whereNull('agency_id');
            }
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'users' => $usersQuery->count(),
                'roles' => $rolesQuery->count(),
                'permissions' => DB::table('permissions')->count(),
            ],
            'authUser' => $actor->only('id', 'name', 'last_name', 'email', 'user_type'),
        ]);
    })->name('dashboard');

    Route::get('/users', UserIndexController::class)->name('users.index');
    Route::get('/users/create', [UserCrudController::class, 'create'])->name('users.create');
    Route::get('/users/export/excel', [UserExportController::class, 'excel'])->name('users.export.excel');
    Route::get('/users/export/pdf', [UserExportController::class, 'pdf'])->name('users.export.pdf');
    Route::post('/users', [UserCrudController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserCrudController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserCrudController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserCrudController::class, 'destroy'])->name('users.destroy');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/login-history', [LoginHistoryController::class, 'index'])->name('login-history.index');

    Route::get('/agencies', [AgencyController::class, 'index'])->name('agencies.index');
    Route::post('/agencies', [AgencyController::class, 'store'])->name('agencies.store');
    Route::put('/agencies/{agency}', [AgencyController::class, 'update'])->name('agencies.update');
    Route::post('/agencies/{agency}/contracts', [AgencyBusinessController::class, 'storeContract'])->name('agencies.contracts.store');
    Route::get('/agencies/{agency}/contracts/{contract}/file', [AgencyBusinessController::class, 'downloadContract'])->name('agencies.contracts.download');
    Route::post('/agencies/{agency}/financial-entries', [AgencyBusinessController::class, 'storeFinancialEntry'])->name('agencies.financial-entries.store');
    Route::post('/agencies/{agency}/financial-entries/{entry}/reverse', [AgencyBusinessController::class, 'reverseFinancialEntry'])->name('agencies.financial-entries.reverse');
    Route::post('/agencies/{agency}/activities', [AgencyBusinessController::class, 'storeActivity'])->name('agencies.activities.store');
    Route::put('/agencies/{agency}/activities/{activity}', [AgencyBusinessController::class, 'updateActivity'])->name('agencies.activities.update');
    Route::post('/agencies/{agency}/referrals', [AgencyBusinessController::class, 'storeReferral'])->name('agencies.referrals.store');
    Route::put('/agencies/{agency}/referrals/{referral}', [AgencyBusinessController::class, 'updateReferral'])->name('agencies.referrals.update');

    Route::get('/permissions', [PermissionPoolController::class, 'index'])->name('permissions.index');
    Route::put('/permissions/{permission}/note', [PermissionPoolController::class, 'updateNote'])->name('permissions.note');

    Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleManagementController::class, 'createForm'])->name('roles.create');
    Route::get('/roles/{role}/edit', [RoleManagementController::class, 'editForm'])->name('roles.edit.form');
    Route::post('/roles', [RoleManagementController::class, 'store'])->name('roles.store');
    Route::put('/roles/{role}/permissions', [RoleManagementController::class, 'updatePermissions'])->name('roles.permissions.update');
    Route::put('/roles/{role}', [RoleManagementController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleManagementController::class, 'destroy'])->name('roles.destroy');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
