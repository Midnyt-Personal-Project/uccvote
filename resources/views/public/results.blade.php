@extends('layouts.ucc')

@section('title', 'Election results')

@section('content')
<div class="mb-8 text-center">
    <h1 class="text-3xl font-extrabold text-ucc-navy">Official results</h1>
    <p class="mt-1 text-slate-600">Results certified and published by the Electoral Commission, including skipped votes for each portfolio.</p>
</div>

@forelse ($elections as $election)
    
    @include('partials.results-card', ['election' => $election])
@empty
    <x-ui.empty title="No results published yet" icon="trophy">Results appear here after voting closes and the Electoral Commission publishes them.</x-ui.empty>
@endforelse
@endsection
