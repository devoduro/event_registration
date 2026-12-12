<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('title', 'Admin') · {{ \App\Models\Setting::get('organisation_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        tailwind.config = {theme: {extend: {
            fontFamily: {sans: ['Poppins', 'sans-serif']},
            colors: {
                primary: {50: '#f0f9ff', 100: '#e0f2fe', 200: '#bae6fd', 300: '#7dd3fc', 400: '#38bdf8', 500: '#0ea5e9', 600: '#0284c7', 700: '#0369a1', 800: '#075985', 900: '#0c4a6e'},
                brand: {DEFAULT: '#0284c7', 700: '#0369a1', 50: '#f0f9ff', 100: '#e0f2fe'},
            },
        }}};
    </script>
    <style type="text/tailwindcss">
        /* Cards and tables: the jhs_portal look, on every admin page. */
        main section.bg-white, main .bg-white.rounded-xl { @apply rounded-md shadow-sm ring-1 ring-gray-100; }
        .card-head { @apply flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 text-sm font-semibold text-gray-700; }
        .card-head .sub { @apply text-xs font-medium text-primary-600; }
        main table { @apply text-sm; }
        main table thead { @apply bg-gray-50 text-xs uppercase tracking-wide text-gray-500; }
        main table thead th { @apply py-2.5 font-medium; }
        main table :is(th, td) { @apply px-3; }
        main table :is(th, td):first-child { @apply pl-4; }
        main table :is(th, td):last-child { @apply pr-4; }
        main table tr.border-t { @apply border-gray-100; }
        .nav-link { @apply flex items-center gap-3 rounded-lg px-4 py-3 text-slate-300 transition-all duration-200 hover:bg-slate-800 hover:text-white; }
        .nav-link > i { @apply w-5 text-slate-400; }
        .nav-link.active { @apply bg-primary-600 font-medium text-white shadow-sm; }
        .nav-link.active > i { @apply text-white; }
        .nav-heading { @apply select-none px-4 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-500; }
    </style>
    <style>
        /* Tailwind's CDN build has no forms plugin: give every field a 1px border by default (as in jhs_portal). */
        body :where(input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]):not([type=submit]):not([type=button]), select, textarea) { border-width: 1px; }
        .gradient-text { background: linear-gradient(135deg, #0284c7 0%, #0c4a6e 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .sidebar-scroll { scrollbar-width: thin; scrollbar-color: #334155 transparent; }
        .sidebar-scroll::-webkit-scrollbar { width: 6px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
        /* Desktop collapse to an icon-only rail. */
        @media (min-width: 768px) {
            .sidebar-collapsed { width: 5rem !important; }
            .sidebar-collapsed .nav-link > span, .sidebar-collapsed .hide-collapsed { display: none !important; }
            .sidebar-collapsed .nav-link { justify-content: center; padding-left: .5rem; padding-right: .5rem; }
            .sidebar-collapsed .nav-heading { height: 1px; padding: 0; margin: .75rem .5rem; overflow: hidden; color: transparent; background: #334155; }
            .sidebar-collapsed .center-collapsed { justify-content: center; }
        }
        @media print { aside, header, #menuBackdrop, .no-print, form.no-print { display: none !important; } main { padding: 0 !important; } body { background: #fff !important; } }
        .page > * { animation: fadeUp .25s ease both; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(6px) } to { opacity: 1; transform: none } }
    </style>
    @stack('styles')
</head>
@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $orgName = \App\Models\Setting::get('organisation_name');
    $orgInitials = collect(explode(' ', trim($orgName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $openEvents = $isAdmin ? \App\Models\Event::acceptingRegistrations()->count() : 0;
    $nav = [
        null => [['admin.dashboard', 'Dashboard', 'admin.dashboard', 'fa-palette']],
        'Events' => [
            ['admin.events.index', 'All Events', 'admin.events.index|admin.events.edit', 'fa-calendar-days'],
            ['admin.events.create', 'New Event', 'admin.events.create', 'fa-calendar-plus'],
        ],
        'Registrants' => [
            ['admin.registrants.index', 'Registrants', 'admin.registrants.*', 'fa-users'],
            ['admin.registrants.export', 'Export List', '__none', 'fa-file-csv'],
            ['admin.visitors', 'Link Visitors', 'admin.visitors', 'fa-chart-line'],
        ],
        'Messages' => [
            ['admin.emails', 'Email Log', 'admin.emails', 'fa-envelope-open-text'],
            ['admin.sms', 'SMS Log', 'admin.sms', 'fa-comment-sms'],
            ['admin.settings', 'Message Settings', 'admin.settings', 'fa-sliders'],
        ],
        'Administration' => [
            ['admin.users', 'Admins', 'admin.users', 'fa-user-shield'],
            ['admin.account', 'My Account', 'admin.account', 'fa-key'],
        ],
    ];
@endphp
<body class="min-h-screen bg-gray-50 font-sans text-gray-800 antialiased">
@if($isAdmin)
    <div class="flex min-h-screen">
        <div id="menuBackdrop" class="fixed inset-0 z-40 hidden bg-black/50 md:hidden"></div>

        <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 -translate-x-full flex-col border-r border-slate-800 bg-slate-900 shadow-lg transition-all duration-300 md:sticky md:top-0 md:h-screen md:translate-x-0 md:shadow-none">
            <button type="button" id="collapseBtn" class="absolute -right-3 top-20 z-10 hidden h-6 w-6 items-center justify-center rounded-full border border-slate-600 bg-slate-800 text-slate-300 shadow-sm transition-colors hover:border-primary-400 hover:text-white md:flex" title="Collapse sidebar">
                <i class="fas fa-chevron-left text-[10px]"></i>
            </button>

            <a href="{{ route('admin.dashboard') }}" class="center-collapsed flex h-16 shrink-0 items-center gap-3 overflow-hidden border-b border-slate-800 px-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-primary-600"><i class="fas fa-calendar-check"></i></span>
                <span class="hide-collapsed min-w-0">
                    <span class="block truncate text-base font-bold leading-tight text-white">{{ $orgName }}</span>
                    <span class="block text-[11px] text-slate-400">Event management</span>
                </span>
            </a>

            <nav class="sidebar-scroll flex-1 space-y-1 overflow-y-auto p-4">
                @foreach($nav as $heading => $links)
                    @if($heading)<p class="nav-heading">{{ $heading }}</p>@endif
                    @foreach($links as [$route, $label, $pattern, $icon])
                        @php $active = collect(explode('|', $pattern))->contains(fn ($p) => request()->routeIs($p)); @endphp
                        <a href="{{ route($route) }}" class="nav-link {{ $active ? 'active' : '' }}" title="{{ $label }}">
                            <i class="fas {{ $icon }}"></i><span class="flex flex-1 items-center justify-between gap-2">{{ $label }}
                                @if($route === 'admin.events.index' && $openEvents)<span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-300">{{ $openEvents }} open</span>@endif</span>
                        </a>
                    @endforeach
                @endforeach
                <p class="nav-heading">Public</p>
                <a href="{{ route('home') }}" target="_blank" class="nav-link" title="Registration site"><i class="fas fa-arrow-up-right-from-square"></i><span>Registration Site</span></a>
            </nav>

            <div class="shrink-0 border-t border-slate-800 p-3">
                <a href="{{ route('admin.account') }}" class="center-collapsed flex items-center gap-3 rounded-lg px-2 py-2 text-slate-300 transition hover:bg-slate-800 hover:text-white">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-600 text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="hide-collapsed min-w-0">
                        <span class="block truncate text-sm font-medium text-white">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-slate-400">Administrator</span>
                    </span>
                </a>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-gray-200 bg-white shadow-sm">
                <div class="flex h-14 items-center justify-between gap-4 px-4 md:px-6">
                    <button type="button" id="menuBtn" class="text-gray-600 focus:outline-none md:hidden" aria-label="Open menu"><i class="fas fa-bars text-lg"></i></button>
                    <div class="text-lg font-semibold text-gray-800 md:hidden">@yield('title', 'Admin')</div>
                    <form method="GET" action="{{ route('admin.registrants.index') }}" class="hidden md:flex md:max-w-md md:flex-1">
                        <div class="relative w-full">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"><i class="fas fa-search text-gray-400"></i></div>
                            <input type="search" name="q" value="{{ request()->routeIs('admin.registrants.index') ? request('q') : '' }}" placeholder="Find a registrant — name, phone, email or code" aria-label="Find a registrant"
                                   class="w-full rounded-lg !border-0 bg-gray-100 py-2 pl-10 pr-4 text-sm text-gray-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500">
                        </div>
                    </form>
                    <div class="relative" id="userMenu">
                        <button type="button" id="userMenuBtn" class="flex items-center gap-2 focus:outline-none" aria-haspopup="true" aria-expanded="false">
                            <span class="flex h-8 w-8 items-center justify-center overflow-hidden rounded-full bg-primary-100"><i class="fas fa-user text-primary-600"></i></span>
                            <span class="hidden text-sm font-medium text-gray-700 md:block">{{ $user->name }}</span>
                            <i class="fas fa-chevron-down hidden text-xs text-gray-400 md:block"></i>
                        </button>
                        <div id="userMenuPanel" class="absolute right-0 z-30 mt-2 hidden w-52 origin-top-right rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                            <div class="border-b border-gray-100 px-4 py-2 text-xs text-gray-500 truncate">{{ $user->email }}</div>
                            <a href="{{ route('admin.account') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"><i class="fas fa-key w-4 text-gray-400"></i> My account</a>
                            <a href="{{ route('admin.settings') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50"><i class="fas fa-sliders w-4 text-gray-400"></i> Settings</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50"><i class="fas fa-right-from-bracket w-4"></i> Log out</button></form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="page flex min-w-0 flex-1 flex-col px-4 py-4 md:px-6">
                @hasSection('subtitle')
                    <div class="mb-4 mt-2">
                        <h1 class="text-2xl font-bold text-gray-900">@yield('title')</h1>
                        <p class="text-gray-600">@yield('subtitle')</p>
                    </div>
                @endif
                @include('partials.flash')
                @yield('content')
            </main>
        </div>
    </div>
    <script>
        (function () {
            const side = document.getElementById('sidebar'), back = document.getElementById('menuBackdrop');
            const open = on => { side.classList.toggle('-translate-x-full', !on); back.classList.toggle('hidden', !on); };
            document.getElementById('menuBtn').addEventListener('click', () => open(side.classList.contains('-translate-x-full')));
            back.addEventListener('click', () => open(false));

            const btn = document.getElementById('collapseBtn');
            const collapse = on => {
                side.classList.toggle('sidebar-collapsed', on);
                btn.querySelector('i').className = 'fas text-[10px] ' + (on ? 'fa-chevron-right' : 'fa-chevron-left');
                btn.title = on ? 'Expand sidebar' : 'Collapse sidebar';
            };
            collapse(localStorage.getItem('sidebarCollapsed') === 'true');
            btn.addEventListener('click', () => { const on = !side.classList.contains('sidebar-collapsed'); collapse(on); localStorage.setItem('sidebarCollapsed', on); });

            const um = document.getElementById('userMenuPanel'), ub = document.getElementById('userMenuBtn');
            ub.addEventListener('click', e => { e.stopPropagation(); um.classList.toggle('hidden'); ub.setAttribute('aria-expanded', !um.classList.contains('hidden')); });
            document.addEventListener('click', e => { if (!document.getElementById('userMenu').contains(e.target)) um.classList.add('hidden'); });
            document.addEventListener('keydown', e => { if (e.key === 'Escape') um.classList.add('hidden'); });
        })();
    </script>
@else
    <main class="mx-auto max-w-md p-4">
        @include('partials.flash')
        @yield('content')
    </main>
@endif
@stack('scripts')
</body>
</html>
