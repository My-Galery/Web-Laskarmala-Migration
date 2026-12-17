<?php

namespace Tests\Feature;

use App\Models\ExploreCategory;
use App\Models\ExploreModule;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExploreAdminEditorTest extends TestCase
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

    public function test_guest_and_member_cannot_open_explore_admin_editor(): void
    {
        $module = $this->module('quiz');
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Private draft']);
        $this->get(route('admin.dashboard.explore.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.dashboard.explore.releases.show', $draft))->assertRedirect(route('admin.login'));
        $this->deleteJson(route('admin.dashboard.explore.drafts.destroy', $draft))->assertRedirect(route('admin.login'));

        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->actingAs($member)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
        $this->get(route('admin.dashboard.explore.index'))->assertRedirect(route('admin.login'));
        $this->deleteJson(route('admin.dashboard.explore.drafts.destroy', $draft))->assertRedirect(route('admin.login'));
        $this->assertDatabaseHas('explore_releases', ['id' => $draft->id, 'status' => 'draft']);
    }

    public function test_admin_can_open_summary_module_and_draft_editor_with_real_counts(): void
    {
        $module = $this->module('quiz');
        $this->content->createCategory($this->admin, $module, ['name' => 'Dasar', 'slug' => 'dasar', 'sort_order' => 1]);
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Draft Editor Explore']);
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);

        $this->get(route('admin.dashboard.explore.index'))->assertOk()->assertSee('Kuis Pramuka')->assertSee('Draft')->assertSee('Aktivitas terbaru');
        $this->get(route('admin.dashboard.explore.modules.show', $module))->assertOk()->assertSee('Kategori')->assertSee('Riwayat release')->assertSee('Kuis Pramuka');
        $this->get(route('admin.dashboard.explore.releases.show', $draft))->assertOk()->assertSee('data-explore-editor', false)->assertSee('Preview draft')->assertSee('Terbitkan release');
        $this->getJson(route('admin.dashboard.explore.drafts.preview', $draft))->assertOk()->assertJsonPath('release.status', 'draft');
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'draft.previewed', 'explore_release_id' => $draft->id]);
    }

    public function test_checklist_is_hidden_from_admin_module_menu_and_cannot_be_created_again(): void
    {
        $legacy = $this->module('checklist');
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);

        $this->get(route('admin.dashboard.explore.index'))->assertOk()
            ->assertDontSee(route('admin.dashboard.explore.modules.show', $legacy), false);
        $this->postJson(route('admin.dashboard.explore.modules.store'), [
            'slug' => 'checklist-baru', 'name' => 'Checklist baru', 'type' => 'checklist',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->assertDatabaseHas('explore_modules', ['id' => $legacy->id, 'type' => 'checklist']);
        $this->assertDatabaseMissing('explore_modules', ['slug' => 'checklist-baru']);
    }

    public function test_owner_can_open_editor_and_published_release_page_is_read_only(): void
    {
        $module = $this->module('quiz');
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Snapshot kuis']);
        $this->content->syncQuizQuestions($this->admin, $draft, [[
            'content_key' => 'tri-satya', 'prompt' => 'Apa janji Pramuka?', 'sort_order' => 1,
            'options' => [
                ['option_key' => 'a', 'label' => 'Tri Satya', 'is_correct' => true, 'sort_order' => 1],
                ['option_key' => 'b', 'label' => 'Dasa Darma', 'is_correct' => false, 'sort_order' => 2],
            ],
        ]]);
        $published = $this->content->publish($this->admin, $draft);
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);

        $this->get(route('admin.dashboard.explore.modules.show', $module))->assertOk();
        $this->get(route('admin.dashboard.explore.releases.show', $published))->assertOk()
            ->assertSee('Snapshot published · hanya baca')->assertSee('Tri Satya')->assertDontSee('data-explore-editor', false)
            ->assertDontSee('Terbitkan release');
    }

    public function test_module_status_and_category_updates_use_service_and_write_audit(): void
    {
        $module = $this->module('checklist');
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
        $this->patchJson(route('admin.dashboard.explore.modules.update', $module), ['is_active' => false, 'sort_order' => 4])
            ->assertOk()->assertJsonPath('module.is_active', false);
        $categoryId = $this->postJson(route('admin.dashboard.explore.categories.store', $module), [
            'name' => 'Navigasi', 'slug' => 'navigasi', 'sort_order' => 1,
        ])->assertCreated()->json('category.id');
        $category = ExploreCategory::query()->findOrFail($categoryId);
        $this->patchJson(route('admin.dashboard.explore.categories.update', [$module, $category]), [
            'name' => 'Navigasi Darat', 'slug' => 'navigasi-darat', 'description' => 'Materi navigasi.', 'sort_order' => 2,
        ])->assertOk()->assertJsonPath('category.name', 'Navigasi Darat');

        $this->assertDatabaseHas('explore_modules', ['id' => $module->id, 'is_active' => false, 'sort_order' => 4]);
        $this->assertDatabaseHas('explore_categories', ['id' => $categoryId, 'slug' => 'navigasi-darat']);
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'module.updated', 'explore_module_id' => $module->id]);
        $this->assertDatabaseHas('explore_content_audits', ['action' => 'category.updated', 'explore_module_id' => $module->id]);
    }

    public function test_category_from_another_module_cannot_be_updated_through_route_binding(): void
    {
        $first = $this->module('quiz');
        $second = $this->module('semaphore');
        $category = $this->content->createCategory($this->admin, $first, ['name' => 'Kuis', 'slug' => 'kuis', 'sort_order' => 1]);
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
        $this->patchJson(route('admin.dashboard.explore.categories.update', [$second, $category]), [
            'name' => 'Dipindahkan', 'slug' => 'dipindahkan',
        ])->assertNotFound();
        $this->assertSame('Kuis', $category->fresh()->name);
    }

    public function test_admin_can_delete_a_draft_and_audit_is_retained_but_published_release_is_protected(): void
    {
        $module = $this->module('quiz');
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Draft sementara']);
        $publishedDraft = $this->content->createDraft($this->admin, $module, ['title' => 'Snapshot']);
        $this->content->syncQuizQuestions($this->admin, $publishedDraft, [[
            'content_key' => 'contoh', 'prompt' => 'Contoh?', 'sort_order' => 1,
            'options' => [
                ['option_key' => 'a', 'label' => 'Benar', 'is_correct' => true, 'sort_order' => 1],
                ['option_key' => 'b', 'label' => 'Salah', 'is_correct' => false, 'sort_order' => 2],
            ],
        ]]);
        $published = $this->content->publish($this->admin, $publishedDraft);
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);

        $this->deleteJson(route('admin.dashboard.explore.drafts.destroy', $draft))
            ->assertOk()->assertJsonPath('deleted', true);
        $this->assertDatabaseMissing('explore_releases', ['id' => $draft->id]);
        $this->assertDatabaseHas('explore_content_audits', [
            'explore_module_id' => $module->id,
            'explore_release_id' => null,
            'action' => 'draft.deleted',
            'subject_key' => (string) $draft->id,
        ]);

        $this->deleteJson(route('admin.dashboard.explore.drafts.destroy', $published))
            ->assertUnprocessable();
        $this->assertDatabaseHas('explore_releases', ['id' => $published->id, 'status' => 'published']);
        $this->assertSame('Snapshot', $published->fresh()->title);
    }

    public function test_semaphore_sync_rejects_unsupported_or_semantically_duplicate_letters(): void
    {
        $module = $this->module('semaphore');
        $draft = $this->content->createDraft($this->admin, $module, ['title' => 'Sandi']);
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
        $this->putJson(route('admin.dashboard.explore.drafts.semaphore.sync', $draft), ['lessons' => [
            ['content_key' => 'huruf-a', 'title' => 'Huruf A', 'instruction' => 'Panduan.', 'sort_order' => 1],
            ['content_key' => 'A', 'title' => 'Alias A', 'instruction' => 'Panduan.', 'sort_order' => 2],
        ]])->assertUnprocessable()->assertJsonValidationErrors('lessons.1.content_key');
        $this->putJson(route('admin.dashboard.explore.drafts.semaphore.sync', $draft), ['lessons' => [
            ['content_key' => 'sandi-tidak-valid', 'title' => 'Salah', 'instruction' => 'Panduan.', 'sort_order' => 1],
        ]])->assertUnprocessable()->assertJsonValidationErrors('lessons.0.content_key');
        $this->assertDatabaseCount('explore_semaphore_lessons', 0);
    }

    private function module(string $type): ExploreModule
    {
        return $this->content->createModule($this->admin, [
            'slug' => $type.'-module', 'name' => ucfirst($type).' Pramuka', 'type' => $type, 'is_active' => true, 'sort_order' => 1,
        ]);
    }
}
