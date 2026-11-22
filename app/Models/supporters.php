<?php

namespace App\Models;

use App\Models\Nominee;
use Illuminate\Database\Eloquent\Model;

class supporters extends Model
{
    //
    protected $fillable = [
        'nominee_id',
        'name',
        'reg_number',
        'hall',
        'department',
        'program',
        'phone',
        'date',
        'email',
        'confirmation_token',
        'id_copy_path',
        'verified'
    ];

    // The token lets a guarantor approve; it must never reach the nominee's browser.
    protected $hidden = [
        'confirmation_token',
    ];

    protected $casts = [
        'verified' => 'boolean',
        'date' => 'date'
    ];
    public function nominee()
    {
        return $this->belongsTo(Nominee::class);
    }
}
