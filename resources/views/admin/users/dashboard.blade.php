@extends('layouts.admin')

@section('title', 'Users & Bulk Import')
@section('eyebrow', 'System')

@section('content')
<div class="grid gap-6 grid-cols-1 lg:grid-cols-[360px_1fr]">
    {{-- Left Column: Forms --}}
    <div class="space-y-6">
        {{-- Add Single User --}}
        <x-ui.section title="Add User" description="Create one user account.">
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4" id="userForm">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-ucc" for="firstName">First name</label>
                        <input id="firstName" name="firstName" value="{{ old('firstName') }}" required class="input-ucc">
                    </div>
                    <div>
                        <label class="label-ucc" for="lastName">Last name</label>
                        <input id="lastName" name="lastName" value="{{ old('lastName') }}" required class="input-ucc">
                    </div>
                </div>
                <div>
                    <label class="label-ucc" for="school_id">School ID</label>
                    <input id="school_id" type="text" name="school_id" value="{{ old('school_id') }}" required class="input-ucc uppercase">
                </div>
                <div>
                    <label class="label-ucc" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="input-ucc">
                </div>
                <div>
                    <label class="label-ucc" for="phone">Phone</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="input-ucc">
                </div>
                <div>
                    <label class="label-ucc" for="role">Role</label>
                    <select id="role" name="role" required class="input-ucc">
                        <option value="">Select role</option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="hallField" class="hidden">
                    <label class="label-ucc" for="hall">Hall (verification officers)</label>
                    <select id="hall" name="hall" class="input-ucc">
                        <option value="">—</option>
                        @foreach ($halls as $code => $name)
                            <option value="{{ $code }}" @selected(old('hall') === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label-ucc" for="gender">Gender</label>
                    <select id="gender" name="gender" class="input-ucc">
                        <option value="">Select</option>
                        <option value="male" @selected(old('gender') === 'male')>Male</option>
                        <option value="female" @selected(old('gender') === 'female')>Female</option>
                    </select>
                </div>
                <button class="btn-ucc w-full"><x-icon name="plus" class="h-4 w-4"/> Create</button>
            </form>
        </x-ui.section>

        {{-- Bulk Import --}}
        <x-ui.section title="Bulk Import" description="Upload CSV or Excel file.">
            <form method="POST" action="{{ route('bulk-import.preview') }}" enctype="multipart/form-data" class="space-y-4" id="bulkForm">
                @csrf

                <div>
                    <label class="label-ucc">Type</label>
                    <select name="type" required class="input-ucc" id="bulkType">
                        <option value="voters">Voters</option>
                        <option value="users">Users/Staff</option>
                    </select>
                </div>

                <div>
                    <label class="label-ucc" for="file">File</label>
                    <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required class="input-ucc">
                </div>

                <div id="bulkRoleField" class="hidden">
                    <label class="label-ucc" for="bulkRole">Default role</label>
                    <select id="bulkRole" name="default_role" class="input-ucc">
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected($value === 'voter')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2">
                    <input type="checkbox" name="update_existing" value="1" class="h-4 w-4">
                    <span class="text-sm font-medium">Update existing</span>
                </label>

                <button type="submit" class="btn-ucc w-full" id="bulkSubmit">
                    <x-icon name="upload" class="h-4 w-4"/> Preview
                </button>
            </form>
        </x-ui.section>
    </div>

    {{-- Right Column: List --}}
    <div class="space-y-6">
        {{-- Statistics --}}
        <div class="grid gap-3 grid-cols-2 sm:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white p-3">
                <p class="text-xs text-slate-500">Total Users</p>
                <p class="text-2xl font-bold text-ucc-navy">{{ $stats['total_users'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3">
                <p class="text-xs text-slate-500">Voters</p>
                <p class="text-2xl font-bold text-green-600">{{ $stats['total_voters'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3">
                <p class="text-xs text-slate-500">Staff</p>
                <p class="text-2xl font-bold text-purple-600">{{ $stats['total_staff'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3">
                <p class="text-xs text-slate-500">Verified</p>
                <p class="text-2xl font-bold text-emerald-600">{{ $stats['verified_voters'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3">
                <p class="text-xs text-slate-500">Unverified</p>
                <p class="text-2xl font-bold text-amber-600">{{ $stats['unverified_voters'] }}</p>
            </div>
        </div>

        {{-- Users List by Role --}}
        @if($usersByRole->isNotEmpty())
            @foreach ($usersByRole as $role => $users)
                <x-ui.section title="{{ $roleLabels[$role] }} ({{ $users->count() }})">
                    <div class="space-y-2">
                        <input type="text" placeholder="Search..." class="input-ucc w-full user-search" data-role="{{ $role }}">
                    </div>

                    <ul class="divide-y divide-slate-100 mt-3">
                        @foreach ($users as $user)
                            <li class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center user-item" data-role="{{ $role }}" data-name="{{ $user->firstName }} {{ $user->lastName }}" data-id="{{ $user->school_id }}">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-ucc-navy text-sm font-bold text-ucc-gold">{{ mb_substr($user->firstName, 0, 1) }}{{ mb_substr($user->lastName, 0, 1) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-ucc-navy">{{ $user->firstName }} {{ $user->lastName }}
                                            @if($user->id === auth()->id())<span class="badge bg-ucc-cream text-ucc-navy">You</span>@endif
                                        </p>
                                        <p class="truncate text-xs text-slate-500">{{ $user->school_id }}{{ $user->hall ? ' · '.\App\Support\Halls::name($user->hall) : '' }}{{ $user->email ? ' · '.$user->email : '' }}</p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.section>
            @endforeach
        @else
            <x-ui.section title="No users">
                <p class="text-slate-500">No users in the system yet.</p>
            </x-ui.section>
        @endif
    </div>
</div>

@push('scripts')
<script>
    // Single user form - show hall for verification officers
    const roleSelect = document.getElementById('role');
    const hallField = document.getElementById('hallField');

    const syncHall = () => {
        hallField.classList.toggle('hidden', roleSelect.value !== 'verification_officer');
    };

    roleSelect.addEventListener('change', syncHall);
    syncHall();

    // Bulk import - show role field for users
    const bulkType = document.getElementById('bulkType');
    const bulkRoleField = document.getElementById('bulkRoleField');

    const syncBulkRole = () => {
        bulkRoleField.classList.toggle('hidden', bulkType.value !== 'users');
    };

    bulkType.addEventListener('change', syncBulkRole);
    syncBulkRole();

    // User search per role section
    document.querySelectorAll('.user-search').forEach(input => {
        input.addEventListener('input', (e) => {
            const role = e.target.dataset.role;
            const term = e.target.value.toLowerCase();
            const items = document.querySelectorAll('.user-item[data-role="' + role + '"]');

            items.forEach(item => {
                const name = item.dataset.name.toLowerCase();
                const id = item.dataset.id.toLowerCase();
                const match = name.includes(term) || id.includes(term);
                item.classList.toggle('hidden', !match);
            });
        });
    });
</script>
@endpush
