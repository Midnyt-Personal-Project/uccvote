@extends('layouts.ucc')

@section('title', 'Candidate Login')

@section('content')
<div class="mx-auto grid max-w-5xl items-center gap-10 md:grid-cols-2">
    <div class="relative hidden overflow-hidden rounded-3xl md:block">
        <img src="{{ asset('images/vote-5676562_1920.jpg') }}" alt="" class="h-96 w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-ucc-navy/90 to-transparent"></div>
        <div class="absolute bottom-0 p-6 text-white">
            <p class="text-sm font-semibold uppercase tracking-wider text-ucc-gold">Candidate portal</p>
            <p class="mt-1 text-2xl font-bold">Follow your election, update your ballot profile and see results when voting closes.</p>
        </div>
    </div>

    <div class="card-ucc overflow-hidden">
        <div class="bg-ucc-navy px-6 py-5 text-white">
            <h1 class="text-xl font-bold">Candidate login</h1>
            <p class="text-sm text-ucc-gold-light">Use the password given by the Electoral Commission</p>
        </div>
        <form action="{{ route('loginCandidate') }}" method="POST" class="space-y-5 p-6" autocomplete="off">
            @csrf
            <div><label class="label-ucc" for="school_id">Index number</label><input id="school_id" name="school_id" value="{{ old('school_id') }}" required autofocus class="input-ucc uppercase"></div>
            <div><label class="label-ucc" for="password">Password</label><input id="password" name="password" type="password" required class="input-ucc"></div>
            <button class="btn-ucc w-full py-3">Sign in</button>
            <p class="text-center text-sm text-slate-500">Here to vote? <a href="{{ route('/student') }}" class="font-semibold text-ucc-blue hover:underline">Voter login</a></p>
        </form>
    </div>
</div>
@endsection
