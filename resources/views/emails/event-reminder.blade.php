<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengingat Acara</title>
</head>
<body style="margin:0;padding:0;background-color:#F8F7F4;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#141413;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#FFFFFF;border:1px solid #E6E3DC;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#0F5132;padding:26px 32px;color:#FFFFFF;">
                            <p style="margin:0;font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:#CBE5D6;font-weight:600;">
                                Pengingat Acara ({{ $reminderType }})
                            </p>
                            <h1 style="margin:10px 0 0;font-size:24px;line-height:1.25;font-weight:700;color:#FFFFFF;">
                                {{ $event->event_name }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0;font-size:15px;">
                                Yth. <strong>{{ $invitation->guest_name }}</strong>,
                            </p>
                            <p style="margin:12px 0 0;font-size:14px;line-height:1.65;color:#45433E;">
                                Ini adalah pengingat bahwa acara <strong>{{ $event->event_name }}</strong> akan segera dilaksanakan. Pastikan Anda membawa tiket QR berikut untuk mempercepat proses check-in di lokasi.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:20px 0;background:#FAF9F7;border:1px solid #E6E3DC;border-radius:10px;">
                                <tr>
                                    <td style="padding:16px 20px;font-size:13px;line-height:1.7;">
                                        <div><span style="color:#5C5A55;">Tanggal:</span> <strong>{{ $event->event_date?->translatedFormat('l, d F Y') ?? $event->event_date }}</strong></div>
                                        <div><span style="color:#5C5A55;">Waktu:</span> <strong>{{ substr((string) $event->event_time, 0, 5) }} WIB</strong></div>
                                        <div><span style="color:#5C5A55;">Lokasi:</span> <strong>{{ $event->event_location }}</strong></div>
                                        <div><span style="color:#5C5A55;">Kode Tiket:</span> <strong style="font-family:Consolas,monospace;color:#0F5132;">{{ $invitation->invitation_code }}</strong></div>
                                    </td>
                                </tr>
                            </table>

                            <a href="{{ $ticketUrl }}" style="display:inline-block;background:#0F5132;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:8px;">
                                Lihat Tiket QR Anda
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px;background:#FAF9F7;border-top:1px solid #EFECE6;font-size:12px;color:#5C5A55;">
                            Dikirim otomatis oleh {{ config('app.name', 'TicketInvite') }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
