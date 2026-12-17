<?php

use App\Http\Controllers\Admin\HackController as AdminHackController;
use App\Http\Controllers\Public\HackController as PublicHackController;
use Illuminate\Support\Facades\Route;

Route::get('/hacks', [PublicHackController::class, 'index'])->name('hacks.index');

Route::prefix('admin/dashboard/hacks')->name('admin.dashboard.hacks.')
    ->middleware(['admin.noindex', 'admin.role'])->group(function (): void {
        Route::get('/', [AdminHackController::class, 'index'])->name('index');
        Route::get('/baru', [AdminHackController::class, 'create'])->name('create');
        Route::post('/', [AdminHackController::class, 'store'])->name('store');
        Route::get('/{hack}/edit', [AdminHackController::class, 'edit'])->name('edit');
        Route::put('/{hack}', [AdminHackController::class, 'update'])->name('update');
        Route::delete('/{hack}', [AdminHackController::class, 'destroy'])->name('destroy');
    });
