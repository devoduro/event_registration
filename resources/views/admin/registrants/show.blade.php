@extends('layouts.app')
@section('title', $registrant->full_name)
@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10';
    $head = 'card-head';
@endphp
@section('content')
<x-dashboard-hero class="mb-6" :eyebrow="$registrant->reference" :title="$registrant->full_name" :subtitle="'Registered ' . $registrant->created_at->format('l, d F Y \a\t g:ia')">
    <x-slot:chips>
        @if($registrant->event)<span><i class="fas fa-calendar-days"></i> {{ $registrant->event->name }}</span>@endif
        <span><i class="fas fa-phone"></i> {{ $registrant->phone }}</span>
        <span><i class="fas fa-envelope"></i> {{ $registrant->email }}</span>
        <span><i class="fas fa-location-dot"></i> {{ $registrant->residential_location }}, {{ $registrant->region }}</span>
        @if($registrant->checked_in_at)<span><i class="fas fa-circle-check"></i> Checked in {{ $registrant->checked_in_at->format('d M, g:ia') }}</span>@endif
    </x-slot:chips>
    <a href="{{ route('admin.registrants.index') }}"><i class="fas fa-arrow-left"></i> All registrants</a>
</x-dashboard-hero>

<div class="grid gap-5 xl:grid-cols-3">
    <section class="bg-white rounded-xl overflow-hidden xl:col-span-2">
        <div class="{{ $head }}">Details</div>
        <form method="POST" action="{{ route('admin.registrants.update', $registrant) }}" class="p-4 grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
            <div class="sm:col-span-2"><label class="text-sm font-medium">Full name</label><input name="full_name" value="{{ old('full_name', $registrant->full_name) }}" required class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Phone</label><input name="phone" value="{{ old('phone', $registrant->phone) }}" required class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Email</label><input type="email" name="email" value="{{ old('email', $registrant->email) }}" required class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Region</label>
                <select name="region" class="{{ $field }}">@foreach($regions as $r)<option @selected(old('region', $registrant->region) === $r)>{{ $r }}</option>@endforeach</select></div>
            <div><label class="text-sm font-medium">Residential location</label><input name="residential_location" value="{{ old('residential_location', $registrant->residential_location) }}" required class="{{ $field }}"></div>
            <div class="sm:col-span-2"><button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-4 py-2 text-sm font-semibold"><i class="fas fa-floppy-disk"></i> Save changes</button></div>
        </form>
    </section>

    <div class="space-y-5">
        <section class="bg-white rounded-xl overflow-hidden">
            <div class="{{ $head }}">Confirmations</div>
            <ul class="p-4 space-y-2 text-sm">
                <li class="flex justify-between"><span><i class="fas fa-envelope w-5 text-slate-400"></i> Email</span>@include('admin.registrants._sent', ['at' => $registrant->email_sent_at, 'sentLabel' => null])</li>
                <li class="flex justify-between"><span><i class="fas fa-comment-sms w-5 text-slate-400"></i> SMS</span>@include('admin.registrants._sent', ['at' => $registrant->sms_sent_at, 'sentLabel' => null])</li>
            </ul>
            <form method="POST" action="{{ route('admin.registrants.resend', $registrant) }}" class="px-4 pb-4 flex gap-2">@csrf
                <select name="channel" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm flex-1">
                    <option value="both">Email and SMS</option><option value="email">Email only</option><option value="sms">SMS only</option>
                </select>
                <button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-4 py-2 text-sm font-semibold"><i class="fas fa-rotate-right"></i> Resend</button>
            </form>
        </section>

        <section class="bg-white rounded-xl overflow-hidden">
            <div class="{{ $head }}">Event check-in</div>
            <form method="POST" action="{{ route('admin.registrants.checkin', $registrant) }}" class="p-4">@csrf
                <button class="w-full rounded-lg px-4 py-2.5 text-sm font-semibold {{ $registrant->checked_in_at ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-[#8cc152] text-white hover:bg-[#74a83b]' }}">
                    {{ $registrant->checked_in_at ? 'Undo check-in' : 'Check in now' }}</button>
            </form>
        </section>

        <section class="bg-white rounded-xl overflow-hidden">
            <div class="card-head !text-red-700">Delete</div>
            <form method="POST" action="{{ route('admin.registrants.destroy', $registrant) }}" class="p-4" onsubmit="return confirm('Delete {{ addslashes($registrant->full_name) }}? This cannot be undone.')">@csrf @method('DELETE')
                <button class="w-full rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"><i class="fas fa-trash"></i> Delete registrant</button>
            </form>
        </section>
    </div>

    <section class="bg-white rounded-xl overflow-hidden xl:col-span-3">
        <div class="{{ $head }}">SMS history</div>
        <div class="overflow-x-auto"><table class="w-full text-sm">
            <thead class="text-left text-slate-500 text-xs"><tr><th class="p-3">When</th><th>Message</th><th class="p-3">Result</th></tr></thead>
            @forelse($registrant->smsLogs as $l)
                <tr class="border-t align-top"><td class="p-3 whitespace-nowrap">{{ $l->created_at->format('d M, g:ia') }}</td><td class="text-slate-600">{{ $l->message }}</td>
                    <td class="p-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $l->success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $l->success ? 'Sent' : 'Failed' }}</span><div class="text-xs text-slate-400 mt-1">{{ $l->response }}</div></td></tr>
            @empty <tr><td colspan="3" class="p-4 text-slate-400">No SMS sent.</td></tr> @endforelse
        </table></div>
    </section>
</div>
@endsection
