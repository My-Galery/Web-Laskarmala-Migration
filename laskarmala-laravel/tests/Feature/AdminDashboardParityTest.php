<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Galeri;
use App\Models\Hack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_live_counts_recent_news_and_shortcuts_for_owner(): void
    {
        $owner = User::factory()->create(['username' => 'owner', 'role' => 'owner']);
        User::factory()->create(['role' => 'admin']);
        Berita::query()->create([
            'slug' => 'dashboard-news', 'title' => 'Berita dashboard terbaru', 'excerpt' => 'Ringkasan berita untuk dashboard admin.',
            'category_label' => 'Giat Latihan', 'published_at' => now(), 'author_name' => 'Ambalan',
            'tags' => [], 'content' => [['type' => 'p', 'text' => 'Isi berita uji.']], 'status' => 'published',
        ]);
        Hack::query()->create([
            'slug' => 'dashboard-hack', 'title' => 'Hack dashboard', 'category_label' => 'Sandi', 'summary' => 'Ringkasan hack.',
            'keywords' => [], 'steps' => ['Langkah satu'], 'quick' => 'Ringkas.', 'status' => 'published',
        ]);
        Galeri::query()->create(['title' => 'Foto dashboard', 'type' => 'foto', 'legacy_url' => 'https://example.test/foto.png', 'sort_order' => 0]);

        $this->asUser($owner)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Halo, owner')
            ->assertSee('Ringkasan konten situs ambalan.')
            ->assertSee('Berita dashboard terbaru')
            ->assertSee('Dokumentasi')
            ->assertSee('1')
            ->assertSee('Admin')
            ->assertSee('Tambah hack')
            ->assertSee('Unggah dokumentasi')
            ->assertSee('Lihat analitik')
            ->assertSee('lg:grid-cols-[2fr_1fr]', false);
    }

    public function test_admin_dashboard_hides_owner_only_admin_count_and_uses_empty_news_state(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->asUser($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Halo, '.$admin->username)
            ->assertSee('Belum ada berita. Mulai dengan menulis berita pertama.')
            ->assertDontSee('admin.dashboard.pengguna')
            ->assertDontSee('<p class="mt-3 text-3xl font-extrabold">0</p><p class="text-sm text-ink-soft">Admin</p>', false);
    }

    private function asUser(User $user): static
    {
        return $this->actingAs($user)->withSession([
            'admin_auth_expires_at' => now()->addHour()->timestamp,
        ]);
    }
}
