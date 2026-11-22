@extends('layouts.admin')

@php $editing = $poll->exists; @endphp
@section('title', $editing ? 'Edit election' : 'New election')
@section('eyebrow', 'Elections')
@section('actions')
    <a href="{{ $editing ? route('elections.show', $poll) : route('elections.index') }}" class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="back" class="h-4 w-4"/> Back</a>
@endsection

@section('content')
@php
    $value = fn ($field, $default = null) => old($field, $poll->{$field} ?? $default);
    $time = fn ($field, $default) => substr((string) old($field, $poll->{$field} ?? $default), 0, 5);
@endphp
<form method="POST" action="{{ $editing ? route('elections.update', $poll) : route('elections.store') }}" enctype="multipart/form-data" class="mx-auto max-w-4xl space-y-6">
    @csrf
    @if ($editing) @method('PUT') @endif

    {{-- 1. Details --}}
    <x-ui.section title="1. Election details">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="label-ucc" for="title">Election name</label>
                <input id="title" name="title" value="{{ $value('title') }}" required maxlength="150" class="input-ucc" placeholder="e.g. SRC Elections {{ now()->year }}">
            </div>
            <div>
                <label class="label-ucc" for="poll_type">Type</label>
                <x-type-select name="poll_type" id="poll_type" :value="$value('poll_type', 'UCC GENERAL VOTING')" :types="$types"/>
                <p class="mt-1 text-xs text-slate-500">Pick one, or choose “New type…” to add your own.</p>
            </div>
            <div>
                <label class="label-ucc" for="image">Cover image <span class="font-normal text-slate-400">(optional)</span></label>
                <input id="image" name="image" type="file" accept="image/*" class="input-ucc py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-ucc-navy file:px-3 file:py-1.5 file:text-white">
            </div>
            <div class="sm:col-span-2">
                <label class="label-ucc" for="description">Short description</label>
                <textarea id="description" name="description" rows="2" class="input-ucc" placeholder="What is this election for?">{{ $value('description') }}</textarea>
            </div>
        </div>
    </x-ui.section>

    {{-- 2. When --}}
    <x-ui.section title="2. When does voting happen?" description="Voting opens and closes automatically at these times. You can also open or close it by hand.">
        <div class="grid gap-4 sm:grid-cols-4">
            <div><label class="label-ucc" for="start_date">Start date</label><input id="start_date" type="date" name="start_date" value="{{ $value('start_date') }}" required class="input-ucc"></div>
            <div><label class="label-ucc" for="start_time">Start time</label><input id="start_time" type="time" name="start_time" value="{{ $time('start_time', '08:00') }}" required class="input-ucc"></div>
            <div><label class="label-ucc" for="end_date">End date</label><input id="end_date" type="date" name="end_date" value="{{ $value('end_date') }}" class="input-ucc"><p class="mt-1 text-xs text-slate-500">Leave blank for same day.</p></div>
            <div><label class="label-ucc" for="end_time">End time</label><input id="end_time" type="time" name="end_time" value="{{ $time('end_time', '17:00') }}" required class="input-ucc"></div>
        </div>
    </x-ui.section>

    {{-- 3. Who votes --}}
    <x-ui.section title="3. Who can vote?">
        @php $scopeNow = old('scope', $scope); @endphp
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label-ucc" for="audience">Voters</label>
                <select id="audience" name="audience" class="input-ucc">
                    <option value="">Automatic (staff for special voting, otherwise students)</option>
                    @foreach (['students' => 'Students only', 'staff' => 'Staff only', 'all' => 'Students and staff'] as $v => $l)
                        <option value="{{ $v }}" @selected($value('audience') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label-ucc" for="scope">Limited to</label>
                <select id="scope" name="scope" class="input-ucc" data-scope>
                    @foreach (['all' => 'Everyone in the audience', 'hall' => 'One hall', 'department' => 'One department / programme', 'staff_groups' => 'Staff groups'] as $v => $l)
                        <option value="{{ $v }}" @selected($scopeNow === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div data-scope-field="hall" class="sm:col-span-2">
                <label class="label-ucc">Hall</label>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach ($halls as $code => $name)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 p-2 text-sm has-[:checked]:border-ucc-navy has-[:checked]:bg-ucc-cream">
                            <input type="radio" name="scope_hall" value="{{ $code }}" class="sr-only" @checked(strcasecmp((string) old('scope_hall', $settings->querystring), $code) === 0)>
                            <img src="{{ \App\Support\Halls::logo($code) }}" alt="" class="h-8 w-8 rounded-full object-cover">{{ $name }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div data-scope-field="department" class="sm:col-span-2">
                @php $selectedProgramme = old('scope_department', $scope === 'department' ? $settings->querystring : ''); @endphp
                <label class="label-ucc" for="scope_department">Department / programme</label>
                <select id="scope_department" name="scope_department" class="input-ucc">
                    <option value="">Select from voter records</option>
                    @foreach ($programmes as $p)
                        <option value="{{ $p }}" @selected($selectedProgramme === $p)>{{ $p }}</option>
                    @endforeach
                    @if ($selectedProgramme !== '' && ! $programmes->contains($selectedProgramme))
                        {{-- Keep a value from an older election that is no longer in the records. --}}
                        <option value="{{ $selectedProgramme }}" selected>{{ $selectedProgramme }} (no longer in records)</option>
                    @endif
                </select>
                <p class="mt-1 text-xs text-slate-500">Picked from the <code>Programs</code> field in the voter database, so the spelling always matches voter records.</p>
            </div>
            <div data-scope-field="staff_groups" class="sm:col-span-2">
                <span class="label-ucc">Staff groups (permanent staff)</span>
                <div class="flex flex-wrap gap-3">
                    @foreach (['SM' => 'Senior members', 'SS' => 'Senior staff', 'JS' => 'Junior staff'] as $g => $l)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm"><input type="checkbox" name="scope_groups[]" value="{{ $g }}" @checked(in_array($g, old('scope_groups', explode(' ', (string) $settings->querystring)))) class="rounded text-ucc-navy"> {{ $l }}</label>
                    @endforeach
                </div>
            </div>
        </div>
    </x-ui.section>

    {{-- 4. Ballot --}}
    <x-ui.section title="4. Ballot options">
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                <input type="checkbox" name="allow_skip" value="1" @checked(old('allow_skip', $poll->allow_skip ?? true)) class="mt-0.5 h-5 w-5 rounded text-ucc-navy">
                <span><span class="font-semibold text-ucc-navy">Allow “Skip” on each portfolio</span><span class="block text-xs text-slate-500">Skips are counted and shown next to the candidates.</span></span>
            </label>
            @foreach ($flags as $flag => $label)
                <label class="flex items-center gap-3 rounded-xl border border-slate-200 p-3">
                    <input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $settings->{$flag})) class="h-5 w-5 rounded text-ucc-navy">
                    <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </x-ui.section>

    <div class="sticky bottom-4 z-10 flex justify-end">
        <button class="btn-ucc-gold px-8 py-3 text-base shadow-lg">{{ $editing ? 'Save changes' : 'Create election & add candidates →' }}</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    (() => {
        const select = document.querySelector('[data-scope]');
        const sync = () => document.querySelectorAll('[data-scope-field]').forEach((el) => {
            const on = el.dataset.scopeField === select.value;
            el.classList.toggle('hidden', !on);
            el.querySelectorAll('input').forEach((i) => (i.disabled = !on));
        });
        select.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
