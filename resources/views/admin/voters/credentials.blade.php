@extends('layouts.admin')

@section('title', 'Credentials & SMS')
@section('eyebrow', 'Voters')

@section('content')
{{-- Filters --}}
<form method="GET" action="{{ route('voters.credentials') }}" class="card-ucc mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <select name="hall" class="input-ucc" aria-label="Hall">
        <option value="">All halls</option>
        @foreach ($halls as $hall)<option value="{{ $hall }}" @selected($filters['hall'] === $hall)>{{ \App\Support\Halls::name($hall) }}</option>@endforeach
    </select>
    <select name="type" class="input-ucc" aria-label="Voter type">
        <option value="">Students &amp; staff</option>
        <option value="student" @selected($filters['type'] === 'student')>Students</option>
        <option value="staff" @selected($filters['type'] === 'staff')>Staff</option>
    </select>
    <select name="status" class="input-ucc" aria-label="Voter status">
        @foreach (['unverified' => 'Not yet verified', 'verified' => 'Verified', 'voted' => 'Voted', 'all' => 'Everyone'] as $value => $text)
            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $text }}</option>
        @endforeach
    </select>
    <button class="btn-ucc">Apply filters</button>
</form>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <x-ui.stat label="Matching voters" :value="$matching" icon="users"/>
    <x-ui.stat label="Valid link" :value="$withToken" icon="check" tone="green"/>
    <x-ui.stat label="Delivered" :value="$sent" icon="chat" tone="blue" data-stat="sent"/>
    <x-ui.stat label="Failed" :value="$failed" icon="x" tone="red" data-stat="failed"/>
    <x-ui.stat label="No phone" :value="$withoutPhone" icon="id" tone="gold"/>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    @php $steps = [['Issue tokens', 'Creates a verification link (valid '.config('voting.verification_ttl_hours').'h) for matching voters without one. Nothing is sent.'], ['Download for SMS platform', 'Phone (233…), username, password, link and a ready SMS message per voter.'], ['Send through the queue', 'One queued job per voter, rate-limited and retried. Progress shows below.']]; @endphp

    <x-ui.section>
        <h2 class="flex items-center gap-2 font-bold text-ucc-navy"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-ucc-gold text-sm">1</span>{{ $steps[0][0] }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $steps[0][1] }}</p>
        <form method="POST" action="{{ route('voters.credentials.generate') }}" class="mt-4">
            @csrf
            @foreach ($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <button class="btn-ucc w-full">Generate {{ number_format(max(0, $matching - $withToken)) }} tokens</button>
        </form>
    </x-ui.section>

    <x-ui.section>
        <h2 class="flex items-center gap-2 font-bold text-ucc-navy"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-ucc-gold text-sm">2</span>{{ $steps[1][0] }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $steps[1][1] }}</p>
        <div class="mt-4 grid grid-cols-2 gap-2">
            <a href="{{ route('voters.credentials.export', $filters + ['format' => 'csv']) }}" class="btn-ucc-outline"><x-icon name="download" class="h-4 w-4"/> CSV</a>
            @if ($xlsxAvailable)
                <a href="{{ route('voters.credentials.export', $filters + ['format' => 'xlsx']) }}" class="btn-ucc-gold"><x-icon name="download" class="h-4 w-4"/> Excel</a>
            @endif
        </div>
        <p class="mt-3 text-xs text-amber-700">Contains passwords. Downloads are logged; delete the file after uploading.</p>
    </x-ui.section>

    <x-ui.section>
        <h2 class="flex items-center gap-2 font-bold text-ucc-navy"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-ucc-gold text-sm">3</span>{{ $steps[2][0] }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ $steps[2][1] }}</p>
        <form method="POST" action="{{ route('voters.credentials.send') }}" class="mt-4 space-y-3" onsubmit="return confirm('Queue credentials for the matching voters?')">
            @csrf
            @foreach ($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <div class="grid grid-cols-2 gap-2 text-sm font-semibold">
                <label class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 p-2 has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream"><input type="radio" name="channel" value="sms" @checked($channel === 'sms')> SMS</label>
                <label class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 p-2 has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream"><input type="radio" name="channel" value="email" @checked($channel !== 'sms')> Email</label>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="only_pending" value="1" checked class="rounded text-ucc-navy"> Skip voters already sent</label>
            <button class="btn-ucc-gold w-full">Queue sending</button>
        </form>
    </x-ui.section>
</div>

<x-ui.section class="mt-6" title="Live delivery" description="Updates as each queued SMS/email is delivered or fails.">
    <ul id="deliveries" class="grid max-h-80 gap-2 overflow-y-auto text-sm sm:grid-cols-2 lg:grid-cols-3">
        <li class="text-slate-500" data-placeholder>Waiting for deliveries… (needs <code>php artisan queue:work --queue={{ config('voting.notification_queue') }},default</code>)</li>
    </ul>
</x-ui.section>
@endsection

@push('scripts')
<script type="module">
    const list = document.getElementById('deliveries');
    const bump = (key) => {
        const el = document.querySelector(`[data-stat="${key}"]`);
        if (el) el.textContent = (Number(el.textContent.replace(/,/g, '')) + 1).toLocaleString();
    };
    const add = (id, ok) => {
        list.querySelector('[data-placeholder]')?.remove();
        const li = document.createElement('li');
        li.className = `flex items-center justify-between rounded-lg px-3 py-2 ${ok ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'}`;
        li.textContent = `${id} — ${ok ? 'sent' : 'failed'}`;
        list.prepend(li);
        while (list.children.length > 90) list.lastChild.remove();
        bump(ok ? 'sent' : 'failed');
    };
    window.Echo?.private('verification')
        .listen('.user.email.sent', (e) => add(e.schoolId, true))
        .listen('.user.email.failed', (e) => add(e.schoolId, false));
</script>
@endpush
