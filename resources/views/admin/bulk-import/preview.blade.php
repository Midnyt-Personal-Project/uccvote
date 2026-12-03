@extends('layouts.admin')

@section('title', 'Import Voters - Preview')
@section('eyebrow', 'System')

@php
    $statuses = [
        'create' => ['New', 'bg-green-100 text-green-700'],
        'update' => ['Update', 'bg-blue-100 text-ucc-blue'],
        'skip' => ['Skip', 'bg-slate-100 text-slate-600'],
        'error' => ['Error', 'bg-ucc-red/10 text-ucc-red'],
    ];
    $allEntries = $entries;
@endphp

@section('content')
<div class="space-y-6">
    {{-- Stats --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="New accounts" :value="$counts['create']" icon="users" tone="green"/>
        <x-ui.stat label="Updates" :value="$counts['update']" icon="pencil" tone="blue"/>
        <x-ui.stat label="Skipped" :value="$counts['skip']" icon="archive" tone="gold"/>
        <x-ui.stat label="Rejected" :value="$counts['error']" icon="x" tone="red"/>
    </div>

    {{-- Table with Search --}}
    <x-ui.section>
        <div class="space-y-4">
            {{-- Search --}}
            <div class="flex gap-2">
                <div class="flex-1">
                    <input type="text" id="searchInput" placeholder="Search by name, ID, email..." class="input-ucc w-full" autocomplete="off">
                </div>
                <button type="button" id="filterBtn" class="btn-ucc-outline px-3">
                    <x-icon name="filter" class="h-4 w-4"/>
                </button>
            </div>

            {{-- Filter Menu --}}
            <details class="relative">
                <summary class="btn-ucc-outline cursor-pointer list-none px-3 py-1.5 text-sm flex gap-2">
                    <x-icon name="filter" class="h-4 w-4"/> Filter by status
                </summary>
                <div class="mt-2 space-y-2 rounded-lg border border-slate-200 bg-white p-3 shadow-lg">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="filterCreate" class="h-4 w-4" checked> New ({{ $counts['create'] }})
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="filterUpdate" class="h-4 w-4" checked> Updates ({{ $counts['update'] }})
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="filterSkip" class="h-4 w-4" checked> Skipped ({{ $counts['skip'] }})
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="filterError" class="h-4 w-4" checked> Rejected ({{ $counts['error'] }})
                    </label>
                </div>
            </details>

            {{-- File Info --}}
            <div class="flex flex-col gap-1 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-ucc-navy">{{ $fileName }}</p>
                    <p class="text-sm text-slate-500">{{ $counts['create'] + $counts['update'] + $counts['skip'] + $counts['error'] }} total rows</p>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Preview only — nothing saved yet</p>
            </div>
        </div>

        {{-- Table --}}
        <div class="mt-6 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Line</th>
                        <th class="px-4 py-3">Name / ID</th>
                        <th class="hidden px-4 py-3 md:table-cell">Email</th>
                        <th class="hidden px-4 py-3 md:table-cell">{{ $importType === 'voters' ? 'Hall' : 'Role' }}</th>
                        <th class="px-4 py-3">Result</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="tableBody">
                    @foreach ($allEntries as $entry)
                        @php [$label, $classes] = $statuses[$entry['status']]; @endphp
                        <tr class="align-top hover:bg-slate-50 searchable" data-name="{{ $entry['data']['firstName'] }} {{ $entry['data']['lastName'] }}" data-id="{{ $entry['data']['school_id'] }}" data-email="{{ $entry['data']['email'] ?? '' }}" data-status="{{ $entry['status'] }}">
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $entry['line'] }}</td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ucc-navy">{{ $entry['data']['firstName'] }} {{ $entry['data']['lastName'] }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ $entry['data']['school_id'] }}</p>
                            </td>
                            <td class="hidden px-4 py-3 text-slate-600 md:table-cell">
                                {{ $entry['data']['email'] ?? '—' }}
                            </td>
                            <td class="hidden px-4 py-3 text-slate-600 md:table-cell">
                                @if ($importType === 'voters')
                                    {{ \App\Support\Halls::name($entry['data']['hall']) ?? '—' }}
                                @else
                                    <span class="inline-block rounded-full bg-ucc-cream px-2 py-0.5 text-xs font-medium text-ucc-navy">
                                        {{ $roles[$entry['data']['role']] ?? $entry['data']['role'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $classes }}">{{ $label }}</span>
                                <p class="mt-1 text-xs text-slate-500">{{ $entry['message'] }}</p>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div id="noResults" class="hidden px-4 py-8 text-center text-slate-500">
                No results found
            </div>
        </div>

        {{-- Count Info --}}
        <div class="mt-4 text-sm text-slate-600">
            Showing <span id="visibleCount">{{ count($allEntries) }}</span> of {{ count($allEntries) }} rows
        </div>
    </x-ui.section>

    {{-- Confirm Form --}}
    <form method="POST" action="{{ route('bulk-import.store') }}" class="card-ucc space-y-4 p-4 sm:p-6">
        @csrf

        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
            <input type="checkbox" name="update_existing" value="1" @checked($updateExisting) class="mt-1 h-4 w-4">
            <span class="text-sm">
                <span class="block font-semibold text-ucc-navy">Update existing records</span>
                <span class="block text-slate-500">Profile updated; role and password kept for users.</span>
            </span>
        </label>

        <div class="flex gap-3 pt-2">
            <button type="submit" class="btn-ucc" id="confirmBtn">
                <x-icon name="check" class="h-4 w-4"/> Confirm & Import
            </button>
            <a href="{{ route('bulk-import.index') }}" class="btn-ucc-outline">Cancel</a>
            <div id="confirmLoading" class="hidden flex flex-1 items-center justify-center gap-2 rounded-lg bg-slate-100">
                <div class="h-4 w-4 animate-spin rounded-full border-2 border-ucc-navy border-t-transparent"></div>
                <span class="text-sm font-medium text-ucc-navy">Importing...</span>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
    const searchInput = document.getElementById('searchInput');
    const filterCreate = document.getElementById('filterCreate');
    const filterUpdate = document.getElementById('filterUpdate');
    const filterSkip = document.getElementById('filterSkip');
    const filterError = document.getElementById('filterError');
    const tableBody = document.getElementById('tableBody');
    const noResults = document.getElementById('noResults');
    const visibleCount = document.getElementById('visibleCount');
    const confirmBtn = document.getElementById('confirmBtn');
    const confirmLoading = document.getElementById('confirmLoading');
    const rows = tableBody.querySelectorAll('.searchable');

    function applyFilters() {
        const searchTerm = searchInput.value.toLowerCase();
        const showCreate = filterCreate.checked;
        const showUpdate = filterUpdate.checked;
        const showSkip = filterSkip.checked;
        const showError = filterError.checked;

        let visibleCount_val = 0;

        rows.forEach(row => {
            const name = row.dataset.name.toLowerCase();
            const id = row.dataset.id.toLowerCase();
            const email = row.dataset.email.toLowerCase();
            const status = row.dataset.status;

            const matchesSearch = name.includes(searchTerm) || id.includes(searchTerm) || email.includes(searchTerm);
            const matchesStatus =
                (status === 'create' && showCreate) ||
                (status === 'update' && showUpdate) ||
                (status === 'skip' && showSkip) ||
                (status === 'error' && showError);

            const show = matchesSearch && matchesStatus;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount_val++;
        });

        visibleCount.textContent = visibleCount_val;
        noResults.classList.toggle('hidden', visibleCount_val > 0);
    }

    searchInput.addEventListener('input', applyFilters);
    filterCreate.addEventListener('change', applyFilters);
    filterUpdate.addEventListener('change', applyFilters);
    filterSkip.addEventListener('change', applyFilters);
    filterError.addEventListener('change', applyFilters);

    confirmBtn.addEventListener('click', () => {
        confirmBtn.classList.add('hidden');
        confirmLoading.classList.remove('hidden');
    });
</script>
@endpush
