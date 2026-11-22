<?php

namespace App\Http\Controllers;

use App\Jobs\DispatchVoterCredentials;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserActivity;
use App\Support\VoterCredentials;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Voter credentials: issue verification tokens, export voters that have a
 * token (for upload to a bulk SMS platform), or queue SMS/email sending.
 */
class VoterExportController extends Controller
{
    private const COLUMNS = [
        'School ID', 'First Name', 'Last Name', 'Phone (233)', 'Email', 'Hall', 'Programme', 'Type',
        'Username', 'Password', 'Verification Link', 'Link Expires', 'Delivery Status', 'Verified', 'SMS Message',
    ];

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $base = DispatchVoterCredentials::query($filters);

        return view('admin.voters.credentials', [
            'filters' => $filters,
            'halls' => User::where('role', 'voter')->whereNotNull('hall')->distinct()->orderBy('hall')->pluck('hall'),
            'matching' => (clone $base)->count(),
            'withToken' => (clone $base)->whereNotNull('email_verification_token')->where('email_verification_expires_at', '>', now())->count(),
            'withoutPhone' => (clone $base)->where(fn ($q) => $q->whereNull('phone')->orWhere('phone', ''))->count(),
            'sent' => (clone $base)->where('broadcast_status', 'sent')->count(),
            'failed' => (clone $base)->where('broadcast_status', 'failed')->count(),
            'channel' => optional(Setting::first())->notification ?? 'email',
            'xlsxAvailable' => class_exists(XlsxWriter::class),
        ]);
    }

    /** Issue tokens (no sending) for every matching voter that lacks a valid one. */
    public function generate(Request $request)
    {
        $filters = $this->filters($request);
        DispatchVoterCredentials::dispatch($filters, 'sms', false, Auth::id());
        $this->audit('Credentials generated', 'Queued token generation for voters matching '.json_encode($filters));

        return back()->with('success', 'Token generation queued. Refresh in a minute, then download the export.');
    }

    /** Queue SMS or email delivery through the notifications queue. */
    public function send(Request $request)
    {
        $data = $request->validate(['channel' => 'required|in:sms,email']);
        $filters = $this->filters($request) + ['only_pending' => $request->boolean('only_pending', true)];

        DispatchVoterCredentials::dispatch($filters, $data['channel'], true, Auth::id());
        $this->audit('Credentials queued', "Queued {$data['channel']} delivery for voters matching ".json_encode($filters));

        return back()->with('success', 'Sending has been queued. Progress shows live on the verification page.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $format = $request->query('format') === 'xlsx' && class_exists(XlsxWriter::class) ? 'xlsx' : 'csv';

        $query = DispatchVoterCredentials::query($filters)
            ->whereNotNull('email_verification_token')
            ->when(! $request->boolean('include_expired'), fn ($q) => $q->where('email_verification_expires_at', '>', now()))
            ->orderBy('hall')
            ->orderBy('school_id');

        $this->audit('Credentials exported', "Downloaded voter credentials ({$format}) for ".json_encode($filters));

        $filename = 'ucc-voter-credentials-'.now()->format('Ymd-His').'.'.$format;

        return $format === 'xlsx'
            ? $this->streamXlsx($query, $filename)
            : $this->streamCsv($query, $filename);
    }

    private function streamCsv($query, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names correctly
            fputcsv($out, self::COLUMNS);

            $query->chunkById(1000, function ($voters) use ($out) {
                foreach ($voters as $voter) {
                    fputcsv($out, array_map([$this, 'csvSafe'], $this->row($voter)));
                }
                flush();
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function streamXlsx($query, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($query) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues(self::COLUMNS));

            $query->chunkById(1000, function ($voters) use ($writer) {
                foreach ($voters as $voter) {
                    $writer->addRow(Row::fromValues($this->row($voter)));
                }
            });

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function row(User $voter): array
    {
        return [
            $voter->school_id,
            $voter->firstName,
            $voter->lastName,
            $voter->smsPhone() ?? (string) $voter->phone,
            $voter->email,
            $voter->hall,
            $voter->programme(),
            $voter->type,
            $voter->school_id,
            $voter->evotepassword,
            $voter->verificationUrl(),
            optional($voter->email_verification_expires_at)->toDateTimeString(),
            $voter->broadcast_status,
            in_array($voter->action, ['verified', 'voted'], true) ? 'yes' : 'no',
            VoterCredentials::smsMessage($voter),
        ];
    }

    /** Stop spreadsheet formula injection from names/emails that start with = + - @. */
    private function csvSafe($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'hall' => 'nullable|string|max:100',
            'type' => 'nullable|in:student,staff',
            'status' => 'nullable|in:unverified,verified,voted,all',
        ]);

        return [
            'hall' => $data['hall'] ?? null,
            'type' => $data['type'] ?? null,
            'status' => $data['status'] ?? 'unverified',
        ];
    }

    private function audit(string $action, string $details): void
    {
        $user = Auth::user();

        UserActivity::create([
            'session_id' => session()->getId(),
            'user_id' => $user->id,
            'school_id' => $user->school_id,
            'action' => $action,
            'details' => $details,
        ]);
    }
}
