<?php

namespace App\Http\Controllers;

use App\Jobs\FetchStaffsJob;
use App\Jobs\FetchStudentsJob;
use App\Models\User;
use App\Support\DirectorySync;
use App\Support\Halls;
use Illuminate\Http\Request;

/** Voter register: browse, filter and sync from the university records API. */
class DatabaseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:80',
            'hall' => 'nullable|string|max:50',
            'type' => 'nullable|in:student,staff',
            'status' => 'nullable|in:unverified,verified,voted',
        ]);

        $voters = User::where('role', 'voter')
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('school_id', 'like', "{$s}%")->orWhere('lastName', 'like', "{$s}%")->orWhere('firstName', 'like', "{$s}%")->orWhere('email', 'like', "{$s}%")))
            ->when($filters['hall'] ?? null, fn ($q, $h) => $q->where('hall', $h))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('action', $s))
            ->orderBy('school_id')
            ->paginate(25)
            ->withQueryString();

        $totals = User::where('role', 'voter')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN type = 'staff' THEN 1 ELSE 0 END) as staff, SUM(CASE WHEN phone IS NULL OR phone = '' THEN 1 ELSE 0 END) as no_phone, SUM(CASE WHEN email IS NULL OR email = '' THEN 1 ELSE 0 END) as no_email")
            ->first();

        return view('admin.voters.database', [
            'voters' => $voters,
            'totals' => $totals,
            'filters' => $filters,
            'halls' => User::where('role', 'voter')->whereNotNull('hall')->distinct()->orderBy('hall')->pluck('hall')->mapWithKeys(fn ($h) => [$h => Halls::name($h)]),
        ]);
    }

    public function fetchStudents()
    {
        return $this->startSync(FetchStudentsJob::class, 'Student');
    }

    public function fetchStaff()
    {
        return $this->startSync(FetchStaffsJob::class, 'Staff');
    }

    /** Progress of the latest syncs, polled by the voter database page. */
    public function syncStatus()
    {
        return response()->json(collect(DirectorySync::SOURCES)->mapWithKeys(fn ($s) => [$s => DirectorySync::status($s)]));
    }

    private function startSync(string $job, string $label)
    {
        if (config('queue.default') === 'sync') {
            // No queue worker: run after the page has been sent back, page by page.
            $job::dispatchAfterResponse();

            return back()->with('success', "{$label} sync started. It runs page by page after this page loads. For big syncs, set QUEUE_CONNECTION=database and run php artisan queue:work.");
        }

        $job::dispatch();

        return back()->with('success', "{$label} sync started in the background, page by page. Existing voters keep their verification status.");
    }
}
