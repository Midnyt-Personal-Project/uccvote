@extends('layouts.admin')

@section('title', 'Dashboard')
@section('eyebrow', 'Welcome back, '.auth()->user()->firstName)

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Registered voters" :value="(int) $voters->total" icon="users" :hint="number_format((int) $voters->staff).' staff'"/>
    <x-ui.stat label="Verified" :value="(int) $voters->verified" icon="check" tone="blue" :hint="$voters->total ? round($voters->verified / $voters->total * 100).'% of voters' : null"/>
    <x-ui.stat label="Finished voting" :value="(int) $voters->voted" icon="ballot" tone="green" :hint="$voters->total ? round($voters->voted / $voters->total * 100).'% turnout' : null"/>
    <x-ui.stat label="Nominations" :value="(int) $nominations->total" icon="document" tone="gold" :hint="(int) $nominations->pending.' awaiting review'"/>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_380px]">
    <x-ui.section title="Current & upcoming elections">
        <x-slot:actions>
            <a href="{{ route('elections.create') }}" class="btn-ucc px-3 py-2 text-sm"><x-icon name="plus" class="h-4 w-4"/> New election</a>
        </x-slot:actions>
        @forelse ($polls as $poll)
            <a href="{{ route('elections.show', $poll) }}" class="mb-3 flex items-center gap-4 rounded-xl border border-slate-200 p-3 transition hover:border-ucc-gold hover:bg-ucc-cream">
                <img src="{{ asset('storage/'.$poll->image) }}" alt="" class="h-14 w-14 flex-none rounded-xl bg-ucc-navy object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-bold text-ucc-navy">{{ $poll->title }}</p>
                    <p class="text-sm text-slate-500">{{ $poll->poll_type }} · {{ optional($poll->startsAt())->format('j M, g:i a') }}</p>
                </div>
                <div class="text-right">
                    @if ($poll->status === 'active')
                        <span class="badge-live"><span class="live-dot"></span> Live</span>
                        <p class="mt-1 text-sm font-bold text-ucc-navy" data-turnout="{{ $poll->id }}">{{ number_format($turnout[$poll->id] ?? 0) }}</p><p class="text-xs text-slate-500">ballots</p>
                    @else
                        <span class="badge-scheduled">Upcoming</span>
                    @endif
                </div>
            </a>
        @empty
            <x-ui.empty title="No elections running or scheduled" icon="ballot"><a href="{{ route('elections.create') }}" class="font-semibold text-ucc-blue">Create one</a> to get started.</x-ui.empty>
        @endforelse
    </x-ui.section>

    <div class="space-y-6">
        <x-ui.section title="Quick actions">
            <div class="grid grid-cols-2 gap-3">
                @foreach ([
                    ['Live monitor', 'elections.live', 'signal'],
                    ['Send credentials', 'voters.credentials', 'chat'],
                    ['Verify a voter', '/verification', 'check'],
                    ['Sync voters', 'database', 'sync'],
                    ['Nominations', 'nomination-management', 'document'],
                    ['Staff accounts', '/manage-members', 'users'],
                ] as [$label, $route, $icon])
                    <a href="{{ route($route) }}" class="flex flex-col items-center gap-2 rounded-xl bg-slate-50 p-4 text-center text-sm font-semibold text-ucc-navy transition hover:bg-ucc-cream">
                        <x-icon :name="$icon" class="h-6 w-6 text-ucc-red"/>{{ $label }}
                    </a>
                @endforeach
            </div>
        </x-ui.section>

        <x-ui.section title="Recent activity">
            <x-slot:actions><a href="{{ route('/details') }}" class="text-sm font-semibold text-ucc-blue">View all</a></x-slot:actions>
            <ul class="space-y-3 text-sm">
                @forelse ($activity as $a)
                    <li class="flex gap-3">
                        <span class="mt-1.5 h-2 w-2 flex-none rounded-full {{ $a->action === 'failed' ? 'bg-ucc-red' : 'bg-ucc-gold' }}"></span>
                        <div class="min-w-0"><p class="truncate text-slate-700"><span class="font-semibold">{{ $a->school_id }}</span> · {{ $a->action }}</p><p class="text-xs text-slate-500">{{ $a->created_at?->diffForHumans() }}</p></div>
                    </li>
                @empty
                    <li class="text-slate-500">No activity yet.</li>
                @endforelse
            </ul>
        </x-ui.section>
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
    window.uccLive?.onTurnout((d) => {
        const el = document.querySelector(`[data-turnout="${d.pollId}"]`);
        if (el) el.textContent = Number(d.ballotsCast).toLocaleString();
    });
    window.uccLive?.onPollStatusChange(() => window.uccLive.reloadSoon(2500));
</script>
@endpush
