<?php

namespace App\Services;

use App\Exceptions\OtpDeliveryException;
use App\Mail\AdminLoginOtp;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class AdminOtpService
{
    public const OTP_LIFETIME_MINUTES = 5;

    public const PENDING_LIFETIME_MINUTES = 30;

    public const MAX_ATTEMPTS = 5;

    /** @return array{user_id:int,challenge_id:int,nonce:string,email_masked:string,otp_expires_at:int,pending_expires_at:int} */
    public function issueFor(User $user): array
    {
        $this->hashKey();
        $code = (string) random_int(100000, 999999);
        $nonce = Str::random(64);

        $challenge = DB::transaction(function () use ($user, $code, $nonce): OtpChallenge {
            OtpChallenge::query()->where('user_id', $user->getKey())->delete();

            return OtpChallenge::query()->create([
                'user_id' => $user->getKey(),
                'code_hash' => $this->hashCode($code, $nonce),
                'expires_at' => now()->addMinutes(self::OTP_LIFETIME_MINUTES),
                'attempts' => 0,
                'purpose' => 'admin_login',
            ]);
        });

        try {
            $this->send($user, $code);
        } catch (Throwable) {
            $challenge->delete();

            throw new OtpDeliveryException('OTP delivery is unavailable.');
        }

        $now = now();

        return [
            'user_id' => (int) $user->getKey(),
            'challenge_id' => (int) $challenge->getKey(),
            'nonce' => $nonce,
            'email_masked' => $this->maskEmail((string) $user->email),
            'otp_expires_at' => $challenge->expires_at->getTimestamp(),
            'pending_expires_at' => $now->addMinutes(self::PENDING_LIFETIME_MINUTES)->getTimestamp(),
        ];
    }

    public function matches(string $code, string $nonce, string $storedHash): bool
    {
        return hash_equals($storedHash, $this->hashCode($code, $nonce));
    }

    private function hashCode(string $code, string $nonce): string
    {
        return hash_hmac('sha256', $nonce.':'.$code, $this->hashKey());
    }

    private function hashKey(): string
    {
        $key = config('auth.otp_hash_key');

        if (! is_string($key) || strlen($key) < 32) {
            throw new OtpDeliveryException('OTP signing key is unavailable.');
        }

        return $key;
    }

    private function send(User $user, string $code): void
    {
        if (! app()->environment('testing')) {
            $mailer = (string) config('mail.default');
            $mailerConfig = config("mail.mailers.{$mailer}", []);

            if (($mailerConfig['transport'] ?? null) !== 'smtp'
                || blank($mailerConfig['host'] ?? null)
                || blank($mailerConfig['username'] ?? null)
                || blank($mailerConfig['password'] ?? null)) {
                throw new OtpDeliveryException('A real SMTP mailer is required for OTP delivery.');
            }
        }

        Mail::to($user->email)->send(new AdminLoginOtp($user->username, $code));
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '';
        }

        [$user, $domain] = explode('@', $email, 2);

        if (mb_strlen($user) <= 2) {
            return mb_substr($user, 0, 1).'*@'.$domain;
        }

        return mb_substr($user, 0, 2).str_repeat('*', min(mb_strlen($user) - 2, 5)).'@'.$domain;
    }
}
