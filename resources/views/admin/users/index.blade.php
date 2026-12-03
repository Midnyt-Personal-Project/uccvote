@extends('layouts.admin')

@section('title', 'Add Users')
@section('eyebrow', 'System')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Total Users" :value="(int) $stats['total_users']" icon="users"/>
    <x-ui.stat label="Voters" :value="(int) $stats['total_voters']" icon="check" tone="blue"/>
    <x-ui.stat label="Staff" :value="(int) $stats['total_staff']" icon="briefcase" tone="gold"/>
    <x-ui.stat label="Verification Officers" :value="(int) $stats['verification_officers']" icon="shield" tone="red"/>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1fr_340px]">
    <div class="space-y-4">
        <form method="GET" class="card-ucc grid gap-3 p-4 sm:grid-cols-3 lg:grid-cols-4">
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, ID, or email..." class="input-ucc lg:col-span-2">
            <select name="role" class="input-ucc" aria-label="Role">
                <option value="">All Roles</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['role'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn-ucc">Filter</button>
        </form>

        @if ($users->isEmpty())
            <x-ui.empty title="No users found" icon="users">
                Add users using the panel on the right.
            </x-ui.empty>
        @else
            <div class="card-ucc overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">User</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="hidden px-4 py-3 md:table-cell">Password</th>
                                <th class="hidden px-4 py-3 lg:table-cell">Email</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($users as $user)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ucc-navy text-xs font-bold text-white">
                                                {{ mb_substr($user->firstName, 0, 1) }}{{ mb_substr($user->lastName, 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-ucc-navy">{{ $user->firstName }} {{ $user->lastName }}</p>
                                                <p class="font-mono text-xs text-slate-500">{{ $user->school_id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-block rounded-full bg-ucc-cream px-2.5 py-1 text-xs font-medium text-ucc-navy">
                                            {{ $roles[$user->role] ?? $user->role }}
                                        </span>
                                    </td>
                                    <td class="hidden px-4 py-3 md:table-cell">
                                        <code class="rounded bg-slate-100 px-2 py-1 text-xs font-mono text-slate-700">{{ $user->evotepassword }}</code>
                                    </td>
                                    <td class="hidden px-4 py-3 text-slate-600 lg:table-cell text-xs">{{ $user->email ?: '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($user->role === 'voter')
                                            @if ($user->action === 'verified')
                                                <span class="badge bg-green-100 text-green-700">Verified</span>
                                            @else
                                                <span class="badge bg-amber-100 text-amber-700">Unverified</span>
                                            @endif
                                        @else
                                            <span class="badge bg-slate-100 text-slate-600">Active</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            {{ $users->links() }}
        @endif
    </div>

    <div class="space-y-6">
        <x-ui.section title="Add Users" description="Create individual users or bulk import from file.">
            <div class="grid gap-2">
                <a href="{{ route('users.create') }}" class="btn-ucc w-full text-center">
                    <x-icon name="plus" class="h-4 w-4"/> Create User
                </a>
                <a href="{{ route('bulk-import.index') }}" class="btn-ucc-outline w-full text-center">
                    <x-icon name="upload" class="h-4 w-4"/> Bulk Import
                </a>
            </div>
        </x-ui.section>
    </div>
</div>
@endsection
