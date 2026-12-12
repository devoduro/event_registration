@extends('layouts.app')
@section('title', 'Events')
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="Manage" title="Events" subtitle="Create events, set their details, and open or close registration.">
    <x-slot:chips><span><i class="fas fa-calendar-days"></i> {{ $events->count() }} {{ \Illuminate\Support\Str::plural('event', $events->count()) }}</span></x-slot:chips>
    <a class="primary" href="{{ route('admin.events.create') }}"><i class="fas fa-plus"></i> New event</a>
</x-dashboard-hero>

<div class="bg-white rounded-xl overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="text-left text-slate-500 text-xs"><tr><th class="p-3">Event</th><th>Date</th><th>Venue</th><th class="text-right">Registered</th><th class="text-right">Checked in</th><th>Registration</th><th class="p-3 text-right">Actions</th></tr></thead>
        @forelse($events as $e)
            @php $reason = $e->closedReason(); @endphp
            <tr class="border-t border-slate-100 hover:bg-sky-50/50">
                <td class="p-3"><div class="flex items-center gap-3">
                    @if($e->flyerUrl())<img src="{{ $e->flyerUrl() }}" alt="" class="h-12 w-10 shrink-0 rounded object-cover ring-1 ring-slate-200">@else<span class="grid h-12 w-10 shrink-0 place-items-center rounded bg-slate-100 text-slate-300"><i class="fas fa-image"></i></span>@endif
                    <div><a href="{{ route('admin.events.edit', $e) }}" class="font-semibold text-[#1c3041]">{{ $e->name }}</a>
                    <div class="text-xs text-slate-400 font-mono">/e/{{ $e->slug }}</div></div></div></td>
                <td class="whitespace-nowrap">{{ $e->shortWhen() ?? '—' }}</td>
                <td>{{ $e->venue ?? '—' }}</td>
                <td class="text-right font-semibold"><a href="{{ route('admin.registrants.index', ['event' => $e->id]) }}" class="hover:underline">{{ number_format($e->registrants_count) }}</a>@if($e->capacity)<span class="text-slate-400 font-normal"> / {{ number_format($e->capacity) }}</span>@endif</td>
                <td class="text-right">{{ number_format($e->checked_in_count) }}</td>
                <td><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $reason ? 'bg-slate-200 text-slate-600' : 'bg-green-100 text-green-800' }}" @if($reason) title="{{ $reason }}" @endif>{{ $reason ? 'Closed' : 'Open' }}</span></td>
                <td class="p-3">
                    <div class="flex justify-end gap-2 whitespace-nowrap">
                        <a href="{{ $e->publicUrl() }}" target="_blank" class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold hover:bg-slate-200" title="Open the registration page"><i class="fas fa-arrow-up-right-from-square"></i></a>
                        <form method="POST" action="{{ route('admin.events.toggle', $e) }}">@csrf
                            <button class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $e->is_open ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-green-100 text-green-800 hover:bg-green-200' }}">{{ $e->is_open ? 'Close' : 'Open' }}</button></form>
                        <a href="{{ route('admin.events.edit', $e) }}" class="rounded-lg bg-[#1c3041] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#14212d]">Edit</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="p-10 text-center text-slate-400"><i class="fas fa-calendar-plus text-3xl mb-2 block"></i>No events yet. <a class="font-semibold text-[#1c3041] underline" href="{{ route('admin.events.create') }}">Create your first event</a>.</td></tr>
        @endforelse
    </table></div>
</div>
@endsection
