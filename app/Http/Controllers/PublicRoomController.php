<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Poll;
use App\Models\Portfolios;
use App\Models\User;
use App\Models\Votes;
use App\Support\Halls;
use App\Support\Presence;
use App\Support\VoterEligibility;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The public room: a big-screen live view for observers.
 *
 *  - moderator             general election + own hall, real counts
 *  - super_moderator/admin every election and every hall, real counts
 *  - verification_officer  general election + own hall, counts hashed and
 *                          candidates in ballot-number order (no ranking leak)
 *
 * Next to the results is a wall of voter photos: blue = verified today,
 * green = signed in and voting; a photo disappears when that voter finishes.
 */
class PublicRoomController extends Controller
{
    private const OBSERVERS = ['admin', 'moderator', 'super_moderator', 'verification_officer'];

    public function login()
    {
        if (Auth::check() && Auth::user()->hasRole(...self::OBSERVERS)) {
            return redirect()->route('room.show');
        }

        return view('public.staff-login', ['room' => true]);
    }

    public function show()
    {
        $user = Auth::user();

        return view('room.show', [
            'data' => $this->payload($user),
            'masked' => $this->masked($user),
            'halls' => $this->halls($user),
            'scopeLabel' => $this->allHalls($user) ? 'All halls & elections' : Halls::name($user->hall).' & general election',
        ]);
    }

    public function stats()
    {
        return response()->json($this->payload(Auth::user()));
    }

    private function payload(User $user): array
    {
        return [
            'polls' => $this->polls($user)->map(fn (Poll $poll) => $this->pollData($poll, $this->masked($user)))->values()->all(),
            'wall' => $this->wall($this->halls($user)),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /* ---------------- scope ---------------- */

    private function allHalls(User $user): bool
    {
        return $user->hasRole('admin', 'super_moderator');
    }

    private function masked(User $user): bool
    {
        return $user->hasRole('verification_officer');
    }

    /** @return array<int, string> hall codes whose voters appear on the wall */
    private function halls(User $user): array
    {
        if ($this->allHalls($user)) {
            return User::where('role', 'voter')->whereNotNull('hall')->distinct()->pluck('hall')->map(fn ($h) => strtoupper($h))->all();
        }

        return $user->hall ? [strtoupper($user->hall)] : [];
    }

    /** Running elections (and ones that closed in the last 12 hours) this observer may watch. */
    private function polls(User $user): Collection
    {
        return Poll::with('pollSettings')
            ->whereIn('status', ['active', 'complete'])
            ->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
            ->orderBy('start_date')
            ->get()
            ->filter(fn (Poll $p) => $p->status === 'active' || optional($p->endsAt())->greaterThan(now()->subHours(12)))
            ->filter(function (Poll $p) use ($user) {
                if ($this->allHalls($user)) {
                    return true;
                }
                $scope = trim((string) optional($p->pollSettings)->querystring);
                $general = $scope === '' || strcasecmp($scope, $p->poll_type) === 0 || strcasecmp($scope, 'ALL') === 0;

                return ($general && $p->poll_type !== 'SPECIAL VOTING') || ($user->hall && strcasecmp($scope, $user->hall) === 0);
            });
    }

    /* ---------------- data ---------------- */

    private function pollData(Poll $poll, bool $masked): array
    {
        $settings = $poll->pollSettings;
        $order = json_decode((string) optional($settings)->all_portfolios, true) ?: [];
        $candidates = Candidate::where('poll_id', $poll->id)->withCount('votes')->get()->groupBy('portfolio_id');
        $portfolios = Portfolios::whereIn('id', $candidates->keys())->get()
            ->sortBy(fn ($p) => [array_search($p->name, $order) === false ? PHP_INT_MAX : array_search($p->name, $order), $p->display_order, $p->id]);

        // Verification officers see codes instead of campaign teasers; the
        // election picks letters (default) or numbers.
        $maskStyle = (bool) optional($settings)->hash_voter_names_numbers ? 'numbers' : 'alphabet';

        $eligible = VoterEligibility::eligibleQuery($poll);

        return [
            'id' => $poll->id,
            'title' => $poll->title,
            'type' => $poll->poll_type,
            'status' => $poll->isOpen() ? 'active' : 'complete',
            'ends_at' => optional($poll->endsAt())->toIso8601String(),
            'ballots' => $poll->ballotsCast(),
            'voters' => (clone $eligible)->count(),
            'verified' => (clone $eligible)->whereIn('action', ['verified', 'voted'])->count(),
            'skipped' => Votes::where('poll_id', $poll->id)->where('votes_status', 'skipped')->count(),
            'portfolios' => $portfolios->map(function ($portfolio) use ($candidates, $masked, $maskStyle) {
                $rows = $candidates->get($portfolio->id, collect())->map(function (Candidate $c) use ($masked, $maskStyle) {
                    $fullName = trim("{$c->first_name} {$c->last_name}");
                    $teaser = trim((string) $c->teaser);
                    $label = $teaser !== '' ? $teaser : $fullName;

                    // The teaser is the public label; when masked it is replaced
                    // by a stable letter/digit code so nobody can read the name.
                    $c->setAttribute('room_label', $c->is_skip
                        ? 'Skipped'
                        : ($masked ? $this->mask((int) $c->id, $label, $maskStyle) : $label));

                    return $c;
                });

                // Never rank by ballot number: masked observers get the codes in
                // alphabetical order, everyone else keeps the live ranking.
                $rows = $masked
                    ? $rows->sortBy([['is_skip', 'asc'], ['room_label', 'asc']])
                    : $rows->sortBy([['is_skip', 'asc'], ['votes_count', 'desc']]);

                $total = max(1, $rows->sum('votes_count'));

                return [
                    'name' => $portfolio->name,
                    'candidates' => $rows->values()->map(fn (Candidate $c) => [
                        'id' => $c->id,
                        'name' => $c->room_label,
                        'teaser' => $c->is_skip || $masked ? null : trim((string) $c->teaser),
                        // Verification officers get one neutral photo for every
                        // candidate: initials, colours and faces all identify.
                        'photo' => $masked
                            ? asset($c->is_skip ? 'images/skip-mask.jpg' : 'images/candidate-mask.jpg')
                            : ($c->is_skip ? asset('images/skip.svg') : ($c->image_path ? asset('storage/'.$c->image_path) : asset('images/ucc.png'))),
                        'is_skip' => (bool) $c->is_skip,
                        // Names are hidden when masked, so the live count is safe to show.
                        'votes' => $c->votes_count,
                        'pct' => round($c->votes_count / $total * 100),
                    ])->all(),
                ];
            })->values()->all(),
        ];
    }

    /**
     * Stable code standing in for a candidate's teaser: six letters or six
     * digits, grouped 3+3. Same candidate keeps the same code all night, so
     * the board can still be followed without revealing who is who.
     */
    private function mask(int $candidateId, string $text, string $style): string
    {
        $digest = hash_hmac('sha256', "{$candidateId}|{$text}", (string) config('app.key'));
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $n = hexdec(substr($digest, $i * 2, 2));

            $code .= $style === 'numbers'
                ? (string) ($n % 10)
                : chr(65 + ($n % 26));
        }

        return substr($code, 0, 3).' '.substr($code, 3);
    }

    /** Voters signed in now (green) and verified today (blue) in the given halls. */
    private function wall(array $halls): array
    {
        if ($halls === []) {
            return [];
        }

        $voting = DB::table('sessions')
            ->join('users', 'users.id', '=', 'sessions.user_id')
            ->where('users.role', 'voter')
            ->where('users.action', '!=', 'voted')
            ->whereIn(DB::raw('UPPER(users.hall)'), $halls)
            ->where('sessions.last_activity', '>=', now()->subMinutes(30)->timestamp)
            ->select('users.school_id', 'users.firstName', 'users.lastName', 'users.image', 'users.hall')
            ->distinct()->limit(120)->get();

        $verified = User::where('role', 'voter')
            ->where('action', 'verified')
            ->where('verified_at', '>=', now()->startOfDay())
            ->whereIn(DB::raw('UPPER(hall)'), $halls)
            ->whereNotIn('school_id', $voting->pluck('school_id'))
            ->latest('verified_at')->limit(120)
            ->get(['school_id', 'firstName', 'lastName', 'image', 'hall']);

        $map = fn ($u, $state) => [
            'schoolId' => $u->school_id,
            'name' => trim("{$u->firstName} {$u->lastName}"),
            'image' => $u->image,
            'hall' => strtoupper((string) $u->hall),
            'state' => $state,
        ];

        return $voting->map(fn ($u) => $map($u, Presence::VOTING))
            ->concat($verified->map(fn ($u) => $map($u, Presence::VERIFIED)))
            ->values()->all();
    }
}
