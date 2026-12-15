<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Support\Facades\Route;

// Registrasi publik sengaja tidak tersedia: akun Sales dibuat oleh Admin (Slide 2).
Route::middleware(['guest', SecurityHeaders::class])->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::put('password', [AuthenticatedSessionController::class, 'updatePassword'])
    ->middleware(['auth', EnsureAccountIsActive::class, 'throttle:crm-actions'])
    ->name('password.update');

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
