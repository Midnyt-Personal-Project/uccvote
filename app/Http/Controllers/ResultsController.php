<?php

namespace App\Http\Controllers;

use App\Models\Election_coalition;
use App\Models\Poll;
use App\Models\UserActivity;
use App\Support\OfficialResults;
use App\Support\ResultsArchive;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Official results: closed elections are prepared (archived) as a private
 * draft, reviewed / printed / downloaded by the Electoral Commission, and only
 * appear on the public results page once an admin publishes them.
 */
class ResultsController extends Controller
{
    /* ---------------- Admin ---------------- */

    public function index()
    {
        return view('admin.results.index', [
            'elections' => Election_coalition::withCount('candidates')->orderByDesc('start_date')->get(),
            'pending' => ResultsArchive::pending(),
        ]);
    }

    /** Archive every closed election that has not been prepared yet. */
    public function prepareAll()
    {
        $polls = ResultsArchive::pending();

        if ($polls->isEmpty()) {
            return back()->with('error', 'There are no closed elections waiting to be prepared.');
        }

        ResultsArchive::archive($polls);
        $this->audit('Results prepared', $polls->pluck('title')->implode(', '));

        return redirect()->route('/election-coalition')->with('success', "Official results prepared for {$polls->count()} election(s). Review them, then publish.");
    }

    /** Archive one closed election and open its official results. */
    public function prepare(Poll $poll)
    {
        if ($poll->status !== 'complete') {
            return back()->with('error', 'Close voting before preparing official results.');
        }

        if (! Election_coalition::whereKey($poll->id)->exists()) {
            ResultsArchive::archive(collect([$poll->load('pollSettings')]));
            $this->audit('Results prepared', $poll->title);
        }

        return redirect()->route('results.show', $poll->id)->with('success', 'Official results are ready. Review, print or download them, then publish when approved.');
    }

    public function show(Election_coalition $election)
    {
        return view('results.official', OfficialResults::for($election) + ['mode' => 'screen', 'admin' => true]);
    }

    public function print(Election_coalition $election)
    {
        return view('results.official', OfficialResults::for($election) + ['mode' => 'print', 'admin' => true]);
    }

    public function pdf(Election_coalition $election)
    {
        return $this->pdfResponse($election);
    }

    public function excel(Election_coalition $election)
    {
        $data = OfficialResults::for($election);
        $filename = Str::slug($election->title).'-official-results.xlsx';
        $this->audit('Results downloaded', "{$election->title} (Excel)");

        return response()->streamDownload(function () use ($data) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');

            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Summary');
            foreach ([
                ['UNIVERSITY OF CAPE COAST — ELECTORAL COMMISSION'],
                ['OFFICIAL ELECTION RESULTS'],
                [],
                ['Election', $data['election']->title],
                ['Type', $data['election']->poll_type],
                ['Date', $data['date']],
                ['Voting hours', $data['time']],
                ['Eligible voters', $data['eligible']],
                ['Voters who voted', $data['voters']],
                ['Turnout (%)', $data['turnout']],
                ['Valid votes', $data['votes']],
                ['Skipped', $data['skipped']],
                [],
                ['Portfolio', 'Elected', 'Votes', '%'],
            ] as $line) {
                $writer->addRow(Row::fromValues($line));
            }
            foreach ($data['winners'] as $w) {
                $writer->addRow(Row::fromValues([$w['portfolio'], $w['winner']['name'] ?? '—', $w['winner']['votes'] ?? 0, $w['winner']['pct'] ?? 0]));
            }

            foreach ($data['portfolios'] as $i => $p) {
                $writer->addNewSheetAndMakeItCurrent()->setName(Str::limit(preg_replace('/[\[\]:*?\/\\\\]/', '', ($i + 1).' '.$p['name']), 28, ''));
                $writer->addRow(Row::fromValues([$p['name']]));
                $writer->addRow(Row::fromValues(['Rank', 'Ballot no.', 'Candidate', 'Votes', '%', 'Status']));
                foreach ($p['rows'] as $r) {
                    $writer->addRow(Row::fromValues([$r['rank'] ?? '', $r['number'] ?? '', $r['name'], $r['votes'], $r['pct'], $r['winner'] ? 'ELECTED' : ($r['skip'] ? 'Skipped' : '')]));
                }
                $writer->addRow(Row::fromValues(['', '', 'Total', $p['total']]));
            }

            if ($data['halls']) {
                $writer->addNewSheetAndMakeItCurrent()->setName('Turnout by hall');
                $writer->addRow(Row::fromValues(['Hall', 'Voters']));
                foreach ($data['halls'] as $h) {
                    $writer->addRow(Row::fromValues([$h['name'], $h['voters']]));
                }
            }

            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function publish(Election_coalition $election)
    {
        $election->forceFill(['published_at' => now(), 'published_by' => Auth::id()])->save();
        $this->audit('Results published', $election->title);

        return back()->with('success', "Results for {$election->title} are now on the public results page.");
    }

    public function unpublish(Election_coalition $election)
    {
        $election->forceFill(['published_at' => null, 'published_by' => null])->save();
        $this->audit('Results unpublished', $election->title);

        return back()->with('success', "Results for {$election->title} were removed from the public page.");
    }

    /* ---------------- Public ---------------- */

    public function publicIndex()
    {
        return view('public.results', [
            'elections' => Election_coalition::with('candidates')->whereNotNull('published_at')->orderByDesc('start_date')->get(),
        ]);
    }

    public function publicShow(Election_coalition $election)
    {
        abort_unless($election->isPublished(), 404);

        return view('results.official', OfficialResults::for($election) + ['mode' => request()->boolean('print') ? 'print' : 'screen', 'admin' => false]);
    }

    public function publicPdf(Election_coalition $election)
    {
        abort_unless($election->isPublished(), 404);

        return $this->pdfResponse($election);
    }

    private function pdfResponse(Election_coalition $election)
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return redirect()->route(Auth::check() ? 'results.print' : 'results.public.show', [$election->id] + (Auth::check() ? [] : ['print' => 1]))
                ->with('error', 'PDF export is not installed yet. Use Print → Save as PDF.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('results.official', OfficialResults::for($election, true) + ['mode' => 'pdf', 'admin' => false])
            ->setPaper('a4');

        return $pdf->download(Str::slug($election->title).'-official-results.pdf');
    }

    private function audit(string $action, string $details): void
    {
        if (! $user = Auth::user()) {
            return;
        }

        UserActivity::create(['session_id' => session()->getId(), 'user_id' => $user->id, 'school_id' => $user->school_id, 'action' => $action, 'details' => $details]);
    }
}
