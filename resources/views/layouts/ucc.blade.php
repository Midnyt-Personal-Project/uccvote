<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UCC e-Voting') · University of Cape Coast</title>
    <link rel="icon" href="{{ asset('images/logo60.jpg') }}" type="image/jpeg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <header class="bg-ucc-navy text-white shadow">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/ucc.png') }}" alt="University of Cape Coast crest" class="h-11 w-11 flex-none rounded-full bg-white object-contain p-0.5">
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-bold tracking-wide sm:text-base">UNIVERSITY OF CAPE COAST</span>
                    <span class="block text-xs text-ucc-gold">Electronic Voting Portal</span>
                </span>
            </a>
            <div class="flex flex-none items-center gap-2 text-sm">
                @hasSection('header-actions')
                    @yield('header-actions')
                @else
                    {{-- Default public menu: inline on laptops, drop-down on phones --}}
                    <nav class="hidden items-center gap-1 md:flex">
                        <a href="{{ route('/student') }}" class="rounded-lg px-3 py-1.5 font-semibold hover:bg-white/10">Vote</a>
                        <a href="{{ route('/google-verification') }}" class="rounded-lg px-3 py-1.5 font-semibold hover:bg-white/10">Verify</a>
                        <a href="{{ route('contests.index') }}" class="rounded-lg px-3 py-1.5 font-semibold hover:bg-white/10">Pay &amp; vote</a>
                        <a href="{{ route('/normination-landing-page') }}" class="rounded-lg px-3 py-1.5 font-semibold hover:bg-white/10">Nominations</a>
                        <a href="{{ route('results') }}" class="rounded-lg px-3 py-1.5 font-semibold hover:bg-white/10">Results</a>
                    </nav>
                    <details class="relative md:hidden">
                        <summary class="list-none rounded-lg p-2 hover:bg-white/10" aria-label="Menu"><x-icon name="menu" class="h-6 w-6"/></summary>
                        <div class="absolute right-0 z-20 mt-2 w-56 overflow-hidden rounded-xl bg-white text-ucc-navy shadow-xl">
                            @foreach ([['Vote', '/student'], ['Pay & vote contests', 'contests.index'], ['Verify', '/google-verification'], ['Nominations', '/normination-landing-page'], ['Results', 'results'], ['Candidate login', '/candidate'], ['Staff login', '/admin']] as [$l, $r])
                                <a href="{{ route($r) }}" class="block border-b border-slate-100 px-4 py-3 font-semibold hover:bg-ucc-cream">{{ $l }}</a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </div>
        <div class="ucc-stripe"></div>
    </header>
    @include('partials.closing-ticker')

    @if (! View::hasSection('no-flash') && (session('success') || session('error') || $errors->any()))
        <div class="mx-auto mt-4 w-full max-w-6xl px-4" role="status">
            @if (session('success'))
                <div class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-900">
                    <svg class="mt-0.5 h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-900">
                    <svg class="mt-0.5 h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @foreach ($errors->all() as $error)
                <div class="mt-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-900">{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <main class="{{ View::hasSection('full-width') ? 'w-full flex-1' : 'mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:py-10' }}">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-4 text-xs text-slate-500 sm:flex-row">
            <span>&copy; {{ now()->year }} University of Cape Coast · Electoral Commission</span>
            <span class="italic text-ucc-navy">Veritas Nobis Lumen</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
