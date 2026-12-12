<?php

namespace Tests\Feature;

use App\Mail\RegistrationConfirmed;
use App\Models\Event;
use App\Models\Registrant;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private array $valid = [
        'full_name' => 'Ama Mensah',
        'phone' => '+233 24 123 4567',
        'email' => 'Ama@Example.com',
        'region' => 'Greater Accra',
        'residential_location' => 'East Legon',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.speso_sms.api_key' => 'test-key']);
        Mail::fake();
        if ($this->name() !== 'test_sms_failure_does_not_block_registration') {
            Http::fake(['*/messages/send' => Http::response(['success' => true, 'message' => 'Queued'])]);
        }
        $this->event = Event::create(['name' => 'Youth Summit', 'venue' => 'AICC', 'starts_at' => '2027-03-20 09:00', 'is_open' => true]);
    }

    private function admin(): User
    {
        $u = User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123', 'role' => 'admin']);
        $this->actingAs($u);

        return $u;
    }

    public function test_home_redirects_to_the_only_open_event_and_lists_regions(): void
    {
        $this->assertSame('youth-summit', $this->event->slug);
        $this->get('/')->assertRedirect(route('event.show', $this->event));
        $this->get(route('event.show', $this->event))->assertOk()
            ->assertSee('Youth Summit')->assertSee('AICC')->assertSee('Western North')->assertSee('Bono East');
        $this->assertCount(16, config('event.regions'));
    }

    public function test_registration_saves_and_sends_email_and_sms_with_event_details(): void
    {
        $this->post(route('event.register', $this->event), $this->valid)->assertRedirect(route('event.done', $this->event));

        $r = Registrant::sole();
        $this->assertSame($this->event->id, $r->event_id);
        $this->assertSame('0241234567', $r->phone);
        $this->assertNotNull($r->email_sent_at);
        $this->assertNotNull($r->sms_sent_at);

        Mail::assertSent(RegistrationConfirmed::class, fn ($m) => $m->hasTo('ama@example.com') && $m->hasSubject('Registration confirmed: Youth Summit'));
        Http::assertSent(fn ($req) => str_contains($req['message'], 'Hi Ama, you are registered for Youth Summit on Sat 20 Mar 2027, 9:00am, AICC') && str_contains($req['message'], $r->reference));

        $this->get(route('event.done', $this->event))->assertOk()->assertSee($r->reference);
    }

    public function test_event_sms_template_and_settings_switches(): void
    {
        $this->event->update(['sms_template' => '{full_name}: code {code} for {event}']);
        Setting::put(['email_enabled' => '0', 'sms_sender_id' => 'SUMMIT']);

        $this->post(route('event.register', $this->event), $this->valid);
        $r = Registrant::sole();

        Mail::assertNothingSent();
        $this->assertNull($r->email_sent_at);
        Http::assertSent(fn ($req) => $req['message'] === "Ama Mensah: code {$r->reference} for Youth Summit" && $req['sender_id'] === 'SUMMIT');
    }

    public function test_sms_failure_does_not_block_registration(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'message' => 'Low balance'], 402)]);
        $this->post(route('event.register', $this->event), $this->valid)->assertRedirect(route('event.done', $this->event));

        $r = Registrant::sole();
        $this->assertNull($r->sms_sent_at);
        $this->assertDatabaseHas('sms_logs', ['registrant_id' => $r->id, 'success' => false]);
    }

    public function test_duplicates_are_per_event(): void
    {
        $url = route('event.register', $this->event);
        $this->post($url, ['region' => 'Atlantis', 'phone' => '12345'] + $this->valid)->assertSessionHasErrors(['region', 'phone']);
        $this->post($url, $this->valid);
        $this->post($url, ['phone' => '0241234567', 'email' => 'AMA@example.com'] + $this->valid)->assertSessionHasErrors(['phone', 'email']);

        $other = Event::create(['name' => 'Youth Summit', 'is_open' => true]);
        $this->assertSame('youth-summit-2', $other->slug);
        $this->post(route('event.register', $other), $this->valid)->assertSessionHasNoErrors();
        $this->assertSame(2, Registrant::count());
    }

    public function test_closed_full_or_past_deadline_events_refuse_registration(): void
    {
        $this->event->update(['is_open' => false]);
        $this->get(route('event.show', $this->event))->assertSee('Registration for this event is closed.');
        $this->post(route('event.register', $this->event), $this->valid)->assertSessionHas('error');

        $this->event->update(['is_open' => true, 'registration_closes_at' => now()->subHour()]);
        $this->post(route('event.register', $this->event), $this->valid)->assertSessionHas('error');

        $this->event->update(['registration_closes_at' => null, 'capacity' => 1]);
        $this->post(route('event.register', $this->event), $this->valid)->assertSessionHasNoErrors();
        $this->post(route('event.register', $this->event), ['phone' => '0559999999', 'email' => 'b@example.com'] + $this->valid)->assertSessionHas('error');
        $this->assertSame(1, Registrant::count());
    }

    public function test_admin_manages_events_and_settings(): void
    {
        $this->get('/admin/events')->assertRedirect('/login');
        $this->admin();

        $this->post('/admin/events', [
            'name' => 'Career Fair', 'venue' => 'UG Great Hall', 'starts_at' => '2027-05-01T10:00', 'ends_at' => '2027-05-01T15:00',
            'capacity' => 300, 'is_open' => '1', 'description' => 'Meet employers.',
        ])->assertRedirect();
        $e = Event::where('slug', 'career-fair')->sole();
        $this->assertSame(300, $e->capacity);
        $this->assertSame('Saturday, 1 May 2027, 10:00am – 3:00pm', $e->whenText());

        $this->get('/admin/events')->assertOk()->assertSee('Career Fair');
        $this->get(route('admin.events.edit', $e))->assertOk()->assertSee($e->publicUrl());
        $this->put(route('admin.events.update', $e), ['name' => 'Career Fair 2027', 'ends_at' => '2020-01-01T00:00', 'starts_at' => '2027-05-01T10:00'])->assertSessionHasErrors('ends_at');
        $this->put(route('admin.events.update', $e), ['name' => 'Career Fair 2027'])->assertSessionHasNoErrors();
        $this->assertFalse($e->fresh()->is_open); // unticked checkbox closes registration
        $this->post(route('admin.events.toggle', $e));
        $this->assertTrue($e->fresh()->is_open);

        $this->get('/admin/settings')->assertOk();
        $this->put('/admin/settings', ['organisation_name' => 'Ghana Youth Network', 'sms_template' => 'Hi {name}', 'sms_sender_id' => 'TOO-LONG-SENDER'])->assertSessionHasErrors('sms_sender_id');
        $this->put('/admin/settings', ['organisation_name' => 'Ghana Youth Network', 'sms_template' => 'Hi {name}', 'sms_enabled' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Ghana Youth Network', Setting::get('organisation_name'));
        $this->assertFalse(Setting::enabled('email_enabled'));
        $this->get(route('event.show', $e))->assertSee('Ghana Youth Network');

        $this->delete(route('admin.events.destroy', $e))->assertRedirect(route('admin.events.index'));
        $this->assertModelMissing($e);
    }

    public function test_admin_dashboard_and_registrants(): void
    {
        $this->post(route('event.register', $this->event), $this->valid);
        $r = Registrant::sole();
        $this->admin();

        $this->get('/admin')->assertOk()->assertSee('Ama Mensah')->assertSee('Youth Summit');
        $this->get('/admin?event=' . $this->event->id . '&period=today')->assertOk()->assertSee('Greater Accra');
        $this->get('/admin/registrants?event=' . $this->event->id . '&region=Greater+Accra&q=ama')->assertOk()->assertSee($r->reference);
        $this->get(route('admin.registrants.show', $r))->assertOk()->assertSee('Youth Summit');
        $this->get('/admin/sms')->assertOk();
        $this->get('/admin/users')->assertOk();

        $csv = $this->get('/admin/registrants/export?event=' . $this->event->id)->assertOk()->streamedContent();
        $this->assertStringContainsString('Youth Summit,"Ama Mensah"', str_replace('"Youth Summit"', 'Youth Summit', $csv));

        $this->post(route('admin.registrants.checkin', $r));
        $this->assertNotNull($r->fresh()->checked_in_at);
        $this->post(route('admin.registrants.resend', $r), ['channel' => 'both'])->assertSessionHas('success');

        $this->delete(route('admin.events.destroy', $this->event))->assertSessionHas('error'); // has registrants
        $this->delete(route('admin.registrants.destroy', $r))->assertRedirect(route('admin.registrants.index'));
        $this->assertSame(0, Registrant::count());
    }

    public function test_disabled_admin_cannot_sign_in(): void
    {
        User::create(['name' => 'Old', 'email' => 'o@example.com', 'password' => 'secret123', 'role' => 'admin', 'is_active' => false]);
        $this->post('/login', ['login' => 'o@example.com', 'password' => 'secret123'])->assertSessionHasErrors('login');
    }
}
