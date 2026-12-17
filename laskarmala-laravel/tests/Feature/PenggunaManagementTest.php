<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenggunaManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_only_admin_accounts_with_masked_emails_and_source_fields(): void
    {
        $owner = User::factory()->create([
            'username' => 'ownerlead',
            'email' => 'owner@example.test',
            'role' => 'owner',
        ]);
        User::factory()->create([
            'username' => 'newsadmin',
            'email' => 'pramuka49@example.test',
            'role' => 'admin',
        ]);
        User::factory()->create([
            'username' => 'memberuser',
            'email' => 'member@example.test',
            'role' => 'member',
        ]);

        $this->owner($owner)->get(route('admin.dashboard.pengguna.index'))
            ->assertOk()
            ->assertSee('Tambah admin baru. Token masuk dikirim ke alamat email yang didaftarkan di sini.')
            ->assertSee('Username')
            ->assertSee('Password sementara')
            ->assertSee('Alamat email (penerima token masuk)')
            ->assertSee('Daftar admin (2)')
            ->assertSee('ownerlead')
            ->assertSee('ow***@example.test')
            ->assertSee('admin utama')
            ->assertSee('newsadmin')
            ->assertSee('pr*****@example.test')
            ->assertSee('Hapus')
            ->assertDontSee('owner@example.test')
            ->assertDontSee('memberuser')
            ->assertDontSee('member@example.test');
    }

    public function test_owner_can_add_normalized_admin_with_password_hash_and_default_admin_role(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->owner($owner)->post(route('admin.dashboard.pengguna.store'), [
            'username' => '  New.Leader  ',
            'password' => 'temporary1234',
            'email' => '  NEW.ADMIN@Example.Test  ',
        ])->assertRedirect(route('admin.dashboard.pengguna.index', ['saved' => '1']));

        $admin = User::query()->where('username', 'new.leader')->firstOrFail();
        $this->assertSame('new.admin@example.test', $admin->email);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('temporary1234', $admin->password));
        $this->assertDatabaseMissing('otp_challenges', ['user_id' => $admin->id]);
        $this->get(route('admin.dashboard.pengguna.index', ['saved' => '1']))
            ->assertOk()->assertSee('Admin ditambahkan.');
    }

    public function test_owner_form_rejects_invalid_fields_and_case_insensitive_duplicate_accounts(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        User::factory()->create([
            'username' => 'existingadmin',
            'email' => 'existing@example.test',
            'role' => 'admin',
        ]);

        $this->owner($owner)->from(route('admin.dashboard.pengguna.index'))
            ->post(route('admin.dashboard.pengguna.store'), [
                'username' => 'ab', 'password' => 'short', 'email' => 'not-an-email',
            ])->assertRedirect(route('admin.dashboard.pengguna.index'))
            ->assertSessionHasErrors(['username', 'password', 'email']);

        $this->from(route('admin.dashboard.pengguna.index'))
            ->post(route('admin.dashboard.pengguna.store'), [
                'username' => 'EXISTINGADMIN', 'password' => 'temporary1234', 'email' => 'another@example.test',
            ])->assertSessionHasErrors('account');

        $this->from(route('admin.dashboard.pengguna.index'))
            ->post(route('admin.dashboard.pengguna.store'), [
                'username' => 'anotheradmin', 'password' => 'temporary1234', 'email' => 'EXISTING@example.test',
            ])->assertSessionHasErrors('account');

        $this->assertSame(2, User::query()->count());
    }

    public function test_owner_can_delete_non_owner_admin_but_cannot_delete_owner_account(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $admin = User::factory()->create(['role' => 'admin']);
        $otherOwner = User::factory()->create(['role' => 'owner']);

        $this->owner($owner)->delete(route('admin.dashboard.pengguna.destroy', $admin))
            ->assertRedirect(route('admin.dashboard.pengguna.index'));
        $this->assertDatabaseMissing('users', ['id' => $admin->id]);

        $this->delete(route('admin.dashboard.pengguna.destroy', $otherOwner))
            ->assertRedirect(route('admin.dashboard.pengguna.index'));
        $this->assertDatabaseHas('users', ['id' => $otherOwner->id, 'role' => 'owner']);
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'owner']);
    }

    public function test_guests_and_admin_role_cannot_manage_owner_only_users_page_or_actions(): void
    {
        $this->get(route('admin.dashboard.pengguna.index'))->assertRedirect(route('admin.login'));

        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->withSession(['admin_auth_expires_at' => now()->addHour()->timestamp])
            ->get(route('admin.dashboard.pengguna.index'))->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.dashboard.pengguna.store'), [
            'username' => 'forbidden', 'password' => 'temporary1234', 'email' => 'forbidden@example.test',
        ])->assertRedirect(route('admin.dashboard'));
        $this->delete(route('admin.dashboard.pengguna.destroy', $otherAdmin))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('users', ['username' => 'forbidden']);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
    }

    private function owner(User $owner): static
    {
        return $this->actingAs($owner)->withSession([
            'admin_auth_expires_at' => now()->addHour()->timestamp,
        ]);
    }
}
