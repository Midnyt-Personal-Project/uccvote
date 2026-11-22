@extends('layouts.ucc')

@php $room = $room ?? false; @endphp
@section('title', $room ? 'Public Room' : 'Staff Login')

@section('content')
<div class="mx-auto max-w-md">
    <div class="card-ucc overflow-hidden">
        <div class="flex items-center gap-3 bg-ucc-navy px-6 py-5 text-white">
            <svg class="h-8 w-8 text-ucc-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4v5c0 5-3.5 8.5-8 9-4.5-.5-8-4-8-9V7l8-4z"/></svg>
            <div>
                <h1 class="text-xl font-bold">{{ $room ? 'Public Room' : 'Electoral Commission' }}</h1>
                <p class="text-sm text-ucc-gold-light">{{ $room ? 'Moderators, super moderators & verification officers' : 'Administrators, moderators & verification officers' }}</p>
            </div>
        </div>
        <form id="loginForm" action="{{ route('login') }}" method="POST" class="space-y-5 p-6" autocomplete="off">
            @csrf
            @if ($room)<input type="hidden" name="to" value="room">@endif
            <div>
                <label for="school_id" class="label-ucc">Staff / index number</label>
                <input id="school_id" name="school_id" type="text" value="{{ old('school_id') }}" required autofocus class="input-ucc">
            </div>
            <div>
                <label for="password" class="label-ucc">Password</label>
                <input id="password" name="password" type="password" required class="input-ucc" autocomplete="current-password">
            </div>
            <button type="submit" class="btn-ucc w-full py-3">Sign in</button>
            <p class="text-center text-sm text-slate-500">
                Voting? <a href="{{ route('/student') }}" class="font-semibold text-ucc-blue hover:underline">Go to the voter login</a>
            </p>
        </form>
    </div>
    <p class="mt-4 text-center text-xs text-slate-500">Too many failed attempts will lock sign-in for a minute.</p>
</div>
@endsection
