@extends('layouts.app')
@section('title', 'Registrants')
@php $field = 'rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10'; @endphp
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="{{ $events->firstWhere('id', (int) request('event'))?->name ?? 'All events' }}" title="Registrants" subtitle="Search, filter, check people in, and resend confirmations.">
    <x-slot:chips><span><i class="fas fa-users"></i> {{ number_format($registrants->total()) }} matching</span></x-slot:chips>
    <a class="primary" href="{{ route('admin.registrants.export', request()->query()) }}"><i class="fas fa-file-csv"></i> Export these</a>
</x-dashboard-hero>

<form method="GET" class="bg-white rounded-xl p-4 mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4 2xl:grid-cols-[minmax(0,1fr)_180px_150px_150px_140px_140px_auto]">
    <input name="q" value="{{ request('q') }}" placeholder="Name, phone, email, code or location" class="{{ $field }}">
    <select name="event" class="{{ $field }}">
        <option value="">All events</option>
        @foreach($events as $e)<option value="{{ $e->id }}" @selected((int) request('event') === $e->id)>{{ $e->name }}</option>@endforeach
    </select>
    <select name="region" class="{{ $field }}">
        <option value="">All regions</option>
        @foreach($regions as $r)<option @selected(request('region') === $r)>{{ $r }}</option>@endforeach
    </select>
    <select name="status" class="{{ $field }}">
        <option value="">Any status</option>
        @foreach(['checked_in' => 'Checked in', 'not_checked_in' => 'Not checked in', 'email_failed' => 'Email not sent', 'sms_failed' => 'SMS not sent'] as $k => $label)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="date" name="from" value="{{ request('from') }}" title="Registered from" class="{{ $field }}">
    <input type="date" name="to" value="{{ request('to') }}" title="Registered to" class="{{ $field }}">
    <div class="flex gap-2">
        <button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-4 py-2 text-sm font-semibold"><i class="fas fa-filter"></i> Filter</button>
        @if(request()->hasAny(['q', 'event', 'region', 'status', 'from', 'to']))<a href="{{ route('admin.registrants.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100">Clear</a>@endif
    </div>
</form>

<div class="bg-white rounded-xl overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="text-left text-slate-500 text-xs"><tr><th class="p-3">Code</th><th>Full name</th><th>Event</th><th>Phone</th><th>Email</th><th>Region</th><th>Residential location</th><th>Email</th><th>SMS</th><th>Registered</th><th class="p-3 text-right">Check-in</th></tr></thead>
        @forelse($registrants as $r)
            <tr class="border-t border-slate-100 hover:bg-sky-50/50">
                <td class="p-3 font-mono whitespace-nowrap"><a class="text-[#1c3041] font-semibold" href="{{ route('admin.registrants.show', $r) }}">{{ $r->reference }}</a></td>
                <td class="font-medium">{{ $r->full_name }}</td>
                <td class="text-slate-500">{{ $r->event?->name }}</td>
                <td class="whitespace-nowrap">{{ $r->phone }}</td>
                <td class="text-slate-600">{{ $r->email }}</td>
                <td class="whitespace-nowrap">{{ $r->region }}</td>
                <td>{{ $r->residential_location }}</td>
                <td>@include('admin.registrants._sent', ['at' => $r->email_sent_at, 'sentLabel' => null])</td>
                <td>@include('admin.registrants._sent', ['at' => $r->sms_sent_at, 'sentLabel' => null])</td>
                <td class="whitespace-nowrap text-slate-500">{{ $r->created_at->format('d M Y, g:ia') }}</td>
                <td class="p-3 text-right">
                    <form method="POST" action="{{ route('admin.registrants.checkin', $r) }}">@csrf
                        <button class="rounded-lg px-3 py-1.5 text-xs font-semibold whitespace-nowrap {{ $r->checked_in_at ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                            <i class="fas {{ $r->checked_in_at ? 'fa-circle-check' : 'fa-right-to-bracket' }}"></i> {{ $r->checked_in_at ? 'Checked in' : 'Check in' }}</button>
                    </form>
                </td>
            </tr>
        @empty <tr><td colspan="11" class="p-10 text-center text-slate-400"><i class="fas fa-users-slash text-3xl mb-2 block"></i>No registrants match.</td></tr> @endforelse
    </table></div>
</div>
<div class="mt-4">{{ $registrants->links() }}</div>
@endsection
