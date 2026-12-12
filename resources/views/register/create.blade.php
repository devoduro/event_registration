@extends('layouts.public')
@section('title', 'Register · ' . $event->name)
@php $spots = $event->spotsLeft(); @endphp
@section('content')
    {{-- On phones the brand panel is hidden, so the flyer sits above the heading. --}}
    @if($event->flyerUrl())
        <a href="{{ $event->flyerUrl() }}" target="_blank" class="mb-8 block overflow-hidden rounded-xl bg-brand-400 p-2 shadow-sm lg:hidden">
            <img src="{{ $event->flyerUrl() }}" alt="{{ $event->name }} flyer" class="max-h-[60vh] w-full rounded-lg object-contain">
        </a>
    @endif

    @if($closed)
        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600"><i class="fas fa-lock"></i> Registration closed</span>
    @else
        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 ring-1 ring-green-200"><span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Registration open</span>
    @endif
    <h1 class="mt-4 text-4xl font-extrabold tracking-tight text-gray-900">{{ $event->name }}</h1>
    <div class="mt-3 space-y-1.5 text-sm text-gray-500">
        @if($event->whenText())<p><i class="far fa-calendar w-5 text-brand-600"></i>{{ $event->whenText() }}</p>@endif
        @if($event->venue)<p><i class="fas fa-location-dot w-5 text-brand-600"></i>{{ $event->venue }} · <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($event->venue) }}" target="_blank" rel="noopener" class="font-medium text-brand-600 underline underline-offset-2 hover:text-brand-800">Map</a></p>@endif
        @if(! $closed && $spots !== null)<p><i class="fas fa-users w-5 text-brand-600"></i>{{ number_format($spots) }} {{ \Illuminate\Support\Str::plural('place', $spots) }} left</p>@endif
        @if(! $closed && $event->registration_closes_at)<p><i class="fas fa-hourglass-half w-5 text-brand-600"></i>Closes {{ $event->registration_closes_at->format('D j M Y, g:ia') }}</p>@endif
    </div>
    @if($event->description)
        <details class="group mt-4 text-sm text-gray-600" @if(mb_strlen($event->description) < 300) open @endif>
            <summary class="cursor-pointer list-none font-medium text-brand-600 hover:text-brand-800"><span class="group-open:hidden">About this event <i class="fas fa-chevron-down text-xs"></i></span><span class="hidden group-open:inline">About this event <i class="fas fa-chevron-up text-xs"></i></span></summary>
            <div class="mt-2 whitespace-pre-line leading-relaxed">{{ $event->description }}</div>
        </details>
    @endif

    @if($closed)
        <div class="mt-8 rounded-md border border-gray-200 bg-gray-50 px-4 py-6 text-center">
            <p class="font-semibold text-gray-800">{{ $closed }}</p>
            <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-brand-600 underline underline-offset-2 hover:text-brand-800">See other events</a>
        </div>
    @else
        @if(session('error'))
            <div class="mt-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>
        @elseif($errors->any())
            <div class="mt-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Please correct the {{ $errors->count() === 1 ? 'field' : 'fields' }} marked below.</div>
        @endif

        <form method="POST" action="{{ route('event.register', $event) }}" class="mt-8 space-y-5" id="regForm" novalidate>
            @csrf
            <x-public-field name="full_name" label="Full name" placeholder="e.g. Ama Mensah" autocomplete="name" maxlength="150" />
            <x-public-field name="phone" label="Phone number" type="tel" placeholder="024 123 4567" inputmode="tel" autocomplete="tel" hint="We'll text your confirmation to this number." />
            <x-public-field name="email" label="Email address" type="email" placeholder="you@example.com" autocomplete="email" maxlength="150" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-public-field name="region" label="Region" :options="$regions" placeholder="Select your region" />
                <x-public-field name="residential_location" label="Residential location" placeholder="e.g. East Legon" autocomplete="address-level2" maxlength="150" />
            </div>

            <button type="submit" class="flex w-full items-center justify-center rounded-md bg-brand-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-300 disabled:opacity-70">
                Register
            </button>
        </form>
        <p class="mt-8 text-center text-sm text-gray-500"><i class="fas fa-shield-halved mr-1 text-brand-600"></i> Your details are only used for this event.</p>
        <script>
            // Prevent double registrations and show progress (as on the jhs_portal sign-in page).
            document.getElementById('regForm').addEventListener('submit', function () {
                var b = this.querySelector('button[type=submit]');
                b.disabled = true;
                b.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Please wait…';
            });
        </script>
    @endif
@endsection
