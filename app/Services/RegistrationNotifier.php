<?php

namespace App\Services;

use App\Mail\RegistrationConfirmed;
use App\Models\EmailLog;
use App\Models\Registrant;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the confirmation email and SMS. A failure in either never blocks the registration:
 * it is logged, the *_sent_at column stays empty, and the admin can resend from the dashboard.
 * Admins can switch each channel off in Settings.
 */
class RegistrationNotifier
{
    public function __construct(private SmsService $sms) {}

    public function notify(Registrant $r): void
    {
        if (Setting::enabled('email_enabled')) {
            $this->sendEmail($r);
        }
        if (Setting::enabled('sms_enabled')) {
            $this->sendSms($r);
        }
    }

    public function sendEmail(Registrant $r, string $purpose = 'registration'): bool
    {
        $mail = new RegistrationConfirmed($r);
        $log = ['registrant_id' => $r->id, 'email' => $r->email, 'subject' => $mail->envelope()->subject, 'purpose' => $purpose, 'mailer' => config('mail.default')];
        try {
            Mail::to($r->email, $r->full_name)->send($mail);
            $r->forceFill(['email_sent_at' => now()])->save();
            EmailLog::create($log + ['success' => true, 'response' => config('mail.default') === 'log' ? 'Written to the log file (MAIL_MAILER=log), not delivered' : 'Accepted by the mail server']);

            return true;
        } catch (\Throwable $e) {
            Log::error('Registration email failed', ['registrant' => $r->id, 'error' => $e->getMessage()]);
            EmailLog::create($log + ['success' => false, 'response' => mb_substr($e->getMessage(), 0, 2000)]);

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

    /** Placeholders: {name} {full_name} {event} {date} {venue} {when} {code} */
    public function smsText(Registrant $r): string
    {
        $event = $r->event;
        $template = $event?->sms_template ?: Setting::get('sms_template');
        $when = implode(', ', array_filter([$event?->shortWhen(), $event?->venue]));

        $text = strtr($template, [
            '{name}' => $r->firstName(),
            '{full_name}' => $r->full_name,
            '{event}' => $event?->name ?? '',
            '{date}' => $event?->shortWhen() ?? '',
            '{venue}' => $event?->venue ?? '',
            '{when}' => $when ? " on {$when}" : '',
            '{code}' => $r->reference,
        ]);

        return trim(preg_replace('/\s+/', ' ', $text));
    }
}
