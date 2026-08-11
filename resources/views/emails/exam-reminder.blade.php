<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Exam reminder</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background:#111827;padding:24px 28px;">
                            <h1 style="margin:0;color:#ffffff;font-size:18px;font-weight:700;">
                                {{ $schoolName }} — Exam Reminder
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px;color:#374151;font-size:15px;line-height:1.6;">
                                Hi {{ $student->full_name }} and family,
                            </p>
                            <p style="margin:0 0 20px;color:#374151;font-size:15px;line-height:1.6;">
                                A reminder that an exam is coming up soon:
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;margin-bottom:20px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;width:110px;">Exam</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;font-weight:600;">{{ $exam->title }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;">Subject</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;">{{ $exam->classSubject?->subject?->name ?? '—' }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;">Class</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;">{{ $exam->schoolClass?->name ?? '—' }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;">Date</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;">{{ $exam->exam_date?->format('l, d F Y') ?? '—' }}</td>
                                            </tr>
                                            @if ($exam->start_time)
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;">Time</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;">
                                                    {{ $exam->start_time }}
                                                    @if ($exam->end_time) – {{ $exam->end_time }}@endif
                                                </td>
                                            </tr>
                                            @endif
                                            @if ($exam->room)
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;">Room</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;">{{ $exam->room }}</td>
                                            </tr>
                                            @endif
                                            @if ($exam->notes)
                                            <tr>
                                                <td style="padding:4px 0;color:#6b7280;font-size:13px;">Notes</td>
                                                <td style="padding:4px 0;color:#111827;font-size:14px;">{{ $exam->notes }}</td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 4px;color:#374151;font-size:15px;line-height:1.6;">
                                Please come prepared and on time.
                            </p>
                            <p style="margin:0;color:#6b7280;font-size:13px;line-height:1.6;">
                                You can turn these reminders off any time from the My Exams screen in the school portal.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
