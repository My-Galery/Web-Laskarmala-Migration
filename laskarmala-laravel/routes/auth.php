<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Admin\AnalitikController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\UjiSistemController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware('admin.noindex')->group(function (): void {
    Route::get('/', fn () => redirect()->route('admin.login'))->name('entry');

    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
        Route::post('/otp/verify', [AdminAuthController::class, 'verify'])->middleware('throttle:admin-otp')->name('otp.verify');
        Route::post('/otp/resend', [AdminAuthController::class, 'resend'])->middleware('throttle:admin-otp-resend')->name('otp.resend');
        Route::post('/otp/cancel', [AdminAuthController::class, 'cancel'])->name('otp.cancel');
    });

    Route::post('/logout', [AdminAuthController::class, 'destroy'])->middleware('admin.role')->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('admin.role')
        ->name('dashboard');

    Route::get('/dashboard/analitik', [AnalitikController::class, 'index'])
        ->middleware('admin.role')->name('dashboard.analitik.index');

    Route::get('/dashboard/uji', [UjiSistemController::class, 'index'])
        ->middleware('admin.role')->name('dashboard.uji.index');
    Route::post('/dashboard/uji', [UjiSistemController::class, 'run'])
        ->middleware('admin.role')->name('dashboard.uji.run');

    Route::get('/dashboard/pengguna', [PenggunaController::class, 'index'])
        ->middleware('admin.role')->name('dashboard.pengguna.index');
    Route::post('/dashboard/pengguna', [PenggunaController::class, 'store'])
        ->middleware('admin.role')->name('dashboard.pengguna.store');
    Route::delete('/dashboard/pengguna/{user}', [PenggunaController::class, 'destroy'])
        ->whereNumber('user')->middleware('admin.role')->name('dashboard.pengguna.destroy');
});
