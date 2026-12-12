<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\PageVisit;
use App\Models\Registrant;
use App\Models\SmsLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public const PERIODS = ['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'all' => 'All time', 'custom' => 'Custom range'];

    public function index(Request $request)
    {
        $period = array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'all';
        [$from, $to] = $this->range($period, $request);

        $events = Event::orderByDesc('starts_at')->orderByDesc('id')->get();
        $event = $events->firstWhere('id', (int) $request->query('event'));
        $base = fn () => Registrant::query()->when($event, fn ($q) => $q->where('event_id', $event->id));
        $scoped = fn () => $base()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));

        $visits = fn () => PageVisit::query()->when($event, fn ($q) => $q->where('event_id', $event->id))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));
        $uniqueVisitors = $visits()->distinct()->count('visitor');

        $kpi = [
            'visitors' => $uniqueVisitors,
            'visits_today' => PageVisit::when($event, fn ($q) => $q->where('event_id', $event->id))->where('created_at', '>=', today())->count(),
            'conversion' => $uniqueVisitors ? round($visits()->where('registered', true)->distinct()->count('visitor') / $uniqueVisitors * 100) : null,
            'total' => $base()->count(),
            'period' => $scoped()->count(),
            'today' => $base()->where('created_at', '>=', today())->count(),
            'week' => $base()->where('created_at', '>=', now()->startOfWeek())->count(),
            'checked_in' => $scoped()->whereNotNull('checked_in_at')->count(),
            'email_sent' => $scoped()->whereNotNull('email_sent_at')->count(),
            'sms_sent' => $scoped()->whereNotNull('sms_sent_at')->count(),
            'sms_failed' => $this->unresolvedSmsFailures()->count(),
            'sms_last_error' => $this->unresolvedSmsFailures()->latest('id')->value('response'),
            'email_failed' => $this->unresolvedEmailFailures()->count(),
            'email_last_error' => $this->unresolvedEmailFailures()->latest('id')->value('response'),
            'events' => $events->count(),
            'open' => Event::acceptingRegistrations()->count(),
        ];

        // How each registrant's confirmations went, for the doughnut.
        $confirm = $scoped()->selectRaw('
            SUM(CASE WHEN email_sent_at IS NOT NULL AND sms_sent_at IS NOT NULL THEN 1 ELSE 0 END) as both_sent,
            SUM(CASE WHEN email_sent_at IS NOT NULL AND sms_sent_at IS NULL THEN 1 ELSE 0 END) as email_only,
            SUM(CASE WHEN email_sent_at IS NULL AND sms_sent_at IS NOT NULL THEN 1 ELSE 0 END) as sms_only,
            SUM(CASE WHEN email_sent_at IS NULL AND sms_sent_at IS NULL THEN 1 ELSE 0 END) as none_sent')->first();

        $byRegion = $scoped()->selectRaw('region, COUNT(*) as n')->groupBy('region')->pluck('n', 'region');
        $regions = collect(config('event.regions'))->map(fn ($r) => ['label' => $r, 'count' => (int) ($byRegion[$r] ?? 0)])->values();

        // Daily registrations for the last 30 days (every day present, zeros included).
        $daily = $base()->where('created_at', '>=', today()->subDays(29))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as n')->groupBy('day')->pluck('n', 'day');
        $dailyVisits = PageVisit::when($event, fn ($q) => $q->where('event_id', $event->id))->where('created_at', '>=', today()->subDays(29))
            ->selectRaw('DATE(created_at) as day, COUNT(DISTINCT visitor) as n')->groupBy('day')->pluck('n', 'day');
        $days = collect(range(29, 0))->map(fn ($i) => [
            'label' => today()->subDays($i)->format('j M'),
            'count' => (int) ($daily[today()->subDays($i)->toDateString()] ?? 0),
            'visitors' => (int) ($dailyVisits[today()->subDays($i)->toDateString()] ?? 0),
        ]);

        $eventRows = Event::withCount([
            'registrants',
            'registrants as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at'),
            'registrants as sms_sent_count' => fn ($q) => $q->whereNotNull('sms_sent_at'),
        ])->when($event, fn ($q) => $q->whereKey($event->id))
            ->orderByRaw('starts_at IS NULL')->orderByDesc('starts_at')->limit(8)->get();

        $next = Event::where('starts_at', '>=', now())->orderBy('starts_at')->withCount('registrants')->first();
        // Event shown with its flyer on the dashboard: the chosen one, else the next dated one, else the newest open one.
        $featured = $event?->loadCount('registrants') ?? $next
            ?? Event::acceptingRegistrations()->withCount('registrants')->latest('id')->first();

        return view('admin.dashboard', [
            'periods' => self::PERIODS, 'period' => $period,
            'events' => $events, 'event' => $event, 'kpi' => $kpi,
            'confirm' => $confirm, 'regions' => $regions, 'days' => $days,
            'eventRows' => $eventRows, 'next' => $next, 'featured' => $featured,
            'topLocations' => $scoped()->selectRaw('residential_location, region, COUNT(*) as n')
                ->groupBy('residential_location', 'region')->orderByDesc('n')->limit(5)->get(),
            'recent' => $base()->with('event')->latest()->limit(6)->get(),
        ]);
    }

    /**
     * Failed SMS from the last 7 days that are still a problem: the registrant has not had an SMS
     * since (a resend that worked clears it), or a test SMS newer than the last one that went through.
     */
    private function unresolvedSmsFailures()
    {
        $lastSuccess = SmsLog::where('success', true)->max('created_at');

        return SmsLog::where('success', false)->where('created_at', '>=', now()->subDays(7))
            ->where(fn ($q) => $q
                ->whereHas('registrant', fn ($r) => $r->whereNull('sms_sent_at'))
                ->orWhere(fn ($t) => $t->whereNull('registrant_id')->when($lastSuccess, fn ($x) => $x->where('created_at', '>', $lastSuccess))));
    }

    /** Failed emails from the last 7 days that a later successful send has not fixed. */
    private function unresolvedEmailFailures()
    {
        $lastSuccess = EmailLog::where('success', true)->max('created_at');

        return EmailLog::where('success', false)->where('created_at', '>=', now()->subDays(7))
            ->where(fn ($q) => $q
                ->whereHas('registrant', fn ($r) => $r->whereNull('email_sent_at'))
                ->orWhere(fn ($t) => $t->whereNull('registrant_id')->when($lastSuccess, fn ($x) => $x->where('created_at', '>', $lastSuccess))));
    }

    private function range(string $period, Request $request): array
    {
        return match ($period) {
            'today' => [today(), null],
            'week' => [now()->startOfWeek(), null],
            'month' => [now()->startOfMonth(), null],
            'custom' => [$request->date('from')?->startOfDay(), $request->date('to')?->endOfDay()],
            default => [null, null],
        };
    }
}
