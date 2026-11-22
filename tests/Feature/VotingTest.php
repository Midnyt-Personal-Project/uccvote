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

class VotingTest extends TestCase
{
    use RefreshDatabase;

    private function poll(array $attrs = [], string $scope = ''): Poll
    {
        $poll = Poll::create(array_merge([
            'title' => 'SRC Elections '.uniqid(),
            'description' => 'Test',
            'start_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_time' => '23:59',
            'status' => 'active',
            'poll_type' => 'UCC GENERAL VOTING',
        ], $attrs));

        PollSettings::create([
            'poll_id' => $poll->id,
            'querystring' => $scope ?: $poll->poll_type,
            'all_portfolios' => '[]',
            'send_result_slips' => false,
        ]);

        return $poll;
    }

    private function candidate(Poll $poll, Portfolios $portfolio, array $attrs = []): Candidate
    {
        return Candidate::create(array_merge([
            'poll_id' => $poll->id,
            'portfolio_id' => $portfolio->id,
            'first_name' => 'Ama',
            'last_name' => 'Mensah',
            'ballot_number' => '1',
            'cgpa' => '3.5',
            'ghana_card_id' => 'GHA-1',
            'team_name' => 'Team A',
            'password' => bcrypt('x'),
            'school_id' => 'PS/'.uniqid(),
        ], $attrs));
    }

    private function portfolio(string $name = 'SRC PRESIDENT'): Portfolios
    {
        return Portfolios::create(['name' => $name.' '.uniqid(), 'type' => 'UCC GENERAL VOTING']);
    }

    private function voter(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['action' => 'verified'], $attrs));
    }

    public function test_vote_is_recorded_for_the_logged_in_voter_not_the_posted_user_id(): void
    {
        $poll = $this->poll();
        $president = $this->portfolio();
        $candidate = $this->candidate($poll, $president);
        $voter = $this->voter();
        $victim = $this->voter();

        $this->actingAs($voter)->post('/submit-vote', [
            'poll_id' => $poll->id,
            'user_id' => $victim->id,
            'votes' => [$president->id => (string) $candidate->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('votes', ['user_id' => $voter->id, 'candidate_id' => $candidate->id, 'portfolio_id' => $president->id]);
        $this->assertDatabaseMissing('votes', ['user_id' => $victim->id]);
    }

    public function test_candidate_from_another_poll_is_rejected(): void
    {
        $poll = $this->poll();
        $other = $this->poll();
        $president = $this->portfolio();
        $this->candidate($poll, $president);
        $foreign = $this->candidate($other, $president);

        $this->actingAs($this->voter())->post('/submit-vote', [
            'poll_id' => $poll->id,
            'votes' => [$president->id => (string) $foreign->id],
        ])->assertSessionHas('error');

        $this->assertSame(0, Votes::count());
    }

    public function test_voter_cannot_vote_twice_in_the_same_poll(): void
    {
        $poll = $this->poll();
        $pres = $this->portfolio();
        $a = $this->candidate($poll, $pres);
        $b = $this->candidate($poll, $pres, ['ballot_number' => '2']);
        // A second election keeps the voter logged in after the first ballot.
        $second = $this->poll();
        $this->candidate($second, $this->portfolio('SECRETARY'));
        $voter = $this->voter();

        $this->actingAs($voter)->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $a->id]]);
        $this->actingAs($voter)->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $b->id]])
            ->assertSessionHas('error');

        $this->assertSame(1, Votes::where('user_id', $voter->id)->count());
    }

    public function test_skip_is_stored_as_a_skip_candidate_of_that_portfolio(): void
    {
        $poll = $this->poll();
        $pres = $this->portfolio();
        $this->candidate($poll, $pres);
        $voter = $this->voter();

        $this->actingAs($voter)->get(route('ballot.show', $poll))->assertOk()->assertSee('Skip this portfolio');

        $this->actingAs($voter)->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => 'skip']]);

        $skip = Candidate::skips()->where('poll_id', $poll->id)->where('portfolio_id', $pres->id)->sole();
        $this->assertDatabaseHas('votes', ['user_id' => $voter->id, 'candidate_id' => $skip->id, 'votes_status' => 'skipped', 'votes' => 0]);
        $this->assertSame(1, $skip->votes()->count());
        // Skip options never show up as real candidates.
        $this->assertSame(1, Candidate::real()->where('poll_id', $poll->id)->count());
    }

    public function test_vote_slip_is_queued_without_skipped_portfolios(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $poll = $this->poll();
        $poll->pollSettings->update(['send_result_slips' => true]);
        $pres = $this->portfolio();
        $sec = $this->portfolio('SECRETARY');
        $a = $this->candidate($poll, $pres);
        $this->candidate($poll, $sec);
        $voter = $this->voter();

        $this->actingAs($voter)->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $a->id, $sec->id => 'skip']])
            ->assertRedirect('/voter-login');

        \Illuminate\Support\Facades\Mail::assertQueued(\App\Mail\VoteConfirmation::class,
            fn ($mail) => $mail->candidates->count() === 1 && $mail->candidates->first()->is($a));
    }

    public function test_skip_is_refused_when_the_poll_disallows_it(): void
    {
        $poll = $this->poll(['allow_skip' => false]);
        $pres = $this->portfolio();
        $this->candidate($poll, $pres);

        $this->actingAs($this->voter())->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => 'skip']])
            ->assertSessionHas('error');

        $this->assertSame(0, Votes::count());
    }

    public function test_ballot_must_answer_every_portfolio(): void
    {
        $poll = $this->poll();
        $pres = $this->portfolio();
        $sec = $this->portfolio('SECRETARY');
        $a = $this->candidate($poll, $pres);
        $this->candidate($poll, $sec);

        $this->actingAs($this->voter())->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $a->id]])
            ->assertSessionHas('error');

        $this->assertSame(0, Votes::count());
    }

    public function test_concurrent_elections_voter_stays_in_until_all_are_done(): void
    {
        $src = $this->poll();
        $hall = $this->poll(['poll_type' => 'HALL'], 'CASFORD');
        $p1 = $this->portfolio();
        $p2 = $this->portfolio('HALL PRESIDENT');
        $c1 = $this->candidate($src, $p1);
        $c2 = $this->candidate($hall, $p2, ['hall' => 'CASFORD']);
        $voter = $this->voter(['hall' => 'CASFORD']);

        $this->actingAs($voter)->get('/display/voting-card')->assertOk()->assertSee($src->title)->assertSee($hall->title);

        $this->actingAs($voter)->post('/submit-vote', ['poll_id' => $src->id, 'votes' => [$p1->id => (string) $c1->id]])
            ->assertRedirect(route('/display/voting-card'));
        $this->assertAuthenticatedAs($voter);
        $this->assertSame('verified', $voter->fresh()->action);

        $this->actingAs($voter)->post('/submit-vote', ['poll_id' => $hall->id, 'votes' => [$p2->id => (string) $c2->id]])
            ->assertRedirect('/voter-login');
        $this->assertGuest();
        $this->assertSame('voted', $voter->fresh()->action);
    }

    public function test_voter_who_voted_earlier_can_log_in_for_a_new_election(): void
    {
        $poll = $this->poll();
        $this->candidate($poll, $this->portfolio());
        $voter = $this->voter(['action' => 'voted', 'password' => 'secret-pw']);

        $this->post('/login/Voter', ['school_id' => $voter->school_id, 'password' => 'secret-pw'])
            ->assertRedirect('/display/voting-card');
    }

    public function test_hall_poll_is_not_open_to_other_halls(): void
    {
        $hall = $this->poll(['poll_type' => 'HALL'], 'CASFORD');
        $pres = $this->portfolio('HALL PRESIDENT');
        $c = $this->candidate($hall, $pres, ['hall' => 'CASFORD']);
        $outsider = $this->voter(['hall' => 'VALCO']);

        $this->actingAs($outsider)->get(route('ballot.show', $hall))->assertRedirect(route('/display/voting-card'));
        $this->actingAs($outsider)->post('/submit-vote', ['poll_id' => $hall->id, 'votes' => [$pres->id => (string) $c->id]]);

        $this->assertSame(0, Votes::count());
    }

    public function test_closed_poll_rejects_ballots(): void
    {
        $poll = $this->poll(['status' => 'complete']);
        $pres = $this->portfolio();
        $c = $this->candidate($poll, $pres);

        $this->actingAs($this->voter())->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $c->id]])
            ->assertSessionHas('error');

        $this->assertSame(0, Votes::count());
    }

    public function test_poll_past_its_end_time_rejects_ballots_even_if_still_marked_active(): void
    {
        $poll = $this->poll(['start_time' => now()->subHours(2)->format('H:i'), 'end_time' => now()->subMinute()->format('H:i')]);
        $pres = $this->portfolio();
        $c = $this->candidate($poll, $pres);

        $this->actingAs($this->voter())->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $c->id]])
            ->assertSessionHas('error');

        $this->assertSame(0, Votes::count());
    }

    public function test_staff_cannot_vote_in_student_election(): void
    {
        $poll = $this->poll();
        $pres = $this->portfolio();
        $c = $this->candidate($poll, $pres);
        $staff = $this->voter(['type' => 'staff', 'hall' => 'SPECIAL', 'Programs' => 'SM PERMANENT']);

        $this->actingAs($staff)->post('/submit-vote', ['poll_id' => $poll->id, 'votes' => [$pres->id => (string) $c->id]]);

        $this->assertSame(0, Votes::count());
    }
}
