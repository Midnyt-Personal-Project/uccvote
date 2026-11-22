@extends('layouts.admin')

@section('title', 'My profile')
@section('eyebrow', 'Account')

@section('content')
<form method="POST" action="{{ route('profile.update') }}" class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-2">
    @csrf
    <x-ui.section title="Details">
        <div class="space-y-4">
            <div class="flex items-center gap-4">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-ucc-navy text-xl font-bold text-ucc-gold">{{ mb_substr($user->firstName, 0, 1) }}{{ mb_substr($user->lastName, 0, 1) }}</span>
                <div><p class="font-bold text-ucc-navy">{{ $user->school_id }}</p><p class="text-sm text-slate-500">{{ ucwords(str_replace('_', ' ', $user->role)) }}{{ $user->hall ? ' · '.\App\Support\Halls::name($user->hall) : '' }}</p></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label-ucc" for="firstName">First name</label><input id="firstName" name="firstName" value="{{ old('firstName', $user->firstName) }}" required class="input-ucc"></div>
                <div><label class="label-ucc" for="lastName">Last name</label><input id="lastName" name="lastName" value="{{ old('lastName', $user->lastName) }}" required class="input-ucc"></div>
            </div>
            <div><label class="label-ucc" for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="input-ucc"></div>
            <div><label class="label-ucc" for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="input-ucc"></div>
        </div>
    </x-ui.section>

    <x-ui.section title="Change password" description="At least 8 characters with letters and numbers.">
        <div class="space-y-4">
            <div><label class="label-ucc" for="current_password">Current password</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" class="input-ucc"></div>
            <div><label class="label-ucc" for="password">New password</label><input id="password" type="password" name="password" autocomplete="new-password" class="input-ucc"></div>
            <div><label class="label-ucc" for="password_confirmation">Repeat new password</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="input-ucc"></div>
        </div>
    </x-ui.section>

    <div class="lg:col-span-2 flex justify-end"><button class="btn-ucc-gold px-8">Save profile</button></div>
</form>
@endsection
