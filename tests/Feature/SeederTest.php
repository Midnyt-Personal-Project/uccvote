<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Election_coalition;
use App\Models\Poll;
use App\Models\User;
use App\Support\VoterEligibility;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_a_complete_demo(): void
    {
        Storage::fake('public');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, User::where('role', 'admin')->count()); // seeded admin + demo admin
        $this->assertSame(135, User::where('role', 'voter')->count());
        $this->assertSame(2, Poll::where('status', 'active')->count());
        $this->assertSame(1, Election_coalition::count());
        $this->assertGreaterThan(0, Candidate::skips()->count());
        Storage::disk('public')->assertExists(Candidate::real()->first()->image_path);

        // The "one ballot left" demo voter really has exactly the hall election pending.
        $voter = User::where('school_id', 'PS/DEM/25/0012')->first();
        $this->assertSame(['HALL'], VoterEligibility::pendingPolls($voter)->pluck('poll_type')->all());

        // Running it again does not duplicate anything.
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(135, User::where('role', 'voter')->count());
    }

    public function test_demo_pages_render(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('role', 'admin')->first();

        foreach (['/dashboard', '/elections', '/elections/create', '/elections/'.Poll::first()->id, '/elections/live', '/portfolios', '/voters/credentials', '/verification', '/database', '/update-email', '/nomination-management', '/admin/tickets', '/manageMembers', '/advance-settings', '/ipblocker', '/details', '/details?tab=sessions', '/election-coalition', '/update/profile'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $voter = User::where('school_id', 'PS/DEM/25/0012')->first();
        $this->actingAs($voter)->get('/display/voting-card')->assertOk()->assertSee('Casford Hall JCRC');
        $hall = Poll::where('poll_type', 'HALL')->first();
        $this->actingAs($voter)->get('/vote/'.$hall->id)->assertOk()->assertSee('Skip this portfolio');

        auth()->logout();
        foreach (['/', '/voter-login', '/admin', '/candidate-login', '/google-verification', '/results', '/voters-register?search=PS/DEM', '/normination-landing-page', '/guarantor-confirmation'] as $url) {
            $this->get($url)->assertOk();
        }

        $candidate = Candidate::real()->first();
        $this->actingAs($candidate, 'candidates')->get('/camp')->assertOk();
        $this->actingAs($candidate, 'candidates')->get('/update/candidate/profile')->assertOk();
    }
}
