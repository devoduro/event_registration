<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\FlyerService;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::withCount([
            'registrants',
            'registrants as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
        ])->orderByRaw('starts_at IS NULL')->orderByDesc('starts_at')->latest('id')->get();

        return view('admin.events.index', compact('events'));
    }

    public function create()
    {
        return view('admin.events.form', ['event' => new Event(['is_open' => true])]);
    }

    public function store(Request $request, FlyerService $flyers)
    {
        $event = Event::create($this->validated($request));
        $this->saveFlyer($request, $event, $flyers);

        return redirect()->route('admin.events.edit', $event)->with('success', 'Event created. Share its registration link below.');
    }

    public function edit(Event $event)
    {
        $event->loadCount('registrants');

        return view('admin.events.form', compact('event'));
    }

    public function update(Request $request, Event $event, FlyerService $flyers)
    {
        $event->update($this->validated($request));
        $this->saveFlyer($request, $event, $flyers);

        return back()->with('success', 'Event saved.');
    }

    public function toggle(Event $event)
    {
        $event->update(['is_open' => ! $event->is_open]);

        return back()->with('success', $event->is_open ? "Registration for {$event->name} is open." : "Registration for {$event->name} is closed.");
    }

    public function destroy(Event $event)
    {
        if ($event->registrants()->exists()) {
            return back()->with('error', 'This event has registrants. Close registration instead, or delete the registrants first.');
        }
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:5000',
            'venue' => 'nullable|string|max:200',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'capacity' => 'nullable|integer|min:1|max:1000000',
            'registration_closes_at' => 'nullable|date',
            'sms_template' => 'nullable|string|max:480',
            'email_message' => 'nullable|string|max:3000',
            'flyer' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'ends_at.after_or_equal' => 'The end must be after the start.',
            'flyer.max' => 'The flyer must be 10 MB or smaller.',
            'flyer.mimes' => 'Upload the flyer as a JPG, PNG or WebP image.',
            'flyer.image' => 'Upload the flyer as a JPG, PNG or WebP image.',
        ]);

        unset($data['flyer']);

        return $data + ['is_open' => $request->boolean('is_open'), 'flyer_in_email' => $request->boolean('flyer_in_email')];
    }

    private function saveFlyer(Request $request, Event $event, FlyerService $flyers): void
    {
        if ($request->hasFile('flyer')) {
            $flyers->replace($event, $request->file('flyer'));
        } elseif ($request->boolean('remove_flyer')) {
            $flyers->remove($event);
        }
    }
}
