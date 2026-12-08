@extends('layouts.admin')

@section('title', $poll->title)
    @section('eyebrow', 'Elections · ' . $poll->poll_type)
        @section('actions')
            <a href="{{ route('elections.edit', $poll) }}" class="btn-ucc-outline px-3 py-2 text-sm">
            <x-icon name="pencil" class="h-4 w-4" /><span class="hidden sm:inline">Edit details</span></a>
        @endsection

        @section('content')
    @php
        $candidateCount = $candidates->flatten()->count();
        $checks = [
            ['Details, dates and voters set', true],
            ['At least one portfolio on the ballot', $portfolios->isNotEmpty()],
            [
                'Every portfolio has a candidate',
                $portfolios->isNotEmpty() && $portfolios->every(fn($p) => $candidates->has($p->id)),
            ],
            ['Voters can be found for this election', $eligible > 0],
        ];
        $ready = collect($checks)->every(fn($c) => $c[1]);
        $ended = $poll->status === 'active' && !$poll->isOpen();
        $statusText = $ended
            ? 'Voting ended — end time passed'
            : ['active' => 'Voting is open', 'inactive' => 'Not open yet', 'complete' => 'Voting closed'][
                    $poll->status
                ] ?? $poll->status;
        $archived = \App\Models\Election_coalition::find($poll->id);
    @endphp

            {{-- Closed election: official results are the next step --}}
            @if ($poll->status === 'complete')
                <div
                class="mb-6 flex flex-col gap-3 rounded-2xl border-2 border-ucc-gold bg-ucc-cream p-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-ucc-navy">
                <strong>Voting is closed.</strong>
                @if (!$archived)
                    Prepare the official results to review, print, sign and publish them.
                @elseif ($archived->isPublished())
                    Official results are published.
                @else
                    Official results are prepared but not yet published.
                @endif
                </p>
                @if ($archived)
                    <a href="{{ route('results.show', $poll->id) }}" class="btn-ucc flex-none"><x-icon name="trophy"
                    class="h-4 w-4" /> Open official results</a>
                @else
                    <form method="POST" action="{{ route('results.prepare', $poll) }}">@csrf<button
                    class="btn-ucc-gold flex-none"><x-icon name="trophy" class="h-4 w-4" /> Prepare official
                    results</button></form>
                @endif
                </div>
            @endif

            @if (session('results_prompt') && !$archived)
                <dialog id="resultsPrompt" class="w-full max-w-md rounded-2xl p-0 backdrop:bg-ucc-navy/60">
                <div class="p-6 text-center">
                <span
                class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-ucc-cream text-ucc-navy"><x-icon
                name="trophy" class="h-8 w-8" /></span>
                <h2 class="mt-3 text-xl font-extrabold text-ucc-navy">Voting closed</h2>
                <p class="mt-1 text-slate-600">Prepare the official results now? They stay private until you publish them.
                </p>
                </div>
                <div class="grid gap-2 border-t bg-slate-50 px-6 py-4">
                <form method="POST" action="{{ route('results.prepare', $poll) }}">@csrf<button
                class="btn-ucc-gold w-full">Prepare official results</button></form>
                <button type="button" class="btn-ucc-outline w-full"
                onclick="this.closest('dialog').close()">Later</button>
                </div>
                </dialog>
        <script>
            document.getElementById('resultsPrompt').showModal();
        </script>
            @endif

            <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-6">
            {{-- Ballot --}}
            <x-ui.section title="Ballot"
            description="Add the portfolios voters will see, then the candidates for each. Order follows the order you add them.">
            <x-slot:actions>
            <a href="{{ route('elections.live') }}" class="btn-ucc-outline px-3 py-2 text-sm"><x-icon name="signal"
            class="h-4 w-4" /> Live results</a>
            </x-slot:actions>

            {{-- Add portfolio --}}
            <form method="POST" action="{{ route('elections.portfolios.add', $poll) }}"
            class="mb-6 grid gap-3 rounded-2xl bg-ucc-cream p-4 sm:grid-cols-[1fr_auto]">
            @csrf
            <div class="grid gap-3 sm:grid-cols-2">
            @if ($available->isNotEmpty())
                <select name="portfolio_id" class="input-ucc" aria-label="Existing portfolio"
                onchange="this.form.name.value=''">
                <option value="">Choose an existing portfolio…</option>
                @foreach ($available->groupBy('type') as $type => $items)
                    <optgroup label="{{ $type }}">
                    @foreach ($items as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                    </optgroup>
                @endforeach
                </select>
            @endif
            <input name="name" class="input-ucc uppercase {{ $available->isEmpty() ? 'sm:col-span-2' : '' }}"
            placeholder="…or type a new one, e.g. PRESIDENT" maxlength="120">
            </div>
            <button class="btn-ucc"><x-icon name="plus" class="h-4 w-4" /> Add portfolio</button>
            </form>

            @forelse ($portfolios as $portfolio)
                    @php $list = $candidates->get($portfolio->id, collect()); @endphp
                    <div class="mb-5 rounded-2xl border border-slate-200">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
                            <h3 class="font-bold text-ucc-navy">{{ $portfolio->name }} <span
                                    class="ml-1 text-sm font-normal text-slate-500">{{ $list->count() }}
                                    {{ \Illuminate\Support\Str::plural('candidate', $list->count()) }}</span></h3>
                            <div class="flex gap-2">
                                <button type="button" class="btn-ucc-gold px-3 py-1.5 text-sm"
                                    data-add-candidate="{{ $portfolio->id }}"
                                    data-portfolio-name="{{ $portfolio->name }}"><x-icon name="plus" class="h-4 w-4" />
                                    Candidate</button>
                                @if ($list->isEmpty())
                                    <form method="POST"
                                        action="{{ route('elections.portfolios.remove', [$poll, $portfolio]) }}">@csrf
                                        @method('DELETE')<button
                                            class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-ucc-red"
                                            aria-label="Remove portfolio"><x-icon name="trash" class="h-4 w-4" /></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        @if ($list->isEmpty())
                            <p class="px-4 py-6 text-center text-sm text-slate-500">No candidates yet.</p>
                        @else
                            <ul class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($list as $c)
                                    <li class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                                        <img src="{{ asset('storage/' . $c->image_path) }}" alt=""
                                            class="h-14 w-14 flex-none rounded-xl object-cover"
                                            onerror="this.src='{{ asset('images/ucc.png') }}'">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-ucc-navy">{{ $c->first_name }}
                                                {{ $c->last_name }}</p>
                                            <p class="text-xs text-slate-500">Ballot #{{ $c->ballot_number }} ·
                                                {{ $c->school_id }}</p>
                                            @if ($poll->status !== 'inactive')
                                                <p class="text-xs font-semibold text-ucc-blue">
                                                    {{ number_format($c->votes_count) }} votes</p>
                                            @endif
                                        </div>
                                        {{-- @if ($c->votes_count === 0)
                                        <form method="POST" action="{{ route('elections.candidates.destroy', [$poll, $c]) }}" onsubmit="return confirm('Remove {{ addslashes($c->first_name) }} from the ballot?')">@csrf @method('DELETE')<button class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-ucc-red" aria-label="Remove candidate"><x-icon name="trash" class="h-4 w-4"/></button></form>
                                    @endif --}}
                                        <div class="flex flex-none items-center gap-1">
                                            <button type="button"
                                                class="rounded-lg p-2 text-slate-400 hover:bg-ucc-cream hover:text-ucc-navy"
                                                aria-label="Edit candidate" data-edit-candidate
                                                data-id="{{ $c->id }}"
                                                data-action="{{ route('elections.candidates.update', [$poll, $c]) }}"
                                                data-name="{{ $c->first_name }} {{ $c->last_name }}"
                                                data-first-name="{{ $c->first_name }}"
                                                data-last-name="{{ $c->last_name }}" data-school-id="{{ $c->school_id }}"
                                                data-ballot-number="{{ $c->ballot_number }}"
                                                data-teaser="{{ $c->teaser }}" data-team-name="{{ $c->team_name }}"
                                                data-hall="{{ $c->hall }}" data-cgpa="{{ $c->cgpa }}"
                                                data-biography="{{ $c->biography }}"
                                                data-photo="{{ asset('storage/' . $c->image_path) }}"
                                                data-locked="{{ $c->votes_count > 0 ? '1' : '0' }}"><x-icon
                                                    name="pencil" class="h-4 w-4" /></button>
                                            @if ($c->votes_count === 0)
                                                <form method="POST"
                                                    action="{{ route('elections.candidates.destroy', [$poll, $c]) }}"
                                                    onsubmit="return confirm('Remove {{ addslashes($c->first_name) }} from the ballot?')">
                                                    @csrf @method('DELETE')<button
                                                        class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-ucc-red"
                                                        aria-label="Remove candidate"><x-icon name="trash"
                                                            class="h-4 w-4" /></button></form>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                                @if ($poll->allow_skip)
                                    <li
                                        class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 p-3 text-slate-500">
                                        <img src="{{ asset('images/skip.svg') }}" alt=""
                                            class="h-14 w-14 rounded-xl"><span class="text-sm">“Skip” option is added
                                            automatically</span>
                                    </li>
                                @endif
                            </ul>
                        @endif
                    </div>
                @empty
                    <x-ui.empty title="No portfolios on the ballot" icon="briefcase">Add a portfolio above to start
                        building the ballot.</x-ui.empty>
                @endforelse
            </x-ui.section>
        </div>

        {{-- Side panel --}}
        <aside class="space-y-6">
            <div class="card-ucc overflow-hidden">
                <div class="relative h-28 bg-ucc-navy">
                   @if ($poll->image)
                        <img src="{{ asset('storage/' . $poll->image) }}" alt=""
                            class="absolute inset-0 h-full w-full object-cover opacity-60" onerror="this.remove()">
                    @else
                        @if ($poll->poll_type === 'UCC GENERAL VOTING')
                            <img src="{{ asset('images/ucc_general_voting.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
                        @elseif ($poll->poll_type === 'HALL')
                            <img src="{{ asset('images/hall.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
                        @elseif ($poll->poll_type === 'SPECIAL VOTING')
                            <img src="{{ asset('images/special_voting.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
                        @elseif ($poll->poll_type === 'DEPARTMENT')
                            <img src="{{ asset('images/department.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
                        @else
                            <img src="{{ asset('images/skip-mask.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-60">
                        @endif
                    @endif
                    <span
                        class="absolute bottom-3 left-4 rounded-full bg-white px-3 py-1 text-sm font-bold text-ucc-navy">{{ $statusText }}</span>
                </div>
                <div class="space-y-3 p-5 text-sm">
                    <p class="flex items-center gap-2 text-slate-600"><x-icon name="clock"
                            class="h-4 w-4" />{{ optional($poll->startsAt())->format('D j M Y, g:i a') }}<br>→
                        {{ optional($poll->endsAt())->format('D j M Y, g:i a') }}</p>
                    @if ($ended)
                        <p class="rounded-lg bg-red-50 p-2 text-xs font-semibold text-ucc-red">The end time has passed, so
                            voters are locked out. Reopen to extend it, or edit the dates.</p>
                    @endif
                    <p class="flex items-center gap-2 text-slate-600"><x-icon name="users" class="h-4 w-4" />About
                        {{ number_format($eligible) }} eligible voters ({{ optional($poll->pollSettings)->querystring }})
                    </p>
                    <p class="flex items-center gap-2 text-slate-600"><x-icon name="check"
                            class="h-4 w-4" />{{ number_format($ballots) }} ballots cast</p>

                    <div class="grid gap-2 pt-2">
                        @if ($poll->status !== 'active')
                            <form method="POST" action="{{ route('elections.status', $poll) }}"
                                onsubmit="return confirm('Open voting now?')">@csrf<input type="hidden" name="status"
                                    value="active"><button class="btn-ucc w-full" @disabled(!$ready)><x-icon
                                        name="play" class="h-4 w-4" /> Open voting now</button></form>
                        @elseif ($ended)
                            <form method="POST" action="{{ route('elections.status', $poll) }}"
                                onsubmit="return confirm('Reopen voting and extend the end time?')">@csrf<input
                                    type="hidden" name="status" value="active"><button class="btn-ucc w-full"><x-icon
                                        name="play" class="h-4 w-4" /> Reopen voting</button></form>
                            <form method="POST" action="{{ route('elections.status', $poll) }}">@csrf<input
                                    type="hidden" name="status" value="inactive"><button
                                    class="btn-ucc-outline w-full"><x-icon name="pause" class="h-4 w-4" />
                                    Pause</button></form>
                            <form method="POST" action="{{ route('elections.status', $poll) }}"
                                onsubmit="return confirm('Close voting? Voters will no longer be able to vote.')">
                                @csrf<input type="hidden" name="status" value="complete"><button
                                    class="btn-ucc-danger w-full"><x-icon name="stop" class="h-4 w-4" /> Close
                                    voting</button></form>
                        @else
                            <form method="POST" action="{{ route('elections.status', $poll) }}">@csrf<input
                                    type="hidden" name="status" value="inactive"><button
                                    class="btn-ucc-outline w-full"><x-icon name="pause" class="h-4 w-4" />
                                    Pause</button></form>
                            <form method="POST" action="{{ route('elections.status', $poll) }}"
                                onsubmit="return confirm('Close voting? Voters will no longer be able to vote.')">
                                @csrf<input type="hidden" name="status" value="complete"><button
                                    class="btn-ucc-danger w-full"><x-icon name="stop" class="h-4 w-4" /> Close
                                    voting</button></form>
                        @endif
                        @if ($ballots === 0)
                            <form method="POST" action="{{ route('elections.destroy', $poll) }}"
                                onsubmit="return confirm('Delete this election and its ballot?')">@csrf
                                @method('DELETE')<button
                                    class="w-full rounded-lg px-3 py-2 text-sm font-semibold text-ucc-red hover:bg-red-50">Delete
                                    election</button></form>
                        @endif
                    </div>
                </div>
            </div>

            <x-ui.section title="Ready to open?">
                <ul class="space-y-2 text-sm">
                    @foreach ($checks as [$label, $ok])
                        <li class="flex items-center gap-2 {{ $ok ? 'text-green-700' : 'text-slate-500' }}">
                            <span
                                class="flex h-5 w-5 items-center justify-center rounded-full {{ $ok ? 'bg-green-100' : 'bg-slate-200' }}">{{ $ok ? '✓' : '' }}</span>{{ $label }}
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-slate-500">Voting also opens automatically at the start time once everything is
                    ready.</p>
            </x-ui.section>
        </aside>
    </div>

    {{-- Add candidate dialog --}}
    <dialog id="candidateDialog" class="w-full max-w-2xl rounded-2xl p-0 backdrop:bg-ucc-navy/60">
        <form method="POST" action="{{ route('elections.candidates.store', $poll) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="portfolio_id" value="{{ old('portfolio_id') }}">
            <div class="flex items-center justify-between bg-ucc-navy px-6 py-4 text-white">
                <div>
                    <h2 class="text-lg font-bold">Add candidate</h2>
                    <p class="text-sm text-ucc-gold-light" data-dialog-portfolio></p>
                </div>
                <button type="button" data-close class="rounded-lg p-1 hover:bg-white/10" aria-label="Close"><x-icon
                        name="x" class="h-6 w-6" /></button>
            </div>
            <div class="grid max-h-[70vh] gap-4 overflow-y-auto p-6 sm:grid-cols-2">
                <div class="flex items-center gap-4 sm:col-span-2">
                    <img data-preview src="{{ asset('images/ucc.png') }}" alt=""
                        class="h-20 w-20 rounded-2xl bg-slate-100 object-cover">
                    <div class="flex-1"><label class="label-ucc" for="photo">Photo</label><input id="photo"
                            name="photo" type="file" accept="image/*" required
                            class="input-ucc py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-ucc-navy file:px-3 file:py-1.5 file:text-white">
                    </div>
                </div>
                <div><label class="label-ucc" for="first_name">First name</label><input id="first_name"
                        name="first_name" value="{{ old('first_name') }}" required class="input-ucc"></div>
                <div><label class="label-ucc" for="last_name">Last name</label><input id="last_name" name="last_name"
                        value="{{ old('last_name') }}" required class="input-ucc"></div>
                <div><label class="label-ucc" for="school_id">Index / staff number</label><input id="school_id"
                        name="school_id" value="{{ old('school_id') }}" required class="input-ucc uppercase"></div>
                <div><label class="label-ucc" for="ballot_number">Ballot number</label><input id="ballot_number"
                        type="number" min="1" max="99" name="ballot_number"
                        value="{{ old('ballot_number', 1) }}" required class="input-ucc"></div>
                <div class="sm:col-span-2"><label class="label-ucc" for="teaser">Campaign slogan <span
                            class="font-normal text-slate-400">(optional)</span></label><input id="teaser"
                        name="teaser" value="{{ old('teaser') }}" maxlength="160" class="input-ucc"></div>
                <details class="sm:col-span-2 rounded-xl border border-slate-200 p-3">
                    <summary class="cursor-pointer text-sm font-semibold text-ucc-navy">More details (optional)</summary>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div><label class="label-ucc" for="team_name">Name shown on ballot</label><input id="team_name"
                                name="team_name" value="{{ old('team_name') }}" class="input-ucc"
                                placeholder="Defaults to full name"></div>
                        <div><label class="label-ucc" for="hall">Hall</label><select id="hall" name="hall"
                                class="input-ucc">
                                <option value="">—</option>
                                @foreach ($halls as $code => $name)
                                    <option value="{{ $code }}" @selected(old('hall') === $code)>{{ $name }}
                                    </option>
                                @endforeach
                            </select></div>
                        <div><label class="label-ucc" for="cgpa">CGPA</label><input id="cgpa" name="cgpa"
                                type="number" step="0.01" value="{{ old('cgpa') }}" class="input-ucc"></div>
                        <div><label class="label-ucc" for="password">Candidate portal password</label><input
                                id="password" name="password" class="input-ucc" placeholder="Generated if blank"></div>
                        <div class="sm:col-span-2"><label class="label-ucc" for="biography">Biography</label>
                            <textarea id="biography" name="biography" rows="3" class="input-ucc">{{ old('biography') }}</textarea>
                        </div>
                    </div>
                </details>
            </div>
            <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
                <button type="button" data-close class="btn-ucc-outline">Cancel</button>
                <button class="btn-ucc-gold">Add candidate</button>
            </div>
        </form>
    </dialog>
    {{-- Edit candidate dialog --}}
    <dialog id="candidateEditDialog" class="w-full max-w-2xl rounded-2xl p-0 backdrop:bg-ucc-navy/60">
        <form method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="editing_candidate" value="">
            <div class="flex items-center justify-between bg-ucc-navy px-6 py-4 text-white">
                <div>
                    <h2 class="text-lg font-bold">Edit candidate</h2>
                    <p class="text-sm text-ucc-gold-light" data-dialog-candidate></p>
                </div>
                <button type="button" data-close-edit class="rounded-lg p-1 hover:bg-white/10"
                    aria-label="Close"><x-icon name="x" class="h-6 w-6" /></button>
            </div>
            <div class="grid max-h-[70vh] gap-4 overflow-y-auto p-6 sm:grid-cols-2">
                <div class="flex items-center gap-4 sm:col-span-2">
                    <img data-edit-preview src="{{ asset('images/ucc.png') }}" alt=""
                        class="h-20 w-20 rounded-2xl bg-slate-100 object-cover">
                    <div class="flex-1"><label class="label-ucc" for="edit_photo">Photo <span
                                class="font-normal text-slate-400">(leave blank to keep current)</span></label><input
                            id="edit_photo" name="photo" type="file" accept="image/*"
                            class="input-ucc py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-ucc-navy file:px-3 file:py-1.5 file:text-white">
                    </div>
                </div>
                <div><label class="label-ucc" for="edit_first_name">First name</label><input id="edit_first_name"
                        name="first_name" required class="input-ucc"></div>
                <div><label class="label-ucc" for="edit_last_name">Last name</label><input id="edit_last_name"
                        name="last_name" required class="input-ucc"></div>
                <div><label class="label-ucc" for="edit_school_id">Index / staff number</label><input id="edit_school_id"
                        name="school_id" required class="input-ucc uppercase"></div>
                <div>
                    <label class="label-ucc" for="edit_ballot_number">Ballot number</label><input id="edit_ballot_number"
                        type="number" min="1" max="99" name="ballot_number" required class="input-ucc">
                    <p data-edit-locked class="mt-1 hidden text-xs text-slate-500">Has votes — ballot number is locked.</p>
                </div>
                <div class="sm:col-span-2"><label class="label-ucc" for="edit_teaser">Campaign slogan <span
                            class="font-normal text-slate-400">(optional)</span></label><input id="edit_teaser"
                        name="teaser" maxlength="160" class="input-ucc"></div>
                <details class="sm:col-span-2 rounded-xl border border-slate-200 p-3">
                    <summary class="cursor-pointer text-sm font-semibold text-ucc-navy">More details (optional)</summary>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div><label class="label-ucc" for="edit_team_name">Name shown on ballot</label><input
                                id="edit_team_name" name="team_name" class="input-ucc"
                                placeholder="Defaults to full name"></div>
                        <div><label class="label-ucc" for="edit_hall">Hall</label><select id="edit_hall" name="hall"
                                class="input-ucc">
                                <option value="">—</option>
                                @foreach ($halls as $code => $name)
                                    <option value="{{ $code }}">{{ $name }}</option>
                                @endforeach
                            </select></div>
                        <div><label class="label-ucc" for="edit_cgpa">CGPA</label><input id="edit_cgpa" name="cgpa"
                                type="number" step="0.01" class="input-ucc"></div>
                        <div class="sm:col-span-2"><label class="label-ucc" for="edit_biography">Biography</label>
                            <textarea id="edit_biography" name="biography" rows="3" class="input-ucc"></textarea>
                        </div>
                    </div>
                </details>
            </div>
            <div class="flex justify-end gap-3 border-t bg-slate-50 px-6 py-4">
                <button type="button" data-close-edit class="btn-ucc-outline">Cancel</button>
                <button class="btn-ucc-gold">Save changes</button>
            </div>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        (() => {
            const dialog = document.getElementById('candidateDialog');
            const form = dialog.querySelector('form');
            const open = (id, name) => {
                form.portfolio_id.value = id;
                dialog.querySelector('[data-dialog-portfolio]').textContent = name;
                dialog.showModal();
            };
            document.querySelectorAll('[data-add-candidate]').forEach((b) => b.addEventListener('click', () => open(b
                .dataset.addCandidate, b.dataset.portfolioName)));
            dialog.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => dialog.close()));
            form.photo.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) dialog.querySelector('[data-preview]').src = URL.createObjectURL(file);
            });

            const editDialog = document.getElementById('candidateEditDialog');
            const editForm = editDialog.querySelector('form');
            const fill = (values) => Object.entries(values).forEach(([key, value]) => {
                const field = editForm.elements[key];
                if (field && field.type !== 'file' && typeof value === 'string') field.value = value;
            });
            const openEdit = (button) => {
                const d = button.dataset;
                editForm.action = d.action;
                editForm.elements.editing_candidate.value = d.id;
                editDialog.querySelector('[data-dialog-candidate]').textContent = d.name;
                fill({
                    first_name: d.firstName,
                    last_name: d.lastName,
                    school_id: d.schoolId,
                    ballot_number: d.ballotNumber,
                    teaser: d.teaser,
                    team_name: d.teamName,
                    hall: d.hall,
                    cgpa: d.cgpa,
                    biography: d.biography,
                });
                editForm.elements.photo.value = '';
                editDialog.querySelector('[data-edit-preview]').src = d.photo;
                const locked = d.locked === '1';
                editForm.elements.ballot_number.readOnly = locked;
                editForm.elements.ballot_number.classList.toggle('bg-slate-100', locked);
                editDialog.querySelector('[data-edit-locked]').classList.toggle('hidden', !locked);
                editDialog.showModal();
            };
            document.querySelectorAll('[data-edit-candidate]').forEach((b) => b.addEventListener('click', () =>
                openEdit(b)));
            editDialog.querySelectorAll('[data-close-edit]').forEach((b) => b.addEventListener('click', () => editDialog
                .close()));
            editForm.photo.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) editDialog.querySelector('[data-edit-preview]').src = URL.createObjectURL(file);
            });
            // Re-open the edit dialog after a validation error, keeping what was typed.
            @if ($errors->any() && old('editing_candidate'))
                (() => {
                    const b = document.querySelector(
                        '[data-edit-candidate][data-id="{{ old('editing_candidate') }}"]');
                    if (b) {
                        openEdit(b);
                        fill(@json(old()));
                    }
                })();
            @endif


            // Re-open after a validation error so nothing typed is lost.
            @if ($errors->any() && old('portfolio_id'))
                open(@json(old('portfolio_id')), @json(optional($portfolios->firstWhere('id', (int) old('portfolio_id')))->name));
            @endif
        })();
    </script>
@endpush
