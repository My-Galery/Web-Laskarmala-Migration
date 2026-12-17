<?php

namespace Tests\Feature;

use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ExploreAdminSampleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
    }

    public function test_admin_can_edit_preview_delete_revise_publish_and_withdraw_each_explore_content_type(): void
    {
        foreach (['quiz', 'semaphore', 'checklist'] as $type) {
            if ($type === 'checklist') {
                $module = app(\App\Services\ExploreContentReleaseService::class)->createModule($this->admin, [
                    'slug' => 'lifecycle-'.$type, 'name' => 'Lifecycle '.ucfirst($type), 'type' => $type,
                    'is_active' => true, 'sort_order' => 1,
                ])->toArray();
            } else {
                $module = $this->postJson(route('admin.dashboard.explore.modules.store'), [
                    'slug' => 'lifecycle-'.$type, 'name' => 'Lifecycle '.ucfirst($type), 'type' => $type,
                    'is_active' => true, 'sort_order' => 1,
                ])->assertCreated()->json('module');
            }
            $categoryId = $this->postJson(route('admin.dashboard.explore.categories.store', $module['id']), [
                'name' => 'Komunikasi dan Isyarat', 'slug' => 'komunikasi-isyarat', 'description' => 'Materi latihan.', 'sort_order' => 1,
            ])->assertCreated()->json('category.id');

            $trial = $this->postJson(route('admin.dashboard.explore.drafts.store', $module['id']), ['title' => 'Percobaan '.$type])
                ->assertCreated()->json('release');
            $this->patchJson(route('admin.dashboard.explore.drafts.update', $trial['id']), ['title' => 'Percobaan diedit '.$type])
                ->assertOk()->assertJsonPath('release.title', 'Percobaan diedit '.$type);
            $this->sync($type, $trial['id'], $categoryId, 'trial');
            $this->getJson(route('admin.dashboard.explore.drafts.preview', $trial['id']))
                ->assertOk()->assertJsonPath('release.status', 'draft');
            $this->deleteJson(route('admin.dashboard.explore.drafts.destroy', $trial['id']))
                ->assertOk()->assertJsonPath('deleted', true);
            $this->assertDatabaseHas('explore_content_audits', [
                'explore_module_id' => $module['id'], 'action' => 'draft.deleted', 'subject_key' => (string) $trial['id'],
            ]);

            $draft = $this->postJson(route('admin.dashboard.explore.drafts.store', $module['id']), ['title' => 'Paket '.$type.' v1'])
                ->assertCreated()->json('release');
            $this->sync($type, $draft['id'], $categoryId, 'stable');
            $this->getJson(route('admin.dashboard.explore.drafts.preview', $draft['id']))
                ->assertOk()->assertJsonPath('release.status', 'draft');
            $first = $this->postJson(route('admin.dashboard.explore.drafts.publish', $draft['id']))
                ->assertOk()->assertJsonPath('release.version', 'v1.0')->json('release');
            $firstModel = ExploreRelease::query()->findOrFail($first['id']);
            $snapshot = $this->snapshot($type, $firstModel);

            $restored = $this->postJson(route('admin.dashboard.explore.releases.restore', $first['id']))
                ->assertCreated()->json('release');
            $this->patchJson(route('admin.dashboard.explore.drafts.update', $restored['id']), [
                'title' => 'Paket '.$type.' revisi', 'release_notes' => 'Revisi lifecycle test.',
            ])->assertOk();
            $this->sync($type, $restored['id'], $categoryId, 'revised');
            $second = $this->postJson(route('admin.dashboard.explore.drafts.publish', $restored['id']))
                ->assertOk()->assertJsonPath('release.version', 'v1.1')->json('release');
            $this->assertSame($snapshot, $this->snapshot($type, $firstModel->fresh()));

            $this->postJson(route('admin.dashboard.explore.releases.withdraw', $first['id']), [
                'reason' => 'Rilis percobaan '.$type.' ditarik setelah revisi tersedia.',
            ])->assertOk()->assertJsonPath('release.withdrawn_by', $this->admin->id);
            $history = $this->getJson(route('admin.dashboard.explore.history', $module['id']))
                ->assertOk()->json('releases');
            $this->assertSame(2, count($history));
            $this->assertNotNull(collect($history)->firstWhere('id', $first['id'])['withdrawn_at']);
            $this->assertSame('v1.1', collect($history)->firstWhere('id', $second['id'])['version']);
            $this->assertDatabaseHas('explore_content_audits', [
                'explore_module_id' => $module['id'], 'explore_release_id' => $first['id'], 'action' => 'release.withdrawn',
            ]);

            $this->get(route('admin.dashboard.explore.modules.show', $module['id']))
                ->assertOk()->assertSee('Ditarik')->assertSee('Tarik dari publik');
            $this->assertFirstReleaseUnavailable($type, $first['id']);
            $this->assertSame('published', $firstModel->fresh()->status);
        }
    }

    public function test_guest_and_member_cannot_withdraw_a_release(): void
    {
        $module = ExploreModule::query()->create([
            'slug' => 'withdraw-security', 'name' => 'Kuis keamanan', 'type' => 'quiz', 'is_active' => true,
        ]);
        $release = app(\App\Services\ExploreContentReleaseService::class)->createDraft($this->admin, $module, ['title' => 'Draft']);
        Auth::logout();
        $this->withSession([]);
        $this->postJson(route('admin.dashboard.explore.releases.withdraw', $release), ['reason' => 'Nope'])
            ->assertRedirect(route('admin.login'));

        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->actingAs($member)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
        $this->postJson(route('admin.dashboard.explore.releases.withdraw', $release), ['reason' => 'Nope'])
            ->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('explore_releases', ['id' => $release->id, 'status' => 'draft', 'withdrawn_at' => null]);
    }

    private function sync(string $type, int $releaseId, int $categoryId, string $suffix): void
    {
        if ($type === 'quiz') {
            $this->putJson(route('admin.dashboard.explore.drafts.quiz.sync', $releaseId), ['questions' => [[
                'content_key' => 'q-'.$suffix, 'explore_category_id' => $categoryId, 'prompt' => 'Pertanyaan '.$suffix.'?',
                'explanation' => 'Pembahasan '.$suffix, 'sort_order' => 1,
                'options' => [
                    ['option_key' => 'a', 'label' => 'Benar '.$suffix, 'is_correct' => true, 'sort_order' => 1],
                    ['option_key' => 'b', 'label' => 'Salah '.$suffix, 'is_correct' => false, 'sort_order' => 2],
                ],
            ]]])->assertOk();
        } elseif ($type === 'semaphore') {
            $letters = $suffix === 'trial' ? ['A', 'B'] : ['A', 'B', 'C'];
            $lessons = [];
            foreach ($letters as $order => $letter) {
                $lessons[] = [
                    'content_key' => 'huruf-'.strtolower($letter), 'explore_category_id' => $categoryId,
                    'title' => 'Huruf '.$letter, 'instruction' => 'Materi '.$letter.' '.$suffix, 'example_text' => null,
                    'sort_order' => $order + 1,
                ];
            }
            $this->putJson(route('admin.dashboard.explore.drafts.semaphore.sync', $releaseId), ['lessons' => $lessons])->assertOk();
        } else {
            $this->putJson(route('admin.dashboard.explore.drafts.checklist.sync', $releaseId), ['items' => [[
                'content_key' => 'skill-'.$suffix, 'explore_category_id' => $categoryId,
                'title' => 'Keterampilan '.$suffix, 'description' => 'Deskripsi '.$suffix,
                'learning_objective' => 'Tujuan '.$suffix, 'instruction' => 'Panduan '.$suffix,
                'mastery_criteria' => 'Kriteria '.$suffix, 'sort_order' => 1,
            ]]])->assertOk();
        }
    }

    private function snapshot(string $type, ExploreRelease $release): array
    {
        return match ($type) {
            'quiz' => $release->fresh()->quizQuestions()->with('options')->get()->map(fn ($item) => [$item->prompt, $item->explanation, $item->options->pluck('label')->all()])->all(),
            'semaphore' => $release->fresh()->semaphoreLessons()->orderBy('sort_order')->get()->pluck('instruction')->all(),
            'checklist' => $release->fresh()->checklistItems()->get()->map(fn ($item) => [$item->title, $item->description, $item->mastery_criteria])->all(),
        };
    }

    private function assertFirstReleaseUnavailable(string $type, int $releaseId): void
    {
        if ($type === 'quiz') {
            $this->get(route('explore.quiz.start', $releaseId))->assertNotFound();
            $this->post(route('explore.quiz.submit', $releaseId), ['answers' => []])->assertNotFound();
        } elseif ($type === 'semaphore') {
            $this->get(route('explore.semaphore.index', ['release' => $releaseId]))->assertNotFound();
        } else {
            $this->get(route('explore.checklist.index', ['release' => $releaseId]))
                ->assertGone();
        }
    }
}
