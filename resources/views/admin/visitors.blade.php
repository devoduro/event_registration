@extends('layouts.app')
@section('title', 'Link Visitors')
@section('subtitle', 'People who opened your registration links' . ($event ? ' for ' . $event->name : '') . ' · ' . $periods[$period])

@section('content')
@php
    $keep = request()->only(['event', 'period']);
    $icons = ['WhatsApp' => 'fab fa-whatsapp text-green-600', 'Facebook' => 'fab fa-facebook text-blue-600', 'Instagram' => 'fab fa-instagram text-pink-600', 'X / Twitter' => 'fab fa-x-twitter text-gray-800', 'TikTok' => 'fab fa-tiktok text-gray-800', 'LinkedIn' => 'fab fa-linkedin text-sky-700', 'Telegram' => 'fab fa-telegram text-sky-500', 'Google' => 'fab fa-google text-red-500', 'SMS' => 'fas fa-comment-sms text-[#f5922f]', 'Email' => 'fas fa-envelope text-[#967adc]', 'Direct' => 'fas fa-link text-gray-500'];
    $deviceIcons = ['Mobile' => 'fa-mobile-screen', 'Tablet' => 'fa-tablet-screen-button', 'Desktop' => 'fa-desktop'];
@endphp
<div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    <div class="col-span-1 flex flex-col gap-3 rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100 md:col-span-3 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" class="flex flex-wrap items-center gap-2 text-sm">
            <select name="event" onchange="this.form.submit()" class="max-w-[16rem] rounded-md border-gray-300 px-3 py-2 text-sm" aria-label="Event">
                <option value="">All events</option>
                @foreach($events as $e)<option value="{{ $e->id }}" @selected($event?->id === $e->id)>{{ $e->name }}</option>@endforeach
            </select>
            <select name="period" onchange="this.form.submit()" class="rounded-md border-gray-300 px-3 py-2 text-sm" aria-label="Period">
                @foreach($periods as $k => $label)<option value="{{ $k }}" @selected($period === (string) $k)>{{ $label }}</option>@endforeach
            </select>
            @foreach(['source', 'device'] as $f)
                @if(request($f))<a href="{{ request()->fullUrlWithoutQuery([$f, 'page']) }}" class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-3 py-1 text-xs font-medium text-primary-700 ring-1 ring-primary-200">{{ request($f) }} <i class="fas fa-xmark"></i></a>@endif
            @endforeach
        </form>
        @if($event)
            <div class="flex items-center gap-2 text-sm">
                <input id="shareLink" readonly value="{{ $event->publicUrl() }}?ref=whatsapp" class="w-72 rounded-md border-gray-300 bg-gray-50 px-3 py-2 text-xs text-gray-600">
                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('shareLink').value); this.innerText='Copied'" class="rounded-md bg-[#42a5dc] px-3 py-2 text-xs font-semibold text-white hover:bg-[#2c8fc6]">Copy</button>
            </div>
        @endif
    </div>

    <div class="col-span-1 grid grid-cols-1 gap-4 md:col-span-3 md:grid-cols-2 xl:grid-cols-4">
        <x-stat-tile color="blue" icon="fa-eye" title="Link Opens" sub="Every visit to the page" :value="number_format($stats['visits'])" :badge="$stats['today'] ? '+' . $stats['today'] . ' today' : null" />
        <x-stat-tile color="purple" icon="fa-user" title="Unique Visitors" sub="Different people / devices" :value="number_format($stats['unique'])" />
        <x-stat-tile color="green" icon="fa-user-check" title="Registered" sub="Visitors who signed up" :value="number_format($stats['converted'])" />
        <x-stat-tile color="orange" icon="fa-percent" title="Conversion" sub="Visitors who registered" :value="$stats['rate'] . '%'" />
    </div>

    <div class="col-span-1 rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100 md:col-span-2">
        <h4 class="mb-2 text-sm font-semibold text-gray-700">{{ $period === 'today' ? 'Visits by hour today' : 'Visits per day' }}</h4>
        <div class="h-72"><canvas id="trendChart" role="img" aria-label="Visits over time"></canvas></div>
    </div>
    <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100">
        <h4 class="mb-3 text-sm font-semibold text-gray-700">Where visitors came from</h4>
        @php $max = max(1, $sources->max('n') ?? 1); @endphp
        @forelse($sources as $s)
            <a href="{{ request()->fullUrlWithQuery(['source' => $s->label, 'page' => null]) }}" class="block py-1.5 hover:bg-gray-50">
                <div class="flex items-center justify-between text-sm"><span><i class="{{ $icons[$s->label] ?? 'fas fa-globe text-gray-400' }} mr-2 w-4"></i>{{ $s->label }}</span><span class="font-semibold text-gray-700">{{ number_format($s->n) }}</span></div>
                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-[#42a5dc]" style="width: {{ round($s->n / $max * 100) }}%"></div></div>
            </a>
        @empty
            <p class="py-10 text-center text-sm text-gray-400">No visits yet.</p>
        @endforelse
        <p class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-500">Tip: add <code class="rounded bg-gray-100 px-1">?ref=whatsapp</code>, <code class="rounded bg-gray-100 px-1">?ref=sms</code> or <code class="rounded bg-gray-100 px-1">?ref=facebook</code> to the link you share, so each channel is counted even when the app hides where the click came from.</p>
    </div>

    @foreach([['Devices', $devices, 'device'], ['Browsers', $browsers, null], ['Operating systems', $systems, null]] as [$title, $rows, $filter])
        <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100">
            <h4 class="mb-3 text-sm font-semibold text-gray-700">{{ $title }}</h4>
            @php $total = max(1, $rows->sum('n')); @endphp
            @forelse($rows as $i => $r)
                <{{ $filter ? 'a' : 'div' }} @if($filter) href="{{ request()->fullUrlWithQuery([$filter => $r->label, 'page' => null]) }}" @endif class="flex items-center gap-3 py-1.5 {{ $filter ? 'hover:bg-gray-50' : '' }}">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white {{ ['bg-[#42a5dc]', 'bg-[#8cc152]', 'bg-[#f5922f]', 'bg-[#967adc]', 'bg-[#5b6f8f]'][$i % 5] }}">
                        @if($filter)<i class="fas {{ $deviceIcons[$r->label] ?? 'fa-question' }}"></i>@else{{ $i + 1 }}@endif
                    </span>
                    <span class="flex-1 text-sm text-gray-800">{{ $r->label ?: 'Unknown' }}</span>
                    <span class="text-sm font-semibold text-gray-700">{{ round($r->n / $total * 100) }}%</span>
                </{{ $filter ? 'a' : 'div' }}>
            @empty
                <p class="py-6 text-center text-sm text-gray-400">No visits yet.</p>
            @endforelse
        </div>
    @endforeach

    <div class="col-span-1 overflow-hidden rounded-md bg-white shadow-sm ring-1 ring-gray-100 md:col-span-3">
        <div class="flex items-center justify-between border-b border-gray-100 p-4">
            <div><h4 class="text-sm font-semibold text-gray-700">Visitor log</h4>
                <p class="text-xs text-gray-500">Newest first. Repeat views by the same person within 30 minutes are counted once; link-preview bots and signed-in admins are left out. IP addresses are shortened for privacy.</p></div>
            <span class="text-xs text-gray-500">{{ number_format($log->total()) }} {{ \Illuminate\Support\Str::plural('visit', $log->total()) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead><tr><th class="text-left">When</th>@unless($event)<th class="text-left">Page</th>@endunless<th class="text-left">Source</th><th class="text-left">Device</th><th class="text-left">Browser / system</th><th class="text-left">IP</th><th class="text-left">Registered</th></tr></thead>
                <tbody>
                @forelse($log as $v)
                    <tr class="border-t">
                        <td class="whitespace-nowrap py-2.5"><span class="text-gray-800">{{ $v->created_at->format('j M, g:ia') }}</span><span class="block text-xs text-gray-400">{{ $v->created_at->diffForHumans() }}</span></td>
                        @unless($event)<td class="max-w-[14rem] truncate">{{ $v->event?->name ?? 'Events list' }}</td>@endunless
                        <td class="whitespace-nowrap"><i class="{{ $icons[$v->source] ?? 'fas fa-globe text-gray-400' }} mr-1.5 w-4"></i>{{ $v->source }}
                            @if($v->referrer)<span class="block max-w-[14rem] truncate text-xs text-gray-400" title="{{ $v->referrer }}">{{ $v->referrer }}</span>@endif</td>
                        <td class="whitespace-nowrap"><i class="fas {{ $deviceIcons[$v->device] ?? 'fa-question' }} mr-1.5 text-gray-400"></i>{{ $v->device }}</td>
                        <td class="whitespace-nowrap">{{ $v->browser }} <span class="text-gray-400">· {{ $v->os }}</span></td>
                        <td class="whitespace-nowrap font-mono text-xs text-gray-500">{{ $v->ip_masked ?? '—' }}</td>
                        <td>@if($v->registered)<span class="rounded-full bg-green-50 px-2 py-0.5 text-xs font-medium text-green-700 ring-1 ring-green-200"><i class="fas fa-check"></i> Yes</span>@else<span class="text-xs text-gray-400">No</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-12 text-center text-gray-400"><i class="fas fa-chart-line mb-2 block text-3xl text-gray-300"></i>No one has opened the link yet{{ $period !== 'all' ? ' in this period' : '' }}. Share it and visits will appear here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($log->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $log->links() }}</div>@endif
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
    const t = @json($trend);
    const sets = [{ label: 'Link opens', data: t.map(d => d.visits), borderColor: '#42a5dc', backgroundColor: '#42a5dc22', fill: true, tension: .3, borderWidth: 2, pointRadius: 3 }];
    if (t[0] && t[0].unique !== null) sets.push({ label: 'Unique visitors', data: t.map(d => d.unique), borderColor: '#967adc', backgroundColor: 'transparent', tension: .3, borderWidth: 2, pointRadius: 3 });
    new Chart(document.getElementById('trendChart'), {
        type: 'line', data: { labels: t.map(d => d.label), datasets: sets },
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: sets.length > 1, position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false }, ticks: { maxRotation: 45, autoSkip: true, maxTicksLimit: 15 } } } },
    });
})();
</script>
@endpush
