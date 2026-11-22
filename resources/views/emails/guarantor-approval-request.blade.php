<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Guarantor approval</title></head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:24px 0;">
    <tr><td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr>
                <td style="background:#0b1f4d;padding:20px 24px;border-bottom:4px solid #f2b705;">
                    <span style="color:#ffffff;font-size:16px;font-weight:bold;letter-spacing:.5px;">UNIVERSITY OF CAPE COAST</span><br>
                    <span style="color:#f2b705;font-size:13px;">Electoral Commission</span>
                </td>
            </tr>
            <tr>
                <td style="padding:24px;font-size:15px;line-height:1.6;">
                    <p>Dear {{ $supporter->name }},</p>
                    <p>You have been listed as a guarantor for <strong>{{ $nominee->full_name }}</strong>
                        ({{ $nominee->reg_number }}) for the position of <strong>{{ $nominee->position }}</strong>.</p>
                    <p>Please confirm whether you support this nomination:</p>
                    <p style="padding:8px 0;">
                        <a href="{{ $confirmUrl }}" style="display:inline-block;padding:12px 22px;background:#0b1f4d;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">I approve</a>
                        &nbsp;
                        <a href="{{ $declineUrl }}" style="display:inline-block;padding:12px 22px;background:#c8102e;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">I decline</a>
                    </p>
                    <p style="color:#6b7280;font-size:13px;">If you did not expect this email you can ignore it.</p>
                </td>
            </tr>
            <tr>
                <td style="background:#f9fafb;padding:14px 24px;color:#6b7280;font-size:12px;">Veritas Nobis Lumen &middot; vote.ucc.edu.gh</td>
            </tr>
        </table>
    </td></tr>
</table>
</body>
</html>
