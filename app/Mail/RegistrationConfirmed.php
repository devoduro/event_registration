<?php

namespace App\Mail;

use App\Models\Registrant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registrant $registrant) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Registration confirmed: ' . config('event.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-confirmed');
    }
}
