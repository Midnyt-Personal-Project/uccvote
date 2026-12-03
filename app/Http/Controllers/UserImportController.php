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
 * Bulk user upload: admins upload a CSV or Excel list with users, roles, review a preview,
 * then confirm. Nothing is written until confirmation. Reuses parsing patterns from VoterImportController.
 */
class UserImportController extends Controller
{
    private const SESSION_KEY = 'user_import';

    private const ALIASES = [
        'school_id' => ['schoolid', 'schoolno', 'indexno', 'indexnumber', 'studentid', 'staffid', 'username'],
        'firstName' => ['firstname', 'fname', 'givenname', 'forename'],
        'lastName' => ['lastname', 'lname', 'surname', 'familyname'],
        'email' => ['email', 'emailaddress', 'uccmail', 'mail'],
        'phone' => ['phone', 'phonenumber', 'cellphone', 'mobile', 'contact', 'telephone'],
        'role' => ['role', 'usertype', 'position', 'title'],
        'hall' => ['hall', 'hallofresidence', 'residence', 'hostel'],
        'gender' => ['gender', 'sex'],
    ];

    private const VALID_ROLES = ['admin', 'moderator', 'super_moderator', 'verification_officer', 'voter'];

    public function index()
    {
        $this->discardPendingFile();

        return view('admin.users.upload', [
            'roles' => array_combine(self::VALID_ROLES,
                ['Admin', 'Moderator', 'Super moderator', 'Verification officer', 'Voter']),
            'halls' => Halls::options(),
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'extensions:csv,txt,xlsx'],
            'default_role' => 'required|in:' . implode(',', self::VALID_ROLES),
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('user-imports', Str::uuid().'.'.$ext, 'local');

        try {
            $records = $this->rowsToRecords($this->readRows(Storage::disk('local')->path($path), $ext));
        } catch (ValidationException $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        $updateExisting = $request->boolean('update_existing');
        $defaultRole = $request->string('default_role')->value();
        $entries = $this->plan($records, $updateExisting, $defaultRole);

        $this->discardPendingFile();
        session([self::SESSION_KEY => [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'ext' => $ext,
            'default_role' => $defaultRole,
        ]]);

        return view('admin.users.upload-preview', [
            'fileName' => $file->getClientOriginalName(),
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
            return redirect()->route('users.upload')->with('error', 'The uploaded file expired. Please upload it again.');
        }

        $records = $this->rowsToRecords($this->readRows($disk->path($state['path']), $state['ext']));
        $updateExisting = $request->boolean('update_existing');
        $defaultRole = $state['default_role'];
        $entries = $this->plan($records, $updateExisting, $defaultRole);

        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0];

        DB::transaction(function () use ($entries, &$counts) {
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
                        $this->updateUser($user, $entry['data']);
                        $counts['updated']++;
                    } else {
                        $counts['skipped']++;
                    }
                    continue;
                }

                $this->createUser($entry['data']);
                $counts['created']++;
            }
        });

        $disk->delete($state['path']);
        session()->forget(self::SESSION_KEY);

        $this->audit('User bulk upload', sprintf(
            'Imported %s: %d created, %d updated, %d skipped, %d rejected.',
            $state['name'], $counts['created'], $counts['updated'], $counts['skipped'], $counts['errors']
        ));

        $parts = [];
        if ($counts['created']) $parts[] = $counts['created'].' new user'.($counts['created'] === 1 ? '' : 's');
        if ($counts['updated']) $parts[] = $counts['updated'].' user'.($counts['updated'] === 1 ? '' : 's').' updated';
        if ($counts['skipped']) $parts[] = $counts['skipped'].' skipped';
        if ($counts['errors']) $parts[] = $counts['errors'].' rejected';

        $message = 'Upload complete: '.(implode(', ', $parts) ?: 'nothing to import').'.';

        return redirect()->route('users.upload')->with(
            $counts['errors'] ? 'error' : 'success',
            $message.($counts['errors'] ? ' Fix the rejected rows and upload them again.' : '')
        );
    }

    private function rowsToRecords(array $matrix): array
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

        foreach (['firstName', 'lastName'] as $required) {
            if (! isset($map[$required])) {
                $label = ['firstName' => 'First Name', 'lastName' => 'Last Name'][$required];
                throw ValidationException::withMessages(['file' => "The file needs a {$label} column."]);
            }
        }

        $records = [];
        foreach ($matrix as $i => $cells) {
            if ($i <= $headerIndex) continue;
            if (collect($cells)->every(fn ($value) => trim((string) $value) === '')) continue;
            $records[] = $this->normalizeRecord($cells, $map, $i + 1);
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

    private function normalizeRecord(array $cells, array $map, int $line): array
    {
        $value = function (string $field) use ($cells, $map): string {
            $index = $map[$field] ?? null;
            return $index !== null && array_key_exists($index, $cells) ? trim((string) $cells[$index]) : '';
        };

        $schoolId = $value('school_id');
        $firstName = $value('firstName');
        $lastName = $value('lastName');
        $email = $value('email');
        $role = $this->normalizeRole($value('role'));
        $gender = $this->normalizeGender($value('gender'));

        $errors = [];
        if ($schoolId === '') $errors[] = 'School ID is missing.';
        if (mb_strlen($schoolId) > 100) $errors[] = 'School ID is too long.';
        if ($firstName === '') $errors[] = 'First name is missing.';
        if ($lastName === '') $errors[] = 'Last name is missing.';
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';

        return [
            'line' => $line,
            'errors' => $errors,
            'data' => [
                'school_id' => $schoolId,
                'firstName' => $firstName,
                'lastName' => $lastName,
                'email' => $email,
                'phone' => $value('phone'),
                'role' => $role,
                'hall' => $this->normalizeHall($value('hall'), $role),
                'gender' => $gender ?? 'male',
            ],
        ];
    }

    private function plan(array $records, bool $updateExisting, string $defaultRole): array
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

            $schoolId = $record['data']['school_id'];
            if (isset($seen[$schoolId])) {
                $entries[] = [
                    'line' => $record['line'],
                    'data' => $record['data'],
                    'status' => 'skip',
                    'message' => 'Duplicate in this file.'
                ];
                continue;
            }

            $seen[$schoolId] = true;

            if ($existing->has($schoolId)) {
                $entries[] = $updateExisting
                    ? ['line' => $record['line'], 'data' => $record['data'], 'status' => 'update', 'message' => 'User updated; role and password kept.']
                    : ['line' => $record['line'], 'data' => $record['data'], 'status' => 'skip', 'message' => 'Already exists. Tick "Update existing" to refresh.'];
            } else {
                $entries[] = ['line' => $record['line'], 'data' => $record['data'], 'status' => 'create', 'message' => 'New user account.'];
            }
        }

        return $entries;
    }

    private function counts(array $entries): array
    {
        return collect($entries)->countBy('status')->all() + ['create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];
    }

    private function createUser(array $data): User
    {
        $password = Str::password(10, symbols: false);

        $user = User::create([
            'school_id' => strtoupper(trim($data['school_id'])),
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'] ?: null,
            'role' => $data['role'],
            'hall' => $data['hall'],
            'gender' => $data['gender'],
            'evotepassword' => Str::random(12),
            'password' => $password,
        ]);

        return $user;
    }

    private function updateUser(User $user, array $data): void
    {
        $user->forceFill([
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'gender' => $data['gender'],
        ]);

        if ($data['email']) $user->email = $data['email'];
        if ($data['phone']) $user->phone = $data['phone'];
        if ($data['hall'] && $user->role === 'verification_officer') $user->hall = $data['hall'];

        $user->save();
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

    private function normalizeHall(string $hall, string $role): ?string
    {
        $hall = trim($hall);
        if ($hall === '' || $role !== 'verification_officer') return null;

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
            throw ValidationException::withMessages(['file' => 'The uploaded file could not be read.']);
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
