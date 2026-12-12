<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registrant;
use App\Services\RegistrationNotifier;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrantController extends Controller
{
    private function filtered(Request $request)
    {
        return Registrant::query()
            ->with('event')
            ->search($request->query('q'))
            ->when($request->query('event'), fn ($q, $e) => $q->where('event_id', $e))
            ->when($request->query('region'), fn ($q, $r) => $q->where('region', $r))
            ->when($request->query('status') === 'checked_in', fn ($q) => $q->whereNotNull('checked_in_at'))
            ->when($request->query('status') === 'not_checked_in', fn ($q) => $q->whereNull('checked_in_at'))
            ->when($request->query('status') === 'sms_failed', fn ($q) => $q->whereNull('sms_sent_at'))
            ->when($request->query('status') === 'email_failed', fn ($q) => $q->whereNull('email_sent_at'))
            ->when($request->date('from'), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($request->date('to'), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()));
    }

    public function index(Request $request)
    {
        $registrants = $this->filtered($request)->latest()->paginate(25)->withQueryString();

        return view('admin.registrants.index', [
            'registrants' => $registrants,
            'regions' => config('event.regions'),
            'events' => Event::orderByDesc('starts_at')->orderByDesc('id')->get(['id', 'name']),
        ]);
    }

    public function show(Registrant $registrant)
    {
        $registrant->load(['event', 'smsLogs' => fn ($q) => $q->latest()]);

        return view('admin.registrants.show', ['registrant' => $registrant, 'regions' => config('event.regions')]);
    }

    public function update(Request $request, Registrant $registrant)
    {
        $request->merge(['phone' => Phone::clean($request->input('phone')), 'email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['required', 'regex:/^0[235]\d{8}$/', Rule::unique('registrants', 'phone')->where('event_id', $registrant->event_id)->ignore($registrant->id)],
            'email' => ['required', 'email:rfc', 'max:150', Rule::unique('registrants', 'email')->where('event_id', $registrant->event_id)->ignore($registrant->id)],
            'region' => ['required', Rule::in(config('event.regions'))],
            'residential_location' => ['required', 'string', 'min:2', 'max:150'],
        ], ['phone.regex' => 'Enter a valid Ghana mobile number, e.g. 0241234567.']);

        $registrant->update($data);

        return back()->with('success', 'Registrant updated.');
    }

    public function checkIn(Registrant $registrant)
    {
        $registrant->forceFill(['checked_in_at' => $registrant->checked_in_at ? null : now()])->save();

        return back()->with('success', $registrant->checked_in_at ? "{$registrant->full_name} checked in." : 'Check-in undone.');
    }

    public function resend(Request $request, Registrant $registrant, RegistrationNotifier $notifier)
    {
        $channel = $request->validate(['channel' => 'required|in:email,sms,both'])['channel'];
        $ok = [];
        if (in_array($channel, ['email', 'both'], true)) {
            $ok[] = 'email ' . ($notifier->sendEmail($registrant) ? 'sent' : 'failed');
        }
        if (in_array($channel, ['sms', 'both'], true)) {
            $ok[] = 'SMS ' . ($notifier->sendSms($registrant) ? 'sent' : 'failed');
        }
        $message = ucfirst(implode(', ', $ok)) . '.';

        return back()->with(str_contains($message, 'failed') ? 'error' : 'success', $message);
    }

    public function destroy(Registrant $registrant)
    {
        $registrant->delete();

        return redirect()->route('admin.registrants.index')->with('success', 'Registrant deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->oldest();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the file as UTF-8
            fputcsv($out, ['Reference', 'Event', 'Full name', 'Phone', 'Email', 'Region', 'Residential location', 'Registered at', 'Email sent', 'SMS sent', 'Checked in']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->reference, $r->event?->name, $r->full_name, $r->phone, $r->email, $r->region, $r->residential_location,
                        $r->created_at->format('Y-m-d H:i'),
                        $r->email_sent_at ? 'Yes' : 'No', $r->sms_sent_at ? 'Yes' : 'No',
                        $r->checked_in_at?->format('Y-m-d H:i') ?? '',
                    ]);
                }
            });
            fclose($out);
        }, 'registrants-' . now()->format('Y-m-d-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
