<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Contest extends Model
{
    protected $fillable = [
        'title', 'slug', 'description', 'banner_path', 'vote_price', 'max_votes_per_payment',
        'status', 'featured', 'show_tally', 'starts_at', 'ends_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'show_tally' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function nominees(): HasMany
    {
        return $this->hasMany(ContestNominee::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ContestPayment::class);
    }

    /** Contests the public can see (live, or closed with the tally shown). */
    public function scopePublic(Builder $q): Builder
    {
        return $q->whereIn('status', ['live', 'closed']);
    }

    /** Taking votes right now. */
    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('status', 'live')
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isOpen(): bool
    {
        return $this->status === 'live'
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function stateLabel(): string
    {
        return match (true) {
            $this->isOpen() => 'Voting open',
            $this->status === 'live' && $this->starts_at?->isFuture() => 'Opens '.$this->starts_at->format('j M, g:i a'),
            $this->status === 'draft' => 'Draft',
            default => 'Closed',
        };
    }

    public function priceLabel(): string
    {
        return static::money($this->vote_price);
    }

    public static function money(int $pesewas): string
    {
        return 'GH₵ '.number_format($pesewas / 100, 2);
    }

    public function bannerUrl(): string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : asset('images/ucc_general_voting.jpg');
    }
}
