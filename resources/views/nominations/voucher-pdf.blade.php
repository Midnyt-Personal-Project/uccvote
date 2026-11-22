<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Nomination Voucher · {{ $nominee->full_name }}</title>
    <style>
        @page { margin: 30px 36px; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 11px; color: #1f2937; }
        table { border-collapse: collapse; width: 100%; }
        .head { background: #00205B; color: #ffffff; padding: 16px 20px; }
        .head td { vertical-align: middle; }
        .gold { height: 5px; background: #F5B800; }
        h1 { margin: 18px 0 2px; font-size: 19px; letter-spacing: .12em; color: #00205B; }
        h2 { margin: 18px 0 6px; font-size: 12px; letter-spacing: .08em; color: #00205B; text-transform: uppercase; }
        .muted { color: #6b7280; }
        .box { border: 1px solid #d7dce5; border-radius: 8px; padding: 12px 14px; }
        .cream { background: #FFF8E6; border: 1px solid #F5B800; }
        .row td { padding: 5px 0; border-bottom: 1px solid #eef1f6; vertical-align: top; }
        .row td:first-child { width: 34%; color: #6b7280; }
        .strong { font-weight: bold; color: #00205B; }
        .ballot { text-align: center; padding: 14px; }
        .ballot .n { font-size: 40px; font-weight: bold; color: #00205B; line-height: 1; }
        .ballot .l { font-size: 10px; letter-spacing: .18em; color: #6b7280; text-transform: uppercase; }
        .sign { border-bottom: 1px solid #1f2937; height: 26px; }
        .thumb { width: 74px; height: 74px; border: 1px solid #d7dce5; border-radius: 6px; object-fit: cover; }
        ol { margin: 6px 0 0 18px; padding: 0; }
        li { margin-bottom: 4px; }
        .foot { margin-top: 16px; font-size: 9px; color: #6b7280; text-align: center; }
    </style>
</head>
@php
    $logoPath = public_path('images/logo60.jpg');
    $logo = is_file($logoPath) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($logoPath)) : null;
    $issued = $voucher?->created_at ?? $nominee->created_at;
@endphp
<body>
    <table class="head">
        <tr>
            <td style="width:64px;">
                @if ($logo)<img src="{{ $logo }}" alt="" style="width:48px;height:48px;border-radius:24px;">@endif
            </td>
            <td>
                <div style="font-size:15px;font-weight:bold;letter-spacing:.06em;">UNIVERSITY OF CAPE COAST</div>
                <div style="font-size:10px;color:#F5B800;letter-spacing:.16em;">ELECTORAL COMMISSION · E-VOTE</div>
            </td>
            <td style="text-align:right;font-size:10px;">
                <div>{{ $poll->title }}</div>
                <div style="color:#F5B800;">{{ $poll->poll_type }}</div>
            </td>
        </tr>
    </table>
    <div class="gold"></div>

    <h1>NOMINATION VOUCHER</h1>
    <p class="muted" style="margin:0 0 14px;">Official record that this nomination was accepted onto the ballot.</p>

    <table>
        <tr>
            <td style="width:62%;padding-right:14px;vertical-align:top;">
                <div class="box">
                    <table>
                        <tr class="row"><td>Candidate</td><td class="strong" style="font-size:12px;">{{ $nominee->full_name }}</td></tr>
                        <tr class="row"><td>Index number</td><td class="strong">{{ $candidate->school_id }}</td></tr>
                        <tr class="row"><td>Portfolio</td><td class="strong">{{ $portfolio?->name ?? $nominee->position }}</td></tr>
                        <tr class="row"><td>Election</td><td>{{ $poll->title }}</td></tr>
                        <tr class="row"><td>Hall</td><td>{{ $nominee->hall ?: '—' }}</td></tr>
                        <tr class="row"><td>Programme</td><td>{{ $nominee->program ?: '—' }}</td></tr>
                        <tr class="row"><td>CGPA</td><td>{{ $nominee->nominee_cgpa ?: '—' }}</td></tr>
                        <tr class="row"><td>Phone</td><td>{{ $nominee->phone ?: '—' }}</td></tr>
                        <tr class="row"><td>Email</td><td>{{ $nominee->email ?: '—' }}</td></tr>
                    </table>
                </div>
            </td>
            <td style="vertical-align:top;">
                <div class="box cream ballot">
                    <div class="l">Ballot number</div>
                    <div class="n">#{{ $candidate->ballot_number }}</div>
                    <div class="muted" style="margin-top:6px;">{{ $portfolio?->name ?? $nominee->position }}</div>
                </div>
                <div class="box" style="margin-top:10px;">
                    <table>
                        <tr class="row"><td>Voucher</td><td class="strong">{{ $voucher?->Voucher ?? '—' }}</td></tr>
                        <tr class="row"><td>Issued</td><td>{{ $issued ? \Carbon\Carbon::parse($issued)->format('j M Y') : '—' }}</td></tr>
                        <tr class="row"><td>Status</td><td class="strong" style="color:#15803d;">APPROVED</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    @if ($nominee->runningMate)
        <h2>Running mate</h2>
        <div class="box">
            <table>
                <tr class="row"><td>Name</td><td class="strong">{{ $nominee->runningMate->running_mates_full_name }}</td></tr>
                <tr class="row"><td>Index number</td><td>{{ $nominee->runningMate->running_mates_reg_number ?: '—' }}</td></tr>
                <tr class="row"><td>Programme</td><td>{{ $nominee->runningMate->running_mates_program ?: '—' }}</td></tr>
                <tr class="row"><td>Phone</td><td>{{ $nominee->runningMate->running_mates_phone ?: '—' }}</td></tr>
            </table>
        </div>
    @endif

    @if ($nominee->supporters->isNotEmpty())
        <h2>Guarantors</h2>
        <div class="box">
            <table>
                <tr>
                    <td style="width:32%;" class="muted">Name</td>
                    <td style="width:24%;" class="muted">Index number</td>
                    <td style="width:22%;" class="muted">Hall</td>
                    <td style="width:22%;" class="muted">Phone</td>
                </tr>
                @foreach ($nominee->supporters as $supporter)
                    <tr class="row">
                        <td class="strong">{{ $supporter->name }}</td>
                        <td>{{ $supporter->reg_number }}</td>
                        <td>{{ $supporter->hall }}</td>
                        <td>{{ $supporter->phone }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <h2>What this voucher means</h2>
    <div class="box">
        <ol>
            <li>Your nomination has been vetted and approved by the Electoral Commission.</li>
            <li>You are on the ballot for <strong>{{ $portfolio?->name ?? $nominee->position }}</strong> in <strong>{{ $poll->title }}</strong> as candidate <strong>#{{ $candidate->ballot_number }}</strong>.</li>
            <li>Keep this voucher safe and present it, with your student ID, for accreditation or any query about your candidacy.</li>
            <li>Your candidate portal sign-in details were sent in the same email as this attachment. Change the password after your first sign-in.</li>
        </ol>
    </div>

    <table style="margin-top:26px;">
        <tr>
            <td style="width:48%;padding-right:4%;">
                <div class="sign"></div>
                <div class="muted" style="margin-top:4px;">Candidate signature</div>
            </td>
            <td style="width:48%;">
                <div class="sign"></div>
                <div class="muted" style="margin-top:4px;">Chairman, Electoral Commission</div>
            </td>
        </tr>
    </table>

    <p class="foot">
        Generated {{ now()->format('j M Y, g:i a') }} · University of Cape Coast Electoral Commission · Veritas Nobis Lumen<br>
        This voucher is a system record. Any alteration makes it invalid.
    </p>
</body>
</html>
