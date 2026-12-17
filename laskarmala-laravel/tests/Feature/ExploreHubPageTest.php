<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\Hack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExploreHubPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_explore_and_page_has_seo_metadata_and_navigation_links(): void
    {
        config(['app.url' => 'https://pramuka49.example/']);

        $this->get('/jelajahi')
            ->assertOk()
            ->assertSee('Jelajahi, pelajari, praktikkan.')
            ->assertSee('<title>Explore Pramuka49 | Belajar dan berlatih kepramukaan</title>', false)
            ->assertSee('<link rel="canonical" href="https://pramuka49.example/jelajahi">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('href="'.url('/jelajahi').'"', false)
            ->assertSee('href="'.route('explore.index').'"', false);
    }

    public function test_only_active_supported_modules_are_listed_and_only_published_release_version_is_shown(): void
    {
        $quiz = $this->module('kuis-pramuka', 'Kuis Pramuka', 'quiz');
        $this->release($quiz, 1, 2, 'published', 'Rilis publik');
        $this->release($quiz, 9, 9, 'draft', 'Catatan admin draft');

        $inactive = $this->module('semaphore-nonaktif', 'Semaphore Nonaktif', 'semaphore', false);
        $this->release($inactive, 1, 0, 'published', 'Jangan tampil');

        $unknown = $this->module('checklist-mendatang', 'Checklist Mendatang', 'checklist');
        $this->release($unknown, 1, 0, 'published', 'Belum masuk fase ini');

        $this->get('/jelajahi')
            ->assertOk()
            ->assertSee('Kuis Pramuka')
            ->assertSee('Konten v1.2')
            ->assertSee(route('explore.quiz.index'))
            ->assertDontSee('v9.9')
            ->assertDontSee('Catatan admin draft')
            ->assertDontSee('Semaphore Nonaktif')
            ->assertDontSee('Checklist Mendatang')
            ->assertDontSee(route('explore.checklist.index'));
    }

    public function test_active_module_without_published_release_has_no_invented_version(): void
    {
        $module = $this->module('simulator-semaphore', 'Simulator Semaphore', 'semaphore');
        $this->release($module, 1, 0, 'draft', 'Catatan rilis yang belum terbit');

        $this->get('/jelajahi')
            ->assertOk()
            ->assertSee('Simulator Semaphore')
            ->assertSee('Konten sedang disiapkan')
            ->assertDontSee('Catatan rilis yang belum terbit')
            ->assertDontSee('v1.0');
    }

    public function test_recommendations_use_published_news_and_hacks_with_existing_detail_targets(): void
    {
        Berita::query()->create([
            'slug' => 'warta-terbit', 'title' => 'Warta Terbit Explore', 'excerpt' => 'Ringkasan berita.',
            'published_at' => now(), 'author_name' => 'Admin', 'tags' => [], 'content' => [], 'status' => 'published',
        ]);
        Berita::query()->create([
            'slug' => 'warta-draft', 'title' => 'Warta Draft Rahasia', 'excerpt' => 'Belum terbit.',
            'author_name' => 'Admin', 'tags' => [], 'content' => [], 'status' => 'draft',
        ]);
        Hack::query()->create([
            'slug' => 'simpul-terbit', 'title' => 'Trik Simpul Terbit', 'summary' => 'Ringkasan hacks.',
            'steps' => [], 'quick' => 'Ringkas.', 'keywords' => [], 'status' => 'published',
        ]);
        Hack::query()->create([
            'slug' => 'hack-draft', 'title' => 'Hack Draft Rahasia', 'summary' => 'Belum terbit.',
            'steps' => [], 'quick' => 'Belum terbit.', 'keywords' => [], 'status' => 'draft',
        ]);

        $this->get('/jelajahi')
            ->assertOk()
            ->assertSee('Warta Terbit Explore')
            ->assertSee('href="'.route('berita.show', 'warta-terbit').'"', false)
            ->assertSee('Trik Simpul Terbit')
            ->assertSee('href="'.route('hacks.index').'#simpul-terbit"', false)
            ->assertDontSee('Warta Draft Rahasia')
            ->assertDontSee('Hack Draft Rahasia');
    }

    public function test_empty_modules_news_and_hacks_have_clear_empty_states(): void
    {
        $this->get('/jelajahi')
            ->assertOk()
            ->assertSee('Modul sedang disiapkan')
            ->assertSee('Belum ada warta yang diterbitkan.')
            ->assertSee('Belum ada hacks yang diterbitkan.');
    }

    public function test_explore_hub_is_in_public_sitemap_without_admin_or_draft_urls(): void
    {
        config(['app.url' => 'https://pramuka49.example/']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('https://pramuka49.example/jelajahi')
            ->assertDontSee('/admin/dashboard/explore')
            ->assertDontSee('/draft');
    }

    private function module(string $slug, string $name, string $type, bool $active = true): ExploreModule
    {
        return ExploreModule::query()->create([
            'slug' => $slug,
            'name' => $name,
            'type' => $type,
            'is_active' => $active,
            'sort_order' => 1,
        ]);
    }

    private function release(ExploreModule $module, int $major, int $minor, string $status, string $title): ExploreRelease
    {
        $id = DB::table('explore_releases')->insertGetId([
            'explore_module_id' => $module->id,
            'version_major' => $status === 'published' ? $major : null,
            'version_minor' => $status === 'published' ? $minor : null,
            'title' => $title,
            'status' => $status,
            'released_at' => $status === 'published' ? now() : null,
            'created_by_username' => 'admin',
            'published_by_username' => $status === 'published' ? 'admin' : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ExploreRelease::query()->findOrFail($id);
    }
}
