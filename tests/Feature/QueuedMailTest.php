<?php

namespace Tests\Feature;

use App\Mail\AccountCredentials;
use App\Mail\VoucherIssued;
use App\Models\Poll;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Uses the real database queue (not a fake) so the job payload is actually
 * JSON-encoded, stored and processed: the path that broke with PDF attachments.
 */
class QueuedMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['queue.default' => 'database', 'mail.default' => 'array']);
        $this->seed(DatabaseSeeder::class);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['--once' => true, '--queue' => config('voting.notification_queue').',default', '--stop-when-empty' => true])->assertExitCode(0);
    }

    public function test_voucher_email_with_pdf_is_sent_straight_away(): void
    {
        $admin = User::where('school_id', 'DEMO/ADMIN/01')->first();
        $sent = [];
        Event::listen(MessageSent::class, function (MessageSent $e) use (&$sent) {
            $sent[] = $e->message;
        });

        // The voucher email is sent during the request (sendNow), so the admin
        // sees at once whether it reached the aspirant.
        $this->actingAs($admin)->post(route('vouchers.store'), [
            'voucher_type' => 'student', 'school_id' => 'ps/csc/20/0085', 'name' => 'Graham Ransford', 'team' => 'Graham Ransford',
            'poll_id' => Poll::first()->id, 'email' => 'graham@example.test',
        ])->assertRedirect()->assertSessionHas('voucher', fn ($v) => $v['emailed'] === true);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertCount(1, $sent);
        $this->assertSame('graham@example.test', $sent[0]->getTo()[0]->getAddress());
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->assertCount(1, $sent[0]->getAttachments());
            $this->assertStringStartsWith('%PDF', $sent[0]->getAttachments()[0]->getBody());
        }
    }

    public function test_pdf_bytes_survive_the_queue_unchanged(): void
    {
        $bytes = "%PDF-1.4\n".random_bytes(512); // not valid UTF-8 on purpose
        $mail = new AccountCredentials('Ama', 'candidate', 'PS/1', 'secret', 'https://example.test', 'Reason', null, $bytes, 'v.pdf');

        $this->assertSame($bytes, base64_decode($mail->attachmentBase64));
        $this->assertNotFalse(json_encode(['data' => $mail->attachmentBase64]));
    }

    public function test_only_ghana_mobile_numbers_can_be_texted(): void
    {
        $to = fn ($p) => \App\Services\Sms\PhoneNumber::toGhanaMsisdn($p);

        $this->assertSame('233244123456', $to('0244123456'));
        $this->assertSame('233551234567', $to('+233 55 123 4567'));
        $this->assertNull($to('0101000005'));   // demo data range
        $this->assertNull($to('0302123456'));   // landline
        $this->assertNull($to('12345'));
        // Demo voters can never receive an SMS.
        $this->assertNull(User::where('school_id', 'PS/DEM/25/0005')->first()->smsPhone());
    }

    public function test_voucher_still_created_when_pdf_cannot_be_made(): void
    {
        $mail = new VoucherIssued('Ama', 'a@example.test', 'UCC-EVOTE-X', 'pw', 'SRC', null, 'v.pdf');

        $this->assertSame([], $mail->attachments());
    }

    public function test_every_email_template_renders(): void
    {
        $voter = User::where('role', 'voter')->first();
        \App\Support\VoterCredentials::issue($voter);
        $nominee = \App\Models\Nominee::has('supporters')->firstOrFail();
        $supporter = $nominee->supporters->first();
        $supporter->confirmation_token = 'tok';
        $candidate = \App\Models\Candidate::real()->with('portfolio')->first();

        $mails = [
            new \App\Mail\VerifyVoterEmail($voter, $voter->verificationUrl(), $voter->evotepassword),
            new \App\Mail\VoteConfirmation($voter, Poll::first()->only(['id', 'title', 'poll_type', 'start_date']), new \Illuminate\Database\Eloquent\Collection([$candidate]), '127.0.0.1'),
            new \App\Mail\GuarantorApprovalRequest($supporter, $nominee),
            new AccountCredentials('Ama', 'candidate', 'PS/1', 'pw', 'https://example.test', 'Reason', 'Note'),
            new VoucherIssued('Ama', 'a@example.test', 'UCC-EVOTE-X', 'pw', 'SRC', null, 'v.pdf', 'PS/1', '1 Jan 2027'),
        ];

        foreach ($mails as $mail) {
            $this->assertNotEmpty($mail->render(), $mail::class.' did not render');
        }
    }

    public function test_staff_and_candidate_emails_send_through_the_real_queue(): void
    {
        $admin = User::where('school_id', 'DEMO/ADMIN/01')->first();
        $sent = 0;
        Event::listen(MessageSent::class, function () use (&$sent) {
            $sent++;
        });

        $this->actingAs($admin)->post(route('staff.store'), [
            'school_id' => 'EC/NEW/02', 'firstName' => 'Kofi', 'lastName' => 'Mensah', 'email' => 'kofi@example.test', 'role' => 'moderator', 'hall' => 'ATL',
        ])->assertSessionHas('success');

        $nominee = \App\Models\Nominee::where('role', 'aspirant')->firstOrFail();
        $this->actingAs($admin)->post(route('nominees.make-candidate', $nominee), [
            'poll_id' => Poll::where('status', 'active')->first()->id, 'ballot_number' => 8,
        ])->assertSessionHas('success');

        $this->work();
        $this->work();

        $this->assertSame(0, DB::table('failed_jobs')->count(), (string) DB::table('failed_jobs')->value('exception'));
        $this->assertSame(2, $sent);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertTrue(Ticket::count() > 0);
    }
}
