<?php

use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\DewanController;
use App\Http\Controllers\Public\ExploreController;
use App\Http\Controllers\Public\ExploreChecklistController;
use App\Http\Controllers\Public\ExploreDailyChallengeController;
use App\Http\Controllers\Public\ExploreQuizController;
use App\Http\Controllers\Public\ExploreSemaphoreController;
use App\Http\Controllers\Public\KontakController;
use App\Http\Controllers\Public\RobotsController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\TentangController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/tentang', [TentangController::class, 'index'])->name('tentang');
Route::get('/dewan', [DewanController::class, 'index'])->name('dewan');
Route::get('/jelajahi', [ExploreController::class, 'index'])->name('explore.index');
Route::get('/jelajahi/tantangan', [ExploreDailyChallengeController::class, 'index'])->name('explore.challenge.index');
Route::get('/jelajahi/pencapaian', [ExploreDailyChallengeController::class, 'achievements'])->name('explore.achievements.index');
Route::get('/jelajahi/kuis', [ExploreQuizController::class, 'index'])->name('explore.quiz.index');
Route::get('/jelajahi/semaphore', [ExploreSemaphoreController::class, 'index'])->name('explore.semaphore.index');
Route::get('/jelajahi/checklist', [ExploreChecklistController::class, 'retired'])->name('explore.checklist.index');
Route::post('/jelajahi/semaphore/latihan', [ExploreSemaphoreController::class, 'practice'])->middleware('throttle:20,1')->name('explore.semaphore.practice');
Route::get('/jelajahi/kuis/{release}/kerjakan', [ExploreQuizController::class, 'start'])
    ->whereNumber('release')->name('explore.quiz.start');
Route::post('/jelajahi/kuis/{release}/submit', [ExploreQuizController::class, 'submit'])
    ->whereNumber('release')->middleware('throttle:10,1')->name('explore.quiz.submit');
Route::get('/kontak', [KontakController::class, 'index'])->name('kontak');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

require __DIR__.'/auth.php';
require __DIR__.'/explore-admin.php';
require __DIR__.'/berita.php';
require __DIR__.'/hacks.php';
require __DIR__.'/galeri.php';
