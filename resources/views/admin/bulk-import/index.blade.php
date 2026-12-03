@extends('layouts.admin')

@section('title', 'Bulk Import')
@section('eyebrow', 'Data')

@section('content')
<div class="space-y-6">
    {{-- Statistics --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Total Users" :value="$stats['total_users']" icon="users" tone="blue"/>
        <x-ui.stat label="Voters" :value="$stats['total_voters']" icon="check" tone="green"/>
        <x-ui.stat label="Verified" :value="$stats['verified_voters']" icon="checkmark" tone="emerald"/>
        <x-ui.stat label="Unverified" :value="$stats['unverified_voters']" icon="alert" tone="amber"/>
        <x-ui.stat label="Staff" :value="$stats['total_staff']" icon="briefcase" tone="purple"/>
    </div>

    {{-- Upload Form --}}
    <x-ui.section title="Upload Data" description="Bulk import voters or users from CSV/Excel file.">
        <form method="POST" action="{{ route('bulk-import.preview') }}" enctype="multipart/form-data" class="space-y-6" id="uploadForm">
            @csrf

            {{-- Type Selection --}}
            <div>
                <label class="label-ucc">What are you importing?</label>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border-2 border-slate-200 p-4 transition hover:border-ucc-navy hover:bg-slate-50" id="typeVoters">
                        <input type="radio" name="type" value="voters" required class="mt-1 h-4 w-4" checked>
                        <div>
                            <p class="font-semibold text-ucc-navy">Voters</p>
                            <p class="text-sm text-slate-600">Student/staff election participants</p>
                        </div>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border-2 border-slate-200 p-4 transition hover:border-ucc-navy hover:bg-slate-50" id="typeUsers">
                        <input type="radio" name="type" value="users" required class="mt-1 h-4 w-4">
                        <div>
                            <p class="font-semibold text-ucc-navy">Users</p>
                            <p class="text-sm text-slate-600">Staff & admin accounts</p>
                        </div>
                    </label>
                </div>
            </div>

            {{-- File Upload --}}
            <div>
                <label class="label-ucc" for="file">CSV or Excel file</label>
                <div class="mt-2 flex gap-2">
                    <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required class="input-ucc flex-1">
                    <span class="flex items-center rounded-lg border border-slate-200 px-3 text-sm text-slate-500">CSV / XLSX</span>
                </div>
                @error('file')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </div>

            {{-- Role Selection (Users only) --}}
            <div id="roleField" class="hidden">
                <label class="label-ucc" for="default_role">Default role (if not in file)</label>
                <select id="default_role" name="default_role" class="input-ucc">
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected($value === 'voter')>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Options --}}
            <div class="space-y-3">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="update_existing" value="1" class="h-4 w-4">
                    <span class="text-sm font-medium text-ucc-navy">Update existing records</span>
                </label>
                <p class="text-sm text-slate-600 ml-6">If unchecked, existing records will be skipped.</p>
            </div>

            {{-- Submit --}}
            <div class="flex gap-3">
                <button type="submit" class="btn-ucc" id="submitBtn">
                    <x-icon name="upload" class="h-4 w-4"/> Preview Import
                </button>
                <div id="loadingState" class="hidden flex items-center gap-2 px-4 py-2">
                    <div class="h-4 w-4 animate-spin rounded-full border-2 border-ucc-navy border-t-transparent"></div>
                    <span class="text-sm font-medium text-ucc-navy">Reading file...</span>
                </div>
            </div>
        </form>
    </x-ui.section>

    {{-- Format Guide --}}
    <x-ui.section title="Format Guide" description="Your file should have headers in the first row.">
        <div class="overflow-x-auto">
            <table class="text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Column</th>
                        <th class="px-3 py-2 text-left font-semibold">Required</th>
                        <th class="px-3 py-2 text-left font-semibold">Examples</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">School ID</td>
                        <td class="px-3 py-2"><span class="badge bg-red-100 text-red-700">Yes</span></td>
                        <td class="px-3 py-2 text-slate-600">CS001, 20230456</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">First Name</td>
                        <td class="px-3 py-2"><span class="badge bg-red-100 text-red-700">Yes</span></td>
                        <td class="px-3 py-2 text-slate-600">John</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Last Name</td>
                        <td class="px-3 py-2"><span class="badge bg-red-100 text-red-700">Yes</span></td>
                        <td class="px-3 py-2 text-slate-600">Doe</td>
                    </tr>
                    <tr id="genderRow">
                        <td class="px-3 py-2 font-mono text-ucc-navy">Gender</td>
                        <td class="px-3 py-2"><span class="badge bg-red-100 text-red-700">Yes</span></td>
                        <td class="px-3 py-2 text-slate-600">M/F, Male/Female</td>
                    </tr>
                    <tr id="typeRow">
                        <td class="px-3 py-2 font-mono text-ucc-navy">Type</td>
                        <td class="px-3 py-2"><span class="badge bg-slate-100 text-slate-700">Optional</span></td>
                        <td class="px-3 py-2 text-slate-600">student, staff</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Email</td>
                        <td class="px-3 py-2"><span class="badge bg-slate-100 text-slate-700">Optional</span></td>
                        <td class="px-3 py-2 text-slate-600">john@example.com</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Phone</td>
                        <td class="px-3 py-2"><span class="badge bg-slate-100 text-slate-700">Optional</span></td>
                        <td class="px-3 py-2 text-slate-600">0501234567</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Hall</td>
                        <td class="px-3 py-2"><span class="badge bg-slate-100 text-slate-700">Optional</span></td>
                        <td class="px-3 py-2 text-slate-600">Oguaa, Vanderpuije</td>
                    </tr>
                    <tr id="roleRow" class="hidden">
                        <td class="px-3 py-2 font-mono text-ucc-navy">Role</td>
                        <td class="px-3 py-2"><span class="badge bg-slate-100 text-slate-700">Optional</span></td>
                        <td class="px-3 py-2 text-slate-600">admin, moderator, voter</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-ui.section>
</div>

@push('scripts')
<script>
    const form = document.getElementById('uploadForm');
    const typeVoters = document.querySelector('input[value="voters"]');
    const typeUsers = document.querySelector('input[value="users"]');
    const roleField = document.getElementById('roleField');
    const roleRow = document.getElementById('roleRow');
    const typeRow = document.getElementById('typeRow');
    const genderRow = document.getElementById('genderRow');
    const submitBtn = document.getElementById('submitBtn');
    const loadingState = document.getElementById('loadingState');

    function syncTypeFields() {
        const isUsers = typeUsers.checked;
        roleField.classList.toggle('hidden', !isUsers);
        roleRow.classList.toggle('hidden', !isUsers);
        typeRow.classList.toggle('hidden', isUsers);
        genderRow.classList.toggle('hidden', isUsers);
    }

    typeVoters.addEventListener('change', syncTypeFields);
    typeUsers.addEventListener('change', syncTypeFields);
    syncTypeFields();

    form.addEventListener('submit', () => {
        submitBtn.classList.add('hidden');
        loadingState.classList.remove('hidden');
    });
</script>
@endpush
