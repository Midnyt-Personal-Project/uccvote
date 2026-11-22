<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ContestPayment extends Model
{
    protected $fillable = [
        'contest_id', 'contest_nominee_id', 'reference', 'channel', 'votes', 'amount', 'currency',
        'email', 'phone', 'network', 'status', 'gateway_message', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }

    public function nominee(): BelongsTo
    {
        return $this->belongsTo(ContestNominee::class, 'contest_nominee_id');
    }

    public static function newReference(): string
    {
        return 'UCCV-'.now()->format('ymd').'-'.Str::upper(Str::random(10));
    }
}
