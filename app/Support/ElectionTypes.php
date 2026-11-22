<?php

namespace App\Support;

use App\Http\Controllers\ElectionController;
use App\Models\Poll;
use App\Models\Portfolios;

/** Election types for dropdowns: the built-in ones plus any an admin has typed before. */
class ElectionTypes
{
    /** @return array<string, string> type code => label */
    public static function all(): array
    {
        $types = ElectionController::TYPES;

        Portfolios::query()->distinct()->pluck('type')
            ->merge(Poll::query()->distinct()->pluck('poll_type'))
            ->filter()
            ->map(fn ($t) => strtoupper(trim($t)))
            ->unique()
            ->each(function ($t) use (&$types) {
                $types[$t] ??= ucwords(strtolower($t));
            });

        return $types;
    }
}
