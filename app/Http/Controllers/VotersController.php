<?php

namespace App\Http\Controllers;

use App\Events\LogUserOutFromStrongRoom;
use App\Events\PollTurnoutUpdated;
use App\Events\UpdateNonVoterCount;
use App\Events\UpdateSkippedCount;
use App\Events\UpdateVoterCount;
use App\Events\VoteUpdated;
use App\Mail\VoteConfirmation;
use App\Models\Candidate;
use App\Models\Poll;
use App\Models\Portfolios;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\Votes;
use App\Support\VoterEligibility;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class VotersController extends Controller
{
    /** Cards for every election the voter can take part in right now. */
    public function displayCards()
    {
        $user = auth()->user();
        $polls = VoterEligibility::eligiblePolls($user);
        $votedIds = Votes::where('user_id', $user->id)->whereIn('poll_id', $polls->pluck('id'))->distinct()->pluck('poll_id')->all();

        return view('voter.elections', [
            'polls' => $polls,
            'votedIds' => $votedIds,
        ]);
    }

    /** Legacy URL (/voter/{poll_type}): send the voter to their next ballot of that type. */
    public function voterPage($pollType)
    {
        $poll = VoterEligibility::pendingPolls(auth()->user())->firstWhere('poll_type', $pollType);

        if (! $poll) {
            return redirect()->route('/display/voting-card')->with('error', 'You have no open ballot for that election.');
        }

        return redirect()->route('ballot.show', $poll);
    }

    public function ballot(Poll $poll)
    {
        $user = auth()->user();

        if ($response = $this->guardBallot($user, $poll)) {
            return $response;
        }

        [$portfolios, $candidates] = $this->ballotFor($poll, $user);

        if ($portfolios->isEmpty()) {
            return redirect()->route('/display/voting-card')->with('error', 'This ballot has no candidates yet.');
        }

        return view('voter.ballot', [
            'poll' => $poll,
            'portfolios' => $portfolios,
            'candidates' => $candidates,
        ]);
    }

    public function submitVote(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'poll_id' => 'required|integer',
            'votes' => 'required|array|min:1',
            'votes.*' => 'required|string|max:20',
        ]);

        $poll = Poll::with('pollSettings')->findOrFail($data['poll_id']);

        if ($response = $this->guardBallot($user, $poll)) {
            return $response;
        }

        [$portfolios, $candidates] = $this->ballotFor($poll, $user);

        // Build the ballot strictly from what this poll offers.
        $choices = [];
        foreach ($portfolios as $portfolio) {
            $value = $data['votes'][$portfolio->id] ?? null;

            if ($value === null) {
                return back()->with('error', "Please choose a candidate or skip for {$portfolio->name}.");
            }

            $candidate = $candidates->get($portfolio->id, collect())
                ->first(fn (Candidate $c) => ($value === 'skip' && $c->is_skip) || (string) $c->id === $value);

            if (! $candidate) {
                Log::warning('Ballot contained an option not on this poll', ['user_id' => $user->id, 'poll_id' => $poll->id, 'portfolio_id' => $portfolio->id, 'value' => $value]);

                return back()->with('error', 'Your ballot contained an invalid choice. Please try again.');
            }

            $choices[] = [$portfolio, $candidate];
        }

        if (count($data['votes']) !== count($choices)) {
            return back()->with('error', 'Your ballot contained an invalid portfolio. Please try again.');
        }

        try {
            DB::transaction(function () use ($user, $poll, $choices) {
                // Serialise this voter's submissions so a double click cannot vote twice.
                User::whereKey($user->id)->lockForUpdate()->first();

                if (VoterEligibility::hasVoted($user, $poll)) {
                    throw new \DomainException('already-voted');
                }

                foreach ($choices as [$portfolio, $candidate]) {
                    Votes::create([
                        'poll_id' => $poll->id,
                        'candidate_id' => $candidate->id,
                        'portfolio_id' => $portfolio->id,
                        'user_id' => $user->id,
                        'poll_type' => $portfolio->name,
                        'votes' => $candidate->is_skip ? 0 : 1,
                        'votes_status' => $candidate->is_skip ? 'skipped' : 'voted',
                    ]);
                }
            });
        } catch (\DomainException|QueryException $e) {
            if ($e instanceof QueryException && ! str_contains(strtolower($e->getMessage()), 'unique')) {
                Log::error('Vote submission failed', ['user_id' => $user->id, 'poll_id' => $poll->id, 'error' => $e->getMessage()]);

                return back()->with('error', 'We could not record your vote. Please try again.');
            }

            return redirect()->route('/display/voting-card')->with('error', 'You have already voted in this election.');
        }

        $this->logUserActivity($user, 'vote', "Voted in {$poll->title}.");
        $this->afterBallot($request, $user, $poll, collect($choices)->pluck(1));

        if (VoterEligibility::pendingPolls($user)->isEmpty()) {
            return $this->finishVoting($request, $user);
        }

        return redirect()->route('/display/voting-card')->with('success', "Your vote for {$poll->title} has been recorded. You have more elections to vote in.");
    }

    public function checkUserVoteStatus(Request $request, $pollId)
    {
        return response()->json([
            'has_voted' => Votes::where('poll_id', $pollId)->where('user_id', $request->user()->id)->exists(),
        ]);
    }

    /** Redirect if the voter may not see or submit this ballot. */
    private function guardBallot(User $user, Poll $poll)
    {
        $poll->loadMissing('pollSettings');

        if (! $poll->isOpen()) {
            return redirect()->route('/display/voting-card')->with('error', "{$poll->title} is not open for voting.");
        }

        if (! VoterEligibility::canVoteIn($user, $poll)) {
            Log::warning('Voter tried to open a ballot they are not eligible for', ['user_id' => $user->id, 'poll_id' => $poll->id]);

            return redirect()->route('/display/voting-card')->with('error', 'You are not eligible to vote in that election.');
        }

        if (VoterEligibility::hasVoted($user, $poll)) {
            return redirect()->route('/display/voting-card')->with('error', 'You have already voted in this election.');
        }

        return null;
    }

    /**
     * Portfolios and candidates on this poll's ballot. Each portfolio also
     * gets its "Skip" option (stored as a candidate) when the poll allows it.
     *
     * @return array{0: Collection<int, Portfolios>, 1: Collection<int, Collection<int, Candidate>>}
     */
    private function ballotFor(Poll $poll, User $user): array
    {
        $real = Candidate::real()
            ->where('poll_id', $poll->id)
            ->when($poll->poll_type === 'HALL', fn ($q) => $q->where('hall', $user->hall))
            ->orderByRaw('CAST(ballot_number AS UNSIGNED)')
            ->get();

        if ($real->isEmpty()) {
            return [collect(), collect()];
        }

        $order = json_decode((string) optional($poll->pollSettings)->all_portfolios, true) ?: [];
        $portfolios = Portfolios::whereIn('id', $real->pluck('portfolio_id')->unique())
            ->get()
            ->sortBy(fn ($p) => [array_search($p->name, $order) === false ? PHP_INT_MAX : array_search($p->name, $order), $p->display_order, $p->id])
            ->values();

        $candidates = $real->groupBy('portfolio_id');

        if ($poll->allow_skip) {
            foreach ($portfolios as $portfolio) {
                $candidates[$portfolio->id] = $candidates->get($portfolio->id, collect())
                    ->push(Candidate::skipOptionFor($poll->id, $portfolio->id));
            }
        }

        return [$portfolios, $candidates];
    }

    /** Live updates and the optional e-mailed vote slip. Never blocks the vote. */
    private function afterBallot(Request $request, User $user, Poll $poll, Collection $chosen): void
    {
        try {
            foreach ($chosen as $candidate) {
                broadcast(new VoteUpdated($candidate->id, Votes::where('candidate_id', $candidate->id)->count()));
            }
            broadcast(new PollTurnoutUpdated($poll->id, $poll->ballotsCast()));
        } catch (Throwable $e) {
            Log::warning('Live vote broadcast failed: '.$e->getMessage());
        }

        if ($user->email && optional($poll->pollSettings)->send_result_slips) {
            try {
                $real = new EloquentCollection($chosen->reject(fn ($c) => $c->is_skip)->values()->all());
                $real->load('portfolio');
                Mail::to($user->email)->queue(new VoteConfirmation(
                    $user,
                    $poll->only(['id', 'title', 'poll_type', 'start_date']),
                    $real,
                    $request->ip()
                ));
            } catch (Throwable $e) {
                Log::warning('Vote slip could not be queued: '.$e->getMessage());
            }
        }
    }

    /** Voter has finished every open election: mark, notify the strong room, sign out. */
    private function finishVoting(Request $request, User $user)
    {
        $user->update(['action' => 'voted']);

        try {
            $voted = User::where('role', 'voter')->where('hall', $user->hall)->where('action', 'voted')->count();
            $notVoted = User::where('role', 'voter')->where('hall', $user->hall)->where('action', '!=', 'voted')->count();
            broadcast(new UpdateVoterCount($user->hall, $voted));
            broadcast(new UpdateNonVoterCount($user->hall, $notVoted));
            broadcast(new LogUserOutFromStrongRoom($user->school_id, $user->hall));
            broadcast(new UpdateSkippedCount($user->hall, Votes::where('votes_status', 'skipped')->count()));
            \App\Support\Presence::announce($user, \App\Support\Presence::DONE);
        } catch (Throwable $e) {
            Log::warning('Strong room broadcast failed: '.$e->getMessage());
        }

        $this->logUserActivity($user, 'Logout', 'Completed voting in all open elections.');

        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/voter-login')->with('success', 'Thank you! You have voted in all open elections and have been signed out.');
    }

    protected function logUserActivity(User $user, string $action, string $details)
    {
        UserActivity::create([
            'session_id' => session()->getId(),
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'action' => $action,
            'details' => $details,
        ]);
    }
}
