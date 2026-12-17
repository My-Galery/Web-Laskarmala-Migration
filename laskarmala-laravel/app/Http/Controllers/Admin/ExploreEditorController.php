<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Services\ExploreContentReleaseService;
use Illuminate\View\View;

class ExploreEditorController extends Controller
{
    public function index(): View
    {
        $modules = ExploreModule::query()
            ->whereIn('type', ['quiz', 'semaphore'])
            ->withCount('categories')
            ->withCount(['releases as drafts_count' => fn ($query) => $query->where('status', 'draft')])
            ->withCount(['releases as published_count' => fn ($query) => $query->publiclyAvailable()])
            ->with(['releases' => fn ($query) => $query->publiclyAvailable()
                ->select(['id', 'explore_module_id', 'title', 'version_major', 'version_minor', 'status', 'released_at'])
                ->orderByDesc('version_major')->orderByDesc('version_minor')])
            ->orderBy('sort_order')->orderBy('name')->get();
        $audits = \App\Models\ExploreContentAudit::query()->with('module:id,name')->latest('created_at')->limit(20)->get();

        return view('admin.explore.index', compact('modules', 'audits'));
    }

    public function module(ExploreModule $module, ExploreContentReleaseService $content): View
    {
        $allModules = ExploreModule::query()->whereIn('type', ['quiz', 'semaphore'])->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'type']);
        $module->load('categories');
        $releases = $content->history($module);
        $drafts = $module->releases()->where('status', 'draft')->withCount(['quizQuestions', 'semaphoreLessons', 'checklistItems'])
            ->orderByDesc('updated_at')->get();
        $audits = $module->audits()->with('actor:id,username')->latest('created_at')->limit(25)->get();
        $activeRelease = $releases->first(fn (ExploreRelease $release): bool => $release->withdrawn_at === null);

        return view('admin.explore.module', compact('module', 'allModules', 'releases', 'drafts', 'audits', 'activeRelease'));
    }

    public function release(ExploreRelease $release): View
    {
        $release->load([
            'withdrawer:id,username',
            'module.categories',
            'quizQuestions.options',
            'semaphoreLessons',
            'checklistItems',
        ]);
        $categories = $release->module->categories->sortBy('sort_order')->values();
        $content = match ($release->module->type) {
            'quiz' => $release->quizQuestions->sortBy('sort_order')->values(),
            'semaphore' => $release->semaphoreLessons->sortBy('sort_order')->values(),
            default => $release->checklistItems->sortBy('sort_order')->values(),
        };
        $editorState = match ($release->module->type) {
            'quiz' => $content->map(fn ($question): array => [
                'content_key' => $question->content_key, 'explore_category_id' => $question->explore_category_id,
                'prompt' => $question->prompt, 'explanation' => $question->explanation, 'sort_order' => $question->sort_order,
                'options' => $question->options->sortBy('sort_order')->values()->map(fn ($option): array => [
                    'option_key' => $option->option_key, 'label' => $option->label, 'is_correct' => $option->is_correct,
                    'sort_order' => $option->sort_order,
                ])->all(),
            ])->values()->all(),
            'semaphore' => $content->map(fn ($lesson): array => [
                'content_key' => $lesson->content_key, 'explore_category_id' => $lesson->explore_category_id,
                'title' => $lesson->title, 'instruction' => $lesson->instruction, 'example_text' => $lesson->example_text,
                'sort_order' => $lesson->sort_order,
            ])->values()->all(),
            default => $content->map(fn ($item): array => [
                'content_key' => $item->content_key, 'explore_category_id' => $item->explore_category_id,
                'title' => $item->title, 'description' => $item->description,
                'learning_objective' => $item->learning_objective, 'instruction' => $item->instruction,
                'mastery_criteria' => $item->mastery_criteria, 'sort_order' => $item->sort_order,
            ])->values()->all(),
        };

        return view('admin.explore.release', compact('release', 'categories', 'content', 'editorState'));
    }
}
