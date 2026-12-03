<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserActivity;
use App\Support\Halls;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Unified bulk import for voters and users: same 3-step flow, smart role detection.
 */
class BulkImportController extends Controller
{
    private const SESSION_KEY = 'bulk_import';
    private const VALID_TYPES = ['voters', 'users'];
    private const VALID_ROLES = ['admin', 'moderator', 'super_moderator', 'verification_officer', 'voter'];

    private const ALIASES = [
        'school_id' => ['schoolid', 'schoolno', 'indexno', 'indexnumber', 'studentid', 'staffid', 'username'],
        'firstName' => ['firstname', 'fname', 'givenname', 'forename'],
        'lastName' => ['lastname', 'lname', 'surname', 'familyname'],
        'middleName' => ['middlename', 'mname', 'othernames'],
        'email' => ['email', 'emailaddress', 'uccmail', 'mail'],
        'phone' => ['phone', 'phonenumber', 'cellphone', 'mobile', 'contact'],
        'role' => ['role', 'usertype', 'position', 'title'],
        'hall' => ['hall', 'hallofresidence', 'residence', 'hostel'],
        'programme' => ['programme', 'program', 'course', 'dept', 'department'],
        'type' => ['type', 'usertype', 'category'],
        'gender' => ['gender', 'sex'],
        'DOB' => ['dob', 'dateofbirth', 'birthdate'],
    ];

    public function index()
    {
        $this->discardPendingFile();

        $stats = [
            'total_users' => User::count(),
            'total_voters' => User::where('role', 'voter')->count(),
            'total_staff' => User::whereIn('role', ['admin', 'moderator', 'super_moderator', 'verification_officer'])->count(),
            'verified_voters' => User::where('role', 'voter')->where('action', 'verified')->count(),
            'unverified_voters' => User::where('role', 'voter')->where('action', 'unverified')->count(),
        ];

        return view('admin.bulk-import.index', [
            'stats' => $stats,
            'roles' => array_combine(self::VALID_ROLES,
                ['Admin', 'Moderator', 'Super moderator', 'Verification officer', 'Voter']),
            'halls' => Halls::options(),
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'extensions:csv,txt,xlsx'],
            'type' => ['required', 'in:voters,users'],
            'default_role' => 'nullable|in:' . implode(',', self::VALID_ROLES),
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $type = $request->string('type')->value();
        $path = $file->storeAs('bulk-imports', Str::uuid().'.'.$ext, 'local');

        try {
            $records = $this->rowsToRecords($this->readRows(Storage::disk('local')->path($path), $ext), $type);
        } catch (ValidationException $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        $updateExisting = $request->boolean('update_existing');
        $defaultRole = $request->string('default_role')->value() ?: 'voter';
        $entries = $this->plan($records, $updateExisting, $defaultRole, $type);

        $this->discardPendingFile();
        session([self::SESSION_KEY => [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'ext' => $ext,
            'type' => $type,
            'default_role' => $defaultRole,
        ]]);

        return view('admin.bulk-import.preview', [
            'fileName' => $file->getClientOriginalName(),
            'importType' => $type,
            'entries' => $entries,
            'counts' => $this->counts($entries),
            'updateExisting' => $updateExisting,
            'roles' => array_combine(self::VALID_ROLES,
                ['Admin', 'Moderator', 'Super moderator', 'Verification officer', 'Voter']),
        ]);
    }

    public function store(Request $request)
    {
        $state = session(self::SESSION_KEY);
        $disk = Storage::disk('local');

        if (! $state || ! $disk->exists($state['path'])) {
            return redirect()->route('bulk-import.index')->with('error', 'File expired. Please upload again.');
        }

        $records = $this->rowsToRecords($this->readRows($disk->path($state['path']), $state['ext']), $state['type']);
        $updateExisting = $request->boolean('update_existing');
        $entries = $this->plan($records, $updateExisting, $state['default_role'], $state['type']);

        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0];

        DB::transaction(function () use ($entries, $state, &$counts) {
            foreach ($entries as $entry) {
                if ($entry['status'] === 'error') {
                    $counts['errors']++;
                    continue;
                }

                if ($entry['status'] === 'skip') {
                    $counts['skipped']++;
                    continue;
                }

                if ($entry['status'] === 'update') {
                    $user = User::where('school_id', $entry['data']['school_id'])->first();
                    if ($user) {
                        $this->updateRecord($user, $entry['data'], $state['type']);
                        $counts['updated']++;
                    } else {
                        $counts['skipped']++;
                    }
                    continue;
                }

                $this->createRecord($entry['data'], $state['type']);
                $counts['created']++;
            }
        });

        $disk->delete($state['path']);
        session()->forget(self::SESSION_KEY);

        $typeLabel = $state['type'] === 'voters' ? 'Voter' : 'User';
        $this->audit('Bulk ' . $state['type'] . ' import', sprintf(
            'Imported %s: %d created, %d updated, %d skipped, %d rejected.',
            $state['name'], $counts['created'], $counts['updated'], $counts['skipped'], $counts['errors']
        ));

        $parts = [];
        if ($counts['created']) $parts[] = $counts['created'].' new '.Str::plural($typeLabel, $counts['created']);
        if ($counts['updated']) $parts[] = $counts['updated'].' '.Str::plural($typeLabel, $counts['updated']).' updated';
        if ($counts['skipped']) $parts[] = $counts['skipped'].' skipped';
        if ($counts['errors']) $parts[] = $counts['errors'].' rejected';

        $message = 'Upload complete: '.(implode(', ', $parts) ?: 'nothing imported').'.';

        return redirect()->route('bulk-import.index')->with(
            $counts['errors'] ? 'error' : 'success',
            $message.($counts['errors'] ? ' Fix the rejected rows and try again.' : '')
        );
    }

    private function rowsToRecords(array $matrix, string $type): array
    {
        $headerIndex = null;
        $map = [];

        foreach ($matrix as $i => $cells) {
            $candidate = $this->mapHeader($cells);
            if (isset($candidate['school_id'])) {
                $headerIndex = $i;
                $map = $candidate;
                break;
            }
        }

        if ($headerIndex === null) {
            throw ValidationException::withMessages([
                'file' => 'No header row with a School ID column was found.',
            ]);
        }

        $required = $type === 'voters'
            ? ['firstName', 'lastName', 'gender']
            : ['firstName', 'lastName'];

        foreach ($required as $field) {
            if (! isset($map[$field])) {
                $label = ['firstName' => 'First Name', 'lastName' => 'Last Name', 'gender' => 'Gender'][$field];
                throw ValidationException::withMessages(['file' => "Missing required column: {$label}."]);
            }
        }

        $records = [];
        foreach ($matrix as $i => $cells) {
            if ($i <= $headerIndex) continue;
            if (collect($cells)->every(fn ($value) => trim((string) $value) === '')) continue;
            $records[] = $this->normalizeRecord($cells, $map, $i + 1, $type);
        }

        return $records;
    }

    private function mapHeader(array $cells): array
    {
        $map = [];
        foreach ($cells as $index => $cell) {
            $key = preg_replace('/[^a-z0-9]/', '', strtolower((string) $cell));
            if ($key === '') continue;

            foreach (self::ALIASES as $field => $aliases) {
                if (! isset($map[$field]) && in_array($key, $aliases, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }
        return $map;
    }

    private function normalizeRecord(array $cells, array $map, int $line, string $type): array
    {
        $value = fn (string $field) => isset($map[$field]) && array_key_exists($map[$field], $cells)
            ? trim((string) $cells[$map[$field]])
            : '';

        $schoolId = $value('school_id');
        $firstName = $value('firstName');
        $lastName = $value('lastName');
        $email = $value('email');
        $gender = $this->normalizeGender($value('gender'));

        $errors = [];
        if ($schoolId === '') $errors[] = 'School ID missing.';
        if (mb_strlen($schoolId) > 100) $errors[] = 'School ID too long.';
        if ($firstName === '') $errors[] = 'First name missing.';
        if ($lastName === '') $errors[] = 'Last name missing.';
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';

        if ($type === 'voters') {
            if ($gender === null) $errors[] = 'Gender must be M/F.';
        }

        $data = [
            'school_id' => $schoolId,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'middleName' => $value('middleName'),
            'email' => $email,
            'phone' => $value('phone'),
            'gender' => $gender ?? 'male',
        ];

        if ($type === 'voters') {
            $data['hall'] = $this->normalizeHall($value('hall'), $this->normalizeType($value('type')));
            $data['programme'] = $value('programme');
            $data['type'] = $this->normalizeType($value('type'));
            $data['DOB'] = $value('DOB');
            $data['role'] = 'voter';
        } else {
            $data['role'] = $this->normalizeRole($value('role')) ?: 'voter';
            $data['hall'] = $data['role'] === 'verification_officer' ? $this->normalizeHall($value('hall'), null) : null;
        }

        return ['line' => $line, 'errors' => $errors, 'data' => $data];
    }

    private function plan(array $records, bool $updateExisting, string $defaultRole, string $type): array
    {
        $ids = collect($records)
            ->filter(fn ($r) => $r['errors'] === [] && $r['data']['school_id'] !== '')
            ->pluck('data.school_id')
            ->unique()
            ->values()
            ->all();

        $existing = collect();
        foreach (array_chunk($ids, 500) as $chunk) {
            $existing = $existing->merge(User::whereIn('school_id', $chunk)->get(['id', 'school_id']))->keyBy('school_id');
        }

        $seen = [];
        $entries = [];

        foreach ($records as $record) {
            if ($record['errors'] !== []) {
                $entries[] = [
                    'line' => $record['line'],
                    'data' => $record['data'],
                    'status' => 'error',
                    'message' => implode(' ', $record['errors'])
                ];
                continue;
            }

            if ($type === 'users' && ! $record['data']['role']) {
                $record['data']['role'] = $defaultRole;
            }

            $schoolId = $record['data']['school_id'];
            if (isset($seen[$schoolId])) {
                $entries[] = ['line' => $record['line'], 'data' => $record['data'], 'status' => 'skip', 'message' => 'Duplicate.'];
                continue;
            }

            $seen[$schoolId] = true;

            if ($existing->has($schoolId)) {
                $entries[] = $updateExisting
                    ? ['line' => $record['line'], 'data' => $record['data'], 'status' => 'update', 'message' => 'Update profile.']
                    : ['line' => $record['line'], 'data' => $record['data'], 'status' => 'skip', 'message' => 'Already exists.'];
            } else {
                $entries[] = ['line' => $record['line'], 'data' => $record['data'], 'status' => 'create', 'message' => 'New account.'];
            }
        }

        return $entries;
    }

    private function counts(array $entries): array
    {
        return collect($entries)->countBy('status')->all() + ['create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];
    }

    private function createRecord(array $data, string $type): User
    {
        $password = Str::random(12);

        $userData = [
            'school_id' => strtoupper(trim($data['school_id'])),
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'] ?: null,
            'gender' => $data['gender'],
            'evotepassword' => $password,
            'password' => $password,
        ];

        if ($type === 'voters') {
            $userData['role'] = 'voter';
            $userData['action'] = 'unverified';
            $userData['middleName'] = $data['middleName'] ?: null;
            $userData['hall'] = $data['hall'];
            $userData['Programs'] = $data['programme'] ?: null;
            $userData['type'] = $data['type'] ?: 'student';
            $userData['DOB'] = $data['DOB'] ?: null;
        } else {
            $userData['role'] = $data['role'];
            $userData['hall'] = $data['hall'];
        }

        return User::create($userData);
    }

    private function updateRecord(User $user, array $data, string $type): void
    {
        $fill = [
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'gender' => $data['gender'],
        ];

        if ($data['email']) $fill['email'] = $data['email'];
        if ($data['phone']) $fill['phone'] = $data['phone'];

        if ($type === 'voters') {
            if ($data['middleName']) $fill['middleName'] = $data['middleName'];
            if ($data['hall']) $fill['hall'] = $data['hall'];
            if ($data['programme']) $fill['Programs'] = $data['programme'];
            if ($data['DOB']) $fill['DOB'] = $data['DOB'];
        } else {
            if ($data['hall'] && $user->role === 'verification_officer') $fill['hall'] = $data['hall'];
        }

        $user->forceFill($fill)->save();
    }

    private function normalizeRole(string $role): string
    {
        $role = strtolower(trim($role));
        return in_array($role, self::VALID_ROLES, true) ? $role : '';
    }

    private function normalizeGender(string $gender): ?string
    {
        $value = strtolower(trim($gender));
        return match (true) {
            in_array($value, ['m', 'male', 'man', 'boy'], true) => 'male',
            in_array($value, ['f', 'female', 'woman', 'girl'], true) => 'female',
            default => null,
        };
    }

    private function normalizeType(string $type): ?string
    {
        $value = strtolower(trim($type));
        return match (true) {
            str_starts_with($value, 'staff') => 'staff',
            str_starts_with($value, 'student') => 'student',
            default => null,
        };
    }

    private function normalizeHall(string $hall, ?string $type): ?string
    {
        $hall = trim($hall);
        if ($hall === '' || ($type === 'student' && ! $hall)) return $type === 'staff' ? 'SPECIAL' : null;

        $compact = preg_replace('/[^a-z0-9]/', '', strtolower($hall));
        foreach (Halls::ALL as $code => [$name]) {
            foreach ([$code, $name] as $label) {
                if ($compact === preg_replace('/[^a-z0-9]/', '', strtolower($label))) {
                    return $code;
                }
            }
        }
        return $hall;
    }

    private function readRows(string $path, string $ext): array
    {
        return $ext === 'xlsx' ? $this->readXlsx($path) : $this->readCsv($path);
    }

    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Could not read file.']);
        }

        $delimiter = ',';
        $first = fgets($handle);
        if ($first !== false) {
            $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
            arsort($counts);
            $delimiter = array_key_first($counts);
        }

        rewind($handle);
        $matrix = [];
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($cells === [null]) continue;
            $matrix[] = array_map(fn ($cell) => preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell), $cells);
        }
        fclose($handle);
        return $matrix;
    }

    private function readXlsx(string $path): array
    {
        $reader = new XlsxReader();
        $reader->open($path);
        $matrix = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = [];
                    foreach ($row->getCells() as $index => $cell) {
                        $value = $cell->getValue();
                        $cells[$index] = match (true) {
                            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                            is_bool($value) => $value ? '1' : '0',
                            $value === null => '',
                            default => (string) $value,
                        };
                    }
                    $matrix[] = $cells;
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $matrix;
    }

    private function discardPendingFile(): void
    {
        $state = session(self::SESSION_KEY);
        if ($state && isset($state['path'])) {
            Storage::disk('local')->delete($state['path']);
        }
        session()->forget(self::SESSION_KEY);
    }

    private function audit(string $action, string $details): void
    {
        $user = Auth::user();
        UserActivity::create([
            'session_id' => session()->getId(),
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'action' => $action,
            'details' => $details,
        ]);
    }
}
