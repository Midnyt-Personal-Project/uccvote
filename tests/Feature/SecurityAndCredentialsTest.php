<?php

namespace Tests\Feature;

use App\Jobs\DispatchVoterCredentials;
use App\Jobs\SendVoterCredentials;
use App\Models\Nominee;
use App\Models\Poll;
use App\Models\PollSettings;
use App\Models\supporters;
use App\Models\User;
use App\Support\VoterCredentials;
use App\Support\VoterEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityAndCredentialsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'action' => null]);
    }

    public function test_voters_cannot_reach_admin_pages(): void
    {
        $voter = User::factory()->create(['action' => 'verified']);

        foreach (['/dashboard', '/elections', '/voters/credentials', '/manageMembers', '/database', '/log'] as $url) {
            $this->actingAs($voter)->get($url)->assertForbidden();
        }

        $this->actingAs($voter)->post('/start-election')->assertForbidden();
        $this->actingAs($voter)->post('/fetch-student-data')->assertForbidden();
    }

    public function test_guests_cannot_start_elections_or_change_notifications(): void
    {
        $this->post('/start-election')->assertRedirect('/');
        $this->post('/settings')->assertRedirect('/');
    }

    public function test_debug_routes_are_gone(): void
    {
        $this->get('/clear-cache')->assertStatus(405);
        $this->get('/send-mail')->assertNotFound();
    }

    public function test_voter_register_is_a_masked_lookup_for_the_public(): void
    {
        $voter = User::factory()->create(['firstName' => 'Kojo', 'email' => 'kojo.mensah@stu.ucc.edu.gh']);

        $this->get('/voters-register')->assertOk()->assertDontSee('kojo.mensah@stu.ucc.edu.gh');
        $this->get('/voters-register?search='.urlencode($voter->school_id))
            ->assertOk()
            ->assertSee('k**********@stu.ucc.edu.gh')
            ->assertDontSee('kojo.mensah@stu.ucc.edu.gh');
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create(['action' => 'verified']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/Voter', ['school_id' => $user->school_id, 'password' => 'wrong']);
        }

        $this->post('/login/Voter', ['school_id' => $user->school_id, 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_guarantor_token_is_never_serialised(): void
    {
        $nominee = Nominee::create(['full_name' => 'A', 'reg_number' => 'PS/1', 'position' => 'SRC President', 'phone' => '0', 'hall' => 'X', 'program' => 'Y', 'nominee_cgpa' => 3]);
        $supporter = supporters::create(['nominee_id' => $nominee->id, 'name' => 'G', 'reg_number' => 'PS/2', 'hall' => 'X', 'department' => 'D', 'program' => 'P', 'phone' => '0', 'date' => now(), 'id_copy_path' => '', 'confirmation_token' => 'secret-token']);

        $this->assertStringNotContainsString('secret-token', $nominee->load('supporters')->toJson());
        $this->assertStringNotContainsString('secret-token', $supporter->toJson());
    }

    public function test_admin_exports_voters_with_tokens_as_csv(): void
    {
        $voter = User::factory()->create(['phone' => '0244123456', 'firstName' => '=HYPERLINK("x")']);
        VoterCredentials::issue($voter);
        User::factory()->create(); // no token: not exported

        $response = $this->actingAs($this->admin())->get('/voters/credentials/export?format=csv');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString('233244123456', $csv);
        $this->assertStringContainsString($voter->fresh()->email_verification_token, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv); // formula injection neutralised
        $this->assertCount(2, explode("\n", trim($csv))); // header + 1 voter
    }

    public function test_admin_exports_xlsx(): void
    {
        VoterCredentials::issue(User::factory()->create());

        $response = $this->actingAs($this->admin())->get('/voters/credentials/export?format=xlsx');

        $response->assertOk();
        $this->assertStringStartsWith('PK', $response->streamedContent()); // zip container
    }

    public function test_sending_is_queued_per_voter(): void
    {
        Bus::fake([SendVoterCredentials::class]);
        User::factory()->count(3)->create();
        User::factory()->create(['action' => 'verified']);

        (new DispatchVoterCredentials(['status' => 'unverified'], 'sms'))->handle();

        Bus::assertBatched(fn ($batch) => $batch->jobs->count() === 3);
    }

    public function test_sms_job_sends_through_arkesel_and_marks_sent(): void
    {
        config(['services.arkesel.key' => 'test-key']);
        Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);
        $voter = User::factory()->create(['phone' => '0244123456', 'evotepassword' => '654321']);

        (new SendVoterCredentials($voter->id, 'sms'))->handle(app(\App\Services\Sms\ArkeselSms::class));

        Http::assertSent(fn ($request) => $request->hasHeader('api-key', 'test-key')
            && $request['recipients'] === ['233244123456']
            && str_contains($request['message'], '654321'));
        $this->assertSame('sent', $voter->fresh()->broadcast_status);
        $this->assertNotNull($voter->fresh()->email_verification_token);
    }

    public function test_special_voting_groups_match_staff_programme(): void
    {
        $poll = Poll::create(['title' => 'Staff', 'description' => '', 'start_date' => now()->toDateString(), 'start_time' => '00:00', 'end_time' => '23:59', 'status' => 'active', 'poll_type' => 'SPECIAL VOTING']);
        PollSettings::create(['poll_id' => $poll->id, 'querystring' => 'SM SS PERMANENT', 'all_portfolios' => '[]']);
        $poll->load('pollSettings');

        $senior = User::factory()->create(['type' => 'staff', 'Programs' => 'SM PERMANENT']);
        $contract = User::factory()->create(['type' => 'staff', 'Programs' => 'JS CONTRACT']);
        $student = User::factory()->create();

        $this->assertTrue(VoterEligibility::canVoteIn($senior, $poll));
        $this->assertFalse(VoterEligibility::canVoteIn($contract, $poll));
        $this->assertFalse(VoterEligibility::canVoteIn($student, $poll));
    }

    public function test_scheduler_opens_and_closes_polls_independently(): void
    {
        $due = Poll::create(['title' => 'Due', 'description' => '', 'start_date' => now()->toDateString(), 'start_time' => now()->subMinutes(5)->format('H:i'), 'end_time' => now()->addHour()->format('H:i'), 'status' => 'inactive', 'poll_type' => 'HALL']);
        $old = Poll::create(['title' => 'Old', 'description' => '', 'start_date' => now()->subDays(3)->toDateString(), 'start_time' => '08:00', 'end_time' => '17:00', 'status' => 'inactive', 'poll_type' => 'HALL']);
        $ended = Poll::create(['title' => 'Ended', 'description' => '', 'start_date' => now()->subDay()->toDateString(), 'start_time' => '08:00', 'end_time' => '17:00', 'status' => 'active', 'poll_type' => 'DEPARTMENT']);

        $this->artisan('app:publish-poll')->assertSuccessful();

        $this->assertSame('active', $due->fresh()->status);
        $this->assertSame('inactive', $old->fresh()->status); // its window already passed
        $this->assertSame('complete', $ended->fresh()->status);
    }
}
