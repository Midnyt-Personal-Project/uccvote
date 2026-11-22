<?php

namespace App\Support;

use App\Models\Poll;
use App\Models\User;
use App\Models\Votes;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Single source of truth for "which polls may this voter vote in".
 *
 * A poll is open to a voter when:
 *  1. the poll's audience (students / staff / all) matches the voter's type, and
 *  2. the poll settings' querystring is empty / the poll type / "ALL", or it
 *     names the voter's hall, the voter's programme, or (special voting) a set
 *     of staff groups that covers every word of the voter's staff group.
 */
class VoterEligibility
{
    public static function canVoteIn(User $user, Poll $poll): bool
    {
        if (! self::audienceMatches($user, $poll)) {
            return false;
        }

        $scope = trim((string) optional($poll->pollSettings)->querystring);

        if ($scope === '' || strcasecmp($scope, $poll->poll_type) === 0 || strcasecmp($scope, 'ALL') === 0) {
            return true;
        }

        $hall = trim((string) $user->hall);
        $programme = trim((string) $user->programme());

        if ($hall !== '' && strcasecmp($scope, $hall) === 0) {
            return true;
        }

        if ($programme !== '' && strcasecmp($scope, $programme) === 0) {
            return true;
        }

        // Special voting: "SM SS PERMANENT" covers a staff member in "SM PERMANENT".
        if ($programme !== '' && $poll->resolvedAudience() !== Poll::AUDIENCE_STUDENTS) {
            $allowed = array_map('strtoupper', preg_split('/\s+/', $scope));
            $mine = array_map('strtoupper', preg_split('/\s+/', $programme));

            return array_diff($mine, $allowed) === [];
        }

        return false;
    }

    /**
     * Query for every voter eligible to vote in the poll, used for turnout
     * denominators (admin estimate and the public room stat tiles).
     */
    public static function eligibleQuery(Poll $poll): Builder
    {
        $scope = trim((string) optional($poll->pollSettings)->querystring);
        $query = User::where('role', 'voter');

        match ($poll->resolvedAudience()) {
            Poll::AUDIENCE_STAFF => $query->where('type', 'staff'),
            Poll::AUDIENCE_STUDENTS => $query->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', 'staff')),
            default => null,
        };

        if ($scope !== '' && strcasecmp($scope, $poll->poll_type) !== 0 && strcasecmp($scope, 'ALL') !== 0) {
            $query->where(fn ($q) => $q->where('hall', $scope)->orWhere('Programs', $scope)->orWhere('Programs', 'like', '%'.explode(' ', $scope)[0].'%'));
        }

        return $query;
    }

    /** @return Collection<int, Poll> active polls this voter may vote in */
    public static function eligiblePolls(User $user): Collection    {
        return Poll::with('pollSettings')
            ->where('status', 'active')
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (Poll $poll) => $poll->isOpen() && self::canVoteIn($user, $poll))
            ->values();
    }

    /** @return Collection<int, Poll> eligible active polls the voter has not voted in yet */
    public static function pendingPolls(User $user): Collection
    {
        $eligible = self::eligiblePolls($user);

        if ($eligible->isEmpty()) {
            return $eligible;
        }

        $voted = Votes::where('user_id', $user->id)
            ->whereIn('poll_id', $eligible->pluck('id'))
            ->distinct()
            ->pluck('poll_id')
            ->all();

        return $eligible->reject(fn (Poll $poll) => in_array($poll->id, $voted))->values();
    }

    public static function hasVoted(User $user, Poll $poll): bool
    {
        return Votes::where('user_id', $user->id)->where('poll_id', $poll->id)->exists();
    }

    private static function audienceMatches(User $user, Poll $poll): bool
    {
        $isStaff = $user->type === 'staff';

        return match ($poll->resolvedAudience()) {
            Poll::AUDIENCE_ALL => true,
            Poll::AUDIENCE_STAFF => $isStaff,
            default => ! $isStaff,
        };
    }
}
