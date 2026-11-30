<?php

namespace App\Mail;

use App\Models\Certification;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CertificateExpiryReminder extends Mailable
{
    public function __construct(public Certification $certification, public int $daysLeft)
    {
    }

    public function envelope(): Envelope
    {
        $when = $this->daysLeft === 0 ? 'today' : "in {$this->daysLeft} day(s)";

        return new Envelope(
            subject: "Reminder: {$this->certification->certificate_name} expires {$when}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.expiry-reminder');
    }
}
