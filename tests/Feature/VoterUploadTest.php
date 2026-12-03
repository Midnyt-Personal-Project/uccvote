<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class VoterUploadTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'School ID,First Name,Last Name,Gender,Email,Phone,Hall,Programme,Type,DOB';

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'action' => null]);
    }

    private function csv(string ...$lines): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('voters.csv', implode("\n", [self::HEADER, ...$lines]));
    }

    public function test_only_admins_can_reach_the_upload_page(): void
    {
        $this->actingAs(User::factory()->create(['action' => 'verified']))->get('/bulk-import')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'moderator', 'action' => null]))->get('/bulk-import')->assertForbidden();

        $this->actingAs($this->admin())->get('/bulk-import')->assertOk()->assertSee('Bulk Import');
    }

    public function test_preview_writes_nothing_and_confirm_creates_verified_voters(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/bulk-import/preview', [
            'file' => $this->csv('PS/IMP/001,Kofi,Mensah,Male,kofi@example.com,0244123456,Casford,BSc IT,student,1999-04-23'),
            'type' => 'voters',
        ])->assertOk()->assertSee('New');

        $this->assertDatabaseMissing('users', ['school_id' => 'PS/IMP/001']);

        $this->actingAs($admin)->post('/bulk-import/confirm', [])
            ->assertRedirect('/bulk-import');

        $voter = User::where('school_id', 'PS/IMP/001')->firstOrFail();
        $this->assertSame('voter', $voter->role);
        $this->assertSame('unverified', $voter->action);
        $this->assertSame('CASFORD', $voter->hall);
        $this->assertSame('male', $voter->gender);
        $this->assertMatchesRegularExpression('/^\w{12}$/', $voter->evotepassword);
        $this->assertTrue(Hash::check($voter->evotepassword, $voter->password));
    }

    public function test_existing_school_ids_are_skipped_unless_updating(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $existing = User::factory()->create([
            'school_id' => 'PS/IMP/001',
            'firstName' => 'Old',
            'action' => 'unverified',
            'evotepassword' => '111111abc',
        ]);

        $this->actingAs($admin)->post('/bulk-import/preview', [
            'file' => $this->csv('PS/IMP/001,Kofi,Mensah,Male,,,Casford,BSc IT,student,'),
            'type' => 'voters',
        ])->assertOk()->assertSee('Already exists');

        $this->actingAs($admin)->post('/bulk-import/confirm')->assertRedirect('/bulk-import');
        $this->assertSame('Old', $existing->fresh()->firstName);

        // Re-upload with "update existing" ticked: profile changes, credentials do not.
        $this->actingAs($admin)->post('/bulk-import/preview', [
            'file' => $this->csv('PS/IMP/001,Kofi,Mensah,Male,,,Oguaa,BSc IT,student,'),
            'type' => 'voters',
            'update_existing' => '1',
        ])->assertOk()->assertSee('Update profile');

        $this->actingAs($admin)->post('/bulk-import/confirm', ['update_existing' => '1'])
            ->assertRedirect('/bulk-import');

        $existing->refresh();
        $this->assertSame('Kofi', $existing->firstName);
        $this->assertSame('OGUAA', $existing->hall);
        $this->assertSame('unverified', $existing->action);
        $this->assertSame('111111abc', $existing->evotepassword);
    }

    public function test_invalid_rows_are_reported_and_not_written(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/bulk-import/preview', [
            'file' => $this->csv(
                'PS/IMP/001,Kofi,Mensah,Male,,,,,student,',
                'PS/IMP/002,Ama,Owusu,,,,,,student,', // no gender
            ),
            'type' => 'voters',
        ])->assertOk()->assertSee('Rejected')->assertSee('Gender must be M/F');

        $this->actingAs($admin)->post('/bulk-import/confirm')
            ->assertRedirect('/bulk-import')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['school_id' => 'PS/IMP/001']);
        $this->assertDatabaseMissing('users', ['school_id' => 'PS/IMP/002']);
    }

    public function test_excel_files_are_parsed(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $path = tempnam(sys_get_temp_dir(), 'voters').'.xlsx';
        @unlink(substr($path, 0, -5));
        $writer = new XlsxWriter();
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(explode(',', self::HEADER)));
        $writer->addRow(Row::fromValues(['PS/IMP/009', 'Yaa', 'Asante', 'Female', '', '', 'Adehye', 'BA History', 'student', '2000-01-15']));
        $writer->close();

        $file = new UploadedFile($path, 'voters.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        try {
            $this->actingAs($admin)->post('/bulk-import/preview', ['file' => $file, 'type' => 'voters'])
                ->assertOk()->assertSee('Yaa Asante');

            $this->actingAs($admin)->post('/bulk-import/confirm')
                ->assertRedirect('/bulk-import');
        } finally {
            @unlink($path);
        }

        $voter = User::where('school_id', 'PS/IMP/009')->firstOrFail();
        $this->assertSame('ADEHYE', $voter->hall);
        $this->assertSame('2000-01-15', $voter->DOB);
        $this->assertSame('unverified', $voter->action);
    }
}
