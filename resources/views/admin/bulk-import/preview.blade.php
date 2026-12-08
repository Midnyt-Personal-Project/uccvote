@php
    $statuses = [
        'create' => ['bg-green-100 text-green-700', 'New account'],
        'update' => ['bg-blue-100 text-ucc-blue', 'Update profile'],
        'skip' => ['bg-slate-100 text-slate-600', 'Skip'],
        'error' => ['bg-ucc-red/10 text-ucc-red', 'Rejected'],
    ];
    $shown = array_slice($entries, 0, 200);
@endphp

<div class="grid grid-cols-2 gap-2 pb-4 border-b border-slate-200">
    <div class="rounded bg-green-50 p-2"><span class="font-semibold text-green-700" id="countCreate">{{ $counts['create'] ?? 0 }}</span> <span class="text-green-600">New</span></div>
    <div class="rounded bg-blue-50 p-2"><span class="font-semibold text-blue-700" id="countUpdate">{{ $counts['update'] ?? 0 }}</span> <span class="text-blue-600">Updates</span></div>
    <div class="rounded bg-amber-50 p-2"><span class="font-semibold text-amber-700" id="countSkip">{{ $counts['skip'] ?? 0 }}</span> <span class="text-amber-600">Skipped</span></div>
    <div class="rounded bg-red-50 p-2"><span class="font-semibold text-red-700" id="countError">{{ $counts['error'] ?? 0 }}</span> <span class="text-red-600">Rejected</span></div>
</div>

<table class="w-full text-xs mt-4">
    <thead class="bg-slate-50 sticky top-0">
        <tr>
            <th class="px-2 py-2 text-left font-semibold text-slate-600">Line</th>
            <th class="px-2 py-2 text-left font-semibold text-slate-600">Name/ID</th>
            <th class="px-2 py-2 text-left font-semibold text-slate-600">Email</th>
            <th class="px-2 py-2 text-left font-semibold text-slate-600">Role</th>
            <th class="px-2 py-2 text-left font-semibold text-slate-600">Result</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
        @foreach ($shown as $entry)
            @php [$classes, $label] = $statuses[$entry['status']] ?? ['bg-slate-100 text-slate-600', 'Unknown']; @endphp
            <tr class="searchable hover:bg-slate-50">
                <td class="px-2 py-2 font-mono text-slate-500">{{ $entry['line'] }}</td>
                <td class="px-2 py-2">
                    <p class="font-semibold text-ucc-navy">{{ $entry['data']['firstName'] }} {{ $entry['data']['lastName'] }}</p>
                    <p class="font-mono text-xs text-slate-500">{{ $entry['data']['school_id'] ?: '—' }}</p>
                </td>
                <td class="px-2 py-2 text-xs text-slate-600">{{ $entry['data']['email'] ?: '—' }}</td>
                <td class="px-2 py-2 text-xs">
                    @if ($importType === 'voters')
                        Voter
                    @else
                        {{ ucfirst($entry['data']['role'] ?: 'voter') }}
                    @endif
                </td>
                <td class="px-2 py-2">
                    <span class="inline-block rounded px-2 py-1 {{ $classes }}">{{ $label }}</span>
                    @if ($entry['message'])
                        <p class="mt-1 text-xs text-slate-500">{{ $entry['message'] }}</p>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
