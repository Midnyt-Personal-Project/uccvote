<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Http, Log};

use App\Models\{Setting, User, UserActivity};
use App\Jobs\SendVoterCredentials;
use App\Support\{Halls, VoterCredentials};

/**
 * Verification desk: find a voter by index number, confirm them in person
 * (date of birth) or resend their verification link. Officers see their hall.
 */
class VerifyVoters extends Controller
{
    public function GetVoters(Request $request)
    {
        $user = Auth::user();
        $hall = $user->hasRole('verification_officer') ? $user->hall : null;
        $search = trim((string) $request->query('q'));

        $base = User::where('role', 'voter')->when($hall, fn ($q) => $q->where('hall', $hall));

        $stats = (clone $base)->selectRaw("COUNT(*) as total, SUM(CASE WHEN action IN ('verified','voted') THEN 1 ELSE 0 END) as verified, SUM(CASE WHEN action = 'voted' THEN 1 ELSE 0 END) as voted")->first();

        $results = $search === '' ? collect() : (clone $base)
            ->where(fn ($q) => $q->where('school_id', $search)
                ->orWhere('school_id', 'like', $search.'%')
                ->orWhere('lastName', 'like', $search.'%')
                ->orWhere('firstName', 'like', $search.'%'))
            ->orderBy('school_id')
            ->limit(12)
            ->get();

        $recent = UserActivity::where('user_id', $user->id)->where('action', 'like', 'Verification%')->latest('id')->limit(8)->get();

        return view('admin.voters.verification', [
            'stats' => $stats,
            'results' => $results,
            'search' => $search,
            'hallName' => $hall ? Halls::name($hall) : 'All halls',
            'hallLogo' => Halls::logo($hall),
            'recent' => $recent,
            'channel' => optional(Setting::first())->notification === 'sms' ? 'SMS' : 'email',
        ]);
    }

    /** Resend one voter's verification link (shorter expiry). */
    public function update(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'schoolId' => 'required|string|exists:users,school_id',
        ]);

        $voter = User::where('school_id', $request->schoolId)->where('role', 'voter')
            ->when($user->hasRole('verification_officer'), fn ($q) => $q->where('hall', $user->hall))
            ->first();

        if (! $voter) {
            return redirect()->back()->withErrors(['error' => 'Voter not found']);
        }

        if (in_array($voter->action, ['verified', 'voted'], true)) {
            return redirect()->back()->withErrors(['error' => 'Voter already verified']);
        }

        $channel = optional(Setting::first())->notification === 'sms' ? 'sms' : 'email';
        VoterCredentials::issue($voter, config('voting.single_verification_ttl_minutes'));
        SendVoterCredentials::dispatch($voter->id, $channel);

        $this->logUserActivity($user, 'Verification link queued',
            "{$user->firstName} {$user->lastName} queued a {$channel} verification link for {$voter->firstName} {$voter->lastName}.");

        return redirect()->back()->with('success', "Verification {$channel} queued for {$voter->firstName}.");
    }
    


    public function verify(Request $request)
    {
        // Validate the request
        $user = Auth::user();
        $v=$request->validate([
            'schoolId' => 'required|string|exists:users,school_id',
            'DOB' => 'required|string',
        ]);

        // Find the voter by schoolId
        $voter = User::where('school_id', $request->schoolId)->where('role', 'voter')
            ->when($user->hasRole('verification_officer'), fn ($q) => $q->where('hall', $user->hall))
            ->first();

        if (! $voter) {
            return redirect()->back()->withErrors(['error' => 'Voter not found']);
        }

        // "voted" voters are already verified; never downgrade them.
        if (in_array($voter->action, ['verified', 'voted'], true)) {
            return redirect()->back()->withErrors(['error' => 'Voter already verified']);
        }

        if ($voter->DOB !== $request->DOB) {
            $this->logUserActivity($user, 'Verification failed', "Date of birth mismatch for {$voter->school_id}");
            return redirect()->back()->withErrors(['error' => 'Date of birth does not match']);
        }

        if (blank($voter->evotepassword)) {
            $voter->evotepassword = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        }
        $voter->action = 'verified';
        $voter->password = $voter->evotepassword;
        $voter->save();
        \App\Support\Presence::verified($voter);
        $this->logUserActivity($user, 'Verification successful', "{$user->firstName} {$user->lastName} verified {$voter->firstName} {$voter->lastName} ({$voter->school_id}).");

        return redirect()->back()->with(['success' => 'Verification successful']);
    }

public function import(Request $request)
{
    Log::info('Student import initiated', ['index_no' => $request->index_no]);

    $request->validate(['index_no' => 'required|string']);
    $indexNo = $request->input('index_no');

    // Step 1: API Authentication
    $credentials = [
        'email'    => config('services.bsapi.email'),
        'api_key'  => config('services.bsapi.api_key'),
        'password' => config('services.bsapi.password'),
    ];

    try {
        $loginResponse = Http::withoutVerifying()->post(config('services.bsapi.login_url'), $credentials);
        
        if (!$loginResponse->successful()) {
            Log::error('API login failed', [
                'status' => $loginResponse->status(),
                'response' => $loginResponse->body()
            ]);
            return back()->with('error', 'API login failed');
        }

        $token = $loginResponse->json('token');
        if (!$token) {
            Log::error('Invalid API token received');
            return back()->with('error', 'Invalid API token');
        }

        // Step 2: Fetch Student Data
        $response = Http::withoutVerifying()
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ])
            ->post(config('services.bsapi.student_url'), ['index_no' => $indexNo]);

        if (!$response->successful()) {
            Log::error('Failed to fetch student data', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
            return back()->with('error', 'Failed to fetch student data');
        }

        $studentData = $response->json();
        if (empty($studentData)) {
            Log::warning('Empty student data received', ['index_no' => $indexNo]);
            return back()->with('error', 'No student data found');
        }

        $student = $studentData[0];
        Log::debug('Student data fetched', ['regno' => $student['regno']]);

        // Step 3: Update or Create Record
        // Existing voters keep their verification status and password.
        $user = User::syncFromRecords($student['regno'], [
            'firstName'  => $student['fname'],
            'middleName' => $student['mname'] ?? null,
            'lastName'   => $student['lname'],
            'programs'   => $student['dept_name'],
            'hall'       => $student['hallid'],
            'image'      => $student['image'] ?? "https://cdn.ucc.edu.gh/photos/?tag=" . $student['regno'],
            'gender'     => $student['sex'],
            'email'      => $student['inst_email'] ?? $student['email'] ?? null,
            'type'       => 'student',
            'DOB'        => $student['dob'],
            'phone'      => $student['cellphone'] ?? null,
        ], [
            'action'        => 'unverified',
            'evotepassword' => $student['evotepassword'] ?? str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'password'      => Str::random(40),
        ]);

        // Log creation/update
        if ($user->wasRecentlyCreated) {
            Log::info('New student created', ['school_id' => $user->school_id]);
        } else {
            Log::info('Student data updated', ['school_id' => $user->school_id]);
        }

        return redirect()->back()->with([
            'success' => 'Student imported successfully!',
            
        ]);

    } catch (\Exception $e) {
        Log::error('Student import failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return back()->with('error', 'Import failed. Please try again or check the records API.');
    }
}

public function importStaff(Request $request)
{
    Log::info('Student import initiated', ['staff_id' => $request->staff_id]);

    $request->validate(['staff_id' => 'required|string']);
    $indexNo = $request->input('staff_id');

    // Step 1: API Authentication
    $credentials = [
        'email'    => config('services.bsapi.email'),
        'api_key'  => config('services.bsapi.api_key'),
        'password' => config('services.bsapi.password'),
    ];

    try {
        $loginResponse = Http::withoutVerifying()->post(config('services.bsapi.login_url'), $credentials);
        
        if (!$loginResponse->successful()) {
            Log::error('API login failed', [
                'status' => $loginResponse->status(),
                'response' => $loginResponse->body()
            ]);
            return back()->with('error', 'API login failed');
        }

        $token = $loginResponse->json('token');
        if (!$token) {
            Log::error('Invalid API token received');
            return back()->with('error', 'Invalid API token');
        }

        // Step 2: Fetch Student Data
        $response = Http::withoutVerifying()
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ])
            ->post(config('services.bsapi.staff_url'), ['staff_no' => $indexNo]);

        if (!$response->successful()) {
            Log::error('Failed to fetch staff data', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
            return back()->with('error', 'Failed to fetch staff data');
        }

        $studentData = $response->json();
        if (empty($studentData)) {
            Log::warning('Empty staff data received', ['staff_id' => $indexNo]);
            return back()->with('error', 'No staff data found');
        }

        $student = $studentData[0];
        Log::debug('Staff data fetched', ['staff_id' => $student['staff_no']]);

        // Step 3: Update or Create Record
        
        // Existing voters keep their verification status and password.
        $user = User::syncFromRecords($student['staff_no'], [
            'firstName'  => $student['fname'],
            'middleName' => $student['mname'] ?? null,
            'lastName'   => $student['lname'],
            'programs'   => trim(($student['staff_group'] ?? '').' '.($student['staff_status'] ?? '')),
            'hall'       => 'SPECIAL',
            'image'      => $student['image'] ?? "https://cdn.ucc.edu.gh/photos/?tag=" . $student['staff_no'],
            'gender'     => $student['gender'],
            'email'      => $student['ucc_mail'] ?? $student['email'] ?? null,
            'type'       => 'staff',
            'DOB'        => $student['dob']  ?? null ,
            'phone'      => $student['phone'] ?? null,
        ], [
            'action'        => 'unverified',
            'evotepassword' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'password'      => Str::random(40),
        ]);

        // Log creation/update
        if ($user->wasRecentlyCreated) {
            Log::info('New Staff created', ['school_id' => $user->school_id]);
        } else {
            Log::info('Staff data updated', ['school_id' => $user->school_id]);
        }

        return redirect()->back()->with([
            'success' => 'Staff imported successfully!',
            
        ]);

    } catch (\Exception $e) {
        Log::error('Staff import failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return back()->with('error', 'Import failed. Please try again or check the records API.');
    }
}

    
    
    protected function logUserActivity(User $user, string $action, string $details)
    {  
        UserActivity::create([
            'session_id' => session()->getId(),
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'action' => $action,
            'details' => $details,
            'ip_address' => request()->ip(), // Get the user's IP address
            'user_agent' => request()->userAgent(), // Get the user's browser user agent
        ]);
    }
}