@extends('layouts.admin')

@section('title', 'Paid voting contests')
@section('eyebrow', 'Paid voting')

@section('content')
@unless ($paystackReady)
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        <strong>Online payment is not set up yet.</strong> Add <code>PAYSTACK_SECRET_KEY</code> and <code>PAYSTACK_PUBLIC_KEY</code> to <code>.env</code>, and set the Paystack webhook URL to <code>{{ route('webhooks.paystack') }}</code>.
        @if (config('services.paystack.fake') && app()->environment('local'))
            Test mode is on (<code>PAYSTACK_FAKE=true</code>): votes are added without real payment.
        @endif
    </div>
@endunless

<div class="grid gap-6 xl:grid-cols-[380px_1fr]">
    <x-ui.section title="New contest" description="Awards, pageants and other polls where supporters pay per vote, on the website or by USSD.">
        @include('admin.contests.form')
    </x-ui.section>

    <div class="space-y-4">
        @forelse ($contests as $c)
            <a href="{{ route('contests.admin.show', $c->id) }}" class="card-ucc flex flex-col gap-4 overflow-hidden transition hover:shadow-lg sm:flex-row">
                <img src="{{ $c->bannerUrl() }}" alt="" class="h-32 w-full flex-none object-cover sm:h-auto sm:w-48">
                <div class="min-w-0 flex-1 p-4 sm:pl-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-bold text-ucc-navy">{{ $c->title }}</h3>
                        <span class="{{ $c->isOpen() ? 'badge-live' : ($c->status === 'draft' ? 'badge-scheduled' : 'badge-closed') }}">{{ $c->stateLabel() }}</span>
                        @if ($c->featured)<span class="badge bg-ucc-gold/20 text-amber-800">Featured</span>@endif
                    </div>
                    <p class="mt-1 text-sm text-slate-500">{{ $c->priceLabel() }} per vote · {{ $c->nominees_count }} nominees{{ $c->ends_at ? ' · closes '.$c->ends_at->format('j M Y, g:i a') : '' }}</p>
                    <div class="mt-3 flex gap-6 text-sm">
                        <p><span class="block text-xs text-slate-500">Votes</span><span class="font-bold text-ucc-navy">{{ number_format((int) $c->total_votes) }}</span></p>
                        <p><span class="block text-xs text-slate-500">Collected</span><span class="font-bold text-green-700">{{ \App\Models\Contest::money((int) $c->revenue) }}</span></p>
                    </div>
                </div>
            </a>
        @empty
            <x-ui.empty title="No contests yet" icon="star">Create one with the form, add nominees, then set it to Live.</x-ui.empty>
        @endforelse
    </div>
</div>
@endsection
