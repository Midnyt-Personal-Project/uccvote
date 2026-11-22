<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Poll;
use App\Models\PollSettings;
use App\Models\Portfolios;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CandidateSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The production app uses database sessions. Force them here so the
        // sessions.user_id write is exercised with foreign keys enabled.
        config(['session.driver' => 'database', 'session.table' => 'sessions']);
        app('session')->forgetDrivers();
    }

    public function test_sessions_user_id_is_not_constrained_to_users(): void
    {
        $foreign = collect(Schema::getForeignKeys('sessions'))
            ->first(fn (array $key) => in_array('user_id', $key['columns'] ?? [], true));

        $this->assertNull($foreign, 'Sessions are shared by web users, candidates and ticket holders.');
    }

    public function test_candidate_can_log_in_and_open_camp_with_database_sessions(): void
    {
        $poll = Poll::create([
            'title' => 'SRC Elections',
            'description' => 'Test',
            'start_date' => now()->toDateString(),
            'start_time' => '00:00',
            'end_date' => now()->addHour()->toDateString(),
            'end_time' => now()->addHour()->format('H:i'),
            'status' => 'active',
            'poll_type' => 'UCC GENERAL VOTING',
        ]);

        PollSettings::create([
            'poll_id' => $poll->id,
            'querystring' => $poll->poll_type,
            'all_portfolios' => '[]',
            'send_result_slips' => false,
            'show_live_results' => true,
        ]);

        $portfolio = Portfolios::create(['name' => 'SRC PRESIDENT', 'type' => 'UCC GENERAL VOTING']);

        $candidate = Candidate::create([
            'poll_id' => $poll->id,
            'portfolio_id' => $portfolio->id,
            'first_name' => 'Test',
            'last_name' => 'Candidate',
            'ballot_number' => '1',
            'cgpa' => '3.5',
            'ghana_card_id' => 'GHA-TEST-001',
            'team_name' => 'Team Test',
            'school_id' => 'PS/TEST/001',
            'password' => Hash::make('secret123'),
        ]);

        // This is the exact mismatch that caused the 500: candidate ID 23 did
        // not exist in users, but was written to sessions.user_id.
        $this->assertFalse(DB::table('users')->where('id', $candidate->id)->exists());

        $this->post(route('loginCandidate'), [
            'school_id' => $candidate->school_id,
            'password' => 'secret123',
        ])->assertRedirect('/camp');

        $sessionId = session()->getId();

        $this->get('/camp')->assertOk();

        $session = DB::table('sessions')->where('id', $sessionId)->first();
        $this->assertNotNull($session);
        $this->assertNull($session->user_id, 'Candidate sessions must not be attributed to a user ID.');
    }
}
