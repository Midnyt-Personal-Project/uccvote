<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ElectionDepartmentPickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_department_is_a_dropdown_populated_from_voter_records(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $programme = User::where('role', 'voter')->whereNotNull('Programs')->orderBy('Programs')->value('Programs');

        $this->actingAs($admin)->get(route('elections.create'))
            ->assertOk()
            ->assertSee('Select from voter records')
            ->assertSee($programme)
            ->assertDontSee('<datalist', false)
            ->assertDontSee('SM PERMANENT');
    }

    public function test_an_existing_department_selection_stays_selected(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $programme = User::where('role', 'voter')->whereNotNull('Programs')->orderBy('Programs')->value('Programs');
        $poll = Poll::where('status', 'active')->firstOrFail();
        $poll->pollSettings->update(['querystring' => $programme]);

        $this->actingAs($admin)->get(route('elections.edit', $poll))
            ->assertOk()
            ->assertSee('value="'.e($programme).'" selected', false);
    }
}
