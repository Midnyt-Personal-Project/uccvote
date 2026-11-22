@extends('layouts.ucc')

@section('title', 'Verification')
@section('no-flash', true)

@section('content')
@php $ok = session('success') && ! $errors->any(); @endphp
<div class="mx-auto max-w-lg">
    <div class="card-ucc p-8 text-center">
        @if ($ok)
            <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-green-100 text-green-600"><x-icon name="check" class="h-11 w-11"/></span>
            <h1 class="mt-4 text-2xl font-extrabold text-ucc-navy">You’re verified!</h1>
            <p class="mt-2 text-slate-600">Log in with your index number and the e-voting password from your SMS or email.</p>
            <a href="{{ route('/student') }}" class="btn-ucc-gold mt-6 w-full py-3">Log in to vote</a>
        @else
            <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-red-100 text-ucc-red"><x-icon name="x" class="h-11 w-11"/></span>
            <h1 class="mt-4 text-2xl font-extrabold text-ucc-navy">We couldn’t verify you</h1>
            <p class="mt-2 text-slate-600">{{ $errors->first() ?: 'The link may have expired or already been used.' }}</p>
            <div class="mt-6 grid gap-2">
                <a href="{{ route('/google-verification') }}" class="btn-ucc w-full">Try Google verification</a>
                <p class="text-sm text-slate-500">Or visit your hall’s verification desk with your student ID.</p>
            </div>
        @endif
    </div>
</div>
@endsection
