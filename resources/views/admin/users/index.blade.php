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

        <form id="bulkImportForm" enctype="multipart/form-data" class="space-y-4 p-6">
            @csrf

            <input type="hidden" name="type" value="voters">

            <div id="uploadSection">
                <div>
                    <label class="label-ucc" for="bulkFile">Select File (CSV or Excel)</label>
                    <input id="bulkFile" type="file" name="file" accept=".csv,.txt,.xlsx" required class="input-ucc">
                </div>

                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <input type="checkbox" name="update_existing" value="1" class="h-4 w-4">
                    <span class="font-medium text-ucc-navy">Update existing records</span>
                </label>

                <div class="flex gap-2 pt-2">
                    <button type="button" id="previewBtn" class="btn-ucc flex-1"><x-icon name="upload" class="h-4 w-4"/> Preview</button>
                    <button type="button" id="cancelImportBtn" class="btn-ucc-outline flex-1">Cancel</button>
                </div>
            </div>

            <div id="previewSection" class="hidden">
                <div id="successMessage" class="hidden mb-4 rounded-lg bg-green-50 border border-green-200 p-4">
                    <p class="font-semibold text-green-700">✓ Import completed successfully!</p>
                    <p id="successDetails" class="text-sm text-green-600 mt-1"></p>
                </div>

                <div id="errorMessage" class="hidden mb-4 rounded-lg bg-red-50 border border-red-200 p-4">
                    <p class="font-semibold text-red-700">✗ Import failed</p>
                    <p id="errorDetails" class="text-sm text-red-600 mt-1"></p>
                </div>

                <div id="warningMessage" class="hidden mb-4 rounded-lg bg-amber-50 border border-amber-200 p-4">
                    <p class="font-semibold text-amber-700">⚠ Some rows will be rejected</p>
                    <p class="text-sm text-amber-600 mt-1">Review errors below before confirming</p>
                </div>

                <div id="statsSection" class="hidden space-y-2 pb-4 border-b border-slate-200">
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="rounded bg-green-50 p-2"><span class="font-semibold text-green-700" id="countCreate">0</span> <span class="text-green-600">New</span></div>
                        <div class="rounded bg-blue-50 p-2"><span class="font-semibold text-blue-700" id="countUpdate">0</span> <span class="text-blue-600">Updates</span></div>
                        <div class="rounded bg-amber-50 p-2"><span class="font-semibold text-amber-700" id="countSkip">0</span> <span class="text-amber-600">Skipped</span></div>
                        <div class="rounded bg-red-50 p-2"><span class="font-semibold text-red-700" id="countError">0</span> <span class="text-red-600">Rejected</span></div>
                    </div>
                </div>

                <div id="previewTableContainer" class="mt-4 max-h-96 overflow-y-auto border border-slate-200 rounded">
                    <!-- Preview table will be inserted here -->
                </div>

                <div class="flex gap-2 pt-4" id="previewActions">
                    <button type="button" id="confirmBtn" class="btn-ucc flex-1"><x-icon name="check" class="h-4 w-4"/> Confirm Import</button>
                    <button type="button" id="backBtn" class="btn-ucc-outline flex-1">Back</button>
                </div>

                <button type="button" id="closeSuccessBtn" class="hidden w-full mt-4 btn-ucc">Close</button>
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
    const bulkForm = document.getElementById('bulkImportForm');
    const uploadSection = document.getElementById('uploadSection');
    const previewSection = document.getElementById('previewSection');
    const previewBtn = document.getElementById('previewBtn');
    const confirmBtn = document.getElementById('confirmBtn');
    const backBtn = document.getElementById('backBtn');

    bulkOpenBtn.addEventListener('click', () => {
        bulkModal.classList.remove('hidden');
        setTimeout(() => {
            importDrawer.classList.remove('translate-x-full');
        }, 10);
        resetBulkForm();
    });

    const closeBulkModal = () => {
        importDrawer.classList.add('translate-x-full');
        setTimeout(() => {
            bulkModal.classList.add('hidden');
        }, 300);
    };

    const resetBulkForm = () => {
        uploadSection.classList.remove('hidden');
        previewSection.classList.add('hidden');
        document.getElementById('statsSection').classList.add('hidden');
        document.getElementById('errorMessage').classList.add('hidden');
        document.getElementById('warningMessage').classList.add('hidden');
        document.getElementById('successMessage').classList.add('hidden');
        document.getElementById('previewActions').classList.remove('hidden');
        document.getElementById('closeSuccessBtn').classList.add('hidden');
        bulkForm.reset();
    };

    bulkCloseBtn.addEventListener('click', closeBulkModal);
    bulkCancelBtn.addEventListener('click', closeBulkModal);

    bulkModal.addEventListener('click', (e) => {
        if (e.target === bulkModal) closeBulkModal();
    });

    // Preview functionality
    previewBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        const fileInput = document.getElementById('bulkFile');
        if (!fileInput.files.length) {
            alert('Please select a file');
            return;
        }

        const formData = new FormData(bulkForm);
        previewBtn.disabled = true;
        previewBtn.textContent = 'Loading...';

        try {
            const response = await fetch('{{ route("bulk-import.preview") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });

            if (!response.ok) {
                const html = await response.text();
                // Extract all error messages from the response
                const errors = [];
                const errorRegex = /<span class="text-sm text-red-600">(.*?)<\/span>/g;
                let match;
                while ((match = errorRegex.exec(html)) !== null) {
                    errors.push(match[1]);
                }

                const errorMsg = errors.length > 0 ? errors.join(' ') : 'Invalid file or missing required columns (School ID, First Name, Last Name required)';
                document.getElementById('errorDetails').textContent = errorMsg;
                document.getElementById('errorMessage').classList.remove('hidden');
                document.getElementById('statsSection').classList.add('hidden');
                uploadSection.classList.add('hidden');
                previewSection.classList.remove('hidden');
                return;
            }

            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            // Extract counts from the preview page
            const countCreate = parseInt(doc.querySelector('[id="countCreate"]')?.textContent || '0');
            const countUpdate = parseInt(doc.querySelector('[id="countUpdate"]')?.textContent || '0');
            const countSkip = parseInt(doc.querySelector('[id="countSkip"]')?.textContent || '0');
            const countError = parseInt(doc.querySelector('[id="countError"]')?.textContent || '0');

            document.getElementById('countCreate').textContent = countCreate;
            document.getElementById('countUpdate').textContent = countUpdate;
            document.getElementById('countSkip').textContent = countSkip;
            document.getElementById('countError').textContent = countError;

            // Show stats now that preview loaded successfully
            document.getElementById('statsSection').classList.remove('hidden');

            // Show warning if there are errors
            if (countError > 0) {
                document.getElementById('warningMessage').classList.remove('hidden');
            } else {
                document.getElementById('warningMessage').classList.add('hidden');
            }

            // Build preview table
            const rows = doc.querySelectorAll('.searchable');
            const tableHtml = `<table class="w-full text-xs"><thead class="bg-slate-50 sticky top-0"><tr><th class="px-2 py-2 text-left">Name/ID</th><th class="px-2 py-2 text-left">Result</th></tr></thead><tbody class="divide-y divide-slate-100">${Array.from(rows).map(row => {
                const cells = row.querySelectorAll('td');
                const name = cells[1]?.textContent || '';
                const result = cells[4]?.textContent || '';
                return `<tr class="hover:bg-slate-50"><td class="px-2 py-2 text-xs">${name}</td><td class="px-2 py-2"><span class="text-xs">${result}</span></td></tr>`;
            }).join('')}</tbody></table>`;

            document.getElementById('previewTableContainer').innerHTML = tableHtml;
            document.getElementById('errorMessage').classList.add('hidden');

            uploadSection.classList.add('hidden');
            previewSection.classList.remove('hidden');
        } catch (error) {
            document.getElementById('errorDetails').textContent = 'Error loading preview: ' + (error.message || 'Unknown error. Please check your file and try again.');
            document.getElementById('errorMessage').classList.remove('hidden');
            document.getElementById('statsSection').classList.add('hidden');
            uploadSection.classList.add('hidden');
            previewSection.classList.remove('hidden');
        } finally {
            previewBtn.disabled = false;
            previewBtn.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg> Preview';
        }
    });

    confirmBtn.addEventListener('click', async (e) => {
        e.preventDefault();
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Importing...';

        try {
            const response = await fetch('{{ route("bulk-import.store") }}', {
                method: 'POST',
                body: new FormData(bulkForm),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });

            const redirectUrl = response.url || '{{ route("users.index") }}';

            // Check if redirect happened
            if (response.redirected || response.status === 200 || response.status === 302) {
                const countCreate = parseInt(document.getElementById('countCreate').textContent);
                const countUpdate = parseInt(document.getElementById('countUpdate').textContent);
                const countError = parseInt(document.getElementById('countError').textContent);

                let summary = '';
                if (countCreate > 0) summary += `${countCreate} new voter${countCreate !== 1 ? 's' : ''}`;
                if (countUpdate > 0) summary += (summary ? ', ' : '') + `${countUpdate} updated`;
                if (countError > 0) summary += (summary ? ', ' : '') + `${countError} rejected`;

                document.getElementById('successDetails').textContent = summary ? 'Upload complete: ' + summary + '.' : 'Upload complete!';
                document.getElementById('successMessage').classList.remove('hidden');
                document.getElementById('previewActions').classList.add('hidden');
                document.getElementById('closeSuccessBtn').classList.remove('hidden');

                document.getElementById('closeSuccessBtn').onclick = () => {
                    closeBulkModal();
                    window.location.href = redirectUrl;
                };
            } else {
                document.getElementById('errorDetails').textContent = 'Import request failed';
                document.getElementById('errorMessage').classList.remove('hidden');
            }
        } catch (error) {
            document.getElementById('errorDetails').textContent = 'Error: ' + error.message;
            document.getElementById('errorMessage').classList.remove('hidden');
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Confirm Import';
        }
    });

    backBtn.addEventListener('click', resetBulkForm);
</script>
@endpush
