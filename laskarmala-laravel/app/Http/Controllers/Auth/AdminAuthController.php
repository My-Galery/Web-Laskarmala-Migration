<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpDeliveryException;
use App\Http\Controllers\Controller;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\AdminOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    private const MAX_LOGIN_FAILURES = 5;

    private const LOCK_MINUTES = 15;

    private const SESSION_HOURS = 8;

    private static ?string $dummyPasswordHash = null;

    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = $request->user();

            if ($user?->is_active && in_array($user->role, ['admin', 'owner'], true)) {
                return redirect()->route('admin.dashboard');
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $pending = $request->session()->get('admin_otp');
        $otpExpired = false;

        if (is_array($pending)) {
            if (($pending['pending_expires_at'] ?? 0) <= now()->timestamp) {
                $request->session()->forget('admin_otp');
                $request->session()->flash('admin_login_error', 'Sesi login habis. Masukkan username dan password lagi.');
                $pending = null;
            } else {
                $challenge = OtpChallenge::query()
                    ->whereKey($pending['challenge_id'] ?? 0)
                    ->where('user_id', $pending['user_id'] ?? 0)
                    ->where('purpose', 'admin_login')
                    ->first();

                if (! $challenge || $challenge->used_at || $challenge->attempts >= AdminOtpService::MAX_ATTEMPTS) {
                    $request->session()->forget('admin_otp');
                    $request->session()->flash('admin_login_error', 'Token tidak dapat digunakan. Masukkan username dan password lagi.');
                    $pending = null;
                } else {
                    $otpExpired = $challenge->expires_at->lessThanOrEqualTo(now());
                }
            }
        }

        return view('auth.admin-login', [
            'otpPending' => $pending,
            'otpExpired' => $otpExpired,
            'otpModalClosed' => (bool) $request->session()->get('otp_modal_closed', false),
            'loginError' => $request->session()->get('admin_login_error'),
        ]);
    }

    public function store(Request $request, AdminOtpService $otpService): RedirectResponse
    {
        $request->session()->forget(['otp_modal_closed', 'admin_otp']);

        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->only('username'));
        }

        $username = mb_strtolower(trim((string) $request->input('username')));
        $password = (string) $request->input('password');

        $result = DB::transaction(function () use ($username, $password): array {
            $user = User::query()
                ->whereRaw('LOWER(username) = ?', [$username])
                ->lockForUpdate()
                ->first();

            if (! $user) {
                Hash::check($password, $this->dummyPasswordHash());

                return ['status' => 'invalid'];
            }

            if ($user->locked_until && $user->locked_until->isFuture()) {
                return ['status' => 'locked'];
            }

            $passwordMatches = Hash::check($password, $user->password);

            if (! $user->is_active || ! in_array($user->role, ['admin', 'owner'], true)) {
                return ['status' => 'invalid'];
            }

            if (! $passwordMatches) {
                $failures = (int) $user->failed_attempts + 1;
                $locked = $failures >= self::MAX_LOGIN_FAILURES;

                $user->failed_attempts = $locked ? 0 : $failures;
                $user->locked_until = $locked ? now()->addMinutes(self::LOCK_MINUTES) : null;
                $user->save();

                return ['status' => $locked ? 'locked' : 'invalid'];
            }

            $user->failed_attempts = 0;
            $user->locked_until = null;
            $user->save();

            return ['status' => 'valid', 'user' => $user];
        });

        if ($result['status'] === 'locked') {
            return back()->withErrors([
                'login' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.',
            ])->withInput($request->only('username'));
        }

        if ($result['status'] !== 'valid') {
            return back()->withErrors([
                'login' => 'Username atau password salah.',
            ])->withInput($request->only('username'));
        }

        $request->session()->forget('admin_otp');

        try {
            $pending = $otpService->issueFor($result['user']);
        } catch (OtpDeliveryException) {
            return back()->withErrors([
                'login' => 'Layanan email OTP belum tersedia. Hubungi pengelola situs.',
            ])->withInput($request->only('username'));
        }

        $request->session()->regenerate();
        $request->session()->put('admin_otp', $pending);

        return redirect()->route('admin.login')->with('otp_sent', true);
    }

    public function verify(Request $request, AdminOtpService $otpService): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'regex:/^\d{6}$/'],
        ], [
            'code.regex' => 'Token terdiri dari 6 angka.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $pending = $request->session()->get('admin_otp');

        if (! is_array($pending) || ($pending['pending_expires_at'] ?? 0) <= now()->timestamp) {
            $request->session()->forget('admin_otp');

            return redirect()->route('admin.login')->withErrors([
                'login' => 'Sesi login habis. Masukkan username dan password lagi.',
            ]);
        }

        $result = DB::transaction(function () use ($pending, $request, $otpService): array {
            $user = User::query()->whereKey($pending['user_id'])->lockForUpdate()->first();
            $challenge = OtpChallenge::query()
                ->whereKey($pending['challenge_id'])
                ->where('user_id', $pending['user_id'])
                ->where('purpose', 'admin_login')
                ->lockForUpdate()
                ->first();

            if (! $user || ! $user->is_active || ! in_array($user->role, ['admin', 'owner'], true)
                || ($user->locked_until && $user->locked_until->isFuture())
                || ! $challenge || $challenge->used_at || $challenge->expires_at->lessThanOrEqualTo(now())) {
                return ['status' => 'expired'];
            }

            if ($challenge->attempts >= AdminOtpService::MAX_ATTEMPTS) {
                return ['status' => 'exhausted'];
            }

            $challenge->attempts++;

            if (! $otpService->matches((string) $request->input('code'), $pending['nonce'], $challenge->code_hash)) {
                $challenge->save();

                return [
                    'status' => $challenge->attempts >= AdminOtpService::MAX_ATTEMPTS ? 'exhausted' : 'invalid',
                ];
            }

            $challenge->used_at = now();
            $challenge->save();
            $user->last_login_at = now();
            $user->save();

            return ['status' => 'valid', 'user' => $user];
        });

        if ($result['status'] === 'invalid') {
            return back()->withErrors(['code' => 'Token salah.']);
        }

        if (in_array($result['status'], ['expired', 'exhausted'], true)) {
            $request->session()->forget('admin_otp');

            return redirect()->route('admin.login')->withErrors([
                'login' => $result['status'] === 'exhausted'
                    ? 'Terlalu banyak percobaan token. Masukkan username dan password lagi.'
                    : 'Token kedaluwarsa. Masukkan username dan password lagi.',
            ]);
        }

        $request->session()->forget('admin_otp');
        Auth::login($result['user'], false);
        $request->session()->regenerate();
        $request->session()->put('admin_auth_expires_at', now()->addHours(self::SESSION_HOURS)->timestamp);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function resend(Request $request, AdminOtpService $otpService): RedirectResponse
    {
        $pending = $request->session()->get('admin_otp');

        if (! is_array($pending) || ($pending['pending_expires_at'] ?? 0) <= now()->timestamp) {
            $request->session()->forget('admin_otp');

            return redirect()->route('admin.login')->withErrors([
                'login' => 'Sesi login habis. Masukkan username dan password lagi.',
            ]);
        }

        $user = User::query()->find($pending['user_id']);
        $challenge = OtpChallenge::query()
            ->whereKey($pending['challenge_id'])
            ->where('user_id', $pending['user_id'])
            ->where('purpose', 'admin_login')
            ->first();

        if (! $user || ! $user->is_active || ! in_array($user->role, ['admin', 'owner'], true)
            || ($user->locked_until && $user->locked_until->isFuture())
            || ! $challenge || $challenge->used_at || $challenge->attempts >= AdminOtpService::MAX_ATTEMPTS) {
            $request->session()->forget('admin_otp');

            return redirect()->route('admin.login')->withErrors([
                'login' => 'Sesi login tidak dapat dilanjutkan. Masukkan username dan password lagi.',
            ]);
        }

        if ($challenge->expires_at->isFuture()) {
            return back()->withErrors(['otp' => 'Kode saat ini masih berlaku.']);
        }

        try {
            $request->session()->put('admin_otp', $otpService->issueFor($user));
        } catch (OtpDeliveryException) {
            $request->session()->forget('admin_otp');

            return redirect()->route('admin.login')->withErrors([
                'login' => 'Layanan email OTP belum tersedia. Masukkan username dan password lagi.',
            ]);
        }

        return redirect()->route('admin.login')->with('otp_resent', true);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->forget('admin_otp');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->put('otp_modal_closed', true);

        return redirect()->route('admin.login');
    }

    private function dummyPasswordHash(): string
    {
        return self::$dummyPasswordHash ??= Hash::make(Str::random(64));
    }
}
