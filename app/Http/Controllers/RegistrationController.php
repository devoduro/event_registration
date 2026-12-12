<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registrant;
use App\Services\RegistrationNotifier;
use App\Services\VisitTracker;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    /** Home page: straight to the form when one event is open, otherwise a list to choose from. */
    public function home(Request $request, VisitTracker $visits)
    {
        $events = Event::acceptingRegistrations()->withCount('registrants')
            ->orderByRaw('starts_at IS NULL')->orderBy('starts_at')->get()
            ->filter(fn ($e) => $e->closedReason() === null)->values();

        if ($events->count() === 1) {
            return redirect()->route('event.show', ['event' => $events->first()] + $request->only(['utm_source', 'ref', 'src']));
        }
        $visits->record($request, null, 'home');

        return view('register.home', compact('events'));
    }

    public function show(Request $request, Event $event, VisitTracker $visits)
    {
        $visits->record($request, $event, 'event');
        $event->loadCount('registrants');

        return view('register.create', ['event' => $event, 'regions' => config('event.regions'), 'closed' => $event->closedReason()]);
    }

    public function store(Request $request, Event $event, RegistrationNotifier $notifier, VisitTracker $visits)
    {
        if ($reason = $event->closedReason()) {
            return redirect()->route('event.show', $event)->with('error', $reason);
        }

        // Clean the phone first so "+233 24 123 4567" and "0241234567" count as the same number.
        $request->merge([
            'phone' => Phone::clean($request->input('phone')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['required', 'regex:/^0[235]\d{8}$/', Rule::unique('registrants', 'phone')->where('event_id', $event->id)],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('registrants', 'email')->where('event_id', $event->id)],
            'region' => ['required', Rule::in(config('event.regions'))],
            'residential_location' => ['required', 'string', 'min:2', 'max:150'],
        ], [
            'phone.regex' => 'Enter a valid Ghana mobile number, e.g. 0241234567.',
            'phone.unique' => 'This phone number is already registered for this event.',
            'email.unique' => 'This email address is already registered for this event.',
            'region.in' => 'Choose your region from the list.',
        ]);

        $registrant = $event->registrants()->create($data + ['ip_address' => $request->ip()]);
        $notifier->notify($registrant);
        $visits->markRegistered($request, $event);

        // The registrant id goes in the session, not the URL, so nobody can browse other people's records.
        return redirect()->route('event.done', $event)->with('registrant_id', $registrant->id);
    }

    public function done(Request $request, Event $event)
    {
        $registrant = $event->registrants()->find($request->session()->get('registrant_id'));
        if (! $registrant) {
            return redirect()->route('event.show', $event);
        }

        return view('register.done', compact('registrant', 'event'));
    }
}
