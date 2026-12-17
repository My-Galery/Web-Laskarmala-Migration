<?php

namespace Tests\Feature;

use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendingFormFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_content_and_user_forms_expose_pending_feedback_without_changing_normal_labels(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true]);
        $this->actingAs($owner)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp]);

        foreach ([
            [route('admin.dashboard.berita.create'), 'Terbitkan berita', 'Memeriksa…'],
            [route('admin.dashboard.hacks.create'), 'Tambah hack', 'Memeriksa…'],
            [route('admin.dashboard.galeri.create'), 'Tambah dokumentasi', 'Memeriksa…'],
            [route('admin.dashboard.galeri.album.create'), 'Tambah album', 'Menyimpan…'],
            [route('admin.dashboard.pengguna.index'), 'Tambah admin', 'Menyimpan…'],
        ] as [$url, $normalLabel, $pendingLabel]) {
            $this->get($url)->assertOk()
                ->assertSee('data-pending-form', false)
                ->assertSee('data-pending-label="'.$pendingLabel.'"', false)
                ->assertSee('data-pending-text>'.$normalLabel, false);
        }
    }

    public function test_admin_login_form_has_the_source_pending_label_and_invalid_credentials_restore_the_normal_form(): void
    {
        $this->get(route('admin.login'))->assertOk()
            ->assertSee('data-pending-form', false)
            ->assertSee('data-pending-label="Memeriksa…"', false)
            ->assertSee('data-pending-text>Masuk', false);

        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'username' => 'nonexistent-admin',
            'password' => 'incorrect-password',
        ])->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('login');

        $this->get(route('admin.login'))->assertOk()
            ->assertSee('data-pending-form', false)
            ->assertSee('data-pending-text>Masuk', false);
    }

    public function test_content_validation_failure_returns_to_the_normal_submit_label(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->withSession(['admin_auth_expires_at' => now()->addHours(8)->timestamp]);

        $this->from(route('admin.dashboard.berita.create'))
            ->post(route('admin.dashboard.berita.store'), ['intent' => 'publish', 'title' => 'X'])
            ->assertRedirect(route('admin.dashboard.berita.create'))
            ->assertSessionHasErrors();

        $this->get(route('admin.dashboard.berita.create'))->assertOk()
            ->assertSee('data-pending-label="Memeriksa…"', false)
            ->assertSee('data-pending-text>Terbitkan berita', false);
    }

    public function test_otp_verify_and_resend_forms_have_their_own_pending_feedback(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $challenge = OtpChallenge::query()->create([
            'user_id' => $user->id,
            'code_hash' => str_repeat('a', 64),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'purpose' => 'admin_login',
        ]);
        $session = ['admin_otp' => [
            'user_id' => $user->id,
            'challenge_id' => $challenge->id,
            'nonce' => str_repeat('n', 64),
            'email_masked' => 'ad***@example.test',
            'otp_expires_at' => now()->addMinutes(5)->timestamp,
            'pending_expires_at' => now()->addMinutes(30)->timestamp,
        ]];

        $this->withSession($session)->get(route('admin.login'))->assertOk()
            ->assertSee('id="otp-verification"', false)
            ->assertSee('data-pending-form', false)
            ->assertSee('data-pending-label="Memeriksa…"', false)
            ->assertSee('data-pending-text>Verifikasi', false);

        $challenge->update(['expires_at' => now()->subMinute()]);
        $this->withSession($session)->get(route('admin.login'))->assertOk()
            ->assertSee('id="resend-form"', false)
            ->assertSee('data-pending-label="Mengirim ulang…"', false)
            ->assertSee('data-pending-text>Kirim ulang kode', false);
    }
}
