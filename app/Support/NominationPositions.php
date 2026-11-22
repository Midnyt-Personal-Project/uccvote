<?php

namespace App\Support;

use App\Models\Portfolios;
use Illuminate\Support\Collection;

/**
 * Positions open for nomination come from portfolios with "nomination_open"
 * switched on, so any election (SRC, JCRC, GRASAG, PTA, departmental, staff
 * associations...) can run nominations without code changes.
 *
 * Until an admin opens at least one portfolio, the form keeps its original
 * built-in list and rules (legacy mode).
 */
class NominationPositions
{
    /** @return Collection<int, Portfolios> */
    public static function open(): Collection
    {
        return Portfolios::with('poll')
            ->where('nomination_open', true)
            ->orderBy('type')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();
    }

    /** Open positions grouped by election ("2026 SRC Elections", "PTA", ...). */
    public static function grouped(): Collection
    {
        return self::open()->groupBy(fn (Portfolios $p) => $p->poll?->title ?: $p->type);
    }

    /**
     * Portfolios a voucher holder may nominate for. An election's own
     * portfolios win; otherwise shared portfolios of the same election type
     * apply. Never leak SRC positions into a staff or hall nomination.
     *
     * @return Collection<int, Portfolios>
     */
    public static function forPoll(?int $pollId, ?string $pollType = null): Collection
    {
        $open = self::open();

        if (! $pollId) {
            return $open;
        }

        $own = $open->filter(fn (Portfolios $p) => (int) $p->poll_id === $pollId);
        if ($own->isNotEmpty()) {
            return $own;
        }

        if ($pollType) {
            return $open->filter(fn (Portfolios $p) => strcasecmp((string) $p->type, $pollType) === 0);
        }

        return $open->filter(fn (Portfolios $p) => $p->poll_id === null);
    }

    /** For one election, grouped for the nomination form's portfolio dropdown. */
    public static function groupedForPoll(?int $pollId, ?string $pollType = null): Collection
    {
        return self::forPoll($pollId, $pollType)->groupBy(fn (Portfolios $p) => $p->poll?->title ?: $p->type);
    }

    public static function configured(): bool
    {
        return Portfolios::where('nomination_open', true)->exists();
    }

    public static function find(?string $position): ?Portfolios
    {
        if (blank($position)) {
            return null;
        }

        return self::open()->first(fn (Portfolios $p) => strcasecmp($p->name, trim($position)) === 0);
    }

    /** In configured mode the position must be one of the open portfolios. */
    public static function isAllowed(?string $position): bool
    {
        return ! self::configured() || self::find($position) !== null;
    }

    public static function requiresRunningMate(?string $position): bool
    {
        if ($portfolio = self::find($position)) {
            return $portfolio->requires_running_mate;
        }

        return in_array($position, config('voting.legacy_running_mate_positions'), true);
    }

    public static function minCgpa(?string $position): float
    {
        $portfolio = self::find($position);

        return (float) ($portfolio?->min_cgpa ?? config('voting.default_min_cgpa'));
    }

    public static function isPta(?string $position): bool
    {
        if ($portfolio = self::find($position)) {
            return $portfolio->isPta();
        }

        return str_starts_with((string) $position, 'PTA');
    }
}
