<?php

namespace Tests\Feature;

use App\Models\Nominee;
use App\Models\Ticket;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffAspirantDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    /** A staff voucher already promoted to aspirant by the admin. */
    private function staffAspirant(): array
    {
        $ticket = Ticket::where('Voucher', 'UCC-EVOTE-DEMO6')->sole();

        $nominee = Nominee::create([
            'poll_id' => $ticket->poll_id,
            'full_name' => 'Staff Aspirant',
            'reg_number' => $ticket->school_id,
            'position' => 'STAFF REPRESENTATIVE',
            'phone' => '0104000999',
            'hall' => 'CASFORD',
            'program' => 'Administration',
            'nominee_cgpa' => 0,
            'status' => 'approved',
            'role' => 'aspirant',
        ]);

        return [$ticket, $nominee];
    }

    public function test_promoted_staff_aspirant_can_open_the_document_centre(): void
    {
        [$ticket] = $this->staffAspirant();

        $this->actingAs($ticket, 'ticket')->get(route('nomination.documents'))
            ->assertOk()
            ->assertSee('PDF of every document')
            ->assertSee('Staff ID / Employment Letter')
            ->assertSee('Passport Photograph')
            ->assertSee('promoted to aspirant')
            ->assertDontSee('CGPA Evidence');
    }

    public function test_voucher_login_opens_documents_for_a_promoted_aspirant(): void
    {
        $this->staffAspirant();

        $this->post(route('nomination.login'), [
            'Voucher' => 'UCC-EVOTE-DEMO6',
            'Password' => 'Demo@12345',
        ])->assertRedirect(route('nomination.documents'));
    }

    public function test_other_vouchers_get_the_same_document_instructions(): void
    {
        $ticket = Ticket::where('Voucher', 'UCC-EVOTE-DEMO6')->sole();
        $ticket->update(['voucher_type' => 'other']);
        [$ticket, $nominee] = $this->staffAspirant();

        $nominee->update(['position' => 'COMMUNITY REPRESENTATIVE']);

        $this->actingAs($ticket->fresh(), 'ticket')->get(route('nomination.documents'))
            ->assertOk()
            ->assertSee('PDF of every document')
            ->assertSee('Ghana Card / National ID')
            ->assertSee('Passport Photograph')
            ->assertDontSee('CGPA Evidence');
    }

    public function test_staff_aspirant_uploads_pdfs_and_photo_and_stays_an_aspirant(): void
    {
        [$ticket, $nominee] = $this->staffAspirant();

        $this->actingAs($ticket, 'ticket')->post(route('nomination.documents.store', $nominee), [
            'action' => 'submit',
            'fee_receipt' => UploadedFile::fake()->create('staff-id.pdf', 120, 'application/pdf'),
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 120, 'application/pdf'),
            'medical_report' => UploadedFile::fake()->create('medical.pdf', 120, 'application/pdf'),
            'passport_photo' => UploadedFile::fake()->image('photo.jpg'),
        ])->assertRedirect('/normination-landing-page');

        $nominee->refresh();
        $this->assertSame('aspirant', $nominee->role);
        $this->assertSame('approved', $nominee->status);
        $this->assertSame(4, $nominee->documents()->count());
        $this->assertNotNull($nominee->photo_path);
    }
}
