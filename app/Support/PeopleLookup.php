<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Finds a student or staff member by ID: first in our own voter register
 * (synced from the university records), then in the records API.
 * Returns null when nobody is found, so the form can be filled by hand.
 */
class PeopleLookup
{
    public const TYPES = ['student', 'staff'];

    /**
     * @return array{id: string, type: string, name: string, first_name: string, last_name: string,
     *               email: ?string, phone: ?string, hall: ?string, program: ?string, department: ?string, cgpa: ?float}|null
     */
    public static function find(string $type, string $id, bool $withCgpa = false): ?array
    {
        $id = strtoupper(trim($id));

        if (! in_array($type, self::TYPES, true) || $id === '' || strlen($id) > 30) {
            return null;
        }

        $person = static::fromRegister($type, $id) ?? static::fromApi($type, $id);

        if ($person && $type === 'student' && $withCgpa) {
            $person['cgpa'] = static::cgpa($id);
        }

        return $person;
    }

    protected static function fromRegister(string $type, string $id): ?array
    {
        $user = User::where('school_id', $id)
            ->where('type', $type === 'staff' ? 'staff' : 'student')
            ->first();

        if (! $user) {
            return null;
        }

        return static::shape($type, $id, $user->firstName, $user->middleName, $user->lastName, $user->email, $user->phone,
            $type === 'staff' ? null : $user->hall, $user->programs, $type === 'staff' ? $user->programs : null);
    }

    protected static function fromApi(string $type, string $id): ?array
    {
        $url = config($type === 'staff' ? 'services.bsapi.staff_url' : 'services.bsapi.student_url');

        if (blank($url) || blank(config('services.bsapi.email'))) {
            return null; // Records API not set up (e.g. local testing).
        }

        try {
            $response = Http::withoutVerifying()->timeout(15)->acceptJson()
                ->withToken(DirectorySync::token())
                ->post($url, $type === 'staff' ? ['staff_no' => $id] : ['index_no' => $id, 'exact_match' => true]);

            $row = $response->successful() ? ($response->json()[0] ?? null) : null;
        } catch (\Throwable $e) {
            Log::warning('[Lookup] Records API failed', ['type' => $type, 'error' => $e->getMessage()]);

            return null;
        }

        $found = strtoupper((string) ($row[$type === 'staff' ? 'staff_no' : 'regno'] ?? ''));

        if (! is_array($row) || $found !== $id) {
            return null;
        }

        return $type === 'staff'
            ? static::shape('staff', $id, $row['fname'] ?? '', $row['mname'] ?? null, $row['lname'] ?? '',
                $row['ucc_mail'] ?? $row['email'] ?? null, $row['phone'] ?? null, null,
                trim(($row['staff_group'] ?? '').' '.($row['staff_status'] ?? '')) ?: null,
                $row['department'] ?? $row['dept_name'] ?? $row['unit'] ?? null)
            : static::shape('student', $id, $row['fname'] ?? '', $row['mname'] ?? null, $row['lname'] ?? '',
                $row['inst_email'] ?? $row['email'] ?? null, $row['cellphone'] ?? null, $row['hallid'] ?? null,
                $row['program_name'] ?? null, $row['dept_name'] ?? null);
    }

    protected static function cgpa(string $id): ?float
    {
        $url = config('services.bsapi.student_cgpa_url');

        if (blank($url) || blank(config('services.bsapi.email'))) {
            return null;
        }

        try {
            $value = Http::withoutVerifying()->timeout(15)->acceptJson()
                ->withToken(DirectorySync::token())
                ->post($url, ['index_no' => $id])
                ->json('0.CGPA');
        } catch (\Throwable $e) {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    protected static function shape(string $type, string $id, ?string $first, ?string $middle, ?string $last, ?string $email,
        ?string $phone, ?string $hall, ?string $program, ?string $department): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'name' => trim(preg_replace('/\s+/', ' ', "{$first} {$middle} {$last}")),
            'first_name' => (string) $first,
            'last_name' => (string) $last,
            'email' => $email ?: null,
            'phone' => $phone ?: null,
            'hall' => $hall ?: null,
            'hall_name' => $hall ? Halls::name($hall) : null,
            'program' => $program ?: null,
            'department' => $department ?: null,
            'cgpa' => null,
        ];
    }
}
