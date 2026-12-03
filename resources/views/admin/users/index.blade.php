@extends('layouts.admin')

@section('title', 'Users & Bulk Import')
@section('eyebrow', 'System')

@section('content')
<div class="space-y-6">
    {{-- Statistics --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase">Total Users</p>
            <p class="mt-1 text-3xl font-bold text-ucc-navy">{{ $stats['total_users'] }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase">Voters</p>
            <p class="mt-1 text-3xl font-bold text-green-600">{{ $stats['total_voters'] }}</p>
            <p class="mt-2 text-xs text-slate-500">
                <span class="font-semibold text-emerald-600">{{ $stats['verified_voters'] }}</span> verified
            </p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase">Staff</p>
            <p class="mt-1 text-3xl font-bold text-purple-600">{{ $stats['total_staff'] }}</p>
            <p class="mt-2 space-y-1 text-xs text-slate-500">
                <div><span class="font-medium">{{ $stats['admins'] }}</span> admins</div>
                <div><span class="font-medium">{{ $stats['moderators'] }}</span> moderators</div>
            </p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="text-xs font-semibold text-slate-500 uppercase">Verification</p>
            <p class="mt-1 text-3xl font-bold text-blue-600">{{ $stats['verification_officers'] }}</p>
            <p class="mt-2 text-xs text-slate-500">officers assigned</p>
        </div>
    </div>

    {{-- Full-width content with tabs --}}
    <div class="space-y-6">
        <div class="card-ucc overflow-hidden">
            {{-- Tab Navigation --}}
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 overflow-x-auto bg-slate-50">
                <div class="flex gap-0">
                    <button type="button" class="tab-btn active px-4 py-3 font-semibold text-sm text-ucc-navy border-b-2 border-ucc-navy whitespace-nowrap" data-tab="import">
                        <x-icon name="upload" class="inline h-4 w-4 mr-2"/> Bulk Import
                    </button>
                    <button type="button" class="tab-btn px-4 py-3 font-semibold text-sm text-slate-600 border-b-2 border-transparent whitespace-nowrap hover:text-ucc-navy" data-tab="list">
                        <x-icon name="users" class="inline h-4 w-4 mr-2"/> Users List
                    </button>
                </div>
                <button type="button" id="createUserBtn" class="mr-4 btn-ucc px-3 py-1.5 text-sm hidden" data-tab-required="list">
                    <x-icon name="plus" class="h-4 w-4"/> Create
                </button>
            </div>

                {{-- Bulk Import Tab --}}
                <div id="import-tab" class="tab-content block p-6">
                    <form method="POST" action="{{ route('bulk-import.preview') }}" enctype="multipart/form-data" class="space-y-4" id="bulkForm">
                        @csrf

                        <div>
                            <label class="label-ucc">Import Type</label>
                            <div class="mt-2 flex gap-2">
                                <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border-2 border-slate-200 p-3 transition hover:border-ucc-navy hover:bg-slate-50">
                                    <input type="radio" name="type" value="voters" class="h-4 w-4" checked>
                                    <span class="font-medium text-ucc-navy">Voters</span>
                                </label>
                                <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border-2 border-slate-200 p-3 transition hover:border-ucc-navy hover:bg-slate-50">
                                    <input type="radio" name="type" value="users" class="h-4 w-4">
                                    <span class="font-medium text-ucc-navy">Users</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="label-ucc" for="file">Select File (CSV or Excel)</label>
                            <input id="file" type="file" name="file" accept=".csv,.txt,.xlsx" required class="input-ucc">
                            @error('file')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                        </div>

                        <div id="bulkRoleField" class="hidden">
                            <label class="label-ucc" for="bulkRole">Default Role</label>
                            <select id="bulkRole" name="default_role" class="input-ucc">
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected($value === 'voter')>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <input type="checkbox" name="update_existing" value="1" class="h-4 w-4">
                            <span class="font-medium text-ucc-navy">Update existing records</span>
                        </label>

                        <div class="flex gap-2">
                            <button type="submit" class="btn-ucc"><x-icon name="upload" class="h-4 w-4"/> Preview Import</button>
                            <div id="bulkLoading" class="hidden flex items-center gap-2 px-4 py-2 rounded-lg bg-slate-100">
                                <div class="h-4 w-4 animate-spin rounded-full border-2 border-ucc-navy border-t-transparent"></div>
                                <span class="text-sm font-medium text-ucc-navy">Reading...</span>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Users List Tab --}}
                <div id="list-tab" class="tab-content hidden p-6">
                    {{-- Search & Filter --}}
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1">
                            <label class="label-ucc text-sm" for="searchInput">Search</label>
                            <input id="searchInput" type="text" placeholder="Name, ID, or email..." class="input-ucc w-full">
                        </div>
                        <select id="roleFilter" class="input-ucc">
                            <option value="">All Roles</option>
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Table --}}
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-ucc-navy">Name</th>
                                    <th class="hidden px-4 py-3 text-left font-semibold text-ucc-navy sm:table-cell">School ID</th>
                                    <th class="hidden px-4 py-3 text-left font-semibold text-ucc-navy md:table-cell">Email</th>
                                    <th class="px-4 py-3 text-left font-semibold text-ucc-navy">Role</th>
                                    <th class="hidden px-4 py-3 text-left font-semibold text-ucc-navy lg:table-cell">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100" id="userTable">
                                @forelse ($users as $user)
                                    <tr class="hover:bg-slate-50 user-row" data-name="{{ $user->firstName }} {{ $user->lastName }}" data-id="{{ $user->school_id }}" data-email="{{ $user->email ?? '' }}" data-role="{{ $user->role }}">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-2">
                                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ucc-navy text-xs font-bold text-ucc-gold">{{ mb_substr($user->firstName, 0, 1) }}{{ mb_substr($user->lastName, 0, 1) }}</span>
                                                <span class="font-medium text-ucc-navy">{{ $user->firstName }} {{ $user->lastName }}</span>
                                            </div>
                                        </td>
                                        <td class="hidden px-4 py-3 text-slate-600 sm:table-cell font-mono text-xs">{{ $user->school_id }}</td>
                                        <td class="hidden px-4 py-3 text-slate-600 md:table-cell text-xs">{{ $user->email ?? '—' }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-block rounded-full bg-ucc-cream px-2.5 py-1 text-xs font-medium text-ucc-navy">
                                                {{ $roles[$user->role] ?? $user->role }}
                                            </span>
                                        </td>
                                        <td class="hidden px-4 py-3 text-xs lg:table-cell">
                                            @if ($user->role === 'voter')
                                                @if ($user->action === 'verified')
                                                    <span class="inline-block rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700">Verified</span>
                                                @else
                                                    <span class="inline-block rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-700">Unverified</span>
                                                @endif
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="mt-4 flex items-center justify-between gap-4 text-sm">
                        <span class="text-slate-600">
                            Showing <span class="font-semibold">{{ ($users->currentPage() - 1) * $users->perPage() + 1 }}</span> to
                            <span class="font-semibold">{{ min($users->currentPage() * $users->perPage(), $stats['total_users']) }}</span>
                            of <span class="font-semibold">{{ $stats['total_users'] }}</span> users
                        </span>
                        @if ($users->hasPages())
                            <div class="flex gap-2">
                                @if ($users->onFirstPage())
                                    <button disabled class="px-3 py-1 rounded border border-slate-200 text-slate-400 cursor-not-allowed">← Prev</button>
                                @else
                                    <a href="{{ $users->previousPageUrl() }}" class="px-3 py-1 rounded border border-ucc-navy text-ucc-navy hover:bg-ucc-cream">← Prev</a>
                                @endif

                                @foreach ($users->getUrlRange(1, $users->lastPage()) as $page => $url)
                                    @if ($page == $users->currentPage())
                                        <button disabled class="px-3 py-1 rounded bg-ucc-navy text-white font-medium">{{ $page }}</button>
                                    @else
                                        <a href="{{ $url }}" class="px-3 py-1 rounded border border-slate-200 text-slate-700 hover:border-ucc-navy hover:text-ucc-navy">{{ $page }}</a>
                                    @endif
                                @endforeach

                                @if ($users->hasMorePages())
                                    <a href="{{ $users->nextPageUrl() }}" class="px-3 py-1 rounded border border-ucc-navy text-ucc-navy hover:bg-ucc-cream">Next →</a>
                                @else
                                    <button disabled class="px-3 py-1 rounded border border-slate-200 text-slate-400 cursor-not-allowed">Next →</button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Create User Modal --}}
    <div id="createUserModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="card-ucc w-full max-w-md max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 p-6">
                <h2 class="text-xl font-bold text-ucc-navy">Create user</h2>
                <button type="button" id="closeModalBtn" class="rounded-lg p-1.5 hover:bg-slate-100">
                    <x-icon name="x" class="h-6 w-6"/>
                </button>
            </div>

            <form method="POST" action="{{ route('users.store') }}" class="space-y-4 p-6" id="createUserForm">
                @csrf

                <div>
                    <label class="label-ucc" for="firstName">First Name *</label>
                    <input id="firstName" name="firstName" value="{{ old('firstName') }}" required class="input-ucc">
                    @error('firstName')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="lastName">Last Name *</label>
                    <input id="lastName" name="lastName" value="{{ old('lastName') }}" required class="input-ucc">
                    @error('lastName')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="school_id">School ID *</label>
                    <input id="school_id" type="text" name="school_id" value="{{ old('school_id') }}" required class="input-ucc uppercase">
                    @error('school_id')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="input-ucc">
                    @error('email')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="phone">Phone</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="input-ucc">
                    @error('phone')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="role">Role *</label>
                    <select id="role" name="role" required class="input-ucc">
                        <option value="">Select role</option>
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected(old('role') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="gender">Gender</label>
                    <select id="gender" name="gender" class="input-ucc">
                        <option value="">Select</option>
                        <option value="male" @selected(old('gender') === 'male')>Male</option>
                        <option value="female" @selected(old('gender') === 'female')>Female</option>
                    </select>
                </div>

                <div id="hallField" class="hidden">
                    <label class="label-ucc" for="hall">Hall</label>
                    <select id="hall" name="hall" class="input-ucc">
                        <option value="">—</option>
                        @foreach ($halls as $code => $name)
                            <option value="{{ $code }}" @selected(old('hall') === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label-ucc text-sm">evotepassword *</label>
                    <div class="flex gap-2">
                        <input id="evotepassword" type="text" name="evotepassword" value="{{ old('evotepassword') }}" required readonly class="input-ucc bg-slate-100 flex-1 font-mono text-lg tracking-widest">
                        <button type="button" id="generateBtn" class="btn-ucc-outline flex-none px-3" title="Generate new password">
                            <x-icon name="refresh" class="h-4 w-4"/>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Auto-generated 8-digit number, hashed on submit.</p>
                    @error('evotepassword')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-ucc flex-1"><x-icon name="plus" class="h-4 w-4"/> Create user</button>
                    <button type="button" id="cancelModalBtn" class="btn-ucc-outline flex-1">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Generate random 8-digit password
    function generatePassword() {
        const randomNum = String(Math.floor(Math.random() * 100000000)).padStart(8, '0');
        return randomNum;
    }

    // Tab Switching
    const createUserBtn = document.getElementById('createUserBtn');
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tabName = btn.dataset.tab;

            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('border-ucc-navy', 'text-ucc-navy');
                b.classList.add('border-transparent', 'text-slate-600');
            });

            // Show selected tab
            document.getElementById(tabName + '-tab').classList.remove('hidden');
            btn.classList.remove('border-transparent', 'text-slate-600');
            btn.classList.add('border-ucc-navy', 'text-ucc-navy');

            // Show/hide create button based on tab
            if (tabName === 'list') {
                createUserBtn.classList.remove('hidden');
            } else {
                createUserBtn.classList.add('hidden');
            }
        });
    });

    // Role field visibility
    const roleSelect = document.getElementById('role');
    const hallField = document.getElementById('hallField');

    roleSelect.addEventListener('change', () => {
        hallField.classList.toggle('hidden', roleSelect.value !== 'verification_officer');
    });

    // Generate evotepassword
    const generateBtn = document.getElementById('generateBtn');
    const evotePasswordInput = document.getElementById('evotepassword');

    generateBtn.addEventListener('click', () => {
        evotePasswordInput.value = generatePassword();
    });

    // Auto-generate password when form loads
    if (!evotePasswordInput.value) {
        evotePasswordInput.value = generatePassword();
    }

    // Bulk import role field
    const bulkTypeRadios = document.querySelectorAll('input[name="type"]');
    const bulkRoleField = document.getElementById('bulkRoleField');

    bulkTypeRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            bulkRoleField.classList.toggle('hidden', document.querySelector('input[name="type"]:checked').value !== 'users');
        });
    });

    // Bulk import loading
    document.getElementById('bulkForm').addEventListener('submit', () => {
        document.querySelector('#bulkForm button[type="submit"]').classList.add('hidden');
        document.getElementById('bulkLoading').classList.remove('hidden');
    });

    // User search & filter (client-side, works on current page)
    const searchInput = document.getElementById('searchInput');
    const roleFilter = document.getElementById('roleFilter');
    const userRows = document.querySelectorAll('.user-row');

    if (searchInput && userRows.length > 0) {
        function filterUsers() {
            const term = searchInput.value.toLowerCase();
            const selectedRole = roleFilter.value;
            let visibleCount = 0;

            userRows.forEach(row => {
                const name = row.dataset.name.toLowerCase();
                const id = row.dataset.id.toLowerCase();
                const email = row.dataset.email.toLowerCase();
                const role = row.dataset.role;

                const matchesSearch = name.includes(term) || id.includes(term) || email.includes(term);
                const matchesRole = !selectedRole || role === selectedRole;
                const show = matchesSearch && matchesRole;

                row.classList.toggle('hidden', !show);
                if (show) visibleCount++;
            });
        }

        searchInput.addEventListener('input', filterUsers);
        roleFilter.addEventListener('change', filterUsers);
    }

    // Modal Controls
    const modal = document.getElementById('createUserModal');
    const openModalBtn = document.getElementById('createUserBtn');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const cancelModalBtn = document.getElementById('cancelModalBtn');

    openModalBtn.addEventListener('click', () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    });

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    closeModalBtn.addEventListener('click', closeModal);
    cancelModalBtn.addEventListener('click', closeModal);

    // Close modal when clicking outside
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    // Initialize
    roleSelect?.dispatchEvent(new Event('change'));
    bulkTypeRadios[0]?.dispatchEvent(new Event('change'));
</script>
@endpush
