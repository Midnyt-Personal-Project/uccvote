<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class portfolios extends Model
{
    //
    protected $fillable = [
        'poll_id',
        'name',
        'description' ,
        'type',
        'nomination_open',
        'requires_running_mate',
        'min_cgpa',
        'display_order',
    ];

    protected $casts = [
        'nomination_open' => 'boolean',
        'requires_running_mate' => 'boolean',
        'min_cgpa' => 'decimal:2',
    ];

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function candidates()
    {
        return $this->hasMany(Candidate::class, 'portfolio_id');
    }

    /** Parent-Teacher Association positions use the simplified PTA nomination path. */
    public function isPta(): bool
    {
        return strtoupper($this->type) === 'PTA' || str_starts_with(strtoupper($this->name), 'PTA');
    }
}
