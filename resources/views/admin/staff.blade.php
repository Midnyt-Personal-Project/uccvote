@extends('layouts.admin')

@section('title', 'Staff accounts')
@section('eyebrow', 'System')

@section('content')
<div class="grid gap-6 xl:grid-cols-[360px_1fr]">
    <x-ui.section title="Add staff" description="They get a one-time password to sign in at the staff login.">
        <form method="POST" action="{{ route('staff.store') }}" class="space-y-4" id="staffForm">
            @csrf
            <div>
                <label class="label-ucc" for="school_id">Staff / index number</label>
                <div class="flex gap-2">
                    <input id="school_id" name="school_id" value="{{ old('school_id') }}" required class="input-ucc uppercase">
                    <button type="button" id="lookupBtn" class="btn-ucc-outline flex-none px-3" title="Fill from voter register"><x-icon name="search" class="h-4 w-4"/></button>
                </div>
                <p id="lookupMsg" class="mt-1 text-xs text-slate-500">Tap search to fill details from the voter register.</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label-ucc" for="firstName">First name</label><input id="firstName" name="firstName" value="{{ old('firstName') }}" required class="input-ucc"></div>
                <div><label class="label-ucc" for="lastName">Last name</label><input id="lastName" name="lastName" value="{{ old('lastName') }}" required class="input-ucc"></div>
            </div>
            <div><label class="label-ucc" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="input-ucc"></div>
            <div><label class="label-ucc" for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone') }}" class="input-ucc"></div>
            <div>
                <label class="label-ucc" for="role">Role</label>
                <select id="role" name="role" required class="input-ucc">
                    @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(old('role', 'verification_officer') === $value)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div id="hallField">
                <label class="label-ucc" for="hall">Hall (verification officers)</label>
                <select id="hall" name="hall" class="input-ucc"><option value="">—</option>@foreach ($halls as $code => $name)<option value="{{ $code }}" @selected(old('hall') === $code)>{{ $name }}</option>@endforeach</select>
            </div>
            <button class="btn-ucc w-full"><x-icon name="plus" class="h-4 w-4"/> Add staff</button>
        </form>
    </x-ui.section>

    <div class="space-y-6">
        @forelse ($roles as $role => $label)
            @continue(! $staff->has($role))
            <x-ui.section :title="\Illuminate\Support\Str::plural($label).' ('.$staff[$role]->count().')'">
                <ul class="divide-y divide-slate-100">
                    @foreach ($staff[$role] as $member)
                        <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-ucc-navy text-sm font-bold text-ucc-gold">{{ mb_substr($member->firstName, 0, 1) }}{{ mb_substr($member->lastName, 0, 1) }}</span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ucc-navy">{{ $member->firstName }} {{ $member->lastName }} @if($member->id === auth()->id())<span class="badge bg-ucc-cream text-ucc-navy">You</span>@endif</p>
                                    <p class="truncate text-xs text-slate-500">{{ $member->school_id }}{{ $member->hall ? ' · '.\App\Support\Halls::name($member->hall) : '' }}{{ $member->email ? ' · '.$member->email : '' }}</p>
                                </div>
                            </div>
                            <details class="relative">
                                <summary class="btn-ucc-outline cursor-pointer list-none px-3 py-1.5 text-sm">Manage</summary>
                                <div class="mt-2 space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-lg sm:absolute sm:right-0 sm:z-10 sm:w-72">
                                    <form method="POST" action="{{ route('staff.update', $member->id) }}" class="space-y-2">
                                        @csrf @method('PUT')
                                        <select name="role" class="input-ucc py-1.5 text-sm" aria-label="Role">@foreach ($roles as $v => $l)<option value="{{ $v }}" @selected($member->role === $v)>{{ $l }}</option>@endforeach</select>
                                        <select name="hall" class="input-ucc py-1.5 text-sm" aria-label="Hall"><option value="">No hall</option>@foreach ($halls as $code => $name)<option value="{{ $code }}" @selected($member->hall === $code)>{{ $name }}</option>@endforeach</select>
                                        <button class="btn-ucc w-full py-1.5 text-sm">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('staff.reset', $member->id) }}" onsubmit="return confirm('Generate a new password?')">@csrf<button class="btn-ucc-outline w-full py-1.5 text-sm"><x-icon name="lock" class="h-4 w-4"/> Reset password</button></form>
                                    @if ($member->id !== auth()->id())
                                        <form method="POST" action="{{ route('staff.destroy', $member->id) }}" onsubmit="return confirm('Remove this account?')">@csrf @method('DELETE')<button class="w-full rounded-lg py-1.5 text-sm font-semibold text-ucc-red hover:bg-red-50">Remove account</button></form>
                                    @endif
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ul>
            </x-ui.section>
        @empty
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('staffForm');
        const role = form.role;
        const syncHall = () => document.getElementById('hallField').classList.toggle('hidden', role.value !== 'verification_officer');
        role.addEventListener('change', syncHall);
        syncHall();

        document.getElementById('lookupBtn').addEventListener('click', async () => {
            const msg = document.getElementById('lookupMsg');
            const id = form.school_id.value.trim();
            if (!id) return;
            msg.textContent = 'Looking up…';
            const res = await fetch(@json(route('staff.lookup')) + '?school_id=' + encodeURIComponent(id), { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!data) { msg.textContent = 'Not in the register. Fill the details in.'; return; }
            ['firstName', 'lastName', 'email', 'phone'].forEach((f) => { if (data[f]) form[f].value = data[f]; });
            if (data.hall) form.hall.value = data.hall;
            msg.textContent = data.role === 'voter' ? 'Found in the voter register. Adding them will turn this voter account into a staff account.' : 'Details filled in.';
        });
    })();
</script>
@endpush
