@extends('layouts.ucc')

@section('title', 'Access denied')
@section('no-flash', true)

@section('content')
<div class="mx-auto max-w-lg">
    <div class="card-ucc p-8 text-center">
        <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-red-100 text-ucc-red"><x-icon name="lock" class="h-10 w-10"/></span>
        <h1 class="mt-4 text-2xl font-extrabold text-ucc-navy">You can’t open this page</h1>
        @isset($ip)
            <p class="mt-2 text-slate-600">Voting is only available on the university network right now. Connect to campus Wi-Fi and try again.</p>
            <p class="mt-3 text-sm text-slate-500">Your address: <code class="rounded bg-slate-100 px-1.5">{{ $ip }}</code></p>
        @else
            <p class="mt-2 text-slate-600">{{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Your account does not have access to this page.' }}</p>
        @endisset
        <a href="{{ url('/') }}" class="btn-ucc mt-6">Go to the home page</a>
    </div>
</div>
@endsection
