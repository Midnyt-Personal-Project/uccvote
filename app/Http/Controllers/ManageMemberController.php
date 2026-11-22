<?php

namespace App\Http\Controllers;

use App\Mail\AccountCredentials;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\Halls;
use App\Support\SafeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Electoral Commission staff accounts: admins, moderators and verification officers. */
class ManageMemberController extends Controller
{
    public const ROLES = [
        'admin' => 'Administrator',
        'moderator' => 'Moderator',
        'super_moderator' => 'Super moderator',
        'verification_officer' => 'Verification officer',
    ];

    public function manageMembers()
    {
        return view('admin.staff', [
            'staff' => User::whereIn('role', array_keys(self::ROLES))->orderBy('role')->orderBy('firstName')->get()->groupBy('role'),
            'roles' => self::ROLES,
            'halls' => Halls::options(),
        ]);
    }

    /** Prefill the add form from the voter register. */
    public function lookup(Request $request)
    {
        $user = User::where('school_id', trim((string) $request->query('school_id')))->first();

        return response()->json($user ? [
            'firstName' => $user->firstName,
            'lastName' => $user->lastName,
            'email' => $user->email,
            'phone' => $user->phone,
            'hall' => $user->hall,
            'role' => $user->role,
        ] : null);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'school_id' => 'required|string|max:50',
            'firstName' => 'required|string|max:80',
            'lastName' => 'required|string|max:80',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'hall' => 'nullable|required_if:role,verification_officer|string|max:50',
            'gender' => 'nullable|in:male,female',
        ]);

        $password = Str::password(10, symbols: false);
        $user = User::firstOrNew(['school_id' => strtoupper(trim($data['school_id']))]);
        $wasVoter = $user->exists && $user->role === 'voter';

        $user->forceFill([
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'email' => $data['email'] ?? $user->email,
            'phone' => $data['phone'] ?? $user->phone,
            'role' => $data['role'],
            'hall' => $data['hall'] ?? $user->hall,
            'gender' => $data['gender'] ?? $user->gender ?? 'male',
            'evotepassword' => $user->evotepassword ?: Str::random(12),
            'password' => $password,
        ])->save();

        $this->audit('Staff added', "{$user->school_id} as ".self::ROLES[$data['role']].($wasVoter ? ' (was a voter)' : ''));

        $hallNote = $user->hall ? 'You are assigned to '.Halls::name($user->hall).'.' : null;
        $emailed = $this->emailCredentials($user, $password, 'Your Electoral Commission account has been created.', $hallNote);

        return back()->with('success', "{$user->firstName} added as ".self::ROLES[$data['role']].". Login: {$user->school_id} / one-time password {$password}".($emailed ? " (emailed to {$user->email})." : ' (no email on file, so give it to them in person).'));
    }

    public function update(Request $request, $id)
    {
        $member = User::whereIn('role', array_keys(self::ROLES))->findOrFail($id);

        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'hall' => 'nullable|required_if:role,verification_officer|string|max:50',
        ]);

        if ($member->id === Auth::id() && $data['role'] !== 'admin') {
            return back()->with('error', 'You cannot remove your own admin role.');
        }

        $member->update(['role' => $data['role'], 'hall' => $data['hall'] ?? $member->hall]);
        $this->audit('Staff updated', "{$member->school_id} → ".self::ROLES[$data['role']]);

        return back()->with('success', "{$member->firstName} updated.");
    }

    public function resetPassword($id)
    {
        $member = User::whereIn('role', array_keys(self::ROLES))->findOrFail($id);
        $password = Str::password(10, symbols: false);
        $member->update(['password' => $password]);
        $this->audit('Staff password reset', $member->school_id);

        $emailed = $this->emailCredentials($member, $password, 'Your password was reset by an administrator.');

        return back()->with('success', "New one-time password for {$member->firstName}: {$password}".($emailed ? " (emailed to {$member->email})." : ' (no email on file).'));
    }

    /** Queue the sign-in details to the staff member's email. Returns false when there is no email. */
    private function emailCredentials(User $member, string $password, string $reason, ?string $note = null): bool
    {
        if (! $member->email) {
            return false;
        }

        $loginUrl = in_array($member->role, ['moderator', 'super_moderator'], true) ? route('/public-room') : route('/admin');

        return SafeMail::queue($member->email, new AccountCredentials(
            trim("{$member->firstName} {$member->lastName}"), self::ROLES[$member->role] ?? $member->role, $member->school_id, $password, $loginUrl, $reason, $note
        ));
    }

    public function destroy($id)
    {
        $member = User::whereIn('role', array_keys(self::ROLES))->findOrFail($id);

        if ($member->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $member->delete();
        $this->audit('Staff removed', $member->school_id);

        return back()->with('success', 'Account removed.');
    }

    private function audit(string $action, string $details): void
    {
        $user = Auth::user();
        UserActivity::create(['session_id' => session()->getId(), 'user_id' => $user->id, 'school_id' => $user->school_id, 'action' => $action, 'details' => $details]);
    }
}
