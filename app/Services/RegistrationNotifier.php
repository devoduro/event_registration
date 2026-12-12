<?php

namespace App\Services;

use App\Mail\RegistrationConfirmed;
use App\Models\Registrant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the confirmation email and SMS. A failure in either never blocks the registration:
 * it is logged, the *_sent_at column stays empty, and the admin can resend from the dashboard.
 */
class RegistrationNotifier
{
    public function __construct(private SmsService $sms) {}

    public function notify(Registrant $r): array
    {
        return ['email' => $this->sendEmail($r), 'sms' => $this->sendSms($r)];
    }

    public function sendEmail(Registrant $r): bool
    {
        try {
            Mail::to($r->email, $r->full_name)->send(new RegistrationConfirmed($r));
            $r->forceFill(['email_sent_at' => now()])->save();

            return true;
        } catch (\Throwable $e) {
            Log::error('Registration email failed', ['registrant' => $r->id, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function sendSms(Registrant $r): bool
    {
        $result = $this->sms->send($r->phone, $this->smsText($r), $r->id, 'registration');
        if ($result['success']) {
            $r->forceFill(['sms_sent_at' => now()])->save();
        }

        return $result['success'];
    }

    public function smsText(Registrant $r): string
    {
        $event = config('event.name');
        $when = array_filter([config('event.date'), config('event.venue')]);

        return "Hi {$r->firstName()}, you are registered for {$event}."
            . ($when ? ' ' . implode(', ', $when) . '.' : '')
            . " Your code: {$r->reference}. Thank you!";
    }
}
