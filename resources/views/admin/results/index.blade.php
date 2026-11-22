@extends('layouts.admin')

@section('title', 'Official results')
@section('eyebrow', 'Elections')
@section('actions')
    <a href="{{ route('results') }}" target="_blank" class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="globe" class="h-4 w-4"/><span class="hidden sm:inline">Public page</span></a>
@endsection

@section('content')
{{-- How it works --}}
<ol class="mb-6 grid gap-3 sm:grid-cols-3">
    @foreach ([['Close voting', 'From the Elections page, or automatically at the end time.'], ['Prepare & review', 'Check the official results, print, sign and download.'], ['Publish', 'Only then do they appear on the public results page.']] as $i => [$t, $d])
        <li class="card-ucc flex items-center gap-3 p-4"><span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-ucc-gold font-extrabold text-ucc-navy">{{ $i + 1 }}</span><div><p class="font-bold text-ucc-navy">{{ $t }}</p><p class="text-sm text-slate-500">{{ $d }}</p></div></li>
    @endforeach
</ol>

@if ($pending->isNotEmpty())
    <x-ui.section class="mb-6 border-2 border-ucc-gold" title="Closed elections waiting for official results">
        <ul class="divide-y divide-slate-100">
            @foreach ($pending as $poll)
                <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><p class="font-semibold text-ucc-navy">{{ $poll->title }}</p><p class="text-xs text-slate-500">Closed {{ optional($poll->endsAt())->format('j M Y, g:i a') }}</p></div>
                    <form method="POST" action="{{ route('results.prepare', $poll) }}">@csrf<button class="btn-ucc-gold px-4 py-2 text-sm"><x-icon name="trophy" class="h-4 w-4"/> Prepare results</button></form>
                </li>
            @endforeach
        </ul>
    </x-ui.section>
@endif

@if ($elections->isEmpty())
    <x-ui.empty title="No official results yet" icon="trophy">Close an election, then prepare its results here.</x-ui.empty>
@else
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($elections as $e)
            <article class="card-ucc flex flex-col p-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-ucc-blue">{{ $e->poll_type }}</p>
                        <a href="{{ route('results.show', $e->id) }}" class="font-bold text-ucc-navy hover:underline">{{ $e->title }}</a>
                        <p class="text-xs text-slate-500">{{ \Carbon\Carbon::parse($e->start_date)->format('j M Y') }} · {{ number_format($e->voters) }} voters</p>
                    </div>
                    @if ($e->isPublished())<span class="badge-live">Published</span>@else<span class="badge-scheduled">Draft</span>@endif
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 text-sm">
                    <a href="{{ route('results.show', $e->id) }}" class="btn-ucc-outline px-2 py-1.5"><x-icon name="eye" class="h-4 w-4"/> View</a>
                    <a href="{{ route('results.print', $e->id) }}" target="_blank" class="btn-ucc-outline px-2 py-1.5"><x-icon name="printer" class="h-4 w-4"/> Print</a>
                    <a href="{{ route('results.excel', $e->id) }}" class="btn-ucc-outline px-2 py-1.5"><x-icon name="download" class="h-4 w-4"/> Excel</a>
                </div>
                <div class="mt-2">
                    @if ($e->isPublished())
                        <form method="POST" action="{{ route('results.unpublish', $e->id) }}" onsubmit="return confirm('Remove from the public page?')">@csrf @method('DELETE')<button class="w-full rounded-lg py-2 text-sm font-semibold text-ucc-red hover:bg-red-50">Unpublish</button></form>
                    @else
                        <form method="POST" action="{{ route('results.publish', $e->id) }}" onsubmit="return confirm('Publish these official results to the public results page?')">@csrf<button class="btn-ucc-gold w-full py-2 text-sm">Publish to public</button></form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
