<?php

namespace App\Support;

use App\Models\Nominee;
use App\Models\Poll;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who runs nominations for which election.
 *
 *   admin            every election
 *   super moderator  general elections (anything that is not a hall election)
 *   moderator        hall elections of their own hall
 *
 * Within their elections, super moderators and moderators can do the whole
 * nomination process: vouchers, review, vetting, ballot number and photo.
 */
class NominationAccess
{
    public const ROLES = ['admin', 'super_moderator', 'moderator'];

    /** A hall election: type HALL, or limited to one hall. */
    public static function isHallPoll(?Poll $poll): bool
    {
        if (! $poll) {
            return false;
        }

        return strtoupper((string) $poll->poll_type) === 'HALL' || array_key_exists(strtoupper(trim((string) static::scopeOf($poll))), Halls::options());
    }

    /** The hall code a hall election is limited to. */
    public static function hallOf(?Poll $poll): ?string
    {
        $scope = strtoupper(trim((string) static::scopeOf($poll)));

        return $scope !== "" && array_key_exists($scope, Halls::options()) ? $scope : null;
    }

    public static function canManagePoll(?User $user, ?Poll $poll): bool
    {
        if (! $user) {
            return false;
        }

        return match ($user->role) {
            'admin' => true,
            'super_moderator' => ! static::isHallPoll($poll),
            'moderator' => static::isHallPoll($poll)
                && filled($user->hall)
                && strcasecmp((string) static::hallOf($poll), (string) $user->hall) === 0,
            default => false,
        };
    }

    public static function canManageNominee(?User $user, Nominee $nominee): bool
    {
        return static::canManagePoll($user, static::pollFor($nominee));
    }

    public static function canManageTicket(?User $user, Ticket $ticket): bool
    {
        return static::canManagePoll($user, $ticket->poll_id ? Poll::with('pollSettings')->find($ticket->poll_id) : null);
    }

    public static function authorizeNominee(?User $user, Nominee $nominee): void
    {
        abort_unless(static::canManageNominee($user, $nominee), 403, static::refusal($user));
    }

    public static function authorizeTicket(?User $user, Ticket $ticket): void
    {
        abort_unless(static::canManageTicket($user, $ticket), 403, static::refusal($user));
    }

    public static function authorizePoll(?User $user, ?Poll $poll): void
    {
        abort_unless(static::canManagePoll($user, $poll), 403, static::refusal($user));
    }

    /** Elections this person runs nominations for. */
    public static function polls(User $user, array $statuses = ['inactive', 'active']): Collection
    {
        return Poll::with('pollSettings')->whereIn('status', $statuses)->orderBy('start_date')->get()
            ->filter(fn (Poll $p) => static::canManagePoll($user, $p))->values();
    }

    /** Limit a nominees or tickets query to this person's elections. */
    public static function scope(Builder $query, User $user): Builder
    {
        if ($user->role === 'admin') {
            return $query;
        }

        $ids = Poll::with('pollSettings')->get()->filter(fn (Poll $p) => static::canManagePoll($user, $p))->pluck('id');
        $column = $query->getModel()->getTable().'.poll_id';

        return $query->where(function ($q) use ($ids, $column, $user) {
            $q->whereIn($column, $ids);
            // Older nominations without an election count as general ones.
            if ($user->role === 'super_moderator') {
                $q->orWhereNull($column);
            }
        });
    }

    /** What this person looks after, in words. */
    public static function label(User $user): string
    {
        return match ($user->role) {
            'admin' => 'All elections',
            'super_moderator' => 'General elections (all halls)',
            'moderator' => Halls::name($user->hall).' hall elections',
            default => 'None',
        };
    }

    private static function pollFor(Nominee $nominee): ?Poll
    {
        $pollId = $nominee->poll_id
            ?: Ticket::where('school_id', $nominee->reg_number)->whereNotNull('poll_id')->latest('id')->value('poll_id');

        return $pollId ? Poll::with('pollSettings')->find($pollId) : null;
    }

    private static function scopeOf(?Poll $poll): ?string
    {
        return $poll ? optional($poll->pollSettings)->querystring : null;
    }

    private static function refusal(?User $user): string
    {
        return match ($user?->role) {
            'super_moderator' => 'Hall elections are handled by the hall moderator.',
            'moderator' => 'You can only handle nominations for your own hall elections.',
            default => 'You cannot manage this nomination.',
        };
    }
}
