<?php

namespace App\Models;
use App\Models\PollSettings;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Poll extends Model
{
    use HasFactory;

    public const AUDIENCE_STUDENTS = 'students';
    public const AUDIENCE_STAFF = 'staff';
    public const AUDIENCE_ALL = 'all';

    protected $fillable = [
        'title',
        'start_time',
        'description',
        'end_time',
        'start_date',
        'end_date',
        'status',
        'image',
        'poll_type',
        'audience',
        'allow_skip',
    ];

    protected $casts = [
        'allow_skip' => 'boolean',
    ];


    public function candidates()
    {
        return $this->hasMany(Candidate::class);
    }

    public function votes()
    {
        return $this->hasMany(Votes::class);
    }

    public function portfolios()
    {
        return $this->hasMany(Portfolios::class);
    }

    public function totalVotes()
    {
        return $this->votes()->count();
    }

    public function pollSettings()
    {
        return $this->hasOne(PollSettings::class);
    }

    /**
     * Who may vote when no audience was set explicitly: staff-only for
     * special voting, students for everything else (SRC, halls, departments).
     */
    public function resolvedAudience(): string
    {
        if ($this->audience) {
            return $this->audience;
        }

        return $this->poll_type === 'SPECIAL VOTING' ? self::AUDIENCE_STAFF : self::AUDIENCE_STUDENTS;
    }

    public function startsAt(): ?Carbon
    {
        if (! $this->start_date || ! $this->start_time) {
            return null;
        }

        return Carbon::parse($this->start_date.' '.$this->start_time);
    }

    public function endsAt(): ?Carbon
    {
        if (! $this->end_time) {
            return null;
        }

        return Carbon::parse(($this->end_date ?: $this->start_date).' '.$this->end_time);
    }

    /**
     * Accepting votes right now: active AND not past its end time. The end
     * time is enforced here too, so a late scheduler can never keep voting open.
     */
    public function isOpen(): bool
    {
        $endsAt = $this->endsAt();

        return $this->status === 'active' && (! $endsAt || now()->lessThan($endsAt));
    }

    /** Distinct voters who have cast at least one ballot entry in this poll. */
    public function ballotsCast(): int
    {
        return $this->votes()->distinct('user_id')->count('user_id');
    }
}
