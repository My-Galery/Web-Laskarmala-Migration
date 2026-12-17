<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalitikPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_analytics_guide_and_unconfigured_tracking_state(): void
    {
        config(['services.google_analytics.measurement_id' => null]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->asAdmin($admin)->get(route('admin.dashboard.analitik.index'))
            ->assertOk()
            ->assertSee('Data kunjungan dikumpulkan oleh Google Analytics 4 dan dilihat di situs Google.')
            ->assertSee('belum aktif')
            ->assertSee('GA_MEASUREMENT_ID')
            ->assertSee('page_view')
            ->assertSee('baca_berita')
            ->assertSee('lihat_hack')
            ->assertSee('salin_hack')
            ->assertSee('Custom definitions')
            ->assertSee('Berita terpopuler:')
            ->assertSee('Pengunjung real-time:')
            ->assertSee('https://analytics.google.com/');
    }

    public function test_owner_sees_active_tracking_id_only_when_id_matches_source_format(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        config(['services.google_analytics.measurement_id' => 'G-ABC123XYZ9']);

        $this->asAdmin($owner)->get(route('admin.dashboard.analitik.index'))
            ->assertOk()->assertSee('aktif')->assertSee('Measurement ID G-ABC123XYZ9 terpasang di situs publik.')
            ->assertSee('Halaman admin tidak dilacak.');

        config(['services.google_analytics.measurement_id' => 'invalid-id']);
        $this->get(route('admin.dashboard.analitik.index'))
            ->assertOk()->assertSee('belum aktif')->assertDontSee('Measurement ID invalid-id');
    }

    public function test_analytics_route_requires_existing_admin_authentication(): void
    {
        $this->get(route('admin.dashboard.analitik.index'))->assertRedirect(route('admin.login'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp])
            ->get(route('admin.dashboard.analitik.index'))->assertOk();
    }

    private function asAdmin(User $user): static
    {
        return $this->actingAs($user)->withSession([
            'admin_auth_expires_at' => now()->addHour()->timestamp,
        ]);
    }
}
