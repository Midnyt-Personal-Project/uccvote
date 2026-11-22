<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\User;

class VotersRegisterController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        // Base query: only voters
        $usersQuery = User::where('role', 'voter');

        // Apply search filter if term is provided
        if ($search) {
            $usersQuery->where(function ($query) use ($search) {
                $query->where('school_id', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('firstName', 'LIKE', "%{$search}%")
                      ->orWhere('middleName', 'LIKE', "%{$search}%")
                      ->orWhere('lastName', 'LIKE', "%{$search}%")
                      // Add full name search (ignores null middle names)
                      ->orWhereRaw("CONCAT_WS(' ', firstName, middleName, lastName) LIKE ?", ["%{$search}%"]);
            });
        }

        // The public may look themselves up; only staff may browse the whole register.
        $isStaff = auth()->check() && auth()->user()->hasRole(...User::STAFF_ROLES);

        if (!$isStaff && mb_strlen((string) $search) < 3) {
            $usersQuery->whereRaw('1 = 0');
        }

        $users = $usersQuery->paginate($isStaff ? 50 : 20);

        if (!$isStaff) {
            $users->getCollection()->each(function ($user) {
                $user->email = $this->maskEmail($user->email);
            });
        }

        // Keep search term in pagination links
        if ($search) {
            $users->appends(['search' => $search]);
        }

        // Statistics (overall counts, not affected by search)
        $intUsers = User::where('role', 'voter')
            ->where(function($query) {
                $query->where('email', 'like', '%@stu.ucc.edu.gh')
                      ->orWhere('email', 'like', '%.ucc.edu.gh');
            })->count();

        $norUsers = User::where('role', 'voter')
            ->where(function($query) {
                $query->where('email', 'like', '%@gmail.com')
                      ->orWhere('email', 'like', '%@icloud.com');
            })->count();

        $emptyEmailUsers = User::where('role', 'voter')
            ->where('email', '')
            ->count();

        return view('public.register', [
            "users"            => $users,
            "norUsers"         => $norUsers,
            "intUsers"         => $intUsers,
            "emptyEmailUsers"  => $emptyEmailUsers,
            "search"           => $search
        ]);
    }

    /** k*****@stu.ucc.edu.gh — enough for a voter to recognise their own address. */
    private function maskEmail(?string $email): ?string
    {
        if (!$email || !str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).str_repeat('*', max(3, mb_strlen($local) - 1)).'@'.$domain;
    }
}