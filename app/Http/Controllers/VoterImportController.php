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
 * Bulk voter upload: admins upload a CSV or Excel list, review a preview of
 * what will happen, then confirm. Nothing is written until confirmation.
 */
class VoterImportController extends Controller
{
    private const SESSION_KEY = 'voter_import';

    /** Header aliases, normalised to lowercase letters and digits. */
    private const ALIASES = [
        'school_id' => ['schoolid', 'schoolno', 'indexno', 'indexnumber', 'studentid', 'studentno', 'studentnumber', 'staffid', 'staffno', 'staffnumber', 'regno', 'regnumber', 'username'],
        'firstName' => ['firstname', 'fname', 'givenname', 'forename'],
        'lastName' => ['lastname', 'lname', 'surname', 'familyname'],
        'middleName' => ['middlename', 'mname', 'othernames', 'othername'],
        'email' => ['email', 'emailaddress', 'instemail', 'uccmail', 'mail'],
        'phone' => ['phone', 'phonenumber', 'cellphone', 'cell', 'mobile', 'mobileno', 'contact', 'telephone', 'tel'],
        'hall' => ['hall', 'hallofresidence', 'residence', 'hostel'],
        'programme' => ['programme', 'program', 'programs', 'programmeofstudy', 'dept', 'department', 'course', 'coursename', 'staffgroup'],
        'type' => ['type', 'usertype', 'category', 'role', 'staffstudent'],
        'gender' => ['gender', 'sex'],
        'DOB' => ['dob', 'dateofbirth', 'birthdate', 'birthday'],
    ];

    public function index()
    {
        $this->discardPendingFile();

        return view('admin.voters.upload');
    }

    /** Store the upload, parse it and show what the import would do. */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'extensions:csv,txt,xlsx'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs('voter-imports', Str::uuid().'.'.$ext, 'local');

        try {
            $records = $this->rowsToRecords($this->readRows(Storage::disk('local')->path($path), $ext));
        } catch (ValidationException $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        $updateExisting = $request->boolean('update_existing');
        $entries = $this->plan($records, $updateExisting);

        $this->discardPendingFile();
        session([self::SESSION_KEY => ['path' => $path, 'name' => $file->getClientOriginalName(), 'ext' => $ext]]);

        return view('admin.voters.upload-preview', [
            'fileName' => $file->getClientOriginalName(),
            'entries' => $entries,
            'counts' => $this->counts($entries),
            'updateExisting' => $updateExisting,
            'markVerified' => $request->boolean('mark_verified', true),
        ]);
    }

    /** Re-read the stored file and create/update the voters in one transaction. */
    public function store(Request $request)
    {
        $state = session(self::SESSION_KEY);
        $disk = Storage::disk('local');

        if (! $state || ! $disk->exists($state['path'])) {
            return redirect()->route('voters.upload')->with('error', 'The uploaded file expired. Please upload it again.');
        }

        $records = $this->rowsToRecords($this->readRows($disk->path($state['path']), $state['ext']));
        $updateExisting = $request->boolean('update_existing');
        $markVerified = $request->boolean('mark_verified');
        $entries = $this->plan($records, $updateExisting);

        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0];

        DB::transaction(function () use ($entries, $markVerified, &$counts) {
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
                        $this->updateProfile($user, $entry['data']);
                        $counts['updated']++;
                    } else {
                        $counts['skipped']++;
                    }

                    continue;
                }

                $this->createVoter($entry['data'], $markVerified);
                $counts['created']++;
            }
        });

        $disk->delete($state['path']);
        session()->forget(self::SESSION_KEY);

        $this->audit('Voter upload', sprintf(
            'Imported %s: %d created, %d updated, %d skipped, %d rejected.',
            $state['name'], $counts['created'], $counts['updated'], $counts['skipped'], $counts['errors']
        ));

        $parts = [];
        if ($counts['created']) {
            $parts[] = $counts['created'].' new account'.($counts['created'] === 1 ? '' : 's');
        }
        if ($counts['updated']) {
            $parts[] = $counts['updated'].' profile'.($counts['updated'] === 1 ? '' : 's').' updated';
        }
        if ($counts['skipped']) {
            $parts[] = $counts['skipped'].' skipped';
        }
        if ($counts['errors']) {
            $parts[] = $counts['errors'].' rejected';
        }

        $message = 'Upload complete: '.(implode(', ', $parts) ?: 'nothing to import').'.';

        return redirect()->route('voters.upload')->with(
            $counts['errors'] ? 'error' : 'success',
            $message.($counts['errors'] ? ' Fix the rejected rows and upload them again.' : '')
        );
    }

    /** Parse the file into records with per-row validation errors. */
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
                'file' => 'No header row with a School ID column was found. Add a header row such as: School ID, First Name, Last Name, Gender, Email, Phone, Hall, Programme, Type, DOB.',
            ]);
        }

        foreach (['firstName', 'lastName', 'gender'] as $required) {
            if (! isset($map[$required])) {
                $label = ['firstName' => 'First Name', 'lastName' => 'Last Name', 'gender' => 'Gender'][$required];
                throw ValidationException::withMessages([
                    'file' => "The file needs a {$label} column in its header row.",
                ]);
            }
        }

        $records = [];

        foreach ($matrix as $i => $cells) {
            if ($i <= $headerIndex) {
                continue;
            }

            if (collect($cells)->every(fn ($value) => trim((string) $value) === '')) {
                continue;
            }

            $records[] = $this->normalizeRecord($cells, $map, $i + 1);
        }

        return $records;
    }

    /** Map header cells to canonical field names. */
    private function mapHeader(array $cells): array
    {
        $map = [];

        foreach ($cells as $index => $cell) {
            $key = preg_replace('/[^a-z0-9]/', '', strtolower((string) $cell));

            if ($key === '') {
                continue;
            }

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
        $gender = $this->normalizeGender($value('gender'));
        $type = $this->normalizeType($value('type'));
        $email = $value('email');

        $errors = [];

        if ($schoolId === '') {
            $errors[] = 'School ID is missing.';
        } elseif (mb_strlen($schoolId) > 100) {
            $errors[] = 'School ID is longer than 100 characters.';
        }

        if ($firstName === '') {
            $errors[] = 'First name is missing.';
        }

        if ($lastName === '') {
            $errors[] = 'Last name is missing.';
        }

        if ($gender === null) {
            $errors[] = 'Gender must be male or female.';
        }

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email address is not valid.';
        }

        return [
            'line' => $line,
            'errors' => $errors,
            'data' => [
                'school_id' => $schoolId,
                'firstName' => $firstName,
                'middleName' => $value('middleName'),
                'lastName' => $lastName,
                'email' => $email,
                'phone' => $value('phone'),
                'hall' => $this->normalizeHall($value('hall'), $type),
                'programme' => $value('programme'),
                'type' => $type,
                'gender' => $gender,
                'DOB' => $value('DOB'),
            ],
        ];
    }

    /** Decide what each valid row will do, without writing anything. */
    private function plan(array $records, bool $updateExisting): array
    {
        $ids = collect($records)
            ->filter(fn ($record) => $record['errors'] === [] && $record['data']['school_id'] !== '')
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
                $entries[] = ['line' => $record['line'], 'data' => $record['data'], 'status' => 'error', 'message' => implode(' ', $record['errors'])];
                continue;
            }

            $schoolId = $record['data']['school_id'];

            if (isset($seen[$schoolId])) {
                $entries[] = ['line' => $record['line'], 'data' => $record['data'], 'status' => 'skip', 'message' => 'Duplicate of an earlier row in this file.'];
                continue;
            }

            $seen[$schoolId] = true;

            if ($existing->has($schoolId)) {
                $entries[] = $updateExisting
                    ? ['line' => $record['line'], 'data' => $record['data'], 'status' => 'update', 'message' => 'Profile updated; status, role and password kept.']
                    : ['line' => $record['line'], 'data' => $record['data'], 'status' => 'skip', 'message' => 'Already registered. Tick "Update existing" to refresh their profile.'];
            } else {
                $entries[] = ['line' => $record['line'], 'data' => $record['data'], 'status' => 'create', 'message' => 'New voter account.'];
            }
        }

        return $entries;
    }

    private function counts(array $entries): array
    {
        return collect($entries)->countBy('status')->all() + ['create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];
    }

    private function createVoter(array $data, bool $verified): User
    {
        $password = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user = new User();
        $user->forceFill([
            'firstName' => $data['firstName'],
            'middleName' => $data['middleName'] ?: null,
            'lastName' => $data['lastName'],
            'school_id' => $data['school_id'],
            'Programs' => $data['programme'] ?: null,
            'phone' => $data['phone'] ?: null,
            'email' => $data['email'] ?: null,
            'gender' => $data['gender'],
            'hall' => $data['hall'],
            'DOB' => $data['DOB'] ?: null,
            'type' => $data['type'] ?: 'student',
            'role' => 'voter',
            'action' => $verified ? 'verified' : 'unverified',
            'evotepassword' => $password,
            'password' => $password,
        ]);
        $user->save();

        return $user;
    }

    /** Refresh profile fields only: never touch role, status or credentials. */
    private function updateProfile(User $user, array $data): void
    {
        $fill = [
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'gender' => $data['gender'],
        ];

        $optional = [
            'middleName' => 'middleName',
            'email' => 'email',
            'phone' => 'phone',
            'hall' => 'hall',
            'DOB' => 'DOB',
            'type' => 'type',
            'programme' => 'Programs',
        ];

        foreach ($optional as $key => $column) {
            if ($data[$key] !== null && $data[$key] !== '') {
                $fill[$column] = $data[$key];
            }
        }

        $user->forceFill($fill)->save();
    }

    private function normalizeGender(string $gender): ?string
    {
        $value = strtolower(trim($gender));

        return match (true) {
            in_array($value, ['m', 'male', 'man', 'boy'], true) => 'Male',
            in_array($value, ['f', 'female', 'woman', 'girl'], true) => 'Female',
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

    /** Accept a hall code or its full name; unknown values are kept as given. */
    private function normalizeHall(string $hall, ?string $type): ?string
    {
        $hall = trim($hall);

        if ($hall === '') {
            return $type === 'staff' ? 'SPECIAL' : null;
        }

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

    /** Read the first sheet of an Excel file or the uploaded CSV into a matrix. */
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
            if ($cells === [null]) {
                continue;
            }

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

                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        return $matrix;
    }

    /** Remove a previously uploaded file that was previewed but not imported. */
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
