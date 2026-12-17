<?php

use App\Http\Controllers\Admin\ExploreContentController;
use App\Http\Controllers\Admin\ExploreEditorController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/dashboard/explore')->name('admin.dashboard.explore.')
    ->middleware(['admin.noindex', 'admin.role'])->group(function (): void {
        Route::get('/', [ExploreEditorController::class, 'index'])->name('index');
        Route::get('/modules/{module}', [ExploreEditorController::class, 'module'])->name('modules.show');
        Route::get('/releases/{release}', [ExploreEditorController::class, 'release'])->name('releases.show');
        Route::patch('/modules/{module}', [ExploreContentController::class, 'updateModule'])->name('modules.update');
        Route::post('/modules', [ExploreContentController::class, 'storeModule'])->name('modules.store');
        Route::post('/modules/{module}/categories', [ExploreContentController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/modules/{module}/categories/{category}', [ExploreContentController::class, 'updateCategory'])->name('categories.update');
        Route::post('/modules/{module}/drafts', [ExploreContentController::class, 'storeDraft'])->name('drafts.store');
        Route::patch('/drafts/{release}', [ExploreContentController::class, 'updateDraft'])->name('drafts.update');
        Route::delete('/drafts/{release}', [ExploreContentController::class, 'destroyDraft'])->name('drafts.destroy');
        Route::put('/drafts/{release}/quiz-questions', [ExploreContentController::class, 'syncQuizQuestions'])->name('drafts.quiz.sync');
        Route::put('/drafts/{release}/semaphore-lessons', [ExploreContentController::class, 'syncSemaphoreLessons'])->name('drafts.semaphore.sync');
        Route::put('/drafts/{release}/checklist-items', [ExploreContentController::class, 'syncChecklistItems'])->name('drafts.checklist.sync');
        Route::get('/drafts/{release}/preview', [ExploreContentController::class, 'preview'])->name('drafts.preview');
        Route::post('/drafts/{release}/publish', [ExploreContentController::class, 'publish'])->name('drafts.publish');
        Route::post('/releases/{release}/withdraw', [ExploreContentController::class, 'withdraw'])->name('releases.withdraw');
        Route::get('/modules/{module}/history', [ExploreContentController::class, 'history'])->name('history');
        Route::post('/releases/{release}/restore', [ExploreContentController::class, 'restore'])->name('releases.restore');
    });
