<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Your nomination voucher</title></head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:24px 0;">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr>
                <td style="background:#00205B;padding:20px 24px;border-bottom:4px solid #F5B800;">
                    <span style="color:#ffffff;font-size:16px;font-weight:bold;letter-spacing:.5px;">UNIVERSITY OF CAPE COAST</span><br>
                    <span style="color:#F5B800;font-size:13px;">Electoral Commission · e-Vote</span>
                </td>
            </tr>
            <tr>
                <td style="padding:24px;font-size:15px;line-height:1.6;">
                    <p>Hello {{ $name }},</p>
                    <p>Your nomination voucher has been created. Use it to log in and fill your nomination form. A copy is attached as a PDF when available.</p>

                    <table role="presentation" cellpadding="0" cellspacing="0" style="background:#FFF8E6;border-radius:8px;padding:12px 16px;margin:8px 0 16px;">
                        <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Voucher code</td><td style="font-family:monospace;font-size:16px;font-weight:bold;color:#00205B;">{{ $voucherCode }}</td></tr>
                        <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Password</td><td style="font-family:monospace;font-size:16px;font-weight:bold;color:#00205B;">{{ $password }}</td></tr>
                        @if ($schoolId)
                            <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Index number</td><td style="font-family:monospace;font-size:16px;font-weight:bold;color:#00205B;">{{ $schoolId }}</td></tr>
                        @endif
                        <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Election</td><td style="color:#00205B;font-weight:bold;">{{ $electionTitle }}</td></tr>
                        @if ($expiresAt)
                            <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Expires</td><td>{{ $expiresAt }}</td></tr>
                        @endif
                    </table>

                    <p style="padding:4px 0;"><a href="{{ route('/normination-landing-page') }}" style="display:inline-block;padding:12px 22px;background:#00205B;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">Start my nomination</a></p>
                    <p style="color:#6b7280;font-size:13px;">Keep this voucher and password private. If you did not expect this email, contact the Electoral Commission.</p>
                </td>
            </tr>
            <tr><td style="background:#f9fafb;padding:14px 24px;color:#6b7280;font-size:12px;">Electoral Commission · Veritas Nobis Lumen</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>