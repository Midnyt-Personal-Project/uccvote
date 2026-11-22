<?php

namespace App\Http\Controllers;

use App\Models\Nominee;
use App\Models\Poll;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\Votes;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $voters = User::where('role', 'voter')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN action IN ('verified','voted') THEN 1 ELSE 0 END) as verified, SUM(CASE WHEN action = 'voted' THEN 1 ELSE 0 END) as voted, SUM(CASE WHEN type = 'staff' THEN 1 ELSE 0 END) as staff")
            ->first();

        $polls = Poll::whereIn('status', ['active', 'inactive'])->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")->orderBy('start_date')->limit(6)->get();
        $turnout = Votes::select('poll_id', DB::raw('COUNT(DISTINCT user_id) as ballots'))->whereIn('poll_id', $polls->pluck('id'))->groupBy('poll_id')->pluck('ballots', 'poll_id');

        return view('admin.dashboard', [
            'voters' => $voters,
            'polls' => $polls,
            'turnout' => $turnout,
            'nominations' => Nominee::selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as pending")->first(),
            'activity' => UserActivity::latest('id')->limit(8)->get(),
        ]);
    }
}
