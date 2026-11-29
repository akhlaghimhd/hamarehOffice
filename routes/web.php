<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard', [
            'stats' => [
                'users' => DB::table('users')->whereNull('deleted_at')->count(),
                'roles' => DB::table('roles')->whereNull('deleted_at')->count(),
                'permissions' => DB::table('permissions')->count(),
            ],
            'authUser' => request()->user()->only('id', 'name', 'last_name', 'email', 'user_type'),
        ]);
    })->name('dashboard');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
