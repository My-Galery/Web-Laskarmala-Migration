<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Queue\SerializesModels;

class AdminLoginOtp extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $username,
        public readonly string $code,
        public readonly int $expiresInMinutes = 5,
    ) {
    }

    public function envelope(): Envelope
    {
        $from = config('mail.mailers.gmail.username') ?: config('mail.from.address');

        return new Envelope(
            from: new Address((string) $from, 'Pramuka SMKN 49 Jakarta'),
            subject: 'Kode verifikasi admin pramuka49',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-login-otp',
            with: [
                'username' => $this->username,
                'code' => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
            ],
        );
    }
}
