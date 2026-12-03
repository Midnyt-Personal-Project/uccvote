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
                <button type="button" id="createUserBtn" class="btn-ucc w-full text-center">
                    <x-icon name="plus" class="h-4 w-4"/> Create User
                </button>
                <button type="button" id="bulkImportBtn" class="btn-ucc-outline w-full text-center">
                    <x-icon name="upload" class="h-4 w-4"/> Bulk Import
                </button>
            </div>
        </x-ui.section>
    </div>
</div>

{{-- Create User Drawer --}}
<div id="createUserModal" class="fixed inset-0 z-50 hidden bg-black/50">
    <div class="fixed right-0 top-0 bottom-0 w-full max-w-md bg-white shadow-2xl overflow-y-auto transform transition-transform duration-300 ease-out translate-x-full" id="drawerPanel">
        <div class="sticky top-0 bg-white flex items-center justify-between gap-4 border-b border-slate-200 p-6">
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

{{-- Bulk Import Drawer --}}
<div id="bulkImportModal" class="fixed inset-0 z-50 hidden bg-black/50">
    <div class="fixed right-0 top-0 bottom-0 w-full max-w-md bg-white shadow-2xl overflow-y-auto transform transition-transform duration-300 ease-out translate-x-full" id="importDrawerPanel">
        <div class="sticky top-0 bg-white flex items-center justify-between gap-4 border-b border-slate-200 p-6">
            <h2 class="text-xl font-bold text-ucc-navy">Bulk Import</h2>
            <button type="button" id="closeImportBtn" class="rounded-lg p-1.5 hover:bg-slate-100">
                <x-icon name="x" class="h-6 w-6"/>
            </button>
        </div>

        <form method="POST" action="{{ route('bulk-import.preview') }}" enctype="multipart/form-data" class="space-y-4 p-6">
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
                <label class="label-ucc" for="bulkFile">Select File (CSV or Excel)</label>
                <input id="bulkFile" type="file" name="file" accept=".csv,.txt,.xlsx" required class="input-ucc">
            </div>

            <div id="bulkRoleField" class="hidden">
                <label class="label-ucc" for="bulkRole">Default Role</label>
                <select id="bulkRole" name="default_role" class="input-ucc">
                    <option value="voter" selected>Voter</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                <input type="checkbox" name="update_existing" value="1" class="h-4 w-4">
                <span class="font-medium text-ucc-navy">Update existing records</span>
            </label>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="btn-ucc flex-1"><x-icon name="upload" class="h-4 w-4"/> Preview</button>
                <button type="button" id="cancelImportBtn" class="btn-ucc-outline flex-1">Cancel</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function generatePassword() {
        return String(Math.floor(Math.random() * 100000000)).padStart(8, '0');
    }

    const modal = document.getElementById('createUserModal');
    const drawer = document.getElementById('drawerPanel');
    const openBtn = document.getElementById('createUserBtn');
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');
    const generateBtn = document.getElementById('generateBtn');
    const passwordInput = document.getElementById('evotepassword');
    const roleSelect = document.getElementById('role');
    const hallField = document.getElementById('hallField');

    openBtn.addEventListener('click', () => {
        modal.classList.remove('hidden');
        setTimeout(() => {
            drawer.classList.remove('translate-x-full');
        }, 10);
        if (!passwordInput.value) {
            passwordInput.value = generatePassword();
        }
    });

    const closeModal = () => {
        drawer.classList.add('translate-x-full');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    };

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    generateBtn.addEventListener('click', () => {
        passwordInput.value = generatePassword();
    });

    roleSelect.addEventListener('change', () => {
        hallField.classList.toggle('hidden', roleSelect.value !== 'verification_officer');
    });

    if (!passwordInput.value) {
        passwordInput.value = generatePassword();
    }
    roleSelect?.dispatchEvent(new Event('change'));

    // Bulk import drawer
    const bulkModal = document.getElementById('bulkImportModal');
    const importDrawer = document.getElementById('importDrawerPanel');
    const bulkOpenBtn = document.getElementById('bulkImportBtn');
    const bulkCloseBtn = document.getElementById('closeImportBtn');
    const bulkCancelBtn = document.getElementById('cancelImportBtn');
    const bulkTypeRadios = document.querySelectorAll('input[name="type"]');
    const bulkRoleField = document.getElementById('bulkRoleField');

    bulkOpenBtn.addEventListener('click', () => {
        bulkModal.classList.remove('hidden');
        setTimeout(() => {
            importDrawer.classList.remove('translate-x-full');
        }, 10);
    });

    const closeBulkModal = () => {
        importDrawer.classList.add('translate-x-full');
        setTimeout(() => {
            bulkModal.classList.add('hidden');
        }, 300);
    };

    bulkCloseBtn.addEventListener('click', closeBulkModal);
    bulkCancelBtn.addEventListener('click', closeBulkModal);

    bulkModal.addEventListener('click', (e) => {
        if (e.target === bulkModal) closeBulkModal();
    });

    bulkTypeRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            bulkRoleField.classList.toggle('hidden', document.querySelector('input[name="type"]:checked').value !== 'users');
        });
    });
</script>
@endpush
