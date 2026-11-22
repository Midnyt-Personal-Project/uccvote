<?php

namespace App\Models;

use App\Models\Poll;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Crypt;

class Ticket extends Authenticatable
{
    protected $fillable = [
        'poll_id',
        'voucher_type',
        'Voucher',
        'name',
        'team',
        'plain_password', 
        'email',
        'Password',
        'school_id',
        'expire_at',
    ];

    /**
     * Decrypt the stored encrypted plaintext password for admin display.
     *
     * NOTE: This only works if the `tickets.password_encrypted` column exists
     * and rows have valid encrypted values encrypted using the same APP_KEY.
     */
    //relation with user
    public function user(){
        return $this->belongsTo(User::class, "school_id");
    }

    /** Student vouchers are the only ones that check a CGPA. */
    public function isStudent(): bool
    {
        return ($this->voucher_type ?? 'student') === 'student';
    }

    public function idLabel(): string
    {
        return ['staff' => 'Staff ID', 'other' => 'ID number'][$this->voucher_type] ?? 'Student ID';
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class, 'poll_id', 'id');
    }

   protected function casts(): array
{
    return [
        'expire_at'=> 'datetime',
    ];
}
}

