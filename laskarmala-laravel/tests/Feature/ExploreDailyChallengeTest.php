<?php

namespace Tests\Feature;

use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use App\Services\ExploreDailyChallengeService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExploreDailyChallengeTest extends TestCase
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

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_guest_can_see_published_daily_challenge_and_achievement_pages_with_metadata(): void
    {
        $this->publishQuiz('Kuis Pertama');
        $this->get('/jelajahi/tantangan')->assertOk()->assertSee('Tantangan Hari Ini')->assertSee('Kuis Pertama')
            ->assertSee('Asia/Jakarta')->assertSee('rel="canonical"', false)->assertSee('twitter:card', false);
        $this->get('/jelajahi/pencapaian')->assertOk()->assertSee('data-achievement-list', false)
            ->assertSee('bukan sertifikat')->assertSee('Hapus Progres Pencapaian')
            ->assertSee('bg-red-700 px-5 py-3 font-semibold text-white', false)
            ->assertSee('Pencapaian yang tersedia di website tidak akan dihapus.');
    }

    public function test_daily_challenge_selection_is_stable_for_jakarta_date_and_changes_on_next_date(): void
    {
        $this->publishSemaphore();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15T17:30:00Z'));
        $first = app(ExploreDailyChallengeService::class)->current();
        $this->get('/jelajahi/tantangan?timezone=Pacific%2FKiritimati')->assertOk();
        $module = ExploreModule::query()->where('type', 'semaphore')->firstOrFail();
        $newDraft = $this->content->createDraft($this->admin, $module, ['title' => 'Rilis berikutnya di siang hari']);
        $this->content->syncSemaphoreLessons($this->admin, $newDraft, [
            ['content_key' => 'huruf-c', 'title' => 'Huruf C', 'instruction' => 'Materi C.', 'example_text' => null, 'sort_order' => 1],
            ['content_key' => 'huruf-d', 'title' => 'Huruf D', 'instruction' => 'Materi D.', 'example_text' => null, 'sort_order' => 2],
        ]);
        $this->content->publish($this->admin, $newDraft);
        $sameDay = app(ExploreDailyChallengeService::class)->current();
        $this->assertSame($first['id'], $sameDay['id']);
        $this->assertSame('2026-12-16', $sameDay['date']);

        Cache::forget('explore:daily-challenge:v1:2026-12-16');
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-17 00:01:00', 'Asia/Jakarta'));
        $next = app(ExploreDailyChallengeService::class)->current();
        $this->assertSame('2026-12-17', $next['date']);
        $this->assertNotSame($first['id'], $next['id']);
    }

    public function test_draft_and_inactive_module_content_are_never_used_and_empty_state_is_clear(): void
    {
        $module = $this->content->createModule($this->admin, ['slug' => 'kuis-pramuka', 'name' => 'Kuis Pramuka', 'type' => 'quiz', 'is_active' => true]);
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Draft Jangan Tampil']);
        $this->content->syncQuizQuestions($this->admin, $draft, [$this->question('q1')]);
        $this->get('/jelajahi/tantangan')->assertOk()->assertSee('Tantangan belum tersedia')->assertDontSee('Draft Jangan Tampil');
        $published = $this->publishQuiz('Terbit Tapi Modul Nonaktif');
        $module->update(['is_active' => false]);
        $this->get('/jelajahi/tantangan')->assertOk()->assertSee('Tantangan belum tersedia')->assertDontSee('Terbit Tapi Modul Nonaktif');
        $this->assertSame('published', $published->fresh()->status);
    }

    public function test_checklist_releases_are_not_daily_challenge_candidates(): void
    {
        $module = $this->content->createModule($this->admin, [
            'slug' => 'checklist-legacy', 'name' => 'Checklist lama', 'type' => 'checklist', 'is_active' => true,
        ]);
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Checklist yang disimpan']);
        $this->content->syncChecklistItems($this->admin, $draft, [[
            'content_key' => 'simpul-pangkal', 'title' => 'Simpul pangkal', 'description' => 'Materi lama.',
            'learning_objective' => 'Mengenali simpul.', 'instruction' => 'Pelajari bersama pembina.',
            'mastery_criteria' => 'Dapat menjelaskan fungsi simpul.', 'sort_order' => 1,
        ]]);
        $release = $this->content->publish($this->admin, $draft);

        $this->get('/jelajahi/tantangan')->assertOk()
            ->assertSee('Tantangan belum tersedia')
            ->assertDontSee('Checklist yang disimpan');
        $this->assertDatabaseHas('explore_releases', ['id' => $release->id, 'status' => 'published']);
    }

    public function test_semaphore_daily_challenge_opens_isolated_practice_and_records_only_server_checked_answer(): void
    {
        $release = $this->publishSemaphore();
        Cache::flush();
        $daily = app(ExploreDailyChallengeService::class)->current();
        $this->assertSame('semaphore', $daily['type']);
        $this->assertSame($release->id, $daily['release_id']);

        $question = $this->get($daily['href'])->assertOk()->assertSee('Mode latihan')
            ->assertDontSee('data-semaphore-study', false)
            ->assertDontSee('Cara membaca posisi');
        $this->assertSame($daily['content_key'], $question->viewData('practiceSymbol'));
        $this->assertContains($daily['content_key'], $question->viewData('practiceOptions'));

        $result = $this->post('/jelajahi/semaphore/latihan', [
            'challenge' => $question->viewData('challenge'),
            'guess' => $daily['content_key'], 'jenis' => 'alfabet',
        ])->assertOk()->assertSee('Tepat! Posisi bendera tersebut adalah huruf '.$daily['content_key'].'.');
        $this->assertSame($daily['date'], $result->viewData('practiceResult')['daily_date']);
    }

    public function test_explore_hub_and_public_sitemap_link_to_both_pages(): void
    {
        $this->get('/jelajahi')->assertOk()->assertSee(route('explore.challenge.index'))->assertSee(route('explore.achievements.index'));
        $this->get('/sitemap.xml')->assertOk()->assertSee('/jelajahi/tantangan')->assertSee('/jelajahi/pencapaian')
            ->assertDontSee('/admin/dashboard/explore');
    }

    private function publishQuiz(string $title): ExploreRelease
    {
        $module = ExploreModule::query()->firstOrCreate(['type' => 'quiz'], ['slug' => 'kuis-pramuka', 'name' => 'Kuis Pramuka', 'is_active' => true, 'sort_order' => 1]);
        $module->update(['is_active' => true]);
        $draft = $this->content->createDraft($this->admin, $module, ['title' => $title]);
        $this->content->syncQuizQuestions($this->admin, $draft, [$this->question('q-'.strtolower(str_replace(' ', '-', $title)))]);
        return $this->content->publish($this->admin, $draft);
    }

    private function publishSemaphore(): ExploreRelease
    {
        $module = $this->content->createModule($this->admin, ['slug' => 'simulator-semaphore', 'name' => 'Simulator Semaphore', 'type' => 'semaphore', 'is_active' => true]);
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Semaphore Dasar']);
        $this->content->syncSemaphoreLessons($this->admin, $draft, [
            ['content_key' => 'huruf-a', 'title' => 'Huruf A', 'instruction' => 'Materi A.', 'example_text' => null, 'sort_order' => 1],
            ['content_key' => 'huruf-b', 'title' => 'Huruf B', 'instruction' => 'Materi B.', 'example_text' => null, 'sort_order' => 2],
        ]);
        return $this->content->publish($this->admin, $draft);
    }

    private function question(string $key): array
    {
        return ['content_key' => $key, 'prompt' => 'Soal pengetahuan Pramuka?', 'explanation' => null, 'sort_order' => 1,
            'options' => [
                ['option_key' => 'a', 'label' => 'Jawaban A', 'is_correct' => true, 'sort_order' => 1],
                ['option_key' => 'b', 'label' => 'Jawaban B', 'is_correct' => false, 'sort_order' => 2],
            ]];
    }
}
