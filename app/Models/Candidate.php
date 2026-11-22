<?php

namespace App\Models;

use App\Models\Poll;
use App\Models\Portfolios;
use App\Models\Votes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class candidate extends Authenticatable
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'teaser',
        'team_name',
        'school_id',
        'role',
        'portfolio_id',
        'ghana_card_id',
        'biography',
        'image_path',
        'cgpa',
        'hall',
        'password',
        'ballot_number',
        'poll_id',
        'is_skip',
    ];

    protected $casts = [
        'is_skip' => 'boolean',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Relationship: Poll that the candidate belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    /**
     * Relationship: Votes received by the candidate.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function votes()
    {
        return $this->hasMany(Votes::class);
    }

    /**
     * Calculate total votes for the candidate.
     *
     * @return int
     */
    public function totalVotes()
    {
        return $this->votes()->count();
    }

    /**
     * Relationship: Portfolio that the candidate belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function portfolio()
    {
        return $this->belongsTo(Portfolios::class, 'portfolio_id');
    }

    /** Real people on the ballot (excludes the per-portfolio "Skip" option). */
    public function scopeReal($query)
    {
        return $query->where('is_skip', false);
    }

    public function scopeSkips($query)
    {
        return $query->where('is_skip', true);
    }

    /**
     * The "Skip" option for a portfolio in a poll. It is stored as a candidate
     * so skipped ballots are counted and listed next to the real candidates.
     */
    public static function skipOptionFor(int $pollId, int $portfolioId): self
    {
        return static::firstOrCreate(
            ['poll_id' => $pollId, 'portfolio_id' => $portfolioId, 'is_skip' => true],
            [
                'first_name' => 'Skip',
                'last_name' => '(No vote)',
                'team_name' => 'SKIPPED',
                'teaser' => config('voting.skip_label'),
                'ballot_number' => '0',
                'cgpa' => '0',
                'ghana_card_id' => 'N/A',
                'school_id' => "SKIP-{$pollId}-{$portfolioId}",
                'password' => bcrypt(\Illuminate\Support\Str::random(40)),
                'role' => 'candidate',
                'image_path' => 'default_image/skip.svg',
            ]
        );
    }
}