@extends('layouts.ucc')

@section('title', 'Nominations')

@section('content')
<div class="grid items-start gap-8 lg:grid-cols-[1fr_420px]">
    <div class="space-y-6">
        <section class="card-ucc overflow-hidden">
            <div class="grid sm:grid-cols-[200px_1fr]">
                <img src="{{ asset('images/agree.jpg') }}" alt="" class="h-40 w-full object-cover sm:h-full">
                <div class="p-6">
                    <span class="badge-scheduled">Nominations</span>
                    <h1 class="mt-2 text-3xl font-extrabold text-ucc-navy">Stand for election</h1>
                    <p class="mt-2 text-slate-600">Get a nomination voucher from the Electoral Commission, fill your form online, upload your documents and track your status here.</p>
                </div>
            </div>
        </section>

        <ol class="grid gap-4 sm:grid-cols-3">
            @foreach ([['Get a voucher', 'Collect your voucher code and password from the Electoral Commission.', 'ticket'], ['Fill the form', 'Your details, running mate (if needed) and two guarantors. Save a draft anytime.', 'document'], ['Upload & submit', 'Upload documents, submit, then print your form.', 'upload']] as $i => [$t, $d, $icon])
                <li class="card-ucc p-5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ucc-gold font-extrabold text-ucc-navy">{{ $i + 1 }}</span>
                    <p class="mt-3 flex items-center gap-2 font-bold text-ucc-navy"><x-icon :name="$icon" class="h-5 w-5 text-ucc-red"/>{{ $t }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $d }}</p>
                </li>
            @endforeach
        </ol>

        <x-ui.section title="What happens after you submit">
            <ol class="space-y-3">
                @foreach ([['Nominee', 'Your nomination is received and checked by the Electoral Commission.'], ['Aspirant', 'Your documents are verified and you have been vetted.'], ['Candidate', 'You are approved and will appear on the ballot.']] as $i => [$t, $d])
                    <li class="flex gap-3"><span class="flex h-7 w-7 flex-none items-center justify-center rounded-full bg-ucc-navy text-sm font-bold text-ucc-gold">{{ $i + 1 }}</span><div><p class="font-semibold text-ucc-navy">{{ $t }}</p><p class="text-sm text-slate-600">{{ $d }}</p></div></li>
                @endforeach
            </ol>
        </x-ui.section>
    </div>

    {{-- Voucher actions --}}
    <div class="card-ucc sticky top-4 overflow-hidden">
        <div class="bg-ucc-navy px-6 py-5 text-white">
            <h2 class="text-xl font-bold">Your voucher</h2>
            <p class="text-sm text-ucc-gold-light">Enter it once, then choose what to do</p>
        </div>
        <form id="voucherForm" method="POST" action="{{ route('nomination.login') }}" class="space-y-4 p-6" autocomplete="off">
            @csrf
            <div><label class="label-ucc" for="Voucher">Voucher code</label><input id="Voucher" name="Voucher" value="{{ old('Voucher') }}" required class="input-ucc uppercase" placeholder="UCC-EVOTE-XXXXX"></div>
            <div><label class="label-ucc" for="Password">Voucher password</label><input id="Password" name="Password" type="password" required class="input-ucc"></div>
            <button class="btn-ucc w-full py-3"><x-icon name="pencil" class="h-5 w-5"/> Start / continue my nomination</button>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" id="statusBtn" class="btn-ucc-outline"><x-icon name="search" class="h-4 w-4"/> Check status</button>
                <button formaction="{{ route('nomination.print') }}" class="btn-ucc-outline"><x-icon name="printer" class="h-4 w-4"/> Print form</button>
            </div>
        </form>
        <div id="statusResult" class="hidden border-t border-slate-100 p-6" aria-live="polite"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('voucherForm');
        const out = document.getElementById('statusResult');
        const tone = { approved: 'bg-green-50 text-green-900', rejected: 'bg-red-50 text-red-900', submitted: 'bg-blue-50 text-blue-900' };
        const add = (parent, tag, cls, text) => { const n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; parent.append(n); return n; };

        document.getElementById('statusBtn').addEventListener('click', async () => {
            if (!form.reportValidity()) return;
            out.classList.remove('hidden');
            out.replaceChildren();
            add(out, 'p', 'text-sm text-slate-500', 'Checking…');
            try {
                const res = await fetch('/nomination/status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': form._token.value },
                    body: JSON.stringify({ voucher: form.Voucher.value, password: form.Password.value }),
                });
                const data = await res.json();
                out.replaceChildren();
                if (!res.ok || data.success === false) {
                    add(out, 'p', 'rounded-xl bg-red-50 p-3 text-sm text-red-900', data.error || data.message || 'Could not check status.');
                    return;
                }
                const box = add(out, 'div', `rounded-xl p-4 ${tone[data.status] || 'bg-ucc-cream text-ucc-navy'}`);
                add(box, 'p', 'text-xs font-bold uppercase tracking-wide', 'Status');
                add(box, 'p', 'text-lg font-extrabold', data.status_display || data.status);
                if (data.position) add(box, 'p', 'text-sm', `Position: ${data.position}`);
                add(box, 'p', 'mt-2 text-sm', data.message || '');
                if (data.rejection_reason) add(box, 'p', 'mt-2 text-sm font-semibold', `Reason: ${data.rejection_reason}`);
                if (data.updated_at) add(box, 'p', 'mt-2 text-xs opacity-70', `Last updated ${data.updated_at}`);
            } catch (e) {
                out.replaceChildren();
                add(out, 'p', 'rounded-xl bg-red-50 p-3 text-sm text-red-900', 'Network error. Please try again.');
            }
        });
    })();
</script>
@endpush
