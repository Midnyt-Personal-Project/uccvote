<?php

namespace App\Jobs;

use App\Support\DirectorySync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Starts a Students sync. The records are fetched and saved one page at a time by
 * SyncDirectoryPage, so a large sync never hits the PHP time limit.
 */
class FetchStudentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 1;

    public function handle(): void
    {
        SyncDirectoryPage::dispatch('students', DirectorySync::start('students'));
    }
}
