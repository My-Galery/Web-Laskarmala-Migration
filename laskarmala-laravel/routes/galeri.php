<?php

use App\Http\Controllers\Admin\GaleriController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/dashboard/galeri')->name('admin.dashboard.galeri.')
    ->middleware(['admin.noindex', 'admin.role'])->group(function (): void {
        Route::get('/', [GaleriController::class, 'index'])->name('index');
        Route::get('/album/baru', [GaleriController::class, 'createAlbum'])->name('album.create');
        Route::post('/album', [GaleriController::class, 'storeAlbum'])->name('album.store');
        Route::get('/album/{album}/edit', [GaleriController::class, 'editAlbum'])->name('album.edit');
        Route::put('/album/{album}', [GaleriController::class, 'updateAlbum'])->name('album.update');
        Route::delete('/album/{album}', [GaleriController::class, 'destroyAlbum'])->name('album.destroy');
        Route::get('/baru', [GaleriController::class, 'createItem'])->name('create');
        Route::post('/', [GaleriController::class, 'storeItem'])->name('store');
        Route::get('/{item}', [GaleriController::class, 'editItem'])->name('edit');
        Route::put('/{item}', [GaleriController::class, 'updateItem'])->name('update');
        Route::delete('/{item}', [GaleriController::class, 'destroyItem'])->name('destroy');
    });
