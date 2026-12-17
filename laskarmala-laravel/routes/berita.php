<?php

use App\Http\Controllers\Admin\BeritaController as AdminBeritaController;
use App\Http\Controllers\Public\BeritaController as PublicBeritaController;
use Illuminate\Support\Facades\Route;

Route::get('/galeri', [PublicBeritaController::class, 'index'])->name('berita.index');
Route::get('/galeri/{slug}', [PublicBeritaController::class, 'show'])->where('slug', '[A-Za-z0-9-]+')->name('berita.show');
Route::redirect('/berita', '/galeri#berita')->name('berita.legacy-index');
Route::get('/berita/{slug}', fn (string $slug) => redirect()->route('berita.show', $slug, 301))
    ->where('slug', '[A-Za-z0-9-]+')->name('berita.legacy-show');

Route::prefix('admin/dashboard/berita')->name('admin.dashboard.berita.')
    ->middleware(['admin.noindex', 'admin.role'])->group(function (): void {
        Route::get('/', [AdminBeritaController::class, 'index'])->name('index');
        Route::get('/baru', [AdminBeritaController::class, 'create'])->name('create');
        Route::post('/', [AdminBeritaController::class, 'store'])->name('store');
        Route::get('/{berita}/edit', [AdminBeritaController::class, 'edit'])->name('edit');
        Route::put('/{berita}', [AdminBeritaController::class, 'update'])->name('update');
        Route::delete('/{berita}', [AdminBeritaController::class, 'destroy'])->name('destroy');
    });
