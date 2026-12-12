@extends('layouts.app')
@section('title', 'My account')
@php
    $field = 'mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-4 focus:ring-brand/10';
    $head = 'card-head';
@endphp
@section('content')
<x-dashboard-hero class="mb-6" eyebrow="My account" :title="$user->name" :subtitle="$user->email . ($user->phone ? ' · ' . $user->phone : '')" />

<div class="grid gap-5 xl:grid-cols-2">
    <section class="bg-white rounded-xl overflow-hidden">
        <div class="{{ $head }}">Change password</div>
        <form method="POST" action="{{ route('admin.account.password') }}" class="p-4 space-y-4">@csrf @method('PUT')
            <div><label for="current_password" class="text-sm font-medium">Current password</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="{{ $field }}"></div>
            <div><label for="password" class="text-sm font-medium">New password</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $field }}">
                <p class="mt-1 text-xs text-slate-400">At least 8 characters, with letters and numbers.</p></div>
            <div><label for="password_confirmation" class="text-sm font-medium">Confirm new password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $field }}"></div>
            <button class="rounded-xl bg-brand hover:bg-brand-700 text-white shadow-sm px-5 py-2.5 text-sm font-semibold"><i class="fas fa-key"></i> Change password</button>
            <p class="text-xs text-slate-500">Other browsers signed in to your account will be signed out.</p>
        </form>
    </section>
</div>
@endsection
