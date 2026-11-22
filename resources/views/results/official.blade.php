{{--
    Official results document. One layout for screen, print and PDF (dompdf):
      - summary page (turnout, winners, turnout by hall)
      - one page per portfolio with a bar chart and table
      - after every page, an official certification sheet with 20 signature lines
    Plain table-based CSS so dompdf and browsers print it the same way.
--}}
@php
    $pdf = $mode === 'pdf';
    $e = $election;
    $maxHall = max(1, collect($halls)->max('voters') ?? 1);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Results · {{ $e->title }}</title>
    @unless ($pdf)
        <link rel="icon" href="{{ asset('images/logo60.jpg') }}" type="image/jpeg">
        @vite(['resources/css/app.css'])
    @endunless
    <style>
        @page { size: A4; margin: 16mm 14mm 18mm; }
        .doc { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; color: #111827; font-size: 11px; line-height: 1.45; }
        .doc .sheet { position: relative; background: #fff; }
        .doc .page-break { page-break-after: always; }
        .doc .watermark { position: fixed; top: 32%; left: 22%; width: 56%; opacity: .07; z-index: 0; }
        .doc .content { position: relative; z-index: 1; }
        .doc .head { border-bottom: 3px solid #F5B800; padding-bottom: 8px; margin-bottom: 14px; }
        .doc .head td { vertical-align: middle; }
        .doc .uni { font-size: 15px; font-weight: bold; color: #00205B; letter-spacing: .5px; }
        .doc .sub { font-size: 11px; color: #C8102E; font-weight: bold; letter-spacing: 1px; }
        .doc .stripe { height: 4px; background: #00205B; margin-bottom: 12px; }
        .doc h1 { font-size: 20px; color: #00205B; margin: 4px 0; }
        .doc h2 { font-size: 16px; color: #00205B; margin: 0 0 6px; }
        .doc h3 { font-size: 12px; color: #374151; margin: 14px 0 6px; text-transform: uppercase; letter-spacing: .6px; }
        .doc table { width: 100%; border-collapse: collapse; }
        .doc .grid td { border: 1px solid #d1d5db; padding: 6px 8px; }
        .doc .grid th { background: #00205B; color: #fff; padding: 6px 8px; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: .4px; }
        .doc .kpi td { width: 25%; border: 1px solid #e5e7eb; padding: 8px; text-align: center; }
        .doc .kpi .n { font-size: 18px; font-weight: bold; color: #00205B; }
        .doc .kpi .l { font-size: 9px; text-transform: uppercase; color: #6b7280; }
        .doc .bar { height: 14px; background: #e5e7eb; }
        .doc .bar div { height: 14px; background: #00205B; }
        .doc .bar .win { background: #F5B800; }
        .doc .bar .skip { background: #9ca3af; }
        .doc .elected { color: #047857; font-weight: bold; }
        .doc .muted { color: #6b7280; }
        .doc .photo { width: 34px; height: 34px; object-fit: cover; border-radius: 4px; }
        .doc .foot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8px; color: #6b7280; text-align: center; }
        .doc .sign td { border-bottom: 1px solid #9ca3af; height: 24px; padding: 0 6px; vertical-align: bottom; }
        .doc .sign th { text-align: left; font-size: 9px; text-transform: uppercase; color: #374151; border-bottom: 2px solid #00205B; padding: 4px 6px; }
        .doc .stamp { border: 1px dashed #9ca3af; height: 70px; width: 160px; text-align: center; vertical-align: middle; color: #9ca3af; }
        @media screen {
            .doc .sheet { max-width: 210mm; margin: 0 auto 24px; padding: 18mm 14mm; box-shadow: 0 1px 6px rgba(0,0,0,.12); border-radius: 8px; overflow: hidden; }
            .doc .watermark { position: absolute; }
            .doc .foot { position: static; margin-top: 18px; }
        }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
    </style>
</head>
<body style="{{ $pdf ? '' : 'background:#eef1f6;' }}">

@unless ($pdf)
    {{-- Toolbar (screen only) --}}
    <div class="no-print sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-2 px-4 py-3">
            <a href="{{ $admin ? route('/election-coalition') : route('results') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-ucc-navy hover:bg-slate-50">← Back</a>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-ucc-navy">{{ $e->title }}</p>
                @if ($admin)<p class="text-xs {{ $e->isPublished() ? 'text-green-700' : 'text-amber-700' }}">{{ $e->isPublished() ? 'Published '.$e->published_at->diffForHumans() : 'Draft: not visible to the public' }}</p>@endif
            </div>
            <button type="button" onclick="window.print()" class="rounded-lg bg-ucc-navy px-3 py-2 text-sm font-semibold text-white">Print</button>
            <a href="{{ $admin ? route('results.pdf', $e->id) : route('results.public.pdf', $e->id) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-ucc-navy hover:bg-slate-50">PDF</a>
            @if ($admin)
                <a href="{{ route('results.excel', $e->id) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-ucc-navy hover:bg-slate-50">Excel</a>
                @if ($e->isPublished())
                    <form method="POST" action="{{ route('results.unpublish', $e->id) }}" onsubmit="return confirm('Remove these results from the public page?')">@csrf @method('DELETE')<button class="rounded-lg px-3 py-2 text-sm font-semibold text-ucc-red hover:bg-red-50">Unpublish</button></form>
                @else
                    <form method="POST" action="{{ route('results.publish', $e->id) }}" onsubmit="return confirm('Publish these official results to the public results page?')">@csrf<button class="rounded-lg bg-ucc-gold px-3 py-2 text-sm font-bold text-ucc-navy">Publish to public</button></form>
                @endif
            @endif
        </div>
        @if (session('success') || session('error'))
            <p class="mx-auto max-w-5xl px-4 pb-3 text-sm {{ session('error') ? 'text-ucc-red' : 'text-green-700' }}">{{ session('error') ?: session('success') }}</p>
        @endif
    </div>
    <div style="height:20px"></div>
@endunless

<div class="doc">
    @php
        $sheets = array_merge([['kind' => 'summary']], array_map(fn ($p) => ['kind' => 'portfolio', 'p' => $p], $portfolios));
    @endphp

    @foreach ($sheets as $i => $s)
        {{-- ================= Results page ================= --}}
        <div class="sheet page-break">
            @if ($crest)<img class="watermark" src="{{ $crest }}" alt="">@endif
            <div class="content">
                <table class="head"><tr>
                    <td style="width:62px">@if ($crest)<img src="{{ $crest }}" alt="UCC crest" style="width:54px;height:54px">@endif</td>
                    <td>
                        <div class="uni">UNIVERSITY OF CAPE COAST</div>
                        <div class="sub">ELECTORAL COMMISSION · OFFICIAL ELECTION RESULTS</div>
                    </td>
                    <td style="text-align:right" class="muted">{{ $e->poll_type }}<br>{{ $date }}</td>
                </tr></table>

                @if ($s['kind'] === 'summary')
                    <h1>{{ $e->title }}</h1>
                    <p class="muted">Voting held on {{ $date }}, {{ $time }}.</p>

                    <table class="kpi" style="margin:12px 0"><tr>
                        <td><div class="n">{{ number_format($eligible) }}</div><div class="l">Eligible voters</div></td>
                        <td><div class="n">{{ number_format($voters) }}</div><div class="l">Voted</div></td>
                        <td><div class="n">{{ $turnout }}%</div><div class="l">Turnout</div></td>
                        <td><div class="n">{{ number_format($skipped) }}</div><div class="l">Portfolio skips</div></td>
                    </tr></table>

                    <h3>Turnout</h3>
                    <div class="bar"><div style="width:{{ min(100, $turnout) }}%"></div></div>

                    <h3>Elected</h3>
                    <table class="grid">
                        <tr><th>Portfolio</th><th>Elected candidate</th><th style="width:70px">Votes</th><th style="width:60px">%</th></tr>
                        @foreach ($winners as $w)
                            <tr>
                                <td>{{ $w['portfolio'] }}</td>
                                <td class="elected">{{ $w['winner']['name'] ?? 'No winner' }}@if(! empty($w['winner']['number'])) <span class="muted">(#{{ $w['winner']['number'] }})</span>@endif</td>
                                <td>{{ number_format($w['winner']['votes'] ?? 0) }}</td>
                                <td>{{ $w['winner']['pct'] ?? 0 }}%</td>
                            </tr>
                        @endforeach
                    </table>

                    @if ($halls)
                        <h3>Voters by hall</h3>
                        <table>
                            @foreach ($halls as $h)
                                <tr>
                                    <td style="width:30%;padding:3px 0">{{ $h['name'] }}</td>
                                    <td style="padding:3px 6px"><div class="bar"><div style="width:{{ round($h['voters'] / $maxHall * 100) }}%"></div></div></td>
                                    <td style="width:50px;text-align:right">{{ number_format($h['voters']) }}</td>
                                </tr>
                            @endforeach
                        </table>
                    @endif
                @else
                    @php $p = $s['p']; $max = max(1, collect($p['rows'])->max('votes')); @endphp
                    <p class="muted" style="margin:0">{{ $e->title }}</p>
                    <h1>{{ $p['name'] }}</h1>

                    <table class="kpi" style="margin:10px 0"><tr>
                        <td><div class="n">{{ number_format($p['total']) }}</div><div class="l">Ballots for this portfolio</div></td>
                        <td><div class="n">{{ number_format($p['valid']) }}</div><div class="l">Votes for candidates</div></td>
                        <td><div class="n">{{ number_format($p['skipped']) }}</div><div class="l">Skipped</div></td>
                        <td><div class="n">{{ count($p['rows']) - ($p['skipped'] || collect($p['rows'])->contains('skip', true) ? 1 : 0) }}</div><div class="l">Candidates</div></td>
                    </tr></table>

                    <h3>Votes chart</h3>
                    <table>
                        @foreach ($p['rows'] as $r)
                            <tr>
                                <td style="width:32%;padding:4px 0">{{ $r['skip'] ? 'Skipped' : '#'.$r['number'].' '.$r['name'] }}</td>
                                <td style="padding:4px 6px"><div class="bar"><div class="{{ $r['winner'] ? 'win' : ($r['skip'] ? 'skip' : '') }}" style="width:{{ round($r['votes'] / $max * 100) }}%"></div></div></td>
                                <td style="width:80px;text-align:right">{{ number_format($r['votes']) }} ({{ $r['pct'] }}%)</td>
                            </tr>
                        @endforeach
                    </table>

                    <h3>Results</h3>
                    <table class="grid">
                        <tr><th style="width:40px">Rank</th><th style="width:44px"></th><th>Candidate</th><th style="width:60px">Ballot</th><th style="width:70px">Votes</th><th style="width:55px">%</th><th style="width:70px">Status</th></tr>
                        @foreach ($p['rows'] as $r)
                            <tr>
                                <td>{{ $r['rank'] ?? '—' }}</td>
                                <td>@if ($r['photo'])<img class="photo" src="{{ $r['photo'] }}" alt="">@endif</td>
                                <td>{{ $r['name'] }}</td>
                                <td>{{ $r['number'] ? '#'.$r['number'] : '—' }}</td>
                                <td>{{ number_format($r['votes']) }}</td>
                                <td>{{ $r['pct'] }}%</td>
                                <td class="{{ $r['winner'] ? 'elected' : 'muted' }}">{{ $r['winner'] ? 'ELECTED' : ($r['skip'] ? 'Skipped' : '') }}</td>
                            </tr>
                        @endforeach
                        <tr><td colspan="4" style="text-align:right;font-weight:bold">Total</td><td style="font-weight:bold">{{ number_format($p['total']) }}</td><td colspan="2"></td></tr>
                    </table>
                @endif

                <div class="foot">Official results · {{ $e->title }} · Page {{ $i * 2 + 1 }} · Generated {{ $generated }}</div>
            </div>
        </div>

        {{-- ================= Certification sheet (back of the page) ================= --}}
        <div class="sheet {{ $loop->last ? '' : 'page-break' }}">
            @if ($crest)<img class="watermark" src="{{ $crest }}" alt="">@endif
            <div class="content">
                <table class="head"><tr>
                    <td style="width:62px">@if ($crest)<img src="{{ $crest }}" alt="" style="width:54px;height:54px">@endif</td>
                    <td><div class="uni">UNIVERSITY OF CAPE COAST</div><div class="sub">CERTIFICATION OF RESULTS</div></td>
                </tr></table>
                <h2>{{ $s['kind'] === 'summary' ? 'Summary of '.$e->title : $s['p']['name'] }}</h2>
                <p class="muted">We, the undersigned officials, certify that the results on the reverse of this sheet are a true record of the {{ $e->title }} held on {{ $date }}.</p>

                <table class="sign" style="margin-top:10px">
                    <tr><th style="width:28px">No.</th><th>Full name</th><th style="width:24%">Position / role</th><th style="width:22%">Signature</th><th style="width:15%">Date</th></tr>
                    @for ($n = 1; $n <= 20; $n++)
                        <tr><td>{{ $n }}.</td><td></td><td></td><td></td><td></td></tr>
                    @endfor
                </table>

                <table style="margin-top:18px"><tr>
                    <td style="vertical-align:bottom">
                        <p style="margin:0 0 26px">______________________________________</p>
                        <p style="margin:0;font-weight:bold">Electoral Commissioner (Head)</p>
                        <p class="muted" style="margin:0">Name, signature &amp; date</p>
                    </td>
                    <td class="stamp">Official stamp</td>
                </tr></table>

                <div class="foot">Official results · {{ $e->title }} · Page {{ $i * 2 + 2 }} · Certification</div>
            </div>
        </div>
    @endforeach
</div>

@if ($mode === 'print')
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
</body>
</html>
