@extends('layouts.admin')

@section('title', 'Nomination vouchers')
@section('eyebrow', 'Nominations')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Vouchers issued" :value="$stats['total']" icon="ticket"/>
    <x-ui.stat label="Still valid" :value="$stats['active']" icon="check" tone="green"/>
    <x-ui.stat label="Expired" :value="$stats['expired']" icon="clock" tone="red"/>
    <x-ui.stat label="Nominations started" :value="$stats['used']" icon="document" tone="gold"/>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[360px_1fr]">
    <div class="space-y-6">
        @if ($v = session('voucher'))
            <div class="card-ucc overflow-hidden border-2 border-ucc-gold">
                <div class="bg-ucc-gold px-5 py-3 font-bold text-ucc-navy">Voucher created: give these to {{ $v['name'] }}</div>
                <dl class="space-y-2 p-5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Voucher code</dt><dd class="font-mono text-lg font-bold text-ucc-navy" id="vCode">{{ $v['voucher_code'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Password</dt><dd class="font-mono text-lg font-bold text-ucc-navy" id="vPass">{{ $v['password'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ ['staff' => 'Staff ID', 'other' => 'ID number'][$v['voucher_type'] ?? ''] ?? 'Student ID' }}</dt><dd>{{ $v['school_id'] }}</dd></div>
                    @isset($v['email'])
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Email</dt>
                        <dd class="{{ ($v['emailed'] ?? false) ? 'text-green-700' : 'text-ucc-red' }}">{{ $v['email'] }} · {{ ($v['emailed'] ?? false) ? 'voucher PDF sent' : 'email failed, give these in person' }}</dd></div>
                    @endisset
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Expires</dt><dd>{{ \Carbon\Carbon::parse($v['expires_at'])->format('j M Y, g:i a') }}</dd></div>
                </dl>
                <div class="flex gap-2 border-t bg-slate-50 p-4">
                    <button type="button" class="btn-ucc flex-1"
                        onclick="navigator.clipboard.writeText('Voucher: '+document.getElementById('vCode').textContent+'  Password: '+document.getElementById('vPass').textContent); this.textContent='Copied!'">
                        Copy
                    </button>
                    <a href="{{ route('tickets.print', $v['ticket_id']) }}" class="btn-ucc-outline flex-1 inline-flex items-center justify-center">
                        <x-icon name="printer" class="h-4 w-4"/> Print
                    </a>
                </div>
                <p class="px-5 pb-4 text-xs text-amber-700">The password is shown only once.</p>
            </div>
        @endif

        <x-ui.section title="Issue a voucher" :description="'Valid for 5 days. You handle: '.$scopeLabel.'.'">
            
            {{-- Handle Empty Elections --}}
            @if ($polls->isEmpty())
                <div class="rounded-lg bg-red-50 p-4 border border-red-200 text-red-700 text-sm mb-4">
                    <strong>No open elections for you.</strong> You can issue vouchers for: {{ $scopeLabel }}. Ask an admin to create the election first.
                </div>
            @else
                <form method="POST" action="{{ route('vouchers.store') }}" class="space-y-4" id="voucherForm" data-lookup="{{ route('people.lookup') }}">
                    @csrf

                    <div>
                        <span class="label-ucc">Voucher for</span>
                        <div class="grid grid-cols-3 gap-2" role="radiogroup">
                            @foreach (['student' => 'Student', 'staff' => 'Staff', 'other' => 'Other'] as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="voucher_type" value="{{ $value }}" class="peer sr-only" @checked(old('voucher_type', 'student') === $value)>
                                    <span class="block rounded-lg border-2 border-slate-200 px-2 py-2 text-center text-sm font-semibold text-slate-600 peer-checked:border-ucc-navy peer-checked:bg-ucc-navy peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-ucc-gold">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1 text-xs text-slate-500" id="typeHint"></p>
                        @error('voucher_type') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="label-ucc" for="school_id" id="idLabel">Student ID</label>
                        <input id="school_id" name="school_id" value="{{ old('school_id') }}" required autocomplete="off" class="input-ucc uppercase @error('school_id') border-red-500 @enderror">
                        <p id="lookupStatus" class="mt-1 text-xs text-slate-500" aria-live="polite"></p>
                        @error('school_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="label-ucc" for="name">Full name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required class="input-ucc @error('name') border-red-500 @enderror">
                        @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="label-ucc" for="team">Team / slate</label>
                        <input id="team" name="team" value="{{ old('team') }}" required class="input-ucc @error('team') border-red-500 @enderror">
                        @error('team') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="label-ucc" for="poll_id">Election <span class="font-normal text-slate-400">(required)</span></label>
                        <select id="poll_id" name="poll_id" class="input-ucc @error('poll_id') border-red-500 @enderror">
                            <option value="">-- select --</option>
                            @foreach ($polls as $p)
                                <option value="{{ $p->id }}" {{ old('poll_id') == $p->id ? 'selected' : '' }}>{{ $p->title }}</option>
                            @endforeach
                        </select>
                        @error('poll_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="label-ucc" for="email">Email</label>
                        <input id="email" name="email" value="{{ old('email') }}" required class="input-ucc @error('email') border-red-500 @enderror" placeholder="user@ucc.edu.gh">
                        @error('email') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    {{-- Button with Loading State --}}
                    <button type="submit" id="submitBtn" class="btn-ucc-gold w-full flex justify-center items-center gap-2 disabled:opacity-75 disabled:cursor-not-allowed">
                        <span id="btnText"><x-icon name="ticket" class="h-4 w-4 inline-block -mt-0.5"/> Create voucher</span>
                        <span id="btnLoading" class="hidden">
                            <svg class="animate-spin -ml-1 mr-3 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Creating...
                        </span>
                    </button>
                </form>
            @endif
        </x-ui.section>
    </div>

    <div class="space-y-4">
        <form method="GET" class="flex gap-2">
            <input name="q" value="{{ $search }}" placeholder="Search voucher, index number or name" class="input-ucc">
            <button class="btn-ucc-outline flex-none">Search</button>
        </form>

        @if ($tickets->isEmpty())
            <x-ui.empty title="No vouchers yet" icon="ticket"/>
        @else
            <div class="card-ucc divide-y divide-slate-100">
                @foreach ($tickets as $t)
                    @php $expired = $t->expire_at && now()->greaterThan($t->expire_at); @endphp
                    <a href="{{ route('admin.tickets.show', $t) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $expired ? 'bg-slate-100 text-slate-400' : 'bg-ucc-cream text-ucc-navy' }}"><x-icon name="ticket" class="h-5 w-5"/></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ucc-navy">{{ $t->name ?: $t->school_id }}</p>
                            <p class="truncate font-mono text-xs text-slate-500">{{ $t->Voucher }} · {{ $t->school_id }}</p>
                        </div>
                        <span class="{{ $expired ? 'badge-closed' : 'badge-live' }}">{{ $expired ? 'Expired' : 'Valid' }}</span>
                    </a>
                @endforeach
            </div>
            {{ $tickets->links() }}
        @endif
    </div>
</div>

{{-- Script for the loading state --}}
<script>
    // Voucher type: label the ID field and fetch the person's details.
    (function () {
        const form = document.getElementById('voucherForm');
        if (!form) return;
        const idInput = document.getElementById('school_id');
        const status = document.getElementById('lookupStatus');
        const labels = { student: 'Student ID', staff: 'Staff ID', other: 'ID number' };
        const hints = {
            student: 'The CGPA is checked on the nomination form.',
            staff: 'No CGPA is needed.',
            other: 'For people without a UCC record (e.g. PTA parents). Type the details in. No CGPA is needed.',
        };
        const type = () => form.querySelector('input[name="voucher_type"]:checked')?.value || 'student';
        let last = '';

        function setType() {
            document.getElementById('idLabel').textContent = labels[type()];
            document.getElementById('typeHint').textContent = hints[type()];
            idInput.placeholder = type() === 'staff' ? 'e.g. 12345' : (type() === 'student' ? 'e.g. PS/ITC/21/0001' : 'National ID or other ID');
            status.textContent = '';
            last = '';
            if (idInput.value.trim()) lookup();
        }

        async function lookup() {
            const id = idInput.value.trim().toUpperCase();
            if (type() === 'other' || id.length < 3 || id === last) return;
            last = id;
            status.className = 'mt-1 text-xs text-slate-500';
            status.textContent = 'Looking up…';
            try {
                const res = await fetch(form.dataset.lookup + '?' + new URLSearchParams({ type: type(), id }), { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const p = await res.json();
                    document.getElementById('name').value = p.name;
                    if (!document.getElementById('team').value) document.getElementById('team').value = p.name;
                    if (p.email) document.getElementById('email').value = p.email;
                    status.className = 'mt-1 text-xs font-semibold text-green-700';
                    status.textContent = 'Found: ' + p.name + (p.hall_name ? ' · ' + p.hall_name : '') + (p.department ? ' · ' + p.department : '') + '. Check the details below.';
                } else {
                    status.className = 'mt-1 text-xs font-semibold text-amber-700';
                    status.textContent = 'Not found in the university records. Type the name and email yourself.';
                }
            } catch (e) {
                status.className = 'mt-1 text-xs font-semibold text-amber-700';
                status.textContent = 'Lookup is unavailable right now. Type the details yourself.';
            }
        }

        form.querySelectorAll('input[name="voucher_type"]').forEach((r) => r.addEventListener('change', setType));
        idInput.addEventListener('change', lookup);
        idInput.addEventListener('blur', lookup);
        setType();
    })();

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('voucherForm');
        if (form) {
            form.addEventListener('submit', function () {
                const btn = document.getElementById('submitBtn');
                const btnText = document.getElementById('btnText');
                const btnLoading = document.getElementById('btnLoading');

                // Disable the button to prevent double clicks
                btn.disabled = true;
                
                // Swap the text for the spinner
                btnText.classList.add('hidden');
                btnLoading.classList.remove('hidden');
            });
        }
    });
</script>
@endsection