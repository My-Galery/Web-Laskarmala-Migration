<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ExploreReleaseVersionConflictException;
use App\Http\Controllers\Controller;
use App\Models\ExploreModule;
use App\Models\ExploreCategory;
use App\Models\ExploreRelease;
use App\Services\ExploreContentReleaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExploreContentController extends Controller
{
    public function updateModule(Request $request, ExploreModule $module, ExploreContentReleaseService $releases): JsonResponse
    {
        $data = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);
        abort_if($data === [], 422);
        return response()->json(['module' => $releases->updateModule($request->user(), $module, $data)]);
    }

    public function storeModule(Request $request, ExploreContentReleaseService $releases): JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:explore_modules,slug'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['quiz', 'semaphore']), 'unique:explore_modules,type'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);

        $module = $releases->createModule($request->user(), $data + ['is_active' => true, 'sort_order' => 0]);

        return response()->json(['module' => $module], 201);
    }

    public function storeCategory(Request $request, ExploreModule $module, ExploreContentReleaseService $releases): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('explore_categories', 'slug')->where('explore_module_id', $module->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);

        $category = $releases->createCategory($request->user(), $module, $data + ['sort_order' => 0]);

        return response()->json(['category' => $category], 201);
    }

    public function updateCategory(Request $request, ExploreModule $module, ExploreCategory $category, ExploreContentReleaseService $releases): JsonResponse
    {
        abort_unless((int) $category->explore_module_id === (int) $module->id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('explore_categories', 'slug')->where('explore_module_id', $module->id)->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ]);
        return response()->json(['category' => $releases->updateCategory($request->user(), $module, $category, $data)]);
    }

    public function storeDraft(Request $request, ExploreModule $module, ExploreContentReleaseService $releases): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'release_notes' => ['nullable', 'string', 'max:20000'],
        ]);

        $draft = $releases->createDraft($request->user(), $module, $data);

        return response()->json(['release' => $this->releaseData($draft)], 201);
    }

    public function updateDraft(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'release_notes' => ['sometimes', 'nullable', 'string', 'max:20000'],
        ]);

        $draft = $releases->updateDraft($request->user(), $release, $data);

        return response()->json(['release' => $this->releaseData($draft)]);
    }

    public function destroyDraft(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $releases->deleteDraft($request->user(), $release);

        return response()->json(['deleted' => true]);
    }

    public function syncQuizQuestions(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $request->validate(['questions' => ['present', 'array']]);
        $draft = $releases->syncQuizQuestions($request->user(), $release, $request->input('questions'));

        return response()->json(['release_id' => $draft->id, 'question_count' => $draft->quizQuestions()->count()]);
    }

    public function syncSemaphoreLessons(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $request->validate(['lessons' => ['present', 'array']]);
        $draft = $releases->syncSemaphoreLessons($request->user(), $release, $request->input('lessons'));

        return response()->json(['release_id' => $draft->id, 'lesson_count' => $draft->semaphoreLessons()->count()]);
    }

    public function syncChecklistItems(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $request->validate(['items' => ['present', 'array']]);
        $draft = $releases->syncChecklistItems($request->user(), $release, $request->input('items'));

        return response()->json(['release_id' => $draft->id, 'item_count' => $draft->checklistItems()->count()]);
    }

    public function preview(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $draft = $releases->preview($request->user(), $release);

        return response()->json([
            'release' => $this->releaseData($draft),
            'quiz_questions' => $draft->quizQuestions->map(fn ($question): array => [
                'content_key' => $question->content_key,
                'explore_category_id' => $question->explore_category_id,
                'prompt' => $question->prompt,
                'explanation' => $question->explanation,
                'options' => $question->options->map(fn ($option): array => [
                    'option_key' => $option->option_key,
                    'label' => $option->label,
                    'is_correct' => $option->is_correct,
                ])->all(),
            ])->all(),
            'semaphore_lessons' => $draft->semaphoreLessons->map(fn ($lesson): array => [
                'content_key' => $lesson->content_key,
                'explore_category_id' => $lesson->explore_category_id,
                'title' => $lesson->title,
                'instruction' => $lesson->instruction,
                'example_text' => $lesson->example_text,
            ])->all(),
            'checklist_items' => $draft->checklistItems->map(fn ($item): array => [
                'content_key' => $item->content_key,
                'explore_category_id' => $item->explore_category_id,
                'title' => $item->title,
                'description' => $item->description,
                'learning_objective' => $item->learning_objective,
                'instruction' => $item->instruction,
                'mastery_criteria' => $item->mastery_criteria,
                'sort_order' => $item->sort_order,
            ])->all(),
        ]);
    }

    public function publish(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        try {
            $published = $releases->publish($request->user(), $release);
        } catch (ExploreReleaseVersionConflictException $exception) {
            return response()->json([
                'code' => 'explore_version_conflict',
                'message' => $exception->getMessage(),
            ], 409);
        }

        return response()->json(['release' => $this->releaseData($published)]);
    }

    public function withdraw(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $withdrawn = $releases->withdraw($request->user(), $release, $data['reason']);

        return response()->json(['release' => $this->releaseData($withdrawn)]);
    }

    public function history(ExploreModule $module, ExploreContentReleaseService $releases): JsonResponse
    {
        return response()->json([
            'releases' => $releases->history($module)->map(fn (ExploreRelease $release): array => $this->releaseData($release))->all(),
        ]);
    }

    public function restore(Request $request, ExploreRelease $release, ExploreContentReleaseService $releases): JsonResponse
    {
        $draft = $releases->restore($request->user(), $release);

        return response()->json(['release' => $this->releaseData($draft)], 201);
    }

    /** @return array<string, mixed> */
    private function releaseData(ExploreRelease $release): array
    {
        return [
            'id' => $release->id,
            'explore_module_id' => $release->explore_module_id,
            'version' => $release->version_label,
            'title' => $release->title,
            'release_notes' => $release->release_notes,
            'status' => $release->status,
            'withdrawn_at' => $release->withdrawn_at?->toISOString(),
            'withdrawn_by' => $release->withdrawn_by,
            'withdrawal_reason' => $release->withdrawal_reason,
            'released_at' => $release->released_at?->toISOString(),
            'created_by_username' => $release->created_by_username,
            'published_by_username' => $release->published_by_username,
            'restored_from_release_id' => $release->restored_from_release_id,
            'new_content_count' => $release->new_content_count,
            'updated_content_count' => $release->updated_content_count,
            'archived_content_count' => $release->archived_content_count,
        ];
    }
}
