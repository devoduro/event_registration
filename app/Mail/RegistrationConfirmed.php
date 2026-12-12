<?php

namespace App\Mail;

use App\Models\Registrant;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registrant $registrant) {}

    public function envelope(): Envelope
    {
        $replyTo = Setting::get('reply_to_email');

        return new Envelope(
            from: new Address(config('mail.from.address'), Setting::get('mail_from_name', Setting::get('organisation_name'))),
            replyTo: $replyTo ? [new Address($replyTo)] : [],
            subject: 'Registration confirmed: ' . $this->registrant->event->name,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-confirmed', with: ['event' => $this->registrant->event]);
    }
}
