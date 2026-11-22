@extends('layouts.admin')

@section('title', 'Network access')
@section('eyebrow', 'System')

@section('content')
<div class="mb-6 flex flex-col gap-3 rounded-2xl p-4 sm:flex-row sm:items-center sm:justify-between {{ $restricted ? 'bg-ucc-cream border border-ucc-gold' : 'bg-white border border-slate-200' }}">
    <p class="text-sm text-ucc-navy">
        @if ($restricted)<strong>Campus network only is ON.</strong> Only the active addresses below can open the site.
        @else<strong>The site is open from anywhere.</strong> These addresses are used only when you switch to campus-only in Settings.@endif
        <span class="block text-slate-500">Your address right now: <code class="rounded bg-slate-100 px-1.5">{{ $myIp }}</code></span>
    </p>
    <a href="{{ route('/advance-settings') }}" class="btn-ucc-outline flex-none px-3 py-2 text-sm"><x-icon name="cog" class="h-4 w-4"/> Settings</a>
</div>

<div class="grid gap-6 xl:grid-cols-[340px_1fr]">
    <x-ui.section title="Add an address" description="Use * for a whole range, e.g. 10.10.*.*">
        <form method="POST" action="{{ route('ip-addresses.store') }}" class="space-y-4">
            @csrf
            <div><label class="label-ucc" for="address">Address</label><input id="address" name="address" value="{{ old('address', $myIp) }}" required class="input-ucc font-mono"></div>
            <div><label class="label-ucc" for="label">Label</label><input id="label" name="label" value="{{ old('label') }}" required class="input-ucc" placeholder="e.g. Library Wi-Fi"></div>
            <button class="btn-ucc w-full"><x-icon name="plus" class="h-4 w-4"/> Add address</button>
        </form>
    </x-ui.section>

    @if ($ipAddresses->isEmpty())
        <x-ui.empty title="No addresses yet" icon="globe">Add the campus network ranges before switching to campus-only access.</x-ui.empty>
    @else
        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($ipAddresses as $ip)
                <div class="card-ucc p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0"><p class="font-semibold text-ucc-navy">{{ $ip->label }}</p><p class="font-mono text-sm text-slate-600">{{ $ip->address }}</p></div>
                        <form method="POST" action="{{ route('ip-addresses.toggle', $ip) }}">@csrf @method('PUT')
                            <button class="{{ $ip->active ? 'badge-live' : 'badge-closed' }} cursor-pointer">{{ $ip->active ? 'On' : 'Off' }}</button>
                        </form>
                    </div>
                    <details class="mt-3">
                        <summary class="cursor-pointer text-sm font-semibold text-ucc-blue">Edit</summary>
                        <form method="POST" action="{{ route('ip-addresses.update', $ip) }}" class="mt-2 space-y-2">@csrf @method('PUT')
                            <input name="address" value="{{ $ip->address }}" required class="input-ucc py-1.5 font-mono text-sm" aria-label="Address">
                            <input name="label" value="{{ $ip->label }}" required class="input-ucc py-1.5 text-sm" aria-label="Label">
                            <button class="btn-ucc w-full py-1.5 text-sm">Save</button>
                        </form>
                        <form method="POST" action="{{ route('ip-addresses.destroy', $ip) }}" class="mt-2" onsubmit="return confirm('Remove this address?')">@csrf @method('DELETE')<button class="w-full rounded-lg py-1.5 text-sm font-semibold text-ucc-red hover:bg-red-50">Remove</button></form>
                    </details>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
