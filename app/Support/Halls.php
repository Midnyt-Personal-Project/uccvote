<?php

namespace App\Support;

/**
 * Halls of residence as stored in users.hall (codes from the records API),
 * with display names and crest images from public/images/hall-logo.
 */
class Halls
{
    public const ALL = [
        'ADEHYE' => ['Adehye Hall', 'adehye.jpg'],
        'ATL' => ['Atlantic Hall', 'atl.jpg'],
        'CASFORD' => ['Casely-Hayford Hall', 'casford.jpg'],
        'GUSSS' => ['Superannuation Hall', 'Supernuation.jpg'],
        'KNHALL' => ['Kwame Nkrumah Hall', 'knh.jpg'],
        'OGUAA' => ['Oguaa Hall', 'oguaa.jpg'],
        'SRC' => ['SRC Hall', 'src.jpg'],
        'UHALL' => ['University Hall', null],
        'VALCO' => ['Valco Hall', 'valco.jpg'],
        'VTRUST' => ['Valco Trust Hall', null],
        'SPECIAL' => ['Staff', null],
    ];

    public static function name(?string $code): string
    {
        return self::ALL[strtoupper((string) $code)][0] ?? ($code ?: 'Unassigned');
    }

    /** Crest URL, falling back to the university crest. */
    public static function logo(?string $code): string
    {
        $file = self::ALL[strtoupper((string) $code)][1] ?? null;

        return asset($file ? 'images/hall-logo/'.$file : 'images/ucc.png');
    }

    /** @return array<string, string> code => name, student halls only */
    public static function options(): array
    {
        return collect(self::ALL)->except('SPECIAL')->map(fn ($h) => $h[0])->all();
    }
}
