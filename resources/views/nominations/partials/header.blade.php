{{-- Branded header for the standalone nomination pages (hidden when printing). --}}
<header class="bg-ucc-navy text-white shadow print:hidden">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
        <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-3">
            <img src="{{ asset('images/ucc.png') }}" alt="University of Cape Coast crest" class="h-11 w-11 flex-none rounded-full bg-white object-contain p-0.5">
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-bold tracking-wide sm:text-base">UNIVERSITY OF CAPE COAST</span>
                <span class="block text-xs text-ucc-gold">{{ $subtitle ?? 'Nominations' }}</span>
            </span>
        </a>
        <a href="{{ route('/normination-landing-page') }}" class="flex-none rounded-lg border border-white/30 px-3 py-1.5 text-sm font-semibold hover:bg-white/10">← Nominations</a>
    </div>
    <div class="ucc-stripe"></div>
</header>
