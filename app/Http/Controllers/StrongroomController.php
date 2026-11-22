<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Votes;
use App\Support\Halls;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Candidate dashboard ("camp"). The old strong-room pages are replaced by
 * the live monitor (ElectionController::live).
 */
class StrongroomController extends Controller
{
    public function camp()
    {
        /** @var Candidate $candidate */
        $candidate = Auth::guard('candidates')->user()->load('poll.pollSettings', 'portfolio');
        $poll = $candidate->poll;

        // Candidates never see live tallies: the counts, and even the order of
        // the list, would tell them whether they are winning while voting is
        // still open. show_live_results only applies to observers in the room.
        $showResults = $poll && $poll->status === 'complete';

        $rivals = Candidate::where('poll_id', $candidate->poll_id)
            ->where('portfolio_id', $candidate->portfolio_id)
            ->when(
                $showResults,
                fn ($q) => $q->withCount('votes')->orderByDesc('votes_count'),
                // Ballot order, so the list itself does not reveal standings.
                fn ($q) => $q->orderBy('ballot_number'),
            )
            ->get();

        $byHall = $showResults
            ? Votes::where('candidate_id', $candidate->id)
                ->join('users', 'votes.user_id', '=', 'users.id')
                ->select('users.hall', DB::raw('COUNT(*) as total'))
                ->groupBy('users.hall')->orderByDesc('total')->get()
                ->map(fn ($r) => ['name' => Halls::name($r->hall), 'logo' => Halls::logo($r->hall), 'total' => (int) $r->total])
            : collect();

        return view('candidate.dashboard', [
            'candidate' => $candidate,
            'poll' => $poll,
            'showResults' => $showResults,
            'rivals' => $rivals,
            'myVotes' => $showResults ? ($rivals->firstWhere('id', $candidate->id)?->votes_count ?? 0) : null,
            'ballots' => $poll ? $poll->ballotsCast() : 0,
            'byHall' => $byHall,
        ]);
    }
}
