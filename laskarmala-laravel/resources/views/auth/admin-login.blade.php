<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>Masuk admin | {{ config('app.name', 'pramuka49') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-ink antialiased">
    <main class="container-page flex min-h-[70vh] items-center justify-center py-12">
        <section class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-8 shadow-lg shadow-slate-900/5" aria-labelledby="login-title">
            <div class="mx-auto mb-5 flex h-12 w-12 items-center justify-center rounded-full bg-brand-tint text-brand-deep" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
            </div>
            <h1 id="login-title" class="text-center text-2xl font-bold tracking-tight">Masuk admin</h1>
            <p class="mt-2 text-center text-sm leading-6 text-ink-soft">Khusus pengelola situs Pramuka SMKN 49.</p>

            @if ($loginError)
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $loginError }}</div>
            @endif
            @if (session('otp_sent') || session('otp_resent'))
                <div class="mt-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">Kode verifikasi telah dikirim ke alamat email terdaftar.</div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-7 space-y-5" autocomplete="on">
                    @csrf
                    <div>
                        <label for="username" class="mb-2 block text-sm font-semibold">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="60" required autofocus autocomplete="username" class="block w-full rounded-xl border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-brand-deep focus:ring-brand-deep">
                        @error('username') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="block w-full rounded-xl border-slate-300 px-4 py-3 text-sm shadow-sm focus:border-brand-deep focus:ring-brand-deep">
                        @error('password') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    @error('login') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                    <button type="submit" class="btn btn-primary w-full justify-center">Masuk</button>
            </form>
        </section>
    </main>
    @if ($otpPending && ! $otpModalClosed)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-ink/50 p-4" role="presentation">
            <section class="my-auto w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl sm:p-8" role="dialog" aria-modal="true" aria-labelledby="otp-title" aria-describedby="otp-destination">
                <h2 id="otp-title" class="text-xl font-bold">Masukkan token</h2>
                <div class="mt-4 rounded-xl bg-surface p-4 text-center">
                    <p class="text-sm text-ink-soft">Masukkan token yang dikirim ke</p>
                    <p id="otp-destination" class="mt-1 font-semibold">{{ $otpPending['email_masked'] }}</p>
                </div>
                <form method="POST" action="{{ route('admin.otp.verify') }}" class="mt-5 space-y-4" autocomplete="off">
                    @csrf
                    <div>
                        <label for="code" class="mb-2 block text-sm font-semibold">Masukkan token</label>
                        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required autofocus aria-describedby="otp-help otp-countdown" @disabled($otpExpired) class="block w-full rounded-xl border-slate-300 px-4 py-3 text-center font-mono text-2xl tracking-[0.45em] shadow-sm focus:border-brand-deep focus:ring-brand-deep disabled:bg-slate-100">
                        <p id="otp-help" class="mt-2 text-xs text-ink-soft">Kode 6 angka dan hanya dapat digunakan satu kali.</p>
                        @error('code') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                        @error('otp') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <p id="otp-countdown" class="text-center text-sm text-ink-soft" aria-live="polite"></p>
                    @error('login') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                    <button id="verify-button" type="submit" @disabled($otpExpired) class="btn btn-primary w-full justify-center disabled:cursor-not-allowed disabled:opacity-50">Verifikasi</button>
                </form>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <form method="POST" action="{{ route('admin.otp.resend') }}">
                        @csrf
                        <button id="resend-button" type="submit" @disabled(! $otpExpired) class="btn btn-soft w-full justify-center disabled:cursor-not-allowed disabled:opacity-50">Kirim ulang</button>
                    </form>
                    <form method="POST" action="{{ route('admin.otp.cancel') }}">
                        @csrf
                        <button type="submit" class="btn w-full justify-center border border-slate-300 bg-white text-ink hover:bg-slate-50">Batal</button>
                    </form>
                </div>
            </section>
        </div>
    @endif
    @if ($otpPending && ! $otpExpired)
        <script>
            (() => {
                const expiresAt = {{ (int) $otpPending['otp_expires_at'] }} * 1000;
                const countdown = document.getElementById('otp-countdown');
                const input = document.getElementById('code');
                const verify = document.getElementById('verify-button');
                const resend = document.getElementById('resend-button');
                const update = () => {
                    const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                    if (seconds === 0) {
                        countdown.textContent = 'Kode kedaluwarsa. Kirim ulang untuk mendapatkan kode baru.';
                        input.disabled = true;
                        verify.disabled = true;
                        resend.disabled = false;
                        return;
                    }
                    countdown.textContent = `Kode berlaku ${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
                    window.setTimeout(update, 1000);
                };
                update();
            })();
        </script>
    @endif
</body>
</html>
