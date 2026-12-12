@extends('layouts.app')
@section('title', 'SMS log')
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="Speso" title="SMS log" subtitle="Every confirmation text sent to registrants, and the email and SMS settings in use.">
    <x-slot:chips><span><i class="fas fa-comment-sms"></i> {{ $stats['total'] }} messages</span></x-slot:chips>
</x-dashboard-hero>

<div class="grid gap-3 lg:grid-cols-3 mb-6">
    <section class="bg-white rounded-xl p-4 border-l-4 {{ $config['has_key'] ? 'border-l-[#8cc152]' : 'border-l-red-500' }}">
        <div class="text-sm font-semibold mb-2"><i class="fas fa-plug text-[#1c3041]"></i> Connections</div>
        <ul class="space-y-1.5 text-sm">
            <li class="flex justify-between"><span class="text-slate-500">SMS API key</span><span class="font-medium {{ $config['has_key'] ? 'text-green-700' : 'text-red-600' }}">{{ $config['has_key'] ? 'Set' : 'Missing' }}</span></li>
            <li class="flex justify-between"><span class="text-slate-500">Sender ID</span><span class="font-medium">{{ $config['sender'] ?: 'Not set' }}</span></li>
            <li class="flex justify-between"><span class="text-slate-500">Email mailer</span><span class="font-medium {{ $config['mailer'] === 'log' ? 'text-amber-600' : 'text-green-700' }}">{{ $config['mailer'] }}</span></li>
            <li class="flex justify-between gap-2"><span class="text-slate-500">From</span><span class="font-medium truncate">{{ $config['from'] }}</span></li>
        </ul>
        @unless($config['has_key'])<p class="mt-2 text-xs text-red-600">No SMS can be sent until <code>SPESO_API_KEY</code> is added to <code>.env</code>.</p>@endunless
        @if($config['mailer'] === 'log')<p class="mt-2 text-xs text-amber-700">Emails are written to <code>storage/logs</code>, not sent. Set <code>MAIL_MAILER=smtp</code> and the SMTP details in <code>.env</code>.</p>@endif
    </section>
    <section class="bg-white rounded-xl p-4 lg:col-span-2 border-l-4 border-l-[#1c3041]">
        <div class="text-sm font-semibold mb-2"><i class="fas fa-paper-plane text-[#1c3041]"></i> Send a test SMS</div>
        <form method="POST" action="{{ route('admin.sms.test') }}" class="grid gap-2 sm:grid-cols-[170px_1fr_auto]">@csrf
            <input name="phone" value="{{ old('phone', auth()->user()->phone) }}" required inputmode="tel" placeholder="0241234567" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10">
            <input name="message" value="{{ old('message') }}" maxlength="300" placeholder="Message (optional)" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10">
            <button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-4 py-2 text-sm font-semibold transition">Send test</button>
        </form>
        <p class="mt-2 text-xs text-slate-500">Sends one real message through Speso, so you can check your key, sender ID and balance.</p>
    </section>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
    <x-stat-tile color="blue" icon="fa-comment-sms" title="Total" :value="$stats['total']" sub="All attempts" />
    <x-stat-tile color="green" icon="fa-paper-plane" title="Sent" :value="$stats['sent']" sub="Accepted by Speso" />
    <x-stat-tile :color="$stats['failed'] ? 'red' : 'slate'" icon="fa-circle-exclamation" title="Failed" :value="$stats['failed']" sub="Check SPESO_API_KEY and balance" />
</div>

<div class="bg-white rounded-xl overflow-hidden">
    <div class="card-head">Messages</div>
    <div class="overflow-x-auto"><table class="w-full text-sm">
        <thead class="text-left text-slate-500 text-xs"><tr><th class="p-3">When</th><th>To</th><th>Purpose</th><th>Message</th><th class="p-3">Result</th></tr></thead>
        @forelse($logs as $l)
            <tr class="border-t border-slate-100 align-top hover:bg-sky-50/50"><td class="p-3 whitespace-nowrap">{{ $l->created_at->format('d M, g:ia') }}</td>
                <td class="whitespace-nowrap">@if($l->registrant)<a class="text-[#1c3041] font-medium" href="{{ route('admin.registrants.show', $l->registrant) }}">{{ $l->registrant->full_name }}</a><div class="text-xs text-slate-400">{{ $l->phone }}</div>@else{{ $l->phone }}@endif</td>
                <td><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs">{{ str_replace('_', ' ', $l->purpose) }}</span></td><td class="max-w-md text-slate-600">{{ $l->message }}</td>
                <td class="p-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $l->success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $l->success ? 'Sent' : 'Failed' }}</span><div class="text-xs text-slate-400 mt-1">{{ $l->response }}</div></td></tr>
        @empty <tr><td colspan="5" class="p-10 text-center text-slate-400"><i class="fas fa-comment-slash text-3xl mb-2 block"></i>No messages yet.</td></tr> @endforelse
    </table></div>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
