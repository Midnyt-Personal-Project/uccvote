<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class UpdateProfileController extends Controller
{
    /* ---------------- Staff profile ---------------- */

    public function index()
    {
        return view('admin.profile', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'firstName' => 'required|string|max:255',
            'lastName' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:20',
            'current_password' => 'nullable|required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->fill([
            'firstName' => $validated['firstName'],
            'lastName' => $validated['lastName'],
            'email' => $validated['email'] ?? $user->email,
            'phone' => $validated['phone'] ?? $user->phone,
        ]);

        if ($request->filled('password')) {
            $user->password = $validated['password'];
        }

        $user->save();
        $this->audit($user, 'Update Profile', 'Updated own profile'.($request->filled('password') ? ' and password' : ''));

        return back()->with('success', 'Profile updated.');
    }

    /* ---------------- Fix a voter's email (verification desk) ---------------- */

    public function UpdateEmailView(Request $request)
    {
        $staff = Auth::user();
        $search = trim((string) $request->query('q'));

        $student = $search === '' ? null : User::where('role', 'voter')
            ->where('school_id', $search)
            ->when($staff->hasRole('verification_officer'), fn ($q) => $q->where('hall', $staff->hall))
            ->first();

        return view('admin.voters.email', ['student' => $student, 'search' => $search]);
    }

    public function updateEmail(Request $request, $id)
    {
        $staff = Auth::user();
        $data = $request->validate(['email' => 'required|email|max:255']);

        $student = User::where('role', 'voter')
            ->when($staff->hasRole('verification_officer'), fn ($q) => $q->where('hall', $staff->hall))
            ->findOrFail($id);

        $old = $student->email;
        $student->email = $data['email'];
        $student->save();
        $this->audit($staff, 'Voter email updated', "{$student->school_id}: {$old} → {$data['email']}");

        return redirect()->route('/update-email', ['q' => $student->school_id])->with('success', 'Email updated. You can now resend the verification link.');
    }

    /* ---------------- Candidate profile ---------------- */

    public function candidate()
    {
        return view('candidate.profile', ['candidate' => Auth::guard('candidates')->user()->load('portfolio', 'poll')]);
    }

    public function updateCandidate(Request $request)
    {
        $candidate = Auth::guard('candidates')->user();

        $validated = $request->validate([
            'teaser' => 'nullable|string|max:160',
            'biography' => 'nullable|string|max:3000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'current_password' => 'nullable|required_with:password|string',
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($request->filled('password')) {
            if (! Hash::check($validated['current_password'], $candidate->password)) {
                return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
            }
            $candidate->password = bcrypt($validated['password']);
        }

        // Photo and wording can only change before voting opens.
        if (optional($candidate->poll)->status === 'inactive') {
            $candidate->teaser = $validated['teaser'] ?? $candidate->teaser;
            $candidate->biography = $validated['biography'] ?? $candidate->biography;
            if ($request->hasFile('photo')) {
                Storage::disk('public')->delete((string) $candidate->image_path);
                $candidate->image_path = $request->file('photo')->store('candidates', 'public');
            }
        }

        $candidate->save();

        return back()->with('success', 'Profile updated.');
    }

    private function audit(User $user, string $action, string $details): void
    {
        UserActivity::create(['session_id' => session()->getId(), 'user_id' => $user->id, 'school_id' => $user->school_id, 'action' => $action, 'details' => $details]);
    }
}
