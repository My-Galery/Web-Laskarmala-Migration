<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateLocalAdmin extends Command
{
    protected $signature = 'admin:create-local';

    protected $description = 'Create a local admin account through interactive prompts';

    public function handle(): int
    {
        $username = mb_strtolower(trim((string) $this->ask('Username admin')));
        $email = mb_strtolower(trim((string) $this->ask('Email admin')));
        $role = mb_strtolower(trim((string) $this->ask('Role (admin/owner)')));

        $identity = Validator::make(compact('username', 'email', 'role'), [
            'username' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:191'],
            'role' => ['required', 'in:admin,owner'],
        ]);

        if ($identity->fails()) {
            foreach ($identity->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        if (User::query()
            ->whereRaw('LOWER(username) = ?', [$username])
            ->orWhereRaw('LOWER(email) = ?', [$email])
            ->exists()) {
            $this->components->error('Username atau email sudah digunakan. Akun yang ada tidak diubah.');

            return self::FAILURE;
        }

        $password = $this->secret('Password admin');
        $confirmation = $this->secret('Konfirmasi password');

        $credentials = Validator::make(compact('password', 'confirmation'), [
            'password' => ['required', 'string', 'max:255'],
            'confirmation' => ['required', 'string', 'same:password'],
        ]);

        if ($credentials->fails()) {
            foreach ($credentials->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($username, $email, $role, $password): void {
                User::query()->create([
                    'name' => $username,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'role' => $role,
                    'is_active' => true,
                    'failed_attempts' => 0,
                    'locked_until' => null,
                    'last_login_at' => null,
                    'legacy_uuid' => null,
                ]);
            });
        } catch (QueryException) {
            $this->components->error('Akun tidak berhasil dibuat. Periksa koneksi database dan pastikan username/email belum digunakan.');

            return self::FAILURE;
        }

        $this->components->info("Akun admin lokal '{$username}' dengan role '{$role}' berhasil dibuat.");

        return self::SUCCESS;
    }
}
