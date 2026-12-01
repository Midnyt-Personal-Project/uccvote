<?php

namespace App\Http\Controllers;

use App\Events\pollStatus;
use App\Models\Candidate;
use App\Models\Poll;
use App\Models\PollSettings;
use App\Models\Portfolios;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\Votes;
use App\Support\Halls;
use App\Support\VoterEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Elections from start to finish in three steps:
 *   1. create (details, dates, who votes, ballot options)
 *   2. build the ballot (portfolios + candidates)
 *   3. open / pause / close
 * Several elections can run side by side.
 */
class ElectionController extends Controller
{
    public const TYPES = ['UCC GENERAL VOTING' => 'SRC / General', 'HALL' => 'Hall (JCRC)', 'DEPARTMENT' => 'Department', 'SPECIAL VOTING' => 'Staff (special voting)', 'GRASAG' => 'GRASAG', 'PTA' => 'PTA'];

    public const DISPLAY_FLAGS = [
        'display_ballot_numbers' => 'Show ballot numbers',
        'hide_profile_pictures' => 'Hide candidate photos on the ballot',
        'show_teaser' => 'Show campaign slogans',
        'allow_candidate_biographies' => 'Show biographies',
        'show_candidate_cgpa' => 'Show CGPA',
        'show_live_results' => 'Show live results to observers',
        'send_result_slips' => 'Email voters a vote slip',
        'hash_voter_names_Alphabet' => 'Public room: code candidate names as letters',
        'hash_voter_names_numbers' => 'Public room: code candidate names as numbers instead',
    ];

    public function index()
    {
        $polls = Poll::with('pollSettings')
            ->withCount(['candidates as candidates_count' => fn ($q) => $q->where('is_skip', false)])
            ->orderByRaw("CASE status WHEN 'active' THEN 0 WHEN 'inactive' THEN 1 ELSE 2 END")
            ->orderByDesc('start_date')
            ->get();

        return view('admin.elections.index', [
            'polls' => $polls,
            'turnout' => $this->turnout($polls->pluck('id')),
            'portfolios' => Portfolios::with('poll')->orderBy('type')->orderBy('display_order')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.elections.form', $this->formData(new Poll(['allow_skip' => true, 'start_date' => now()->toDateString()]), new PollSettings([
            'display_ballot_numbers' => true, 'send_result_slips' => true, 'hide_profile_pictures' => false,
            'hash_voter_names_Alphabet' => true, 'hash_voter_names_numbers' => false,
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validatePoll($request);

        $poll = DB::transaction(function () use ($request, $data) {
            $poll = Poll::create($data['poll'] + ['status' => 'inactive', 'image' => $this->storeImage($request, $data['poll']['poll_type'])]);
            PollSettings::create($data['settings'] + ['poll_id' => $poll->id, 'all_portfolios' => '[]']);

            return $poll;
        });

        $this->audit('Election created', $poll->title);

        return redirect()->route('elections.show', $poll)->with('success', 'Election created. Now add portfolios and candidates.');
    }

    public function show(Poll $poll)
    {
        $poll->load('pollSettings');
        $portfolios = $this->ballotPortfolios($poll);
        $candidates = Candidate::real()->where('poll_id', $poll->id)->withCount('votes')->orderByRaw('CAST(ballot_number AS UNSIGNED)')->get()->groupBy('portfolio_id');

        return view('admin.elections.show', [
            'poll' => $poll,
            'portfolios' => $portfolios,
            'candidates' => $candidates,
            'available' => Portfolios::whereNull('poll_id')->whereNotIn('id', $portfolios->pluck('id'))->orderBy('type')->orderBy('name')->get(),
            'ballots' => $poll->ballotsCast(),
            'eligible' => $this->eligibleEstimate($poll),
            'halls' => Halls::options(),
        ]);
    }

    public function edit(Poll $poll)
    {
        return view('admin.elections.form', $this->formData($poll, $poll->pollSettings ?? new PollSettings()));
    }

    public function update(Request $request, Poll $poll)
    {
        $data = $this->validatePoll($request);

        if ($request->hasFile('image')) {
            $data['poll']['image'] = $this->storeImage($request, $data['poll']['poll_type']);
        }

        $poll->update($data['poll']);
        PollSettings::updateOrCreate(['poll_id' => $poll->id], $data['settings'] + ['all_portfolios' => optional($poll->pollSettings)->all_portfolios ?? '[]']);

        if ($poll->allow_skip) {
            $this->ensureSkipOptions($poll);
        }

        $this->audit('Election updated', $poll->title);

        return redirect()->route('elections.show', $poll)->with('success', 'Election details saved.');
    }

    public function destroy(Poll $poll)
    {
        if ($poll->votes()->exists()) {
            return back()->with('error', 'This election already has votes and cannot be deleted. Close it instead.');
        }

        $title = $poll->title;
        Portfolios::where('poll_id', $poll->id)->delete();
        $poll->delete();
        $this->audit('Election deleted', $title);

        return redirect()->route('elections.index')->with('success', "{$title} deleted.");
    }

    public function updateStatus(Request $request, Poll $poll)
    {
        $data = $request->validate(['status' => 'required|in:active,inactive,complete']);

        if ($data['status'] === 'active' && ! Candidate::real()->where('poll_id', $poll->id)->exists()) {
            return back()->with('error', 'Add at least one candidate before opening this election.');
        }

        $update = ['status' => $data['status']];
        $note = '';

        // "Open" must actually let voters in. If the saved end time has passed,
        // extend it by the election's original length, starting now.
        if ($data['status'] === 'active') {
            $endsAt = $poll->endsAt();
            if ($endsAt && $endsAt->isPast()) {
                $startsAt = $poll->startsAt();
                $minutes = ($startsAt && $startsAt->lt($endsAt))
                    ? (int) $startsAt->diffInMinutes($endsAt)
                    : 60;
                $newEnd = now()->addMinutes(max($minutes, 15));

                $update['end_date'] = $newEnd->toDateString();
                $update['end_time'] = $newEnd->format('H:i');
                $note = " End time extended to {$newEnd->format('j M Y, g:i a')}.";
            }
        }

        $poll->update($update);
        $this->audit('Election status', "{$poll->title} set to {$data['status']}.$note");

        try {
            broadcast(new pollStatus($poll->id, $data['status'], Auth::user()->role));
        } catch (Throwable $e) {
            Log::warning('Poll status broadcast failed: '.$e->getMessage());
        }

        $label = ['active' => 'opened', 'inactive' => 'paused', 'complete' => 'closed'][$data['status']];

        // Closing an election: go to its page and prompt for the official results.
        if ($data['status'] === 'complete') {
            return redirect()->route('elections.show', $poll)->with('success', "{$poll->title} closed.")->with('results_prompt', true);
        }

        return back()->with('success', "{$poll->title} {$label}.");
    }

    /* ------------------------------------------------------------------
     | Ballot: portfolios and candidates
     * ----------------------------------------------------------------- */

    public function addPortfolio(Request $request, Poll $poll)
    {
        $data = $request->validate([
            'portfolio_id' => 'nullable|integer|exists:portfolios,id',
            'name' => 'nullable|required_without:portfolio_id|string|max:120',
        ]);

        $portfolio = isset($data['portfolio_id'])
            ? Portfolios::findOrFail($data['portfolio_id'])
            : Portfolios::firstOrCreate(
                ['poll_id' => $poll->id, 'name' => Str::upper(trim($data['name']))],
                ['type' => $poll->poll_type]
            );

        $names = $this->portfolioNames($poll);
        if (! in_array($portfolio->name, $names, true)) {
            $names[] = $portfolio->name;
            $this->savePortfolioNames($poll, $names);
        }

        return back()->with('success', "{$portfolio->name} added to the ballot.");
    }

    public function removePortfolio(Poll $poll, Portfolios $portfolio)
    {
        if (Candidate::real()->where('poll_id', $poll->id)->where('portfolio_id', $portfolio->id)->exists()) {
            return back()->with('error', 'Remove its candidates first.');
        }

        Candidate::skips()->where('poll_id', $poll->id)->where('portfolio_id', $portfolio->id)->whereDoesntHave('votes')->delete();
        $this->savePortfolioNames($poll, array_values(array_diff($this->portfolioNames($poll), [$portfolio->name])));

        if ($portfolio->poll_id == $poll->id && ! $portfolio->candidates()->exists()) {
            $portfolio->delete();
        }

        return back()->with('success', 'Portfolio removed from the ballot.');
    }

    public function storeCandidate(Request $request, Poll $poll)
    {
        $data = $request->validate([
            'portfolio_id' => 'required|integer|exists:portfolios,id',
            'first_name' => 'required|string|max:80',
            'last_name' => 'required|string|max:80',
            'middle_name' => 'nullable|string|max:80',
            'team_name' => 'nullable|string|max:120',
            'school_id' => 'required|string|max:50',
            'ballot_number' => 'required|integer|min:1|max:99',
            'teaser' => 'nullable|string|max:160',
            'biography' => 'nullable|string|max:3000',
            'hall' => 'nullable|string|max:50',
            'cgpa' => 'nullable|numeric|min:0|max:100',
            'ghana_card_id' => 'nullable|string|max:40',
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'password' => 'nullable|string|min:6|max:60',
        ]);

        $taken = Candidate::real()->where('poll_id', $poll->id)->where('portfolio_id', $data['portfolio_id'])->where('ballot_number', (string) $data['ballot_number'])->exists();
        if ($taken) {
            return back()->withInput()->with('error', "Ballot number {$data['ballot_number']} is already used for that portfolio.");
        }

        $password = $data['password'] ?: Str::password(10, symbols: false);

        $candidate = Candidate::create([
            'poll_id' => $poll->id,
            'portfolio_id' => $data['portfolio_id'],
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'],
            'team_name' => $data['team_name'] ?: trim("{$data['first_name']} {$data['last_name']}"),
            'school_id' => strtoupper($data['school_id']),
            'ballot_number' => (string) $data['ballot_number'],
            'teaser' => $data['teaser'] ?? null,
            'biography' => $data['biography'] ?? null,
            'hall' => $data['hall'] ?? null,
            'cgpa' => (string) ($data['cgpa'] ?? '0'),
            'ghana_card_id' => $data['ghana_card_id'] ?? 'N/A',
            'image_path' => $request->file('photo')->store('candidates', 'public'),
            'password' => bcrypt($password),
            'role' => 'candidate',
        ]);

        if ($poll->allow_skip) {
            Candidate::skipOptionFor($poll->id, (int) $data['portfolio_id']);
        }

        $this->audit('Candidate added', "{$candidate->first_name} {$candidate->last_name} to {$poll->title}");

        return back()->with('success', "{$candidate->first_name} {$candidate->last_name} added. Candidate portal login: {$candidate->school_id} / {$password}");
    }

    public function destroyCandidate(Poll $poll, Candidate $candidate)
    {
        abort_unless($candidate->poll_id == $poll->id && ! $candidate->is_skip, 404);

        if ($candidate->votes()->exists()) {
            return back()->with('error', 'This candidate already has votes and cannot be removed.');
        }

        Storage::disk('public')->delete((string) $candidate->image_path);
        $candidate->delete();
        $this->audit('Candidate removed', "{$candidate->first_name} {$candidate->last_name} from {$poll->title}");

        return back()->with('success', 'Candidate removed.');
    }

    /* ------------------------------------------------------------------
     | Nomination rules (portfolio level)
     * ----------------------------------------------------------------- */

    public function updatePortfolioRules(Request $request, Portfolios $portfolio)
    {
        $data = $request->validate([
            'poll_id' => 'nullable|integer|exists:polls,id',
            'min_cgpa' => 'nullable|numeric|min:0|max:4',
            'display_order' => 'nullable|integer|min:0|max:1000',
        ]);

        $portfolio->update([
            'poll_id' => $data['poll_id'] ?? null,
            'nomination_open' => $request->boolean('nomination_open'),
            'requires_running_mate' => $request->boolean('requires_running_mate'),
            'min_cgpa' => $data['min_cgpa'] ?? null,
            'display_order' => $data['display_order'] ?? 0,
        ]);

        $this->audit('Nomination rules', "{$portfolio->name}: nominations ".($portfolio->nomination_open ? 'open' : 'closed').'.');

        return back()->with('success', "Nomination rules for {$portfolio->name} saved.");
    }

    /* ------------------------------------------------------------------
     | Live
     * ----------------------------------------------------------------- */

    /** Public: which elections are open now (no counts, no voter data). */
    public function openPublic()
    {
        return response()->json(
            Poll::where('status', 'active')->orderBy('start_date')->get()->filter->isOpen()->values()->map(fn (Poll $poll) => [
                'id' => $poll->id,
                'title' => $poll->title,
                'type' => $poll->poll_type,
                'ends_at' => optional($poll->endsAt())->toIso8601String(),
            ])
        );
    }

    public function live()
    {
        return view('admin.elections.live', [
            'stats' => $this->stats(),
            'halls' => $this->hallTurnout(),
        ]);
    }

    public function liveStats()
    {
        return response()->json(['polls' => $this->stats(), 'halls' => $this->hallTurnout()]);
    }

    /** Per-poll turnout (and tallies where the viewer may see them). */
    private function stats(): array
    {
        $user = Auth::user();
        $polls = Poll::with('pollSettings')->whereIn('status', ['active', 'complete'])->orderByDesc('status')->orderByDesc('start_date')->limit(12)->get();

        return $polls->map(function (Poll $poll) use ($user) {
            $showTallies = $poll->status === 'complete'
                || $user->hasRole('admin', 'moderator', 'super_moderator')
                || optional($poll->pollSettings)->show_live_results;

            $tallies = [];
            if ($showTallies) {
                $tallies = Candidate::with('portfolio')
                    ->where('poll_id', $poll->id)
                    ->withCount('votes')
                    ->get()
                    ->groupBy(fn ($c) => optional($c->portfolio)->name ?? 'Portfolio')
                    ->map(fn ($group) => $group->sortByDesc('votes_count')->map(fn ($c) => [
                        'id' => $c->id,
                        'name' => $c->is_skip ? 'Skipped' : trim("{$c->first_name} {$c->last_name}"),
                        'number' => $c->is_skip ? null : $c->ballot_number,
                        'photo' => $c->is_skip || ! $c->image_path ? null : asset('storage/'.$c->image_path),
                        'is_skip' => (bool) $c->is_skip,
                        'votes' => $c->votes_count,
                    ])->values())
                    ->all();
            }

            return [
                'id' => $poll->id,
                'title' => $poll->title,
                'type' => $poll->poll_type,
                'status' => $poll->status,
                'ends_at' => optional($poll->endsAt())->toIso8601String(),
                'ballots' => $poll->ballotsCast(),
                'skipped' => Votes::where('poll_id', $poll->id)->where('votes_status', 'skipped')->count(),
                'tallies' => $tallies,
                'tallies_hidden' => ! $showTallies,
            ];
        })->all();
    }

    /** Voters who have finished, per hall (for the strong room view). */
    private function hallTurnout(): array
    {
        return User::where('role', 'voter')
            ->select('hall', DB::raw('COUNT(*) as total'), DB::raw("SUM(CASE WHEN action = 'voted' THEN 1 ELSE 0 END) as voted"), DB::raw("SUM(CASE WHEN action IN ('verified','voted') THEN 1 ELSE 0 END) as verified"))
            ->groupBy('hall')
            ->orderBy('hall')
            ->get()
            ->map(fn ($row) => [
                'code' => $row->hall,
                'name' => Halls::name($row->hall),
                'logo' => Halls::logo($row->hall),
                'total' => (int) $row->total,
                'verified' => (int) $row->verified,
                'voted' => (int) $row->voted,
            ])->all();
    }

    /* ------------------------------------------------------------------
     | Helpers
     * ----------------------------------------------------------------- */

    private function validatePoll(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'poll_type' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 &\'()\-]+$/'],
            'description' => 'nullable|string|max:2000',
            'start_date' => 'required|date',
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'audience' => 'nullable|in:students,staff,all',
            'scope' => 'required|in:all,hall,department,staff_groups',
            'scope_hall' => 'nullable|required_if:scope,hall|string|max:50',
            'scope_department' => 'nullable|required_if:scope,department|string|max:255',
            'scope_groups' => 'nullable|required_if:scope,staff_groups|array',
            'scope_groups.*' => 'in:SM,SS,JS',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $type = strtoupper(trim($data['poll_type']));
        $startsAt = \Carbon\Carbon::parse($data['start_date'].' '.$data['start_time']);
        $endsAt = \Carbon\Carbon::parse(($data['end_date'] ?? $data['start_date']).' '.$data['end_time']);
        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['end_time' => 'The election must end after it starts.']);
        }

        $querystring = match ($data['scope']) {
            'hall' => strtoupper($data['scope_hall']),
            'department' => $data['scope_department'],
            'staff_groups' => implode(' ', array_merge($data['scope_groups'], ['PERMANENT'])),
            default => $type,
        };

        $settings = ['querystring' => $querystring];
        foreach (array_keys(self::DISPLAY_FLAGS) as $flag) {
            $settings[$flag] = $request->boolean($flag);
        }

        return [
            'poll' => [
                'title' => $data['title'],
                'poll_type' => $type,
                'description' => $data['description'] ?? '',
                'start_date' => $data['start_date'],
                'start_time' => $data['start_time'],
                'end_date' => $data['end_date'] ?? null,
                'end_time' => $data['end_time'],
                'audience' => $data['audience'] ?: null,
                'allow_skip' => $request->boolean('allow_skip'),
            ],
            'settings' => $settings,
        ];
    }

    private function formData(Poll $poll, PollSettings $settings): array
    {
        $qs = (string) $settings->querystring;
        $scope = 'all';
        if ($qs !== '' && strcasecmp($qs, (string) $poll->poll_type) !== 0) {
            $scope = array_key_exists(strtoupper($qs), Halls::ALL) ? 'hall' : (preg_match('/^(SM|SS|JS)( (SM|SS|JS))* PERMANENT$/', $qs) ? 'staff_groups' : 'department');
        }

        return [
            'poll' => $poll,
            'settings' => $settings,
            'scope' => $scope,
            'types' => \App\Support\ElectionTypes::all(),
            'flags' => self::DISPLAY_FLAGS,
            'halls' => Halls::options(),
            // Every department/programme that actually exists in the voter records.
            'programmes' => User::where('role', 'voter')
                ->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', 'staff'))
                ->whereNotNull('Programs')
                ->where('Programs', '!=', '')
                ->distinct()
                ->orderBy('Programs')
                ->pluck('Programs'),
        ];
    }

    private function storeImage(Request $request, string $type): string
    {
        if ($request->hasFile('image')) {
            return $request->file('image')->store('election', 'public');
        }

        return match ($type) {
            'DEPARTMENT' => 'default_image/department.jpg',
            'HALL' => 'default_image/hall.jpg',
            'SPECIAL VOTING' => 'default_image/special_voting.jpg',
            default => 'default_image/ucc_general_voting.jpg',
        };
    }

    /** Portfolios on this poll's ballot, in ballot order. */
    private function ballotPortfolios(Poll $poll)
    {
        $names = $this->portfolioNames($poll);
        $usedIds = Candidate::where('poll_id', $poll->id)->distinct()->pluck('portfolio_id');

        return Portfolios::where('poll_id', $poll->id)
            ->orWhereIn('id', $usedIds)
            ->orWhere(fn ($q) => $q->whereNull('poll_id')->whereIn('name', $names))
            ->get()
            ->unique('id')
            ->sortBy(fn ($p) => [array_search($p->name, $names) === false ? PHP_INT_MAX : array_search($p->name, $names), $p->display_order, $p->id])
            ->values();
    }

    private function portfolioNames(Poll $poll): array
    {
        return json_decode((string) optional($poll->pollSettings)->all_portfolios, true) ?: [];
    }

    private function savePortfolioNames(Poll $poll, array $names): void
    {
        PollSettings::updateOrCreate(['poll_id' => $poll->id], ['all_portfolios' => json_encode(array_values($names)), 'querystring' => optional($poll->pollSettings)->querystring ?? $poll->poll_type]);
        $poll->unsetRelation('pollSettings');
    }

    private function ensureSkipOptions(Poll $poll): void
    {
        Candidate::real()->where('poll_id', $poll->id)->distinct()->pluck('portfolio_id')
            ->each(fn ($portfolioId) => Candidate::skipOptionFor($poll->id, $portfolioId));
    }

    /** Rough count of voters this poll is open to (for the checklist). */
    private function eligibleEstimate(Poll $poll): int
    {
        return VoterEligibility::eligibleQuery($poll)->count();
    }

    private function turnout($pollIds)
    {
        return Votes::select('poll_id', DB::raw('COUNT(DISTINCT user_id) as ballots'))
            ->whereIn('poll_id', $pollIds)
            ->groupBy('poll_id')
            ->pluck('ballots', 'poll_id');
    }

    private function audit(string $action, string $details): void
    {
        $user = Auth::user();
        UserActivity::create([
            'session_id' => session()->getId(),
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'action' => $action,
            'details' => $details,
        ]);
    }
}
