@extends('layouts.app')
@section('title', 'Admins')
@php $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10'; @endphp
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="Access" title="Admins" subtitle="People who can sign in to this dashboard." />

<div class="grid gap-5 xl:grid-cols-3">
    <section class="bg-white rounded-xl overflow-hidden xl:col-span-2">
        <div class="card-head">Accounts</div>
        <div class="overflow-x-auto"><table class="w-full text-sm">
            <thead class="text-left text-slate-500 text-xs"><tr><th class="p-3">Name</th><th>Email</th><th>Phone</th><th>Status</th><th class="p-3"></th></tr></thead>
            @foreach($users as $u)
                <tr class="border-t"><td class="p-3 font-medium">{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->phone ?? '—' }}</td>
                    <td><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $u->is_active ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-600' }}">{{ $u->is_active ? 'Active' : 'Disabled' }}</span></td>
                    <td class="p-3 text-right">@unless($u->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf<button class="text-xs font-semibold underline {{ $u->is_active ? 'text-red-600' : 'text-green-700' }}">{{ $u->is_active ? 'Disable' : 'Enable' }}</button></form>
                    @else <span class="text-xs text-slate-400">You</span> @endunless</td></tr>
            @endforeach
        </table></div>
    </section>
    <section class="bg-white rounded-xl overflow-hidden">
        <div class="card-head">Add an admin</div>
        <form method="POST" action="{{ route('admin.users.store') }}" class="p-4 space-y-3">@csrf
            <div><label class="text-sm font-medium">Name</label><input name="name" value="{{ old('name') }}" required class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Phone (optional)</label><input name="phone" value="{{ old('phone') }}" class="{{ $field }}"></div>
            <div><label class="text-sm font-medium">Password</label><input type="password" name="password" required minlength="8" class="{{ $field }}"></div>
            <button class="w-full rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-4 py-2 text-sm font-semibold"><i class="fas fa-user-plus"></i> Create admin</button>
        </form>
    </section>
</div>
@endsection
