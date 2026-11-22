<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Contest;
use App\Models\Election_coalition;
use App\Models\Nominee;
use App\Models\Poll;
use App\Models\PollSettings;
use App\Models\Portfolios;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Votes;
use App\Models\supporters;
use App\Support\Avatar;
use App\Support\ResultsArchive;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Realistic demo data for trying the whole flow locally:
 *  - 120 students in 6 halls + 15 staff voters (password 123456)
 *  - staff accounts for each role (password Demo@12345)
 *  - SRC elections and a Casford hall election running at the same time
 *    (the hall one closes in 25 minutes so the "closing soon" ticker shows)
 *  - a staff election tomorrow, and last year's SRC results already published
 *  - nomination vouchers and nominations at different stages
 * Re-running is safe: it stops if demo voters already exist.
 */
class DemoSeeder extends Seeder
{
    private const HALLS = ['CASFORD', 'ATL', 'VALCO', 'OGUAA', 'ADEHYE', 'KNHALL'];

    /** Running number for demo candidate IDs: PS/DEM/C/001, 002, … */
    private int $candidateNo = 0;

    private const FIRST = ['Kwame', 'Ama', 'Kofi', 'Abena', 'Yaw', 'Efua', 'Kojo', 'Akosua', 'Kwesi', 'Adwoa', 'Fiifi', 'Esi', 'Nana', 'Afia', 'Ekow', 'Araba', 'Kobina', 'Yaa', 'Paa', 'Akua'];

    private const LAST = ['Mensah', 'Owusu', 'Boateng', 'Asante', 'Addo', 'Ofori', 'Quansah', 'Arthur', 'Amoah', 'Darko', 'Appiah', 'Sarpong', 'Agyeman', 'Ansah', 'Eshun', 'Baidoo'];

    public function run(): void
    {
        $this->contest();

        if (User::where('school_id', 'like', 'PS/DEM/%')->exists()) {
            $this->command?->info('Demo data already present; skipping.');

            return;
        }

        $students = $this->students();
        $this->staffVoters();
        $this->staffAccounts();

        $portfolios = $this->portfolios();
        $now = now();

        // 1. SRC elections: live, closes in 2 hours.
        $src = $this->poll('SRC Elections '.$now->year, 'UCC GENERAL VOTING', 'UCC GENERAL VOTING', $now->copy()->subHour(), $now->copy()->addHours(2), 'active', 'Students’ Representative Council general elections.', true);
        $this->ballot($src, [
            $portfolios['SRC PRESIDENT'] => [['Kwame', 'Asante', 'Students first, always'], ['Abena', 'Owusu', 'A voice for every hall'], ['Kojo', 'Arthur', 'Better welfare, better UCC']],
            $portfolios['SRC SECRETARY'] => [['Yaw', 'Boateng', 'Organised and accountable'], ['Efua', 'Addo', 'Transparency in every record']],
            $portfolios['SRC TREASURER'] => [['Nana', 'Ofori', 'Every cedi accounted for'], ['Akosua', 'Darko', 'Open books, open doors']],
        ]);
        $this->castVotes($src, $students->take(45));

        // 2. Casford hall election at the same time: closes in 25 minutes (shows the news ticker).
        $hall = $this->poll('Casford Hall JCRC '.$now->year, 'HALL', 'CASFORD', $now->copy()->subMinutes(30), $now->copy()->addMinutes(25), 'active', 'Junior Common Room Council elections for Casely-Hayford Hall.', true);
        $this->ballot($hall, [
            $portfolios['HALL PRESIDENT'] => [['Fiifi', 'Quansah', 'Casford pride', 'CASFORD'], ['Araba', 'Eshun', 'A home away from home', 'CASFORD']],
        ]);
        $this->castVotes($hall, $students->where('hall', 'CASFORD')->take(8));

        // 3. Staff election tomorrow.
        $staffPoll = $this->poll('Staff Association Elections', 'SPECIAL VOTING', 'SM SS PERMANENT', $now->copy()->addDay()->setTime(8, 0), $now->copy()->addDay()->setTime(16, 0), 'inactive', 'Senior members and senior staff representatives.', false);
        $this->ballot($staffPoll, [
            $portfolios['STAFF REPRESENTATIVE'] => [['Kobina', 'Sarpong', 'Your welfare, my priority'], ['Afia', 'Agyeman', 'Fair conditions for all staff']],
        ]);

        // 4. Last year's SRC election, closed and published.
        $past = $this->poll('SRC Elections '.($now->year - 1), 'UCC GENERAL VOTING', 'UCC GENERAL VOTING', $now->copy()->subYear()->setTime(7, 0), $now->copy()->subYear()->setTime(17, 0), 'complete', 'Last year’s SRC general elections.', true);
        $this->ballot($past, [
            $portfolios['SRC PRESIDENT'] => [['Paa', 'Appiah', 'Forward together'], ['Adwoa', 'Mensah', 'Students at the centre']],
            $portfolios['SRC SECRETARY'] => [['Ekow', 'Baidoo', 'Records you can trust'], ['Yaa', 'Ansah', 'Clear communication']],
        ]);
        $this->castVotes($past, $students->take(90));
        ResultsArchive::archive(collect([$past->fresh('pollSettings')]));
        // Last year's results are already approved and on the public page.
        Election_coalition::whereKey($past->id)->update(['published_at' => now()->subYear()->addDay()]);

        $this->nominations($portfolios, $src, $hall, $staffPoll);

        $this->command?->table(['Who', 'Login', 'Password'], [
            ['Administrator', 'DEMO/ADMIN/01  at /admin', 'Demo@12345'],
            ['Super moderator (all halls, nominations)', 'DEMO/SMOD/01  at /public-room', 'Demo@12345'],
            ['Moderator (Casford)', 'DEMO/MOD/01  at /public-room', 'Demo@12345'],
            ['Verification officer (Casford)', 'DEMO/VO/CASFORD  at /admin or /public-room', 'Demo@12345'],
            // Voted SRC already, Casford hall ballot still open: shows two elections at once.
            ['Voter (Casford, 1 ballot left)', $students[11]->school_id.'  at /voter-login', '123456'],
            ['Voter (Valco, nothing voted yet)', $students[46]->school_id.'  at /voter-login', '123456'],
            ['Voter needing verification', $students[4]->school_id.'  (verify at the desk, DOB '.$students[4]->DOB.')', '123456'],
            ['Candidate (SRC President #1)', 'PS/DEM/C/001  at /candidate-login', 'Demo@12345'],
            ['Nomination voucher (new, student)', 'UCC-EVOTE-DEMO1  at /normination-landing-page', 'Demo@12345'],
            ['Nomination voucher (new, staff)', 'UCC-EVOTE-DEMO6  at /normination-landing-page', 'Demo@12345'],
        ]);
    }


    /** A live paid-voting contest (website + USSD). Safe to run again. */
    private function contest(): void
    {
        if (Contest::where('slug', 'demo-mr-miss-ucc')->exists()) {
            return;
        }

        $contest = Contest::create([
            'title' => 'Mr & Miss UCC '.now()->year,
            'slug' => 'demo-mr-miss-ucc',
            'description' => 'Vote for the face of UCC. Every vote counts: buy as many as you like on the website or by USSD.',
            'vote_price' => 100, // GH₵ 1.00
            'status' => 'live',
            'featured' => true,
            'show_tally' => true,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(5),
        ]);

        foreach ([
            ['Kwesi Mensah', 'Mr UCC', 'DM101', 'Level 300, Physics', 182],
            ['Yaw Ofori', 'Mr UCC', 'DM102', 'Level 200, Economics', 147],
            ['Kofi Asamoah', 'Mr UCC', 'DM103', 'Level 400, Law', 96],
            ['Esi Badu', 'Miss UCC', 'DM201', 'Level 300, Nursing', 210],
            ['Ama Serwaa', 'Miss UCC', 'DM202', 'Level 200, Business', 175],
            ['Adjoa Quaye', 'Miss UCC', 'DM203', 'Level 100, Education', 64],
        ] as [$name, $category, $code, $bio, $votes]) {
            $nominee = $contest->nominees()->create(compact('name', 'category', 'code', 'bio', 'votes'));

            // Matching paid demo payments so the totals add up.
            $contest->payments()->create([
                'contest_nominee_id' => $nominee->id,
                'reference' => 'DEMO-'.$code,
                'channel' => $votes % 2 ? 'ussd' : 'web',
                'votes' => $votes,
                'amount' => $votes * $contest->vote_price,
                'email' => 'supporter@example.com',
                'phone' => '233100000000',
                'status' => 'paid',
                'paid_at' => now()->subHours(3),
                'gateway_message' => 'Demo',
            ]);
        }
    }

    /* ------------------------------------------------------------------ */

    private function students()
    {
        $students = collect();
        $n = 0;

        foreach (self::HALLS as $hall) {
            for ($i = 0; $i < 20; $i++) {
                $n++;
                $students->push(User::forceCreate([
                    'firstName' => self::FIRST[$n % count(self::FIRST)],
                    'lastName' => self::LAST[($n * 7) % count(self::LAST)],
                    'school_id' => sprintf('PS/DEM/25/%04d', $n),
                    'email' => "demo.student{$n}@example.test",
                    'phone' => '010'.str_pad((string) (1000000 + $n), 7, '0', STR_PAD_LEFT), // 010… is not a mobile range: demo voters can never be texted
                    'gender' => $n % 2 ? 'male' : 'female',
                    'hall' => $hall,
                    'Programs' => ['BSc. Computer Science', 'BA. Economics', 'BEd. Mathematics', 'BSc. Nursing'][$n % 4],
                    'DOB' => sprintf('2003-%02d-%02d', ($n % 12) + 1, ($n % 27) + 1),
                    'type' => 'student',
                    'role' => 'voter',
                    // Most are verified so you can log straight in; a few are left to verify at the desk.
                    'action' => $n % 5 === 0 ? 'unverified' : 'verified',
                    // Verified "today" so they show (blue) on the public room wall.
                    'verified_at' => $n % 5 === 0 ? null : now()->subMinutes($n),
                    'evotepassword' => '123456',
                    'password' => '123456',
                ]));
            }
        }

        return $students;
    }

    private function staffVoters(): void
    {
        foreach (range(1, 15) as $i) {
            User::forceCreate([
                'firstName' => self::FIRST[($i * 3) % count(self::FIRST)],
                'lastName' => self::LAST[($i * 5) % count(self::LAST)],
                'school_id' => sprintf('PS/DEM/ST/%03d', $i),
                'email' => "demo.staff{$i}@example.test",
                'phone' => '010'.str_pad((string) (2000000 + $i), 7, '0', STR_PAD_LEFT),
                'gender' => $i % 2 ? 'female' : 'male',
                'hall' => 'SPECIAL',
                'Programs' => ['SM PERMANENT', 'SS PERMANENT', 'JS CONTRACT'][$i % 3],
                'type' => 'staff',
                'role' => 'voter',
                'action' => 'verified',
                'evotepassword' => '123456',
                'password' => '123456',
            ]);
        }
    }

    private function staffAccounts(): void
    {
        $accounts = [
            ['DEMO/ADMIN/01', 'Demo', 'Administrator', 'admin', null],
            ['DEMO/VO/CASFORD', 'Esi', 'Officer', 'verification_officer', 'CASFORD'],
            ['DEMO/VO/ATL', 'Kweku', 'Officer', 'verification_officer', 'ATL'],
            ['DEMO/MOD/01', 'Ama', 'Moderator', 'moderator', 'CASFORD'],
            ['DEMO/SMOD/01', 'Kofi', 'Supervisor', 'super_moderator', null],
        ];

        foreach ($accounts as [$id, $first, $last, $role, $hall]) {
            User::forceCreate([
                'firstName' => $first, 'lastName' => $last, 'school_id' => $id, 'role' => $role, 'hall' => $hall,
                'gender' => 'female', 'email' => strtolower(str_replace('/', '.', $id)).'@example.test',
                'evotepassword' => Str::random(12), 'password' => 'Demo@12345',
            ]);
        }
    }

    /** @return array<string, int> portfolio name => id */
    private function portfolios(): array
    {
        $rows = [
            ['SRC PRESIDENT', 'UCC GENERAL VOTING', true, true],
            ['SRC SECRETARY', 'UCC GENERAL VOTING', true, false],
            ['SRC TREASURER', 'UCC GENERAL VOTING', true, false],
            ['HALL PRESIDENT', 'HALL', false, false],
            ['STAFF REPRESENTATIVE', 'SPECIAL VOTING', true, false],
        ];

        $ids = [];
        foreach ($rows as $i => [$name, $type, $open, $mate]) {
            $ids[$name] = Portfolios::firstOrCreate(['name' => $name, 'poll_id' => null], [
                'type' => $type, 'nomination_open' => $open, 'requires_running_mate' => $mate, 'display_order' => $i,
            ])->id;
        }

        return $ids;
    }

    private function poll(string $title, string $type, string $scope, Carbon $start, Carbon $end, string $status, string $description, bool $liveResults): Poll
    {
        $poll = Poll::create([
            'title' => $title,
            'poll_type' => $type,
            'description' => $description,
            'start_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_date' => $end->toDateString(),
            'end_time' => $end->format('H:i'),
            'status' => $status,
            'allow_skip' => true,
            'image' => match ($type) {
                'HALL' => 'default_image/hall.jpg',
                'SPECIAL VOTING' => 'default_image/special_voting.jpg',
                default => 'default_image/ucc_general_voting.jpg',
            },
        ]);

        PollSettings::create([
            'poll_id' => $poll->id,
            'querystring' => $scope,
            'all_portfolios' => '[]',
            'display_ballot_numbers' => true,
            'show_teaser' => true,
            'hide_profile_pictures' => false,
            'show_live_results' => $liveResults,
            'send_result_slips' => false,
        ]);

        return $poll;
    }

    /** @param array<int, array<int, array>> $ballot portfolio id => [[first, last, slogan, hall?], ...] */
    private function ballot(Poll $poll, array $ballot): void
    {
        $names = [];
        foreach ($ballot as $portfolioId => $people) {
            $names[] = Portfolios::find($portfolioId)->name;
            foreach ($people as $i => $person) {
                [$first, $last, $slogan] = $person;
                Candidate::create([
                    'poll_id' => $poll->id,
                    'portfolio_id' => $portfolioId,
                    'first_name' => $first,
                    'last_name' => $last,
                    'team_name' => "{$first} {$last}",
                    'teaser' => $slogan,
                    'biography' => "{$first} {$last} is a final-year student who has served on several hall and departmental committees.",
                    'hall' => $person[3] ?? self::HALLS[$i % count(self::HALLS)],
                    'ballot_number' => (string) ($i + 1),
                    'cgpa' => '3.'.(4 + $i),
                    'ghana_card_id' => 'GHA-DEMO-'.Str::upper(Str::random(6)),
                    'school_id' => sprintf('PS/DEM/C/%03d', ++$this->candidateNo),
                    'password' => bcrypt('Demo@12345'),
                    'image_path' => Avatar::make("{$first} {$last}", $poll->id * 100 + $portfolioId * 10 + $i, 'candidates/demo'),
                    'role' => 'candidate',
                ]);
            }
            Candidate::skipOptionFor($poll->id, $portfolioId);
        }

        $poll->pollSettings()->update(['all_portfolios' => json_encode($names)]);
    }

    /** Each voter picks a candidate (or skips) in every portfolio of the poll. */
    private function castVotes(Poll $poll, $voters): void
    {
        $byPortfolio = Candidate::where('poll_id', $poll->id)->with('portfolio')->get()->groupBy('portfolio_id');
        $rows = [];
        $at = now();

        foreach ($voters->values() as $v => $voter) {
            foreach ($byPortfolio as $portfolioId => $options) {
                $real = $options->where('is_skip', false)->values();
                // Weighted so results look realistic: first candidate leads, ~8% skip.
                $pick = ($v % 12 === 0) ? $options->firstWhere('is_skip', true) : $real[$v % 5 < 3 ? 0 : (($v % 5) % $real->count())];
                $rows[] = [
                    'poll_id' => $poll->id, 'candidate_id' => $pick->id, 'portfolio_id' => $portfolioId, 'user_id' => $voter->id,
                    'poll_type' => $pick->portfolio->name, 'votes' => $pick->is_skip ? 0 : 1, 'votes_status' => $pick->is_skip ? 'skipped' : 'voted',
                    'created_at' => $at, 'updated_at' => $at,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Votes::insert($chunk);
        }
    }

    /**
     * Nominations at every stage. SRC ones belong to the general election
     * (super moderator), the Casford one to the hall election (Casford moderator).
     */
    private function nominations(array $portfolios, Poll $poll, Poll $hallPoll, Poll $staffPoll): void
    {
        $stages = [
            ['UCC-EVOTE-DEMO1', 'PS/DEM/N/001', 'Joseph Kwarteng', null, null, $poll, 'student'],
            // Waiting for review: nominee → aspirant
            ['UCC-EVOTE-DEMO2', 'PS/DEM/N/002', 'Grace Amponsah', 'SRC SECRETARY', ['submitted', 'nominee'], $poll, 'student'],
            // Vetted: aspirant → candidate (give a ballot number)
            ['UCC-EVOTE-DEMO4', 'PS/DEM/N/004', 'Michael Ofosu', 'SRC TREASURER', ['submitted', 'aspirant'], $poll, 'student'],
            ['UCC-EVOTE-DEMO3', 'PS/DEM/N/003', 'Samuel Tetteh', 'SRC TREASURER', ['approved', 'candidate'], $poll, 'student'],
            // Casford hall election: handled by the Casford moderator
            ['UCC-EVOTE-DEMO5', 'PS/DEM/N/005', 'Efua Mensah', 'HALL PRESIDENT', ['submitted', 'nominee'], $hallPoll, 'student'],
            // Staff voucher, not used yet: no CGPA on the form
            ['UCC-EVOTE-DEMO6', 'PS/DEM/ST/001', 'Staff Aspirant', null, null, $staffPoll, 'staff'],
        ];

        foreach ($stages as [$voucher, $reg, $name, $position, $state, $forPoll, $type]) {
            Ticket::create(['Voucher' => $voucher, 'poll_id' => $forPoll->id, 'voucher_type' => $type, 'name' => $name, 'team' => 'Demo team', 'school_id' => $reg, 'Password' => bcrypt('Demo@12345'), 'expire_at' => now()->addDays(5)]);

            if (! $position) {
                continue; // voucher not used yet
            }

            $nominee = Nominee::create([
                'poll_id' => $forPoll->id,
                'portfolio_id' => $portfolios[$position], 'full_name' => $name, 'reg_number' => $reg, 'position' => $position,
                'phone' => '0104000999', 'email' => strtolower(str_replace(' ', '.', $name)).'@example.test', 'hall' => 'CASFORD',
                'program' => 'BSc. Computer Science', 'nominee_cgpa' => 3.45, 'status' => $state[0], 'role' => $state[1], 'verified' => true,
            ]);

            foreach ([1, 2] as $g) {
                supporters::create([
                    'nominee_id' => $nominee->id, 'name' => "Guarantor {$g} for {$name}", 'reg_number' => "PS/DEM/G/{$nominee->id}{$g}",
                    'hall' => 'CASFORD', 'department' => 'Computer Science', 'program' => 'BSc. Computer Science', 'phone' => '0100000000',
                    'date' => now()->toDateString(), 'id_copy_path' => '', 'email' => "guarantor{$g}@example.test",
                    'verified' => $state[0] === 'approved' || $g === 1, 'confirmation_token' => $state[0] === 'approved' ? null : Str::random(40),
                ]);
            }
        }
    }

}
