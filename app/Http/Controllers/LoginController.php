<?php

namespace App\Http\Controllers;

use App\Events\LogUserOutFromStrongRoom;
use App\Events\LogUserToStrongRoom;
use App\Models\Candidate;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\VoterEligibility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class LoginController extends Controller
{
    /** Where each staff role lands after signing in. */
    public const STAFF_HOME = [
        'admin' => '/dashboard',
        'moderator' => '/public-room/live',
        'super_moderator' => '/public-room/live',
        'verification_officer' => '/verification',
    ];

    public function login(Request $request)
    {
        $fields = $request->validate(['school_id' => 'required|string', 'password' => 'required|string']);
        $user = User::where('school_id', trim($fields['school_id']))->first();

        if (! $user || ! Hash::check($fields['password'], $user->password)) {
            if ($user) {
                $this->logUserActivity($user, 'failed', 'Wrong password on staff login');
            }

            return back()->withInput($request->only('school_id'))->with('error', 'The provided credentials do not match our records.');
        }

        if (! array_key_exists($user->role, self::STAFF_HOME)) {
            $this->logUserActivity($user, 'failed', 'Staff login attempted with role '.$user->role);

            return back()->with('error', 'This is the staff login. Voters please use the voter login.');
        }

        $this->startSession($request, $user);
        $this->logUserActivity($user, 'login', 'Staff signed in');

        // Signed in from the public room page: go straight to the big screen.
        if ($request->input('to') === 'room') {
            return redirect('/public-room/live');
        }

        return redirect(self::STAFF_HOME[$user->role]);
    }

    /** Candidates sign in with their index number and the password from the Electoral Commission. */
    public function loginCandidate(Request $request)
    {
        $fields = $request->validate(['school_id' => 'required|string', 'password' => 'required|string']);

        $candidate = Candidate::real()->where('school_id', strtoupper(trim($fields['school_id'])))->latest('id')->first();

        if (! $candidate || ! Hash::check($fields['password'], $candidate->password)) {
            return back()->withInput($request->only('school_id'))->with('error', 'The provided credentials do not match our records.');
        }

        $this->startSession($request, $candidate, 'candidates');
        $this->logUserActivity($candidate, 'login', 'Candidate signed in');

        return redirect('/camp');
    }

    public function loginVoter(Request $request)
    {
        $fields = $request->validate(['school_id' => 'required|string', 'password' => 'required|string']);
        $user = User::where('school_id', strtoupper(trim($fields['school_id'])))->first();

        // Same message for unknown ID and wrong password: don't reveal which IDs exist.
        if (! $user || ! Hash::check($fields['password'], $user->password)) {
            if ($user) {
                $this->logUserActivity($user, 'failed', 'Wrong password on voter login');
            }

            return back()->withInput($request->only('school_id'))->with('error', 'The provided credentials do not match our records.');
        }

        if ($user->role !== 'voter') {
            return back()->with('error', 'Please use the staff login for this account.');
        }

        if (! in_array($user->action, ['verified', 'voted'], true)) {
            $this->logUserActivity($user, 'failed', 'Voter is not verified');

            return back()->with('error', 'You have not been verified yet. Use the link in your SMS/email or verify with Google first.');
        }

        // Several elections can run at once: let the voter in while any of theirs is still open.
        if (VoterEligibility::pendingPolls($user)->isEmpty()) {
            $hasOpen = VoterEligibility::eligiblePolls($user)->isNotEmpty();
            $this->logUserActivity($user, 'failed', $hasOpen ? 'Already voted in all open elections' : 'No open election for voter');

            return back()->with('error', $hasOpen ? 'You have already voted in every open election. Thank you!' : 'There is no election open to you right now.');
        }

        $this->startSession($request, $user);
        $this->logUserActivity($user, 'login', 'Voter signed in');

        try {
            broadcast(new LogUserToStrongRoom($user->school_id, $user->image, $user->hall, 'login'));
            \App\Support\Presence::announce($user, \App\Support\Presence::VOTING);
        } catch (Throwable $e) {
            Log::warning('Strong room broadcast failed: '.$e->getMessage());
        }

        return redirect('/display/voting-card');
    }

    public function logout(Request $request)
    {
        $guard = Auth::guard('web')->check() ? 'web' : (Auth::guard('candidates')->check() ? 'candidates' : null);

        if ($guard) {
            $user = Auth::guard($guard)->user();
            $this->logUserActivity($user, 'logout', 'Signed out');

            if ($guard === 'web' && $user->role === 'voter') {
                try {
                    broadcast(new LogUserOutFromStrongRoom($user->school_id, $user->hall));
                } catch (Throwable $e) {
                    Log::warning('Strong room broadcast failed: '.$e->getMessage());
                }
                // Signed out without finishing: back to "verified" (blue) on the public room wall.
                \App\Support\Presence::announce($user, $user->action === 'voted' ? \App\Support\Presence::DONE : \App\Support\Presence::VERIFIED);
            }

            Auth::guard($guard)->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'You have been signed out.');
    }

    /** Log in, rotate the session id (prevents fixation) and mark the session active. */
    private function startSession(Request $request, $user, string $guard = 'web'): void
    {
        Auth::guard($guard)->login($user);
        $request->session()->regenerate();

        // Do not copy the authenticated model's ID into a generic "user_id"
        // session key. Candidate and ticket IDs are not users.id values, and
        // the database session handler already records the web guard's user.
        $request->session()->save();

        DB::table('sessions')->where('id', $request->session()->getId())->update(['status' => 'active']);
    }

    protected function logUserActivity($user, string $action, string $details): void
    {
        UserActivity::create([
            'session_id' => session()->getId(),
            'user_id' => $user instanceof User ? $user->id : null,
            'school_id' => $user->school_id,
            'action' => $action,
            'details' => $details,
        ]);
    }
}
