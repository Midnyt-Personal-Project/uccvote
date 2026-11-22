@extends('layouts.admin')

@section('title', $contest->title)
@section('eyebrow', 'Paid voting')

@section('content')
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="{{ route('contests.admin.index') }}" class="btn-ucc-outline"><x-icon name="back" class="h-4 w-4"/> All contests</a>
    @if ($contest->status !== 'draft')
        <a href="{{ route('contests.show', $contest) }}" target="_blank" class="btn-ucc-outline"><x-icon name="eye" class="h-4 w-4"/> Public page</a>
    @endif
    <span class="{{ $contest->isOpen() ? 'badge-live' : ($contest->status === 'draft' ? 'badge-scheduled' : 'badge-closed') }}">{{ $contest->stateLabel() }}</span>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Total votes" :value="$stats['votes']" icon="star" tone="gold"/>
    <x-ui.stat label="Collected" :value="\App\Models\Contest::money($stats['revenue'])" icon="cash" tone="green" :hint="'Web '.\App\Models\Contest::money($stats['web']).' · USSD '.\App\Models\Contest::money($stats['ussd'])"/>
    <x-ui.stat label="Paid payments" :value="$stats['paid']" icon="check" tone="blue"/>
    <x-ui.stat label="Waiting for payment" :value="$stats['pending']" icon="clock" tone="red"/>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[380px_1fr]">
    <div class="space-y-6">
        <x-ui.section title="Contest details">
            @include('admin.contests.form', ['contest' => $contest])
            <form method="POST" action="{{ route('contests.admin.destroy', $contest->id) }}" class="mt-3" onsubmit="return confirm('Delete this contest?')">
                @csrf @method('DELETE')
                <button class="btn-ucc-danger w-full"><x-icon name="trash" class="h-4 w-4"/> Delete contest</button>
            </form>
        </x-ui.section>
    </div>

    <div class="space-y-6">
        <x-ui.section title="Nominees" description="Each nominee gets a short code. Supporters type it on USSD{{ $shortCode ? ' ('.$shortCode.')' : '' }}.">
            <form method="POST" action="{{ route('contests.admin.nominees.store', $contest->id) }}" enctype="multipart/form-data" class="mb-6 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                @csrf
                <input name="name" required placeholder="Nominee name" class="input-ucc">
                <input name="category" placeholder="Category (optional), e.g. Best Dressed" class="input-ucc" list="categories">
                <datalist id="categories">@foreach ($nominees->pluck('category')->filter()->unique() as $cat)<option value="{{ $cat }}">@endforeach</datalist>
                <input name="photo" type="file" accept="image/*" class="input-ucc">
                <input name="bio" placeholder="One line about them (optional)" class="input-ucc">
                <button class="btn-ucc sm:col-span-2"><x-icon name="plus" class="h-4 w-4"/> Add nominee</button>
            </form>

            @forelse ($nominees as $n)
                <details class="group border-b border-slate-100 last:border-0">
                    <summary class="flex cursor-pointer list-none items-center gap-3 py-3">
                        <img src="{{ $n->photoUrl() }}" alt="" class="h-12 w-12 flex-none rounded-full object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ucc-navy">{{ $n->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $n->category ?: 'No category' }}</p>
                        </div>
                        <span class="rounded-lg bg-ucc-navy px-2 py-1 font-mono text-sm font-bold text-ucc-gold">{{ $n->code }}</span>
                        <span class="w-20 text-right font-bold text-ucc-navy">{{ number_format($n->votes) }}</span>
                        <x-icon name="pencil" class="h-4 w-4 text-slate-400"/>
                    </summary>
                    <div class="flex flex-col gap-2 pb-4 sm:flex-row">
                        <form method="POST" action="{{ route('contests.admin.nominees.update', [$contest->id, $n]) }}" enctype="multipart/form-data" class="grid flex-1 gap-2 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $n->name }}" required class="input-ucc">
                            <input name="category" value="{{ $n->category }}" class="input-ucc" list="categories" placeholder="Category">
                            <input name="bio" value="{{ $n->bio }}" class="input-ucc" placeholder="One line about them">
                            <input name="photo" type="file" accept="image/*" class="input-ucc">
                            <button class="btn-ucc sm:col-span-2">Save</button>
                        </form>
                        @if ($n->votes === 0)
                            <form method="POST" action="{{ route('contests.admin.nominees.destroy', [$contest->id, $n]) }}" onsubmit="return confirm('Remove {{ e($n->name) }}?')">
                                @csrf @method('DELETE')
                                <button class="btn-ucc-danger h-full w-full"><x-icon name="trash" class="h-4 w-4"/></button>
                            </form>
                        @endif
                    </div>
                </details>
            @empty
                <x-ui.empty title="No nominees yet" icon="users"/>
            @endforelse
        </x-ui.section>

        <x-ui.section title="Payments" description="Votes are added only after Paystack confirms the payment.">
            @if ($payments->isEmpty())
                <x-ui.empty title="No payments yet" icon="cash"/>
            @else
                <div class="-mx-4 overflow-x-auto sm:mx-0">
                    <table class="w-full min-w-[640px] text-sm">
                        <thead class="text-left text-xs uppercase text-slate-500">
                            <tr><th class="px-2 py-2">When</th><th class="px-2">Nominee</th><th class="px-2">Votes</th><th class="px-2">Amount</th><th class="px-2">Via</th><th class="px-2">Payer</th><th class="px-2">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($payments as $p)
                                <tr>
                                    <td class="whitespace-nowrap px-2 py-2 text-slate-500">{{ $p->created_at->format('j M, g:i a') }}</td>
                                    <td class="px-2">{{ $p->nominee?->name }}</td>
                                    <td class="px-2 font-semibold">{{ number_format($p->votes) }}</td>
                                    <td class="whitespace-nowrap px-2">{{ \App\Models\Contest::money($p->amount) }}</td>
                                    <td class="px-2 uppercase">{{ $p->channel }}</td>
                                    <td class="px-2 text-slate-500">{{ $p->channel === 'ussd' ? $p->phone : $p->email }}</td>
                                    <td class="px-2">
                                        @if ($p->status === 'paid')
                                            <span class="badge-live">Paid</span>
                                        @elseif ($p->status === 'pending')
                                            <form method="POST" action="{{ route('contests.admin.payments.recheck', [$contest->id, $p]) }}" class="flex items-center gap-2">
                                                @csrf
                                                <span class="badge-scheduled">Pending</span>
                                                <button class="text-xs font-semibold text-ucc-blue hover:underline">Check again</button>
                                            </form>
                                        @else
                                            <span class="badge-closed" title="{{ $p->gateway_message }}">Failed</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $payments->links() }}</div>
            @endif
        </x-ui.section>
    </div>
</div>
@endsection
