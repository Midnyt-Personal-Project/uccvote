@extends('layouts.admin')

@section('title', 'Create User')
@section('eyebrow', 'Users')

@section('content')
<div class="max-w-2xl">
    <x-ui.section title="Create New User" description="Add a new user account to the system.">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label-ucc" for="firstName">First Name</label>
                    <input id="firstName" type="text" name="firstName" value="{{ old('firstName') }}" required class="input-ucc">
                    @error('firstName')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label class="label-ucc" for="lastName">Last Name</label>
                    <input id="lastName" type="text" name="lastName" value="{{ old('lastName') }}" required class="input-ucc">
                    @error('lastName')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>
            </div>

            <div>
                <label class="label-ucc" for="school_id">School / Index Number</label>
                <input id="school_id" type="text" name="school_id" value="{{ old('school_id') }}" required class="input-ucc uppercase">
                @error('school_id')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </div>

            <div>
                <label class="label-ucc" for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="input-ucc">
                @error('email')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </div>

            <div>
                <label class="label-ucc" for="phone">Phone Number</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="input-ucc">
                @error('phone')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="label-ucc" for="role">Role</label>
                    <select id="role" name="role" required class="input-ucc">
                        <option value="">Select a role</option>
                        <option value="voter" @selected(old('role') === 'voter')>Voter</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                        <option value="moderator" @selected(old('role') === 'moderator')>Moderator</option>
                        <option value="verification_officer" @selected(old('role') === 'verification_officer')>Verification Officer</option>
                    </select>
                    @error('role')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>

                <div>
                    <label class="label-ucc" for="gender">Gender</label>
                    <select id="gender" name="gender" class="input-ucc">
                        <option value="">Select gender</option>
                        <option value="male" @selected(old('gender') === 'male')>Male</option>
                        <option value="female" @selected(old('gender') === 'female')>Female</option>
                    </select>
                    @error('gender')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
                </div>
            </div>

            <div id="hallField" class="hidden">
                <label class="label-ucc" for="hall">Hall (Verification Officers)</label>
                <select id="hall" name="hall" class="input-ucc">
                    <option value="">—</option>
                    @foreach ($halls as $code => $name)
                        <option value="{{ $code }}" @selected(old('hall') === $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('hall')<span class="text-sm text-red-600">{{ $message }}</span>@enderror
            </div>

            <div class="flex gap-3">
                <button type="submit" class="btn-ucc"><x-icon name="plus" class="h-4 w-4"/> Create User</button>
                <a href="{{ route('users.index') }}" class="btn-ucc-outline">Cancel</a>
            </div>
        </form>
    </x-ui.section>
</div>
@endsection

@push('scripts')
<script>
    const role = document.getElementById('role');
    const hallField = document.getElementById('hallField');

    const syncHall = () => {
        hallField.classList.toggle('hidden', role.value !== 'verification_officer');
    };

    role.addEventListener('change', syncHall);
    syncHall();
</script>
@endpush
