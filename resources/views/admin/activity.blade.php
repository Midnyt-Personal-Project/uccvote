@extends('layouts.admin')

@section('title', 'Activity log')
@section('eyebrow', 'System')

@section('content')
<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <nav class="inline-flex rounded-xl bg-white p-1 shadow-sm" aria-label="Tabs">
        @foreach (['activity' => 'Activity', 'sessions' => 'Signed-in sessions'] as $key => $label)
            <a href="{{ route('/details', ['tab' => $key]) }}" class="rounded-lg px-4 py-2 text-sm font-semibold {{ $tab === $key ? 'bg-ucc-navy text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
        @endforeach
    </nav>
    @if ($tab === 'activity')
        <form method="GET" class="flex gap-2"><input type="hidden" name="tab" value="activity"><input name="q" value="{{ $search }}" placeholder="Search ID, action or detail" class="input-ucc"><button class="btn-ucc-outline flex-none">Search</button></form>
    @endif
</div>

@if ($tab === 'activity')
    @if ($activity->isEmpty())
        <x-ui.empty title="No activity found" icon="clock"/>
    @else
        <div class="card-ucc divide-y divide-slate-100">
            @foreach ($activity as $a)
                <div class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:gap-4">
                    <span class="w-40 flex-none text-xs tabular-nums text-slate-500">{{ $a->created_at?->format('j M Y, H:i:s') }}</span>
                    <span class="w-36 flex-none font-mono text-sm font-semibold text-ucc-navy">{{ $a->school_id }}</span>
                    <span class="badge flex-none {{ in_array($a->action, ['failed']) ? 'bg-red-100 text-ucc-red' : 'bg-slate-100 text-slate-700' }}">{{ $a->action }}</span>
                    <span class="min-w-0 flex-1 text-sm text-slate-600">{{ $a->details }}</span>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $activity->links() }}</div>
    @endif
@else
    @if ($sessions->isEmpty())
        <x-ui.empty title="No signed-in sessions" icon="users"/>
    @else
        <div class="card-ucc divide-y divide-slate-100">
            @foreach ($sessions as $s)
                <div class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:gap-4">
                    <span class="w-40 flex-none text-xs tabular-nums text-slate-500">{{ \Carbon\Carbon::createFromTimestamp($s->last_activity)->diffForHumans() }}</span>
                    <span class="min-w-0 flex-1"><span class="font-semibold text-ucc-navy">{{ $s->firstName }} {{ $s->lastName }}</span> <span class="font-mono text-xs text-slate-500">{{ $s->school_id }}</span> <span class="badge bg-slate-100 text-slate-600">{{ str_replace('_', ' ', $s->role) }}</span></span>
                    <span class="font-mono text-xs text-slate-500">{{ $s->ip_address }}</span>
                    <span class="truncate text-xs text-slate-400 sm:w-64">{{ \Illuminate\Support\Str::limit($s->user_agent, 60) }}</span>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $sessions->links() }}</div>
    @endif
@endif
@endsection
