@extends('layouts.ucc')

@section('title', 'Voter Login')

@section('content')
<div class="mx-auto grid max-w-5xl items-center gap-10 md:grid-cols-2">
    <div class="hidden md:block">
        <span class="badge-scheduled mb-4">Students &amp; Staff</span>
        <h1 class="text-4xl font-extrabold leading-tight text-ucc-navy">Your vote,<br>your voice.</h1>
        <p class="mt-4 text-slate-600">Log in with your index / staff number and the e-voting password sent to you by SMS or email. You will see every election you are eligible for, and you can vote in each one.</p>
        <ul class="mt-6 space-y-3 text-sm text-slate-700">
            <li class="flex gap-3"><span class="mt-1 h-2 w-2 flex-none rounded-full bg-ucc-gold"></span>Verify first using the link in your SMS/email or with Google.</li>
            <li class="flex gap-3"><span class="mt-1 h-2 w-2 flex-none rounded-full bg-ucc-red"></span>Choose one candidate per portfolio, or skip it.</li>
            <li class="flex gap-3"><span class="mt-1 h-2 w-2 flex-none rounded-full bg-ucc-blue"></span>Your ballot is final once submitted.</li>
        </ul>
    </div>

    <div class="card-ucc overflow-hidden">
        <div class="bg-ucc-navy px-6 py-5 text-white">
            <h2 class="text-xl font-bold">Voter login</h2>
            <p class="text-sm text-ucc-gold-light">University of Cape Coast e-Voting</p>
        </div>
        <form id="loginForm" action="{{ route('loginVoter') }}" method="POST" class="space-y-5 p-6" autocomplete="off">
            @csrf
            <div>
                <label for="school_id" class="label-ucc">Index / Staff number</label>
                <input id="school_id" name="school_id" type="text" value="{{ old('school_id') }}" required autofocus
                       class="input-ucc uppercase" placeholder="e.g. PS/ITC/21/0001" autocapitalize="characters">
            </div>
            <div>
                <label for="password" class="label-ucc">E-voting password</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required class="input-ucc pr-14" placeholder="Password from SMS / email">
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 px-3 text-sm font-semibold text-ucc-navy" aria-label="Show password">Show</button>
                </div>
            </div>
            <button type="submit" id="loginBtn" class="btn-ucc w-full py-3">
                <span>Log in to vote</span>
            </button>
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <a href="{{ route('/google-verification') }}" class="font-semibold text-ucc-blue hover:underline">Not verified? Verify with Google</a>
                <a href="{{ route('/candidate') }}" class="text-slate-500 hover:text-ucc-navy">Candidate login</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.textContent = show ? 'Hide' : 'Show';
    });
    document.getElementById('loginForm').addEventListener('submit', function () {
        const btn = document.getElementById('loginBtn');
        btn.disabled = true;
        btn.querySelector('span').textContent = 'Checking…';
    });
</script>
@endpush
