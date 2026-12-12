@extends('layouts.public')
@section('title', 'Registered · ' . $event->name)
@section('panel-title', "You're in!")
@section('panel-text', 'See you at ' . $event->name . '.')
@section('content')
    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-green-50 text-2xl text-green-600 ring-8 ring-green-50/50"><i class="fas fa-check"></i></span>
    <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-gray-900">You're registered, {{ $registrant->firstName() }}</h1>
    <p class="mt-2 text-gray-500">Your place at <strong class="text-gray-700">{{ $event->name }}</strong> is confirmed.</p>

    <div class="mt-8 rounded-xl bg-brand-600 p-6 text-center text-white shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-100">Registration code</p>
        <p class="mt-2 font-mono text-3xl font-bold tracking-[0.25em]">{{ $registrant->reference }}</p>
        <p class="mt-2 text-xs text-brand-100">Show this code at the entrance</p>
    </div>

    <dl class="mt-6 divide-y divide-gray-100 rounded-md border border-gray-200 text-sm">
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-gray-500">Name</dt><dd class="text-right font-medium">{{ $registrant->full_name }}</dd></div>
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-gray-500">When</dt><dd class="text-right font-medium">{{ $event->shortWhen() ?? 'To be announced' }}</dd></div>
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-gray-500">Where</dt><dd class="text-right font-medium">{{ $event->venue ?? 'To be announced' }}</dd></div>
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-gray-500">Email</dt><dd class="text-right {{ $registrant->email_sent_at ? 'text-green-700' : 'text-gray-500' }}"><i class="fas {{ $registrant->email_sent_at ? 'fa-check' : 'fa-clock' }} mr-1"></i>{{ $registrant->email_sent_at ? 'Sent to ' : 'Not sent yet · ' }}{{ $registrant->email }}</dd></div>
        <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-gray-500">SMS</dt><dd class="text-right {{ $registrant->sms_sent_at ? 'text-green-700' : 'text-gray-500' }}"><i class="fas {{ $registrant->sms_sent_at ? 'fa-check' : 'fa-clock' }} mr-1"></i>{{ $registrant->sms_sent_at ? 'Sent to ' : 'Not sent yet · ' }}{{ $registrant->phone }}</dd></div>
    </dl>
    @if(! $registrant->email_sent_at || ! $registrant->sms_sent_at)
        <p class="mt-3 text-xs text-gray-500">Your registration is saved. The organisers will resend your confirmation.</p>
    @endif

    <div class="no-print mt-8 space-y-3">
        <button onclick="window.print()" class="flex w-full items-center justify-center gap-2 rounded-md bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700"><i class="fas fa-print"></i> Print or save</button>
        <a href="https://wa.me/?text={{ urlencode('I just registered for ' . $event->name . '. Register here: ' . $event->publicUrl()) }}" target="_blank" rel="noopener" class="flex w-full items-center justify-center gap-2 rounded-md border border-gray-300 px-4 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50"><i class="fab fa-whatsapp text-green-600"></i> Invite friends on WhatsApp</a>
    </div>
    <p class="no-print mt-8 text-center text-sm text-gray-500"><a href="{{ route('event.show', $event) }}" class="font-medium text-brand-600 underline underline-offset-2 hover:text-brand-800">Register someone else</a></p>
@endsection
