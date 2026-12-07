{{-- One archived election: winners first, every portfolio with skips listed. --}}
@php $byPortfolio = $election->candidates->groupBy('portfolio'); @endphp
<article class="card-ucc mb-6 overflow-hidden">
    <div class="flex flex-col gap-2 bg-ucc-navy px-5 py-4 text-white sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-ucc-gold">{{ $election->poll_type }}</p>
            <h2 class="text-lg font-bold">{{ $election->title }}</h2>
        </div>
        <p class="text-sm text-white/80">{{ \Carbon\Carbon::parse($election->start_date)->format('j M Y') }} · {{ number_format($election->voters) }} voters</p>
    </div>
    <div class="grid gap-4 p-5 md:grid-cols-2 xl:grid-cols-3 h-">
        @foreach ($byPortfolio as $portfolio => $rows)
            @php $rows = $rows->sortByDesc(fn ($r) => (int) $r->votes); @endphp
            @php $total = max(1, $rows->sum(fn ($r) => (int) $r->votes)); @endphp
            <section class="rounded-xl border border-slate-200 p-4">
                <h3 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">{{ $portfolio }}</h3>
                @foreach ($rows as $r)
                    @php $isSkip = $r->name === 'Skipped'; @endphp
                    @php $pct = round(((int) $r->votes) / $total * 100); @endphp
                    <div class="mb-3 flex items-center gap-3">
                        <img src="{{ $isSkip || ! $r->image_path ? asset('images/skip.svg') : asset('storage/'.$r->image_path) }}" alt="" class="h-10 w-10 flex-none rounded-lg bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                        <div class="min-w-0 flex-1">
                            <div class="flex justify-between gap-2 text-sm">
                                <span class="truncate {{ $isSkip ? 'italic text-slate-500' : 'font-semibold text-ucc-navy' }}">{{ $r->name }} @if($r->vote_status === 'winner')<span class="badge bg-ucc-gold text-ucc-navy">Winner</span>@endif</span>
                                <span class="flex-none tabular-nums text-slate-600">{{ number_format((int) $r->votes) }} · {{ $pct }}%</span>
                            </div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full {{ $isSkip ? 'bg-slate-400' : ($r->vote_status === 'winner' ? 'bg-ucc-gold' : 'bg-ucc-navy/60') }}" style="width: {{ $pct }}%"></div></div>
                        </div>
                    </div>
                @endforeach
            </section>
        @endforeach
    </div>
</article>
