@extends('layouts.admin')

@section('title', 'Fix a voter’s email')
@section('eyebrow', 'Voters')

@section('content')
<div class="mx-auto max-w-2xl space-y-6">
    <form method="GET" class="card-ucc flex flex-col gap-3 p-4 sm:flex-row">
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"/>
            <input name="q" value="{{ $search }}" autofocus required class="input-ucc py-3 pl-10 uppercase" placeholder="Exact index number">
        </div>
        <button class="btn-ucc py-3">Find</button>
    </form>

    @if ($search !== '' && ! $student)
        <x-ui.empty title="No voter with that index number" icon="search"/>
    @elseif ($student)
        <x-ui.section>
            <div class="flex items-center gap-4">
                <img src="{{ $student->image ?: asset('images/ucc.png') }}" alt="" class="h-20 w-20 rounded-2xl object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                <div>
                    <p class="text-lg font-bold text-ucc-navy">{{ $student->firstName }} {{ $student->lastName }}</p>
                    <p class="font-mono text-sm text-slate-600">{{ $student->school_id }}</p>
                    <p class="text-sm text-slate-500">{{ \App\Support\Halls::name($student->hall) }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('students.update-email', $student->id) }}" class="mt-5 space-y-3">
                @csrf @method('PUT')
                <label class="label-ucc" for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email', $student->email) }}" required class="input-ucc">
                <div class="flex flex-wrap gap-2">
                    <button class="btn-ucc">Save email</button>
                    <a href="{{ route('/verification', ['q' => $student->school_id]) }}" class="btn-ucc-outline">Back to verification</a>
                </div>
            </form>
        </x-ui.section>
    @else
        <x-ui.empty title="Look up a voter" icon="mail">Use this when a voter's email is wrong or missing, then resend their verification link.</x-ui.empty>
    @endif
</div>
@endsection
