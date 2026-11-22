<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\ContestNominee;
use App\Models\ContestPayment;
use App\Services\Payments\Paystack;
use App\Support\ContestVotes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Admin: set up paid voting contests, their nominees, and follow payments. */
class ContestAdminController extends Controller
{
    public function index()
    {
        return view('admin.contests.index', [
            'contests' => Contest::withCount('nominees')->withSum('nominees as total_votes', 'votes')
                ->withSum(['payments as revenue' => fn ($q) => $q->where('status', 'paid')], 'amount')
                ->latest()->get(),
            'paystackReady' => app(Paystack::class)->configured(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['created_by'] = $request->user()->id;

        $contest = Contest::create($data);

        return redirect()->route('contests.admin.show', $contest)->with('success', 'Contest created. Add the nominees, then set it to Live.');
    }

    public function show(Contest $contest)
    {
        $payments = $contest->payments()->with('nominee')->latest()->paginate(20);

        return view('admin.contests.show', [
            'contest' => $contest,
            'nominees' => $contest->nominees()->orderByDesc('votes')->orderBy('name')->get(),
            'payments' => $payments,
            'stats' => [
                'revenue' => (int) $contest->payments()->where('status', 'paid')->sum('amount'),
                'paid' => $contest->payments()->where('status', 'paid')->count(),
                'pending' => $contest->payments()->where('status', 'pending')->count(),
                'votes' => (int) $contest->nominees()->sum('votes'),
                'web' => (int) $contest->payments()->where('status', 'paid')->where('channel', 'web')->sum('amount'),
                'ussd' => (int) $contest->payments()->where('status', 'paid')->where('channel', 'ussd')->sum('amount'),
            ],
            'shortCode' => config('services.ussd.short_code'),
        ]);
    }

    public function update(Request $request, Contest $contest)
    {
        $contest->update($this->validated($request, $contest));

        return back()->with('success', 'Contest saved.');
    }

    public function destroy(Contest $contest)
    {
        if ($contest->payments()->where('status', 'paid')->exists()) {
            return back()->with('error', 'This contest has paid votes, so it cannot be deleted. Close it instead.');
        }

        $contest->delete();

        return redirect()->route('contests.admin.index')->with('success', 'Contest deleted.');
    }

    public function storeNominee(Request $request, Contest $contest)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'category' => 'nullable|string|max:80',
            'bio' => 'nullable|string|max:500',
            'photo' => 'nullable|image|max:3072',
        ]);

        $contest->nominees()->create([
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'bio' => $data['bio'] ?? null,
            'code' => ContestNominee::newCode(),
            'photo_path' => $request->file('photo')?->store('contests', 'public'),
        ]);

        return back()->with('success', "{$data['name']} added.");
    }

    public function updateNominee(Request $request, Contest $contest, ContestNominee $nominee)
    {
        abort_unless($nominee->contest_id === $contest->id, 404);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'category' => 'nullable|string|max:80',
            'bio' => 'nullable|string|max:500',
            'photo' => 'nullable|image|max:3072',
        ]);

        if ($request->hasFile('photo')) {
            $nominee->photo_path && Storage::disk('public')->delete($nominee->photo_path);
            $data['photo_path'] = $request->file('photo')->store('contests', 'public');
        }

        $nominee->update(collect($data)->except('photo')->all());

        return back()->with('success', "{$nominee->name} updated.");
    }

    public function destroyNominee(Contest $contest, ContestNominee $nominee)
    {
        abort_unless($nominee->contest_id === $contest->id, 404);

        if ($nominee->votes > 0) {
            return back()->with('error', "{$nominee->name} already has paid votes and cannot be removed.");
        }

        $nominee->photo_path && Storage::disk('public')->delete($nominee->photo_path);
        $nominee->delete();

        return back()->with('success', 'Nominee removed.');
    }

    /** Ask Paystack again about a payment that is still pending. */
    public function recheck(Contest $contest, ContestPayment $payment, Paystack $paystack)
    {
        abort_unless($payment->contest_id === $contest->id, 404);

        try {
            $paid = ContestVotes::settle($payment->reference, $paystack->verify($payment->reference));
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not reach Paystack: '.$e->getMessage());
        }

        return back()->with($paid ? 'success' : 'error', $paid ? 'Payment confirmed and votes counted.' : 'Paystack has not confirmed this payment.');
    }

    private function validated(Request $request, ?Contest $contest = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0.1|max:1000',
            'max_votes_per_payment' => 'required|integer|min:1|max:100000',
            'status' => 'required|in:draft,live,closed',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'featured' => 'nullable|boolean',
            'show_tally' => 'nullable|boolean',
            'banner' => 'nullable|image|max:4096',
        ]);

        $data['vote_price'] = (int) round($data['price'] * 100);
        $data['featured'] = $request->boolean('featured');
        $data['show_tally'] = $request->boolean('show_tally');

        if ($request->hasFile('banner')) {
            $contest?->banner_path && Storage::disk('public')->delete($contest->banner_path);
            $data['banner_path'] = $request->file('banner')->store('contests', 'public');
        }

        return collect($data)->except(['price', 'banner'])->all();
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'contest';
        $slug = $base;

        for ($i = 2; Contest::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
