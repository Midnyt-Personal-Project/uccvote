<?php

namespace App\Http\Controllers;

use App\Events\pollStatus;
use App\Models\Candidate;
use App\Models\Poll;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PollController extends Controller
{
    /** Open every inactive poll, or just one when poll_id is posted. */
    public function StartElection(Request $request)
    {
        return $this->setStatus($request, 'active', 'started');
    }

    /** Close every active poll, or just one when poll_id is posted. */
    public function StopElection(Request $request)
    {
        return $this->setStatus($request, 'complete', 'stopped');
    }

    private function setStatus(Request $request, string $status, string $verb)
    {
        $data = $request->validate(['poll_id' => 'nullable|integer|exists:polls,id']);
        $polls = Poll::query()
            ->when($data['poll_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->where('status', '!=', $status)
            ->get();

        foreach ($polls as $poll) {
            $poll->update(['status' => $status]);
            try {
                broadcast(new pollStatus($poll->id, $status, Auth::user()->role));
            } catch (\Throwable $e) {
                Log::warning('Poll status broadcast failed: '.$e->getMessage());
            }
        }

        $scope = isset($data['poll_id']) ? optional($polls->first())->title ?? 'The election' : "{$polls->count()} poll(s)";
        $this->logUserActivity(Auth::user(), ucfirst($verb).' Election', "{$scope} {$verb}.");

        return redirect()->back()->with('success', "{$scope} {$verb}. Status is now {$status}.");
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
