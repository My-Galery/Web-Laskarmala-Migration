<?php

namespace Tests\Feature;

use App\Models\ExploreContentAudit;
use App\Models\ExploreModule;
use App\Models\ExploreQuizOption;
use App\Models\ExploreQuizQuestion;
use App\Models\ExploreRelease;
use App\Models\ExploreSemaphoreLesson;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class ExploreContentVersioningTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private ExploreModule $quiz;
    private ?ExploreModule $semaphore = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp]);
    }

    public function test_admin_can_create_explore_module_and_category(): void
    {
        $moduleResponse = $this->postJson(route('admin.dashboard.explore.modules.store'), [
            'slug' => 'kuis', 'name' => 'Kuis Pramuka', 'type' => 'quiz',
        ])->assertCreated()->assertJsonPath('module.slug', 'kuis');

        $moduleId = $moduleResponse->json('module.id');
        $this->postJson(route('admin.dashboard.explore.categories.store', $moduleId), [
            'name' => 'Pengetahuan Umum', 'slug' => 'pengetahuan-umum',
        ])->assertCreated()->assertJsonPath('category.name', 'Pengetahuan Umum');

        $this->assertDatabaseHas('explore_modules', ['id' => $moduleId, 'type' => 'quiz']);
        $this->assertDatabaseHas('explore_categories', ['explore_module_id' => $moduleId, 'slug' => 'pengetahuan-umum']);
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'module.created', 'actor_user_id' => $this->admin->id]);
    }

    public function test_admin_can_create_and_update_draft_and_draft_has_no_public_route(): void
    {
        $draft = $this->createQuizDraft();
        $this->patchJson(route('admin.dashboard.explore.drafts.update', $draft), [
            'title' => 'Kuis revisi', 'release_notes' => 'Perbaikan redaksi.',
        ])->assertOk()->assertJsonPath('release.title', 'Kuis revisi')->assertJsonPath('release.version', null);

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->version_label);
        $this->get('/jelajahi/kuis')
            ->assertOk()
            ->assertSee('Belum ada kuis yang diterbitkan')
            ->assertDontSee('Kuis revisi');
        $this->get(route('explore.quiz.start', $draft))->assertNotFound();
        $this->assertSame(0, ExploreRelease::query()->published()->count());
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'draft.updated', 'explore_release_id' => $draft->id]);
    }

    public function test_publishing_requires_complete_quiz_and_assigns_automatic_first_version(): void
    {
        $draft = $this->createQuizDraft();
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))
            ->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->assertSame('draft', $draft->fresh()->status);

        $this->syncQuestion($draft, 'tri-satya', 'Apa nama janji Pramuka?');
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))
            ->assertOk()->assertJsonPath('release.version', 'v1.0')->assertJsonPath('release.status', 'published');

        $this->assertDatabaseHas('explore_releases', [
            'id' => $draft->id,
            'version_major' => 1,
            'version_minor' => 0,
            'published_by' => $this->admin->id,
            'published_by_username' => $this->admin->username,
            'new_content_count' => 1,
        ]);
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'release.published', 'explore_release_id' => $draft->id]);
    }

    public function test_published_release_cannot_be_updated_or_deleted_in_normal_admin_flow(): void
    {
        $published = $this->publishQuiz('Pertanyaan pertama.');

        $this->patchJson(route('admin.dashboard.explore.drafts.update', $published), ['title' => 'Diubah diam-diam'])
            ->assertUnprocessable()->assertJsonValidationErrors('release');
        $this->assertThrows(fn () => $published->fill(['title' => 'Diubah'])->save(), LogicException::class);
        $this->assertThrows(fn () => $published->delete(), LogicException::class);
        $this->assertSame('Kuis awal', $published->fresh()->title);
    }

    public function test_category_used_by_published_content_cannot_change_its_historical_label(): void
    {
        $this->quiz = $this->createModule('kuis', 'Kuis Pramuka', 'quiz');
        $category = $this->postJson(route('admin.dashboard.explore.categories.store', $this->quiz), [
            'name' => 'Dasar', 'slug' => 'dasar',
        ])->assertCreated()->json('category.id');
        $draft = $this->createQuizDraft();
        $this->syncQuestion($draft, 'tri-satya', 'Pertanyaan kategori.', (int) $category);
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))->assertOk();

        $this->assertThrows(fn () => \App\Models\ExploreCategory::query()->findOrFail($category)->update(['name' => 'Label baru']), LogicException::class);
        $this->assertThrows(fn () => \App\Models\ExploreCategory::query()->findOrFail($category)->delete(), LogicException::class);
        $this->assertDatabaseHas('explore_categories', ['id' => $category, 'name' => 'Dasar']);
    }

    public function test_published_question_cannot_be_moved_to_a_draft_release(): void
    {
        $published = $this->publishQuiz('Pertanyaan yang harus tetap di snapshot.');
        $question = $published->quizQuestions()->firstOrFail();
        $draft = $this->createQuizDraft('Tujuan pemindahan');
        $originalReleaseId = $question->explore_release_id;

        $question->explore_release_id = $draft->id;
        $this->assertThrows(fn () => $question->save(), LogicException::class);

        $this->assertSame($originalReleaseId, $question->fresh()->explore_release_id);
        $this->assertSame('Pertanyaan yang harus tetap di snapshot.', $question->fresh()->prompt);
    }

    public function test_published_semaphore_lesson_cannot_be_moved_to_a_draft_release(): void
    {
        $published = $this->publishSemaphoreLesson();
        $lesson = $published->semaphoreLessons()->firstOrFail();
        $draft = $this->createSemaphoreDraft();
        $originalReleaseId = $lesson->explore_release_id;

        $lesson->explore_release_id = $draft->id;
        $this->assertThrows(fn () => $lesson->save(), LogicException::class);

        $this->assertSame($originalReleaseId, $lesson->fresh()->explore_release_id);
        $this->assertSame('Panduan tetap.', $lesson->fresh()->instruction);
    }

    public function test_published_quiz_option_cannot_be_moved_to_a_draft_question(): void
    {
        $published = $this->publishQuiz('Pertanyaan asal.');
        $publishedOption = $published->quizQuestions()->firstOrFail()->options()->firstOrFail();
        $draft = $this->createQuizDraft('Kuis draft');
        $this->syncQuestion($draft, 'question-draft', 'Soal untuk draft.');
        $draftQuestion = $draft->quizQuestions()->firstOrFail();
        $originalQuestionId = $publishedOption->explore_quiz_question_id;

        $publishedOption->explore_quiz_question_id = $draftQuestion->id;
        $this->assertThrows(fn () => $publishedOption->save(), LogicException::class);

        $this->assertSame($originalQuestionId, $publishedOption->fresh()->explore_quiz_question_id);
        $this->assertSame('Tri Satya', $publishedOption->fresh()->label);
    }

    public function test_question_option_and_lesson_content_cannot_be_edited_after_publish(): void
    {
        $publishedQuiz = $this->publishQuiz('Pertanyaan asli.');
        $question = $publishedQuiz->quizQuestions()->firstOrFail();
        $option = $question->options()->firstOrFail();
        $publishedSemaphore = $this->publishSemaphoreLesson();
        $lesson = $publishedSemaphore->semaphoreLessons()->firstOrFail();

        $this->assertThrows(fn () => $question->update(['prompt' => 'Diubah']), LogicException::class);
        $this->assertThrows(fn () => $option->update(['label' => 'Diubah']), LogicException::class);
        $this->assertThrows(fn () => $lesson->update(['instruction' => 'Diubah']), LogicException::class);

        $this->assertSame('Pertanyaan asli.', $question->fresh()->prompt);
        $this->assertSame('Tri Satya', $option->fresh()->label);
        $this->assertSame('Panduan tetap.', $lesson->fresh()->instruction);
    }

    public function test_published_release_cannot_be_created_or_published_through_mass_assignment(): void
    {
        $this->quiz = $this->createModule('kuis', 'Kuis Pramuka', 'quiz');
        $this->assertThrows(fn () => ExploreRelease::query()->create([
            'explore_module_id' => $this->quiz->id,
            'title' => 'Palsu',
            'status' => 'published',
            'version_major' => 1,
            'version_minor' => 0,
        ]), LogicException::class);

        $draft = $this->createQuizDraft();
        $this->assertThrows(fn () => $draft->fill(['status' => 'published']), LogicException::class);
        $this->assertThrows(fn () => $draft->publishSnapshot(new ExploreContentReleaseService, [
            'status' => 'published', 'version_major' => 1, 'version_minor' => 0, 'published_by' => $this->admin->id,
        ]), LogicException::class);
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame(0, ExploreRelease::query()->published()->count());
    }

    public function test_version_fields_cannot_be_changed_through_an_ordinary_model_update(): void
    {
        $draft = $this->createQuizDraft();
        $this->assertThrows(fn () => $draft->fill(['version_major' => 8, 'version_minor' => 9]), LogicException::class);

        $draft->version_major = 8;
        $this->assertThrows(fn () => $draft->save(), LogicException::class);
        $this->assertNull($draft->fresh()->version_major);
        $this->assertNull($draft->fresh()->version_minor);
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_module_identity_is_locked_after_release_while_activation_and_order_remain_editable(): void
    {
        $this->publishQuiz('Rilis pertama.');
        $this->assertThrows(fn () => $this->quiz->update(['slug' => 'kuis-baru']), LogicException::class);
        $this->quiz->refresh();
        $this->assertThrows(fn () => $this->quiz->update(['name' => 'Nama baru']), LogicException::class);
        $this->quiz->refresh();
        $this->assertThrows(fn () => $this->quiz->update(['type' => 'semaphore']), LogicException::class);
        $this->quiz->refresh();

        $this->quiz->update(['is_active' => false, 'sort_order' => 20]);
        $this->assertSame('kuis', $this->quiz->fresh()->slug);
        $this->assertFalse($this->quiz->fresh()->is_active);
        $this->assertSame(20, $this->quiz->fresh()->sort_order);
    }

    public function test_duplicate_version_conflict_rolls_back_and_returns_a_handled_conflict(): void
    {
        $this->publishQuiz('Rilis awal.');
        $draft = $this->createQuizDraft('Rilis berikutnya');
        $this->syncQuestion($draft, 'tri-satya', 'Isi kandidat berikutnya.');
        $injected = false;

        DB::listen(function (QueryExecuted $query) use (&$injected): void {
            $sql = strtolower($query->sql);
            if ($injected || ! str_contains($sql, 'order by') || ! str_contains($sql, 'version_major')) {
                return;
            }

            $injected = true;
            DB::table('explore_releases')->insert([
                'explore_module_id' => $this->quiz->id,
                'version_major' => 1,
                'version_minor' => 1,
                'title' => 'Simulasi konflik eksternal',
                'release_notes' => null,
                'status' => 'published',
                'released_at' => now(),
                'created_by' => $this->admin->id,
                'created_by_username' => $this->admin->username,
                'published_by' => $this->admin->id,
                'published_by_username' => $this->admin->username,
                'restored_from_release_id' => null,
                'new_content_count' => 0,
                'updated_content_count' => 0,
                'archived_content_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))
            ->assertStatus(409)
            ->assertJsonPath('code', 'explore_version_conflict');

        $this->assertTrue($injected);
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->version_major);
        $this->assertNull($draft->fresh()->published_by);
        $this->assertSame(1, ExploreRelease::query()->published()->where('explore_module_id', $this->quiz->id)->count());
        $this->assertDatabaseMissing('explore_releases', ['title' => 'Simulasi konflik eksternal']);
    }

    public function test_second_publication_gets_next_version_and_records_diff_counts(): void
    {
        $first = $this->publishQuiz('Pertanyaan pertama.');
        $second = $this->createQuizDraft('Rilis kedua');
        $this->syncQuestion($second, 'tri-satya', 'Pertanyaan yang diperbarui.');

        $this->postJson(route('admin.dashboard.explore.drafts.publish', $second))
            ->assertOk()->assertJsonPath('release.version', 'v1.1');

        $this->assertSame('Pertanyaan pertama.', $first->quizQuestions()->firstOrFail()->prompt);
        $this->assertDatabaseHas('explore_releases', [
            'id' => $second->id,
            'version_major' => 1,
            'version_minor' => 1,
            'new_content_count' => 0,
            'updated_content_count' => 1,
            'archived_content_count' => 0,
        ]);
    }

    public function test_restore_creates_new_draft_and_publishing_it_creates_a_new_version(): void
    {
        $first = $this->publishQuiz('Konten versi pertama.');
        $this->publishQuiz('Konten versi kedua.', 'Rilis kedua');

        $restore = $this->postJson(route('admin.dashboard.explore.releases.restore', $first))
            ->assertCreated()->assertJsonPath('release.version', null)->assertJsonPath('release.status', 'draft');
        $restored = ExploreRelease::query()->findOrFail($restore->json('release.id'));

        $this->assertSame($first->id, $restored->restored_from_release_id);
        $this->assertSame('Konten versi pertama.', $restored->quizQuestions()->firstOrFail()->prompt);
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $restored))
            ->assertOk()->assertJsonPath('release.version', 'v1.2');
        $this->assertSame('Konten versi pertama.', $first->fresh()->quizQuestions()->firstOrFail()->prompt);
        $this->assertDatabaseHas('explore_content_audits', [
            'action' => 'release.restored_to_draft',
            'explore_release_id' => $restored->id,
            'related_release_id' => $first->id,
        ]);
    }

    public function test_publisher_and_creator_are_taken_from_authenticated_account_not_request_data(): void
    {
        $draft = $this->createQuizDraft();
        $this->patchJson(route('admin.dashboard.explore.drafts.update', $draft), [
            'title' => 'Kuis awal', 'created_by' => User::factory()->create()->id,
        ])->assertOk();
        $this->syncQuestion($draft, 'tri-satya', 'Pertanyaan uji.');
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft), [
            'published_by' => User::factory()->create()->id,
        ])->assertOk();

        $draft->refresh();
        $this->assertSame($this->admin->id, $draft->created_by);
        $this->assertSame($this->admin->id, $draft->published_by);
        $this->assertSame($this->admin->username, $draft->published_by_username);
        $this->assertDatabaseHas('explore_content_audits', [
            'explore_release_id' => $draft->id,
            'action' => 'release.published',
            'actor_user_id' => $this->admin->id,
            'actor_username' => $this->admin->username,
        ]);
    }

    public function test_member_cannot_create_or_publish_explore_content(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'member', 'is_active' => true]))
            ->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp])
            ->postJson(route('admin.dashboard.explore.modules.store'), [
                'slug' => 'kuis', 'name' => 'Kuis', 'type' => 'quiz',
            ])->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('explore_modules', 0);
    }

    public function test_two_sequential_publications_for_one_module_receive_unique_monotonic_versions(): void
    {
        $first = $this->publishQuiz('Konten satu.');
        $second = $this->createQuizDraft('Draft kedua');
        $this->syncQuestion($second, 'tri-satya', 'Konten dua.');
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $second))->assertOk();

        $versions = ExploreRelease::query()->published()->where('explore_module_id', $this->quiz->id)
            ->orderBy('version_minor')->get(['version_major', 'version_minor'])
            ->map(fn (ExploreRelease $release): string => $release->version_major.'.'.$release->version_minor)->all();

        $this->assertSame(['1.0', '1.1'], $versions);
        $this->assertSame(2, count(array_unique($versions)));
        $this->assertSame('v1.0', $first->version_label);
        $this->assertDatabaseCount('explore_releases', 2);
    }

    public function test_history_returns_only_published_releases_and_preview_is_admin_only_and_audited(): void
    {
        $published = $this->publishQuiz('Konten terbit.');
        $draft = $this->createQuizDraft('Draft baru');

        $this->getJson(route('admin.dashboard.explore.history', $this->quiz))
            ->assertOk()->assertJsonCount(1, 'releases')->assertJsonPath('releases.0.version', 'v1.0');
        $this->getJson(route('admin.dashboard.explore.drafts.preview', $draft))
            ->assertOk()->assertJsonPath('release.status', 'draft');
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'draft.previewed', 'explore_release_id' => $draft->id]);
        $this->assertSame('published', $published->fresh()->status);
    }

    public function test_semaphore_draft_content_is_versioned_and_published_with_the_module(): void
    {
        $module = $this->createModule('semaphore', 'Semaphore', 'semaphore');
        $draft = $this->postJson(route('admin.dashboard.explore.drafts.store', $module), ['title' => 'Isyarat dasar'])
            ->assertCreated()->json('release.id');

        $this->putJson(route('admin.dashboard.explore.drafts.semaphore.sync', $draft), ['lessons' => [[
            'content_key' => 'huruf-a', 'title' => 'Isyarat A', 'instruction' => 'Panduan posisi tangan.',
            'example_text' => 'A', 'sort_order' => 1,
        ]]])->assertOk()->assertJsonPath('lesson_count', 1);

        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))
            ->assertOk()->assertJsonPath('release.version', 'v1.0');
        $this->assertDatabaseHas('explore_semaphore_lessons', [
            'explore_release_id' => $draft,
            'content_key' => 'huruf-a',
        ]);
    }

    private function createQuizDraft(string $title = 'Kuis awal'): ExploreRelease
    {
        if (! isset($this->quiz)) {
            $this->quiz = $this->createModule('kuis', 'Kuis Pramuka', 'quiz');
        }

        $id = $this->postJson(route('admin.dashboard.explore.drafts.store', $this->quiz), ['title' => $title])
            ->assertCreated()->json('release.id');

        return ExploreRelease::query()->findOrFail($id);
    }

    private function createModule(string $slug, string $name, string $type): ExploreModule
    {
        $id = $this->postJson(route('admin.dashboard.explore.modules.store'), compact('slug', 'name', 'type'))
            ->assertCreated()->json('module.id');

        return ExploreModule::query()->findOrFail($id);
    }

    private function createSemaphoreDraft(string $title = 'Draft semaphore'): ExploreRelease
    {
        $this->semaphore ??= $this->createModule('semaphore', 'Semaphore', 'semaphore');
        $id = $this->postJson(route('admin.dashboard.explore.drafts.store', $this->semaphore), ['title' => $title])
            ->assertCreated()->json('release.id');

        return ExploreRelease::query()->findOrFail($id);
    }

    private function publishSemaphoreLesson(string $title = 'Rilis semaphore'): ExploreRelease
    {
        $draft = $this->createSemaphoreDraft($title);
        $this->putJson(route('admin.dashboard.explore.drafts.semaphore.sync', $draft), ['lessons' => [[
            'content_key' => 'huruf-a',
            'title' => 'Isyarat A',
            'instruction' => 'Panduan tetap.',
            'example_text' => 'A',
            'sort_order' => 1,
        ]]])->assertOk();
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))->assertOk();

        return $draft->fresh();
    }

    private function publishQuiz(string $prompt, string $title = 'Kuis awal'): ExploreRelease
    {
        $draft = $this->createQuizDraft($title);
        $this->syncQuestion($draft, 'tri-satya', $prompt);
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft))->assertOk();

        return $draft->fresh();
    }

    private function syncQuestion(ExploreRelease $draft, string $key, string $prompt, ?int $categoryId = null): void
    {
        $this->putJson(route('admin.dashboard.explore.drafts.quiz.sync', $draft), ['questions' => [[
            'content_key' => $key,
            'explore_category_id' => $categoryId,
            'prompt' => $prompt,
            'explanation' => 'Pembahasan disimpan pada snapshot rilis.',
            'sort_order' => 1,
            'options' => [
                ['option_key' => 'a', 'label' => 'Tri Satya', 'is_correct' => true, 'sort_order' => 1],
                ['option_key' => 'b', 'label' => 'Dasa Darma', 'is_correct' => false, 'sort_order' => 2],
            ],
        ]]])->assertOk()->assertJsonPath('question_count', 1);
    }
}
