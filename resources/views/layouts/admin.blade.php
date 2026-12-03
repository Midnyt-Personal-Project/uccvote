@php
    $user = auth()->user();
    $role = $user->role;
    $is = fn (...$roles) => in_array($role, $roles, true);

    // [label, route name, icon, roles allowed] grouped into sections.
    $menu = [
        'Overview' => [
            ['Dashboard', '/dashboard', 'home', ['admin']],
            ['Public room', 'room.show', 'eye', ['admin', 'moderator', 'super_moderator', 'verification_officer']],
            ['Live monitor', 'elections.live', 'signal', ['admin', 'moderator', 'super_moderator']],
        ],
        'Elections' => [
            ['Elections', 'elections.index', 'ballot', ['admin']],
            ['Portfolios', 'portfolios.index', 'briefcase', ['admin']],
            ['Official results', '/election-coalition', 'trophy', ['admin']],
        ],
        'Voters' => [
            ['Verification desk', '/verification', 'check', ['admin', 'moderator', 'verification_officer']],
            ['Credentials & SMS', 'voters.credentials', 'chat', ['admin']],
            ['Voter database', 'database', 'database', ['admin']],
            ['Fix voter email', '/update-email', 'mail', ['admin', 'moderator', 'verification_officer']],
        ],
        'Nominations' => [
            ['Nominations', 'nomination-management', 'document', ['admin', 'super_moderator', 'moderator']],
            ['Vouchers', 'admin.tickets', 'ticket', ['admin', 'super_moderator', 'moderator']],
        ],
        'Paid voting' => [
            ['Contests & payments', 'contests.admin.index', 'star', ['admin']],
        ],
        'System' => [
            ['Staff accounts', '/manage-members', 'users', ['admin']],
            ['Users & Bulk Import', 'users.index', 'people', ['admin']],
            ['Settings', '/advance-settings', 'cog', ['admin', 'moderator']],
            ['Network access', '/ipblocker', 'globe', ['admin']],
            ['Activity log', '/details', 'clock', ['admin']],
        ],
    ];
    $roleLabel = ['admin' => 'Administrator', 'moderator' => 'Moderator', 'super_moderator' => 'Super moderator', 'verification_officer' => 'Verification officer'][$role] ?? ucfirst($role);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · UCC e-Vote Admin</title>
    <link rel="icon" href="{{ asset('images/logo60.jpg') }}" type="image/jpeg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    {{-- Mobile overlay --}}
    <div id="navOverlay" class="fixed inset-0 z-30 hidden bg-ucc-navy/60 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r-4 border-ucc-gold bg-ucc-navy text-white transition-transform duration-200 lg:translate-x-0" aria-label="Main navigation">
        <div class="flex items-center justify-between gap-3 px-5 py-5">
            <a href="{{ $is('admin') ? route('/dashboard') : route('elections.live') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/ucc.png') }}" alt="University of Cape Coast crest" class="h-11 w-11 rounded-full bg-white object-contain p-0.5">
                <span class="leading-tight">
                    <span class="block font-bold tracking-wide">UCC e-Vote</span>
                    <span class="block text-xs text-ucc-gold">Electoral Commission</span>
                </span>
            </a>
            <button type="button" data-nav-close class="rounded-lg p-1.5 hover:bg-white/10 lg:hidden" aria-label="Close menu"><x-icon name="x" class="h-6 w-6"/></button>
        </div>
        <div class="ucc-stripe"></div>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5 text-sm">
            @foreach ($menu as $section => $items)
                @php $visible = collect($items)->filter(fn ($i) => $is(...$i[3])); @endphp
                @continue($visible->isEmpty())
                <div>
                    <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-white/50">{{ $section }}</p>
                    <ul class="space-y-1">
                        @foreach ($visible as [$label, $routeName, $icon])
                            @php $active = request()->routeIs($routeName) || (request()->routeIs('elections.*') && $routeName === 'elections.index' && ! request()->routeIs('elections.live')) || ($routeName === 'contests.admin.index' && request()->routeIs('contests.admin.*')) || ($routeName === 'voters.upload' && request()->routeIs('voters.upload*')); @endphp
                            <li>
                                <a href="{{ route($routeName) }}"
                                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 font-medium transition {{ $active ? 'bg-white text-ucc-navy shadow' : 'text-white/85 hover:bg-white/10 hover:text-white' }}">
                                    <x-icon :name="$icon" class="h-5 w-5 {{ $active ? 'text-ucc-red' : 'text-ucc-gold' }}"/>
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-ucc-gold font-bold text-ucc-navy">{{ mb_substr($user->firstName, 0, 1) }}{{ mb_substr($user->lastName, 0, 1) }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate font-semibold">{{ $user->firstName }} {{ $user->lastName }}</p>
                    <p class="text-xs text-white/60">{{ $roleLabel }}</p>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                <a href="{{ route('/update-profile') }}" class="flex items-center justify-center gap-1.5 rounded-lg bg-white/10 px-2 py-2 hover:bg-white/20"><x-icon name="user" class="h-4 w-4"/> Profile</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="flex w-full items-center justify-center gap-1.5 rounded-lg bg-ucc-red px-2 py-2 font-semibold hover:brightness-110"><x-icon name="logout" class="h-4 w-4"/> Log out</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-72">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="flex items-center gap-3 px-4 py-3 sm:px-6">
                <button type="button" data-nav-open class="rounded-lg p-2 text-ucc-navy hover:bg-slate-100 lg:hidden" aria-label="Open menu"><x-icon name="menu" class="h-6 w-6"/></button>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold uppercase tracking-wider text-ucc-red">@yield('eyebrow', 'Electoral Commission')</p>
                    <h1 class="truncate text-lg font-extrabold text-ucc-navy sm:text-xl">@yield('title', 'Dashboard')</h1>
                </div>
                <div class="flex flex-none items-center gap-2">@yield('actions')</div>
            </div>
            @include('partials.closing-ticker')
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8">
            @include('partials.pending-nominations')
            @include('partials.admin-flash')
            @yield('content')
        </main>
    </div>

    <script>
        (() => {
            const side = document.getElementById('sidebar');
            const overlay = document.getElementById('navOverlay');
            const toggle = (open) => {
                side.classList.toggle('-translate-x-full', !open);
                overlay.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
            };
            document.querySelector('[data-nav-open]').addEventListener('click', () => toggle(true));
            document.querySelector('[data-nav-close]').addEventListener('click', () => toggle(false));
            overlay.addEventListener('click', () => toggle(false));
        })();
    </script>
    @stack('scripts')
</body>
</html>
