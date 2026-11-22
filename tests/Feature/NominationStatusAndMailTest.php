<?php

namespace Tests\Feature;

use App\Mail\AccountCredentials;
use App\Models\Nominee;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NominationStatusAndMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_promotion_marks_the_nomination_approved(): void
    {
        $mod = User::where('school_id', 'DEMO/MOD/01')->sole();
        $nominee = Nominee::where('reg_number', 'PS/DEM/N/005')->sole();

        $this->actingAs($mod)->post(route('nominees.promote', $nominee), ['role' => 'aspirant'])->assertRedirect();

        $this->assertSame('aspirant', $nominee->fresh()->role);
        $this->assertSame('approved', $nominee->fresh()->status);
    }

    public function test_candidate_mail_uses_the_voucher_email_when_nominee_has_none(): void
    {
        $mod = User::where('school_id', 'DEMO/SMOD/01')->sole();
        $nominee = Nominee::where('reg_number', 'PS/DEM/N/002')->sole();
        $nominee->update(['email' => null]);
        Ticket::where('school_id', $nominee->reg_number)->sole()->update(['email' => 'voucher-owner@example.test']);

        $this->actingAs($mod)->post(route('nominees.promote', $nominee), ['role' => 'aspirant'])->assertRedirect();
        $this->actingAs($mod)->post(route('nominees.make-candidate', $nominee), ['ballot_number' => 77])->assertRedirect();

        Mail::assertQueued(AccountCredentials::class, fn ($mail) => $mail->hasTo('voucher-owner@example.test'));
    }
}
