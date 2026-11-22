@extends('layouts.admin')

@section('title', 'Nominations')
@section('eyebrow', 'Nominations')
@section('actions')
    @if (auth()->user()->hasRole('admin'))
        <a href="{{ route('admin.tickets') }}" class="btn-ucc px-3 py-2 text-sm"><x-icon name="ticket" class="h-4 w-4"/><span class="hidden sm:inline">Vouchers</span></a>
    @endif
@endsection

@section('content')
@php
    $statusStyle = ['draft' => 'bg-slate-100 text-slate-600', 'saved' => 'bg-blue-100 text-ucc-blue', 'submitted' => 'bg-ucc-gold-light text-ucc-navy', 'approved' => 'bg-green-100 text-green-800', 'rejected' => 'bg-red-100 text-ucc-red'];
    $statusLabel = ['draft' => 'Draft', 'saved' => 'Form saved', 'submitted' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Disqualified'];
@endphp

{{-- What this person looks after --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 text-sm shadow-sm">
    <p class="text-slate-600">You handle nominations for: <strong class="text-ucc-navy">{{ $scopeLabel }}</strong></p>
    <form method="POST" action="{{ route('nominations.resend-guarantors') }}" onsubmit="return confirm('Email every guarantor in your elections who has not responded yet?')">
        @csrf<button class="btn-ucc-outline px-3 py-1.5 text-xs"><x-icon name="mail" class="h-4 w-4"/> Re-send guarantor emails</button>
    </form>
</div>

{{-- Status filter chips --}}
<div class="mb-4 flex flex-wrap gap-2">
    <a href="{{ route('nomination-management', array_filter(['q' => $filters['q'] ?? null])) }}" class="badge px-3 py-1.5 text-sm {{ empty($filters['status']) ? 'bg-ucc-navy text-white' : 'bg-white text-slate-600 shadow-sm' }}">All {{ $counts->sum() }}</a>
    @foreach ($statusLabel as $key => $label)
        <a href="{{ route('nomination-management', array_filter(['status' => $key, 'q' => $filters['q'] ?? null])) }}" class="badge px-3 py-1.5 text-sm {{ ($filters['status'] ?? null) === $key ? 'bg-ucc-navy text-white' : 'bg-white text-slate-600 shadow-sm' }}">{{ $label }} {{ $counts[$key] ?? 0 }}</a>
    @endforeach
</div>

<!-- Voucher Type Filter -->
<div class="mb-4 flex items-center gap-2">
    <label class="radio-ucc">
        <input type="radio" name="voucher_type" value="student" id="voucherStudentAdmin" {{ $filters['voucher_type'] ?? 'student' === 'student' ? 'checked' : '' }} />
        Student
    </label>
    <label class="radio-ucc">
        <input type="radio" name="voucher_type" value="staff" id="voucherStaffAdmin" {{ $filters['voucher_type'] ?? 'student' !== 'staff' ? '' : 'checked' }} />
        Staff
    </label>
</div>

<form method="GET" class="mb-6 flex gap-2">
    @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
    <div class="relative flex-1"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, index number or position" class="input-ucc pl-10"></div>
    <button class="btn-ucc-outline flex-none">Search</button>
</form>

@forelse ($groups as $position => $nominees)
    <x-ui.section class="mb-6" :title="$position ?: 'No position yet'" :description="$nominees->count().' '.\Illuminate\Support\Str::plural('nomination', $nominees->count())">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($nominees as $n)
                @php $guarantorsOk = $n->supporters->where('verified', true)->count(); @endphp
                <a href="{{ route('nominees.show', $n) }}" class="flex gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-ucc-gold hover:bg-ucc-cream">
                    <img src="{{ $n->photo_path ?: asset('images/ucc.png') }}" alt="" loading="lazy" class="h-14 w-14 flex-none rounded-xl bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ucc-navy">{{ $n->full_name ?: 'Unnamed' }}</p>
                        <p class="font-mono text-xs text-slate-500">{{ $n->reg_number }}</p>
                        <div class="mt-1 flex flex-wrap gap-1">
                            <span class="badge {{ $statusStyle[$n->status] ?? 'bg-slate-100' }}">{{ $statusLabel[$n->status] ?? $n->status }}</span>
                            <span class="badge bg-slate-100 text-slate-600">{{ ucfirst($n->role) }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $n->documents_count }}/5 documents · {{ $guarantorsOk }}/2 guarantors confirmed</p>
                    </div>
                </a>
            @endforeach
        </div>
    </x-ui.section>
@empty
    <x-ui.empty title="No nominations found" icon="document">Issue vouchers to aspirants so they can file their nominations.</x-ui.empty>
@endforelse
@endsection
