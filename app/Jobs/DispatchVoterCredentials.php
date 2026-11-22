<?php

namespace App\Jobs;

use App\Models\User;
use App\Support\VoterCredentials;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

/**
 * Fans out SendVoterCredentials jobs for every matching voter in chunks, so
 * the admin's request returns immediately even for tens of thousands of voters.
 *
 * With $sendNow = false it only issues tokens (for the bulk SMS export).
 */
class DispatchVoterCredentials implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    /**
     * @param  array{hall?:string|null,type?:string|null,status?:string|null,only_pending?:bool}  $filters
     */
    public function __construct(
        public array $filters = [],
        public string $channel = 'sms',
        public bool $sendNow = true,
        public ?int $requestedBy = null,
    ) {
        $this->onQueue(config('voting.notification_queue'));
    }

    public function handle(): void
    {
        $total = 0;

        static::query($this->filters)->select('id')->chunkById(500, function ($voters) use (&$total) {
            $total += $voters->count();

            if (! $this->sendNow) {
                foreach (User::whereIn('id', $voters->pluck('id'))->get() as $voter) {
                    if (! VoterCredentials::hasValidToken($voter)) {
                        VoterCredentials::issue($voter);
                    }
                }

                return;
            }

            Bus::batch($voters->map(fn ($v) => new SendVoterCredentials($v->id, $this->channel))->all())
                ->name("voter-credentials:{$this->channel}")
                ->allowFailures()
                ->onQueue(config('voting.notification_queue'))
                ->dispatch();
        });

        Log::info('Voter credentials dispatched', [
            'voters' => $total,
            'channel' => $this->channel,
            'send_now' => $this->sendNow,
            'filters' => $this->filters,
            'requested_by' => $this->requestedBy,
        ]);
    }

    /** Voters matched by the admin's filters (shared with the export). */
    public static function query(array $filters): Builder
    {
        return User::query()
            ->where('role', 'voter')
            ->when($filters['hall'] ?? null, fn ($q, $hall) => $q->where('hall', $hall))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['status'] ?? 'unverified', function ($q, $status) {
                $status === 'all' ? $q : $q->where('action', $status);
            })
            ->when($filters['only_pending'] ?? false, fn ($q) => $q->where(fn ($w) => $w->whereNull('broadcast_status')->orWhere('broadcast_status', '!=', 'sent')));
    }
}
