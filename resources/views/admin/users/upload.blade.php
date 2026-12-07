@extends('layouts.admin')

@section('title', 'Bulk User Upload')
@section('eyebrow', 'Users')

@section('content')
<div class="max-w-4xl space-y-6">
    <x-ui.section title="Upload Users" description="Upload a CSV or Excel file to create or update multiple user accounts at once.">
        <form method="POST" action="{{ route('users.upload.preview') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div>
                <label class="label-ucc" for="file">CSV or Excel file</label>
                <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required class="input-ucc">
                @error('file')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                <p class="mt-2 text-sm text-slate-600">
                    Required columns: School ID, First Name, Last Name. Optional: Email, Phone, Role, Hall, Gender.
                </p>
            </div>

            <div>
                <label class="label-ucc" for="default_role">Default role (if not in file)</label>
                <select id="default_role" name="default_role" required class="input-ucc">
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected($value === 'voter')>{{ $label }}</option>
                    @endforeach
                </select>
                @error('default_role')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </div>

            <div class="flex items-center gap-2">
                <input id="update_existing" type="checkbox" name="update_existing" value="1" class="h-4 w-4">
                <label for="update_existing" class="text-sm font-medium text-ucc-navy">Update existing users</label>
            </div>
            <p class="text-sm text-slate-600">If unchecked, users already in the system will be skipped.</p>

            <button type="submit" class="btn-ucc"><x-icon name="upload" class="h-4 w-4"/> Preview Upload</button>
        </form>
    </x-ui.section>

    <x-ui.section title="Format" description="Your file should have headers in the first row.">
        <div class="overflow-x-auto">
            <table class="text-sm">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold">Column</th>
                        <th class="px-3 py-2 text-left font-semibold">Required?</th>
                        <th class="px-3 py-2 text-left font-semibold">Examples</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">School ID</td>
                        <td class="px-3 py-2">Yes</td>
                        <td class="px-3 py-2 text-slate-600">CS001, 20230456</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">First Name</td>
                        <td class="px-3 py-2">Yes</td>
                        <td class="px-3 py-2 text-slate-600">John</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Last Name</td>
                        <td class="px-3 py-2">Yes</td>
                        <td class="px-3 py-2 text-slate-600">Doe</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Email</td>
                        <td class="px-3 py-2">No</td>
                        <td class="px-3 py-2 text-slate-600">john@example.com</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Phone</td>
                        <td class="px-3 py-2">No</td>
                        <td class="px-3 py-2 text-slate-600">0501234567</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Role</td>
                        <td class="px-3 py-2">No</td>
                        <td class="px-3 py-2 text-slate-600">admin, moderator, voter</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Hall</td>
                        <td class="px-3 py-2">No</td>
                        <td class="px-3 py-2 text-slate-600">Oguaa, Vanderpuije</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-mono text-ucc-navy">Gender</td>
                        <td class="px-3 py-2">No</td>
                        <td class="px-3 py-2 text-slate-600">M/F, Male/Female</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-ui.section>
</div>
@endsection
