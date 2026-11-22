<?php

namespace App\Models;

use App\Models\Candidate_coalition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Election_coalition extends Model
{
    //
    use HasFactory;
    protected $fillable = [
        'title',
        'start_time',
        'description',
        'end_time',
        'start_date',
        'status',
        'queryString',
        'poll_type',
        'total_voters',
        'votes_received',
        'vote_status'
    ];
    // In election_coalition model
    protected $casts = [
        'all_portfolios' => 'array',
        'skipped_votes_breakdown' => 'array',
        'published_at' => 'datetime',
    ];

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
    
    public function candidates()
    {
        return $this->hasMany(Candidate_coalition::class);
    }
    public function votes()
    {
        return $this->hasMany(Votes::class);
    }
    public function pollSettings()
    {
        return $this->hasOne(PollSettings::class);
    }
}
