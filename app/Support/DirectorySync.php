<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Pulls students and staff from the university records API one page at a time.
 *
 * Each page is its own queued job (see SyncDirectoryPage), so a sync of any size
 * never runs into PHP's time limit, and a failed page is retried on its own.
 */
class DirectorySync
{
    public const SOURCES = ['students', 'staff'];

    public static function pageSize(): int
    {
        return max(50, (int) config('services.bsapi.page_size', 500));
    }

    /** API login token, cached so every page does not log in again. */
    public static function token(bool $fresh = false): string
    {
        if ($fresh) {
            Cache::forget('bsapi:token');
        }

        return Cache::remember('bsapi:token', now()->addMinutes(30), function () {
            $response = Http::withoutVerifying()->timeout(30)->retry(2, 2000, throw: false)
                ->post(config('services.bsapi.login_url'), [
                    'email' => config('services.bsapi.email'),
                    'api_key' => config('services.bsapi.api_key'),
                    'password' => config('services.bsapi.password'),
                ]);

            $token = $response->successful() ? $response->json('token') : null;

            if (! $token) {
                throw new RuntimeException('Records API login failed (HTTP '.$response->status().').');
            }

            return $token;
        });
    }

    public static function url(string $source): string
    {
        $url = $source === 'staff'
            ? config('services.bsapi.staff_url_all')
            : (config('services.bsapi.student_all_url') ?: 'https://bsapi.ucc.edu.gh/api/studdata_ind_reg_stud_all');

        if (blank($url)) {
            throw new RuntimeException("No records API URL set for {$source}. Set BSAPI_STAFF_URL_ALL in .env.");
        }

        return $url;
    }

    /** Fetch one page of raw records. Throws on failure so the queue retries the page. */
    public static function fetchPage(string $source, int $offset, int $limit): array
    {
        $get = fn (string $token) => Http::withoutVerifying()->timeout(120)->withToken($token)
            ->get(static::url($source), ['offset' => $offset, 'limit' => $limit]);

        $response = $get(static::token());

        if ($response->status() === 401) {
            $response = $get(static::token(fresh: true));
        }

        if (! $response->successful()) {
            throw new RuntimeException("Records API returned HTTP {$response->status()} for {$source} at offset {$offset}.");
        }

        $rows = $response->json();

        // Some endpoints wrap the list: {"data": [...]}.
        if (is_array($rows) && isset($rows['data']) && is_array($rows['data'])) {
            $rows = $rows['data'];
        }

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /** The identifier a raw record is keyed by. */
    public static function idOf(string $source, array $row): ?string
    {
        $id = $source === 'staff' ? ($row['staff_no'] ?? null) : ($row['regno'] ?? null);

        return filled($id) ? strtoupper(trim((string) $id)) : null;
    }

    /**
     * Save one page of records. Returns ['created' => n, 'updated' => n, 'failed' => n].
     *
     * Existing voters are loaded in a single query, and new voters share one
     * pre-computed random password hash per page, so a page of 500 takes a second
     * or two instead of hashing 500 passwords one by one. Nobody can sign in with
     * that password: voters use their e-voting password, issued separately.
     */
    public static function savePage(string $source, array $rows): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'failed' => 0];

        $ids = collect($rows)->map(fn ($r) => static::idOf($source, $r))->filter()->unique()->values();
        $existing = User::whereIn('school_id', $ids)->get()->keyBy(fn ($u) => strtoupper($u->school_id));
        $lockedPassword = Hash::make(Str::random(40));

        foreach ($rows as $row) {
            $id = static::idOf($source, $row);

            if (! $id) {
                $stats['failed']++;
                continue;
            }

            try {
                $user = $existing->get($id) ?? new User(['school_id' => $id]);
                // Blank fields from the API never wipe what we already hold.
                $user->fill(array_filter(static::profile($source, $id, $row), fn ($v) => $v !== null && $v !== ''));

                if (! $user->exists) {
                    $user->fill([
                        'firstName' => $user->firstName ?? '',
                        'lastName' => $user->lastName ?? '',
                        'gender' => $user->gender ?? '',
                        'action' => 'unverified',
                        'evotepassword' => static::newEvotePassword($source, $row),
                        'password' => $lockedPassword,
                    ]);
                } elseif (blank($user->evotepassword) && $source === 'students' && filled($row['evotepassword'] ?? null)) {
                    $user->evotepassword = $row['evotepassword'];
                }

                $isNew = ! $user->exists;
                $user->save();
                $existing->put($id, $user);
                $isNew ? $stats['created']++ : $stats['updated']++;
            } catch (\Throwable $e) {
                $stats['failed']++;
                report($e);
            }
        }

        return $stats;
    }

    protected static function profile(string $source, string $id, array $r): array
    {
        if ($source === 'staff') {
            return [
                'firstName' => $r['fname'] ?? null,
                'middleName' => $r['mname'] ?? null,
                'lastName' => $r['lname'] ?? null,
                'programs' => trim(($r['staff_group'] ?? '').' '.($r['staff_status'] ?? '')) ?: null,
                'hall' => 'SPECIAL',
                'image' => $r['image'] ?? 'https://cdn.ucc.edu.gh/photos/?tag='.$id,
                'gender' => $r['gender'] ?? null,
                'email' => $r['ucc_mail'] ?? $r['email'] ?? null,
                'type' => 'staff',
                'DOB' => $r['dob'] ?? null,
                'phone' => $r['phone'] ?? null,
            ];
        }

        return [
            'firstName' => $r['fname'] ?? null,
            'middleName' => $r['mname'] ?? null,
            'lastName' => $r['lname'] ?? null,
            'programs' => $r['program_name'] ?? null,
            'hall' => $r['hallid'] ?? null,
            'image' => $r['image'] ?? 'https://cdn.ucc.edu.gh/photos/?tag='.$id,
            'gender' => $r['sex'] ?? null,
            'email' => $r['inst_email'] ?? $r['email'] ?? null,
            'type' => 'student',
            'DOB' => $r['dob'] ?? null,
            'phone' => $r['cellphone'] ?? null,
        ];
    }

    protected static function newEvotePassword(string $source, array $r): ?string
    {
        if ($source === 'students' && filled($r['evotepassword'] ?? null)) {
            return $r['evotepassword'];
        }

        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    // ---- Progress shown on the voter database page ----

    public static function status(string $source): ?array
    {
        return Cache::get("directory-sync:{$source}");
    }

    public static function start(string $source): string
    {
        $run = (string) Str::uuid();

        Cache::put("directory-sync:{$source}", [
            'run' => $run, 'state' => 'running', 'pages' => 0, 'processed' => 0,
            'created' => 0, 'updated' => 0, 'failed' => 0,
            'started_at' => now()->toIso8601String(), 'finished_at' => null, 'error' => null,
        ], now()->addDays(7));

        return $run;
    }

    /** Is this run still the current one (not replaced by a newer sync)? */
    public static function isCurrent(string $source, string $run): bool
    {
        return (static::status($source)['run'] ?? null) === $run;
    }

    public static function record(string $source, string $run, array $stats, int $rows, ?string $state = null, ?string $error = null): void
    {
        $status = static::status($source);

        if (($status['run'] ?? null) !== $run) {
            return;
        }

        $status['pages'] += $rows > 0 ? 1 : 0;
        $status['processed'] += $rows;

        foreach (['created', 'updated', 'failed'] as $k) {
            $status[$k] += $stats[$k] ?? 0;
        }

        if ($state) {
            $status['state'] = $state;
            $status['finished_at'] = now()->toIso8601String();
            $status['error'] = $error;
        }

        Cache::put("directory-sync:{$source}", $status, now()->addDays(7));
    }
}
