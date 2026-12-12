@extends('layouts.app')
@section('title', 'Settings')
@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10';
    $head = 'card-head';
@endphp
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="Configure" title="Settings" subtitle="Your organisation's details and how confirmations are sent." />

<form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-5 xl:grid-cols-2">@csrf @method('PUT')
    <section class="bg-white rounded-xl overflow-hidden">
        <div class="{{ $head }}">Organisation</div>
        <div class="p-4 space-y-4">
            <div><label class="text-sm font-medium">Organisation name <span class="text-red-500">*</span></label>
                <input name="organisation_name" value="{{ old('organisation_name', $s['organisation_name']) }}" required maxlength="100" class="{{ $field }}">
                <p class="mt-1 text-xs text-slate-400">Shown on the registration pages, in the dashboard, and in emails.</p></div>
            <div><label class="text-sm font-medium">Help phone number</label>
                <input name="support_phone" value="{{ old('support_phone', $s['support_phone']) }}" maxlength="30" class="{{ $field }}" placeholder="Optional">
                <p class="mt-1 text-xs text-slate-400">Shown at the bottom of the registration page and in the email.</p></div>
        </div>
    </section>

    <section class="bg-white rounded-xl overflow-hidden">
        <div class="{{ $head }}">Email</div>
        <div class="p-4 space-y-4">
            <label class="flex items-start gap-3 rounded-lg bg-slate-50 p-3">
                <input type="checkbox" name="email_enabled" value="1" @checked(old('email_enabled', $s['email_enabled']) == '1') class="mt-1 h-4 w-4">
                <span><span class="block text-sm font-semibold">Send a confirmation email</span><span class="block text-xs text-slate-500">To every new registrant.</span></span>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="text-sm font-medium">From name</label>
                    <input name="mail_from_name" value="{{ old('mail_from_name', $s['mail_from_name']) }}" maxlength="100" class="{{ $field }}" placeholder="{{ $s['organisation_name'] }}"></div>
                <div><label class="text-sm font-medium">Reply-to email</label>
                    <input type="email" name="reply_to_email" value="{{ old('reply_to_email', $s['reply_to_email']) }}" maxlength="150" class="{{ $field }}" placeholder="Optional"></div>
            </div>
            <div class="rounded-lg border px-3 py-2 text-xs {{ $env['mailer'] === 'log' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-green-200 bg-green-50 text-green-800' }}">
                Mail server: <strong>{{ $env['mailer'] }}</strong> · sending from <strong>{{ $env['mail_from'] }}</strong>.
                @if($env['mailer'] === 'log') Emails are only written to the log file. Set <code>MAIL_MAILER=smtp</code> and the SMTP details in <code>.env</code> to send them.@endif
            </div>
        </div>
    </section>

    <section class="bg-white rounded-xl overflow-hidden xl:col-span-2">
        <div class="{{ $head }}">SMS</div>
        <div class="p-4 grid gap-4 lg:grid-cols-[1fr_2fr]">
            <div class="space-y-4">
                <label class="flex items-start gap-3 rounded-lg bg-slate-50 p-3">
                    <input type="checkbox" name="sms_enabled" value="1" @checked(old('sms_enabled', $s['sms_enabled']) == '1') class="mt-1 h-4 w-4">
                    <span><span class="block text-sm font-semibold">Send a confirmation SMS</span><span class="block text-xs text-slate-500">To every new registrant.</span></span>
                </label>
                <div><label class="text-sm font-medium">Sender ID</label>
                    <input name="sms_sender_id" value="{{ old('sms_sender_id', $s['sms_sender_id']) }}" maxlength="11" class="{{ $field }}" placeholder="{{ $env['sms_sender'] }}">
                    <p class="mt-1 text-xs text-slate-400">Up to 11 letters/numbers. Must be approved on your Speso account.</p></div>
                <div class="rounded-lg border px-3 py-2 text-xs {{ $env['sms_key'] ? 'border-green-200 bg-green-50 text-green-800' : 'border-red-200 bg-red-50 text-red-800' }}">
                    Speso API key: <strong>{{ $env['sms_key'] ? 'set' : 'missing' }}</strong>. @unless($env['sms_key'])Add <code>SPESO_API_KEY</code> to <code>.env</code>; it is kept out of the database for safety.@endunless
                </div>
            </div>
            <div><label class="text-sm font-medium">Default SMS text <span class="text-red-500">*</span></label>
                <textarea id="smsTpl" name="sms_template" rows="4" maxlength="480" required class="{{ $field }}">{{ old('sms_template', $s['sms_template']) }}</textarea>
                <p class="mt-1 text-xs text-slate-400">Used for every event unless the event has its own text. Placeholders: <code>{name}</code> first name, <code>{full_name}</code>, <code>{event}</code>, <code>{date}</code>, <code>{venue}</code>, <code>{when}</code> (" on date, venue"), <code>{code}</code> registration code.
                    <span id="smsLen" class="font-semibold"></span></p></div>
        </div>
    </section>

    <div class="xl:col-span-2"><button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-5 py-2.5 text-sm font-semibold"><i class="fas fa-floppy-disk"></i> Save settings</button></div>
</form>
<script>
    (function () {
        const t = document.getElementById('smsTpl'), out = document.getElementById('smsLen');
        const show = () => out.textContent = t.value.length + ' characters before placeholders are filled in.';
        t.addEventListener('input', show); show();
    })();
</script>
@endsection
