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
    <main class="container-page grid min-h-[70vh] place-items-center py-16">
        <section class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-8 shadow-sm" aria-labelledby="login-title">
            <div class="grid h-11 w-11 place-items-center rounded-xl bg-brand-tint text-brand-deep" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
            </div>
            <h1 id="login-title" class="mt-4 text-2xl font-extrabold">Masuk admin</h1>
            <p class="mt-1 text-sm text-ink-soft">Khusus pengelola situs Pramuka SMKN 49.</p>

            @if ($loginError)
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $loginError }}</div>
            @endif
            @if (session('otp_sent') || session('otp_resent'))
                <div class="mt-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">Kode verifikasi telah dikirim ke alamat email terdaftar.</div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6" autocomplete="on" data-pending-form>
                    @csrf
                    <div>
                        <label for="username" class="block text-sm font-semibold">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}" maxlength="60" required autofocus autocomplete="username" class="mt-1 block w-full rounded-xl border-slate-300 px-4 py-3 focus:border-brand-deep focus:ring-brand-deep">
                        @error('username') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="mt-4">
                        <label for="password" class="block text-sm font-semibold">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1 block w-full rounded-xl border-slate-300 px-4 py-3 focus:border-brand-deep focus:ring-brand-deep">
                        @error('password') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    @error('login') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                    <button type="submit" class="btn btn-primary mt-6 w-full disabled:opacity-60" data-pending-label="Memeriksa…"><span data-pending-text>Masuk</span></button>
            </form>
        </section>
    </main>
    @if ($otpPending && ! $otpModalClosed)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-ink/50 p-4" role="presentation">
            <section class="my-auto w-full max-w-sm rounded-2xl bg-white p-8 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="otp-title" aria-describedby="otp-destination">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-tint text-brand-deep" aria-hidden="true"><svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span>
                <h2 id="otp-title" class="mt-4 text-xl font-extrabold">Masukkan token</h2>
                <p id="otp-destination" class="mt-1 text-sm text-ink-soft">Kode 6 angka sudah dikirim ke email {{ $otpPending['email_masked'] }}.</p>
                <form id="otp-verification" method="POST" action="{{ route('admin.otp.verify') }}" class="mt-3 space-y-4" autocomplete="off" data-pending-form>
                    @csrf
                    <div>
                        <p id="otp-countdown" class="mb-3 flex items-center justify-center rounded-lg py-1.5 text-sm font-semibold text-brand-deep" aria-live="polite"></p>
                        <label for="code" class="sr-only">Token</label>
                        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required autofocus aria-describedby="otp-help otp-countdown" @disabled($otpExpired) class="block w-full rounded-xl border-slate-300 px-4 py-3 text-center text-2xl font-bold tracking-[0.5em] focus:border-brand-deep focus:ring-brand-deep disabled:bg-slate-50 disabled:text-slate-400">
                        <p id="otp-help" class="mt-2 text-xs text-ink-soft">Kode 6 angka dan hanya dapat digunakan satu kali.</p>
                        @error('code') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                        @error('otp') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
                    </div>
                    @error('login') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
                </form>
                <div class="mt-5 flex flex-col gap-2">
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('admin.otp.cancel') }}" class="flex-1">
                            @csrf
                            <button type="submit" class="btn btn-soft w-full">Batal</button>
                        </form>
                        <button form="otp-verification" id="verify-button" type="submit" @disabled($otpExpired) class="btn btn-primary flex-1 disabled:cursor-not-allowed disabled:opacity-50" data-pending-label="Memeriksa…"><span data-pending-text>Verifikasi</span></button>
                    </div>
                    <form id="resend-form" method="POST" action="{{ route('admin.otp.resend') }}" @class(['mt-2', 'hidden' => ! $otpExpired]) data-pending-form>
                        @csrf
                        <button id="resend-button" type="submit" @disabled(! $otpExpired) class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-brand-deep/20 bg-brand-tint/40 py-2.5 text-sm font-bold text-brand-deep hover:bg-brand-tint disabled:opacity-60" data-pending-label="Mengirim ulang…"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg><span data-pending-text>Kirim ulang kode</span></button>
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
                const resendForm = document.getElementById('resend-form');
                const update = () => {
                    const seconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                    if (seconds === 0) {
                    countdown.textContent = 'Token telah kedaluwarsa';
                        countdown.className = 'mb-3 flex items-center justify-center rounded-lg bg-red-50 py-1.5 text-sm font-semibold text-red-600';
                        input.disabled = true;
                        verify.disabled = true;
                        resend.disabled = false;
                        resendForm.classList.remove('hidden');
                        return;
                    }
                    countdown.textContent = `Berlaku dalam: ${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
                    countdown.className = 'mb-3 flex items-center justify-center rounded-lg bg-brand-tint/60 py-1.5 text-sm font-semibold text-brand-deep';
                    window.setTimeout(update, 1000);
                };
                update();
            })();
        </script>
    @endif
</body>
</html>
