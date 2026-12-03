@extends('layouts.admin')

@section('title', 'Preview voter upload')
@section('eyebrow', 'Voters')

@php
    $statuses = [
        'create' => ['New account', 'bg-green-100 text-green-700'],
        'update' => ['Update profile', 'bg-blue-100 text-ucc-blue'],
        'skip' => ['Skip', 'bg-slate-100 text-slate-600'],
        'error' => ['Rejected', 'bg-ucc-red/10 text-ucc-red'],
    ];
    $shown = array_slice($entries, 0, 200);
@endphp

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="New accounts" :value="$counts['create']" icon="users" tone="green"/>
    <x-ui.stat label="Profile updates" :value="$counts['update']" icon="pencil" tone="blue"/>
    <x-ui.stat label="Skipped" :value="$counts['skip']" icon="archive" tone="gold"/>
    <x-ui.stat label="Rejected rows" :value="$counts['error']" icon="x" tone="red"/>
</div>

<div class="mt-6 card-ucc overflow-hidden">
    <div class="flex flex-col gap-1 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-base font-bold text-ucc-navy sm:text-lg">{{ $fileName }}</h2>
            <p class="text-sm text-slate-500">{{ count($entries) }} row(s) read. Showing {{ count($shown) }}.</p>
        </div>
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Nothing has been saved yet</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Line</th>
                    <th class="px-4 py-3">Voter</th>
                    <th class="hidden px-4 py-3 md:table-cell">Hall / type</th>
                    <th class="px-4 py-3">Result</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($shown as $entry)
                    @php [$label, $classes] = $statuses[$entry['status']]; @endphp
                    <tr class="align-top hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $entry['line'] }}</td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-ucc-navy">{{ $entry['data']['firstName'] }} {{ $entry['data']['lastName'] }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $entry['data']['school_id'] ?: '—' }}</p>
                        </td>
                        <td class="hidden px-4 py-3 text-slate-600 md:table-cell">
                            {{ \App\Support\Halls::name($entry['data']['hall']) }}
                            <span class="block text-xs text-slate-400">{{ ucfirst($entry['data']['type'] ?: 'student') }} · {{ $entry['data']['gender'] ?: '—' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="badge {{ $classes }}">{{ $label }}</span>
                            <p class="mt-1 text-xs text-slate-500">{{ $entry['message'] }}</p>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<form method="POST" action="{{ route('voters.upload.store') }}" class="mt-6 card-ucc space-y-4 p-4 sm:p-6">
    @csrf

    <div class="grid gap-3 sm:grid-cols-2">
        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
            <input type="checkbox" name="mark_verified" value="1" @checked($markVerified) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-ucc-navy focus:ring-ucc-navy">
            <span class="text-sm">
                <span class="block font-semibold text-ucc-navy">Mark new voters as verified</span>
                <span class="block text-slate-500">They can log in and vote immediately.</span>
            </span>
        </label>
        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
            <input type="checkbox" name="update_existing" value="1" @checked($updateExisting) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-ucc-navy focus:ring-ucc-navy">
            <span class="text-sm">
                <span class="block font-semibold text-ucc-navy">Update existing voters</span>
                <span class="block text-slate-500">Status, role and password stay as they are.</span>
            </span>
        </label>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button class="btn-ucc"><x-icon name="upload" class="h-4 w-4"/> Confirm import</button>
        <a href="{{ route('voters.upload') }}" class="btn-ucc-outline">Choose another file</a>
        <span class="text-xs text-slate-500">The counts above were calculated from the options you chose before uploading; changes here apply to this import.</span>
    </div>
</form>
@endsection
