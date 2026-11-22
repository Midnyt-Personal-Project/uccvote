@extends('layouts.admin')

@section('title', 'Verification desk')
@section('eyebrow', $hallName)

@section('content')
<div class="grid gap-4 sm:grid-cols-3">
    <x-ui.stat label="Registered" :value="(int) $stats->total" icon="users"/>
    <x-ui.stat label="Verified" :value="(int) $stats->verified" icon="check" tone="blue" :hint="$stats->total ? round($stats->verified / $stats->total * 100).'%' : null"/>
    <x-ui.stat label="Voted" :value="(int) $stats->voted" icon="ballot" tone="green"/>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-4">
        {{-- Search --}}
        <form method="GET" class="card-ucc flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
            <img src="{{ $hallLogo }}" alt="" class="hidden h-12 w-12 rounded-full object-cover sm:block">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"/>
                <input name="q" value="{{ $search }}" autofocus class="input-ucc py-3 pl-10 text-lg uppercase" placeholder="Index number or surname">
            </div>
            <button class="btn-ucc py-3">Find voter</button>
        </form>

        @if ($search === '')
            <x-ui.empty title="Find a voter to verify" icon="id">
                Ask for the student's ID card, type the index number above, then confirm their date of birth.
            </x-ui.empty>
        @elseif ($results->isEmpty())
            <x-ui.empty title="No voter found" icon="search">Check the index number{{ auth()->user()->hasRole('verification_officer') ? ' (only voters in your hall are shown)' : '' }}. Admins can import missing students from the voter database page.</x-ui.empty>
        @else
            @foreach ($results as $voter)
                @php $done = in_array($voter->action, ['verified', 'voted'], true); @endphp
                <article class="card-ucc p-4 sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row">
                        <img src="{{ $voter->image ?: asset('images/ucc.png') }}" alt="" class="h-24 w-24 flex-none rounded-2xl bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-ucc-navy">{{ $voter->firstName }} {{ $voter->lastName }}</h2>
                                @if ($voter->action === 'voted')<span class="badge-live">Voted</span>
                                @elseif ($done)<span class="badge bg-blue-100 text-ucc-blue">Verified</span>
                                @else<span class="badge-scheduled">Not verified</span>@endif
                            </div>
                            <p class="font-mono text-sm text-slate-600">{{ $voter->school_id }}</p>
                            <p class="text-sm text-slate-500">{{ \App\Support\Halls::name($voter->hall) }} · {{ $voter->programme() }}</p>
                            <p class="text-sm text-slate-500">{{ $voter->phone ?: 'No phone' }} · {{ $voter->email ?: 'No email' }}</p>
                        </div>
                    </div>

                    @unless ($done)
                        <div class="mt-4 grid gap-3 border-t border-slate-100 pt-4 md:grid-cols-2">
                            <form method="POST" action="{{ route('voter.verify') }}" class="rounded-xl bg-ucc-cream p-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="schoolId" value="{{ $voter->school_id }}">
                                <label class="label-ucc" for="dob-{{ $voter->id }}">Confirm date of birth</label>
                                <div class="flex gap-2">
                                    <input id="dob-{{ $voter->id }}" type="date" name="DOB" required class="input-ucc">
                                    <button class="btn-ucc flex-none">Verify</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('voter.update') }}" class="flex flex-col justify-between rounded-xl bg-slate-50 p-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="schoolId" value="{{ $voter->school_id }}">
                                <p class="text-sm text-slate-600">Or send a verification link by {{ $channel }} so they verify on their phone.</p>
                                <button class="btn-ucc-outline mt-2 py-2 text-sm"><x-icon name="chat" class="h-4 w-4"/> Send link</button>
                            </form>
                        </div>
                    @endunless
                </article>
            @endforeach
        @endif
    </div>

    <x-ui.section title="Your recent actions">
        <ul class="space-y-3 text-sm">
            @forelse ($recent as $a)
                <li><p class="text-slate-700">{{ $a->details }}</p><p class="text-xs text-slate-500">{{ $a->created_at?->diffForHumans() }}</p></li>
            @empty
                <li class="text-slate-500">Verifications you do appear here.</li>
            @endforelse
        </ul>
    </x-ui.section>
</div>
@endsection
