<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->role !== 'owner') {
            return to_route('admin.dashboard');
        }

        $admins = User::query()->whereIn('role', ['admin', 'owner'])->orderBy('created_at')
            ->get(['id', 'username', 'email', 'role'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $this->maskEmail($user->email),
                'role' => $user->role,
            ]);

        return view('admin.pengguna.index', [
            'admins' => $admins,
            'saved' => $request->query('saved'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->role !== 'owner') {
            return to_route('admin.dashboard');
        }

        $data = [
            'username' => mb_strtolower(trim((string) $request->input('username'))),
            'password' => (string) $request->input('password'),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ];
        $validator = Validator::make($data, [
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9_.-]+$/'],
            'password' => ['required', 'string', 'min:10', 'max:255'],
            'email' => ['required', 'string', 'max:191', 'regex:/^[^\s@]+@[^\s@]+\.[^\s@]+$/'],
        ], [
            'username.regex' => 'Username 3–30 karakter: huruf kecil, angka, titik, strip, garis bawah.',
            'username.min' => 'Username 3–30 karakter: huruf kecil, angka, titik, strip, garis bawah.',
            'username.max' => 'Username 3–30 karakter: huruf kecil, angka, titik, strip, garis bawah.',
            'password.min' => 'Password minimal 10 karakter.',
            'email.regex' => 'Alamat email tidak valid. Contoh: admin@gmail.com',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except('password'));
        }

        $usernameTaken = User::query()->whereRaw('LOWER(username) = ?', [$data['username']])->exists();
        $emailTaken = User::query()->whereRaw('LOWER(email) = ?', [$data['email']])->exists();
        if ($usernameTaken || $emailTaken) {
            return back()->withInput($request->except('password'))
                ->withErrors(['account' => 'Username atau email sudah dipakai.']);
        }

        try {
            User::query()->create([
                'name' => $data['username'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'admin',
                'is_active' => true,
            ]);
        } catch (QueryException) {
            return back()->withInput($request->except('password'))
                ->withErrors(['account' => 'Gagal menyimpan. Coba lagi.']);
        }

        return to_route('admin.dashboard.pengguna.index', ['saved' => '1']);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->role !== 'owner') {
            return to_route('admin.dashboard');
        }

        if ($user->role === 'admin' && $user->id !== $request->user()->id) {
            User::query()->whereKey($user->id)->where('role', 'admin')->delete();
        }

        return to_route('admin.dashboard.pengguna.index');
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$username, $domain] = explode('@', $email, 2);
        if (mb_strlen($username) <= 2) {
            return mb_substr($username, 0, 1).'*@'.$domain;
        }

        return mb_substr($username, 0, 2).str_repeat('*', min(mb_strlen($username) - 2, 5)).'@'.$domain;
    }
}
