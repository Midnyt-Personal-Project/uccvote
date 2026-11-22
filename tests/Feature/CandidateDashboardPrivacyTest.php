<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Poll;
use App\Models\PollSettings;
use App\Models\Portfolios;
use App\Models\User;
use App\Models\Votes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Candidates must never see tallies (or the ordering of rivals) while voting
 * is open — knowing the standings would tell them whether they are winning.
 */
class CandidateDashboardPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function poll(string $status): Poll
    {
        $poll = Poll::create([
            'title' => 'SRC Elections',
            'description' => 'Test',
            'start_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'status' => $status,
            'poll_type' => 'UCC GENERAL VOTING',
        ]);

        PollSettings::create([
            'poll_id' => $poll->id,
            'querystring' => $poll->poll_type,
            'all_portfolios' => '[]',
            'send_result_slips' => false,
            'show_live_results' => true,
        ]);

        return $poll;
    }

    private function candidate(Poll $poll, Portfolios $portfolio, string $name): Candidate
    {
        return Candidate::create([
            'poll_id' => $poll->id,
            'portfolio_id' => $portfolio->id,
            'first_name' => $name,
            'last_name' => 'Aspirant',
            'ballot_number' => '1',
            'cgpa' => '3.5',
            'ghana_card_id' => 'GHA-'.uniqid(),
            'team_name' => 'Team '.$name,
            'password' => bcrypt('x'),
            'school_id' => 'PS/'.uniqid(),
        ]);
    }

    private function castVotes(Candidate $candidate, Portfolios $portfolio, int $count): void
    {
        $voters = User::factory()->count($count)->create(['action' => 'verified']);

        foreach ($voters as $voter) {
            Votes::create([
                'poll_id' => $candidate->poll_id,
                'candidate_id' => $candidate->id,
                'portfolio_id' => $portfolio->id,
                'user_id' => $voter->id,
                'poll_type' => 'UCC GENERAL VOTING',
                'votes' => 1,
                'votes_status' => 'voted',
            ]);
        }
    }

    public function test_candidate_cannot_see_standings_while_voting_is_open(): void
    {
        $poll = $this->poll('active');
        $portfolio = Portfolios::create(['name' => 'SRC PRESIDENT', 'type' => 'UCC GENERAL VOTING']);
        $me = $this->candidate($poll, $portfolio, 'Kofi');
        $rival = $this->candidate($poll, $portfolio, 'Ama');

        $this->castVotes($me, $portfolio, 2);
        $this->castVotes($rival, $portfolio, 5);

        $this->actingAs($me, 'candidates')
            ->get('/camp')
            ->assertOk()
            ->assertSee('Hidden')
            ->assertSee('Results appear here when voting closes.')
            ->assertDontSee('Current standing');
    }

    public function test_candidate_sees_standings_once_voting_closes(): void
    {
        $poll = $this->poll('complete');
        $portfolio = Portfolios::create(['name' => 'SRC PRESIDENT', 'type' => 'UCC GENERAL VOTING']);
        $me = $this->candidate($poll, $portfolio, 'Kofi');
        $rival = $this->candidate($poll, $portfolio, 'Ama');

        $this->castVotes($me, $portfolio, 2);
        $this->castVotes($rival, $portfolio, 5);

        $this->actingAs($me, 'candidates')
            ->get('/camp')
            ->assertOk()
            ->assertSee('Current standing')
            ->assertDontSee('Hidden');
    }
}
