<?php

namespace App\Jobs;

use App\Support\DirectorySync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Syncs one page of students or staff, then queues the next page.
 * A failed page is retried a few times with a growing wait, never forever.
 */
class SyncDirectoryPage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $tries = 5;

    public $timeout = 600;

    /** Safety stop: 2,000 pages of 500 is a million records. */
    public const MAX_PAGES = 2000;

    public function __construct(
        public string $source,
        public string $run,
        public int $offset = 0,
        public int $page = 1,
        public ?string $previousFirstId = null,
    ) {}

    public function backoff(): array
    {
        return [15, 60, 180, 600];
    }

    public function handle(): void
    {
        // A newer sync replaced this one: stop quietly.
        if (! DirectorySync::isCurrent($this->source, $this->run)) {
            return;
        }

        // On the "sync" queue driver everything runs in one PHP process.
        if (config('queue.default') === 'sync') {
            @set_time_limit(0);
        }

        $limit = DirectorySync::pageSize();
        $rows = DirectorySync::fetchPage($this->source, $this->offset, $limit);

        // Stop if the API ignores offset and keeps sending the same page.
        $firstId = $rows ? DirectorySync::idOf($this->source, $rows[0]) : null;
        if ($rows && $firstId !== null && $firstId === $this->previousFirstId) {
            DirectorySync::record($this->source, $this->run, [], 0, 'finished', 'The records API returned the same page twice, so the sync stopped there.');
            Log::warning("[Directory sync] {$this->source}: API repeated a page at offset {$this->offset}; stopping.");

            return;
        }

        $stats = DirectorySync::savePage($this->source, $rows);
        $more = count($rows) >= $limit && $this->page < self::MAX_PAGES;

        DirectorySync::record($this->source, $this->run, $stats, count($rows), $more ? null : 'finished');

        Log::info("[Directory sync] {$this->source} page {$this->page}", $stats + ['offset' => $this->offset, 'rows' => count($rows)]);

        if ($more) {
            static::dispatch($this->source, $this->run, $this->offset + $limit, $this->page + 1, $firstId);
        }
    }

    public function failed(?\Throwable $e): void
    {
        DirectorySync::record($this->source, $this->run, [], 0, 'failed', "Stopped at page {$this->page}: ".($e?->getMessage() ?? 'unknown error'));
    }
}
