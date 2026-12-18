<?php

namespace App\Modules\Auth\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpVerificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otpCode,
        public string $recipientName,
        public int $expiryMinutes = 5,
        public string $purpose = 'login',
    ) {}

    public function envelope(): Envelope
    {
        $action = $this->purpose === 'login' ? 'Sign-In Code' : 'Account Code';

        return new Envelope(
            subject: "LuckyPlay {$action}: {$this->otpCode}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
        );
    }
}
