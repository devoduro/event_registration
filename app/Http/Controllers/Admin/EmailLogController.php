<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\Registrant;
use App\Models\Setting;
use App\Services\RegistrationNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmailLogController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['sent', 'failed'], true) ? $request->query('status') : null;
        $lastFailure = EmailLog::where('success', false)->latest('id')->first();

        return view('admin.emails', [
            'logs' => EmailLog::with('registrant')
                ->when($status, fn ($q) => $q->where('success', $status === 'sent'))
                ->latest('id')->paginate(30)->withQueryString(),
            'status' => $status,
            'stats' => [
                'total' => EmailLog::count(),
                'sent' => EmailLog::where('success', true)->count(),
                'failed' => EmailLog::where('success', false)->count(),
                'unsent' => Registrant::whereNull('email_sent_at')->count(),
            ],
            'lastFailure' => $lastFailure,
            'config' => [
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'scheme' => config('mail.mailers.smtp.scheme') ?: ((int) config('mail.mailers.smtp.port') === 465 ? 'smtps (SSL)' : 'smtp (STARTTLS)'),
                'username' => config('mail.mailers.smtp.username'),
                'has_password' => (string) config('mail.mailers.smtp.password') !== '',
                'from' => config('mail.from.address'),
            ],
        ]);
    }

    public function test(Request $request)
    {
        $email = $request->validate(['email' => 'required|email:rfc|max:150'])['email'];
        $subject = 'Test email from ' . Setting::get('organisation_name');
        $log = ['email' => $email, 'subject' => $subject, 'purpose' => 'test', 'mailer' => config('mail.default')];
        try {
            Mail::raw("This is a test email from the event registration site.\n\nIf you can read this, confirmation emails are working.", fn ($m) => $m->to($email)->subject($subject));
            EmailLog::create($log + ['success' => true, 'response' => config('mail.default') === 'log' ? 'Written to the log file (MAIL_MAILER=log), not delivered' : 'Accepted by the mail server']);

            return back()->with('success', 'Test email accepted by the mail server. Check the inbox (and spam folder) of ' . $email . '.');
        } catch (\Throwable $e) {
            Log::error('Test email failed', ['error' => $e->getMessage()]);
            EmailLog::create($log + ['success' => false, 'response' => mb_substr($e->getMessage(), 0, 2000)]);

            return back()->with('error', 'Test email failed: ' . \Illuminate\Support\Str::limit($e->getMessage(), 200));
        }
    }

    /** Resend to every registrant whose confirmation email has not gone out (at most 50 per click). */
    public function resendUnsent(RegistrationNotifier $notifier)
    {
        $sent = $failed = 0;
        foreach (Registrant::with('event')->whereNull('email_sent_at')->oldest('id')->limit(50)->get() as $r) {
            $notifier->sendEmail($r, 'resend') ? $sent++ : $failed++;
            if ($failed >= 3 && $sent === 0) {
                break; // the mail server is clearly down: stop instead of piling up failures
            }
        }

        return back()->with($failed ? 'error' : 'success', "Resent emails: {$sent} sent, {$failed} failed." . ($failed ? ' See the error below.' : ''));
    }
}
