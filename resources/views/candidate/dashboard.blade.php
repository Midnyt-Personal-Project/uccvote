@extends('layouts.candidate')

@section('title', 'Candidate dashboard')

@section('content')
@php $status = ['active' => ['badge-live', 'Voting is open'], 'inactive' => ['badge-scheduled', 'Voting has not started'], 'complete' => ['badge-closed', 'Voting closed']][$poll?->status] ?? ['badge-closed', 'No election']; @endphp

{{-- Hero --}}
<section class="card-ucc overflow-hidden">
    <div class="grid md:grid-cols-[220px_1fr]">
        <img src="{{ asset('storage/'.$candidate->image_path) }}" alt="{{ $candidate->first_name }}" class="h-56 w-full bg-ucc-navy object-cover md:h-full" onerror="this.src='{{ asset('images/ucc.png') }}'">
        <div class="p-6">
            <span class="{{ $status[0] }}">@if($poll?->status === 'active')<span class="live-dot"></span>@endif {{ $status[1] }}</span>
            <h1 class="mt-2 text-3xl font-extrabold text-ucc-navy">{{ $candidate->first_name }} {{ $candidate->last_name }}</h1>
            <p class="text-lg text-slate-600">{{ $candidate->portfolio?->name }} · Ballot #{{ $candidate->ballot_number }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $poll?->title }} · {{ optional($poll?->startsAt())->format('D j M, g:i a') }} – {{ optional($poll?->endsAt())->format('g:i a') }}</p>
            @if ($candidate->teaser)<p class="mt-4 rounded-xl bg-ucc-cream p-3 italic text-ucc-navy">“{{ $candidate->teaser }}”</p>@endif
        </div>
    </div>
</section>

<div class="mt-6 grid gap-4 sm:grid-cols-3">
    <x-ui.stat label="Ballots cast in this election" :value="$ballots" icon="ballot"/>
    <x-ui.stat label="Your votes" :value="$showResults ? $myVotes : 'Hidden'" icon="trophy" tone="gold" :hint="$showResults ? null : 'Shown when voting closes'"/>
    <x-ui.stat label="Candidates for this portfolio" :value="$rivals->where('is_skip', false)->count()" icon="users" tone="blue"/>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <x-ui.section :title="$candidate->portfolio?->name" description="{{ $showResults ? 'Current standing' : 'Results appear here when voting closes.' }}">
        @php $total = max(1, $rivals->sum('votes_count')); @endphp
        <ul class="space-y-3">
            @foreach ($rivals as $r)
                @php $pct = $showResults ? round($r->votes_count / $total * 100) : 0; @endphp
                <li class="flex items-center gap-3 rounded-xl p-2 {{ $r->id === $candidate->id ? 'bg-ucc-cream ring-1 ring-ucc-gold' : '' }}">
                    <img src="{{ $r->is_skip ? asset('images/skip.svg') : asset('storage/'.$r->image_path) }}" alt="" class="h-11 w-11 flex-none rounded-lg object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                    <div class="min-w-0 flex-1">
                        <div class="flex justify-between gap-2 text-sm">
                            <span class="truncate {{ $r->is_skip ? 'italic text-slate-500' : 'font-semibold text-ucc-navy' }}">{{ $r->is_skip ? 'Skipped' : '#'.$r->ballot_number.' '.$r->first_name.' '.$r->last_name }}{{ $r->id === $candidate->id ? ' (you)' : '' }}</span>
                            @if ($showResults)<span class="tabular-nums text-slate-600">{{ number_format($r->votes_count) }} · {{ $pct }}%</span>@endif
                        </div>
                        @if ($showResults)<div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-200"><div class="h-full rounded-full {{ $r->is_skip ? 'bg-slate-400' : 'bg-ucc-gold' }}" style="width: {{ $pct }}%"></div></div>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    </x-ui.section>

    <x-ui.section title="Your votes by hall">
        @if (! $showResults)
            <x-ui.empty title="Not available yet" icon="lock">Your hall breakdown will show when voting closes.</x-ui.empty>
        @elseif ($byHall->isEmpty())
            <p class="text-sm text-slate-500">No votes recorded yet.</p>
        @else
            <ul class="space-y-2">
                @foreach ($byHall as $h)
                    <li class="flex items-center gap-3"><img src="{{ $h['logo'] }}" alt="" class="h-9 w-9 rounded-full object-cover"><span class="flex-1 text-sm font-medium text-ucc-navy">{{ $h['name'] }}</span><span class="tabular-nums font-bold">{{ number_format($h['total']) }}</span></li>
                @endforeach
            </ul>
        @endif
    </x-ui.section>
</div>
@endsection

@push('scripts')
<script type="module">
    // Reload when this election opens or closes so the dashboard updates itself.
    window.uccLive?.onPollStatusChange((d) => { if (Number(d.pollId) === {{ (int) $candidate->poll_id }}) window.uccLive.reloadSoon(); });
</script>
@endpush
