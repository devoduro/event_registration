<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\PageVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE_UA = 'Mozilla/5.0 (Linux; Android 13; SM-A135F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36';

    public function test_visit_is_logged_once_with_source_device_and_masked_ip_and_marked_on_registration(): void
    {
        Mail::fake();
        Http::fake(['*' => Http::response(['status' => 'success'])]);
        $event = Event::create(['name' => 'Career Fair']);
        $server = ['HTTP_USER_AGENT' => self::PHONE_UA, 'REMOTE_ADDR' => '41.66.201.17'];

        $this->get(route('event.show', $event) . '?ref=whatsapp', $server)->assertOk();
        $this->get(route('event.show', $event), $server)->assertOk(); // refresh within 30 minutes: not counted again

        $v = PageVisit::sole();
        $this->assertSame(['WhatsApp', 'Mobile', 'Chrome', 'Android', '41.66.x.x', false],
            [$v->source, $v->device, $v->browser, $v->os, $v->ip_masked, $v->registered]);
        $this->assertDatabaseMissing('page_visits', ['ip_masked' => '41.66.201.17']);

        $this->withServerVariables($server)->post(route('event.register', $event), [
            'full_name' => 'Ama Mensah', 'phone' => '0241234567', 'email' => 'ama@example.com',
            'region' => 'Ashanti', 'residential_location' => 'Adum',
        ])->assertRedirect(route('event.done', $event));
        $this->assertTrue($v->fresh()->registered);
    }

    public function test_bots_and_admins_are_not_logged(): void
    {
        $event = Event::create(['name' => 'Career Fair']);
        $this->get(route('event.show', $event), ['HTTP_USER_AGENT' => 'WhatsApp/2.23.20.0 A'])->assertOk();
        $this->get(route('event.show', $event), ['HTTP_USER_AGENT' => 'facebookexternalhit/1.1'])->assertOk();
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123']))
            ->get(route('event.show', $event), ['HTTP_USER_AGENT' => self::PHONE_UA])->assertOk();

        $this->assertSame(0, PageVisit::count());
    }

    public function test_admin_sees_visitor_log_and_dashboard_stats(): void
    {
        $event = Event::create(['name' => 'Career Fair']);
        PageVisit::create(['event_id' => $event->id, 'page' => 'event', 'visitor' => sha1('a'), 'ip_masked' => '41.66.x.x', 'source' => 'Facebook', 'device' => 'Mobile', 'browser' => 'Chrome', 'os' => 'Android']);
        PageVisit::create(['event_id' => $event->id, 'page' => 'event', 'visitor' => sha1('b'), 'source' => 'Direct', 'device' => 'Desktop', 'browser' => 'Safari', 'os' => 'macOS', 'registered' => true]);
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123']));

        foreach (['all', 'today', '7'] as $period) {
            $this->get(route('admin.visitors', ['period' => $period]))->assertOk()->assertSee('41.66.x.x')->assertSee('Facebook')->assertSee('50%');
        }
        $this->get(route('admin.visitors', ['source' => 'Direct']))->assertOk()->assertDontSee('41.66.x.x');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Link Visitors')->assertSee('50% registered');
        $this->get(route('home'))->assertRedirect(); // one open event: still redirects
    }
}
