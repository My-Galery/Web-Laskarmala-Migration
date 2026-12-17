<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEntryRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_admin_entry_redirects_to_the_existing_login_page(): void
    {
        $this->get('/admin')
            ->assertRedirect(route('admin.login'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->get('/admin/login')->assertOk()->assertSee('Masuk admin');
    }

    public function test_authenticated_admin_entry_reaches_dashboard_without_a_redirect_loop(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
            ->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp])
            ->followingRedirects()
            ->get('/admin')
            ->assertOk()
            ->assertSee('Ringkasan konten situs ambalan.')
            ->assertSee('Berita');
    }
}
