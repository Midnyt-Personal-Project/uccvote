<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voucher — {{ $ticket->Voucher }}</title>
    <style>
        :root {
            --navy: #00205B;
            --gold: #F5B800;
            --cream: #FFF8E6;
            --ink: #1f2937;
            --muted: #6b7280;
            --line: #e3e8f0;
            --wm-opacity: .07;
        }

        * { box-sizing: border-box; }

        html, body { margin: 0; padding: 0; }

        body {
            font-family: "DejaVu Sans", -apple-system, "Segoe UI", Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: var(--ink);
            background: #eef1f6;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ---------- Screen-only toolbar ---------- */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 20px;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid var(--line);
        }
        .toolbar .hint { font-size: 11px; color: var(--muted); }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            border: 0;
            border-radius: 999px;
            background: var(--navy);
            color: #fff;
            font: inherit;
            font-weight: 700;
            letter-spacing: .04em;
            cursor: pointer;
            box-shadow: 0 6px 14px rgba(0, 32, 91, .22);
            transition: transform .12s ease, box-shadow .12s ease;
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 9px 20px rgba(0, 32, 91, .28); }
        .btn:active { transform: translateY(0); }
        .btn svg { width: 15px; height: 15px; }

        /* ---------- The sheet ---------- */
        .sheet {
            position: relative;
            width: 210mm;
            min-height: 297mm;
            margin: 24px auto 48px;
            padding: 16mm 15mm 14mm;
            background: #fff;
            border-radius: 6px;
            box-shadow: 0 18px 45px rgba(0, 32, 91, .16);
            overflow: hidden;
        }

        /* Top accent bar: navy with a gold tail */
        .sheet::before {
            content: "";
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, var(--navy) 0 62%, var(--gold) 62% 100%);
            z-index: 3;
        }

        /* All real content sits above the watermark */
        .content {
            position: relative;
            z-index: 1;
        }

        /* ---------- Watermark ---------- */
        .watermark {
            position: absolute;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .watermark-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 22px;
            transform: rotate(-22deg);
            opacity: var(--wm-opacity);
            text-align: center;
            user-select: none;
        }
        .watermark-inner img {
            width: 80mm;
            height: 80mm;
            object-fit: contain;
            filter: grayscale(100%) contrast(1.15);
            /* makes white JPEG background blend away */
            mix-blend-mode: multiply;
        }
        .wm-text {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: .22em;
            color: var(--navy);
            text-transform: uppercase;
            white-space: nowrap;
        }

        /* ---------- Header ---------- */
        .head { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: middle; }
        .brand-name {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: .06em;
            color: var(--navy);
        }
        .brand-sub {
            font-size: 9px;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: var(--gold);
            font-weight: 700;
        }
        .head-right { text-align: right; }
        .head-right .poll { font-weight: 700; color: var(--navy); }
        .head-right .type {
            font-size: 9px;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--gold);
            font-weight: 700;
        }

        /* ---------- Title ---------- */
        .title-row { margin: 20px 0 0; }
        .title-row h1 {
            margin: 0;
            font-size: 26px;
            line-height: 1;
            letter-spacing: .18em;
            color: var(--navy);
        }
        .title-row .sub { margin: 6px 0 0; color: var(--muted); }

        .pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: var(--cream);
            border: 1px solid var(--gold);
            color: var(--navy);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        /* ---------- Layout columns ---------- */
        .cols { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .cols td { vertical-align: top; }
        .col-left { width: 55%; padding-right: 10px; }
        .col-right { width: 45%; padding-left: 10px; }

        /* ---------- Cards ---------- */
        .card {
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 12px;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .card:last-child { margin-bottom: 0; }

        .card-cream {
            background: var(--cream);
            border: 1px solid var(--gold);
            border-left: 4px solid var(--gold);
        }

        /* Key/value rows */
        .kv { width: 100%; border-collapse: collapse; }
        .kv td {
            padding: 6px 0;
            border-bottom: 1px solid #eef1f6;
            vertical-align: top;
        }
        .kv tr:last-child td { border-bottom: 0; padding-bottom: 0; }
        .kv tr:first-child td { padding-top: 0; }
        .kv td:first-child { width: 42%; color: var(--muted); }
        .kv td:last-child { text-align: right; }
        .kv .strong { font-weight: 700; color: var(--navy); }

        /* ---------- Voucher reference ticket ---------- */
        .ticket {
            text-align: center;
            padding: 18px 14px;
            background: var(--cream);
            border: 2px dashed var(--gold);
            border-radius: 10px;
            margin-bottom: 12px;
        }
        .ticket .label {
            font-size: 9px;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--muted);
            font-weight: 700;
        }
        .ticket .code {
            margin-top: 8px;
            font-size: 30px;
            font-weight: 700;
            letter-spacing: .16em;
            color: var(--navy);
            line-height: 1.1;
            word-break: break-word;
        }

        /* ---------- Credentials ---------- */
        .creds .kv td:last-child {
            font-family: "DejaVu Sans Mono", Consolas, monospace;
            font-size: 11.5px;
            letter-spacing: .06em;
        }

        /* ---------- Section heading ---------- */
        h2 {
            margin: 22px 0 8px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: var(--navy);
        }
        h2::after {
            content: "";
            display: block;
            width: 34px;
            height: 2px;
            margin-top: 6px;
            background: var(--gold);
        }

        /* ---------- Steps ---------- */
        .steps {
            list-style: none;
            margin: 0;
            padding: 0;
            counter-reset: step;
        }
        .steps li {
            position: relative;
            padding-left: 30px;
            margin-bottom: 10px;
            color: #374151;
        }
        .steps li:last-child { margin-bottom: 0; }
        .steps li::before {
            counter-increment: step;
            content: counter(step);
            position: absolute;
            left: 0;
            top: 0;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--navy);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            text-align: center;
            line-height: 20px;
        }

        /* ---------- Signatures ---------- */
        .signs { width: 100%; border-collapse: collapse; margin-top: 30px; }
        .signs td { width: 50%; vertical-align: bottom; }
        .signs td:first-child { padding-right: 22px; }
        .signs td:last-child { padding-left: 22px; }
        .sign-line { border-bottom: 1px solid #1f2937; height: 30px; }
        .sign-cap { margin-top: 6px; font-size: 10px; color: var(--muted); }

        /* ---------- Footer ---------- */
        .foot {
            margin: 26px 0 0;
            padding-top: 12px;
            border-top: 1px dashed var(--line);
            font-size: 9px;
            line-height: 1.7;
            color: var(--muted);
            text-align: center;
        }
        .foot .gold-text { color: var(--gold); font-weight: 700; }

        /* ---------- Print ---------- */
        @page { size: A4; margin: 0; }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 15mm 14mm;
                border-radius: 0;
                box-shadow: none;
            }
            .card, .ticket, .signs, .steps li { break-inside: avoid; page-break-inside: avoid; }
            .watermark, .watermark-inner {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    {{-- Screen-only action bar --}}
    <div class="toolbar no-print">
        <span class="hint">Ready to print — A4, single page. You’ll return to the voucher list after printing.</span>
        <button type="button" class="btn" id="printBtn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Print voucher
        </button>
    </div>

    <div class="sheet">

        {{-- Watermark layer (logo + text, behind everything) --}}
        <div class="watermark" aria-hidden="true">
            <div class="watermark-inner">
                @if (file_exists(public_path('images/logo60.jpg')))
                    <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/logo60.jpg'))) }}" alt="">
                @endif
                <div class="wm-text">UCC &middot; Electoral Commission</div>
            </div>
        </div>

        {{-- Real content --}}
        <div class="content">

            {{-- Header --}}
            <table class="head">
                <tr>
                    <td style="width:60px;">
                        @if (file_exists(public_path('images/logo60.jpg')))
                            <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/logo60.jpg'))) }}"
                                 alt="UCC Logo"
                                 style="width:46px;height:46px;border-radius:50%;display:block;">
                        @endif
                    </td>
                    <td>
                        <div class="brand-name">UNIVERSITY OF CAPE COAST</div>
                        <div class="brand-sub">Electoral Commission &middot; E-Vote</div>
                    </td>
                    <td class="head-right">
                        <div class="poll">{{ $poll->title }}</div>
                        <div class="type">{{ $poll->poll_type }}</div>
                    </td>
                </tr>
            </table>

            {{-- Title --}}
            <div class="title-row">
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td>
                            <h1>VOUCHER</h1>
                            <p class="sub">Official nomination voucher</p>
                        </td>
                        <td style="text-align:right;vertical-align:top;">
                            <span class="pill">Valid for accreditation</span>
                        </td>
                    </tr>
                </table>
            </div>

            {{-- Details + reference --}}
            <table class="cols">
                <tr>
                    <td class="col-left">
                        <div class="card card-cream">
                            <table class="kv">
                                <tr><td>Voucher code</td><td class="strong">{{ $ticket->Voucher }}</td></tr>
                                <tr><td>Holder</td><td class="strong">{{ $ticket->name }}</td></tr>
                                <tr><td>Index number</td><td class="strong">{{ $ticket->school_id }}</td></tr>
                                <tr><td>Team / slate</td><td class="strong">{{ $ticket->team ?: '—' }}</td></tr>
                                <tr><td>Election</td><td>{{ $poll->title }}</td></tr>
                                <tr><td>Expires</td><td>{{ \Carbon\Carbon::parse($ticket->expire_at)->format('j M Y, g:i a') }}</td></tr>
                            </table>
                        </div>
                    </td>
                    <td class="col-right">
                        <div class="ticket">
                            <div class="label">Voucher reference</div>
                            <div class="code">{{ $ticket->Voucher }}</div>
                        </div>

                        <div class="card creds">
                            <table class="kv">
                                <tr><td>Username</td><td class="strong">{{ $ticket->school_id }}</td></tr>
                                <tr><td>Password</td><td class="strong">{{ $ticket->plain_password }}</td></tr>
                                <tr><td>Role</td><td class="strong">Voucher holder</td></tr>
                            </table>
                        </div>
                    </td>
                </tr>
            </table>

            {{-- Instructions --}}
            <h2>What this voucher means</h2>
            <div class="card">
                <ol class="steps">
                    <li>Use this voucher code and password to log in and start your nomination.</li>
                    <li>Your nomination will appear on the ballot for the election above.</li>
                    <li>Keep this voucher safe and present it, with your student ID, for accreditation.</li>
                    <li>If you lose this paper remember that it was also sent to your Gmail account.</li>
                </ol>
            </div>

            {{-- Signatures --}}
            <table class="signs">
                <tr>
                    <td>
                        <div class="sign-line"></div>
                        <div class="sign-cap">Voucher holder signature</div>
                    </td>
                    <td>
                        <div class="sign-line"></div>
                        <div class="sign-cap">Chairman, Electoral Commission</div>
                    </td>
                </tr>
            </table>

            {{-- Footer --}}
            <p class="foot">
                Generated {{ now()->format('j M Y, g:i a') }} &middot; University of Cape Coast Electoral Commission &middot;
                <span class="gold-text">Veritas Nobis Lumen</span><br>
                This voucher is a system record. Any alteration makes it invalid.
            </p>

        </div>
    </div>

    {{-- Print + redirect logic --}}
    <script>
        (function () {
            var redirectUrl = "{{ url('/admin/tickets') }}";
            var printTriggered = false;

            var printBtn = document.getElementById('printBtn');
            if (printBtn) {
                printBtn.addEventListener('click', function () {
                    printTriggered = true;
                    window.print();
                });
            }

            window.addEventListener('beforeprint', function () {
                printTriggered = true;
            });

            window.addEventListener('afterprint', function () {
                if (printTriggered) {
                    window.location.href = redirectUrl;
                }
            });

            if (window.matchMedia) {
                var mql = window.matchMedia('print');
                var listener = function (mqlEvent) {
                    if (!mqlEvent.matches && printTriggered) {
                        window.location.href = redirectUrl;
                    }
                };
                if (mql.addEventListener) {
                    mql.addEventListener('change', listener);
                } else if (mql.addListener) {
                    mql.addListener(listener);
                }
            }
        })();
    </script>

</body>
</html>