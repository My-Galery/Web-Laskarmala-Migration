<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateLocalAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_active_admin_and_hashes_the_password(): void
    {
        $this->artisan('admin:create-local')
            ->expectsQuestion('Username admin', '  LocalLeader  ')
            ->expectsQuestion('Email admin', 'Leader@Example.test')
            ->expectsQuestion('Role (admin/owner)', 'admin')
            ->expectsQuestion('Password admin', 'synthetic-local-password')
            ->expectsQuestion('Konfirmasi password', 'synthetic-local-password')
            ->expectsOutputToContain("Akun admin lokal 'localleader' dengan role 'admin' berhasil dibuat.")
            ->assertSuccessful();

        $user = User::query()->where('username', 'localleader')->firstOrFail();

        $this->assertSame('localleader', $user->name);
        $this->assertSame('leader@example.test', $user->email);
        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame(0, $user->failed_attempts);
        $this->assertNull($user->locked_until);
        $this->assertTrue(Hash::check('synthetic-local-password', $user->password));
        $this->assertNotSame('synthetic-local-password', $user->password);
        $this->assertSame(0, $user->otpChallenges()->count());
    }

    public function test_command_accepts_the_owner_role(): void
    {
        $this->artisan('admin:create-local')
            ->expectsQuestion('Username admin', 'localowner')
            ->expectsQuestion('Email admin', 'owner@example.test')
            ->expectsQuestion('Role (admin/owner)', 'owner')
            ->expectsQuestion('Password admin', 'synthetic-owner-password')
            ->expectsQuestion('Konfirmasi password', 'synthetic-owner-password')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'username' => 'localowner',
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_username_or_email_is_rejected_without_overwriting_existing_account(): void
    {
        $existing = User::factory()->create([
            'username' => 'existingadmin',
            'email' => 'existing@example.test',
            'password' => Hash::make('original-synthetic-password'),
            'role' => 'owner',
            'is_active' => false,
        ]);
        $existingHash = $existing->password;

        $this->artisan('admin:create-local')
            ->expectsQuestion('Username admin', 'EXISTINGADMIN')
            ->expectsQuestion('Email admin', 'different@example.test')
            ->expectsQuestion('Role (admin/owner)', 'admin')
            ->expectsOutputToContain('Username atau email sudah digunakan. Akun yang ada tidak diubah.')
            ->assertFailed();

        $this->artisan('admin:create-local')
            ->expectsQuestion('Username admin', 'anotheradmin')
            ->expectsQuestion('Email admin', 'EXISTING@example.test')
            ->expectsQuestion('Role (admin/owner)', 'admin')
            ->expectsOutputToContain('Username atau email sudah digunakan. Akun yang ada tidak diubah.')
            ->assertFailed();

        $existing->refresh();
        $this->assertSame($existingHash, $existing->password);
        $this->assertSame('owner', $existing->role);
        $this->assertFalse($existing->is_active);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_role_and_mismatched_password_do_not_create_an_account(): void
    {
        $this->artisan('admin:create-local')
            ->expectsQuestion('Username admin', 'badrole')
            ->expectsQuestion('Email admin', 'badrole@example.test')
            ->expectsQuestion('Role (admin/owner)', 'member')
            ->assertFailed();

        $this->artisan('admin:create-local')
            ->expectsQuestion('Username admin', 'mismatch')
            ->expectsQuestion('Email admin', 'mismatch@example.test')
            ->expectsQuestion('Role (admin/owner)', 'admin')
            ->expectsQuestion('Password admin', 'synthetic-password-one')
            ->expectsQuestion('Konfirmasi password', 'synthetic-password-two')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
