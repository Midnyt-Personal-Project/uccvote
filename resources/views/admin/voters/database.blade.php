@extends('layouts.admin')

@section('title', 'Voter database')
@section('eyebrow', 'Voters')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Voters" :value="(int) $totals->total" icon="users"/>
    <x-ui.stat label="Staff voters" :value="(int) $totals->staff" icon="briefcase" tone="blue"/>
    <x-ui.stat label="No phone number" :value="(int) $totals->no_phone" icon="chat" tone="gold"/>
    <x-ui.stat label="No email" :value="(int) $totals->no_email" icon="mail" tone="red"/>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-4">
        <form method="GET" class="card-ucc grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Index no., name or email" class="input-ucc lg:col-span-2">
            <select name="hall" class="input-ucc" aria-label="Hall"><option value="">All halls</option>@foreach ($halls as $code => $name)<option value="{{ $code }}" @selected(($filters['hall'] ?? '') === $code)>{{ $name }}</option>@endforeach</select>
            <select name="status" class="input-ucc" aria-label="Status"><option value="">Any status</option>@foreach (['unverified' => 'Not verified', 'verified' => 'Verified', 'voted' => 'Voted'] as $v => $l)<option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>@endforeach</select>
            <button class="btn-ucc">Filter</button>
        </form>

        @if ($voters->isEmpty())
            <x-ui.empty title="No voters match" icon="users">Sync from the university records with the panel on the right.</x-ui.empty>
        @else
            <div class="card-ucc overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Voter</th><th class="px-4 py-3">Hall</th><th class="hidden px-4 py-3 md:table-cell">Contact</th><th class="px-4 py-3">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($voters as $v)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $v->image ?: asset('images/ucc.png') }}" alt="" loading="lazy" class="h-9 w-9 flex-none rounded-full bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                                            <div class="min-w-0"><p class="truncate font-semibold text-ucc-navy">{{ $v->firstName }} {{ $v->lastName }}</p><p class="font-mono text-xs text-slate-500">{{ $v->school_id }}</p></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ \App\Support\Halls::name($v->hall) }}</td>
                                    <td class="hidden px-4 py-3 text-slate-600 md:table-cell"><p>{{ $v->phone ?: '—' }}</p><p class="truncate text-xs">{{ $v->email ?: '—' }}</p></td>
                                    <td class="px-4 py-3">
                                        @if ($v->action === 'voted')<span class="badge-live">Voted</span>
                                        @elseif ($v->action === 'verified')<span class="badge bg-blue-100 text-ucc-blue">Verified</span>
                                        @else<span class="badge-scheduled">Not verified</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            {{ $voters->links() }}
        @endif
    </div>

    <div class="space-y-6">
        <x-ui.section title="Sync from university records" description="Runs in the background. Existing voters keep their verification status and password.">
            <div class="grid gap-2">
                <form method="POST" action="{{ route('fetchStudents') }}" onsubmit="return confirm('Sync all students now?')">@csrf<button class="btn-ucc w-full"><x-icon name="sync" class="h-4 w-4"/> Sync all students</button></form>
                <form method="POST" action="{{ route('fetchStaff') }}" onsubmit="return confirm('Sync all staff now?')">@csrf<button class="btn-ucc-outline w-full"><x-icon name="sync" class="h-4 w-4"/> Sync all staff</button></form>
            </div>
            <div id="syncStatus" class="mt-4 space-y-2 text-sm" data-url="{{ route('database.sync-status') }}"></div>
        </x-ui.section>
        <script>
            (function () {
                const box = document.getElementById('syncStatus');
                const label = { students: 'Students', staff: 'Staff' };
                const tone = { running: 'text-ucc-navy', finished: 'text-green-700', failed: 'text-ucc-red' };
                const n = (v) => Number(v || 0).toLocaleString();
                async function poll() {
                    let data;
                    try { data = await (await fetch(box.dataset.url, { headers: { Accept: 'application/json' } })).json(); } catch (e) { return; }
                    let running = false;
                    box.replaceChildren();
                    for (const [src, s] of Object.entries(data)) {
                        if (!s) continue;
                        running = running || s.state === 'running';
                        const p = document.createElement('p');
                        p.className = 'rounded-lg bg-slate-50 px-3 py-2 ' + (tone[s.state] || '');
                        p.textContent = `${label[src]}: ${s.state} · ${n(s.processed)} records (${n(s.created)} new, ${n(s.updated)} updated, ${n(s.failed)} skipped) in ${n(s.pages)} page(s)` + (s.error ? ` · ${s.error}` : '');
                        box.appendChild(p);
                    }
                    if (running) setTimeout(poll, 4000);
                }
                poll();
            })();
        </script>

        <x-ui.section title="Add one person" description="Import a single student or staff member who is missing.">
            <form method="POST" action="{{ route('import') }}" class="flex gap-2">@csrf<input name="index_no" required placeholder="Student index no." class="input-ucc uppercase"><button class="btn-ucc flex-none">Import</button></form>
            <form method="POST" action="{{ route('importStaff') }}" class="mt-3 flex gap-2">@csrf<input name="staff_id" required placeholder="Staff number" class="input-ucc uppercase"><button class="btn-ucc-outline flex-none">Import</button></form>
        </x-ui.section>
    </div>
</div>
@endsection
