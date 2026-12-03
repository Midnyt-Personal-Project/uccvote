<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Halls;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public const ROLES = [
        'admin' => 'Administrator',
        'moderator' => 'Moderator',
        'super_moderator' => 'Super moderator',
        'verification_officer' => 'Verification officer',
        'voter' => 'Voter',
    ];

    public function create()
    {
        return view('admin.users.create', [
            'halls' => Halls::options(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'school_id' => ['required', 'string', 'max:50', Rule::unique('users', 'school_id')],
            'firstName' => 'required|string|max:80',
            'lastName' => 'required|string|max:80',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => 'nullable|string|max:20',
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'hall' => 'nullable|required_if:role,verification_officer|string|max:50',
            'gender' => 'nullable|in:male,female',
            'evotepassword' => 'required|string|regex:/^\d{8}$/',
        ]);

        $user = User::create([
            'school_id' => strtoupper(trim($data['school_id'])),
            'firstName' => $data['firstName'],
            'lastName' => $data['lastName'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'] ?: null,
            'role' => $data['role'],
            'hall' => $data['hall'] ?? null,
            'gender' => $data['gender'] ?? 'male',
            'evotepassword' => $data['evotepassword'],
            'password' => $data['evotepassword'],
        ]);

        return redirect()->route('users.index')->with('success',
            "{$user->firstName} created as " . self::ROLES[$data['role']] .
            ". Login: {$user->school_id} / Password: {$data['evotepassword']}"
        );
    }

    public function index()
    {
        $query = User::query();

        // Filter by search term
        if ($searchTerm = request('q')) {
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw("CONCAT(firstName, ' ', lastName) LIKE ?", ["%$searchTerm%"])
                  ->orWhere('school_id', 'like', "%$searchTerm%")
                  ->orWhere('email', 'like', "%$searchTerm%");
            });
        }

        // Filter by role
        if ($role = request('role')) {
            $query->where('role', $role);
        }

        $stats = [
            'total_users' => User::count(),
            'total_voters' => User::where('role', 'voter')->count(),
            'total_staff' => User::whereIn('role', ['admin', 'moderator', 'super_moderator', 'verification_officer'])->count(),
            'verification_officers' => User::where('role', 'verification_officer')->count(),
        ];

        $users = $query->latest('id')->paginate(50);

        return view('admin.users.index', [
            'users' => $users,
            'stats' => $stats,
            'roles' => self::ROLES,
            'halls' => Halls::options(),
            'filters' => [
                'q' => request('q'),
                'role' => request('role'),
            ],
        ]);
    }
}
