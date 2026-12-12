@extends('layouts.public')
@section('title', 'Events')
@section('content')
    <h1 class="text-4xl font-extrabold tracking-tight text-gray-900">Upcoming events</h1>
    <p class="mt-2 text-gray-500">Choose an event to register.</p>
    @if($events->isEmpty())
        <div class="mt-8 rounded-md border border-gray-200 bg-gray-50 px-4 py-8 text-center">
            <i class="fas fa-calendar-xmark mb-2 block text-3xl text-gray-300"></i>
            <p class="font-semibold text-gray-800">No registrations open right now</p>
            <p class="mt-1 text-sm text-gray-500">Please check back soon.</p>
        </div>
    @else
        <div class="mt-8 space-y-3">
            @foreach($events as $e)
                <a href="{{ route('event.show', $e) }}" class="group flex items-center gap-4 rounded-md border border-gray-200 p-3 shadow-sm transition hover:border-brand-300 hover:shadow">
                    @if($e->flyerUrl())<img src="{{ $e->flyerUrl() }}" alt="" class="h-20 w-16 shrink-0 rounded object-cover">
                    @else<span class="flex h-20 w-16 shrink-0 items-center justify-center rounded bg-brand-50 text-brand-600"><i class="fas fa-calendar-days text-xl"></i></span>@endif
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-semibold text-gray-900">{{ $e->name }}</span>
                        @if($e->shortWhen())<span class="block text-sm text-gray-500"><i class="far fa-calendar mr-1 text-brand-600"></i>{{ $e->shortWhen() }}</span>@endif
                        @if($e->venue)<span class="block truncate text-sm text-gray-500"><i class="fas fa-location-dot mr-1 text-brand-600"></i>{{ $e->venue }}</span>@endif
                    </span>
                    <i class="fas fa-chevron-right text-gray-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600"></i>
                </a>
            @endforeach
        </div>
    @endif
@endsection
