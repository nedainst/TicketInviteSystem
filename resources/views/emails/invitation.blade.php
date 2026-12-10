<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Resmi</title>
</head>
<body style="margin:0;padding:0;background-color:#F8F7F4;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#141413;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#FFFFFF;border:1px solid #E6E3DC;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#0F5132;padding:28px 32px;color:#FFFFFF;">
                            <p style="margin:0;font-size:12px;letter-spacing:1.2px;text-transform:uppercase;color:#CBE5D6;font-weight:600;">
                                Undangan Resmi • {{ $invitation->ticket_tier }}
                            </p>
                            <h1 style="margin:10px 0 0;font-size:26px;line-height:1.25;font-weight:700;color:#FFFFFF;">
                                {{ $event->event_name }}
                            </h1>
                            @if($event->organizer)
                                <p style="margin:6px 0 0;font-size:13px;color:#D7EDE0;">
                                    Diselenggarakan oleh {{ $event->organizer }}
                                </p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0;font-size:15px;line-height:1.6;">
                                Yth. <strong>{{ $invitation->guest_name }}</strong>,
                            </p>
                            <p style="margin:12px 0 0;font-size:14px;line-height:1.65;color:#45433E;">
                                Dengan hormat, kami mengundang Anda untuk menghadiri acara berikut. Simpan kode akses di bawah ini atau buka tautan tiket digital untuk menampilkan kode QR saat check-in.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:22px 0;background:#FAF9F7;border:1px solid #E6E3DC;border-radius:10px;">
                                <tr>
                                    <td style="padding:18px 20px;font-size:13px;line-height:1.7;">
                                        <div><span style="color:#5C5A55;">Tanggal:</span> <strong>{{ $event->event_date?->translatedFormat('l, d F Y') ?? $event->event_date }}</strong></div>
                                        <div><span style="color:#5C5A55;">Waktu:</span> <strong>{{ substr((string) $event->event_time, 0, 5) }}@if($event->event_end_time) - {{ substr((string) $event->event_end_time, 0, 5) }}@endif WIB</strong></div>
                                        <div><span style="color:#5C5A55;">Lokasi:</span> <strong>{{ $event->event_location }}</strong></div>
                                        <div style="margin-top:10px;padding-top:10px;border-top:1px dashed #D8D4CA;">
                                            <span style="color:#5C5A55;">Kode Tiket QR:</span>
                                            <strong style="font-family:Consolas,monospace;font-size:15px;color:#0F5132;">{{ $invitation->invitation_code }}</strong>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px 0;">
                                <tr>
                                    <td>
                                        <a href="{{ $ticketUrl }}" style="display:inline-block;background:#0F5132;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:13px 24px;border-radius:8px;">
                                            Buka Tiket QR &amp; Konfirmasi RSVP
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;color:#5C5A55;line-height:1.6;">
                                Jika tombol tidak berfungsi, salin tautan ini ke peramban Anda:<br>
                                <a href="{{ $ticketUrl }}" style="color:#0F5132;word-break:break-all;">{{ $ticketUrl }}</a>
                            </p>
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
