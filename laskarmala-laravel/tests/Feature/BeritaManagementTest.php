<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeritaManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($user)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp]);

        return $user;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Kegiatan Latihan Pramuka',
            'excerpt' => 'Ringkasan kegiatan latihan mingguan Ambalan Laskarmala untuk seluruh anggota.',
            'category' => 'Giat Latihan',
            'date' => '2026-12-12',
            'author' => 'Dewan Ambalan',
            'tags' => 'latihan, pramuka',
            'body' => 'Kegiatan latihan Pramuka berlangsung dengan tertib dan penuh semangat. Para anggota mengikuti materi kepemimpinan, kedisiplinan, kerja sama, serta keterampilan kepramukaan. Pembina memberikan arahan dan contoh praktik yang dapat diterapkan dalam kegiatan harian. Peserta dibagi menjadi beberapa kelompok untuk menyelesaikan tugas bersama. Setiap kelompok menyampaikan hasil diskusi secara bergantian. Kegiatan ditutup dengan evaluasi singkat dan rencana latihan berikutnya. Seluruh peserta diharapkan menerapkan nilai yang telah dipelajari dan menjaga kebersamaan di lingkungan sekolah. Ambalan akan terus menyusun kegiatan bermanfaat bagi anggota dan masyarakat sekitar. Setiap latihan menjadi ruang untuk saling mengenal, mengembangkan rasa tanggung jawab, serta melatih kemampuan bekerja secara teratur. Pembina dan anggota berkomitmen menjaga suasana yang aman, menyenangkan, dan terbuka bagi seluruh peserta.',
            'intent' => 'publish',
            'confirm_warnings' => '1',
        ], $overrides);
    }

    public function test_admin_can_create_edit_and_delete_news_and_slug_stays_stable(): void
    {
        $this->admin();
        $this->post(route('admin.dashboard.berita.store'), $this->payload())->assertRedirect(route('admin.dashboard.berita.index'));
        $item = Berita::query()->firstOrFail();
        $slug = $item->slug;
        $this->assertSame('2026-12-12', $item->published_at->format('Y-m-d'));
        $this->assertSame([['type' => 'p', 'text' => $this->payload()['body']]], $item->content);

        $this->put(route('admin.dashboard.berita.update', $item), $this->payload(['title' => 'Kegiatan Latihan Mingguan Terbaru']))
            ->assertRedirect(route('admin.dashboard.berita.index'));
        $this->assertSame($slug, $item->fresh()->slug);

        $this->delete(route('admin.dashboard.berita.destroy', $item->fresh()))
            ->assertRedirect(route('admin.dashboard.berita.index'));
        $this->assertDatabaseMissing('berita', ['id' => $item->id]);
    }

    public function test_invalid_input_is_rejected_and_quality_check_does_not_save(): void
    {
        $this->admin();
        $this->post(route('admin.dashboard.berita.store'), $this->payload(['title' => 'No']))
            ->assertSessionHasErrors('title');
        $this->assertDatabaseCount('berita', 0);

        $this->post(route('admin.dashboard.berita.store'), $this->payload(['intent' => 'check']))
            ->assertSessionHas('quality_report');
        $this->assertDatabaseCount('berita', 0);
    }

    public function test_admin_routes_require_active_admin_role(): void
    {
        $this->get(route('admin.dashboard.berita.index'))->assertRedirect(route('admin.login'));

        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->actingAs($member)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp])
            ->get(route('admin.dashboard.berita.index'))->assertRedirect(route('admin.login'));
    }

    public function test_public_listing_detail_filter_and_published_visibility(): void
    {
        $published = Berita::query()->create([
            'slug' => 'berita-publik', 'title' => 'Berita Publik', 'excerpt' => 'Ringkasan berita publik untuk pembaca.',
            'category_label' => 'Prestasi', 'published_at' => '2026-12-10 00:00:00', 'author_name' => 'Ambalan',
            'tags' => ['prestasi'], 'content' => [['type' => 'h2', 'text' => 'Hasil'], ['type' => 'p', 'text' => 'Konten berita']], 'status' => 'published',
        ]);
        Berita::query()->create([
            'slug' => 'berita-draft', 'title' => 'Berita Draft', 'excerpt' => 'Ringkasan berita draft.',
            'category_label' => 'Prestasi', 'published_at' => '2026-12-11 00:00:00', 'author_name' => 'Ambalan',
            'tags' => [], 'content' => [['type' => 'p', 'text' => 'Draft']], 'status' => 'draft',
        ]);

        $this->get(route('berita.index'))->assertOk()->assertSee('Berita Publik')->assertDontSee('Berita Draft')
            ->assertSee('h-16', false)->assertSee('container-public', false)->assertSee('lg:flex', false)
            ->assertSee('lg:hidden', false)->assertSee('md:grid-cols-3', false)->assertSee('Jelajahi')
            ->assertSee('Hubungi kami')->assertSee('sm:text-4xl', false)->assertSee('md:inline', false)->assertSee('lg:grid-cols-', false);
        $this->get(route('berita.index', ['kategori' => 'Prestasi']))->assertOk()->assertSee('Berita Publik');
        $this->get(route('berita.show', $published->slug))->assertOk()->assertSee('Hasil')->assertSee('Konten berita');
        $this->get(route('berita.show', 'berita-draft'))->assertNotFound();
        $this->get(route('berita.show', 'unknown'))->assertNotFound();
    }

    public function test_public_empty_state_is_rendered(): void
    {
        $this->get(route('berita.index'))->assertOk()->assertSee('Belum ada warta yang diterbitkan.');
    }

    public function test_admin_views_render_with_source_sized_responsive_shell(): void
    {
        $this->admin();

        $this->get(route('admin.dashboard.berita.index'))->assertOk()->assertSee('Tulis berita')
            ->assertSee('lg:sticky', false)->assertSee('lg:hidden', false)->assertSee('max-w-5xl', false);
        $this->get(route('admin.dashboard.berita.create'))->assertOk()->assertSee('Tulis berita')
            ->assertSee('rows="14"', false)->assertSee('text-sm font-semibold', false);
    }
}
