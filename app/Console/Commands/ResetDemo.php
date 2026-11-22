<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Models\Nominee;
use App\Models\Poll;
use App\Models\Portfolios;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\Votes;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Removes only the demo records (IDs starting PS/DEM or DEMO, elections whose
 * candidates are demo candidates) and seeds fresh demo data. Real data is untouched.
 */
class ResetDemo extends Command
{
    protected $signature = 'demo:reset
        {--remove : Only remove the demo data, do not seed it again}
        {--force : Do not ask for confirmation when APP_ENV is production}';

    protected $description = 'Remove and re-create the demo voters, staff, elections and nominations';

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force') && ! $this->confirm('APP_ENV is production. Remove demo data here anyway?')) {
            return self::FAILURE;
        }

        DB::transaction(function () {
            $users = User::where('school_id', 'like', 'PS/DEM/%')->orWhere('school_id', 'like', 'DEMO/%')->pluck('id');
            $polls = Candidate::where('school_id', 'like', 'PS/DEM/%')->distinct()->pluck('poll_id');

            Votes::whereIn('poll_id', $polls)->orWhereIn('user_id', $users)->delete();
            DB::table('candidate_coalitions')->whereIn('election_coalition_id', $polls)->delete();
            DB::table('election_coalitions')->whereIn('id', $polls)->delete();
            Candidate::whereIn('poll_id', $polls)->delete();
            Portfolios::whereIn('poll_id', $polls)->delete();
            Poll::whereIn('id', $polls)->delete();
            Nominee::where('reg_number', 'like', 'PS/DEM/%')->delete(); // supporters cascade
            Ticket::where('Voucher', 'like', 'UCC-EVOTE-DEMO%')->delete();
            \App\Models\Contest::where('slug', 'like', 'demo-%')->delete(); // nominees and payments cascade
            UserActivity::whereIn('user_id', $users)->orWhere('school_id', 'like', 'PS/DEM/%')->orWhere('school_id', 'like', 'DEMO/%')->delete();
            DB::table('sessions')->whereIn('user_id', $users)->delete();
            User::whereIn('id', $users)->delete();
        });

        $this->info('Demo data removed.');

        if (! $this->option('remove')) {
            $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        }

        return self::SUCCESS;
    }
}
