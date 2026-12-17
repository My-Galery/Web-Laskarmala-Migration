<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Galeri;
use App\Models\Hack;
use App\Models\User;
use App\Services\SystemTestRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemTestPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_system_test_explanation_runner_and_manual_checks(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->asUser($owner)->get(route('admin.dashboard.uji.index'))
            ->assertOk()
            ->assertSee('Uji sistem')
            ->assertSee('Jalankan uji sistem')
            ->assertSee('Uji otomatis memeriksa konfigurasi, koneksi, sesi/OTP, pemeriksa konten, route, dan renderer publik memakai hasil aktual.')
            ->assertSee('Transaksi dibatalkan agar konten uji tidak dipublikasikan atau tersimpan permanen.')
            ->assertSee('token 6 angka benar-benar tiba di email admin')
            ->assertSee('Google Analytics &gt; Laporan &gt; Real-time', false)
            ->assertSee('Google Search Console');
    }

    public function test_owner_can_run_read_only_diagnostics_and_results_report_no_data_mutation(): void
    {
        config(['services.google_analytics.measurement_id' => null]);
        $owner = User::factory()->create(['role' => 'owner']);
        $before = [Berita::count(), Hack::count(), Galeri::count()];

        $this->asUser($owner)->postJson(route('admin.dashboard.uji.run'))
            ->assertOk()
            ->assertJsonPath('results.0.group', '1. Konfigurasi')
            ->assertJsonFragment(['name' => 'Koneksi database', 'status' => 'ok', 'detail' => 'Query sederhana berhasil.'])
            ->assertJsonFragment(['name' => 'Google Analytics (GA_MEASUREMENT_ID)', 'status' => 'peringatan'])
            ->assertJsonFragment(['name' => 'Teks baku lolos tanpa temuan', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Kata tidak baku menjadi peringatan', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Konten duplikat diblokir', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Terbit berita percobaan', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Halaman detail dan daftar berita tampil', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Berita muncul di beranda dan sitemap', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Terbit, tampil, edit, dan hapus Hacks', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Unggah dan tampilkan foto dokumentasi', 'status' => 'ok'])
            ->assertJsonFragment(['name' => 'Hapus data dan berkas uji sementara', 'status' => 'ok']);

        $this->assertSame($before, [Berita::count(), Hack::count(), Galeri::count()]);
    }

    public function test_admin_cannot_open_or_run_owner_only_system_tests_and_guest_is_redirected(): void
    {
        $this->get(route('admin.dashboard.uji.index'))->assertRedirect(route('admin.login'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->asUser($admin)->get(route('admin.dashboard.uji.index'))->assertRedirect(route('admin.dashboard'));
        $this->mock(SystemTestRunner::class, fn ($mock) => $mock->shouldNotReceive('run'));
        $this->postJson(route('admin.dashboard.uji.run'))
            ->assertForbidden()
            ->assertJsonPath('results.0.group', 'Akses')
            ->assertJsonPath('results.0.status', 'gagal');
    }

    private function asUser(User $user): static
    {
        return $this->actingAs($user)->withSession([
            'admin_auth_expires_at' => now()->addHour()->timestamp,
        ]);
    }
}
