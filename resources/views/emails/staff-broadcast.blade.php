<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:#111827;padding:24px 28px;">
                            <h1 style="margin:0;color:#ffffff;font-size:18px;font-weight:700;">
                                {{ $schoolName }} — Staff Announcement
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 6px;color:#6b7280;font-size:13px;text-transform:uppercase;letter-spacing:0.06em;">
                                Broadcast from {{ $authorName }}
                            </p>
                            <h2 style="margin:0 0 16px;color:#111827;font-size:20px;font-weight:700;">
                                {{ $title }}
                            </h2>
                            <div style="margin:0 0 24px;color:#374151;font-size:15px;line-height:1.7;">
                                {!! nl2br(e($body)) !!}
                            </div>
                            <p style="margin:0 0 24px;color:#374151;font-size:15px;line-height:1.6;">
                                You can reply or check the full thread any time from the
                                <strong>Messages</strong> screen in the school portal.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-radius:8px;background:#111827;">
                                        <a href="{{ url('/messages') }}" style="display:inline-block;padding:12px 24px;color:#ffffff;font-size:14px;font-weight:600;text-decoration:none;">
                                            Open Messages →
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
