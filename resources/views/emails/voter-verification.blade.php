<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Verify your voter status</title></head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:24px 0;">
    <tr><td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr>
                <td style="background:#00205B;padding:20px 24px;border-bottom:4px solid #F5B800;">
                    <span style="color:#ffffff;font-size:16px;font-weight:bold;letter-spacing:.5px;">UNIVERSITY OF CAPE COAST</span><br>
                    <span style="color:#F5B800;font-size:13px;">Electronic Voting Portal</span>
                </td>
            </tr>
            <tr>
                <td style="padding:24px;font-size:15px;line-height:1.6;">
                    <p>Hello {{ $voter->firstName }},</p>
                    <p><strong>Step 1:</strong> confirm you are eligible to vote by tapping the button below.</p>
                    <p style="padding:6px 0;"><a href="{{ $verificationUrl }}" style="display:inline-block;padding:12px 22px;background:#00205B;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">Verify my voter status</a></p>
                    <p><strong>Step 2:</strong> log in at <a href="{{ config('voting.voter_login_url') }}" style="color:#1E4FA3;">{{ config('voting.voter_login_url') }}</a> with:</p>
                    <table role="presentation" cellpadding="0" cellspacing="0" style="background:#FFF8E6;border-radius:8px;padding:12px 16px;margin:8px 0 16px;">
                        <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Username</td><td style="font-family:monospace;font-size:16px;font-weight:bold;color:#00205B;">{{ $voter->school_id }}</td></tr>
                        <tr><td style="color:#6b7280;padding:4px 16px 4px 0;">Password</td><td style="font-family:monospace;font-size:16px;font-weight:bold;color:#00205B;">{{ $randomPassword }}</td></tr>
                    </table>
                    <p style="color:#6b7280;font-size:13px;">Keep this password private. If the button doesn't work, copy this link into your browser:<br><span style="word-break:break-all;color:#1E4FA3;">{{ $verificationUrl }}</span></p>
                </td>
            </tr>
            <tr><td style="background:#f9fafb;padding:14px 24px;color:#6b7280;font-size:12px;">Electoral Commission · Veritas Nobis Lumen</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
