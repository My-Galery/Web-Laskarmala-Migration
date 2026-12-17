<?php

namespace Tests\Feature;

use App\Models\ExploreModule;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExploreChecklistPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_checklist_route_returns_gone_without_deleting_saved_content(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $content = app(ExploreContentReleaseService::class);
        $module = $content->createModule($admin, [
            'slug' => 'checklist-lama', 'name' => 'Checklist lama', 'type' => 'checklist', 'is_active' => true,
        ]);
        $draft = $content->createDraft($admin, $module, ['title' => 'Rilis arsip']);
        $content->syncChecklistItems($admin, $draft, [[
            'content_key' => 'simpul', 'title' => 'Simpul', 'description' => 'Materi tersimpan.',
            'learning_objective' => 'Mengenali simpul.', 'instruction' => 'Pelajari.',
            'mastery_criteria' => 'Dapat menjelaskan.', 'sort_order' => 1,
        ]]);
        $release = $content->publish($admin, $draft);

        $this->get(route('explore.checklist.index'))->assertGone();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/jelajahi/checklist');
        $this->assertDatabaseHas('explore_modules', ['id' => $module->id, 'type' => 'checklist']);
        $this->assertDatabaseHas('explore_releases', ['id' => $release->id, 'status' => 'published']);
        $this->assertDatabaseHas('explore_checklist_items', ['explore_release_id' => $release->id, 'content_key' => 'simpul']);
    }
}
