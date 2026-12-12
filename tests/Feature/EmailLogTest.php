<?php

namespace Tests\Feature;

use App\Models\EmailLog;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailLogTest extends TestCase
{
    use RefreshDatabase;

    private function registrant()
    {
        return Event::create(['name' => 'Fair'])->registrants()->create([
            'full_name' => 'Ama Mensah', 'phone' => '0241234567', 'email' => 'ama@example.com', 'region' => 'Ashanti', 'residential_location' => 'Adum',
        ]);
    }

    public function test_successful_email_is_logged(): void
    {
        Mail::fake();
        $r = $this->registrant();
        $this->assertTrue(app(RegistrationNotifier::class)->sendEmail($r));

        $log = EmailLog::sole();
        $this->assertTrue($log->success);
        $this->assertSame([$r->id, 'ama@example.com', 'registration'], [$log->registrant_id, $log->email, $log->purpose]);
        $this->assertStringContainsString('Registration confirmed', $log->subject);
    }

    public function test_failed_email_logs_the_error_and_shows_fix_on_log_page_and_dashboard(): void
    {
        // A mail transport that fails the way Gmail does when the password is wrong.
        Mail::extend('broken', fn () => new class extends \Symfony\Component\Mailer\Transport\AbstractTransport
        {
            protected function doSend(\Symfony\Component\Mailer\SentMessage $message): void
            {
                throw new \Symfony\Component\Mailer\Exception\TransportException('Failed to authenticate on SMTP server with username "x" using 3 possible authenticators. Authenticator LOGIN returned Expected response code "235" but got code "535"');
            }

            public function __toString(): string
            {
                return 'broken';
            }
        });
        config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
        $r = $this->registrant();
        $this->assertFalse(app(RegistrationNotifier::class)->sendEmail($r));
        $this->assertNull($r->fresh()->email_sent_at);
        $this->assertFalse(EmailLog::sole()->success);

        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123']));
        $this->get(route('admin.emails'))->assertOk()->assertSee('got code')->assertSee('App Password');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('1 confirmation email failed')->assertSee('App Password');

        // Fixed: a later resend works, so the dashboard alert goes away.
        Mail::fake();
        $this->post(route('admin.emails.resend'))->assertSessionHas('success', 'Resent emails: 1 sent, 0 failed.');
        $this->assertNotNull($r->fresh()->email_sent_at);
        $this->get(route('admin.dashboard'))->assertDontSee('confirmation email failed');
    }

    public function test_admin_can_send_a_test_email(): void
    {
        Mail::fake();
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123']));
        $this->post(route('admin.emails.test'), ['email' => 'me@example.com'])->assertSessionHas('success');
        $this->assertDatabaseHas('email_logs', ['email' => 'me@example.com', 'purpose' => 'test', 'success' => true]);
    }
}
