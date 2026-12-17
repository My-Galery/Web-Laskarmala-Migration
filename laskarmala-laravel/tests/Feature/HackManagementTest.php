<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Hack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HackManagementTest extends TestCase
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
        $words = [];
        for ($index = 0; $index < 120; $index++) {
            $words[] = chr(97 + intdiv($index, 676) % 26).chr(97 + intdiv($index, 26) % 26).chr(97 + $index % 26);
        }
        $steps = array_map(
            fn (array $chunk, int $index): string => 'Langkah '.($index + 1).': '.implode(' ', $chunk),
            array_chunk($words, 40),
            array_keys(array_chunk($words, 40)),
        );

        return array_merge([
            'title' => 'Panduan Sandi Morse',
            'category' => 'sandi',
            'summary' => 'Cara praktis mengingat sandi Morse untuk kegiatan kepramukaan.',
            'steps' => implode("\n", $steps),
            'quick' => 'Ingat pola titik dan garis, lalu latih bertahap.',
            'keywords' => 'morse, sandi, hafalan',
            'intent' => 'publish',
            'confirm_warnings' => '1',
        ], $overrides);
    }

    public function test_admin_can_create_edit_and_delete_hack_and_slug_stays_stable(): void
    {
        $this->admin();
        $this->post(route('admin.dashboard.hacks.store'), $this->payload())
            ->assertRedirect(route('admin.dashboard.hacks.index'));

        $hack = Hack::query()->with('category')->firstOrFail();
        $slug = $hack->slug;
        $this->assertSame('panduan-sandi-morse', $slug);
        $this->assertSame(['morse', 'sandi', 'hafalan'], $hack->keywords);
        $this->assertCount(3, $hack->steps);
        $this->assertSame('sandi', $hack->category->slug);
        $this->assertSame('published', $hack->status);

        $this->put(route('admin.dashboard.hacks.update', $hack), $this->payload(['title' => 'Panduan Sandi Morse Lengkap']))
            ->assertRedirect(route('admin.dashboard.hacks.index'));
        $this->assertSame($slug, $hack->fresh()->slug);

        $this->delete(route('admin.dashboard.hacks.destroy', $hack->fresh()))
            ->assertRedirect(route('admin.dashboard.hacks.index'));
        $this->assertDatabaseMissing('hacks', ['id' => $hack->id]);
    }

    public function test_validation_rejects_invalid_category_short_title_and_insufficient_steps(): void
    {
        $this->admin();
        $this->post(route('admin.dashboard.hacks.store'), $this->payload(['title' => 'Hack', 'category' => 'semua']))
            ->assertSessionHasErrors(['title', 'category']);
        $this->post(route('admin.dashboard.hacks.store'), $this->payload(['steps' => "Hanya satu langkah\n \n"]))
            ->assertSessionHasErrors('steps');
        $this->post(route('admin.dashboard.hacks.store'), $this->payload([
            'steps' => "Satu langkah praktis untuk peserta\nLangkah berikutnya memastikan sandi Morse dapat dipahami dengan benar.",
            'quick' => 'Latihan berkala membantu.',
        ]))->assertSessionHasErrors('quality');
        $this->post(route('admin.dashboard.hacks.store'), $this->payload(['intent' => 'check']))
            ->assertSessionHas('quality_report')->assertSessionHas('status', 'Pemeriksaan selesai; perubahan belum disimpan.');
        $this->assertDatabaseCount('hacks', 0);
    }

    public function test_admin_routes_require_existing_admin_role_middleware(): void
    {
        $this->get(route('admin.dashboard.hacks.index'))->assertRedirect(route('admin.login'));

        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $this->actingAs($member)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp])
            ->get(route('admin.dashboard.hacks.index'))->assertRedirect(route('admin.login'));
    }

    public function test_public_hacks_listing_shows_published_items_and_source_interactions(): void
    {
        $category = Category::query()->create(['type' => 'hacks', 'name' => 'Sandi & Isyarat', 'slug' => 'sandi']);
        $hack = Hack::query()->create([
            'category_id' => $category->id, 'category_label' => $category->name,
            'slug' => 'panduan-morse', 'title' => 'Panduan Morse',
            'summary' => 'Ringkasan panduan Morse untuk anggota Pramuka.',
            'keywords' => ['morse', 'sandi'], 'steps' => ['Kenali pola titik dan garis', 'Latih dengan kata pendek'],
            'quick' => 'Titik dan garis dilatih bertahap.', 'status' => 'published',
        ]);
        Hack::query()->create([
            'slug' => 'hack-draft', 'title' => 'Hack Draft', 'summary' => 'Ringkasan draft yang tidak ditampilkan.',
            'keywords' => [], 'steps' => [], 'quick' => 'Draft', 'status' => 'draft',
        ]);

        $this->get(route('hacks.index'))->assertOk()->assertSee('Panduan Morse')->assertDontSee('Hack Draft')
            ->assertSee('Hacks kepramukaan')
            ->assertSee('Filter kategori')->assertSee('Cari: Morse, Semaphore, Bivak, P3K')
            ->assertSee('window.print()', false)->assertSee('hacksList', false)
            ->assertSee('page-head"><div class="container-public', false)->assertSee('container-public', false)
            ->assertSee('h-16', false)->assertSee('md:grid-cols-2', false)
            ->assertSee('Jelajahi')->assertSee('Hubungi kami')->assertSee('font-display', false);
        $this->assertSame('panduan-morse', $hack->slug);
        $this->get('/hacks/panduan-morse')->assertNotFound();
    }

    public function test_public_empty_state_and_admin_empty_state_are_rendered(): void
    {
        $this->get(route('hacks.index'))->assertOk()->assertSee('Belum ada hack yang diterbitkan.')
            ->assertSee('Materi akan tampil di sini setelah ditambahkan oleh admin ambalan.');
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp]);
        $this->get(route('admin.dashboard.hacks.index'))->assertOk()->assertSee('Tambah hack')
            ->assertSee('Belum ada data.')->assertSee('Berita')->assertSee('Hacks')
            ->assertSee('Dokumentasi')->assertSee('Analitik')->assertSee('Uji sistem')
            ->assertSee('lg:sticky', false)->assertSee('lg:hidden', false)->assertSee('max-w-5xl', false);
        $this->get(route('admin.dashboard.hacks.create'))->assertOk()->assertSee('Langkah-langkah')
            ->assertSee('maxlength="150"', false)->assertSee('Satu langkah per baris')
            ->assertSee('Periksa dulu')->assertSee('name="intent"', false);
    }
}
