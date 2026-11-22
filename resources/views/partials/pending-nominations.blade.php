{{--
    Reminder for admins and super moderators: nominations that were submitted
    and are waiting to be moved to the next stage (Nominee → Aspirant → Candidate).
    Banner every time; pop-up once per sign-in.
--}}
@php
    $reviewer = auth()->check() && auth()->user()->hasRole('admin', 'super_moderator', 'moderator');
    $pendingNominations = $reviewer
        ? \App\Support\NominationAccess::scope(\App\Models\Nominee::query(), auth()->user())->where('status', 'submitted')->whereIn('role', ['applicant', 'nominee', 'aspirant'])->selectRaw('role, COUNT(*) as c')->groupBy('role')->pluck('c', 'role')
        : collect();
    $pendingTotal = $pendingNominations->sum();
    $promptNow = $pendingTotal > 0 && ! session('nominations_prompted');
    if ($promptNow) {
        session()->put('nominations_prompted', true);
    }
    $dark = $dark ?? false;
@endphp

@if ($pendingTotal > 0)
    <div class="{{ $dark ? 'bg-ucc-gold text-ucc-navy' : 'mb-4 rounded-xl border border-ucc-gold bg-ucc-cream text-ucc-navy' }} flex flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
        <span><strong>{{ $pendingTotal }}</strong> {{ \Illuminate\Support\Str::plural('nomination', $pendingTotal) }} waiting to move to the next stage
            ({{ $pendingNominations->map(fn ($c, $role) => $c.' '.$role)->implode(', ') }}).</span>
        <a href="{{ route('nomination-management', ['status' => 'submitted']) }}" class="rounded-lg bg-ucc-navy px-3 py-1 font-semibold text-white">Review now</a>
    </div>

    @if ($promptNow)
        <dialog id="nominationsPrompt" class="w-full max-w-md rounded-2xl p-0 text-slate-900 backdrop:bg-ucc-navy/70">
            <div class="p-6 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-ucc-cream text-ucc-navy"><x-icon name="document" class="h-8 w-8"/></span>
                <h2 class="mt-3 text-xl font-extrabold text-ucc-navy">Nominations need your review</h2>
                <p class="mt-1 text-slate-600">{{ $pendingTotal }} {{ \Illuminate\Support\Str::plural('aspirant', $pendingTotal) }} filled their forms and {{ $pendingTotal === 1 ? 'is' : 'are' }} waiting to be moved to the next stage.</p>
                <ul class="mt-3 space-y-1 text-sm">
                    @foreach ($pendingNominations as $role => $count)
                        <li><strong>{{ $count }}</strong> at {{ ucfirst($role) }} stage → next: {{ $role === 'aspirant' ? 'Candidate (ballot number)' : 'Aspirant' }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="grid gap-2 border-t bg-slate-50 px-6 py-4">
                <a href="{{ route('nomination-management', ['status' => 'submitted']) }}" class="btn-ucc-gold w-full">Review nominations</a>
                <button type="button" class="btn-ucc-outline w-full" onclick="this.closest('dialog').close()">Later</button>
            </div>
        </dialog>
        <script>document.getElementById('nominationsPrompt').showModal();</script>
    @endif
@endif
