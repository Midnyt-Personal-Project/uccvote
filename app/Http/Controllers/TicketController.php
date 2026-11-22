<?php

namespace App\Http\Controllers;

use App\Mail\VoucherIssued;
use App\Models\{Nominee, Poll, Ticket, documents, supporters};
use App\Support\NominationAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Hash, Log, Mail, View};
use Illuminate\Support\Str;

class TicketController extends Controller
{
    /** Old "generate voucher" page: generating now lives on the vouchers page. */
    public function index()
    {
        return redirect()->route('admin.tickets');
    }

    public function vouchers(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $user = $request->user();
        $mine = fn () => NominationAccess::scope(Ticket::query(), $user);

        $tickets = $mine()
            ->when($search, fn($q) => $q->where(fn($w) => $w
                ->where('Voucher', 'like', "%{$search}%")
                ->orWhere('school_id', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.nominations.vouchers', [
            'tickets' => $tickets,
            'search'  => $search,
            'polls'   => NominationAccess::polls($user),
            'scopeLabel' => NominationAccess::label($user),
            'stats'   => [
                'total'   => $mine()->count(),
                'active'  => $mine()->where(fn($q) => $q->where('expire_at', '>=', now())->orWhereNull('expire_at'))->count(),
                'expired' => $mine()->where('expire_at', '<', now())->count(),
                'used'    => Nominee::whereIn('reg_number', $mine()->select('school_id'))->count(),
            ],
        ]);
    }

    public function show(Ticket $ticket)
    {
        NominationAccess::authorizeTicket(Auth::user(), $ticket);

        return view('admin.nominations.voucher', [
            'ticket'  => $ticket,
            'nominee' => Nominee::forTicket($ticket),
        ]);
    }

    public function destroy(Ticket $ticket)
    {
        NominationAccess::authorizeTicket(Auth::user(), $ticket);
        $ticket->delete();

        return redirect()->route('admin.tickets')->with('success', 'Voucher deleted.');
    }

    public function extend(Request $request, Ticket $ticket)
    {
        NominationAccess::authorizeTicket($request->user(), $ticket);

        $validated = $request->validate([
            'days' => 'required|integer|min:1|max:90',
        ]);

        $ticket->update(['expire_at' => now()->addDays($validated['days'])]);

        return back()->with(
            'success',
            "Voucher expiry extended by {$validated['days']} day(s). Expires at "
                . Carbon::parse($ticket->expire_at)->format('j M Y, g:i a')
        );
    }

    public function printVoucher(Ticket $ticket)
    {
        NominationAccess::authorizeTicket(Auth::user(), $ticket);
        $ticket->loadMissing('poll');
        $poll = $ticket->poll;

        abort_if($poll === null, 404, 'This voucher is not linked to an election.');

        return View::make('admin.print-voucher', [
            'ticket' => $ticket,
            'poll'   => $poll,
        ]);
    }

    public function ManageNorminees(Request $request)
    {
        $filters = $request->validate([
            'q'           => 'nullable|string|max:80',
            'status'      => 'nullable|in:draft,saved,submitted,approved,rejected',
            'voucher_type'=> 'nullable|in:student,staff,other',
        ]);

        $query = NominationAccess::scope(Nominee::query(), $request->user())->with(['supporters', 'runningMate'])
            ->withCount('documents');

        if ($filters['q'] ?? null) {
            $query->where(function ($q) use ($filters) {
                $s = $filters['q'];
                $q->where('full_name', 'like', "%{$s}%")
                    ->orWhere('reg_number', 'like', "%{$s}%")
                    ->orWhere('position', 'like', "%{$s}%");
            });
        }

        if ($filters['status'] ?? null) {
            $query->where('status', $filters['status']);
        }

        // Student / staff / other comes from the voucher the nominee used.
        if ($type = $filters['voucher_type'] ?? null) {
            $query->whereIn('reg_number', Ticket::where('voucher_type', $type)->select('school_id'));
        }

        $nominees = $query->orderBy('position')->orderBy('full_name')->get();

        return view('admin.nominations.index', [
            'groups'  => $nominees->groupBy('position'),
            'filters' => $filters,
            'counts'  => NominationAccess::scope(Nominee::query(), $request->user())->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'scopeLabel' => NominationAccess::label($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'voucher_type' => 'required|in:student,staff,other',
            'name'      => 'required|string|max:255',
            'team'      => 'required|string|max:255',
            'school_id' => 'required|string|max:100',
            'email'     => 'required|email|max:255',
            'poll_id'   => 'required|integer|exists:polls,id',
        ], [], [
            'school_id' => match ($request->input('voucher_type')) {
                'staff' => 'staff ID',
                'other' => 'ID number',
                default => 'student ID',
            },
        ]);

        $poll = Poll::with('pollSettings')->findOrFail($validated['poll_id']);
        NominationAccess::authorizePoll($request->user(), $poll);

        // Generate a unique voucher code.
        do {
            $voucherCode = 'UCC-EVOTE-' . Str::upper(Str::random(5));
        } while (Ticket::where('Voucher', $voucherCode)->exists());

        $plainPassword = Str::random(10);

        $ticket = Ticket::create([
            'poll_id'        => $poll->id,
            'voucher_type'   => $validated['voucher_type'],
            'Voucher'        => $voucherCode,
            'name'           => $validated['name'],
            'team'           => $validated['team'],
            'email'          => strtolower(trim($validated['email'])),
            'school_id'      => strtoupper(trim($validated['school_id'])),
            'Password'       => bcrypt($plainPassword),
            'plain_password' => $plainPassword,
            'expire_at'      => now()->addDays(5),
        ]);

        Log::info('Voucher created', [
            'ticket_id' => $ticket->id,
            'voucher'   => $ticket->Voucher,
            'email'     => $ticket->email,
            'poll_id'   => $poll->id,
        ]);

        // ---- Build the PDF slip (logs on failure) ----
        $pdf = $this->voucherSlipPdf($ticket, $poll, $plainPassword);

        Log::info('Voucher PDF prepared', [
            'ticket_id' => $ticket->id,
            'pdf_bytes' => $pdf ? strlen($pdf) : 0,
        ]);

        // ---- Send the email synchronously (sendNow bypasses ShouldQueue) ----
        $emailed   = false;
        $mailError = null;

        try {
            Mail::to($ticket->email)->sendNow(new VoucherIssued(
                $ticket->name,
                $ticket->email,
                $voucherCode,
                $plainPassword,
                $poll->title,
                $pdf,
                'nomination-voucher-' . $ticket->Voucher . '.pdf',
                $ticket->school_id,            // optional 8th arg (schoolId)
                (string) $ticket->expire_at,   // optional 9th arg (expiresAt)
            ));

            $emailed = true;

            Log::info('Voucher email sent', [
                'ticket_id' => $ticket->id,
                'email'     => $ticket->email,
            ]);
        } catch (\Throwable $e) {
            $mailError = $e->getMessage();

            Log::error('Voucher email FAILED', [
                'ticket_id' => $ticket->id,
                'email'     => $ticket->email,
                'error'     => $e->getMessage(),
                'trace'     => $e->getTraceAsString(),
            ]);
        }

        $data = [
            'ticket_id'    => $ticket->id,
            'name'         => $ticket->name,
            'team'         => $ticket->team,
            'voucher_type' => $ticket->voucher_type,
            'email'        => $ticket->email,
            'school_id'    => $ticket->school_id,
            'voucher_code' => $voucherCode,
            'password'     => $plainPassword,
            'election'     => $poll->title,
            'expires_at'   => $ticket->expire_at,
            'emailed'      => $emailed,
            'mail_error'   => $mailError,
        ];

        if (! $request->expectsJson()) {
            return back()->with('voucher', $data);
        }

        return response()->json([
            'success' => true,
            'message' => $emailed
                ? 'Voucher created and email sent.'
                : 'Voucher created, but email failed: ' . $mailError,
            'data'    => $data,
        ], 201);
    }

    /**
     * Render the issued-voucher slip that accompanies the email.
     */
    private function voucherSlipPdf(Ticket $ticket, Poll $poll, string $plainPassword): ?string
    {
        
    
    try {
        set_time_limit(60);
        return Pdf::loadView('nominations.voucher-slip-pdf', [
                'ticket'   => $ticket,
                'poll'     => $poll,
                'password' => $plainPassword,
            ])->setPaper('a4')->output();
        } catch (\Throwable $e) {
            Log::error('Voucher PDF generation FAILED', [
                'ticket_id' => $ticket->id,
                'error'     => $e->getMessage(),
                'trace'     => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    public function NorminationForm_Print(Request $request)
    {
        $validated = $request->validate([
            'Voucher'  => 'required|string',
            'Password' => 'required|string',
        ]);

        $ticket = Ticket::where('Voucher', $validated['Voucher'])->first();

        if (! $ticket) {
            return redirect()->back()->with('error', 'Invalid Voucher');
        }

        if (Carbon::now()->greaterThan($ticket->expire_at)) {
            return redirect()->back()->with('error', 'Voucher has expired');
        }

        if (Hash::check($validated['Password'], $ticket->Password)) {
            Auth::guard('ticket')->login($ticket);
            $request->session()->regenerate();

            $user = Nominee::forTicket($ticket)?->load('supporters');

            if (! $user) {
                return redirect('nomination-forms')->with('success', 'Login successful');
            }

            $supporters = supporters::where('nominee_id', $user->id)->get();

            if ($user->role === 'aspirant' || in_array($user->status, ['saved', 'submitted'], true)) {
                return view('nominations.print', compact('user', 'supporters'));
            }
        }

        return redirect()->back()->with('error', 'Invalid credentials');
    }

    public function NorminationLogin(Request $request)
    {
        $validated = $request->validate([
            'Voucher'  => 'required|string',
            'Password' => 'required|string',
        ]);

        $ticket = Ticket::where('Voucher', $validated['Voucher'])->first();

        if (! $ticket) {
            return redirect()->back()->with('error', 'Invalid Voucher');
        }

        if (Carbon::now()->greaterThan($ticket->expire_at)) {
            return redirect()->back()->with('error', 'Voucher has expired');
        }

        if (Hash::check($validated['Password'], $ticket->Password)) {
            Auth::guard('ticket')->login($ticket);
            $request->session()->regenerate();

            $user = Nominee::forTicket($ticket);

            if (! $user) {
                return redirect('nomination-forms')->with('success', 'Login successful. Start your nomination.');
            }

            // Promoted aspirants (student, staff or other) must be able to open
            // the document centre to upload their PDFs and photograph.
            if ($user->role === 'aspirant' && $user->status !== 'rejected') {
                return redirect('documents-uploads')->with('success', 'Upload your supporting documents and photograph to complete your aspirant file.');
            }

            if (in_array($user->status, ['submitted', 'approved', 'rejected'], true)) {
                return redirect('normination-landing-page')->with(
                    'error',
                    'This nomination is already submitted and cannot be edited.'
                );
            }

            if ($user->status === 'saved' && $user->role === 'aspirant') {
                return redirect('documents-uploads')->with('success', 'Continue by uploading your supporting documents.');
            }

            if ($user->status === 'draft' && $user->role === 'nominee') {
                return redirect('nomination-forms')->with('success', 'Continue by uploading your supporting documents.');
            }

            return redirect('normination-landing-page')->with('error', 'Your nomination is already in progress. Please wait for admin approval.');
        }

        return redirect()->back()->with('error', 'Invalid credentials');
    }
}
