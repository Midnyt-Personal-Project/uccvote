<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\Portfolios;
use App\Models\Ticket;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NominationPortfolioDropdownTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dropdown_shows_only_the_vouchers_election_portfolios(): void
    {
        $poll = Poll::where('title', 'Casford Hall JCRC 2026')->sole();
        Portfolios::create([
            'poll_id' => $poll->id, 'name' => 'HALL SECRETARY', 'type' => 'HALL',
            'nomination_open' => true, 'requires_running_mate' => false, 'display_order' => 9,
        ]);

        $ticket = Ticket::create([
            'Voucher' => 'TEST-HALL', 'poll_id' => $poll->id, 'voucher_type' => 'student',
            'school_id' => 'PS/TEST/HALL/01', 'name' => 'Test Hall', 'team' => 'Team',
            'Password' => bcrypt('secret'), 'expire_at' => now()->addDay(),
        ]);
        $response = $this->actingAs($ticket, 'ticket')->get(route('nomination.forms'));

        $response->assertOk()
            ->assertSee('HALL SECRETARY')
            ->assertDontSee('SRC PRESIDENT')
            ->assertDontSee('id="positionOther"', false);
    }

    public function test_staff_voucher_sees_staff_portfolios_not_general_ones(): void
    {
        $poll = Poll::where('title', 'Staff Association Elections')->sole();
        $ticket = Ticket::create([
            'Voucher' => 'TEST-STAFF', 'poll_id' => $poll->id, 'voucher_type' => 'staff',
            'school_id' => 'PS/TEST/STAFF/01', 'name' => 'Test Staff', 'team' => 'Team',
            'Password' => bcrypt('secret'), 'expire_at' => now()->addDay(),
        ]);

        $this->actingAs($ticket, 'ticket')->get(route('nomination.forms'))
            ->assertOk()
            ->assertSee('STAFF REPRESENTATIVE')
            ->assertDontSee('SRC PRESIDENT')
            ->assertDontSee('id="positionOther"', false);
    }

    public function test_elections_without_own_portfolios_use_the_shared_open_ones(): void
    {
        $poll = Poll::where('title', 'SRC Elections 2026')->sole();
        $ticket = Ticket::create([
            'Voucher' => 'TEST-SRC', 'poll_id' => $poll->id, 'voucher_type' => 'student',
            'school_id' => 'PS/TEST/SRC/01', 'name' => 'Test Src', 'team' => 'Team',
            'Password' => bcrypt('secret'), 'expire_at' => now()->addDay(),
        ]);

        $this->actingAs($ticket, 'ticket')->get(route('nomination.forms'))
            ->assertOk()
            ->assertSee('SRC PRESIDENT')
            ->assertDontSee('id="positionOther"', false);
    }
}
