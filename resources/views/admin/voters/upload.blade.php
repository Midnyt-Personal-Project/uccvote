@extends('layouts.admin')

@section('title', 'Upload voters')
@section('eyebrow', 'Voters')

@section('content')
<div class="grid gap-6 xl:grid-cols-[1fr_380px]">
    <x-ui.section title="Upload a voter list" description="Add students or staff in bulk from a CSV or Excel file. You will review what will happen before anything is saved.">
        <form method="POST" action="{{ route('voters.upload.preview') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <label class="block">
                <span class="mb-1 block text-sm font-semibold text-slate-700">CSV or Excel file</span>
                <input type="file" name="file" accept=".csv,.txt,.xlsx" required
                       class="input-ucc file:mr-4 file:rounded-lg file:border-0 file:bg-ucc-navy file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:brightness-110">
                <span class="mt-1 block text-xs text-slate-500">Excel: first sheet only. CSV: comma, semicolon or tab separated. Maximum 10 MB.</span>
            </label>

            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                <input type="checkbox" name="mark_verified" value="1" checked class="mt-0.5 h-4 w-4 rounded border-slate-300 text-ucc-navy focus:ring-ucc-navy">
                <span class="text-sm">
                    <span class="block font-semibold text-ucc-navy">Mark uploaded voters as verified immediately</span>
                    <span class="block text-slate-500">They can log in and vote as soon as the import finishes. Leave unticked to send them through the verification desk.</span>
                </span>
            </label>

            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                <input type="checkbox" name="update_existing" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-ucc-navy focus:ring-ucc-navy">
                <span class="text-sm">
                    <span class="block font-semibold text-ucc-navy">Update existing voters</span>
                    <span class="block text-slate-500">Refresh the profile of anyone already registered. Their role, verification status and password are never changed. Leave unticked to skip existing school IDs.</span>
                </span>
            </label>

            <div class="flex flex-wrap items-center gap-3">
                <button class="btn-ucc"><x-icon name="upload" class="h-4 w-4"/> Continue to preview</button>
                <span class="text-xs text-slate-500">Nothing is saved until you confirm on the next page.</span>
            </div>
        </form>
    </x-ui.section>

    <x-ui.section title="Columns" description="Header names are matched loosely, so “Index No.” and “School ID” both work.">
        <dl class="space-y-3 text-sm">
            @foreach ([
                ['School ID', 'Yes', 'Index number, student number or staff number.'],
                ['First Name', 'Yes', ''],
                ['Last Name', 'Yes', 'Surname.'],
                ['Gender', 'Yes', 'Male or Female (M/F accepted).'],
                ['Middle Name', 'No', ''],
                ['Email', 'No', 'Valid address if present.'],
                ['Phone', 'No', 'Ghana mobile number for SMS.'],
                ['Hall', 'No', 'Hall code or name, e.g. CASFORD. Staff default to Staff.'],
                ['Programme', 'No', 'Programme, department or staff group.'],
                ['Type', 'No', 'student or staff. Defaults to student.'],
                ['DOB', 'No', 'Used by the verification desk, e.g. 1999-04-23.'],
            ] as [$name, $required, $note])
                <div class="flex gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                    <span class="w-28 flex-none font-semibold text-ucc-navy">{{ $name }}</span>
                    <div class="min-w-0">
                        <span class="badge {{ $required === 'Yes' ? 'bg-ucc-red/10 text-ucc-red' : 'bg-slate-100 text-slate-600' }}">{{ $required }}</span>
                        @if ($note)<p class="mt-1 text-slate-500">{{ $note }}</p>@endif
                    </div>
                </div>
            @endforeach
        </dl>
        <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">Each new voter gets a 6-digit voting password. Use <a href="{{ route('voters.credentials') }}" class="font-semibold text-ucc-blue underline">Credentials &amp; SMS</a> to send them out.</p>
    </x-ui.section>
</div>
@endsection
