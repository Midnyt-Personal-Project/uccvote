@extends('layouts.admin')

@section('title', 'Elections')
    @section('actions')
        <a href="{{ route('elections.create') }}" class="btn-ucc px-3 py-2 text-sm"><x-icon name="plus" class="h-4 w-4"/><span class="hidden sm:inline">New election</span></a>
    @endsection

    @section('content')
@php $statusMeta = ['active' => ['badge-live', 'Live'], 'inactive' => ['badge-scheduled', 'Not started'], 'complete' => ['badge-closed', 'Closed']]; @endphp

{{-- How it works --}}
<ol class="mb-6 grid gap-3 sm:grid-cols-3">
    @foreach ([['Create', 'Name, dates and who can vote', 'plus'], ['Build the ballot', 'Add portfolios and candidates with photos', 'briefcase'], ['Open', 'Open voting, watch it live, then close', 'play']] as $i => [$step, $text, $icon])
        <li class="card-ucc flex items-center gap-3 p-4">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-ucc-gold font-extrabold text-ucc-navy">{{ $i + 1 }}</span>
            <div><p class="font-bold text-ucc-navy">{{ $step }}</p><p class="text-sm text-slate-500">{{ $text }}</p></div>
        </li>
    @endforeach
</ol>

@if ($polls->isEmpty())
    <x-ui.empty title="No elections yet" icon="ballot">
        Create your first election. You can run several at the same time.
        <div class="mt-4"><a href="{{ route('elections.create') }}" class="btn-ucc"><x-icon name="plus" class="h-4 w-4"/> New election</a></div>
    </x-ui.empty>
@else
    <div class="grid gap-5 md:grid-cols-2 2xl:grid-cols-3">
        @foreach ($polls as $poll)
            @php
                [$badge, $label] = $statusMeta[$poll->status] ?? ['badge-closed', $poll->status];
                // A poll can be marked active but still be closed by its end time.
                $ended = $poll->status === 'active' && ! $poll->isOpen();
                if ($ended) { [$badge, $label] = ['badge-closed', 'Ended']; }
            @endphp
        <article class="card-ucc flex flex-col overflow-hidden">
        <a href="{{ route('elections.show', $poll) }}" class="relative block h-32 bg-ucc-navy overflow-hidden">
        @if ($poll->image)
            <img src="{{ asset('storage/'.$poll->image) }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60" onerror="this.remove()">
        @else
            @if ($poll->poll_type === 'UCC GENERAL VOTING')
                <img src="{{ asset('images/ucc_general_voting.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
            @elseif ($poll->poll_type === 'HALL')
                <img src="{{ asset('images/hall.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
            @elseif ($poll->poll_type === 'SPECIAL VOTING')
                <img src="{{ asset('images/special_voting.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
            @elseif ($poll->poll_type === 'DEPARTMENT')
                <img src="{{ asset('images/department.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
            @else
                <img src="{{ asset('images/skip-mask.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
            @endif
        @endif
        <span class="absolute left-3 top-3 z-10 rounded-full bg-ucc-gold px-3 py-1 text-xs font-bold text-ucc-navy">{{ $poll->poll_type }}</span>
        <span class="absolute right-3 top-3 z-10 {{ $badge }}">@if($poll->status === 'active' && ! $ended)<span class="live-dot"></span>@endif {{ $label }}</span>
        </a>
        <div class="flex flex-1 flex-col p-5">
        <a href="{{ route('elections.show', $poll) }}" class="text-lg font-bold text-ucc-navy hover:underline">{{ $poll->title }}</a>
        <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-500"><x-icon name="clock" class="h-4 w-4"/>{{ optional($poll->startsAt())->format('j M Y, g:i a') }} – {{ optional($poll->endsAt())->format('j M, g:i a') }}</p>
        @if ($ended)<p class="mt-1 text-xs font-semibold text-ucc-red">End time has passed — voters cannot log in. Reopen to extend it.</p>@endif
            <dl class="mt-4 grid grid-cols-2 gap-3 text-center">
            <div class="rounded-xl bg-slate-100 p-3"><dt class="text-xs text-slate-500">Ballots cast</dt><dd class="text-2xl font-extrabold text-ucc-navy" data-turnout="{{ $poll->id }}">{{ number_format($turnout[$poll->id] ?? 0) }}</dd></div>
            <div class="rounded-xl bg-slate-100 p-3"><dt class="text-xs text-slate-500">Candidates</dt><dd class="text-2xl font-extrabold text-ucc-navy">{{ $poll->candidates_count }}</dd></div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('elections.show', $poll) }}" class="btn-ucc-outline flex-1 px-3 py-2 text-sm">Manage</a>
            @if ($poll->status !== 'active')
                <form method="POST" action="{{ route('elections.status', $poll) }}" class="flex-1" onsubmit="return confirm('Open voting for this election now?')">@csrf<input type="hidden" name="status" value="active"><button class="btn-ucc w-full px-3 py-2 text-sm"><x-icon name="play" class="h-4 w-4"/> Open</button></form>
            @elseif ($ended)
                <form method="POST" action="{{ route('elections.status', $poll) }}" class="flex-1" onsubmit="return confirm('Reopen voting and extend the end time?')">@csrf<input type="hidden" name="status" value="active"><button class="btn-ucc w-full px-3 py-2 text-sm"><x-icon name="play" class="h-4 w-4"/> Reopen</button></form>
                <form method="POST" action="{{ route('elections.status', $poll) }}" class="flex-1" onsubmit="return confirm('Close voting for this election?')">@csrf<input type="hidden" name="status" value="complete"><button class="btn-ucc-danger w-full px-3 py-2 text-sm"><x-icon name="stop" class="h-4 w-4"/> Close</button></form>
            @else
                <form method="POST" action="{{ route('elections.status', $poll) }}" class="flex-1" onsubmit="return confirm('Close voting for this election?')">@csrf<input type="hidden" name="status" value="complete"><button class="btn-ucc-danger w-full px-3 py-2 text-sm"><x-icon name="stop" class="h-4 w-4"/> Close</button></form>
            @endif
            </div>
            </div>
            </article>
        @endforeach
        </div>
    @endif

    {{-- Nomination positions --}}
    <x-ui.section class="mt-8" title="Nomination positions" description="Tick the portfolios people can file nominations for. Until one is ticked, the nomination form uses its built-in SRC/JCRC/GRASAG/PTA list.">
    <x-slot:actions>
    <form method="POST" action="{{ route('nominations.resend-guarantors') }}" onsubmit="return confirm('Email every guarantor who has not responded yet?')">@csrf<button class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="mail" class="h-4 w-4"/> Re-send guarantor emails</button></form>
    </x-slot:actions>

    @if ($portfolios->isEmpty())
        <p class="text-sm text-slate-500">No portfolios yet. <a href="{{ route('portfolios.index') }}" class="font-semibold text-ucc-blue">Create portfolios</a>.</p>
    @else
        <div class="space-y-3">
        @foreach ($portfolios as $portfolio)
            <form method="POST" action="{{ route('elections.portfolio-rules', $portfolio) }}" class="grid items-center gap-3 rounded-xl border border-slate-200 p-3 sm:grid-cols-[1fr_auto_auto_7rem_auto] {{ $portfolio->nomination_open ? 'bg-ucc-cream' : '' }}">
            @csrf
            <input type="hidden" name="poll_id" value="{{ $portfolio->poll_id }}">
            <input type="hidden" name="display_order" value="{{ $portfolio->display_order }}">
            <div><p class="font-semibold text-ucc-navy">{{ $portfolio->name }}</p><p class="text-xs text-slate-500">{{ $portfolio->poll?->title ?? $portfolio->type }}</p></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="nomination_open" value="1" @checked($portfolio->nomination_open) class="h-5 w-5 rounded text-ucc-navy"> Open</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_running_mate" value="1" @checked($portfolio->requires_running_mate) class="h-5 w-5 rounded text-ucc-navy"> Running mate</label>
            <input type="number" step="0.01" min="0" max="4" name="min_cgpa" value="{{ $portfolio->min_cgpa }}" placeholder="Min CGPA {{ config('voting.default_min_cgpa') }}" class="input-ucc py-1.5 text-sm" aria-label="Minimum CGPA">
            <button class="btn-ucc px-3 py-1.5 text-sm">Save</button>
            </form>
        @endforeach
        </div>
    @endif
    </x-ui.section>
@endsection

@push('scripts')
<script type="module">
    window.uccLive?.onTurnout((data) => {
        const el = document.querySelector(`[data-turnout="${data.pollId}"]`);
        if (el) el.textContent = Number(data.ballotsCast).toLocaleString();
    });
    window.uccLive?.onPollStatusChange(() => window.uccLive.reloadSoon(2500));
</script>
@endpush
