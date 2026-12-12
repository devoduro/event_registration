@extends('layouts.app')
@section('title', $event->exists ? 'Edit ' . $event->name : 'New event')
@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10';
    $head = 'card-head';
    $dt = fn ($v) => $v ? $v->format('Y-m-d\TH:i') : '';
    $defaultSms = \App\Models\Setting::get('sms_template');
@endphp
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="Events" :title="$event->exists ? $event->name : 'New event'" :subtitle="$event->exists ? number_format($event->registrants_count) . ' registered so far' : 'Enter the details people will see on the registration page.'">
    <a href="{{ route('admin.events.index') }}"><i class="fas fa-arrow-left"></i> All events</a>
    @if($event->exists)<a class="primary" href="{{ route('admin.registrants.index', ['event' => $event->id]) }}"><i class="fas fa-users"></i> Registrants</a>@endif
</x-dashboard-hero>

@if($event->exists)
    <div class="mb-5 rounded-xl border border-[#8fb8d8] bg-sky-50 p-4">
        <div class="text-sm font-semibold text-[#1c3041]"><i class="fas fa-link"></i> Registration link: share this with people</div>
        <div class="mt-2 flex flex-wrap gap-2">
            <input id="eventLink" readonly value="{{ $event->publicUrl() }}" class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 font-mono text-sm">
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('eventLink').value); this.textContent='Copied'" class="rounded-lg bg-[#1c3041] px-4 py-2 text-sm font-semibold text-white">Copy</button>
            <a href="{{ $event->publicUrl() }}" target="_blank" class="rounded-lg bg-white px-4 py-2 text-sm font-semibold ring-1 ring-slate-200 hover:bg-slate-50">Open</a>
        </div>
    </div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" class="grid gap-5 xl:grid-cols-3">
    @csrf @if($event->exists) @method('PUT') @endif

    <section class="bg-white rounded-xl overflow-hidden xl:col-span-2">
        <div class="{{ $head }}">Event details</div>
        <div class="p-4 grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="text-sm font-medium">Event name <span class="text-red-500">*</span></label>
                <input name="name" value="{{ old('name', $event->name) }}" required maxlength="150" class="{{ $field }}" placeholder="e.g. Youth Leadership Summit 2027"></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label>
                <textarea name="description" rows="5" maxlength="5000" class="{{ $field }}" placeholder="What the event is about, who should attend, what to bring…">{{ old('description', $event->description) }}</textarea>
                <p class="mt-1 text-xs text-slate-400">Shown above the registration form.</p></div>
            <div class="sm:col-span-2"><label class="text-sm font-medium">Venue</label>
                <input name="venue" value="{{ old('venue', $event->venue) }}" maxlength="200" class="{{ $field }}" placeholder="e.g. Accra International Conference Centre"></div>
            <div><label class="text-sm font-medium">Starts</label>
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $dt($event->starts_at)) }}" class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Ends</label>
                <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $dt($event->ends_at)) }}" class="{{ $field }}"></div>
        </div>
    </section>

    <div class="space-y-5">
        <section class="bg-white rounded-xl overflow-hidden">
            <div class="{{ $head }}">Flyer</div>
            <div class="p-4 space-y-3">
                @if($event->flyerUrl())
                    <a href="{{ $event->flyerUrl() }}" target="_blank" class="block"><img src="{{ $event->flyerUrl() }}" alt="Current flyer" class="w-full rounded-lg ring-1 ring-slate-200"></a>
                    <label class="flex items-center gap-2 text-sm text-red-700"><input type="checkbox" name="remove_flyer" value="1" class="h-4 w-4"> Remove this flyer</label>
                @else
                    <div id="flyerEmpty" class="grid place-items-center rounded-lg border-2 border-dashed border-slate-200 bg-slate-50 py-8 text-center text-sm text-slate-400">
                        <span><i class="fas fa-image mb-2 block text-3xl"></i>No flyer yet</span></div>
                @endif
                <img id="flyerPreview" alt="" class="hidden w-full rounded-lg ring-1 ring-slate-200">
                <div><label class="text-sm font-medium">{{ $event->flyerUrl() ? 'Replace flyer' : 'Upload flyer' }}</label>
                    <input type="file" name="flyer" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#1c3041] file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-[#14212d]"
                           onchange="const f=this.files[0],p=document.getElementById('flyerPreview');if(f){p.src=URL.createObjectURL(f);p.classList.remove('hidden');document.getElementById('flyerEmpty')?.classList.add('hidden')}">
                    <p class="mt-1 text-xs text-slate-400">JPG, PNG or WebP, up to 10 MB. Shown on the registration page and when the link is shared on WhatsApp or Facebook.</p></div>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="flyer_in_email" value="1" @checked(old('flyer_in_email', $event->flyer_in_email ?? true)) class="mt-0.5 h-4 w-4"> Include the flyer in the confirmation email</label>
            </div>
        </section>

        <section class="bg-white rounded-xl overflow-hidden">
            <div class="{{ $head }}">Registration</div>
            <div class="p-4 space-y-4">
                <label class="flex items-start gap-3 rounded-lg bg-slate-50 p-3">
                    <input type="checkbox" name="is_open" value="1" @checked(old('is_open', $event->is_open)) class="mt-1 h-4 w-4">
                    <span><span class="block text-sm font-semibold">Registration open</span><span class="block text-xs text-slate-500">Untick to stop new registrations.</span></span>
                </label>
                <div><label class="text-sm font-medium">Close registration on</label>
                    <input type="datetime-local" name="registration_closes_at" value="{{ old('registration_closes_at', $dt($event->registration_closes_at)) }}" class="{{ $field }}">
                    <p class="mt-1 text-xs text-slate-400">Optional. Leave empty to keep it open until you close it.</p></div>
                <div><label class="text-sm font-medium">Capacity</label>
                    <input type="number" name="capacity" min="1" value="{{ old('capacity', $event->capacity) }}" class="{{ $field }}" placeholder="No limit">
                    <p class="mt-1 text-xs text-slate-400">Registration closes when this many people have registered.</p></div>
            </div>
        </section>
    </div>

    <section class="bg-white rounded-xl overflow-hidden xl:col-span-3">
        <div class="{{ $head }}">Confirmation messages for this event</div>
        <div class="p-4 grid gap-4 lg:grid-cols-2">
            <div><label class="text-sm font-medium">SMS text</label>
                <textarea name="sms_template" rows="3" maxlength="480" class="{{ $field }}" placeholder="{{ $defaultSms }}">{{ old('sms_template', $event->sms_template) }}</textarea>
                <p class="mt-1 text-xs text-slate-400">Leave empty to use the default from Settings. Placeholders: <code>{name}</code> <code>{full_name}</code> <code>{event}</code> <code>{date}</code> <code>{venue}</code> <code>{when}</code> <code>{code}</code>. 160 characters = 1 SMS.</p></div>
            <div><label class="text-sm font-medium">Extra email paragraph</label>
                <textarea name="email_message" rows="3" maxlength="3000" class="{{ $field }}" placeholder="e.g. Doors open at 8:30am. Please bring a valid ID.">{{ old('email_message', $event->email_message) }}</textarea>
                <p class="mt-1 text-xs text-slate-400">Added to the confirmation email, below "Your place is confirmed".</p></div>
        </div>
    </section>

    <div class="xl:col-span-3 flex flex-wrap items-center gap-3">
        <button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-5 py-2.5 text-sm font-semibold"><i class="fas fa-floppy-disk"></i> {{ $event->exists ? 'Save event' : 'Create event' }}</button>
        <a href="{{ route('admin.events.index') }}" class="text-sm text-slate-500">Cancel</a>
    </div>
</form>

@if($event->exists && ! $event->registrants_count)
    <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="mt-6" onsubmit="return confirm('Delete this event? This cannot be undone.')">@csrf @method('DELETE')
        <button class="rounded-lg border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"><i class="fas fa-trash"></i> Delete event</button>
    </form>
@endif
@endsection
