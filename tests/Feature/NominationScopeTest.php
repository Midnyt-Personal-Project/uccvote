<?php

namespace Tests\Feature;

use App\Models\Nominee;
use App\Models\Poll;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NominationScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $superMod;

    private User $casfordMod;

    private Nominee $src;

    private Nominee $hall;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $this->superMod = User::where('school_id', 'DEMO/SMOD/01')->sole();
        $this->casfordMod = User::where('school_id', 'DEMO/MOD/01')->sole();
        $this->src = Nominee::where('reg_number', 'PS/DEM/N/002')->sole();   // general election
        $this->hall = Nominee::where('reg_number', 'PS/DEM/N/005')->sole();  // Casford hall election
    }

    public function test_super_moderator_handles_general_elections_only(): void
    {
        $this->actingAs($this->superMod)->get(route('nominees.show', $this->src))->assertOk();
        $this->actingAs($this->superMod)->get(route('nominees.show', $this->hall))->assertForbidden();

        $this->actingAs($this->superMod)->get(route('nomination-management'))
            ->assertOk()->assertSee('Grace Amponsah')->assertDontSee('Efua Mensah')->assertSee('General elections');

        $this->actingAs($this->superMod)->post(route('nominees.promote', $this->hall), ['role' => 'aspirant'])->assertForbidden();
        $this->assertSame('nominee', $this->hall->fresh()->role);
    }

    public function test_moderator_handles_the_whole_process_for_their_hall(): void
    {
        $this->actingAs($this->casfordMod)->get(route('nominees.show', $this->hall))->assertOk()->assertSee('Promote to Aspirant');
        $this->actingAs($this->casfordMod)->get(route('nominees.show', $this->src))->assertForbidden();

        // Vetting, which used to be admin/super moderator only.
        $this->actingAs($this->casfordMod)->post(route('nominees.promote', $this->hall), ['role' => 'aspirant'])->assertRedirect();
        $this->assertSame('aspirant', $this->hall->fresh()->role);

        $this->actingAs($this->casfordMod)->delete(route('nominees.disqualify', $this->hall), ['rejection_reason' => 'Test'])->assertRedirect();
        $this->assertSame('rejected', $this->hall->fresh()->status);

        $this->actingAs($this->casfordMod)->get(route('nomination-management'))->assertOk()->assertSee('Efua Mensah')->assertDontSee('Grace Amponsah');
    }

    public function test_moderator_of_another_hall_is_kept_out(): void
    {
        $valcoMod = User::factory()->create(['role' => 'moderator', 'hall' => 'VALCO']);

        $this->actingAs($valcoMod)->get(route('nominees.show', $this->hall))->assertForbidden();
        $this->actingAs($valcoMod)->get(route('nominees.show', $this->src))->assertForbidden();
    }

    public function test_vouchers_are_issued_and_listed_within_scope(): void
    {
        $hallPoll = Poll::find($this->hall->poll_id);
        $srcPoll = Poll::find($this->src->poll_id);
        $payload = fn (Poll $p, string $type) => [
            'voucher_type' => $type, 'school_id' => 'PS/DEM/25/0001', 'name' => 'Test Person', 'team' => 'Team', 'email' => 'test@example.test', 'poll_id' => $p->id,
        ];

        $this->actingAs($this->casfordMod)->post(route('vouchers.store'), $payload($hallPoll, 'student'))->assertRedirect()->assertSessionHas('voucher');
        $this->actingAs($this->casfordMod)->post(route('vouchers.store'), $payload($srcPoll, 'student'))->assertForbidden();
        $this->actingAs($this->superMod)->post(route('vouchers.store'), $payload($hallPoll, 'staff'))->assertForbidden();
        $this->actingAs($this->superMod)->post(route('vouchers.store'), $payload($srcPoll, 'staff'))->assertRedirect();

        $this->assertSame('staff', Ticket::where('poll_id', $srcPoll->id)->latest('id')->value('voucher_type'));
        $this->actingAs($this->superMod)->post(route('vouchers.store'), $payload($srcPoll, 'teacher'))->assertSessionHasErrors('voucher_type');

        $this->actingAs($this->casfordMod)->get(route('admin.tickets'))->assertOk()
            ->assertSee('UCC-EVOTE-DEMO5')->assertDontSee('UCC-EVOTE-DEMO2')->assertSee('Staff');
        $demo5 = Ticket::where('Voucher', 'UCC-EVOTE-DEMO5')->sole();
        $demo2 = Ticket::where('Voucher', 'UCC-EVOTE-DEMO2')->sole();
        $this->actingAs($this->casfordMod)->get(route('admin.tickets.show', $demo5))->assertOk();
        $this->actingAs($this->casfordMod)->get(route('admin.tickets.show', $demo2))->assertForbidden();
    }

    public function test_lookup_finds_students_and_staff_and_falls_back_to_manual(): void
    {
        $this->actingAs($this->superMod)->getJson(route('people.lookup', ['type' => 'student', 'id' => 'ps/dem/25/0001']))
            ->assertOk()->assertJsonPath('id', 'PS/DEM/25/0001')->assertJsonPath('type', 'student');
        $this->actingAs($this->superMod)->getJson(route('people.lookup', ['type' => 'staff', 'id' => 'PS/DEM/ST/001']))
            ->assertOk()->assertJsonPath('type', 'staff');

        // A student ID searched as staff, or an unknown ID: type it in by hand.
        $this->actingAs($this->superMod)->getJson(route('people.lookup', ['type' => 'staff', 'id' => 'PS/DEM/25/0001']))->assertNotFound();
        $this->actingAs($this->superMod)->getJson(route('people.lookup', ['type' => 'student', 'id' => 'NOPE/1']))->assertNotFound();

        // Voters cannot use it; logged-out visitors neither.
        $voter = User::where('school_id', 'PS/DEM/25/0002')->sole();
        $this->actingAs($voter)->getJson(route('people.lookup', ['type' => 'student', 'id' => 'PS/DEM/25/0001']))->assertUnauthorized();
    }

    private function nominationForm(array $overrides = []): array
    {
        $guarantor = fn (int $g) => [
            'id_type' => 'student', 'reg_number' => "PS/DEM/25/000{$g}", 'name' => "Guarantor {$g}", 'department' => 'Computer Science',
            'phone' => '0100000000', 'email' => "g{$g}@example.test", 'date' => now()->toDateString(), 'verified' => '1',
        ];

        return array_replace_recursive([
            'action' => 'submit', 'position' => 'STAFF REPRESENTATIVE', 'full_name' => 'Staff Aspirant', 'hall' => 'Registry',
            'program' => 'Senior Staff', 'phone' => '0100000001', 'verified' => '1',
            'guarantor' => [1 => $guarantor(1), 2 => $guarantor(2)],
        ], $overrides);
    }

    public function test_staff_voucher_needs_no_cgpa_but_student_voucher_does(): void
    {
        $staffTicket = Ticket::where('Voucher', 'UCC-EVOTE-DEMO6')->sole();
        $this->actingAs($staffTicket, 'ticket')->get(route('nomination.forms'))->assertOk()->assertSee('Staff voucher')->assertSee('Staff ID')->assertDontSee('id="nomineeCgpaInput"', false);

        $this->actingAs($staffTicket, 'ticket')->post(route('nominee.store'), $this->nominationForm())->assertSessionHasNoErrors();
        $nominee = Nominee::where('reg_number', 'PS/DEM/ST/001')->sole();
        $this->assertSame('saved', $nominee->status);
        $this->assertSame(2, $nominee->supporters()->count());

        $studentTicket = Ticket::where('Voucher', 'UCC-EVOTE-DEMO1')->sole();
        $this->actingAs($studentTicket, 'ticket')->get(route('nomination.forms'))->assertOk()->assertSee('Student voucher')->assertSee('id="nomineeCgpaInput"', false);
        $this->actingAs($studentTicket, 'ticket')->post(route('nominee.store'), $this->nominationForm(['position' => 'SRC PRESIDENT', 'full_name' => 'Joseph Kwarteng']))
            ->assertSessionHasErrors('nominee_cgpa');
        $this->actingAs($studentTicket, 'ticket')->post(route('nominee.store'), $this->nominationForm(['position' => 'SRC SECRETARY', 'full_name' => 'Joseph Kwarteng', 'nominee_cgpa' => '3.1']))
            ->assertSessionHasNoErrors();
    }

    public function test_guarantor_needs_an_id(): void
    {
        $staffTicket = Ticket::where('Voucher', 'UCC-EVOTE-DEMO6')->sole();
        $this->actingAs($staffTicket, 'ticket')->post(route('nominee.store'), $this->nominationForm(['guarantor' => [1 => ['reg_number' => '']]]))
            ->assertSessionHasErrors('guarantor.1.reg_number');
    }
}
