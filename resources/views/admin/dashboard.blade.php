@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', $event ? $event->name . ($event->shortWhen() ? ' (' . $event->shortWhen() . ')' : '') : 'All events · ' . $periods[$period])

@section('content')
@php
    $org = \App\Models\Setting::get('organisation_name');
    $filters = array_filter(['event' => $event?->id]);
    $pct = fn ($n) => $kpi['period'] ? round($n / $kpi['period'] * 100) : 0;
    $tileColors = ['bg-[#f5922f]', 'bg-[#5b6f8f]', 'bg-[#967adc]', 'bg-[#42a5dc]', 'bg-[#8cc152]'];
    $daysToNext = $next ? (int) ceil(now()->floatDiffInDays($next->starts_at)) : null;
@endphp

<div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    <!-- Welcome hero -->
    <div class="col-span-1 md:col-span-3">
        <x-dashboard-hero :title="\App\Support\Greeting::salutation(auth()->user()->name)" :eyebrow="now()->format('l, j F Y')"
            :subtitle="'Here is what is happening at ' . $org . ' today.'">
            <x-slot:chips>
                <span><i class="fas fa-calendar-days"></i> {{ $kpi['events'] }} {{ \Illuminate\Support\Str::plural('event', $kpi['events']) }} <span class="text-slate-300">&bull; {{ $kpi['open'] }} open</span></span>
                <span><i class="fas fa-users"></i> {{ number_format($kpi['total']) }} registered</span>
                <span><i class="fas fa-user-plus"></i> {{ number_format($kpi['today']) }} today</span>
                @if($next)<span><i class="fas fa-flag-checkered"></i> {{ \Illuminate\Support\Str::limit($next->name, 28) }} {{ $daysToNext <= 1 ? 'is tomorrow' : 'in ' . $daysToNext . ' days' }}</span>@endif
            </x-slot:chips>
            <a class="primary" href="{{ route('admin.events.create') }}"><i class="fas fa-calendar-plus text-[#42a5dc]"></i> New Event</a>
            <a href="{{ route('admin.registrants.index', $filters) }}"><i class="fas fa-users"></i> Registrants</a>
            <a href="{{ route('admin.registrants.export', $filters) }}"><i class="fas fa-file-csv"></i> Export List</a>
        </x-dashboard-hero>
    </div>

    @if($events->isEmpty())
        <div class="col-span-1 flex flex-wrap items-center justify-between gap-3 rounded-md bg-yellow-50 p-4 ring-1 ring-yellow-200 md:col-span-3">
            <p class="text-sm text-yellow-800"><i class="fas fa-triangle-exclamation mr-1"></i> No event has been created yet, so there is nothing for people to register for.</p>
            <a href="{{ route('admin.events.create') }}" class="rounded-md bg-yellow-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-yellow-600">Create an event</a>
        </div>
    @endif
    @if($kpi['sms_failed'])
        <div class="col-span-1 flex flex-wrap items-center justify-between gap-3 rounded-md bg-red-50 p-4 ring-1 ring-red-200 md:col-span-3">
            <p class="text-sm text-red-800"><i class="fas fa-circle-exclamation mr-1"></i> {{ $kpi['sms_failed'] }} {{ \Illuminate\Support\Str::plural('SMS', $kpi['sms_failed']) }} failed in the last 7 days.
                <span class="mt-1 block">Last reason from the SMS provider: <strong>{{ \Illuminate\Support\Str::limit($kpi['sms_last_error'], 120) }}</strong></span>
                @if(\Illuminate\Support\Str::contains(strtolower((string) $kpi['sms_last_error']), 'whitelist'))
                    <span class="mt-1 block">Fix: sign in to your Speso account and add this server's public IP address to the API IP whitelist, then resend from the registrant's page.</span>
                @elseif(\Illuminate\Support\Str::contains(strtolower((string) $kpi['sms_last_error']), ['balance', 'credit', 'insufficient']))
                    <span class="mt-1 block">Fix: top up your SMS balance, then resend.</span>
                @elseif(\Illuminate\Support\Str::contains(strtolower((string) $kpi['sms_last_error']), ['key', 'unauthor', 'token']))
                    <span class="mt-1 block">Fix: check SPESO_API_KEY in the .env file.</span>
                @endif</p>
            <a href="{{ route('admin.sms') }}" class="rounded-md bg-red-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-600">Open SMS log</a>
        </div>
    @endif

    @if($kpi['email_failed'])
        <div class="col-span-1 flex flex-wrap items-center justify-between gap-3 rounded-md bg-red-50 p-4 ring-1 ring-red-200 md:col-span-3">
            <p class="text-sm text-red-800"><i class="fas fa-envelope-circle-check mr-1"></i> {{ $kpi['email_failed'] }} confirmation {{ \Illuminate\Support\Str::plural('email', $kpi['email_failed']) }} failed in the last 7 days.
                <span class="mt-1 block">Last reason from the mail server: <strong class="break-all">{{ \Illuminate\Support\Str::limit($kpi['email_last_error'], 160) }}</strong></span>
                @if($h = \App\Models\EmailLog::hint($kpi['email_last_error']))<span class="mt-1 block">Fix: {{ $h }}</span>@endif</p>
            <a href="{{ route('admin.emails') }}" class="rounded-md bg-red-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-600">Open email log</a>
        </div>
    @endif

    <!-- Quick find + filters -->
    <div class="col-span-1 md:col-span-3">
        <div class="flex flex-col gap-3 rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100 lg:flex-row lg:items-center">
            <form method="GET" action="{{ route('admin.registrants.index') }}" class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <label for="quick-find" class="text-sm font-semibold text-gray-700 sm:w-44"><i class="fas fa-magnifying-glass mr-1 text-[#42a5dc]"></i> Find a registrant</label>
                <input id="quick-find" type="text" name="q" placeholder="Type a name, phone, email or registration code and press Enter"
                       class="flex-1 rounded-md border-gray-300 px-3 py-2 text-sm focus:border-[#42a5dc] focus:outline-none focus:ring-1 focus:ring-[#42a5dc]" autocomplete="off">
                @if($event)<input type="hidden" name="event" value="{{ $event->id }}">@endif
                <button type="submit" class="rounded-md bg-[#42a5dc] px-4 py-2 text-sm font-semibold text-white hover:bg-[#2c8fc6]">Search</button>
            </form>
            <form method="GET" class="flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 text-sm lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
                <select name="event" onchange="this.form.submit()" class="max-w-[14rem] rounded-md border-gray-300 px-3 py-2 text-sm" aria-label="Event">
                    <option value="">All events</option>
                    @foreach($events as $e)<option value="{{ $e->id }}" @selected($event?->id === $e->id)>{{ $e->name }}</option>@endforeach
                </select>
                <select name="period" onchange="this.form.submit()" class="rounded-md border-gray-300 px-3 py-2 text-sm" aria-label="Period">
                    @foreach($periods as $k => $label)@continue($k === 'custom')<option value="{{ $k }}" @selected($period === $k)>{{ $label }}</option>@endforeach
                </select>
            </form>
        </div>
    </div>

    <!-- Metric tiles -->
    <div class="col-span-1 grid grid-cols-1 gap-4 md:col-span-3 md:grid-cols-2 xl:grid-cols-3">
        <x-stat-tile color="blue" icon="fa-users" title="Registrations"
            :sub="$periods[$period] . ($period !== 'all' ? ' • ' . number_format($kpi['total']) . ' in total' : '')"
            :value="number_format($kpi['period'])"
            :badge="$kpi['today'] ? '+' . $kpi['today'] . ' today' : null"
            :href="route('admin.registrants.index', $filters)" />
        <x-stat-tile color="green" icon="fa-eye" title="Link Visitors"
            :sub="number_format($kpi['visits_today']) . ' opened the link today'"
            :value="number_format($kpi['visitors'])"
            :badge="$kpi['conversion'] !== null ? $kpi['conversion'] . '% registered' : null"
            :href="route('admin.visitors', $filters)" />
        <x-stat-tile color="purple" icon="fa-clipboard-check" title="Checked In"
            sub="Arrived at the event"
            :value="number_format($kpi['checked_in'])"
            :badge="$pct($kpi['checked_in']) . '% arrived'"
            :href="route('admin.registrants.index', $filters + ['status' => 'checked_in'])" />
        <x-stat-tile color="red" icon="fa-comment-slash" title="SMS Not Sent"
            sub="Registrants without a confirmation text"
            :value="number_format($kpi['period'] - $kpi['sms_sent'])"
            :badge="$kpi['period'] - $kpi['sms_sent'] ? 'Resend' : null"
            :href="route('admin.registrants.index', $filters + ['status' => 'sms_failed'])" />
        <x-stat-tile color="orange" icon="fa-envelope-open-text" title="Email Not Sent"
            sub="Registrants without a confirmation email"
            :value="number_format($kpi['period'] - $kpi['email_sent'])"
            :badge="$pct($kpi['email_sent']) . '% emailed'"
            :href="route('admin.registrants.index', $filters + ['status' => 'email_failed'])" />
        <x-stat-tile color="slate" icon="fa-calendar-days" title="Events Open / Total"
            :sub="$next ? 'Next: ' . $next->name : 'No upcoming event dated'"
            :value="$kpi['open'] . ' / ' . $kpi['events']"
            :href="route('admin.events.index')" />
    </div>

    <!-- Daily registrations + confirmations -->
    <div class="col-span-1 rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100 md:col-span-2">
        <div class="mb-2 flex items-center justify-between">
            <h4 class="text-sm font-semibold text-gray-700">Visitors and registrations — {{ today()->subDays(29)->format('j M') }} to {{ now()->format('j M Y') }}</h4>
            <a href="{{ route('admin.visitors', $filters) }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">Visitor log <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
        <div class="h-72"><canvas id="dailyChart" aria-label="Registrations per day over the last 30 days" role="img"></canvas></div>
    </div>
    <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100">
        <h4 class="mb-2 text-sm font-semibold text-gray-700">How confirmations went</h4>
        @if(! $kpi['period'])
            <p class="flex h-72 items-center justify-center text-sm text-gray-400">No registrations in this period yet.</p>
        @else
            <div class="h-72"><canvas id="confirmChart" aria-label="Confirmation delivery" role="img"></canvas></div>
        @endif
    </div>

    <!-- Regions + latest -->
    <div class="col-span-1 rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100 md:col-span-2">
        <div class="mb-2 flex items-center justify-between">
            <h4 class="text-sm font-semibold text-gray-700">Registrants by region</h4>
            <span class="text-xs text-gray-500">{{ $regions->where('count', '>', 0)->count() }} of 16 regions reached</span>
        </div>
        <div class="h-80"><canvas id="regionChart" aria-label="Registrants per region" role="img"></canvas></div>
    </div>
    <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100">
        <div class="mb-3 flex items-center justify-between">
            <h4 class="text-sm font-semibold text-gray-700">Latest registrations</h4>
            <a href="{{ route('admin.registrants.index', $filters) }}" class="text-xs font-medium text-primary-600 hover:text-primary-700">All registrants</a>
        </div>
        @forelse($recent as $r)
            <a href="{{ route('admin.registrants.show', $r) }}" class="flex items-center gap-3 border-b border-gray-100 py-2.5 last:border-0 hover:bg-gray-50">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">{{ mb_strtoupper(mb_substr($r->full_name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-gray-800">{{ $r->full_name }}</span>
                    <span class="block truncate text-xs text-gray-500">{{ $r->residential_location }}, {{ $r->region }}@unless($event) &bull; {{ $r->event?->name }}@endunless</span>
                </span>
                <span class="whitespace-nowrap text-xs text-gray-400">{{ $r->created_at->diffForHumans(null, true) }}</span>
            </a>
        @empty
            <p class="py-10 text-center text-sm text-gray-400">No registrations yet.</p>
        @endforelse
    </div>

    <!-- Event progress table -->
    <div class="col-span-1 overflow-hidden rounded-md bg-white shadow-sm ring-1 ring-gray-100 md:col-span-2">
        <div class="border-b border-gray-100 p-4">
            <h4 class="text-sm font-semibold text-gray-700">Event progress</h4>
            <p class="text-xs text-gray-500">Places filled and attendees checked in for each event.</p>
        </div>
        @if($eventRows->isEmpty())
            <p class="p-8 text-center text-sm text-gray-400">No events yet. <a href="{{ route('admin.events.create') }}" class="font-medium text-primary-600">Create one</a>.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead><tr><th class="text-left">Event</th><th class="text-right">Registered</th><th class="w-40 text-left">Places filled</th><th class="w-40 text-left">Checked in</th><th></th></tr></thead>
                    <tbody>
                    @foreach($eventRows as $e)
                        @php
                            $filled = $e->capacity ? min(100, round($e->registrants_count / $e->capacity * 100)) : null;
                            $arrived = $e->registrants_count ? round($e->checked_in_count / $e->registrants_count * 100) : 0;
                        @endphp
                        <tr class="border-t">
                            <td class="py-3"><div class="flex items-center gap-3">
                                @if($e->flyerUrl())<img src="{{ $e->flyerUrl() }}" alt="" class="h-12 w-9 shrink-0 rounded object-cover ring-1 ring-gray-200">@else<span class="flex h-12 w-9 shrink-0 items-center justify-center rounded bg-primary-50 text-primary-600"><i class="fas fa-calendar-days text-xs"></i></span>@endif
                                <div><span class="font-medium text-gray-800">{{ $e->name }}</span>
                                <span class="block text-xs text-gray-500">{{ $e->shortWhen() ?? 'No date set' }} @if($e->closedReason())&bull; <span class="text-gray-400">Closed</span>@else&bull; <span class="text-green-600">Open</span>@endif</span></div></div></td>
                            <td class="text-right text-base font-semibold text-gray-800 tabular-nums">{{ number_format($e->registrants_count) }}</td>
                            <td>@if($filled !== null)
                                    <div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full {{ $filled >= 90 ? 'bg-[#f5922f]' : 'bg-[#42a5dc]' }}" style="width: {{ $filled }}%"></div></div><span class="w-10 text-right text-xs text-gray-600">{{ $filled }}%</span></div>
                                @else<span class="text-xs text-gray-400">No limit</span>@endif</td>
                            <td><div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-[#8cc152]" style="width: {{ $arrived }}%"></div></div><span class="w-10 text-right text-xs text-gray-600">{{ $arrived }}%</span></div></td>
                            <td class="whitespace-nowrap text-right text-sm">
                                <a href="{{ route('admin.registrants.index', ['event' => $e->id]) }}" class="font-medium text-primary-600 hover:text-primary-700">Registrants</a>
                                <a href="{{ route('admin.events.edit', $e) }}" class="ml-3 font-medium text-primary-600 hover:text-primary-700">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <h4 class="mb-3 text-sm font-semibold text-gray-700">Top locations</h4>
            @forelse($topLocations as $i => $l)
                <div class="flex items-center gap-3 py-2">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white {{ $tileColors[$i] ?? 'bg-[#42a5dc]' }}">{{ $i + 1 }}</span>
                    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-gray-800">{{ $l->residential_location }}</span><span class="block text-xs text-gray-500">{{ $l->region }}</span></span>
                    <span class="text-sm font-semibold text-gray-700">{{ $l->n }}</span>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-gray-400">Appears once people register.</p>
            @endforelse
        </div>

        <div class="overflow-hidden rounded-md bg-white shadow-sm ring-1 ring-gray-100">
            @if($featured)
                @if($featured->flyerUrl())
                    <a href="{{ $featured->publicUrl() }}" target="_blank" class="block bg-slate-900" title="Open the registration page">
                        <img src="{{ $featured->flyerUrl() }}" alt="{{ $featured->name }} flyer" class="mx-auto max-h-96 w-full object-contain">
                    </a>
                @endif
                <div class="p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-primary-600">{{ $next && $featured->is($next) ? 'Next event' : 'Featured event' }}</p>
                    <p class="mt-1 font-semibold text-gray-800">{{ $featured->name }}</p>
                    <p class="text-xs text-gray-500">{{ $featured->whenText() ?? 'Date and time not set yet' }}@if($next && $featured->is($next)) &bull; in {{ $daysToNext }} {{ \Illuminate\Support\Str::plural('day', $daysToNext) }}@endif</p>
                    @if($featured->venue)<p class="truncate text-xs text-gray-500"><i class="fas fa-location-dot"></i> {{ $featured->venue }}</p>@endif
                    <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-3 text-sm">
                        <span class="text-gray-600">{{ number_format($featured->registrants_count) }} registered{{ $featured->capacity ? ' of ' . number_format($featured->capacity) : '' }}</span>
                        <span class="space-x-3"><a href="{{ $featured->publicUrl() }}" target="_blank" class="font-medium text-primary-600 hover:text-primary-700">View page</a><a href="{{ route('admin.events.edit', $featured) }}" class="font-medium text-primary-600 hover:text-primary-700">Edit</a></span>
                    </div>
                    @unless($featured->flyerUrl())<p class="mt-2 text-xs text-gray-500"><a href="{{ route('admin.events.edit', $featured) }}" class="font-medium text-primary-600">Add a flyer</a> to show it here and on the registration page.</p>@endunless
                </div>
            @else
                <p class="p-4 text-sm text-gray-500">No event yet. <a href="{{ route('admin.events.create') }}" class="font-medium text-primary-600">Create one</a>.</p>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) return;
    Chart.defaults.font.family = 'Poppins, sans-serif';
    Chart.defaults.color = '#6b7280';
    const C = { blue: '#42a5dc', green: '#8cc152', orange: '#f5922f', red: '#da4453', slate: '#5b6f8f', purple: '#967adc' };
    const palette = [C.blue, C.green, C.orange, C.purple, C.slate];
    const whole = { beginAtZero: true, ticks: { precision: 0 } };

    const days = @json($days);
    new Chart(document.getElementById('dailyChart'), {
        type: 'line',
        data: { labels: days.map(d => d.label), datasets: [
            { label: 'Link visitors', data: days.map(d => d.visitors), borderColor: C.blue, backgroundColor: C.blue + '18', fill: true, tension: .3, borderWidth: 2, pointRadius: 3, pointHoverRadius: 6, pointBackgroundColor: C.blue },
            { label: 'Registrations', data: days.map(d => d.count), borderColor: C.purple, backgroundColor: C.purple + '22', fill: true, tension: .3, borderWidth: 2, pointRadius: 3, pointHoverRadius: 6, pointBackgroundColor: C.purple },
        ] },
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
            scales: { y: whole, x: { grid: { display: false }, ticks: { maxRotation: 45, minRotation: 45, autoSkip: true, maxTicksLimit: 15 } } } },
    });

    const confirmCanvas = document.getElementById('confirmChart');
    if (confirmCanvas) {
        const c = @json($confirm);
        new Chart(confirmCanvas, {
            type: 'doughnut',
            data: { labels: ['Email and SMS', 'Email only', 'SMS only', 'Not sent'], datasets: [{ data: [c.both_sent, c.email_only, c.sms_only, c.none_sent].map(Number), backgroundColor: [C.green, C.blue, C.orange, C.red], borderWidth: 2, borderColor: '#fff' }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom' } } },
        });
    }

    const regions = @json($regions);
    new Chart(document.getElementById('regionChart'), {
        type: 'bar',
        data: { labels: regions.map(r => r.label), datasets: [{ label: 'Registrants', data: regions.map(r => r.count), backgroundColor: regions.map((_, i) => palette[i % 5]), borderRadius: 3 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
            scales: { y: whole, x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 } } },
            onClick: (e, els) => { if (els.length) window.location = @json(route('admin.registrants.index', $filters)) + (@json((bool) $filters) ? '&' : '?') + 'region=' + encodeURIComponent(regions[els[0].index].label); },
            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; } },
    });
})();
</script>
@endpush
