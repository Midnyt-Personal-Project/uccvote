@extends('layouts.ucc')

@section('title', 'Guarantor response')
@section('no-flash', true)

@section('content')
@php $declined = session('success') && str_contains(session('success'), 'declined'); @endphp
<div class="mx-auto max-w-lg">
    <div class="card-ucc p-8 text-center">
        @if (session('success'))
            <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full {{ $declined ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-600' }}"><x-icon :name="$declined ? 'x' : 'check'" class="h-11 w-11"/></span>
            <h1 class="mt-4 text-2xl font-extrabold text-ucc-navy">{{ $declined ? 'Response recorded' : 'Thank you!' }}</h1>
            <p class="mt-2 text-slate-600">{{ session('success') }}</p>
        @else
            <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-red-100 text-ucc-red"><x-icon name="x" class="h-11 w-11"/></span>
            <h1 class="mt-4 text-2xl font-extrabold text-ucc-navy">Link not valid</h1>
            <p class="mt-2 text-slate-600">{{ session('error') ?: 'This confirmation link is invalid or has already been used.' }}</p>
        @endif
        <a href="{{ url('/') }}" class="btn-ucc-outline mt-6">Go to UCC e-Voting</a>
    </div>
</div>
@endsection
