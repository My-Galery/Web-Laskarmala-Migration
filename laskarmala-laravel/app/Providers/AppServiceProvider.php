<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('admin-login', function (Request $request) {
            $username = mb_strtolower(trim((string) $request->input('username', '')));

            return Limit::perMinute(10)->by(hash('sha256', $request->ip().'|'.$username));
        });

        RateLimiter::for('admin-otp', function (Request $request) {
            $challengeId = (string) $request->session()->get('admin_otp.challenge_id', 'missing');

            return Limit::perMinute(10)->by(hash('sha256', $request->ip().'|'.$challengeId));
        });

        RateLimiter::for('admin-otp-resend', function (Request $request) {
            $userId = (string) $request->session()->get('admin_otp.user_id', $request->session()->getId());

            return Limit::perMinutes(5, 1)->by(hash('sha256', $request->ip().'|'.$userId));
        });
    }
}
