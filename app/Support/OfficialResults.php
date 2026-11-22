<?php

namespace App\Support;

use App\Models\Election_coalition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the figures for an official results document from the archive
 * (election_coalitions / candidate_coalitions) plus the original ballots for
 * turnout by hall. Shared by the screen view, print, PDF and Excel exports.
 */
class OfficialResults
{
    public static function for(Election_coalition $election, bool $forPdf = false): array
    {
        $order = is_array($election->all_portfolios) ? $election->all_portfolios : (json_decode((string) $election->all_portfolios, true) ?: []);
        $rows = $election->candidates()->get();

        $portfolios = $rows->groupBy('portfolio')
            ->sortBy(fn ($group, $name) => array_search($name, $order) === false ? PHP_INT_MAX : array_search($name, $order))
            ->map(function ($group, $name) use ($forPdf) {
                $total = $group->sum(fn ($r) => (int) $r->votes);
                $sorted = $group->sortBy(fn ($r) => [$r->name === 'Skipped' ? 1 : 0, -(int) $r->votes])->values();
                $rank = 0;

                return [
                    'name' => $name,
                    'total' => $total,
                    'valid' => $sorted->where('name', '!=', 'Skipped')->sum(fn ($r) => (int) $r->votes),
                    'skipped' => (int) optional($sorted->firstWhere('name', 'Skipped'))->votes,
                    'rows' => $sorted->map(function ($r) use ($total, &$rank, $forPdf) {
                        $skip = $r->name === 'Skipped';

                        return [
                            'rank' => $skip ? null : ++$rank,
                            'name' => $r->name,
                            'number' => $skip ? null : $r->ballot_number,
                            'votes' => (int) $r->votes,
                            'pct' => $total ? round(((int) $r->votes) / $total * 100, 1) : 0,
                            'winner' => $r->vote_status === 'winner',
                            'skip' => $skip,
                            'photo' => $skip ? null : self::photo($r->image_path, $forPdf),
                        ];
                    })->all(),
                ];
            })->values()->all();

        $eligible = (int) $election->total_voters;
        $voters = (int) $election->voters;

        return [
            'election' => $election,
            'date' => \Carbon\Carbon::parse($election->start_date)->format('l, j F Y'),
            'time' => substr((string) $election->start_time, 0, 5).' – '.substr((string) $election->end_time, 0, 5),
            'eligible' => $eligible,
            'voters' => $voters,
            'turnout' => $eligible ? round($voters / $eligible * 100, 1) : 0,
            'votes' => (int) $election->votes_received,
            'skipped' => (int) $election->votes_skipped,
            'portfolios' => $portfolios,
            'winners' => collect($portfolios)->map(fn ($p) => ['portfolio' => $p['name'], 'winner' => collect($p['rows'])->firstWhere('winner', true)])->all(),
            'halls' => self::hallTurnout($election->id),
            'crest' => $forPdf ? self::dataUri(public_path('images/ucc.png')) : asset('images/ucc.png'),
            'generated' => now()->format('j F Y, g:i a'),
        ];
    }

    /** Ballots cast per hall (from the original votes, if still present). */
    private static function hallTurnout(int $pollId): array
    {
        return DB::table('votes')
            ->join('users', 'users.id', '=', 'votes.user_id')
            ->where('votes.poll_id', $pollId)
            ->select('users.hall', DB::raw('COUNT(DISTINCT votes.user_id) as voters'))
            ->groupBy('users.hall')
            ->orderByDesc('voters')
            ->get()
            ->map(fn ($r) => ['name' => Halls::name($r->hall), 'voters' => (int) $r->voters])
            ->all();
    }

    private static function photo(?string $path, bool $forPdf): ?string
    {
        if (! $path) {
            return null;
        }

        if (! $forPdf) {
            return asset('storage/'.$path);
        }

        // dompdf needs embedded raster images; SVG avatars are skipped in the PDF.
        $disk = Storage::disk('public');
        if (str_ends_with(strtolower($path), '.svg') || ! $disk->exists($path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($path).';base64,'.base64_encode($disk->get($path));
    }

    private static function dataUri(string $file): ?string
    {
        return is_file($file) ? 'data:image/png;base64,'.base64_encode(file_get_contents($file)) : null;
    }
}
