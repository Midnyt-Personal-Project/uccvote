@extends('layouts.admin')

@section('title', $nominee->full_name ?: 'Nomination')
@section('eyebrow', 'Nominations · '.$nominee->position)
@section('actions')
    <a href="{{ route('nomination-management') }}" class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="back" class="h-4 w-4"/><span class="hidden sm:inline">All nominations</span></a>
@endsection

@section('content')
@php
    $isPTA = str_starts_with((string) $nominee->position, 'PTA');
    $isStudentDoc = $voucherType === 'student';
    $docLabels = $isPTA
        ? ['cgpa' => 'Ghana Card / National ID', 'fee_receipt' => 'Proof of Parental Relationship', 'cv' => 'Bio-Data / Short CV', 'medical_report' => 'Signed PTA Declaration Form', 'passport_photo' => 'Campaign Portrait']
        : ($isStudentDoc
            ? ['cgpa' => 'Academic transcript (CGPA)', 'fee_receipt' => 'Fee receipt', 'cv' => 'CV', 'medical_report' => 'Medical report', 'passport_photo' => 'Passport photo']
            : ['fee_receipt' => $voucherType === 'other' ? 'Ghana Card / National ID' : 'Staff ID / Employment Letter', 'cv' => 'Curriculum Vitae (PDF)', 'medical_report' => 'Medical report (PDF)', 'passport_photo' => 'Passport photograph']);
    $docs = $nominee->documents->keyBy('type');
    $nextRole = ['applicant' => 'nominee', 'nominee' => 'aspirant', 'aspirant' => 'candidate'][$nominee->role] ?? null;
    // Only reachable for people who run this election's nominations
    // (admin, super moderator for general, moderator for their hall).
    $isVetter = \App\Support\NominationAccess::canManageNominee(auth()->user(), $nominee);
@endphp

<div class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        {{-- Profile --}}
        <section class="card-ucc overflow-hidden">
            <div class="flex flex-col gap-5 p-5 sm:flex-row">
                <img src="{{ $nominee->photo_path ?: asset('images/ucc.png') }}" alt="" class="h-32 w-32 flex-none rounded-2xl bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                <div class="min-w-0 flex-1">
                    <h2 class="text-2xl font-extrabold text-ucc-navy">{{ $nominee->full_name }}</h2>
                    <p class="font-mono text-sm text-slate-500">{{ $nominee->reg_number }}</p>
                    <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                        @foreach ([['Position', $nominee->position], ['Voucher for', ucfirst($voucherType)], ['CGPA', $voucherType === 'student' ? $nominee->nominee_cgpa : 'Not needed'], ['Hall / address', $nominee->hall], ['Programme', $nominee->program], ['Phone', $nominee->phone], ['Email', $nominee->email]] as [$k, $v])
                            <div class="flex gap-2"><dt class="text-slate-500">{{ $k }}:</dt><dd class="font-medium text-slate-800">{{ $v ?: '—' }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            </div>
            @if ($nominee->status === 'rejected' && $nominee->rejection_reason)
                <p class="border-t border-red-100 bg-red-50 px-5 py-3 text-sm text-red-900"><strong>Disqualified:</strong> {{ $nominee->rejection_reason }}</p>
            @endif
        </section>

        {{-- Documents --}}
        <x-ui.section title="Documents" :description="$docs->count().' of '.count($docLabels).' uploaded'">
            <ul class="grid gap-3 sm:grid-cols-2">
                @foreach ($docLabels as $type => $label)
                    @php $doc = $docs->get($type); @endphp
                    <li class="rounded-xl border border-slate-200 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-ucc-navy">{{ $label }}</p>
                            @if (! $doc)<span class="badge bg-slate-100 text-slate-500">Missing</span>
                            @elseif ($doc->verified)<span class="badge-live">Verified</span>
                            @else<span class="badge-scheduled">To check</span>@endif
                        </div>
                        @if ($doc)
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('secure.document', $doc) }}" target="_blank" class="btn-ucc-outline px-3 py-1.5 text-xs"><x-icon name="eye" class="h-4 w-4"/> View</a>
                                @if ($isVetter)
                                    @unless ($doc->verified)
                                        <form method="POST" action="{{ route('documents.verify', $doc->id) }}">@csrf @method('PATCH')<button class="btn-ucc px-3 py-1.5 text-xs">Mark verified</button></form>
                                    @endunless
                                    <form method="POST" action="{{ route('documents.reject', $doc->id) }}" onsubmit="return confirm('Reject and delete this document? The nominee must upload it again.')">@csrf @method('DELETE')<button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-ucc-red hover:bg-red-50">Reject</button></form>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.section>

        {{-- Running mate and guarantors --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.section title="Running mate">
                @if ($rm = $nominee->runningMate)
                    <div class="flex items-center gap-3">
                        <img src="{{ $rm->running_mates_photo_path ?: asset('images/ucc.png') }}" alt="" class="h-14 w-14 rounded-xl object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                        <div><p class="font-semibold text-ucc-navy">{{ $rm->running_mates_full_name }}</p><p class="text-xs text-slate-500">{{ $rm->running_mates_reg_number }} · CGPA {{ $rm->running_mates_cgpa }}</p><p class="text-xs text-slate-500">{{ $rm->running_mates_hall }} · {{ $rm->running_mates_phone }}</p></div>
                    </div>
                @else
                    <p class="text-sm text-slate-500">None (not required for this position).</p>
                @endif
            </x-ui.section>

            <x-ui.section title="Guarantors">
                <ul class="space-y-3">
                    @forelse ($nominee->supporters as $s)
                        <li class="flex items-start justify-between gap-3">
                            <div class="min-w-0"><p class="font-semibold text-ucc-navy">{{ $s->name }}</p><p class="truncate text-xs text-slate-500">{{ $s->reg_number }} · {{ $s->phone }} · {{ $s->email }}</p></div>
                            <span class="flex-none {{ $s->verified ? 'badge-live' : 'badge-scheduled' }}">{{ $s->verified ? 'Confirmed' : 'Waiting' }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No guarantors yet.</li>
                    @endforelse
                </ul>
            </x-ui.section>
        </div>
    </div>

    {{-- Decision panel --}}
    <aside class="space-y-6">
        <x-ui.section title="Decision">
            {{-- Stage tracker: Nominee → Aspirant → Candidate --}}
            @php $stages = ['nominee' => 'Nominee', 'aspirant' => 'Aspirant', 'candidate' => 'Candidate']; $reached = array_search($nominee->role, array_keys($stages)); @endphp
            <ol class="mb-4 flex items-center gap-1 text-xs font-semibold">
                @foreach ($stages as $key => $label)
                    @php $done = $reached !== false && $loop->index <= $reached; @endphp
                    <li class="flex flex-1 items-center gap-1">
                        <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full {{ $done ? 'bg-ucc-navy text-ucc-gold' : 'bg-slate-200 text-slate-500' }}">{{ $loop->iteration }}</span>
                        <span class="{{ $done ? 'text-ucc-navy' : 'text-slate-400' }}">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
            <p class="text-sm text-slate-600">Status: <strong class="text-ucc-navy">{{ ucfirst($nominee->status) }}</strong></p>

            @if ($nominee->status !== 'rejected')
                @if (in_array($nominee->role, ['applicant', 'nominee'], true))
                    @if ($isVetter)
                        <p class="mt-3 text-sm text-slate-600">Checked the form, documents and guarantors? Move them to aspirant for vetting.</p>
                        <form method="POST" action="{{ route('nominees.promote', $nominee) }}" class="mt-2" onsubmit="return confirm('Move this nomination to aspirant?')">
                            @csrf<input type="hidden" name="role" value="aspirant">
                            <button class="btn-ucc w-full">Promote to Aspirant →</button>
                        </form>
                    @else
                        <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-600">Waiting for an admin or super moderator to move this nomination to aspirant. Once it is vetted you can add the ballot number.</p>
                    @endif
                @elseif ($nominee->role === 'aspirant')
                    <form method="POST" action="{{ route('nominees.make-candidate', $nominee) }}" enctype="multipart/form-data" class="mt-3 space-y-3 rounded-xl bg-ucc-cream p-3">
                        @csrf
                        <p class="text-sm font-semibold text-ucc-navy">Vetting passed? Make them a candidate on the ballot:</p>
                        <div>
                            <label class="label-ucc" for="poll_id">Election</label>
                            @if ($nomineePoll)
                                <input type="hidden" name="poll_id" value="{{ $nomineePoll->id }}">
                                <p class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-ucc-navy ring-1 ring-slate-200">{{ $nomineePoll->title }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $nomineePoll->poll_type }} · this nomination is pushed to its own election.</p>
                            @else
                                <select id="poll_id" name="poll_id" required class="input-ucc">
                                    @foreach ($polls as $p)<option value="{{ $p->id }}" @selected($nominee->poll_id == $p->id)>{{ $p->title }}</option>@endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-500">No election is linked to this nomination yet. Pick the one they are contesting.</p>
                            @endif
                        </div>
                        <div>
                            <label class="label-ucc" for="ballot_number">Ballot number</label>
                            <input id="ballot_number" name="ballot_number" type="number" min="1" max="99" value="{{ old('ballot_number', $nextBallot) }}" required class="input-ucc">
                            <p class="mt-1 text-xs text-slate-500">Entered here by an admin, super moderator or moderator. It must be unique for this portfolio; the next free number is pre-filled.</p>
                        </div>
                        <div>
                            <label class="label-ucc" for="photo">Ballot photo <span class="font-normal text-slate-400">(optional)</span></label>
                            <input id="photo" name="photo" type="file" accept="image/*" class="input-ucc py-2 text-sm file:mr-2 file:rounded-lg file:border-0 file:bg-ucc-navy file:px-2 file:py-1 file:text-white">
                            <p class="mt-1 text-xs text-slate-500">Leave empty to use their university photo.</p>
                        </div>
                        <button class="btn-ucc-gold w-full" @disabled($polls->isEmpty() && ! $nomineePoll)>Make candidate &amp; email login + voucher PDF</button>
                        @if ($polls->isEmpty() && ! $nomineePoll)<p class="text-xs text-ucc-red">Create an election first.</p>@endif
                    </form>
                @elseif ($candidate)
                    <div class="mt-3 rounded-xl bg-green-50 p-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ asset('storage/'.$candidate->image_path) }}" alt="" class="h-16 w-16 rounded-xl object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                            <div class="text-sm"><p class="font-bold text-green-900">Candidate #{{ $candidate->ballot_number }}</p><p class="text-green-800">{{ $candidate->portfolio?->name }}</p><p class="text-xs text-green-700">{{ $candidate->poll?->title }}</p></div>
                        </div>
                        <a href="{{ route('nominees.voucher.pdf', $nominee) }}" class="btn-ucc-outline mt-3 w-full px-3 py-2 text-xs"><x-icon name="document" class="h-4 w-4"/> Download nomination voucher</a>
                        @if (optional($candidate->poll)->status === 'inactive')
                            <form method="POST" action="{{ route('candidates.photo', $candidate) }}" enctype="multipart/form-data" class="mt-3 flex gap-2">
                                @csrf
                                <input name="photo" type="file" accept="image/*" required class="input-ucc py-1.5 text-xs file:mr-2 file:rounded file:border-0 file:bg-ucc-navy file:px-2 file:py-1 file:text-white" aria-label="New ballot photo">
                                <button class="btn-ucc flex-none px-3 py-1.5 text-xs">Change photo</button>
                            </form>
                        @endif
                    </div>
                @else
                    <p class="mt-3 rounded-xl bg-green-50 p-3 text-sm text-green-800">Approved candidate.</p>
                @endif

                @if ($isVetter)
                    <form method="POST" action="{{ route('nominees.disqualify', $nominee) }}" class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                        @csrf @method('DELETE')
                        <label class="label-ucc" for="rejection_reason">Disqualify with reason</label>
                        <textarea id="rejection_reason" name="rejection_reason" rows="3" required maxlength="255" class="input-ucc" placeholder="Shown to the nominee when they check their status"></textarea>
                        <button class="btn-ucc-danger w-full">Disqualify</button>
                    </form>
                @endif
            @else
                @if ($isVetter)
                    <form method="POST" action="{{ route('nominees.requalify', $nominee) }}" class="mt-4">
                        @csrf<input type="hidden" name="status" value="submitted">
                        <button class="btn-ucc w-full">Reinstate for review</button>
                    </form>
                @endif
            @endif
        </x-ui.section>

        @if ($isVetter)
            <x-ui.section title="Change position">
                <form method="POST" action="{{ route('nominees.updatePortfolio', $nominee) }}" class="space-y-2">
                    @csrf @method('PATCH')
                    <input name="position" value="{{ $nominee->position }}" required class="input-ucc" aria-label="Position">
                    <button class="btn-ucc-outline w-full">Save position</button>
                </form>
            </x-ui.section>
        @endif
    </aside>
</div>
@endsection
