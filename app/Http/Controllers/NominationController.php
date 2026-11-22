<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Http, Log, Mail};
use Exception;

use App\Models\{Candidate, Nominee, Poll, Portfolios, Ticket, User, documents, running_mates, supporters};
use App\Mail\{AccountCredentials, GuarantorApprovalRequest};
use App\Support\{Avatar, NominationAccess, NominationPositions, PeopleLookup, SafeMail};
use Illuminate\Support\Facades\Storage;

class NominationController extends Controller
{
    /**
     * Look a student or staff member up by ID, for the voucher form and the
     * nomination form (nominee, running mate, guarantors). 404 means "type it in".
     */
    public function lookupPerson(Request $request)
    {
        $staff = Auth::check() && Auth::user()->hasRole(...NominationAccess::ROLES);

        if (! $staff && ! Auth::guard('ticket')->check()) {
            return response()->json(['message' => 'Please log in with your voucher first.'], 401);
        }

        $data = $request->validate([
            'type' => 'required|in:student,staff',
            'id' => 'required|string|max:30',
            'cgpa' => 'nullable|boolean',
        ]);

        $person = PeopleLookup::find($data['type'], $data['id'], $request->boolean('cgpa'));

        if (! $person) {
            return response()->json(['message' => 'No '.$data['type'].' found with that ID. Fill the details in yourself.'], 404);
        }

        // Voucher holders see what the form needs, not the whole record.
        if (! $staff) {
            unset($person['first_name'], $person['last_name']);
        }

        return response()->json($person);
    }

    public function searchNominee(Request $request)
    {
        // Student records include phone/email: only voucher holders and staff may look them up.
        if (!Auth::guard('ticket')->check() && !(Auth::check() && Auth::user()->hasRole(...User::STAFF_ROLES))) {
            return response()->json(['success' => false, 'message' => 'Please log in with your voucher first.'], 401);
        }

        try {
            $searchValue = trim((string) $request->input('search_value'));

            if (empty($searchValue) || strlen($searchValue) > 30) {
                return response()->json([
                    'success' => false,
                    'message' => 'Search value cannot be empty'
                ], 400);
            }
            $loginUrl = config('services.bsapi.login_url');
            $studentUrl = config('services.bsapi.student_url');
            $cgpaUrl = config('services.bsapi.student_cgpa_url');

            $credentials = [
                'email'    => config('services.bsapi.email'),
                'api_key'  => config('services.bsapi.api_key'),
                'password' => config('services.bsapi.password'),
            ];

            $loginResponse = Http::withOptions(['verify' => false])->post($loginUrl, $credentials);

            if (!$loginResponse->successful()) {
                Log::error('Records API login failed', ['status' => $loginResponse->status()]);
                return response()->json([
                    'success' => false,
                    'message' => 'Student records are unavailable right now. Please try again later.',
                ], 503);
            }

            $token = $loginResponse->json()['token'] ?? null;
            if (!$token) {
                return response()->json(['error' => 'Invalid API response. No token received.'], 400);
            }

            $studentResponse = Http::withOptions(['verify' => false])
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                ])
                ->post($studentUrl, [
                    'index_no' => $searchValue,
                    'exact_match' => true
                ]);

            if (!$studentResponse->successful()) {
                return response()->json([
                    'success' => false,
                    'error'  => 'Error fetching student data',
                    'status' => $studentResponse->status(),
                ], $studentResponse->status());
            }

            $studentData = $studentResponse->json();

            if (empty($studentData)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No student found with this exact ID'
                ], 404);
            }

            $student = $studentData[0];

            if ($student['regno'] !== $searchValue) {
                return response()->json([
                    'success' => false,
                    'message' => 'No exact match found'
                ], 404);
            }

            $cgpa = $this->fetchCgpaFromApi($searchValue);

            return response()->json([
                [
                    'firstName' => $student['fname'] ?? '',
                    'lastName' => $student['lname'] ?? '',
                    'schoolId' => $student['regno'],
                    'hall' => $student['hallid'] ?? '',
                    'email'      => $student['inst_email'] ?? $student['email'] ?? null,
                    'program' => $student['program_name'] ?? '',
                    'department' => $student['dept_name'] ?? 'N/A',
                    'cgpa' => $cgpa,
                    'phone' => $student['cellphone'] ?? '',
                    'image' => $student['image'] ?? "https://cdn.ucc.edu.gh/photos/?tag=".$student['regno']
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Nominee search error: '.$e->getMessage()."\n".$e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while searching',
            ], 500);
        }
    }

    public function promote(Nominee $nominee, Request $request)
    {
        NominationAccess::authorizeNominee($request->user(), $nominee);

        // Candidate is the final stage and needs a ballot number: see makeCandidate().
        $validated = $request->validate(['role' => 'required|in:nominee,aspirant']);

        $payload = ['role' => $validated['role']];
        // First approval clears them as an aspirant, so status checks and the
        // admin stage tracker must report "approved", not "submitted".
        if ($validated['role'] === 'aspirant' && $nominee->status !== 'rejected') {
            $payload['status'] = 'approved';
        }

        $nominee->update($payload);
        return back()->with('success', 'Nominee promoted successfully');
    }

    /** Re-queue approval emails to guarantors who have not responded yet. */
    public function resendGuarantorEmails(Request $request)
    {
        $queued = 0;
        $nominees = NominationAccess::scope(Nominee::query(), $request->user())->select('nominees.id');

        supporters::with('nominee')
            ->whereIn('nominee_id', $nominees)
            ->whereNotNull('confirmation_token')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->chunkById(200, function ($pending) use (&$queued) {
                foreach ($pending as $supporter) {
                    if ($supporter->nominee) {
                        SafeMail::queue($supporter->email, new GuarantorApprovalRequest($supporter, $supporter->nominee));
                        $queued++;
                    }
                }
            });

        return back()->with('success', "Queued {$queued} guarantor approval emails.");
    }

    /**
     * Final stage: aspirant → candidate. Puts them on their own election's
     * ballot with a ballot number and photo, and emails their candidate portal
     * login together with the nomination voucher as a PDF attachment.
     */
    public function makeCandidate(Request $request, Nominee $nominee)
    {
        NominationAccess::authorizeNominee($request->user(), $nominee);

        $data = $request->validate([
            'poll_id' => 'nullable|integer|exists:polls,id',
            'ballot_number' => 'required|integer|min:1|max:99',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($nominee->status === 'rejected') {
            return back()->with('error', 'A disqualified nomination cannot be made a candidate.');
        }

        // The nomination's own election wins over whatever the form posted, so
        // a candidate can never end up on another election's ballot.
        $poll = $this->electionFor($nominee, $data['poll_id'] ?? null);
        if (! $poll) {
            return back()->withInput()->with('error', 'This nomination is not linked to an election yet. Link it to an election before making them a candidate.');
        }

        if ($poll->status === 'complete') {
            return back()->with('error', "{$poll->title} is closed.");
        }

        // The election picked here must also be one this person runs.
        NominationAccess::authorizePoll($request->user(), $poll->loadMissing('pollSettings'));

        $portfolio = $this->portfolioFor($nominee, $poll);

        if (Candidate::real()->where('poll_id', $poll->id)->where('school_id', $nominee->reg_number)->exists()) {
            return back()->with('error', 'This person is already a candidate in that election.');
        }

        if (Candidate::real()->where('poll_id', $poll->id)->where('portfolio_id', $portfolio->id)->where('ballot_number', (string) $data['ballot_number'])->exists()) {
            return back()->withInput()->with('error', "Ballot number {$data['ballot_number']} is already taken for {$portfolio->name}.");
        }

        $photo = $request->hasFile('photo')
            ? $request->file('photo')->store('candidates', 'public')
            : ($this->localPhotoPath($nominee->photo_path)
                ?? Avatar::fromUrl($nominee->photo_path)
                ?? Avatar::make($nominee->full_name, $nominee->id));

        $names = preg_split('/\s+/', trim($nominee->full_name));
        $first = array_shift($names) ?: $nominee->full_name;
        $last = array_pop($names) ?? '';
        $password = Str::password(10, symbols: false);

        $candidate = Candidate::create([
            'poll_id' => $poll->id,
            'portfolio_id' => $portfolio->id,
            'first_name' => $first,
            'middle_name' => $names ? implode(' ', $names) : null,
            'last_name' => $last,
            'team_name' => $nominee->full_name,
            'school_id' => strtoupper($nominee->reg_number),
            'ballot_number' => (string) $data['ballot_number'],
            'hall' => $nominee->hall,
            'cgpa' => (string) $nominee->nominee_cgpa,
            'ghana_card_id' => 'N/A',
            'image_path' => $photo,
            'password' => bcrypt($password),
            'role' => 'candidate',
        ]);

        if ($poll->allow_skip) {
            Candidate::skipOptionFor($poll->id, $portfolio->id);
        }

        // Keep the poll's ballot order list in step.
        $settings = $poll->pollSettings;
        $order = json_decode((string) optional($settings)->all_portfolios, true) ?: [];
        if ($settings && ! in_array($portfolio->name, $order, true)) {
            $settings->update(['all_portfolios' => json_encode([...$order, $portfolio->name])]);
        }

        $nominee->update(['role' => 'candidate', 'status' => 'approved', 'rejection_reason' => null, 'poll_id' => $poll->id, 'portfolio_id' => $portfolio->id]);

        // Form submissions don't collect a nominee email, so fall back to the
        // address on their voucher before giving up on the credentials mail.
        $recipient = $this->nominationEmailFor($nominee);

        $emailed = false;
        if ($recipient) {
            // The voucher PDF is built now, while the nomination (and its
            // guarantors) is still in front of us, and travels with the email.
            $voucherPdf = $this->voucherPdfContents($nominee, $candidate, $poll, $portfolio);

            $emailed = SafeMail::queue($recipient, new AccountCredentials(
                $nominee->full_name, 'candidate', $candidate->school_id, $password, route('/candidate'),
                "Congratulations! You are now an official candidate for {$portfolio->name} in {$poll->title} (ballot number {$candidate->ballot_number}).",
                $voucherPdf
                    ? 'Your nomination voucher is attached as a PDF. You can update your ballot photo and campaign slogan in the candidate portal until voting opens.'
                    : 'You can update your ballot photo and campaign slogan in the candidate portal until voting opens.',
                $voucherPdf,
                'nomination-voucher-'.$candidate->ballot_number.'.pdf',
            ));
        }

        $mailNote = match (true) {
            $emailed => ' (also emailed'.(isset($voucherPdf) && $voucherPdf ? ' with the voucher PDF' : '').').',
            (bool) $recipient => ' (the email could not be queued, so give these details in person).',
            default => ' (no email on file).',
        };

        return back()->with('success', "{$nominee->full_name} is now candidate #{$candidate->ballot_number} for {$portfolio->name} in {$poll->title}. Portal login: {$candidate->school_id} / {$password}{$mailNote}");
    }

    /**
     * The election a nomination belongs to: its linked poll, then the poll of
     * the voucher it was started with, then the portfolio's poll, and only
     * then the election picked on the form (legacy nominations).
     */
    private function electionFor(Nominee $nominee, $requestedPollId = null): ?Poll
    {
        if ($nominee->poll_id) {
            return Poll::find($nominee->poll_id);
        }

        $ticketPoll = Ticket::where('school_id', $nominee->reg_number)
            ->whereNotNull('poll_id')->latest('id')->value('poll_id');
        if ($ticketPoll) {
            return Poll::find($ticketPoll);
        }

        if ($portfolioPoll = optional($nominee->portfolio)->poll_id) {
            return Poll::find($portfolioPoll);
        }

        return $requestedPollId ? Poll::find($requestedPollId) : null;
    }

    /** Portfolio for this nomination, creating one when it only exists elsewhere. */
    private function portfolioFor(Nominee $nominee, Poll $poll): Portfolios
    {
        $position = strtoupper(trim((string) $nominee->position));
        $linked = $nominee->portfolio_id ? Portfolios::find($nominee->portfolio_id) : null;

        if ($linked && ((int) $linked->poll_id === (int) $poll->id || $linked->poll_id === null)) {
            return $linked;
        }

        return Portfolios::where('name', $position)
            ->where(fn ($q) => $q->whereNull('poll_id')->orWhere('poll_id', $poll->id))
            ->first()
            ?? Portfolios::create(['poll_id' => $poll->id, 'name' => $position, 'type' => $poll->poll_type]);
    }

    /** Next unused ballot number for a portfolio, used to pre-fill the form. */
    private function nextBallotNumber(?Poll $poll, ?Portfolios $portfolio): int
    {
        if (! $poll || ! $portfolio) {
            return 1;
        }

        $used = Candidate::real()
            ->where('poll_id', $poll->id)
            ->where('portfolio_id', $portfolio->id)
            ->pluck('ballot_number')
            ->map(fn ($n) => (int) $n)
            ->all();

        for ($n = 1; $n <= 99; $n++) {
            if (! in_array($n, $used, true)) {
                return $n;
            }
        }

        return 1;
    }

    /** Address for nomination mail: the nominee's own, else the voucher holder's. */
    private function nominationEmailFor(Nominee $nominee): ?string
    {
        if ($nominee->email) {
            return $nominee->email;
        }

        $ticket = Ticket::where('school_id', $nominee->reg_number)
            ->when($nominee->poll_id, fn ($q) => $q->where('poll_id', $nominee->poll_id))
            ->latest('id')->first()
            ?? Ticket::where('school_id', $nominee->reg_number)->latest('id')->first();

        return $ticket?->email ?: null;
    }

    /** Render the nomination voucher PDF; null when dompdf is unavailable. */
    private function voucherPdfContents(Nominee $nominee, Candidate $candidate, Poll $poll, ?Portfolios $portfolio): ?string
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return null;
        }

        $voucher = Ticket::where('school_id', $nominee->reg_number)
            ->when($poll, fn ($q) => $q->where('poll_id', $poll->id))
            ->latest('id')->first()
            ?? Ticket::where('school_id', $nominee->reg_number)->latest('id')->first();

        try {
            return \Barryvdh\DomPDF\Facade\Pdf::loadView('nominations.voucher-pdf', [
                'nominee' => $nominee->loadMissing('supporters', 'runningMate'),
                'candidate' => $candidate,
                'poll' => $poll,
                'portfolio' => $portfolio,
                'voucher' => $voucher,
            ])->setPaper('a4')->output();
        } catch (\Throwable $e) {
            Log::warning('Nomination voucher PDF failed', ['nominee' => $nominee->id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** Download the same voucher PDF that accompanies the credentials email. */
    public function voucherPdf(Nominee $nominee)
    {
        NominationAccess::authorizeNominee(Auth::user(), $nominee);

        $candidate = Candidate::real()
            ->where('school_id', strtoupper($nominee->reg_number))
            ->when($nominee->poll_id, fn ($q) => $q->where('poll_id', $nominee->poll_id))
            ->latest('id')->first();

        if (! $candidate) {
            return back()->with('error', 'Only candidates have a nomination voucher. Make this aspirant a candidate first.');
        }

        if (! $candidate->poll) {
            return back()->with('error', 'That candidate is not linked to an election, so there is no voucher to download.');
        }

        $pdf = $this->voucherPdfContents($nominee, $candidate, $candidate->poll, $candidate->portfolio);

        if (! $pdf) {
            return back()->with('error', 'PDF generation is unavailable right now.');
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="nomination-voucher-'.$candidate->ballot_number.'.pdf"',
        ]);
    }

    /** Replace a candidate's ballot photo (before voting opens). */
    public function candidatePhoto(Request $request, Candidate $candidate)
    {
        NominationAccess::authorizePoll($request->user(), $candidate->poll?->loadMissing('pollSettings'));
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096']);

        if (optional($candidate->poll)->status !== 'inactive') {
            return back()->with('error', 'Photos can only change before voting opens.');
        }

        Storage::disk('public')->delete((string) $candidate->image_path);
        $candidate->update(['image_path' => $request->file('photo')->store('candidates', 'public')]);

        return back()->with('success', 'Ballot photo updated.');
    }

    public function disqualify(Request $request, Nominee $nominee)
    {
        NominationAccess::authorizeNominee($request->user(), $nominee);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:255'
        ]);

        $nominee->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason']
        ]);

        return back()->with('success', 'Nominee disqualified');
    }

    public function requalify(Request $request, Nominee $nominee)
    {
        NominationAccess::authorizeNominee($request->user(), $nominee);

        $validated = $request->validate([
            'status' => 'required|in:saved,submitted,approved'
        ]);

        $nominee->update([
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Nomination status updated.');
    }

    public function show(Nominee $nominee)
    {
        NominationAccess::authorizeNominee(Auth::user(), $nominee);

        $nominee->load('documents', 'supporters', 'runningMate', 'portfolio');
        $nomineePoll = $this->electionFor($nominee);
        $portfolio = $nominee->portfolio_id ? Portfolios::find($nominee->portfolio_id) : null;

        return view('admin.nominations.show', [
            'nominee' => $nominee,
            'voucherType' => Ticket::where('school_id', $nominee->reg_number)->latest('id')->value('voucher_type') ?? 'student',
            'polls' => NominationAccess::polls(Auth::user()),
            'nomineePoll' => $nomineePoll,
            'nextBallot' => $this->nextBallotNumber($nomineePoll, $portfolio),
            'candidate' => Candidate::real()->with('poll', 'portfolio')
                ->where('school_id', strtoupper($nominee->reg_number))
                ->when($nominee->poll_id, fn ($q) => $q->where('poll_id', $nominee->poll_id))
                ->latest('id')->first(),
        ]);
    }

    public function updatePortfolio(Request $request, $id)
    {
        $nominee = Nominee::findOrFail($id);
        NominationAccess::authorizeNominee($request->user(), $nominee);

        $validated = $request->validate([
            'position' => 'required|string|max:5000',
        ]);

        $nominee->position = $validated['position'];
        $nominee->save();

        return back()->with('success', 'Portfolio updated successfully.');
    }

    private function fetchCgpaFromApi($schoolId)
    {
        $loginUrl = config('services.bsapi.login_url');
        $studentCgpaUrl = config('services.bsapi.student_cgpa_url');

        $credentials = [
            'email'    => config('services.bsapi.email'),
            'api_key'  => config('services.bsapi.api_key'),
            'password' => config('services.bsapi.password'),
        ];

        $loginResponse = Http::withOptions(['verify' => false])->post($loginUrl, $credentials);

        if (!$loginResponse->successful()) {
            Log::error('Login failed: ' . $loginResponse->body());
            return null;
        }

        $token = $loginResponse->json()['token'] ?? null;

        if (!$token) {
            Log::error('No token received from API.');
            return null;
        }

        $response = Http::withOptions(['verify' => false])
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept'        => 'application/json',
            ])
            ->post($studentCgpaUrl, [
                'index_no' => $schoolId,
            ]);

        if (!$response->successful()) {
            Log::error('Error fetching CGPA: ' . $response->body());
            return null;
        }

        $responseData = $response->json();
        if (isset($responseData[0]['CGPA'])) {
            return $responseData[0]['CGPA'];
        } else {
            Log::error('CGPA data not found in API response.');
            return null;
        }
    }

    public function index()
    {
        $ticketUser = Auth::guard('ticket')->user();
        $draftNominee = null;

        if ($ticketUser) {
            $draftNominee = Nominee::forTicket($ticketUser)?->load(['runningMate', 'supporters']);

            if ($draftNominee && in_array($draftNominee->status, ['submitted', 'approved', 'rejected'], true)) {
                return redirect('normination-landing-page')
                    ->with('error', 'Your nomination has already been submitted and cannot be edited.');
            }
        }

        // Show only the portfolios open in this voucher's election.
        $configured = NominationPositions::configured();
        $positions = NominationPositions::groupedForPoll($ticketUser?->poll_id, $ticketUser?->poll?->poll_type);

        return view('nominations.form', [
            'draftNominee' => $draftNominee,
            'positionGroups' => $positions,
            'configured' => $configured,
            'electionTitle' => $ticketUser?->poll?->title,
            'voucherType' => $ticketUser?->voucher_type ?? 'student',
            'voucherId' => strtoupper((string) $ticketUser?->school_id),
            'voucherName' => $ticketUser?->name,
            'voucherEmail' => $ticketUser?->email,
            'runningMatePositions' => $configured
                ? $positions->flatten()->where('requires_running_mate', true)->pluck('name')->values()
                : collect(config('voting.legacy_running_mate_positions')),
        ]);
    }

    public function nominationLandingPage()
    {
        return view('nominations.landing');
    }

    public function nominationPrintPage()
    {
        return redirect()->route('/normination-landing-page')->with('error', 'Enter your voucher and choose Print form.');
    }

    /** A photo uploaded by the nominee lives on the public disk, not a URL. */
    private function localPhotoPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $relative = str_starts_with($path, '/storage/') ? Str::after($path, '/storage/') : $path;

        return Storage::disk('public')->exists($relative) ? $relative : null;
    }

    /** Aspirants keep their document centre open until they become candidates. */
    private function documentsEditable(Nominee $nominee): bool
    {
        if ($nominee->role === 'candidate' || $nominee->status === 'rejected') {
            return false;
        }

        return $nominee->role === 'aspirant'
            || ! in_array($nominee->status, ['submitted', 'approved'], true);
    }

    public function Documents()
    {
        $userTicket = Auth::guard('ticket')->user();
        if (!$userTicket) {
            return redirect()->route('nomination.login')->with('error', 'Please log in to access this page.');
        }

        $user = Nominee::forTicket($userTicket);

        if (!$user) {
            return redirect('nomination-forms')->with('error', 'Please complete your nomination form first.');
        }

        if (! $this->documentsEditable($user)) {
            return redirect('nomination-landing-page')->with('error', 'Your submission is locked and cannot be edited.');
        }

        $existingDocs = documents::where('nominee_id', $user->id)->get()->keyBy('type');

        return view('nominations.documents', [
            'user' => $user,
            'existingDocs' => $existingDocs,
            'isStudent' => $userTicket->isStudent(),
            'voucherType' => $userTicket->voucher_type ?? 'student',
            'isAspirant' => $user->role === 'aspirant',
        ]);
    }

    public function storeDocuments(Request $request, Nominee $user)
    {
        \Log::info('storeDocuments called with action: ' . $request->input('action'));
        \Log::info('All request data: ' . json_encode($request->except('_token')));

        $action = $request->input('action', 'save');
        $isSubmit = ($action === 'submit');
        $isDraft = ($action === 'save');

        \Log::info("Action: $action, isSubmit: " . ($isSubmit ? 'true' : 'false') . ", isDraft: " . ($isDraft ? 'true' : 'false'));

        $ticketUser = Auth::guard('ticket')->user();

        if (!$ticketUser || strtoupper($ticketUser->school_id) !== strtoupper($user->reg_number)) {
            return back()->with('error', 'Unauthorized document action.');
        }

        if (! $this->documentsEditable($user)) {
            return back()->with('error', 'Your submission is locked and can no longer be edited.');
        }

        $validated = $request->validate([
            'cgpa_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'fee_receipt' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'cv_file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'medical_report' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'passport_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $documentTypes = [
                'cgpa_file' => 'cgpa',
                'fee_receipt' => 'fee_receipt',
                'cv_file' => 'cv',
                'medical_report' => 'medical_report',
                'passport_photo' => 'passport_photo'
            ];

            $uploadedCount = 0;
            $updatedDocuments = [];

            foreach ($documentTypes as $field => $type) {
                if ($request->hasFile($field)) {
                    $oldDoc = documents::where('nominee_id', $user->id)
                        ->where('type', $type)
                        ->first();

                    if ($oldDoc && $oldDoc->path) {
                        \Storage::disk('public')->delete($oldDoc->path);
                    }

                    $path = $request->file($field)->store(
                        "documents/{$user->id}",
                        'public'
                    );

                    documents::updateOrCreate(
                        [
                            'nominee_id' => $user->id,
                            'type' => $type,
                        ],
                        [
                            'path' => $path,
                            'verified' => false,
                        ]
                    );

                    // Staff/other voucher holders have no university photo to
                    // fetch, so their uploaded image becomes their ballot photo.
                    if ($type === 'passport_photo' && ! $ticketUser->isStudent()) {
                        $user->update(['photo_path' => Storage::url($path)]);
                    }

                    $uploadedCount++;
                    $updatedDocuments[] = $type;
                }
            }

            $existingDocsCount = documents::where('nominee_id', $user->id)->count();
            $requiredCount = count($documentTypes);

            if ($isSubmit === true) {
                \Log::info('PROCESSING SUBMIT - Updating status to submitted');

                $existingTypes = documents::where('nominee_id', $user->id)->pluck('type')->toArray();
                // CGPA evidence is only needed from students (PTA uses that slot for the Ghana Card).
                $needsCgpaDoc = str_starts_with((string) $user->position, 'PTA') || $ticketUser->isStudent();
                $requiredTypes = array_values(array_filter($documentTypes, fn ($t) => $t !== 'cgpa' || $needsCgpaDoc));
                $missing = array_values(array_diff($requiredTypes, $existingTypes));

                if (!empty($missing)) {
                    DB::rollBack();
                    $missingLabels = array_map(function ($type) {
                        return str_replace('_', ' ', ucfirst($type));
                    }, $missing);
                    return back()->with('error', 'Please upload all required documents before final submission. Missing: ' . implode(', ', $missingLabels));
                }

                if ($user->role === 'aspirant') {
                    // Already promoted: keep "approved/aspirant", just file the
                    // documents for the final vetting stage.
                    $user->update(['verified' => false]);
                } else {
                    $user->update([
                        'status' => 'submitted',
                        'submitted_at' => now(),
                        'medical_clearance' => true,
                        'fee_paid' => true,
                        'verified' => false,
                    ]);
                }

                \Log::info('Status updated to: ' . $user->fresh()->status);

                DB::commit();

                return redirect('/normination-landing-page')
                    ->with('success', $user->role === 'aspirant'
                        ? 'Documents submitted successfully! Your file is now with the Electoral Commission for final vetting.'
                        : 'Documents submitted successfully! Your nomination is now complete. Please wait for admin approval.');
            } elseif ($isDraft === true) {
                \Log::info('PROCESSING DRAFT - Updating status to saved');

                if ($user->role !== 'aspirant' && $user->status !== 'submitted') {
                    $user->update([
                        'status' => 'saved',
                        'verified' => false,
                    ]);
                }

                DB::commit();

                if ($uploadedCount > 0) {
                    $updatedList = implode(', ', array_map(function ($type) {
                        return str_replace('_', ' ', ucfirst($type));
                    }, $updatedDocuments));

                    $message = "Documents saved successfully! Updated: $updatedList. ($uploadedCount file(s) uploaded/replaced)";
                } else {
                    if ($existingDocsCount > 0) {
                        $message = "Draft saved. You have $existingDocsCount of $requiredCount documents uploaded. Continue adding more documents.";
                    } else {
                        $message = "No new files selected. Please choose files to upload before saving.";
                    }
                }

                return redirect('/normination-landing-page')->with('success', $message);
            } else {
                \Log::warning('Unknown action received: ' . $action);
                DB::rollBack();
                return back()->with('error', 'Invalid action. Please use Save or Submit button.');
            }

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Document upload error: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());
            return back()->with('error', 'We could not save your documents. Please try again.');
        }
    }

    public function verify(documents $document)
    {
        NominationAccess::authorizeNominee(Auth::user(), $document->nominee()->firstOrFail());
        $document->update(['verified' => true]);
        return back()->with('success', 'Document verified successfully');
    }

    public function reject(documents $document)
    {
        NominationAccess::authorizeNominee(Auth::user(), $document->nominee()->firstOrFail());
        $document->delete();
        return back()->with('success', 'Document rejected successfully');
    }

    public function edit(Nominee $nominee)
    {
        return view('nominees.edit', compact('nominee'));
    }

    /* ============================================================
     *  SAVE — nomination submission (student AND PTA)
     * ============================================================ */
    public function save(Request $request)
    {
        $action   = $request->input('action', 'save');
        $isSubmit = $action === 'submit';
        $isDraft  = $action === 'save';

        $ticketUser = Auth::guard('ticket')->user();
        if (!$ticketUser) {
            return redirect('normination-landing-page')->with('error', 'Please log in again to continue.');
        }

        // -------------------- PTA NORMALISATION --------------------
        // "Other" in the position list: the nominee typed their own position.
        if ($request->input('position') === '__other') {
            $request->merge(['position' => Str::limit(trim((string) $request->input('position_other')), 120, '')]);
        }

        $isPTA = NominationPositions::isPta($request->input('position'));

        // Only student vouchers are held to a CGPA. Staff and "other" vouchers
        // (and staff positions) skip it.
        $isStaff = !$isPTA && (! $ticketUser->isStudent() || str_starts_with($request->input('position') ?? '', 'Staff'));

        if ($isPTA) {
            $ticketReg  = strtoupper(trim((string) $ticketUser->school_id));
            $occupation = trim((string) $request->input('program', ''));

            $childBits = [];
            if ($request->filled('pta_child_name'))    $childBits[] = 'Child/Ward: ' . trim((string) $request->input('pta_child_name'));
            if ($request->filled('pta_child_index'))   $childBits[] = 'Index: '      . trim((string) $request->input('pta_child_index'));
            if ($request->filled('pta_child_program')) $childBits[] = 'Class: '      . trim((string) $request->input('pta_child_program'));
            if ($request->filled('pta_child_hall'))    $childBits[] = 'House: '      . trim((string) $request->input('pta_child_hall'));

            $programString = $occupation;
            if (!empty($childBits)) {
                $programString .= ' | ' . implode(', ', $childBits);
            }
            $programString = Str::limit($programString, 250);

            $gs = $request->input('guarantor', []);
            foreach ([1, 2] as $i) {
                $g    = $gs[$i] ?? [];
                $seed = $g['phone'] ?? ($g['email'] ?? ('g' . $i));
                $gs[$i] = [
                    'reg_number' => $g['reg_number'] ?? ('PTA-G' . $i . '-' . substr(md5($ticketReg . '|' . $seed), 0, 6)),
                    'name'       => $g['name']       ?? '',
                    'hall'       => $g['hall']       ?? 'N/A',
                    'department' => $g['department'] ?? 'N/A',
                    'program'    => $g['program']    ?? 'N/A',
                    'phone'      => $g['phone']      ?? '',
                    'date'       => $g['date']       ?? now()->toDateString(),
                    'verified'   => true,
                    'email'      => $g['email']      ?? '',
                ];
            }

            $request->merge([
                'reg_number'   => $ticketReg,
                'nominee_cgpa' => 3.0,
                'verified'     => true,
                'hall'         => Str::limit(trim((string) $request->input('pta_address', 'N/A')) ?: 'N/A', 250),
                'program'      => $programString,
                'guarantor'    => $gs,
            ]);
        }
        // ------------------ END PTA NORMALISATION ------------------

        // If staff nomination, set CGPA to null (staff don't have CGPA)
        if ($isStaff) {
            $request->merge(['nominee_cgpa' => null]);
        }

        $rules     = $this->getNominationValidationRules($isSubmit, $isPTA, NominationPositions::minCgpa($request->input('position')), $isStaff);
        $validated = $request->validate($rules);


        $ticketRegNumber    = strtoupper(trim((string) $ticketUser->school_id));
        $submittedRegNumber = strtoupper(trim((string) ($validated['reg_number'] ?? '')));

        if ($submittedRegNumber !== '' && $submittedRegNumber !== $ticketRegNumber) {
            return back()->withErrors(['reg_number' => 'The registration number must match your voucher account.'])->withInput();
        }

        $regNumber = $submittedRegNumber !== '' ? $submittedRegNumber : $ticketRegNumber;
        $nominee   = Nominee::forTicket($ticketUser);

        if ($nominee && in_array($nominee->status, ['submitted', 'approved', 'rejected'], true)) {
            return redirect('normination-landing-page')->with('error', 'You have already submitted this nomination and it can no longer be edited.');
        }

        if ($isSubmit && NominationPositions::requiresRunningMate($validated['position'] ?? null) && empty($validated['running_mates_full_name'])) {
            return back()->withErrors(['running_mates_full_name' => 'Running mate is required for this position.'])->withInput();
        }

        DB::beginTransaction();

        try {
            $nomineePayload = $this->buildNomineePayload($validated, $regNumber, $nominee, $isSubmit, $isPTA);

            // Tie the nomination to its election so several can run at once.
            $portfolio = NominationPositions::find($nomineePayload['position']);
            $nomineePayload['portfolio_id'] = $portfolio?->id ?? $nominee?->portfolio_id;
            $nomineePayload['poll_id'] = $ticketUser->poll_id ?? $portfolio?->poll_id ?? $nominee?->poll_id;

            if ($isSubmit) {
                $nomineePayload['status']       = 'saved';
                $nomineePayload['role']         = 'nominee';
                $nomineePayload['submitted_at'] = now();
            } else {
                $nomineePayload['status'] = 'draft';
            }

            if ($nominee) {
                $nominee->update($nomineePayload);
            } else {
                $nominee = Nominee::create($nomineePayload);
            }

            $this->upsertRunningMate($nominee, $validated);
            $supporters = $this->upsertSupporters($nominee, $validated, $isPTA);

            if ($isSubmit) {
                foreach ($supporters as $supporter) {
                    if ($supporter->email) {
                        SafeMail::queue($supporter->email, new GuarantorApprovalRequest($supporter, $nominee));
                    }
                }
            }

            DB::commit();

            if ($isSubmit) {
                return redirect('/normination-landing-page')->with('success', 'Nomination submitted successfully! Please check your email for guarantor confirmation links.');
            }

            return redirect('/normination-landing-page')->with('success', 'Draft saved successfully. You can continue later.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Nomination save error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return back()->with('error', 'An error occurred while saving your nomination.');
        }
    }

    /* ============================================================
     *  VALIDATION RULES — PTA-aware
     * ============================================================ */
    private function getNominationValidationRules(bool $isSubmit, bool $isPTA = false, float $minCgpa = 2.5, bool $isStaff = false): array
    {
        $cgpaRule = function ($attribute, $value, $fail) use ($isPTA, $minCgpa, $isStaff) {
            if ($isPTA) {
                return;
            }
            if ($value === null || $value === '') {
                return; // "required" (students only) catches a missing CGPA.
            }
            // CGPA on the 4.0 scale, or a percentage score of 65 and above.
            if (!is_numeric($value) || (($value < $minCgpa || $value > 4) && $value < 65)) {
                $fail("The CGPA must be between {$minCgpa} and 4.0 or 65 and above.");
            }
        };

        return [
            'position'     => $isSubmit ? 'required|string|max:255' : 'nullable|string|max:255',
            'reg_number'   => 'nullable|string|max:50',
            'full_name'    => $isSubmit ? 'required|string|max:255' : 'nullable|string|max:255',
            'hall'         => $isSubmit ? 'required|string|max:500' : 'nullable|string|max:500',
            'program'      => $isSubmit ? 'required|string|max:500' : 'nullable|string|max:500',
            'phone'        => $isSubmit ? 'required|string' : 'nullable|string',
            'nominee_cgpa' => $isStaff ? ['nullable'] : [$isSubmit ? 'required' : 'nullable', $cgpaRule],
            'verified'     => $isSubmit ? 'required|accepted' : 'nullable',

            'pta_address'       => 'nullable|string|max:255',
            'pta_national_id'   => 'nullable|string|max:100',
            'pta_child_name'    => 'nullable|string|max:255',
            'pta_child_index'   => 'nullable|string|max:50',
            'pta_child_program' => 'nullable|string|max:100',
            'pta_child_hall'    => 'nullable|string|max:100',

            'running_mates_full_name'  => 'nullable|string|max:255',
            'running_mates_cgpa'       => ['nullable', $cgpaRule],
            'running_mates_hall'       => 'nullable|string|max:255',
            'running_mates_reg_number' => 'nullable|string|max:50',
            'running_mates_program'    => 'nullable|string|max:255',
            'running_mates_phone'      => 'nullable|string',
            'running_mates_status'     => 'nullable',

            'guarantor.1.reg_number' => $isSubmit ? 'required|string|max:50' : 'nullable|string|max:50',
            'guarantor.1.name'       => $isSubmit ? 'required|string|max:255' : 'nullable|string|max:255',
            'guarantor.1.id_type'    => 'nullable|in:student,staff',
            'guarantor.1.hall'       => 'nullable|string|max:255',
            'guarantor.1.department' => $isSubmit ? 'required|string|max:255' : 'nullable|string|max:255',
            'guarantor.1.program'    => 'nullable|string|max:255',
            'guarantor.1.phone'      => $isSubmit ? 'required|string' : 'nullable|string',
            'guarantor.1.date'       => $isSubmit ? 'required|date' : 'nullable|date',
            'guarantor.1.verified'   => $isSubmit ? 'required|accepted' : 'nullable',
            'guarantor.1.email'      => $isSubmit ? ($isPTA ? 'nullable|email' : 'required|email') : 'nullable|email',

            'guarantor.2.reg_number' => $isSubmit ? 'required|string|max:50' : 'nullable|string|max:50',
            'guarantor.2.name'       => $isSubmit ? 'required|string|max:255' : 'nullable|string|max:255',
            'guarantor.2.id_type'    => 'nullable|in:student,staff',
            'guarantor.2.hall'       => 'nullable|string|max:255',
            'guarantor.2.department' => $isSubmit ? 'required|string|max:255' : 'nullable|string|max:255',
            'guarantor.2.program'    => 'nullable|string|max:255',
            'guarantor.2.phone'      => $isSubmit ? 'required|string' : 'nullable|string',
            'guarantor.2.date'       => $isSubmit ? 'required|date' : 'nullable|date',
            'guarantor.2.verified'   => $isSubmit ? 'required|accepted' : 'nullable',
            'guarantor.2.email'      => $isSubmit ? ($isPTA ? 'nullable|email' : 'required|email') : 'nullable|email',
        ];
    }

    private function buildNomineePayload(array $validated, string $regNumber, ?Nominee $existing, bool $isSubmit, bool $isPTA = false): array
    {
        $fullName = $validated['full_name'] ?? ($existing->full_name ?? '');
        $position = $validated['position']  ?? ($existing->position  ?? '');
        $hall     = $validated['hall']      ?? ($existing->hall      ?? '');
        $program  = $validated['program']   ?? ($existing->program   ?? '');
        $phone    = $validated['phone']     ?? ($existing->phone     ?? '');
        $cgpa     = $validated['nominee_cgpa'] ?? ($existing->nominee_cgpa ?? 0);

        return [
            'full_name'    => $fullName,
            'reg_number'   => $regNumber,
            'position'     => $position,
            'phone'        => $phone,
            'hall'         => Str::limit($hall, 250),
            'program'      => Str::limit($program, 250),
            'photo_path'   => $isPTA ? '' : ('https://cdn.ucc.edu.gh/photos/?tag=' . $regNumber),
            'nominee_cgpa' => $isPTA ? 3.0 : (($cgpa === '' || $cgpa === null) ? 0 : $cgpa), // 0 = not needed (staff/other)
            'verified'     => $isSubmit ? true : ($existing->verified ?? false),
            'role'         => $existing->role ?? 'nominee',
            'status'       => $isSubmit ? 'saved' : 'draft',
        ];
    }

    private function upsertRunningMate(Nominee $nominee, array $validated): void
    {
        $runningMateData = [
            'running_mates_full_name' => $validated['running_mates_full_name'] ?? null,
            'running_mates_hall' => $validated['running_mates_hall'] ?? null,
            'running_mates_cgpa' => $validated['running_mates_cgpa'] ?? null,
            'running_mates_reg_number' => $validated['running_mates_reg_number'] ?? null,
            'running_mates_program' => $validated['running_mates_program'] ?? null,
            'running_mates_phone' => $validated['running_mates_phone'] ?? null,
            'running_mates_photo_path' => !empty($validated['running_mates_reg_number'])
                ? 'https://cdn.ucc.edu.gh/photos/?tag=' . $validated['running_mates_reg_number']
                : null,
            'running_mates_status' => $validated['running_mates_status'] ?? null,
        ];

        if (!empty($runningMateData['running_mates_full_name'])) {
            running_mates::updateOrCreate(
                ['nominee_id' => $nominee->id],
                $runningMateData
            );
            return;
        }

        running_mates::where('nominee_id', $nominee->id)->delete();
    }

    /* ============================================================
     *  UPSERT SUPPORTERS — PTA-aware
     *  FIXED: id_copy_path now sends '' instead of null
     *  (schema declares it NOT NULL)
     * ============================================================ */
    private function upsertSupporters(Nominee $nominee, array $validated, bool $isPTA = false): array
    {
        $supportersPayload = [];
        foreach ([1, 2] as $index) {
            $g = $validated['guarantor'][$index] ?? null;
            if (!$g || empty($g['name'])) {
                continue;
            }

            $supportersPayload[] = [
                'nominee_id'         => $nominee->id,
                'reg_number'         => $g['reg_number'] ?? '',
                'name'               => $g['name'],
                'hall'               => $g['hall']       ?? 'N/A',
                'department'         => $g['department'] ?? 'N/A',
                'program'            => $g['program']    ?? 'N/A',
                'phone'              => $g['phone']      ?? '',
                'date'               => $g['date']       ?? now()->toDateString(),
                'verified'           => false,
                // ✅ FIX — always a string, never null (id_copy_path is NOT NULL in schema)
                'id_copy_path'       => (!$isPTA && !empty($g['reg_number']))
                                            ? ('https://cdn.ucc.edu.gh/photos/?tag=' . $g['reg_number'])
                                            : '',
                'email'              => $g['email'] ?? '',
                'confirmation_token' => Str::random(40),
            ];
        }

        supporters::where('nominee_id', $nominee->id)->delete();
        $created = [];
        foreach ($supportersPayload as $payload) {
            $created[] = supporters::create($payload);
        }

        return $created;
    }

    public function confirmGuarantor($token)
    {
        $supporter = supporters::where('confirmation_token', $token)->first();

        if (!$supporter) {
            return redirect('guarantor-confirmation')->with('error', 'Invalid or expired confirmation link.');
        }

        $supporter->verified = true;
        $supporter->confirmation_token = null;
        $supporter->save();

        return redirect('guarantor-confirmation')->with('success', 'Thank you for confirming your approval as a guarantor.');
    }

    public function declineGuarantor($token)
    {
        $supporter = supporters::where('confirmation_token', $token)->first();

        if (!$supporter) {
            return redirect('guarantor-confirmation')->with('error', 'Invalid or expired confirmation link.');
        }

        $supporter->verified = false;
        $supporter->confirmation_token = null;
        $supporter->save();

        return redirect('guarantor-confirmation')->with('success', 'You have declined to be a guarantor for this nomination.');
    }

    public function checkStatus(Request $request)
    {
        try {
            $validated = $request->validate([
                'voucher' => 'required|string',
                'password' => 'required|string'
            ]);

            $ticket = Ticket::where('Voucher', $validated['voucher'])->first();

            if (!$ticket) {
                return response()->json([
                    'error' => 'Invalid voucher code or password',
                    'status' => 404
                ], 404);
            }

            if (!Hash::check($validated['password'], $ticket->Password)) {
                return response()->json([
                    'error' => 'Invalid voucher code or password',
                    'status' => 404
                ], 404);
            }

            $nomination = Nominee::forTicket($ticket);

            if (!$nomination) {
                return response()->json([
                    'success' => true,
                    'status' => 'not_started',
                    'status_display' => 'Not Started',
                    'message' => 'You have not started your nomination. Please begin the nomination process.',
                    'position' => null,
                    'role' => null,
                    'role_display' => null,
                    'updated_at' => null,
                ]);
            }

            $roleDisplayMap = [
                'nominee' => 'Nominee',
                'aspirant' => 'Aspirant',
                'candidate' => 'Candidate',
            ];

            $response = [
                'success' => true,
                'status' => $nomination->status,
                'role' => $nomination->role ?? 'nominee',
                'role_display' => $roleDisplayMap[$nomination->role] ?? ucfirst((string) $nomination->role),
                'position' => $nomination->position,
                'updated_at' => optional($nomination->updated_at)->format('M d, Y H:i'),
                'status_display' => null,
                'message' => null,
            ];

            if ($nomination->status === 'draft') {
                $response['message'] = "Your nomination is saved as a draft. Please continue and complete your nomination.";
                $response['status_display'] = 'Draft';
            } elseif ($nomination->status === 'saved') {
                $response['message'] = "Nomination details saved. Please upload all required documents to complete your submission.";
                $response['status_display'] = 'Saved';
            } elseif ($nomination->status === 'submitted') {
                $response['message'] = "Your nomination has been fully submitted and is under review. You will be notified once reviewed.";
                $response['status_display'] = 'Submitted - Pending Review';
            } elseif ($nomination->status === 'rejected') {
                $response['message'] = "Your nomination for {$nomination->position} did not meet the requirements.";
                $response['rejection_reason'] = $nomination->rejection_reason ?? 'No specific reason provided. Please contact the electoral commission.';
                $response['status_display'] = 'Rejected';
            } elseif ($nomination->status === 'approved') {
                switch ($nomination->role) {
                    case 'nominee':
                        $response['message'] = "Congratulations! Your nomination for {$nomination->position} has been approved. You are now a registered nominee.";
                        break;
                    case 'aspirant':
                        $response['message'] = "Congratulations! You've been cleared as an aspirant for {$nomination->position}. Proceed to campaign.";
                        break;
                    case 'candidate':
                        $response['message'] = "Congratulations! You're now an official candidate for {$nomination->position}. Good luck with your campaign!";
                        break;
                    default:
                        $response['message'] = "Your nomination has been approved. Status: " . ($response['role_display'] ?? 'Approved');
                        break;
                }
                $response['status_display'] = 'Approved - ' . ($response['role_display'] ?? 'Approved');
            } else {
                $response['message'] = "Your nomination status is being processed. Current status: " . ucfirst($nomination->status);
                $response['status_display'] = ucfirst($nomination->status);
            }

            return response()->json($response);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'messages' => $e->errors(),
                'status' => 422
            ], 422);
        } catch (\Exception $e) {
            Log::error('Status check error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json([
                'success' => false,
                'error' => 'An unexpected error occurred',
                'message' => 'Unable to check nomination status. Please try again later or contact support.'
            ], 500);
        }
    }
}