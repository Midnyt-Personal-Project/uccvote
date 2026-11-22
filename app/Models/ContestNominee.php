<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContestNominee extends Model
{
    protected $fillable = ['contest_id', 'name', 'category', 'code', 'photo_path', 'bio', 'votes'];

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }

    /** A short code that is easy to type on a phone keypad, e.g. "A12". */
    public static function newCode(): string
    {
        do {
            $code = Str::upper(Str::random(1)).random_int(10, 999);
        } while (! ctype_alpha($code[0]) || static::where('code', $code)->exists());

        return $code;
    }

    public function photoUrl(): string
    {
        if ($this->photo_path) {
            return Storage::disk('public')->url($this->photo_path);
        }

        $initials = collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#00205B"/>'
            .'<text x="50" y="62" font-family="Arial" font-size="38" font-weight="700" fill="#F5B800" text-anchor="middle">'.e(mb_strtoupper($initials)).'</text></svg>'
        );
    }
}
