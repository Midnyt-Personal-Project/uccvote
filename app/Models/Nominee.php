<?php

namespace App\Models;

use App\Models\documents;
use App\Models\supporters;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Nominee extends Model
{
    use HasFactory;

    protected $fillable = [
        'poll_id',
        'portfolio_id',
        'full_name',
        'reg_number',
        'position',
        'phone',
        'email',
        'hall',
        'program',
        'nominee_cgpa',
        'medical_clearance',
        'fee_paid',
        'declaration_signed',
        'photo_path',
        'role',
        'rejection_reason',
        'verified',
        'status'
    ];

    protected $casts = [
        'medical_clearance' => 'boolean',
        'fee_paid' => 'boolean',
        'declaration_signed' => 'boolean',
        'nominee_cgpa' => 'decimal:2', // Changed from 'cgpa' to 'nominee_cgpa'
        'verified' => 'boolean'
    ];

    public function supporters()
    {
        return $this->hasMany(supporters::class);
    }

    public function runningMate()
    {
        return $this->hasOne(running_mates::class);
    }

    public function documents()
    {
        return $this->hasMany(documents::class);
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function portfolio()
    {
        return $this->belongsTo(Portfolios::class, 'portfolio_id');
    }

    /** The nomination belonging to a voucher holder, scoped to the voucher's election. */
    public static function forTicket($ticket): ?self
    {
        return static::where('reg_number', $ticket->school_id)
            ->when($ticket->poll_id, fn ($q) => $q->where('poll_id', $ticket->poll_id))
            ->latest('id')
            ->first();
    }
}


