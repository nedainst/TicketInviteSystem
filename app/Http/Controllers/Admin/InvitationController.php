<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\EventReminderMail;
use App\Mail\InvitationMail;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\ReminderLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class InvitationController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $eventId = $request->query('event_id');
        $rsvp = (string) $request->query('rsvp', 'all');

        $invitations = Invitation::query()
            ->with(['event:id,event_name,event_date', 'attendance:id,invitation_id,scan_time'])
            ->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))
            ->when($rsvp !== 'all', fn ($q) => $q->where('rsvp_status', $rsvp))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('guest_name', 'like', "%{$search}%")
                        ->orWhere('guest_email', 'like', "%{$search}%")
                        ->orWhere('invitation_code', 'like', "%{$search}%")
                        ->orWhere('guest_organization', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $events = Event::orderByDesc('event_date')->get(['id', 'event_name', 'event_date', 'status']);

        return Inertia::render('Admin/Invitations', [
            'invitations' => $invitations,
            'events' => $events,
            'mailConfig' => [
                'mailer' => config('mail.default'),
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
            ],
            'filters' => [
                'search' => $search,
                'event_id' => $eventId ?: 'all',
                'rsvp' => $rsvp,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['nullable', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:50'],
            'guest_organization' => ['nullable', 'string', 'max:255'],
            'ticket_tier' => ['required', 'string', 'max:50'],
            'send_email' => ['boolean'],
        ]);

        $invitation = Invitation::create([
            'event_id' => $validated['event_id'],
            'invitation_code' => Invitation::generateUniqueCode(),
            'guest_name' => $validated['guest_name'],
            'guest_email' => $validated['guest_email'] ?? null,
            'guest_phone' => $validated['guest_phone'] ?? null,
            'guest_organization' => $validated['guest_organization'] ?? null,
            'ticket_tier' => $validated['ticket_tier'],
            'rsvp_status' => 'pending',
            'email_sent_at' => null,
        ]);

        ActivityLog::record(
            'invitation.create',
            "Menerbitkan undangan {$invitation->invitation_code} untuk {$invitation->guest_name}",
            $request
        );

        $shouldSend = (bool) ($validated['send_email'] ?? false);
        if ($shouldSend && ! empty($invitation->guest_email)) {
            try {
                Mail::to($invitation->guest_email)->send(new InvitationMail($invitation));
                $invitation->update(['email_sent_at' => now()]);
                ActivityLog::record('email.invitation_sent', "Mengirim email undangan ke {$invitation->guest_email}", $request);

                return back()->with('success', "Undangan {$invitation->invitation_code} dibuat dan email berhasil dikirim ke {$invitation->guest_email}.");
            } catch (Throwable $e) {
                return back()->with('error', "Undangan {$invitation->invitation_code} berhasil dibuat, tetapi gagal mengirim email: {$e->getMessage()}");
            }
        }

        return back()->with('success', "Undangan {$invitation->invitation_code} untuk {$invitation->guest_name} berhasil dibuat.");
    }

    public function sendEmail(Request $request, Invitation $invitation): RedirectResponse
    {
        if (empty($invitation->guest_email)) {
            return back()->with('error', "Tamu {$invitation->guest_name} tidak memiliki alamat email.");
        }

        try {
            Mail::to($invitation->guest_email)->send(new InvitationMail($invitation));
            $invitation->update(['email_sent_at' => now()]);

            ActivityLog::record(
                'email.invitation_sent',
                "Mengirim email undangan {$invitation->invitation_code} ke {$invitation->guest_email}",
                $request
            );

            return back()->with('success', "Email undangan berhasil dikirim ke {$invitation->guest_email}.");
        } catch (Throwable $e) {
            return back()->with('error', "Gagal mengirim email ke {$invitation->guest_email}: {$e->getMessage()}");
        }
    }

    public function sendBulkEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'mode' => ['required', 'in:unsent,all'],
        ]);

        $query = Invitation::with('event')
            ->where('event_id', $validated['event_id'])
            ->whereNotNull('guest_email')
            ->where('guest_email', '!=', '');

        if ($validated['mode'] === 'unsent') {
            $query->whereNull('email_sent_at');
        }

        $targets = $query->get();

        if ($targets->isEmpty()) {
            return back()->with('info', 'Tidak ada tamu yang memenuhi kriteria untuk dikirimi email.');
        }

        $sent = 0;
        $failed = 0;

        foreach ($targets as $inv) {
            try {
                Mail::to($inv->guest_email)->send(new InvitationMail($inv));
                $inv->update(['email_sent_at' => now()]);
                $sent++;
            } catch (Throwable) {
                $failed++;
            }
        }

        ActivityLog::record(
            'email.bulk_invitation',
            "Pengiriman email undangan massal: {$sent} berhasil, {$failed} gagal (Event ID {$validated['event_id']})",
            $request
        );

        if ($failed > 0) {
            return back()->with('info', "Email massal selesai: {$sent} berhasil dikirim, {$failed} gagal. Periksa pengaturan SMTP di .env.");
        }

        return back()->with('success', "{$sent} email undangan berhasil dikirim.");
    }

    public function sendReminders(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'reminder_type' => ['required', 'in:H-3,H-1'],
        ]);

        $today = now()->toDateString();
        $invitations = Invitation::with('event')
            ->where('event_id', $validated['event_id'])
            ->where('rsvp_status', '!=', 'declined')
            ->whereNotNull('guest_email')
            ->where('guest_email', '!=', '')
            ->get();

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($invitations as $inv) {
            $alreadySent = ReminderLog::where([
                'event_id' => $inv->event_id,
                'invitation_id' => $inv->id,
                'reminder_type' => $validated['reminder_type'],
                'sent_date' => $today,
            ])->exists();

            if ($alreadySent) {
                $skipped++;

                continue;
            }

            try {
                Mail::to($inv->guest_email)->send(new EventReminderMail($inv, $validated['reminder_type']));
                ReminderLog::create([
                    'event_id' => $inv->event_id,
                    'invitation_id' => $inv->id,
                    'reminder_type' => $validated['reminder_type'],
                    'sent_date' => $today,
                    'created_at' => now(),
                ]);
                $sent++;
            } catch (Throwable) {
                $failed++;
            }
        }

        ActivityLog::record(
            'email.reminder_sent',
            "Pengingat {$validated['reminder_type']} dikirim ke {$sent} tamu (dilewati: {$skipped}, gagal: {$failed})",
            $request
        );

        return back()->with(
            $sent > 0 ? 'success' : 'info',
            "Pengingat {$validated['reminder_type']}: {$sent} terkirim, {$skipped} sudah pernah dikirim hari ini, {$failed} gagal."
        );
    }

    public function sendTestEmail(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        try {
            Mail::raw(
                "Halo,\n\nIni adalah email uji coba dari ".config('app.name', 'TicketInvite').".\nKonfigurasi pengiriman email Anda bekerja dengan baik.\n\nMailer aktif: ".config('mail.default'),
                function ($message) use ($validated) {
                    $message->to($validated['test_email'])
                        ->subject('Uji Coba Pengiriman Email - '.config('app.name', 'TicketInvite'));
                }
            );

            ActivityLog::record('email.test', "Mengirim email uji coba ke {$validated['test_email']}", $request);

            $driverNote = config('mail.default') === 'log'
                ? ' (Mode LOG aktif: isi email tersimpan di storage/logs/laravel.log)'
                : '';

            return back()->with('success', "Email uji coba berhasil diproses ke {$validated['test_email']}{$driverNote}.");
        } catch (Throwable $e) {
            return back()->with('error', "Gagal mengirim email uji coba: {$e->getMessage()}");
        }
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['required', 'exists:events,id'],
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        if (! $handle) {
            return back()->with('error', 'File CSV tidak dapat dibaca.');
        }

        $imported = 0;
        fgetcsv($handle);

        DB::transaction(function () use ($handle, $validated, &$imported) {
            while (($row = fgetcsv($handle)) !== false) {
                $name = trim((string) ($row[0] ?? ''));
                if ($name === '') {
                    continue;
                }

                Invitation::create([
                    'event_id' => $validated['event_id'],
                    'invitation_code' => Invitation::generateUniqueCode(),
                    'guest_name' => $name,
                    'guest_email' => trim((string) ($row[1] ?? '')) ?: null,
                    'guest_phone' => trim((string) ($row[2] ?? '')) ?: null,
                    'guest_organization' => trim((string) ($row[3] ?? '')) ?: null,
                    'ticket_tier' => trim((string) ($row[4] ?? '')) ?: 'Reguler',
                    'rsvp_status' => 'pending',
                ]);
                $imported++;
            }
        });

        fclose($handle);

        ActivityLog::record('invitation.bulk_import', "Mengimpor {$imported} tamu undangan via CSV", $request);

        return back()->with('success', "{$imported} tamu undangan berhasil diimpor.");
    }

    public function downloadTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['guest_name', 'guest_email', 'guest_phone', 'guest_organization', 'ticket_tier']);
            fputcsv($out, ['Andi Pratama', 'andi@example.id', '081234567890', 'PT Karya Digital', 'VIP']);
            fputcsv($out, ['Sari Dewi', 'sari@example.id', '081298765432', 'Studio Kreatif', 'Reguler']);
            fclose($out);
        }, 'template-import-tamu.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        $code = $invitation->invitation_code;
        $name = $invitation->guest_name;
        $invitation->delete();

        ActivityLog::record('invitation.delete', "Menghapus undangan {$code} ({$name})", $request);

        return back()->with('success', "Undangan {$code} telah dihapus.");
    }
}
