<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Voucher — {{ $ticket->Voucher }}</title>
    <style>
        @page { margin: 20mm 18mm; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.5;
        }
        table { border-collapse: collapse; width: 100%; }
        td { vertical-align: top; }
        
        .card {
            border: 1px solid #e3e8f0;
            border-radius: 6px;
            padding: 12px 14px;
        }
        .card-cream {
            background: #FFF8E6;
            border: 1px solid #F5B800;
            border-left: 4px solid #F5B800;
        }
        .kv td {
            padding: 5px 0;
            border-bottom: 1px solid #eef1f6;
        }
        .kv tr:last-child td { border-bottom: none; }
        .kv td:first-child { color: #6b7280; width: 40%; }
        .kv td:last-child { text-align: right; font-weight: bold; color: #00205B; }
        
        .ticket {
            text-align: center;
            padding: 15px;
            background: #FFF8E6;
            border: 2px dashed #F5B800;
            border-radius: 6px;
        }
        .code {
            font-size: 22px;
            font-weight: bold;
            color: #00205B;
            letter-spacing: 2px;
        }
        .sign-line {
            border-bottom: 1px solid #1f2937;
            height: 30px;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>

    {{-- Header --}}
    <table style="margin-bottom: 20px;">
        <tr>
            <td style="width: 50px;">
                @if (file_exists(public_path('images/logo60.jpg')))
                    <img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents(public_path('images/logo60.jpg'))) }}" style="width: 44px; height: 44px;">
                @endif
            </td>
            <td>
                <div style="font-size: 14px; font-weight: bold; color: #00205B;">UNIVERSITY OF CAPE COAST</div>
                <div style="font-size: 9px; color: #F5B800; font-weight: bold; letter-spacing: 1px;">ELECTORAL COMMISSION &middot; E-VOTE</div>
            </td>
            <td style="text-align: right; width: 40%;">
                <div style="font-weight: bold; color: #00205B;">{{ $poll->title }}</div>
                <div style="font-size: 9px; color: #F5B800; font-weight: bold;">{{ $poll->poll_type }}</div>
            </td>
        </tr>
    </table>

    {{-- Title --}}
    <table style="margin-bottom: 20px;">
        <tr>
            <td>
                <div style="font-size: 24px; font-weight: bold; color: #00205B; letter-spacing: 3px;">VOUCHER</div>
                <div style="color: #6b7280;">Official nomination voucher</div>
            </td>
            <td style="text-align: right;">
                <span style="display: inline-block; padding: 4px 10px; background: #FFF8E6; border: 1px solid #F5B800; color: #00205B; font-size: 9px; font-weight: bold; text-transform: uppercase;">Valid for accreditation</span>
            </td>
        </tr>
    </table>

    {{-- Main Details --}}
    <table style="margin-bottom: 20px;">
        <tr>
            {{-- Left Column --}}
            <td style="width: 55%; padding-right: 10px;">
                <div class="card card-cream">
                    <table class="kv">
                        <tr><td>Voucher code</td><td>{{ $ticket->Voucher }}</td></tr>
                        <tr><td>Holder</td><td>{{ $ticket->name }}</td></tr>
                        <tr><td>Index number</td><td>{{ $ticket->school_id }}</td></tr>
                        <tr><td>Team / slate</td><td>{{ $ticket->team ?: '—' }}</td></tr>
                        <tr><td>Election</td><td>{{ $poll->title }}</td></tr>
                        <tr><td>Expires</td><td>{{ \Carbon\Carbon::parse($ticket->expire_at)->format('j M Y, g:i a') }}</td></tr>
                    </table>
                </div>
            </td>
            
            {{-- Right Column --}}
            <td style="width: 45%; padding-left: 10px;">
                <div class="ticket" style="margin-bottom: 10px;">
                    <div style="font-size: 9px; color: #6b7280; font-weight: bold; letter-spacing: 2px; text-transform: uppercase;">Voucher Reference</div>
                    <div class="code" style="margin-top: 5px;">{{ $ticket->Voucher }}</div>
                </div>

                <div class="card">
                    <table class="kv">
                        <tr><td>Username</td><td>{{ $ticket->school_id }}</td></tr>
                        <tr><td>Password</td><td>{{ $password ?? $ticket->plain_password }}</td></tr>
                        <tr><td>Role</td><td>Voucher holder</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    {{-- Instructions --}}
    <div style="font-size: 10px; font-weight: bold; color: #00205B; text-transform: uppercase; margin-bottom: 8px;">What this voucher means</div>
    <div class="card" style="margin-bottom: 30px;">
        <table style="width: 100%;">
            <tr>
                <td style="width: 20px; font-weight: bold; color: #00205B;">1.</td>
                <td style="padding-bottom: 5px;">Use this voucher code and password to log in and start your nomination.</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #00205B;">2.</td>
                <td style="padding-bottom: 5px;">Your nomination will appear on the ballot for the election above.</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #00205B;">3.</td>
                <td style="padding-bottom: 5px;">Keep this voucher safe and present it, with your student ID, for accreditation.</td>
            </tr>
            <tr>
                <td style="font-weight: bold; color: #00205B;">4.</td>
                <td>If you lose this paper remember that it was also sent to your Gmail account.</td>
            </tr>
        </table>
    </div>

    {{-- Signatures --}}
    <table style="margin-top: 40px;">
        <tr>
            <td style="width: 50%; padding-right: 20px;">
                <div class="sign-line"></div>
                <div style="font-size: 9px; color: #6b7280;">Voucher holder signature</div>
            </td>
            <td style="width: 50%; padding-left: 20px;">
                <div class="sign-line"></div>
                <div style="font-size: 9px; color: #6b7280;">Chairman, Electoral Commission</div>
            </td>
        </tr>
    </table>

    {{-- Footer --}}
    <div style="margin-top: 30px; padding-top: 10px; border-top: 1px dashed #e3e8f0; font-size: 8px; color: #6b7280; text-align: center;">
        Generated {{ now()->format('j M Y, g:i a') }} &middot; University of Cape Coast Electoral Commission &middot;
        <span style="color: #F5B800; font-weight: bold;">Veritas Nobis Lumen</span><br>
        This voucher is a system record. Any alteration makes it invalid.
    </div>

</body>
</html>