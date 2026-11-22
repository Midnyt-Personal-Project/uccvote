<?php

namespace Tests\Feature;

use App\Mail\AccountCredentials;
use App\Models\Candidate;
use App\Models\Election_coalition;
use App\Models\Nominee;
use App\Models\Poll;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomResultsNominationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
    }

    private function staff(string $id): User
    {
        return User::where('school_id', $id)->firstOrFail();
    }

    /* ---------------- Public room ---------------- */

    public function test_moderator_sees_general_and_own_hall_with_real_counts(): void
    {
        $data = $this->actingAs($this->staff('DEMO/MOD/01'))->getJson('/public-room/live/stats')->assertOk()->json();

        $types = collect($data['polls'])->pluck('type')->unique()->sort()->values()->all();
        $this->assertSame(['HALL', 'UCC GENERAL VOTING'], $types);
        $first = $data['polls'][0]['portfolios'][0]['candidates'][0];
        $this->assertIsInt($first['votes']);
        $this->assertArrayNotHasKey('hash', $first);
        $this->assertArrayNotHasKey('number', $first);
        $this->assertArrayHasKey('voters', $data['polls'][0]);
        $this->assertArrayHasKey('verified', $data['polls'][0]);
        $this->assertArrayHasKey('skipped', $data['polls'][0]);
        $this->assertGreaterThan(0, $data['polls'][0]['voters']);
        $this->assertNotEmpty($data['wall']); // Casford voters verified today
        $this->assertSame(['CASFORD'], collect($data['wall'])->pluck('hall')->unique()->values()->all());
    }

    public function test_room_shows_campaign_teasers_instead_of_candidate_names(): void
    {
        $data = $this->actingAs($this->staff('DEMO/MOD/01'))->getJson('/public-room/live/stats')->assertOk()->json();

        $shown = collect($data['polls'])
            ->flatMap(fn ($p) => collect($p['portfolios'])->flatMap(fn ($x) => $x['candidates']))
            ->pluck('name')->all();

        $realNames = Candidate::real()->whereNotNull('teaser')->get()
            ->map(fn ($c) => trim("{$c->first_name} {$c->last_name}"))->all();

        $this->assertEmpty(array_intersect($shown, $realNames));
    }

    public function test_verification_officer_sees_coded_names_but_live_vote_counts(): void
    {
        $data = $this->actingAs($this->staff('DEMO/VO/CASFORD'))->getJson('/public-room/live/stats')->assertOk()->json();

        $src = collect($data['polls'])->firstWhere('type', 'UCC GENERAL VOTING');
        $rows = $src['portfolios'][0]['candidates'];
        $this->assertIsInt($rows[0]['votes']);
        $this->assertIsInt($rows[0]['pct']);
        $this->assertArrayNotHasKey('hash', $rows[0]);
        $this->assertArrayNotHasKey('number', $rows[0]);

        // Names are replaced by 3+3 letter codes, sorted so nothing leaks.
        $codes = collect($rows)->where('is_skip', false)->pluck('name')->all();
        $this->assertMatchesRegularExpression('/^[A-Z]{3} [A-Z]{3}$/', $codes[0]);
        $sorted = $codes;
        sort($sorted);
        $this->assertSame($sorted, $codes);
        $this->assertTrue(end($rows)['is_skip']); // skip always last

        // Every candidate shares one neutral photo so nothing identifies them.
        $photos = collect($rows)->where('is_skip', false)->pluck('photo')->unique()->values()->all();
        $this->assertSame([asset('images/candidate-mask.jpg')], $photos);
        $this->assertSame(asset('images/skip-mask.jpg'), collect($rows)->firstWhere('is_skip', true)['photo']);
    }

    public function test_verification_officer_can_be_switched_to_numeric_name_codes(): void
    {
        Poll::where('poll_type', 'UCC GENERAL VOTING')->firstOrFail()->pollSettings
            ->update(['hash_voter_names_numbers' => true, 'hash_voter_names_Alphabet' => false]);

        $data = $this->actingAs($this->staff('DEMO/VO/CASFORD'))->getJson('/public-room/live/stats')->assertOk()->json();

        $rows = collect($data['polls'])->firstWhere('type', 'UCC GENERAL VOTING')['portfolios'][0]['candidates'];
        $this->assertMatchesRegularExpression('/^\d{3} \d{3}$/', $rows[0]['name']);
    }

    public function test_super_moderator_sees_every_hall(): void
    {
        $data = $this->actingAs($this->staff('DEMO/SMOD/01'))->getJson('/public-room/live/stats')->assertOk()->json();

        $this->assertGreaterThan(1, collect($data['wall'])->pluck('hall')->unique()->count());
        $this->actingAs($this->staff('DEMO/SMOD/01'))->get('/public-room/live')->assertOk()->assertSee('All halls');
    }

    public function test_voters_cannot_open_the_public_room(): void
    {
        $this->actingAs(User::where('role', 'voter')->first())->get('/public-room/live')->assertForbidden();
        $this->get('/public-room')->assertOk()->assertSee('Public Room');
    }

    /* ---------------- Official results ---------------- */

    public function test_results_are_private_until_published(): void
    {
        $admin = $this->staff('DEMO/ADMIN/01');
        $poll = Poll::where('poll_type', 'HALL')->first();
        $poll->update(['status' => 'complete']);

        $this->actingAs($admin)->post(route('results.prepare', $poll))->assertRedirect(route('results.show', $poll->id));
        $this->assertNull(Election_coalition::find($poll->id)->published_at);

        auth()->logout();
        $this->get(route('results.public.show', $poll->id))->assertNotFound();

        $this->actingAs($admin)->get(route('results.show', $poll->id))->assertOk()->assertSee('CERTIFICATION OF RESULTS')->assertSee('Publish to public');
        $this->actingAs($admin)->get(route('results.print', $poll->id))->assertOk();
        $excel = $this->actingAs($admin)->get(route('results.excel', $poll->id));
        $excel->assertOk();
        $this->assertStringStartsWith('PK', $excel->streamedContent());

        $this->actingAs($admin)->post(route('results.publish', $poll->id));
        auth()->logout();
        $this->get(route('results.public.show', $poll->id))->assertOk()->assertSee($poll->title);
    }

    public function test_closing_an_election_prompts_for_results(): void
    {
        $poll = Poll::where('poll_type', 'HALL')->first();

        $this->actingAs($this->staff('DEMO/ADMIN/01'))
            ->followingRedirects()
            ->post(route('elections.status', $poll), ['status' => 'complete'])
            ->assertSee('Prepare official results');
    }

    /* ---------------- Nominations ---------------- */

    public function test_aspirant_becomes_candidate_with_ballot_number_and_email(): void
    {
        $nominee = Nominee::where('role', 'aspirant')->firstOrFail();
        $poll = Poll::where('poll_type', 'UCC GENERAL VOTING')->where('status', 'active')->first();

        $this->actingAs($this->staff('DEMO/SMOD/01'))
            ->post(route('nominees.make-candidate', $nominee), ['poll_id' => $poll->id, 'ballot_number' => 9])
            ->assertSessionHas('success');

        $candidate = Candidate::real()->where('poll_id', $poll->id)->where('school_id', $nominee->reg_number)->firstOrFail();
        $this->assertSame('9', $candidate->ballot_number);
        Storage::disk('public')->assertExists($candidate->image_path);
        $this->assertSame(['candidate', 'approved'], [$nominee->fresh()->role, $nominee->fresh()->status]);
        Mail::assertQueued(AccountCredentials::class, fn ($m) => $m->hasTo($nominee->email) && $m->role === 'candidate');
    }

    public function test_super_moderator_enters_the_ballot_number_and_emails_the_voucher(): void
    {
        $nominee = Nominee::where('role', 'aspirant')->firstOrFail(); // general (SRC) election
        $poll = Poll::where('poll_type', 'UCC GENERAL VOTING')->where('status', 'active')->first();

        // General elections belong to the super moderator; the hall moderator is kept out.
        $this->actingAs($this->staff('DEMO/MOD/01'))->get(route('nominees.show', $nominee))->assertForbidden();

        $this->actingAs($this->staff('DEMO/SMOD/01'))->get('/nomination-management')
            ->assertOk()
            ->assertSee('Michael Ofosu');

        $this->actingAs($this->staff('DEMO/SMOD/01'))->get(route('nominees.show', $nominee))
            ->assertOk()
            ->assertSee('Ballot number')
            ->assertSee('next free number is pre-filled')
            ->assertSee('Disqualify with reason');

        $this->actingAs($this->staff('DEMO/SMOD/01'))
            ->post(route('nominees.make-candidate', $nominee), ['poll_id' => $poll->id, 'ballot_number' => 6])
            ->assertSessionHas('success');

        $this->assertSame('6', Candidate::real()->where('poll_id', $poll->id)->where('school_id', $nominee->reg_number)->value('ballot_number'));

        Mail::assertQueued(AccountCredentials::class, function (AccountCredentials $mail) use ($nominee) {
            return $mail->hasTo($nominee->email)
                && $mail->role === 'candidate'
                && $mail->attachmentName === 'nomination-voucher-6.pdf'
                && count($mail->attachments()) === 1
                // Stored base64 so the queued job can be JSON-encoded.
                && str_starts_with((string) base64_decode((string) $mail->attachmentBase64), '%PDF');
        });

        // The candidate panel now offers the same voucher as a download.
        $this->actingAs($this->staff('DEMO/SMOD/01'))->get(route('nominees.show', $nominee))
            ->assertOk()
            ->assertSee('Candidate #6')
            ->assertSee('Download nomination voucher');

        $pdf = $this->actingAs($this->staff('DEMO/SMOD/01'))->get(route('nominees.voucher.pdf', $nominee))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());
    }

    public function test_candidate_is_pushed_to_the_nominations_own_election(): void
    {
        $nominee = Nominee::where('role', 'aspirant')->firstOrFail();
        $general = Poll::where('poll_type', 'UCC GENERAL VOTING')->firstOrFail();
        $hall = Poll::where('poll_type', 'HALL')->firstOrFail();

        // The nomination belongs to the general election, even though the form
        // posted a different election id.
        $nominee->update(['poll_id' => $general->id]);

        $this->actingAs($this->staff('DEMO/SMOD/01'))
            ->post(route('nominees.make-candidate', $nominee), ['poll_id' => $hall->id, 'ballot_number' => 7])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('candidates', [
            'poll_id' => $general->id,
            'school_id' => $nominee->reg_number,
            'ballot_number' => '7',
        ]);
        $this->assertDatabaseMissing('candidates', ['poll_id' => $hall->id, 'school_id' => $nominee->reg_number]);
        $this->assertSame($general->id, $nominee->fresh()->poll_id);
    }

    public function test_super_moderator_is_prompted_about_waiting_nominations(): void
    {
        $this->actingAs($this->staff('DEMO/SMOD/01'))->get('/public-room/live')
            ->assertSee('Nominations need your review')->assertSee('waiting to move to the next stage');
    }

    public function test_nominee_can_type_their_own_position(): void
    {
        $ticket = Ticket::where('Voucher', 'UCC-EVOTE-DEMO1')->firstOrFail();

        $this->actingAs($ticket, 'ticket')->post(route('nominee.store'), [
            'action' => 'save', 'position' => '__other', 'position_other' => 'Hall Sports Secretary', 'full_name' => 'Joseph Kwarteng',
        ])->assertRedirect();

        $this->assertSame('Hall Sports Secretary', Nominee::where('reg_number', $ticket->school_id)->value('position'));
    }

    /* ---------------- Staff emails ---------------- */

    public function test_staff_get_their_credentials_by_email(): void
    {
        $admin = $this->staff('DEMO/ADMIN/01');

        $this->actingAs($admin)->post(route('staff.store'), [
            'school_id' => 'EC/NEW/01', 'firstName' => 'Akua', 'lastName' => 'Boateng', 'email' => 'akua@example.test',
            'role' => 'verification_officer', 'hall' => 'VALCO',
        ])->assertSessionHas('success');
        Mail::assertQueued(AccountCredentials::class, fn ($m) => $m->hasTo('akua@example.test') && $m->username === 'EC/NEW/01' && str_contains((string) $m->note, 'Valco'));

        $member = $this->staff('EC/NEW/01');
        $this->actingAs($admin)->post(route('staff.reset', $member->id))->assertSessionHas('success');
        Mail::assertQueued(AccountCredentials::class, 2);
    }
}
