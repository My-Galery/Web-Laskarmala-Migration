<?php

namespace App\Services;

use App\Exceptions\ExploreReleaseVersionConflictException;
use App\Models\ExploreCategory;
use App\Models\ExploreChecklistItem;
use App\Models\ExploreContentAudit;
use App\Models\ExploreModule;
use App\Models\ExploreQuizQuestion;
use App\Models\ExploreRelease;
use App\Models\ExploreSemaphoreLesson;
use App\Models\User;
use App\Support\SemaphoreAlphabet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class ExploreContentReleaseService
{
    private ?int $publishingReleaseId = null;

    private ?int $withdrawingReleaseId = null;

    public function isActivePublisherFor(ExploreRelease $release): bool
    {
        return $this->publishingReleaseId === $release->id;
    }

    public function isActiveWithdrawerFor(ExploreRelease $release): bool
    {
        return $this->withdrawingReleaseId === $release->id;
    }

    public function createModule(User $actor, array $attributes): ExploreModule
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $attributes): ExploreModule {
            $module = ExploreModule::query()->create($attributes);
            $this->audit($module, $actor, 'module.created', summary: 'Modul Explore dibuat.');

            return $module;
        });
    }

    /** Only operational fields are editable here; module identity and type stay governed by the model guard. */
    public function updateModule(User $actor, ExploreModule $module, array $attributes): ExploreModule
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $module, $attributes): ExploreModule {
            $locked = ExploreModule::query()->lockForUpdate()->findOrFail($module->id);
            $locked->fill(array_intersect_key($attributes, array_flip(['is_active', 'sort_order'])))->save();
            $this->audit($locked, $actor, 'module.updated', summary: 'Status atau urutan modul Explore diperbarui.');

            return $locked->refresh();
        });
    }

    public function createCategory(User $actor, ExploreModule $module, array $attributes): ExploreCategory
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $module, $attributes): ExploreCategory {
            $module = ExploreModule::query()->lockForUpdate()->findOrFail($module->id);
            $category = $module->categories()->create($attributes);
            $this->audit($module, $actor, 'category.created', subjectType: 'category', subjectKey: $category->slug, summary: 'Kategori Explore dibuat.');

            return $category;
        });
    }

    public function updateCategory(User $actor, ExploreModule $module, ExploreCategory $category, array $attributes): ExploreCategory
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $module, $category, $attributes): ExploreCategory {
            $lockedModule = ExploreModule::query()->lockForUpdate()->findOrFail($module->id);
            $lockedCategory = $lockedModule->categories()->lockForUpdate()->findOrFail($category->id);
            $hasPublishedContent = $lockedCategory->quizQuestions()->whereHas('release', fn ($query) => $query->published())->exists()
                || $lockedCategory->semaphoreLessons()->whereHas('release', fn ($query) => $query->published())->exists()
                || $lockedCategory->checklistItems()->whereHas('release', fn ($query) => $query->published())->exists();
            if ($hasPublishedContent) {
                throw ValidationException::withMessages(['category' => 'Kategori yang dipakai konten published tidak dapat diubah.']);
            }
            $lockedCategory->fill(array_intersect_key($attributes, array_flip(['name', 'slug', 'description', 'sort_order'])))->save();
            $this->audit($lockedModule, $actor, 'category.updated', subjectType: 'category', subjectKey: $lockedCategory->slug, summary: 'Kategori Explore diperbarui.');

            return $lockedCategory->refresh();
        });
    }

    public function createDraft(User $actor, ExploreModule $module, array $attributes): ExploreRelease
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $module, $attributes): ExploreRelease {
            $module = ExploreModule::query()->lockForUpdate()->findOrFail($module->id);
            $draft = new ExploreRelease;
            $draft->fill([
                'title' => $attributes['title'],
                'release_notes' => $attributes['release_notes'] ?? null,
            ]);
            $draft->forceFill([
                'explore_module_id' => $module->id,
                'status' => 'draft',
                'created_by' => $actor->id,
                'created_by_username' => $actor->username,
            ]);
            $module->releases()->save($draft);
            $this->audit($module, $actor, 'draft.created', $draft, summary: 'Draft Explore dibuat.');

            return $draft;
        });
    }

    public function updateDraft(User $actor, ExploreRelease $release, array $attributes): ExploreRelease
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $release, $attributes): ExploreRelease {
            $draft = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            $this->assertDraft($draft);
            $draft->fill(array_intersect_key($attributes, array_flip(['title', 'release_notes'])))->save();
            $this->audit($draft->module, $actor, 'draft.updated', $draft, summary: 'Metadata draft Explore diperbarui.');

            return $draft->refresh();
        });
    }

    public function deleteDraft(User $actor, ExploreRelease $release): void
    {
        $this->assertAdmin($actor);

        DB::transaction(function () use ($actor, $release): void {
            $draft = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            $this->assertDraft($draft);
            $module = $draft->module;
            $this->audit(
                $module,
                $actor,
                'draft.deleted',
                $draft,
                subjectType: 'release',
                subjectKey: (string) $draft->id,
                summary: 'Draft Explore dihapus oleh pengelola.',
            );
            $draft->delete();
        });
    }

    /** @param list<array<string, mixed>> $questions */
    public function syncQuizQuestions(User $actor, ExploreRelease $release, array $questions): ExploreRelease
    {
        $this->assertAdmin($actor);
        $this->assertModuleType($release, 'quiz');
        $validated = Validator::make(['questions' => $questions], [
            'questions' => ['present', 'array'],
            'questions.*.content_key' => ['required', 'string', 'max:100', 'distinct'],
            'questions.*.explore_category_id' => ['nullable', 'integer'],
            'questions.*.prompt' => ['required', 'string', 'max:10000'],
            'questions.*.explanation' => ['nullable', 'string', 'max:20000'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'questions.*.options' => ['required', 'array', 'min:2'],
            'questions.*.options.*.option_key' => ['required', 'string', 'max:30', 'distinct'],
            'questions.*.options.*.label' => ['required', 'string', 'max:5000'],
            'questions.*.options.*.is_correct' => ['required', 'boolean'],
            'questions.*.options.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ])->validate()['questions'];

        foreach ($validated as $question) {
            $this->assertCategoryBelongsTo($question['explore_category_id'] ?? null, $release);
            if (collect($question['options'])->where('is_correct', true)->count() !== 1) {
                throw ValidationException::withMessages(['questions' => 'Setiap soal harus memiliki tepat satu jawaban benar.']);
            }
        }

        return DB::transaction(function () use ($actor, $release, $validated): ExploreRelease {
            $draft = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            $this->assertDraft($draft);
            $seenKeys = [];

            foreach ($validated as $questionData) {
                $seenKeys[] = $questionData['content_key'];
                $question = $draft->quizQuestions()->firstOrNew(['content_key' => $questionData['content_key']]);
                $question->fill([
                    'explore_category_id' => $questionData['explore_category_id'] ?? null,
                    'prompt' => $questionData['prompt'],
                    'explanation' => $questionData['explanation'] ?? null,
                    'sort_order' => $questionData['sort_order'] ?? 0,
                ])->save();

                $optionKeys = [];
                foreach ($questionData['options'] as $optionData) {
                    $optionKeys[] = $optionData['option_key'];
                    $question->options()->updateOrCreate(
                        ['option_key' => $optionData['option_key']],
                        [
                            'label' => $optionData['label'],
                            'is_correct' => (bool) $optionData['is_correct'],
                            'sort_order' => $optionData['sort_order'] ?? 0,
                        ],
                    );
                }
                // Bulk Query Builder delete skips model events; this is safe only after the locked draft check above.
                $question->options()->whereNotIn('option_key', $optionKeys)->delete();
            }

            $questionsQuery = $draft->quizQuestions();
            // Bulk relation deletes skip Eloquent guards; keep them scoped to this verified draft.
            if ($seenKeys === []) {
                $questionsQuery->delete();
            } else {
                $questionsQuery->whereNotIn('content_key', $seenKeys)->delete();
            }

            $this->audit($draft->module, $actor, 'draft.quiz_content_synced', $draft, summary: 'Konten soal pada draft diselaraskan.');

            return $draft->refresh();
        });
    }

    /** @param list<array<string, mixed>> $lessons */
    public function syncSemaphoreLessons(User $actor, ExploreRelease $release, array $lessons): ExploreRelease
    {
        $this->assertAdmin($actor);
        $this->assertModuleType($release, 'semaphore');
        $validated = Validator::make(['lessons' => $lessons], [
            'lessons' => ['present', 'array'],
            'lessons.*.content_key' => ['required', 'string', 'max:100', 'distinct'],
            'lessons.*.explore_category_id' => ['nullable', 'integer'],
            'lessons.*.title' => ['required', 'string', 'max:180'],
            'lessons.*.instruction' => ['required', 'string', 'max:20000'],
            'lessons.*.example_text' => ['nullable', 'string', 'max:255'],
            'lessons.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ])->validate()['lessons'];

        $seenLetters = [];
        foreach ($validated as $index => $lesson) {
            $letter = SemaphoreAlphabet::letterFromContentKey($lesson['content_key']);
            if ($letter === null) {
                throw ValidationException::withMessages(["lessons.{$index}.content_key" => 'Gunakan kunci huruf A sampai Z, misalnya huruf-a.']);
            }
            if (isset($seenLetters[$letter])) {
                throw ValidationException::withMessages(["lessons.{$index}.content_key" => 'Setiap huruf semaphore hanya boleh muncul satu kali dalam release.']);
            }
            $seenLetters[$letter] = true;
        }

        foreach ($validated as $lesson) {
            $this->assertCategoryBelongsTo($lesson['explore_category_id'] ?? null, $release);
        }

        return DB::transaction(function () use ($actor, $release, $validated): ExploreRelease {
            $draft = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            $this->assertDraft($draft);
            $seenKeys = [];

            foreach ($validated as $lessonData) {
                $seenKeys[] = $lessonData['content_key'];
                $draft->semaphoreLessons()->updateOrCreate(
                    ['content_key' => $lessonData['content_key']],
                    [
                        'explore_category_id' => $lessonData['explore_category_id'] ?? null,
                        'title' => $lessonData['title'],
                        'instruction' => $lessonData['instruction'],
                        'example_text' => $lessonData['example_text'] ?? null,
                        'sort_order' => $lessonData['sort_order'] ?? 0,
                    ],
                );
            }

            $lessonsQuery = $draft->semaphoreLessons();
            // Bulk relation deletes skip Eloquent guards; keep them scoped to this verified draft.
            if ($seenKeys === []) {
                $lessonsQuery->delete();
            } else {
                $lessonsQuery->whereNotIn('content_key', $seenKeys)->delete();
            }

            $this->audit($draft->module, $actor, 'draft.semaphore_content_synced', $draft, summary: 'Konten materi semaphore pada draft diselaraskan.');

            return $draft->refresh();
        });
    }

    /** @param list<array<string, mixed>> $items */
    public function syncChecklistItems(User $actor, ExploreRelease $release, array $items): ExploreRelease
    {
        $this->assertAdmin($actor);
        $this->assertModuleType($release, 'checklist');
        $validated = Validator::make(['items' => $items], [
            'items' => ['present', 'array'],
            'items.*.content_key' => ['required', 'string', 'max:100', 'distinct'],
            'items.*.explore_category_id' => ['nullable', 'integer'],
            'items.*.title' => ['required', 'string', 'max:180'],
            'items.*.description' => ['required', 'string', 'max:4000'],
            'items.*.learning_objective' => ['nullable', 'string', 'max:2000'],
            'items.*.instruction' => ['nullable', 'string', 'max:8000'],
            'items.*.mastery_criteria' => ['required', 'string', 'max:2000'],
            'items.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ])->validate()['items'];

        foreach ($validated as $item) {
            $this->assertCategoryBelongsTo($item['explore_category_id'] ?? null, $release);
        }

        return DB::transaction(function () use ($actor, $release, $validated): ExploreRelease {
            $draft = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            $this->assertDraft($draft);
            $seenKeys = [];

            foreach ($validated as $itemData) {
                $seenKeys[] = $itemData['content_key'];
                $draft->checklistItems()->updateOrCreate(
                    ['content_key' => $itemData['content_key']],
                    [
                        'explore_category_id' => $itemData['explore_category_id'] ?? null,
                        'title' => $itemData['title'],
                        'description' => $itemData['description'],
                        'learning_objective' => $itemData['learning_objective'] ?? null,
                        'instruction' => $itemData['instruction'] ?? null,
                        'mastery_criteria' => $itemData['mastery_criteria'],
                        'sort_order' => $itemData['sort_order'] ?? 0,
                    ],
                );
            }

            $itemsQuery = $draft->checklistItems();
            // Bulk relation deletes skip model events; the release row is locked and verified as a draft above.
            if ($seenKeys === []) {
                $itemsQuery->delete();
            } else {
                $itemsQuery->whereNotIn('content_key', $seenKeys)->delete();
            }

            $this->audit($draft->module, $actor, 'draft.checklist_content_synced', $draft, summary: 'Konten checklist pada draft diselaraskan.');

            return $draft->refresh();
        });
    }

    public function publish(User $actor, ExploreRelease $release): ExploreRelease
    {
        $this->assertAdmin($actor);

        try {
            return DB::transaction(function () use ($actor, $release): ExploreRelease {
            $draft = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            $this->assertDraft($draft);
            $module = ExploreModule::query()->lockForUpdate()->findOrFail($draft->explore_module_id);
            $this->validatePublishableContent($draft, $module);

            $latest = $module->releases()->published()
                ->orderByDesc('version_major')->orderByDesc('version_minor')->first();
            $previousSnapshot = $latest ? $this->snapshot($latest) : [];
            $currentSnapshot = $this->snapshot($draft);
            $newKeys = array_diff_key($currentSnapshot, $previousSnapshot);
            $archivedKeys = array_diff_key($previousSnapshot, $currentSnapshot);
            $updatedKeys = [];

            foreach (array_intersect_key($currentSnapshot, $previousSnapshot) as $key => $content) {
                if ($content !== $previousSnapshot[$key]) {
                    $updatedKeys[] = $key;
                }
            }

            $nextMajor = $latest?->version_major ?? 1;
            $nextMinor = $latest ? ($latest->version_major === $nextMajor ? $latest->version_minor + 1 : 0) : 0;
            $this->publishingReleaseId = $draft->id;
            try {
                $draft->publishSnapshot($this, [
                'version_major' => $nextMajor,
                'version_minor' => $nextMinor,
                'status' => 'published',
                'released_at' => now(),
                'published_by' => $actor->id,
                'published_by_username' => $actor->username,
                'new_content_count' => count($newKeys),
                'updated_content_count' => count($updatedKeys),
                'archived_content_count' => count($archivedKeys),
                ]);
            } finally {
                $this->publishingReleaseId = null;
            }

            $this->audit(
                $module,
                $actor,
                'release.published',
                $draft,
                relatedRelease: $latest,
                summary: 'Rilis '.$draft->version_label.' dipublikasikan.',
            );

            return $draft->refresh();
            }, 3);
        } catch (QueryException $exception) {
            if ($this->isVersionUniqueConflict($exception)) {
                throw new ExploreReleaseVersionConflictException($exception);
            }

            throw $exception;
        }
    }

    public function withdraw(User $actor, ExploreRelease $release, string $reason): ExploreRelease
    {
        $this->assertAdmin($actor);
        $validated = Validator::make(['reason' => $reason], [
            'reason' => ['required', 'string', 'max:2000'],
        ])->validate();
        $reason = trim($validated['reason']);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penarikan wajib diisi.']);
        }

        return DB::transaction(function () use ($actor, $release, $reason): ExploreRelease {
            $locked = ExploreRelease::query()->lockForUpdate()->findOrFail($release->id);
            if ($locked->status !== 'published') {
                throw ValidationException::withMessages(['release' => 'Hanya release published yang dapat ditarik.']);
            }
            if ($locked->withdrawn_at !== null) {
                throw ValidationException::withMessages(['release' => 'Release ini sudah ditarik dari publik.']);
            }

            $this->withdrawingReleaseId = (int) $locked->id;
            try {
                $locked->withdrawSnapshot($this, [
                    'withdrawn_at' => now(),
                    'withdrawn_by' => $actor->id,
                    'withdrawal_reason' => $reason,
                ]);
            } finally {
                $this->withdrawingReleaseId = null;
            }

            $this->audit(
                $locked->module,
                $actor,
                'release.withdrawn',
                $locked,
                summary: 'Rilis '.$locked->version_label.' ditarik: '.Str::limit($reason, 190),
            );

            return $locked->refresh();
        }, 3);
    }

    public function restore(User $actor, ExploreRelease $source): ExploreRelease
    {
        $this->assertAdmin($actor);

        return DB::transaction(function () use ($actor, $source): ExploreRelease {
            $source = ExploreRelease::query()->with(['quizQuestions.options', 'semaphoreLessons', 'checklistItems'])->findOrFail($source->id);
            if ($source->status !== 'published') {
                throw ValidationException::withMessages(['release' => 'Hanya rilis published yang dapat dipulihkan.']);
            }

            $module = ExploreModule::query()->lockForUpdate()->findOrFail($source->explore_module_id);
            $draft = new ExploreRelease;
            $draft->fill([
                'title' => 'Pemulihan: '.$source->title,
                'release_notes' => 'Draft dipulihkan dari '.$source->version_label.'. Tinjau sebelum publish.',
            ]);
            $draft->forceFill([
                'explore_module_id' => $module->id,
                'status' => 'draft',
                'created_by' => $actor->id,
                'created_by_username' => $actor->username,
                'restored_from_release_id' => $source->id,
            ]);
            $module->releases()->save($draft);

            foreach ($source->quizQuestions as $question) {
                $copy = $draft->quizQuestions()->create([
                    'explore_category_id' => $question->explore_category_id,
                    'content_key' => $question->content_key,
                    'prompt' => $question->prompt,
                    'explanation' => $question->explanation,
                    'sort_order' => $question->sort_order,
                ]);
                foreach ($question->options as $option) {
                    $copy->options()->create([
                        'option_key' => $option->option_key,
                        'label' => $option->label,
                        'is_correct' => $option->is_correct,
                        'sort_order' => $option->sort_order,
                    ]);
                }
            }

            foreach ($source->semaphoreLessons as $lesson) {
                $draft->semaphoreLessons()->create([
                    'explore_category_id' => $lesson->explore_category_id,
                    'content_key' => $lesson->content_key,
                    'title' => $lesson->title,
                    'instruction' => $lesson->instruction,
                    'example_text' => $lesson->example_text,
                    'sort_order' => $lesson->sort_order,
                ]);
            }

            foreach ($source->checklistItems as $item) {
                $draft->checklistItems()->create([
                    'explore_category_id' => $item->explore_category_id,
                    'content_key' => $item->content_key,
                    'title' => $item->title,
                    'description' => $item->description,
                    'learning_objective' => $item->learning_objective,
                    'instruction' => $item->instruction,
                    'mastery_criteria' => $item->mastery_criteria,
                    'sort_order' => $item->sort_order,
                ]);
            }

            $this->audit($module, $actor, 'release.restored_to_draft', $draft, relatedRelease: $source, summary: 'Draft dibuat dari '.$source->version_label.'.');

            return $draft->load(['quizQuestions.options', 'semaphoreLessons', 'checklistItems']);
        });
    }

    public function history(ExploreModule $module): Collection
    {
        return $module->releases()->published()->with('withdrawer:id,username')->orderByDesc('version_major')->orderByDesc('version_minor')->get();
    }

    public function preview(User $actor, ExploreRelease $release): ExploreRelease
    {
        $this->assertAdmin($actor);
        $draft = $release->load(['module', 'quizQuestions.options', 'semaphoreLessons', 'checklistItems']);
        $this->assertDraft($draft);
        $this->audit($draft->module, $actor, 'draft.previewed', $draft, summary: 'Draft Explore dipratinjau oleh admin.');

        return $draft;
    }

    private function validatePublishableContent(ExploreRelease $release, ExploreModule $module): void
    {
        if ($module->type === 'quiz') {
            $questions = $release->quizQuestions()->with('options')->get();
            if ($questions->isEmpty()) {
                throw ValidationException::withMessages(['content' => 'Tambahkan minimal satu soal sebelum publish.']);
            }
            foreach ($questions as $question) {
                if ($question->options->count() < 2 || $question->options->where('is_correct', true)->count() !== 1) {
                    throw ValidationException::withMessages(['content' => 'Setiap soal harus memiliki minimal dua opsi dan tepat satu jawaban benar.']);
                }
                $this->assertCategoryBelongsTo($question->explore_category_id, $release);
            }

            return;
        }

        if ($module->type === 'semaphore') {
            $lessons = $release->semaphoreLessons()->get();
            if ($lessons->isEmpty()) {
                throw ValidationException::withMessages(['content' => 'Tambahkan minimal satu materi sebelum publish.']);
            }
            $seenLetters = [];
            foreach ($lessons as $lesson) {
                $this->assertCategoryBelongsTo($lesson->explore_category_id, $release);
                $letter = SemaphoreAlphabet::letterFromContentKey($lesson->content_key);
                if ($letter === null || isset($seenLetters[$letter])) {
                    throw ValidationException::withMessages(['content' => 'Setiap materi harus memakai huruf semaphore A sampai Z yang unik.']);
                }
                $seenLetters[$letter] = true;
            }

            return;
        }

        if ($module->type === 'checklist') {
            $items = $release->checklistItems()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['content' => 'Tambahkan minimal satu keterampilan sebelum publish.']);
            }
            foreach ($items as $item) {
                $this->assertCategoryBelongsTo($item->explore_category_id, $release);
            }
        }
    }

    /** @return array<string, string> */
    private function snapshot(ExploreRelease $release): array
    {
        if ($release->module->type === 'quiz') {
            return $release->quizQuestions()->with(['options', 'category'])->orderBy('content_key')->get()
                ->mapWithKeys(fn (ExploreQuizQuestion $question): array => [
                    $question->content_key => json_encode([
                        $question->explore_category_id,
                        $question->prompt,
                        $question->explanation,
                        $question->sort_order,
                        $question->options->sortBy('option_key')->map(fn ($option): array => [
                            $option->option_key, $option->label, $option->is_correct, $option->sort_order,
                        ])->values()->all(),
                    ], JSON_THROW_ON_ERROR),
                ])->all();
        }

        if ($release->module->type === 'semaphore') {
            return $release->semaphoreLessons()->orderBy('content_key')->get()
                ->mapWithKeys(fn (ExploreSemaphoreLesson $lesson): array => [
                    $lesson->content_key => json_encode([
                        $lesson->explore_category_id,
                        $lesson->title,
                        $lesson->instruction,
                        $lesson->example_text,
                        $lesson->sort_order,
                    ], JSON_THROW_ON_ERROR),
                ])->all();
        }

        if ($release->module->type === 'checklist') {
            return $release->checklistItems()->with('category')->orderBy('content_key')->get()
                ->mapWithKeys(fn (ExploreChecklistItem $item): array => [
                    $item->content_key => json_encode([
                        $item->explore_category_id,
                        $item->title,
                        $item->description,
                        $item->learning_objective,
                        $item->instruction,
                        $item->mastery_criteria,
                        $item->sort_order,
                    ], JSON_THROW_ON_ERROR),
                ])->all();
        }

        return [];
    }

    private function assertCategoryBelongsTo(?int $categoryId, ExploreRelease $release): void
    {
        if ($categoryId === null) {
            return;
        }

        $matches = ExploreCategory::query()->whereKey($categoryId)
            ->where('explore_module_id', $release->explore_module_id)->exists();
        if (! $matches) {
            throw ValidationException::withMessages(['explore_category_id' => 'Kategori harus berasal dari modul Explore yang sama.']);
        }
    }

    private function assertDraft(ExploreRelease $release): void
    {
        if ($release->status !== 'draft') {
            throw ValidationException::withMessages(['release' => 'Hanya draft yang dapat diubah atau dipublikasikan.']);
        }
    }

    private function isVersionUniqueConflict(QueryException $exception): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());
        $uniqueViolation = $state === '23505'
            || ($state === '23000' && in_array($driverCode, [19, 1062], true));
        $versionConstraint = str_contains($message, 'explore_release_version_unique')
            || (str_contains($message, 'explore_releases.explore_module_id')
                && str_contains($message, 'explore_releases.version_major')
                && str_contains($message, 'explore_releases.version_minor'));

        return $uniqueViolation && $versionConstraint;
    }

    private function assertModuleType(ExploreRelease $release, string $type): void
    {
        if ($release->module()->value('type') !== $type) {
            throw ValidationException::withMessages(['release' => 'Jenis konten tidak sesuai dengan modul.']);
        }
    }

    private function assertAdmin(User $actor): void
    {
        if (! $actor->is_active || ! in_array($actor->role, ['admin', 'owner'], true)) {
            abort(403);
        }
    }

    private function audit(
        ExploreModule $module,
        User $actor,
        string $action,
        ?ExploreRelease $release = null,
        ?ExploreRelease $relatedRelease = null,
        ?string $subjectType = null,
        ?string $subjectKey = null,
        ?string $summary = null,
    ): void {
        ExploreContentAudit::query()->create([
            'explore_module_id' => $module->id,
            'explore_release_id' => $release?->id,
            'related_release_id' => $relatedRelease?->id,
            'actor_user_id' => $actor->id,
            'actor_username' => $actor->username,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_key' => $subjectKey,
            'summary' => $summary,
            'created_at' => now(),
        ]);
    }
}
