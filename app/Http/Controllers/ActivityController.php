<?php

namespace App\Http\Controllers;

use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Audit trail of staff and voter actions, plus currently active sessions. */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'sessions' ? 'sessions' : 'activity';
        $search = trim((string) $request->query('q'));

        $activity = $tab === 'activity'
            ? UserActivity::query()
                ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('school_id', 'like', "%{$search}%")->orWhere('action', 'like', "%{$search}%")->orWhere('details', 'like', "%{$search}%")))
                ->latest('id')->paginate(30)->withQueryString()
            : null;

        $sessions = $tab === 'sessions'
            ? DB::table('sessions')->leftJoin('users', 'users.id', '=', 'sessions.user_id')
                ->select('sessions.id', 'sessions.ip_address', 'sessions.user_agent', 'sessions.last_activity', 'sessions.status', 'users.school_id', 'users.firstName', 'users.lastName', 'users.role')
                ->whereNotNull('sessions.user_id')
                ->orderByDesc('sessions.last_activity')->paginate(30)->withQueryString()
            : null;

        return view('admin.activity', compact('tab', 'search', 'activity', 'sessions'));
    }
}
