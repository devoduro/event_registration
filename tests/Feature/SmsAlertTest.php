<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\SmsLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmsAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_alert_shows_until_the_failed_sms_is_resent(): void
    {
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123']));
        $r = Event::create(['name' => 'Fair'])->registrants()->create([
            'full_name' => 'Ama Mensah', 'phone' => '0241234567', 'email' => 'ama@example.com', 'region' => 'Ashanti', 'residential_location' => 'Adum',
        ]);
        SmsLog::create(['registrant_id' => $r->id, 'phone' => $r->phone, 'purpose' => 'registration', 'message' => 'x', 'success' => false, 'response' => 'IP address not whitelisted']);

        $this->get(route('admin.dashboard'))->assertSee('1 SMS failed')->assertSee('IP address not whitelisted');

        $r->forceFill(['sms_sent_at' => now()])->save(); // resend worked
        SmsLog::create(['registrant_id' => $r->id, 'phone' => $r->phone, 'purpose' => 'registration', 'message' => 'x', 'success' => true, 'response' => 'Message sent successfully']);
        $this->get(route('admin.dashboard'))->assertDontSee('SMS failed');
    }
}
