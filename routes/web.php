<?php

use Illuminate\Support\Facades\{Artisan, Route, Schedule, Storage};

use App\Models\documents;
use App\Http\Controllers\{ActivityController, BulkImportController, ContestAdminController, ContestController, DashboardController, DatabaseController, ElectionController, EmailController, GoogleAuthController, IpAddressController, LoginController, ManageMemberController, NominationController, PollController, PortfoliosController, PublicRoomController, ResultsController, SettingController, StrongroomController, TicketController, UpdateProfileController, UserController, VerifyVoters, VoterExportController, VoterImportController, VotersController, VotersRegisterController};

Schedule::command('app:publish-poll')->everyMinute()->withoutOverlapping();

/*
| Roles: admin, moderator, super_moderator, verification_officer (staff) and voter.
*/
$observers = 'role:admin,moderator,super_moderator,verification_officer';
$verifiers = 'role:admin,moderator,verification_officer';

Route::view('/guarantor-confirmation', 'public.guarantor')->name('/guarantor-confirmation');
Route::view('/voter-login', 'voter.login')->name('/student');
Route::get('/results', [ResultsController::class, 'publicIndex'])->name('results');
Route::get('/results/{election}', [ResultsController::class, 'publicShow'])->whereNumber('election')->name('results.public.show');
Route::get('/results/{election}/pdf', [ResultsController::class, 'publicPdf'])->whereNumber('election')->name('results.public.pdf');
// Public room: observers sign in here and land on the big-screen live view.
Route::get('/public-room', [PublicRoomController::class, 'login'])->name('/public-room');

/*
| Nominations (voucher holders log in with the "ticket" guard)
*/
Route::get('/normination-landing-page', [NominationController::class, 'nominationLandingPage'])->name('/normination-landing-page');
Route::get('/normination-', [NominationController::class, 'nominationPrintPage'])->name('/normination-');
Route::post('/normination', [NominationController::class, 'save'])->name('nominee.store');
Route::post('/nomination-print', [TicketController::class, 'NorminationForm_Print'])->middleware('throttle:login')->name('nomination.print');
Route::post('/nomination-login', [TicketController::class, 'NorminationLogin'])->middleware('throttle:login')->name('nomination.login');
Route::post('/nomination/documents/{user}', [NominationController::class, 'storeDocuments'])->name('nomination.documents.store');
Route::get('/nomination-forms', [NominationController::class, 'index'])->name('nomination.forms');
Route::get('/documents-uploads', [NominationController::class, 'Documents'])->name('nomination.documents');
Route::get('/search-nominee-user', [NominationController::class, 'searchNominee'])->middleware('throttle:lookup')->name('search-nominee-user');
Route::get('/people/lookup', [NominationController::class, 'lookupPerson'])->middleware('throttle:lookup')->name('people.lookup');
Route::post('/nomination/status', [NominationController::class, 'checkStatus'])->middleware('throttle:login');
Route::get('/guarantor/confirm/{token}', [NominationController::class, 'confirmGuarantor'])->name('guarantor.confirm');
Route::get('/guarantor/decline/{token}', [NominationController::class, 'declineGuarantor'])->name('guarantor.decline');

Route::middleware(['restrict.ip'])->group(function () use ($observers, $verifiers) {
    Route::view('/', 'public.landing')->name('/');
    Route::view('/admin', 'public.staff-login')->name('/admin');
    Route::view('/login', 'voter.login')->name('/login');
    Route::view('/candidate-login', 'candidate.login')->name('/candidate');
    Route::view('/google-verification', 'voter.verify')->name('/google-verification');
    Route::view('/feedback', 'voter.feedback')->name('feedback');
    Route::get('verify-voter/{token}', [EmailController::class, 'verifyVoter'])->middleware('throttle:lookup')->name('verify.voter');
    Route::get('/elections/open', [ElectionController::class, 'openPublic'])->middleware('throttle:60,1')->name('elections.open');
    Route::get('/voters-register', [VotersRegisterController::class, 'index'])->middleware('throttle:lookup')->name('/voters/register');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('google.login');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);

    Route::middleware('throttle:login')->group(function () {
        Route::post('/login', [LoginController::class, 'login'])->name('login');
        Route::post('/login/candidate', [LoginController::class, 'loginCandidate'])->name('loginCandidate');
        Route::post('/login/Voter', [LoginController::class, 'loginVoter'])->name('loginVoter');
    });

    // Candidates ("candidates" guard)
    Route::middleware('auth:candidates')->group(function () {
        Route::get('/camp', [StrongroomController::class, 'camp'])->name('/camp');
        Route::get('/update/candidate/profile', [UpdateProfileController::class, 'candidate'])->name('/update-candidate-profile');
        Route::post('/profile/candidate/update', [UpdateProfileController::class, 'updateCandidate'])->name('profile.candidate.update');
    });

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware(['auth'])->group(function () use ($observers, $verifiers) {

        // Voters
        Route::middleware('role:voter')->group(function () {
            Route::get('/display/voting-card', [VotersController::class, 'displayCards'])->name('/display/voting-card');
            Route::get('/vote/{poll}', [VotersController::class, 'ballot'])->whereNumber('poll')->name('ballot.show');
            Route::get('/voter/{poll_type}', [VotersController::class, 'voterPage'])->name('/voter');
            Route::post('/submit-vote', [VotersController::class, 'submitVote'])->middleware('throttle:ballot')->name('submit.vote');
            Route::get('/check-vote-status/{pollId}', [VotersController::class, 'checkUserVoteStatus'])->whereNumber('pollId');
        });

        // All staff
        Route::middleware($observers)->group(function () {
            Route::get('/update/profile', [UpdateProfileController::class, 'index'])->name('/update-profile');
            Route::post('/profile/update', [UpdateProfileController::class, 'update'])->name('profile.update');
            Route::get('/public-room/live', [PublicRoomController::class, 'show'])->name('room.show');
            Route::get('/public-room/live/stats', [PublicRoomController::class, 'stats'])->name('room.stats');
            Route::get('/elections/live', [ElectionController::class, 'live'])->name('elections.live');
            Route::get('/elections/live/stats', [ElectionController::class, 'liveStats'])->name('elections.live.stats');
            // Old strong-room and results pages now open the public room.
            foreach (['/strong-room', '/super-strongroom', '/public-room-page', '/staff-strongroom', '/overview', '/analysis', '/result', '/admin-result', '/public-view'] as $old) {
                Route::redirect($old, '/public-room/live');
            }
        });

        // Verification desks
        Route::middleware($verifiers)->group(function () {
            Route::get('/verification', [VerifyVoters::class, 'GetVoters'])->name('/verification');
            Route::put('/portal-verification', [VerifyVoters::class, 'verify'])->name('voter.verify');
            Route::put('/update-voter', [VerifyVoters::class, 'update'])->name('voter.update');
            Route::get('/update-email', [UpdateProfileController::class, 'UpdateEmailView'])->name('/update-email');
            Route::put('/students/{id}/update-email', [UpdateProfileController::class, 'updateEmail'])->name('students.update-email');
        });

        // Admins and moderators
        Route::middleware('role:admin,moderator')->group(function () {
            Route::get('/advance-settings', [SettingController::class, 'index'])->name('/advance-settings');
            Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/start-election', [PollController::class, 'StartElection'])->name('settings.start-election');
            Route::post('/end-election', [PollController::class, 'StopElection'])->name('settings.end-election');
        });

        // Nominations, start to finish (vouchers, review, vetting, ballot number).
        // Admins handle every election, super moderators general elections and
        // moderators their own hall's elections: each action checks this with
        // App\Support\NominationAccess.
        Route::middleware('role:admin,super_moderator,moderator')->group(function () {
            Route::get('/nomination-management', [TicketController::class, 'ManageNorminees'])->name('nomination-management');

            // Vouchers
            Route::get('/generate-voucher', [TicketController::class, 'index'])->name('/generate-voucher');
            Route::post('/vouchers', [TicketController::class, 'store'])->name('vouchers.store');
            Route::get('/admin/tickets', [TicketController::class, 'vouchers'])->name('admin.tickets');
            Route::delete('/admin/tickets/{ticket}', [TicketController::class, 'destroy'])->name('admin.tickets.destroy');
            Route::get('/admin/tickets/{ticket}', [TicketController::class, 'show'])->name('admin.tickets.show');
            Route::get('/admin/tickets/{ticket}/print', [TicketController::class, 'printVoucher'])->name('tickets.print');
            Route::post('/admin/tickets/{ticket}/extend', [TicketController::class, 'extend'])->name('tickets.extend');
            Route::post('/nominations/resend-guarantor-emails', [NominationController::class, 'resendGuarantorEmails'])->name('nominations.resend-guarantors');

            // Vetting
            Route::patch('/nominees/{nominee}/update-portfolio', [NominationController::class, 'updatePortfolio'])->name('nominees.updatePortfolio');
            Route::post('/nominees/{nominee}/promote', [NominationController::class, 'promote'])->name('nominees.promote');
            Route::delete('/nominees/{nominee}', [NominationController::class, 'disqualify'])->name('nominees.disqualify');
            Route::post('/nominees/{nominee}', [NominationController::class, 'requalify'])->name('nominees.requalify');
            Route::patch('/documents/{document}/verify', [NominationController::class, 'verify'])->name('documents.verify');
            Route::delete('/documents/{document}/reject', [NominationController::class, 'reject'])->name('documents.reject');

            Route::post('/nominees/{nominee}/make-candidate', [NominationController::class, 'makeCandidate'])->name('nominees.make-candidate');
            Route::post('/candidates/{candidate}/photo', [NominationController::class, 'candidatePhoto'])->name('candidates.photo');
            Route::get('/nominees/{nominee}', [NominationController::class, 'show'])->name('nominees.show');
            Route::get('/nominees/{nominee}/voucher.pdf', [NominationController::class, 'voucherPdf'])->name('nominees.voucher.pdf');
            Route::get('/secure-document/{document}', function (documents $document) {
                \App\Support\NominationAccess::authorizeNominee(auth()->user(), $document->nominee()->firstOrFail());
                $disk = Storage::disk('public');
                abort_unless($disk->exists($document->path), 404);
                $mime = $disk->mimeType($document->path);
                $headers = ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff'];

                return str_starts_with($mime, 'image/')
                    ? response($disk->get($document->path), 200, $headers)
                    : $disk->download($document->path, basename($document->path), $headers);
            })->name('secure.document');
        });

        // Administrators only
        Route::middleware('role:admin')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('/dashboard');

            Route::post('/clear-cache', function () {
                Artisan::call('optimize:clear');
                Artisan::call('view:cache');
                Artisan::call('storage:link');

                return back()->with('success', 'Caches cleared and views rebuilt.');
            })->name('admin.clear-cache');

            // Elections: create → build ballot → open
            Route::get('/elections', [ElectionController::class, 'index'])->name('elections.index');
            Route::get('/elections/create', [ElectionController::class, 'create'])->name('elections.create');
            Route::post('/elections', [ElectionController::class, 'store'])->name('elections.store');
            Route::get('/elections/{poll}', [ElectionController::class, 'show'])->whereNumber('poll')->name('elections.show');
            Route::get('/elections/{poll}/edit', [ElectionController::class, 'edit'])->name('elections.edit');
            Route::put('/elections/{poll}', [ElectionController::class, 'update'])->name('elections.update');
            Route::delete('/elections/{poll}', [ElectionController::class, 'destroy'])->name('elections.destroy');
            Route::post('/elections/{poll}/status', [ElectionController::class, 'updateStatus'])->name('elections.status');
            Route::post('/elections/{poll}/portfolios', [ElectionController::class, 'addPortfolio'])->name('elections.portfolios.add');
            Route::delete('/elections/{poll}/portfolios/{portfolio}', [ElectionController::class, 'removePortfolio'])->name('elections.portfolios.remove');
            Route::post('/elections/{poll}/candidates', [ElectionController::class, 'storeCandidate'])->name('elections.candidates.store');
            Route::delete('/elections/{poll}/candidates/{candidate}', [ElectionController::class, 'destroyCandidate'])->name('elections.candidates.destroy');
            Route::post('/elections/portfolios/{portfolio}', [ElectionController::class, 'updatePortfolioRules'])->name('elections.portfolio-rules');
            Route::redirect('/create-poll', '/elections');

            // Portfolios
            Route::get('/portfolios', [PortfoliosController::class, 'index'])->name('portfolios.index');
            Route::post('/portfolios', [PortfoliosController::class, 'create'])->name('portfolios.create');
            Route::put('/portfolios/{id}', [PortfoliosController::class, 'update'])->name('portfolios.update');
            Route::delete('/portfolios/{id}', [PortfoliosController::class, 'destroy'])->name('portfolios.destroy');

            // Voters
            Route::get('/voters/credentials', [VoterExportController::class, 'index'])->name('voters.credentials');
            Route::post('/voters/credentials/generate', [VoterExportController::class, 'generate'])->name('voters.credentials.generate');
            Route::get('/voters/credentials/export', [VoterExportController::class, 'export'])->name('voters.credentials.export');
            Route::post('/voters/credentials/send', [VoterExportController::class, 'send'])->name('voters.credentials.send');
            Route::redirect('/automatic-verification', '/voters/credentials');

            // Bulk import (voters & users unified)
            Route::get('/bulk-import', [BulkImportController::class, 'index'])->name('bulk-import.index');
            Route::post('/bulk-import/preview', [BulkImportController::class, 'preview'])->name('bulk-import.preview');
            Route::post('/bulk-import/confirm', [BulkImportController::class, 'store'])->name('bulk-import.store');
            // Redirect old voter upload URLs to bulk import
            Route::redirect('/voters/upload', '/bulk-import');
            Route::post('/voters/upload', function () { return redirect('/bulk-import'); });
            Route::post('/voters/upload/confirm', function () { return redirect('/bulk-import'); });
            Route::get('/database', [DatabaseController::class, 'index'])->name('database');
            Route::post('/fetch-student-data', [DatabaseController::class, 'fetchStudents'])->name('fetchStudents');
            Route::post('/fetch-staff-data', [DatabaseController::class, 'fetchStaff'])->name('fetchStaff');
            Route::get('/database/sync-status', [DatabaseController::class, 'syncStatus'])->name('database.sync-status');
            Route::post('/import', [VerifyVoters::class, 'import'])->middleware('throttle:lookup')->name('import');
            Route::post('/importStaff', [VerifyVoters::class, 'importStaff'])->middleware('throttle:lookup')->name('importStaff');

            // Official results: prepare (private draft) → review / print / download → publish
            Route::get('/election-coalition', [ResultsController::class, 'index'])->name('/election-coalition');
            Route::post('/settings/consolidate-votes', [ResultsController::class, 'prepareAll'])->name('settings.consolidate-votes');
            Route::post('/results/prepare/{poll}', [ResultsController::class, 'prepare'])->name('results.prepare');
            Route::get('/admin/results/{election}', [ResultsController::class, 'show'])->name('results.show');
            Route::get('/admin/results/{election}/print', [ResultsController::class, 'print'])->name('results.print');
            Route::get('/admin/results/{election}/pdf', [ResultsController::class, 'pdf'])->name('results.pdf');
            Route::get('/admin/results/{election}/excel', [ResultsController::class, 'excel'])->name('results.excel');
            Route::post('/admin/results/{election}/publish', [ResultsController::class, 'publish'])->name('results.publish');
            Route::delete('/admin/results/{election}/publish', [ResultsController::class, 'unpublish'])->name('results.unpublish');

            // Network access
            Route::get('/ipblocker', [IpAddressController::class, 'index'])->name('/ipblocker');
            Route::post('/ip-addresses', [IpAddressController::class, 'store'])->name('ip-addresses.store');
            Route::put('/ip-addresses/{ipAddress}', [IpAddressController::class, 'update'])->name('ip-addresses.update');
            Route::delete('/ip-addresses/{ipAddress}', [IpAddressController::class, 'destroy'])->name('ip-addresses.destroy');
            Route::put('/ip-addresses/{ipAddress}/toggle', [IpAddressController::class, 'toggleActive'])->name('ip-addresses.toggle');

            // Staff accounts
            Route::get('/manageMembers', [ManageMemberController::class, 'manageMembers'])->name('/manage-members');
            Route::get('/staff/lookup', [ManageMemberController::class, 'lookup'])->name('staff.lookup');
            Route::post('/staff', [ManageMemberController::class, 'store'])->name('staff.store');
            Route::put('/staff/{id}', [ManageMemberController::class, 'update'])->name('staff.update');
            Route::post('/staff/{id}/reset-password', [ManageMemberController::class, 'resetPassword'])->name('staff.reset');
            Route::delete('/staff/{id}', [ManageMemberController::class, 'destroy'])->name('staff.destroy');

            // Users (single creation only - bulk import via bulk-import)
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');

            // Activity log
            Route::get('/details', [ActivityController::class, 'index'])->name('/details');
            Route::redirect('/log', '/details?tab=sessions')->name('/log');

            // Paid voting contests
            Route::prefix('/manage/contests')->name('contests.admin.')->controller(ContestAdminController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('/{contest:id}', 'show')->name('show');
                Route::put('/{contest:id}', 'update')->name('update');
                Route::delete('/{contest:id}', 'destroy')->name('destroy');
                Route::post('/{contest:id}/nominees', 'storeNominee')->name('nominees.store');
                Route::put('/{contest:id}/nominees/{nominee}', 'updateNominee')->name('nominees.update');
                Route::delete('/{contest:id}/nominees/{nominee}', 'destroyNominee')->name('nominees.destroy');
                Route::post('/{contest:id}/payments/{payment}/recheck', 'recheck')->name('payments.recheck');
            });
        });
    });
});

/*
| Paid voting contests (public). The webhook and USSD endpoints are called by
| Paystack and the USSD gateway, so they sit outside the IP restriction and CSRF.
*/
Route::get('/vote-contests', [ContestController::class, 'index'])->name('contests.index');
Route::get('/vote-contests/payment/callback', [ContestController::class, 'callback'])->name('contests.callback');
Route::get('/vote-contests/{contest}', [ContestController::class, 'show'])->name('contests.show');
Route::get('/vote-contests/{contest}/tally', [ContestController::class, 'tally'])->middleware('throttle:60,1')->name('contests.tally');
Route::post('/vote-contests/{contest}/pay', [ContestController::class, 'pay'])->middleware('throttle:10,1')->name('contests.pay');
// Paystack webhook and the USSD gateway live in routes/api.php (under /api).
