<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\PageVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitorController extends Controller
{
    public const PERIODS = ['today' => 'Today', '7' => 'Last 7 days', '30' => 'Last 30 days', 'all' => 'All time'];

    public function index(Request $request)
    {
        $period = array_key_exists((string) $request->query('period'), self::PERIODS) ? (string) $request->query('period') : '30';
        $events = Event::orderByDesc('starts_at')->orderByDesc('id')->get(['id', 'name', 'slug']);
        $event = $events->firstWhere('id', (int) $request->query('event'));

        $q = fn () => PageVisit::query()
            ->when($event, fn ($q) => $q->where('event_id', $event->id))
            ->when($period === 'today', fn ($q) => $q->where('created_at', '>=', today()))
            ->when(in_array($period, ['7', '30'], true), fn ($q) => $q->where('created_at', '>=', today()->subDays((int) $period - 1)))
            ->when($request->filled('source'), fn ($q) => $q->where('source', $request->query('source')))
            ->when($request->filled('device'), fn ($q) => $q->where('device', $request->query('device')));

        $visits = $q()->count();
        $unique = $q()->distinct()->count('visitor');
        $converted = $q()->where('registered', true)->distinct()->count('visitor');

        $group = fn (string $col) => $q()->select($col . ' as label', DB::raw('COUNT(*) as n'))
            ->groupBy($col)->orderByDesc('n')->limit(8)->get();

        $days = (int) ($period === 'all' ? 30 : ($period === 'today' ? 1 : $period));
        $daily = $q()->where('created_at', '>=', today()->subDays($days - 1))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as n, COUNT(DISTINCT visitor) as u')->groupBy('day')->get()->keyBy('day');
        $hourly = $period === 'today'
            ? $q()->pluck('created_at')->countBy(fn ($t) => (int) $t->format('G'))
            : null;

        return view('admin.visitors', [
            'periods' => self::PERIODS, 'period' => $period, 'events' => $events, 'event' => $event,
            'stats' => [
                'visits' => $visits, 'unique' => $unique, 'converted' => $converted,
                'rate' => $unique ? round($converted / $unique * 100, 1) : 0,
                'today' => PageVisit::when($event, fn ($x) => $x->where('event_id', $event->id))->where('created_at', '>=', today())->count(),
            ],
            'sources' => $group('source'), 'devices' => $group('device'), 'browsers' => $group('browser'), 'systems' => $group('os'),
            'trend' => $hourly
                ? collect(range(0, 23))->map(fn ($h) => ['label' => sprintf('%02d:00', $h), 'visits' => (int) ($hourly[$h] ?? 0), 'unique' => null])
                : collect(range($days - 1, 0))->map(function ($i) use ($daily) {
                    $d = today()->subDays($i);
                    $row = $daily[$d->toDateString()] ?? null;

                    return ['label' => $d->format('j M'), 'visits' => (int) ($row->n ?? 0), 'unique' => (int) ($row->u ?? 0)];
                }),
            'log' => $q()->with('event:id,name')->latest('created_at')->paginate(25)->withQueryString(),
        ]);
    }
}
