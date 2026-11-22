@extends('layouts.admin')

@section('title', 'Settings')
@section('eyebrow', 'System')

@section('content')
<div class="grid gap-6 xl:grid-cols-2">
    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        <x-ui.section title="Access & notifications">
            <div class="space-y-6">
                <fieldset>
                    <legend class="label-ucc">Who can open the site?</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-slate-200 p-4 has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream">
                            <input type="radio" name="access" value="open" @checked($settings->normal_mode || ! $settings->school_network_restriction) class="mt-1">
                            <span><span class="block font-bold text-ucc-navy">Anywhere</span><span class="text-sm text-slate-600">Voters can vote from any network.</span></span>
                        </label>
                        <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-slate-200 p-4 has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream">
                            <input type="radio" name="access" value="campus" @checked($settings->school_network_restriction && ! $settings->normal_mode) class="mt-1">
                            <span><span class="block font-bold text-ucc-navy">Campus network only</span><span class="text-sm text-slate-600">{{ $activeIps }} active address{{ $activeIps === 1 ? '' : 'es' }}. <a href="{{ route('/ipblocker') }}" class="font-semibold text-ucc-blue">Manage</a></span></span>
                        </label>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="label-ucc">Send voter credentials by</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['sms' => ['SMS', 'Arkesel, through the queue'], 'email' => ['Email', 'University email, through the queue']] as $value => [$label, $hint])
                            <label class="flex cursor-pointer gap-3 rounded-xl border-2 border-slate-200 p-4 has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream">
                                <input type="radio" name="notification" value="{{ $value }}" @checked(($settings->notification ?? 'email') === $value) class="mt-1">
                                <span><span class="block font-bold text-ucc-navy">{{ $label }}</span><span class="text-sm text-slate-600">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <button class="btn-ucc">Save settings</button>
            </div>
        </x-ui.section>
    </form>

    <div class="space-y-6">
        <x-ui.section title="Open or close every election" description="For one election at a time, use the Elections page.">
            @if ($polls->isEmpty())
                <p class="text-sm text-slate-500">No upcoming or running elections.</p>
            @else
                <ul class="mb-4 space-y-1 text-sm text-slate-600">
                    @foreach ($polls as $poll)<li class="flex justify-between"><span>{{ $poll->title }}</span><span class="{{ $poll->status === 'active' ? 'badge-live' : 'badge-scheduled' }}">{{ $poll->status === 'active' ? 'Live' : 'Not started' }}</span></li>@endforeach
                </ul>
            @endif
            <div class="grid gap-2 sm:grid-cols-2">
                <form method="POST" action="{{ route('settings.start-election') }}" onsubmit="return confirm('Open voting for ALL elections that are not closed?')">@csrf<button class="btn-ucc w-full"><x-icon name="play" class="h-4 w-4"/> Open all</button></form>
                <form method="POST" action="{{ route('settings.end-election') }}" onsubmit="return confirm('Close voting for ALL elections?')">@csrf<button class="btn-ucc-danger w-full"><x-icon name="stop" class="h-4 w-4"/> Close all</button></form>
            </div>
        </x-ui.section>

        @if (auth()->user()->hasRole('admin'))
            <x-ui.section title="Publish results" description="Copies closed elections into the results archive and the public results page.">
                <form method="POST" action="{{ route('settings.consolidate-votes') }}" onsubmit="return confirm('Archive and publish {{ $archivable }} closed election(s)?')">
                    @csrf
                    <button class="btn-ucc-gold w-full" @disabled($archivable === 0)><x-icon name="trophy" class="h-4 w-4"/> Archive {{ $archivable }} closed election(s)</button>
                </form>
                <form method="POST" action="{{ route('admin.clear-cache') }}" class="mt-3">@csrf<button class="w-full rounded-lg py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100">Clear caches</button></form>
            </x-ui.section>
        @endif
    </div>
</div>
@endsection
