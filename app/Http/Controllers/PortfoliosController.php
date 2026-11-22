<?php

namespace App\Http\Controllers;

use App\Models\Portfolios;
use App\Models\UserActivity;
use App\Support\ElectionTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Shared portfolios (positions) that any election's ballot can reuse.
 * Portfolios created from an election's ballot page belong to that election.
 */
class PortfoliosController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));
        $type = strtoupper(trim((string) $request->query('type')));
        $types = ElectionTypes::all();

        // Grouped by election type, so each type's positions sit together.
        $groups = Portfolios::with('poll')
            ->withCount(['candidates' => fn ($q) => $q->where('is_skip', false)])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%")))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('display_order')->orderBy('name')
            ->get()
            ->groupBy(fn ($p) => strtoupper($p->type))
            ->sortKeys();

        return view('admin.portfolios', [
            'groups' => $groups,
            'search' => $search,
            'type' => $type,
            'types' => $types,
            'total' => $groups->flatten()->count(),
        ]);
    }

    public function create(Request $request)
    {
        $data = $this->validated($request);
        $portfolio = Portfolios::create($data);
        $this->audit('Portfolio created', $portfolio->name);

        return back()->with('success', "{$portfolio->name} created.");
    }

    public function update(Request $request, $id)
    {
        $portfolio = Portfolios::findOrFail($id);
        $portfolio->update($this->validated($request, $portfolio));
        $this->audit('Portfolio updated', $portfolio->name);

        return back()->with('success', "{$portfolio->name} updated.");
    }

    public function destroy($id)
    {
        $portfolio = Portfolios::withCount('candidates')->findOrFail($id);

        if ($portfolio->candidates_count > 0) {
            return back()->with('error', 'This portfolio has candidates on a ballot and cannot be deleted.');
        }

        $portfolio->delete();
        $this->audit('Portfolio deleted', $portfolio->name);

        return back()->with('success', 'Portfolio deleted.');
    }

    private function validated(Request $request, ?Portfolios $portfolio = null): array
    {
        $request->merge(['name' => Str::upper(trim((string) $request->input('name')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('portfolios', 'name')->whereNull('poll_id')->ignore($portfolio?->id)],
            'type' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);
        $data['type'] = Str::upper(trim($data['type']));

        return $data;
    }

    private function audit(string $action, string $details): void
    {
        $user = Auth::user();
        UserActivity::create(['session_id' => session()->getId(), 'user_id' => $user->id, 'school_id' => $user->school_id, 'action' => $action, 'details' => $details]);
    }
}
