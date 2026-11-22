<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Candidate photos: copy a remote photo into storage, or draw an initials avatar. */
class Avatar
{
    private const COLOURS = ['#00205B', '#1E4FA3', '#C8102E', '#0F766E', '#7C3AED', '#B45309'];

    /** Initials on a UCC-coloured square, stored on the public disk. Returns the path. */
    public static function make(string $name, int $seed = 0, string $dir = 'candidates'): string
    {
        $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        $colour = self::COLOURS[$seed % count(self::COLOURS)];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240"><rect width="240" height="240" fill="'.$colour.'"/>'
            .'<circle cx="120" cy="96" r="46" fill="#ffffff" opacity=".18"/><rect x="48" y="150" width="144" height="90" rx="60" fill="#ffffff" opacity=".18"/>'
            .'<text x="120" y="138" text-anchor="middle" font-family="Arial, sans-serif" font-size="78" font-weight="700" fill="#F5B800">'.e($initials).'</text></svg>';

        $path = trim($dir, '/').'/'.Str::slug($name ?: 'candidate').'-'.$seed.'-'.Str::random(4).'.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    /** Try to copy an image from a URL (e.g. the university photo CDN); null if it fails. */
    public static function fromUrl(?string $url, string $dir = 'candidates'): ?string
    {
        if (! $url || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        try {
            $response = Http::timeout(6)->get($url);
            $type = (string) $response->header('Content-Type');
            if (! $response->successful() || ! str_starts_with($type, 'image/') || strlen($response->body()) < 500) {
                return null;
            }
            $ext = ['image/png' => 'png', 'image/webp' => 'webp'][$type] ?? 'jpg';
            $path = trim($dir, '/').'/'.Str::random(32).'.'.$ext;
            Storage::disk('public')->put($path, $response->body());

            return $path;
        } catch (Throwable) {
            return null;
        }
    }
}
