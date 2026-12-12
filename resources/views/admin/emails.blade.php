@extends('layouts.app')
@section('title', 'Email Log')
@section('subtitle', 'Every confirmation email attempt, with the mail server\'s reply when one fails.')

@section('content')
@php
    $hint = $lastFailure ? \App\Models\EmailLog::hint($lastFailure->response) : null;
    $input = 'rounded-md border-gray-300 px-3 py-2 text-sm focus:border-[#42a5dc] focus:outline-none focus:ring-1 focus:ring-[#42a5dc]';
@endphp
<div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    <div class="col-span-1 grid grid-cols-1 gap-4 md:col-span-3 md:grid-cols-2 xl:grid-cols-4">
        <x-stat-tile color="blue" icon="fa-envelope" title="Attempts" sub="All emails tried" :value="number_format($stats['total'])" :href="route('admin.emails')" />
        <x-stat-tile color="green" icon="fa-paper-plane" title="Sent" sub="Accepted by the mail server" :value="number_format($stats['sent'])" :href="route('admin.emails', ['status' => 'sent'])" />
        <x-stat-tile :color="$stats['failed'] ? 'red' : 'slate'" icon="fa-circle-exclamation" title="Failed" sub="See the reason in each row" :value="number_format($stats['failed'])" :href="route('admin.emails', ['status' => 'failed'])" />
        <x-stat-tile color="orange" icon="fa-user-clock" title="Still Not Emailed" sub="Registrants without a confirmation" :value="number_format($stats['unsent'])" :href="route('admin.registrants.index', ['status' => 'email_failed'])" />
    </div>

    @if($lastFailure && ! $lastFailure->success)
        <div class="col-span-1 rounded-md bg-red-50 p-4 ring-1 ring-red-200 md:col-span-3">
            <p class="text-sm font-semibold text-red-800"><i class="fas fa-circle-exclamation mr-1"></i> Last failure, {{ $lastFailure->created_at->diffForHumans() }} ({{ $lastFailure->email }})</p>
            <p class="mt-1 break-words font-mono text-xs text-red-700">{{ \Illuminate\Support\Str::limit($lastFailure->response, 400) }}</p>
            @if($hint)<p class="mt-2 text-sm text-red-800"><strong>How to fix:</strong> {{ $hint }}</p>@endif
        </div>
    @endif

    <!-- Settings in use -->
    <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100">
        <h4 class="mb-3 text-sm font-semibold text-gray-700"><i class="fas fa-plug mr-1 text-[#42a5dc]"></i> Mail settings in use</h4>
        <ul class="space-y-2 text-sm">
            <li class="flex justify-between gap-3"><span class="text-gray-500">Mailer</span><span class="font-medium {{ $config['mailer'] === 'smtp' ? 'text-green-700' : 'text-amber-600' }}">{{ $config['mailer'] }}</span></li>
            @if($config['mailer'] === 'smtp')
                <li class="flex justify-between gap-3"><span class="text-gray-500">Server</span><span class="truncate font-medium">{{ $config['host'] }}:{{ $config['port'] }}</span></li>
                <li class="flex justify-between gap-3"><span class="text-gray-500">Security</span><span class="font-medium">{{ $config['scheme'] }}</span></li>
                <li class="flex justify-between gap-3"><span class="text-gray-500">Login</span><span class="truncate font-medium">{{ $config['username'] ?: 'Not set' }}</span></li>
                <li class="flex justify-between gap-3"><span class="text-gray-500">Password</span><span class="font-medium {{ $config['has_password'] ? 'text-green-700' : 'text-red-600' }}">{{ $config['has_password'] ? 'Set' : 'Missing' }}</span></li>
            @endif
            <li class="flex justify-between gap-3"><span class="text-gray-500">From</span><span class="truncate font-medium">{{ $config['from'] }}</span></li>
        </ul>
        @if($config['mailer'] === 'log')<p class="mt-3 text-xs text-amber-700">Emails are only written to <code>storage/logs</code>. Set <code>MAIL_MAILER=smtp</code> and the SMTP details in <code>.env</code>.</p>@endif
        @if($config['mailer'] === 'smtp' && $config['username'] && $config['from'] && strcasecmp($config['username'], $config['from']) !== 0)
            <p class="mt-3 text-xs text-amber-700">The From address differs from the SMTP login. Gmail and most hosts reject or rewrite that: make <code>MAIL_FROM_ADDRESS</code> the same as <code>MAIL_USERNAME</code>.</p>
        @endif
        <p class="mt-3 text-xs text-gray-500">Change these in the <code>.env</code> file on the server, then run <code>php artisan config:clear</code>.</p>
    </div>

    <!-- Test + resend -->
    <div class="rounded-md bg-white p-4 shadow-sm ring-1 ring-gray-100 md:col-span-2">
        <h4 class="mb-3 text-sm font-semibold text-gray-700"><i class="fas fa-paper-plane mr-1 text-[#42a5dc]"></i> Send a test email</h4>
        <form method="POST" action="{{ route('admin.emails.test') }}" class="flex flex-col gap-2 sm:flex-row">@csrf
            <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required placeholder="you@example.com" class="{{ $input }} flex-1">
            <button class="rounded-md bg-[#42a5dc] px-4 py-2 text-sm font-semibold text-white hover:bg-[#2c8fc6]">Send test</button>
        </form>
        <p class="mt-2 text-xs text-gray-500">Sends one real email using the settings on the left. A failure shows the mail server's exact reply, and is added to the log below.</p>

        <div class="mt-5 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-gray-600"><strong>{{ number_format($stats['unsent']) }}</strong> {{ \Illuminate\Support\Str::plural('registrant', $stats['unsent']) }} still {{ $stats['unsent'] === 1 ? 'has' : 'have' }} no confirmation email. Once a test email works, resend to them in one go.</p>
            <form method="POST" action="{{ route('admin.emails.resend') }}" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').innerText = 'Sending…'">@csrf
                <button @disabled(! $stats['unsent']) class="whitespace-nowrap rounded-md bg-[#8cc152] px-4 py-2 text-sm font-semibold text-white hover:bg-[#74a83b] disabled:opacity-50"><i class="fas fa-rotate-right mr-1"></i> Resend unsent</button>
            </form>
        </div>
    </div>

    <!-- Log -->
    <div class="col-span-1 overflow-hidden rounded-md bg-white shadow-sm ring-1 ring-gray-100 md:col-span-3">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 p-4">
            <h4 class="text-sm font-semibold text-gray-700">Emails</h4>
            <div class="flex gap-1 text-xs">
                @foreach([null => 'All', 'sent' => 'Sent', 'failed' => 'Failed'] as $k => $label)
                    <a href="{{ route('admin.emails', array_filter(['status' => $k])) }}" class="rounded-full px-3 py-1 font-medium {{ $status === ($k ?: null) ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead><tr><th class="text-left">When</th><th class="text-left">To</th><th class="text-left">Purpose</th><th class="text-left">Subject</th><th class="text-left">Result</th></tr></thead>
                <tbody>
                @forelse($logs as $l)
                    <tr class="border-t align-top">
                        <td class="whitespace-nowrap py-3">{{ $l->created_at->format('j M, g:ia') }}<span class="block text-xs text-gray-400">{{ $l->created_at->diffForHumans() }}</span></td>
                        <td class="whitespace-nowrap">@if($l->registrant)<a class="font-medium text-primary-600 hover:text-primary-700" href="{{ route('admin.registrants.show', $l->registrant) }}">{{ $l->registrant->full_name }}</a><span class="block text-xs text-gray-400">{{ $l->email }}</span>@else{{ $l->email }}@endif</td>
                        <td><span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs">{{ $l->purpose }}</span></td>
                        <td class="max-w-xs text-gray-600">{{ $l->subject }}</td>
                        <td class="max-w-md py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $l->success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $l->success ? 'Sent' : 'Failed' }}</span>
                            <span class="mt-1 block break-words text-xs {{ $l->success ? 'text-gray-400' : 'font-mono text-red-700' }}">{{ \Illuminate\Support\Str::limit($l->response, 300) }}</span>
                            @if(! $l->success && ($h = \App\Models\EmailLog::hint($l->response)))<span class="mt-1 block text-xs text-gray-600"><i class="fas fa-lightbulb text-[#f5922f]"></i> {{ $h }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-12 text-center text-gray-400"><i class="fas fa-envelope-open mb-2 block text-3xl text-gray-300"></i>No emails yet. New registrations and test emails will appear here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())<div class="border-t border-gray-100 px-4 py-3">{{ $logs->links() }}</div>@endif
    </div>
</div>
@endsection
