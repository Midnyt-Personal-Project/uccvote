@extends('layouts.ucc')

@section('title', 'Election results')

@section('content')
<div class="mb-8 text-center">
    <h1 class="text-3xl font-extrabold text-ucc-navy">Official results</h1>
    <p class="mt-1 text-slate-600">Results certified and published by the Electoral Commission, including skipped votes for each portfolio.</p>
</div>

@forelse ($elections as $election)
    <div class="mb-3 flex flex-wrap justify-end gap-2">
        <a href="{{ route('results.public.show', $election->id) }}" class="btn-ucc-outline px-3 py-1.5 text-sm"><x-icon name="document" class="h-4 w-4"/> Official document</a>
        <a href="{{ route('results.public.show', ['election' => $election->id, 'print' => 1]) }}" target="_blank" class="btn-ucc-outline px-3 py-1.5 text-sm"><x-icon name="printer" class="h-4 w-4"/> Print</a>
    </div>
    @include('partials.results-card', ['election' => $election])
@empty
    <x-ui.empty title="No results published yet" icon="trophy">Results appear here after voting closes and the Electoral Commission publishes them.</x-ui.empty>
@endforelse
@endsection
