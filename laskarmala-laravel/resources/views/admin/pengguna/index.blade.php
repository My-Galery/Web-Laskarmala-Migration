@extends('layouts.berita-admin')
@section('title', 'Admin')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight">Admin</h1>
    <p class="mt-1 text-sm text-ink-soft">Tambah admin baru. Token masuk dikirim ke alamat email yang didaftarkan di sini.</p>
</div>

@if($saved)<p role="status" class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Admin ditambahkan.</p>@endif

<form method="POST" action="{{ route('admin.dashboard.pengguna.store') }}" data-pending-form>
    @csrf
    <div class="grid max-w-xl gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div>
            <label for="username" class="block text-sm font-semibold">Username</label>
            <input id="username" name="username" type="text" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_.-]+" value="{{ old('username') }}" autocomplete="off" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-brand-deep">
            @error('username')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-semibold">Password sementara</label>
            <input id="password" name="password" type="password" required minlength="10" maxlength="255" autocomplete="new-password" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-brand-deep">
            <p class="mt-1 text-xs text-ink-soft">Minimal 10 karakter. Sampaikan langsung ke admin baru.</p>
            @error('password')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="block text-sm font-semibold">Alamat email (penerima token masuk)</label>
            <input id="email" name="email" type="email" required maxlength="191" value="{{ old('email') }}" autocomplete="email" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-brand-deep">
            <p class="mt-1 text-xs text-ink-soft">Contoh: admin@gmail.com</p>
            @error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>
        @if($errors->has('account'))<p role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $errors->first('account') }}</p>@endif
        <div><button type="submit" class="btn btn-primary" data-pending-label="Menyimpan…"><span data-pending-text>Tambah admin</span></button></div>
    </div>
</form>

<h2 class="mb-3 mt-10 font-bold">Daftar admin ({{ $admins->count() }})</h2>
<ul class="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
    @foreach($admins as $admin)
        <li class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
            <span class="min-w-0"><span class="font-semibold">{{ $admin['username'] }}</span> <span class="text-ink-soft">· {{ $admin['email'] }} · {{ $admin['role'] === 'owner' ? 'admin utama' : 'admin' }}</span></span>
            @if($admin['role'] !== 'owner')
                <form method="POST" action="{{ route('admin.dashboard.pengguna.destroy', $admin['id']) }}" onsubmit="return confirm('Hapus item ini? Tindakan tidak bisa dibatalkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" aria-label="Hapus" title="Hapus" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-ink-soft hover:bg-red-50 hover:text-red-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-.8 14H5.8L5 6m4 4v6m6-6v6"/></svg>
                    </button>
                </form>
            @endif
        </li>
    @endforeach
</ul>
@endsection
