<?php

namespace Tests\Feature;

use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExploreChecklistAdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private ExploreModule $module;
    private ExploreRelease $draft;
    private ExploreContentReleaseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->service = app(ExploreContentReleaseService::class);
        $this->module = $this->service->createModule($this->admin, [
            'slug' => 'checklist-security', 'name' => 'Checklist Security', 'type' => 'checklist', 'is_active' => true,
        ]);
        $this->draft = $this->service->createDraft($this->admin, $this->module, ['title' => 'Draft checklist']);
    }

    public function test_guest_cannot_sync_checklist_content(): void
    {
        $this->putJson(route('admin.dashboard.explore.drafts.checklist.sync', $this->draft), [
            'items' => [$this->item()],
        ])->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('explore_checklist_items', 0);
    }

    public function test_member_role_cannot_sync_or_publish_checklist_content(): void
    {
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->actingAs($member)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);

        $this->putJson(route('admin.dashboard.explore.drafts.checklist.sync', $this->draft), [
            'items' => [$this->item()],
        ])->assertRedirect(route('admin.login'));
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $this->draft))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('explore_checklist_items', 0);
        $this->assertSame('draft', $this->draft->fresh()->status);
    }

    public function test_admin_can_sync_valid_draft_items_but_published_release_cannot_be_changed(): void
    {
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);
        $this->putJson(route('admin.dashboard.explore.drafts.checklist.sync', $this->draft), [
            'items' => [$this->item()],
        ])->assertOk()->assertJsonPath('item_count', 1);
        $this->postJson(route('admin.dashboard.explore.drafts.publish', $this->draft))
            ->assertOk()->assertJsonPath('release.status', 'published');

        $this->putJson(route('admin.dashboard.explore.drafts.checklist.sync', $this->draft), [
            'items' => [$this->item('Judul diubah')],
        ])->assertUnprocessable()->assertJsonValidationErrors('release');

        $this->assertDatabaseHas('explore_checklist_items', [
            'explore_release_id' => $this->draft->id,
            'title' => 'Peta dan kompas',
        ]);
    }

    public function test_invalid_item_payload_is_rejected_by_server(): void
    {
        $this->actingAs($this->admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp]);

        $invalid = $this->item();
        $invalid['mastery_criteria'] = '';
        $this->putJson(route('admin.dashboard.explore.drafts.checklist.sync', $this->draft), [
            'items' => [$invalid],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.mastery_criteria');

        $this->assertDatabaseCount('explore_checklist_items', 0);
    }

    private function item(string $title = 'Peta dan kompas'): array
    {
        return [
            'content_key' => 'peta-kompas',
            'title' => $title,
            'description' => 'Materi singkat untuk latihan bersama pembina.',
            'learning_objective' => 'Memahami keterampilan.',
            'instruction' => 'Praktikkan dengan pendampingan.',
            'mastery_criteria' => 'Mampu menjelaskan dan praktik dengan aman.',
            'sort_order' => 1,
        ];
    }
}
