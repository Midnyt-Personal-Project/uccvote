<?php

namespace App\Support;

use App\Models\Candidate;
use App\Models\Election_coalition;
use App\Models\Poll;
use App\Models\User;
use App\Models\Votes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Copies closed elections and their final tallies into the archive tables
 * (election_coalitions / candidate_coalitions), which back the results pages.
 */
class ResultsArchive
{
    /** @return Collection<int, Poll> closed polls not archived yet */
    public static function pending(): Collection
    {
        return Poll::with('pollSettings')->where('status', 'complete')->whereNotIn('id', Election_coalition::pluck('id'))->get();
    }

    /**
     * Only closed polls are archived; the top real candidate per portfolio is
     * marked winner. Skips are archived too so they appear in the results.
     */
    public static function archive(Collection $polls): void
    {
        DB::transaction(function () use ($polls) {
            foreach ($polls as $poll) {
                $votes = Votes::where('poll_id', $poll->id);
                $skipBreakdown = (clone $votes)->where('votes_status', 'skipped')
                    ->select('poll_type', DB::raw('COUNT(*) as c'))->groupBy('poll_type')->pluck('c', 'poll_type');

                DB::table('election_coalitions')->insert([
                    'id' => $poll->id,
                    'title' => $poll->title,
                    'description' => (string) $poll->description,
                    'start_time' => $poll->start_time,
                    'start_date' => $poll->start_date,
                    'end_time' => $poll->end_time,
                    'status' => 'complete',
                    'poll_type' => $poll->poll_type,
                    'all_portfolios' => (string) optional($poll->pollSettings)->all_portfolios,
                    'querystring' => (string) optional($poll->pollSettings)->querystring,
                    'votes_received' => (clone $votes)->where('votes_status', 'voted')->count(),
                    'votes_skipped' => (clone $votes)->where('votes_status', 'skipped')->count(),
                    'skipped_votes_breakdown' => json_encode($skipBreakdown),
                    'voters' => (clone $votes)->distinct('user_id')->count('user_id'),
                    'total_voters' => User::where('role', 'voter')->count(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $candidates = Candidate::with('portfolio')->withCount('votes')->where('poll_id', $poll->id)->get();
                $winners = $candidates->where('is_skip', false)->groupBy('portfolio_id')
                    ->map(fn ($group) => $group->sortByDesc('votes_count')->first()?->id);

                foreach ($candidates as $candidate) {
                    DB::table('candidate_coalitions')->insert([
                        'election_coalition_id' => $poll->id,
                        'name' => $candidate->is_skip ? 'Skipped' : trim(preg_replace('/\s+/', ' ', "{$candidate->first_name} {$candidate->middle_name} {$candidate->last_name}")),
                        'ballot_number' => $candidate->ballot_number,
                        'ghana_card_id' => $candidate->ghana_card_id,
                        'school_id' => $candidate->school_id,
                        'password' => $candidate->password,
                        'role' => $candidate->role,
                        'biography' => $candidate->biography,
                        'team_name' => $candidate->team_name,
                        'portfolio' => optional($candidate->portfolio)->name ?? 'Unknown',
                        'votes' => $candidate->votes_count,
                        'image_path' => $candidate->image_path,
                        'vote_status' => ($winners[$candidate->portfolio_id] ?? null) === $candidate->id && $candidate->votes_count > 0 ? 'winner' : 'loser',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
