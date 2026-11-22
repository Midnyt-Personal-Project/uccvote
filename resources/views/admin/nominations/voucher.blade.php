@extends('layouts.admin')

@section('title', 'Voucher '.$ticket->Voucher)
@section('eyebrow', 'Nominations')
@section('actions')
    <a href="{{ route('admin.tickets') }}" class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="back" class="h-4 w-4"/> Vouchers</a>
@endsection

@section('content')
@php $expired = $ticket->expire_at && now()->greaterThan($ticket->expire_at); @endphp
<div class="mx-auto grid max-w-4xl gap-6 md:grid-cols-2">
    <x-ui.section title="Voucher">
        <dl class="space-y-3 text-sm">
            @foreach ([['Code', $ticket->Voucher], ['Holder', $ticket->name], ['Team', $ticket->team], [['staff' => 'Staff ID', 'other' => 'ID number'][$ticket->voucher_type] ?? 'Student ID', $ticket->school_id], ['Voucher for', ucfirst($ticket->voucher_type ?? 'student')], ['Issued', $ticket->created_at?->format('j M Y, g:i a')], ['Expires', $ticket->expire_at ? \Carbon\Carbon::parse($ticket->expire_at)->format('j M Y, g:i a') : 'Never']] as [$k, $v])
                <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $k }}</dt><dd class="text-right font-semibold text-ucc-navy">{{ $v ?: '—' }}</dd></div>
            @endforeach
            <div class="flex justify-between gap-3">
                    <a href="{{ route('tickets.print', $ticket) }}" class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="printer" class="h-4 w-4"/> Print voucher</a>
                    @if ($expired)
                        <span class="badge-closed text-slate-400">Expired</span>
                    @else
                        <span class="badge-live text-ucc-navy">Valid</span>
                    @endif
                    @unless ($expired)
                        <form method="POST" action="{{ route('tickets.extend', $ticket) }}" class="mt-1 inline">
                            @csrf
                            <button type="submit" class="btn-ucc-outline text-sm px-3 py-1" onclick="return confirm('Extend voucher expiry by 30 days?')">Extend 30d</button>
                            <input type="hidden" name="days" value="30">
                        </form>
                    @endunless
                </div>
        </dl>
        <form method="POST" action="{{ route('admin.tickets.destroy', $ticket) }}" class="mt-6" onsubmit="return confirm('Delete this voucher? The holder will no longer be able to log in with it.')">@csrf @method('DELETE')<button class="w-full rounded-lg py-2 text-sm font-semibold text-ucc-red hover:bg-red-50">Delete voucher</button></form>
    </x-ui.section>

    <x-ui.section title="Nomination">
        @if ($nominee)
            <p class="text-lg font-bold text-ucc-navy">{{ $nominee->full_name }}</p>
            <p class="text-sm text-slate-600">{{ $nominee->position }}</p>
            <p class="mt-3"><span class="badge bg-slate-100 text-slate-700">{{ ucfirst($nominee->status) }}</span> <span class="badge bg-ucc-cream text-ucc-navy">{{ ucfirst($nominee->role) }}</span></p>
            <a href="{{ route('nominees.show', $nominee) }}" class="btn-ucc mt-5 w-full">Open nomination</a>
        @else
            <x-ui.empty title="Not started" icon="document">The holder has not started a nomination with this voucher.</x-ui.empty>
        @endif
    </x-ui.section>
</div>
@endsection
