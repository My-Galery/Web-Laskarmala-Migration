<?php

namespace Tests\Feature;

use App\Models\ExploreContentAudit;
use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use App\Services\ExploreDailyChallengeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class ExploreReleaseWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private ExploreContentReleaseService $content;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->content = app(ExploreContentReleaseService::class);
    }

    public function test_admin_withdrawal_is_audited_keeps_the_snapshot_and_is_idempotently_rejected(): void
    {
        $module = $this->module('quiz');
        $category = $this->content->createCategory($this->admin, $module, ['name' => 'Isyarat', 'slug' => 'isyarat']);
        $release = $this->publishQuiz($module, 'Kuis versi awal', $category->id);
        $snapshot = $this->quizSnapshot($release);
        $this->adminSession();

        $this->postJson(route('admin.dashboard.explore.releases.withdraw', $release), [])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertNull($release->fresh()->withdrawn_at);

        $this->postJson(route('admin.dashboard.explore.releases.withdraw', $release), ['reason' => 'Materi perlu ditinjau ulang.'])
            ->assertOk()
            ->assertJsonPath('release.status', 'published')
            ->assertJsonPath('release.withdrawal_reason', 'Materi perlu ditinjau ulang.');

        $withdrawn = $release->fresh();
        $this->assertNotNull($withdrawn->withdrawn_at);
        $this->assertSame($this->admin->id, $withdrawn->withdrawn_by);
        $this->assertSame($snapshot, $this->quizSnapshot($withdrawn));
        $this->assertDatabaseHas('explore_content_audits', [
            'explore_module_id' => $module->id,
            'explore_release_id' => $release->id,
            'actor_user_id' => $this->admin->id,
            'action' => 'release.withdrawn',
            'summary' => 'Rilis v1.0 ditarik: Materi perlu ditinjau ulang.',
        ]);
        $this->postJson(route('admin.dashboard.explore.releases.withdraw', $release), ['reason' => 'Ulangi'])
            ->assertUnprocessable()->assertJsonValidationErrors('release');
        $this->assertSame(1, ExploreContentAudit::query()->where('action', 'release.withdrawn')->count());

        $this->assertThrows(fn () => $withdrawn->fill(['withdrawn_at' => now()]), LogicException::class);
        $this->assertThrows(fn () => $withdrawn->delete(), LogicException::class);
        $this->assertThrows(fn () => $category->update(['name' => 'Diubah']), LogicException::class);
        $this->getJson(route('admin.dashboard.explore.history', $module))
            ->assertOk()->assertJsonPath('releases.0.withdrawal_reason', 'Materi perlu ditinjau ulang.');
        $this->get(route('admin.dashboard.explore.releases.show', $withdrawn))
            ->assertOk()->assertSee('Snapshot published · ditarik dari publik')
            ->assertSee('Materi perlu ditinjau ulang.')
            ->assertDontSee('data-explore-withdraw', false);
    }

    public function test_audit_failure_rolls_back_withdrawal(): void
    {
        $release = $this->publishQuiz($this->module('quiz'), 'Kuis audit gagal');
        DB::connection()->beforeExecuting(static function (string $query): void {
            if (str_contains(strtolower($query), 'explore_content_audits')) {
                throw new RuntimeException('simulated audit write failure');
            }
        });

        $this->assertThrows(
            fn () => $this->content->withdraw($this->admin, $release, 'Alasan wajib'),
            RuntimeException::class,
        );

        $pdo = DB::connection()->getPdo();
        $statement = $pdo->prepare('SELECT withdrawn_at FROM explore_releases WHERE id = ?');
        $statement->execute([$release->id]);
        $this->assertNull($statement->fetchColumn());
        $statement = $pdo->prepare('SELECT COUNT(*) FROM explore_content_audits WHERE action = ?');
        $statement->execute(['release.withdrawn']);
        $this->assertSame(0, (int) $statement->fetchColumn());
    }

    public function test_withdrawn_quiz_cannot_be_started_or_submitted_and_daily_snapshot_is_revalidated(): void
    {
        Cache::flush();
        $release = $this->publishQuiz($this->module('quiz'), 'Kuis kandidat tantangan');
        $daily = app(ExploreDailyChallengeService::class)->current();
        $this->assertSame($release->id, $daily['release_id']);
        $this->content->withdraw($this->admin, $release, 'Contoh penarikan untuk pengujian.');

        $this->get(route('explore.quiz.index'))->assertOk()->assertDontSee('Kuis kandidat tantangan');
        $this->get(route('explore.quiz.start', $release->id))->assertNotFound();
        $this->post(route('explore.quiz.submit', $release->id), ['answers' => []])->assertNotFound();
        $this->assertNull(app(ExploreDailyChallengeService::class)->current());
    }

    public function test_withdrawn_semaphore_and_checklist_releases_are_not_public_or_usable_as_activity_sources(): void
    {
        $semaphore = $this->publishSemaphore($this->module('semaphore'));
        $this->content->withdraw($this->admin, $semaphore, 'Uji penarikan Semaphore.');

        $this->get('/jelajahi/semaphore')->assertOk()->assertSee('data-semaphore-study', false)
            ->assertDontSee('Materi v1.0');
        $this->get('/jelajahi/semaphore?release='.$semaphore->id)->assertNotFound();
        $token = Crypt::encryptString(json_encode([
            'release' => $semaphore->id,
            'symbol' => 'A',
            'options' => ['A', 'B', 'C', 'D'],
            'issued' => now()->timestamp,
            'nonce' => 'withdrawn-test',
        ], JSON_THROW_ON_ERROR));
        $this->post('/jelajahi/semaphore/latihan', ['challenge' => $token, 'guess' => 'A'])->assertNotFound();

        $checklist = $this->publishChecklist($this->module('checklist'));
        $this->content->withdraw($this->admin, $checklist, 'Uji penarikan Checklist.');
        $this->get('/jelajahi/checklist')->assertGone();
        $this->get('/jelajahi/checklist?release='.$checklist->id)->assertGone();
        $this->assertDatabaseHas('explore_releases', [
            'id' => $checklist->id, 'status' => 'published', 'withdrawn_at' => $checklist->fresh()->withdrawn_at,
        ]);

        $hub = $this->get('/jelajahi')->assertOk();
        $hub->assertDontSee($semaphore->version_label)->assertDontSee($checklist->version_label);
    }

    public function test_publishing_after_withdrawal_keeps_version_sequence_and_history(): void
    {
        $module = $this->module('quiz');
        $first = $this->publishQuiz($module, 'Kuis satu');
        $this->content->withdraw($this->admin, $first, 'Versi ditarik untuk uji sequence.');
        $second = $this->publishQuiz($module, 'Kuis dua');

        $this->assertSame('v1.1', $second->version_label);
        $this->assertSame('published', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->withdrawn_at);
        $this->assertSame([$second->id], ExploreRelease::query()->publiclyAvailable()->pluck('id')->all());
        $this->assertCount(2, $this->content->history($module));
    }

    private function adminSession(): void
    {
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
    }

    private function module(string $type): ExploreModule
    {
        return $this->content->createModule($this->admin, [
            'slug' => $type.'-withdrawal', 'name' => ucfirst($type).' withdrawal test',
            'type' => $type, 'is_active' => true, 'sort_order' => 1,
        ]);
    }

    private function publishQuiz(ExploreModule $module, string $title, ?int $categoryId = null): ExploreRelease
    {
        $draft = $this->content->createDraft($this->admin, $module, ['title' => $title]);
        $this->content->syncQuizQuestions($this->admin, $draft, [[
            'content_key' => 'q-one', 'explore_category_id' => $categoryId, 'prompt' => 'Satu soal?',
            'explanation' => 'Pembahasan contoh.', 'sort_order' => 1,
            'options' => [
                ['option_key' => 'a', 'label' => 'Benar', 'is_correct' => true, 'sort_order' => 1],
                ['option_key' => 'b', 'label' => 'Salah', 'is_correct' => false, 'sort_order' => 2],
            ],
        ]]);

        return $this->content->publish($this->admin, $draft);
    }

    private function publishSemaphore(ExploreModule $module): ExploreRelease
    {
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Semaphore test']);
        $this->content->syncSemaphoreLessons($this->admin, $draft, [
            ['content_key' => 'huruf-a', 'title' => 'A', 'instruction' => 'Pose A.', 'sort_order' => 1],
            ['content_key' => 'huruf-b', 'title' => 'B', 'instruction' => 'Pose B.', 'sort_order' => 2],
        ]);

        return $this->content->publish($this->admin, $draft);
    }

    private function publishChecklist(ExploreModule $module): ExploreRelease
    {
        $category = $this->content->createCategory($this->admin, $module, ['name' => 'Latihan', 'slug' => 'latihan']);
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Checklist test']);
        $this->content->syncChecklistItems($this->admin, $draft, [[
            'content_key' => 'item-satu', 'explore_category_id' => $category->id, 'title' => 'Keterampilan',
            'description' => 'Deskripsi.', 'mastery_criteria' => 'Kriteria belajar.', 'sort_order' => 1,
        ]]);

        return $this->content->publish($this->admin, $draft);
    }

    private function quizSnapshot(ExploreRelease $release): array
    {
        return $release->fresh()->quizQuestions()->with('options')->get()->map(fn ($question) => [
            'content_key' => $question->content_key,
            'prompt' => $question->prompt,
            'explanation' => $question->explanation,
            'options' => $question->options->map(fn ($option) => [$option->option_key, $option->label, $option->is_correct])->all(),
        ])->all();
    }
}
