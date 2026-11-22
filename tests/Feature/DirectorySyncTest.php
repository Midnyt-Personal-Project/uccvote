<?php

namespace Tests\Feature;

use App\Jobs\FetchStaffsJob;
use App\Jobs\FetchStudentsJob;
use App\Models\User;
use App\Support\DirectorySync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DirectorySyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.bsapi.page_size' => 50,
            'services.bsapi.login_url' => 'https://records.test/login',
            'services.bsapi.student_all_url' => 'https://records.test/students',
            'services.bsapi.staff_url_all' => 'https://records.test/staff',
        ]);
    }

    private function students(int $total): array
    {
        return collect(range(1, $total))->map(fn ($i) => [
            'regno' => sprintf('PS/SYN/24/%04d', $i), 'fname' => 'Ama', 'lname' => "Student{$i}",
            'hallid' => 'CASFORD', 'inst_email' => "s{$i}@stu.ucc.edu.gh", 'cellphone' => '0101234567',
        ])->all();
    }

    public function test_students_sync_page_by_page_and_keep_existing_voters(): void
    {
        $all = $this->students(120);
        $existing = User::factory()->create(['school_id' => 'PS/SYN/24/0001', 'action' => 'verified', 'evotepassword' => '111111']);
        $oldPassword = $existing->password;

        Http::fake([
            'records.test/login' => Http::response(['token' => 'abc']),
            'records.test/students*' => function ($request) use ($all) {
                return Http::response(array_slice($all, (int) $request['offset'], (int) $request['limit']));
            },
        ]);

        FetchStudentsJob::dispatchSync();

        $this->assertSame(120, User::where('school_id', 'like', 'PS/SYN/%')->count());
        $existing->refresh();
        $this->assertSame('verified', $existing->action);
        $this->assertSame('111111', $existing->evotepassword);
        $this->assertSame($oldPassword, $existing->password);
        $this->assertSame('Student1', $existing->lastName);

        $status = DirectorySync::status('students');
        $this->assertSame('finished', $status['state']);
        $this->assertSame(3, $status['pages']);
        $this->assertSame(119, $status['created']);
        $this->assertSame(1, $status['updated']);

        // Logged in once (token cached), then one request per page.
        Http::assertSentCount(4);
        $this->assertTrue(User::where('school_id', 'PS/SYN/24/0050')->value('evotepassword') !== null);
    }

    public function test_api_that_ignores_paging_does_not_loop_forever(): void
    {
        $page = $this->students(50);
        Http::fake([
            'records.test/login' => Http::response(['token' => 'abc']),
            'records.test/students*' => Http::response($page),
        ]);

        FetchStudentsJob::dispatchSync();

        $this->assertSame(50, User::where('school_id', 'like', 'PS/SYN/%')->count());
        $this->assertSame('finished', DirectorySync::status('students')['state']);
        Http::assertSentCount(3);
    }

    public function test_failed_page_is_marked_and_does_not_retry_forever(): void
    {
        Http::fake([
            'records.test/login' => Http::response(['token' => 'abc']),
            'records.test/staff*' => Http::response('down', 503),
        ]);

        try {
            FetchStaffsJob::dispatchSync();
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('503', $e->getMessage());
        }

        $this->assertSame('failed', DirectorySync::status('staff')['state']);
        Http::assertSentCount(2);
    }

    public function test_admin_can_start_sync_and_read_progress(): void
    {
        Http::fake([
            'records.test/login' => Http::response(['token' => 'abc']),
            'records.test/students*' => Http::response($this->students(10)),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('fetchStudents'))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->getJson(route('database.sync-status'))->assertOk()->assertJsonPath('students.state', 'finished')->assertJsonPath('students.created', 10);
    }
}
