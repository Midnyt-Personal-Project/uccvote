<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

use App\Models\{Ticket, votes};

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'firstName',
        'lastName',
        'school_id',
        'programs',
        'phone' ,
        'image',
        'email',
        'bio',
        'gender',
        'hall',
        'evotepassword',
        'DOB' ,
        'type',
        'role',
        'password',
        'action',
        'broadcast_status',
        'email_verification_token',
        'email_verification_expires_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'evotepassword',
        'email_verification_token',
    ];

    public const STAFF_ROLES = ['admin', 'moderator', 'super_moderator', 'verification_officer'];

    public function votes()
    {
        return $this->hasMany(Votes::class);
    }

    /**
     * Create or refresh a voter from the university records API. Profile
     * fields always update; status and credentials are only set for new
     * voters, so a re-sync never un-verifies someone or resets a password.
     */
    public static function syncFromRecords(string $schoolId, array $profile, array $onCreate): self
    {
        $user = static::firstOrNew(['school_id' => $schoolId]);
        $user->fill($profile);

        if (! $user->exists) {
            $user->fill($onCreate);
        } elseif (blank($user->evotepassword) && filled($onCreate['evotepassword'] ?? null)) {
            $user->evotepassword = $onCreate['evotepassword'];
        }

        $user->save();

        return $user;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** Programme / staff group; the column is "Programs" in the schema but "programs" in older code. */
    public function programme(): ?string
    {
        return $this->attributes['Programs'] ?? $this->attributes['programs'] ?? null;
    }

    /** Phone in international 233XXXXXXXXX format for SMS gateways, or null if unusable. */
    public function smsPhone(): ?string
    {
        return \App\Services\Sms\PhoneNumber::toGhanaMsisdn($this->phone);
    }

    public function verificationUrl(): ?string
    {
        return $this->email_verification_token
            ? route('verify.voter', ['token' => $this->email_verification_token])
            : null;
    }

     public function Ticket(){
        return $this->hasMany(Ticket::class, "school_id");
    }
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
