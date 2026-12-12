{{--
    Split-screen public layout, modelled on jhs_portal's sign-in page: content on the left,
    a purple brand panel on the right showing the event flyer (or an illustration).
    Sections: title, content, panel-title, panel-text. Optional $event drives the flyer and link previews.
--}}
@php
    $orgName = \App\Models\Setting::get('organisation_name');
    $support = \App\Models\Setting::get('support_phone');
    $pageEvent = $event ?? null;
    $flyer = $pageEvent?->flyerUrl();
    $shareText = $pageEvent ? \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $pageEvent->description ?: trim('Register for ' . $pageEvent->name . '. ' . implode(' · ', array_filter([$pageEvent->shortWhen(), $pageEvent->venue])))), 180) : 'Register for events by ' . $orgName . '.';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6a4aa8">
    <title>@yield('title', $orgName) — {{ $orgName }}</title>
    <meta name="description" content="{{ $shareText }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $orgName }}">
    <meta property="og:title" content="{{ $pageEvent ? 'Register: ' . $pageEvent->name : $orgName }}">
    <meta property="og:description" content="{{ $shareText }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if($flyer)<meta property="og:image" content="{{ $flyer }}"><meta name="twitter:card" content="summary_large_image">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { sans: ['Inter', 'ui-sans-serif', 'system-ui'] },
            colors: { brand: { 50: '#f4f0fb', 100: '#e9e1f7', 300: '#c4b1ea', 400: '#a78bdf', 500: '#8b6bd1', 600: '#6a4aa8', 700: '#5a3d93', 800: '#462f73' } },
        } } };
    </script>
    <style>
        body :where(input:not([type=checkbox]):not([type=radio]), select, textarea) { border-width: 1px; }
        @media print { .no-print { display: none !important; } .print-full { width: 100% !important; } body { background: #fff !important; } }
    </style>
</head>
<body class="min-h-screen bg-white font-sans text-gray-900 antialiased">
<div class="flex min-h-screen">
    <!-- Content side -->
    <div class="print-full flex w-full flex-col px-6 py-8 sm:px-10 lg:w-1/2 xl:px-16">
        <div class="flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-lg bg-brand-600 text-white"><i class="fas fa-calendar-check"></i></span>
                <span class="text-xl font-semibold tracking-tight text-gray-900">{{ $orgName }}</span>
            </a>
            @if($support)<a href="tel:{{ preg_replace('/[^\d+]/', '', $support) }}" class="no-print hidden text-sm font-medium text-gray-500 hover:text-brand-700 sm:inline"><i class="fas fa-phone mr-1 text-brand-600"></i>{{ $support }}</a>@endif
        </div>

        <div class="flex flex-1 items-center justify-center py-10">
            <div class="w-full max-w-md">
                @yield('content')
            </div>
        </div>

        <p class="text-xs text-gray-400">&copy; {{ date('Y') }} {{ $orgName }}. All rights reserved.</p>
    </div>

    <!-- Brand panel -->
    <div class="no-print relative hidden overflow-hidden bg-brand-400 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-1/2 lg:flex-col lg:items-center lg:justify-center">
        @if($flyer)
            {{-- The flyer's own colours, blurred, fill the panel behind it. --}}
            <div class="absolute inset-0 scale-110 bg-cover bg-center blur-2xl" style="background-image: url('{{ $flyer }}')" aria-hidden="true"></div>
            <div class="absolute inset-0 bg-gradient-to-b from-black/40 via-black/30 to-black/60" aria-hidden="true"></div>
            <a href="{{ $flyer }}" target="_blank" class="relative block max-h-[74vh] max-w-[82%] overflow-hidden rounded-xl shadow-2xl shadow-black/50 ring-1 ring-white/20 transition hover:scale-[1.01]" title="Open the flyer full size">
                <img src="{{ $flyer }}" alt="{{ $pageEvent->name }} flyer" class="max-h-[74vh] w-auto object-contain">
            </a>
        @else
            <svg class="w-full max-w-xl px-10" viewBox="0 0 600 560" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <g stroke="#6a4aa8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" opacity=".55">
                    <path d="M70 60l12 12M82 60L70 72M520 70l12 12M532 70l-12 12M470 220l10 10M480 220l-10 10M110 270l10 10M120 270l-10 10M300 30l10 10M310 30l-10 10"/>
                    <circle cx="40" cy="160" r="7"/><circle cx="560" cy="150" r="7"/><circle cx="430" cy="40" r="6"/><circle cx="200" cy="40" r="6"/><circle cx="560" cy="300" r="6"/>
                    <path d="M240 70h22M360 60h22M150 120h18M500 250h22M60 330h18M380 250h16"/>
                    <!-- location pin -->
                    <path d="M105 90c-22 0-38 16-38 37 0 28 38 63 38 63s38-35 38-63c0-21-16-37-38-37z"/><circle cx="105" cy="127" r="12"/>
                    <!-- chat bubble dots (SMS) -->
                    <path d="M470 110a40 32 0 1180 0a40 32 0 01-40 32l-18 14v-17a40 32 0 01-22-29z"/>
                    <circle cx="495" cy="110" r="4"/><circle cx="510" cy="110" r="4"/><circle cx="525" cy="110" r="4"/>
                    <!-- megaphone -->
                    <path d="M190 210l70-30v90l-70-30zM190 210h-20v30h20M205 245l10 30h15l-8-25"/>
                    <path d="M285 205c8 8 8 32 0 40M300 195c14 14 14 46 0 60"/>
                    <!-- clock -->
                    <circle cx="415" cy="215" r="38"/><path d="M415 192v23l16 12"/>
                    <!-- envelope -->
                    <rect x="60" y="380" width="96" height="66" rx="4"/><path d="M60 384l48 36 48-36"/>
                    <!-- people -->
                    <circle cx="500" cy="372" r="14"/><path d="M472 430c0-18 12-30 28-30s28 12 28 30"/>
                    <circle cx="545" cy="385" r="10"/><path d="M528 430c2-14 8-22 17-22s15 8 17 22"/>
                </g>
                <!-- calendar -->
                <g transform="translate(220 290)">
                    <rect x="0" y="10" width="160" height="130" rx="14" fill="#fff"/>
                    <path d="M0 24a14 14 0 0114-14h132a14 14 0 0114 14v26H0z" fill="#462f73"/>
                    <rect x="34" y="0" width="10" height="28" rx="5" fill="#5a3d93"/><rect x="116" y="0" width="10" height="28" rx="5" fill="#5a3d93"/>
                    <g fill="#e9e1f7"><rect x="18" y="66" width="22" height="18" rx="3"/><rect x="50" y="66" width="22" height="18" rx="3"/><rect x="82" y="66" width="22" height="18" rx="3"/><rect x="18" y="94" width="22" height="18" rx="3"/><rect x="50" y="94" width="22" height="18" rx="3"/><rect x="114" y="94" width="22" height="18" rx="3"/><rect x="18" y="118" width="22" height="12" rx="3"/></g>
                    <rect x="114" y="66" width="22" height="18" rx="3" fill="#8cc152"/>
                    <rect x="82" y="94" width="22" height="18" rx="3" fill="#f5922f"/>
                    <circle cx="150" cy="10" r="12" fill="#f5c542"/>
                </g>
                <!-- check badge -->
                <g transform="translate(110 455)">
                    <rect x="0" y="0" width="150" height="70" rx="35" stroke="#e9e1f7" stroke-width="3" fill="none"/>
                    <circle cx="35" cy="35" r="27" fill="#fff"/>
                    <path d="M22 35l9 9 18-20" stroke="#6a4aa8" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
                <!-- ticket -->
                <g transform="translate(330 455) rotate(-6)">
                    <path d="M0 0h170v24a12 12 0 000 24v24H0V48a12 12 0 000-24z" fill="#1f1640"/>
                    <path d="M120 6v60" stroke="#c4b1ea" stroke-width="2" stroke-dasharray="4 5"/>
                    <rect x="16" y="16" width="70" height="8" rx="4" fill="#a78bdf"/>
                    <rect x="16" y="32" width="90" height="5" rx="2.5" fill="#5a3d93"/>
                    <rect x="16" y="44" width="60" height="5" rx="2.5" fill="#5a3d93"/>
                    <path d="M136 30l6 6 12-12" stroke="#8cc152" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                </g>
                <path d="M30 520c15-15 25 15 40 0s25 15 40 0" stroke="#fff" stroke-width="2.5" stroke-linecap="round" opacity=".8"/>
                <path d="M500 330c15-15 25 15 40 0s25 15 40 0" stroke="#fff" stroke-width="2.5" stroke-linecap="round" opacity=".8"/>
            </svg>
        @endif
        <div class="relative mt-6 max-w-md px-10 text-center text-white">
            <p class="text-2xl font-bold">@yield('panel-title', $pageEvent?->name ?? $orgName)</p>
            <p class="mt-2 text-brand-50/90">@yield('panel-text', $pageEvent ? (implode(' · ', array_filter([$pageEvent->shortWhen(), $pageEvent->venue])) ?: 'Register in under a minute.') : 'Register for our events in under a minute.')</p>
        </div>
    </div>
</div>
</body>
</html>
