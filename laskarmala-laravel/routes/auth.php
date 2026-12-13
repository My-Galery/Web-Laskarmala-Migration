<?php

use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin.noindex')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
        Route::post('/otp/verify', [AdminAuthController::class, 'verify'])->middleware('throttle:admin-otp')->name('otp.verify');
        Route::post('/otp/resend', [AdminAuthController::class, 'resend'])->middleware('throttle:admin-otp-resend')->name('otp.resend');
        Route::post('/otp/cancel', [AdminAuthController::class, 'cancel'])->name('otp.cancel');
    });

    Route::post('/logout', [AdminAuthController::class, 'destroy'])->middleware('admin.role')->name('logout');
    Route::get('/dashboard', fn () => view('dashboard'))
        ->middleware('admin.role')
        ->name('dashboard');
});
