<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationApprovedMail;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RegistrationController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $eventId = $request->query('event_id', 'all');
        $status = (string) $request->query('status', 'all');

        $registrations = Registration::query()
            ->with(['event:id,event_name,event_date', 'approver:id,name', 'attendance:id,registration_id,scan_time'])
            ->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('organization', 'like', "%{$search}%")
                        ->orWhere('qr_code', 'like', "%{$search}%");
                });
            })
            ->latest('registered_at')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => Registration::count(),
            'pending' => Registration::where('status', 'pending')->count(),
            'approved' => Registration::where('status', 'approved')->count(),
            'rejected' => Registration::where('status', 'rejected')->count(),
        ];

        $events = Event::orderByDesc('event_date')->get(['id', 'event_name']);

        return Inertia::render('Admin/Registrations', [
            'registrations' => $registrations,
            'counts' => $counts,
            'events' => $events,
            'filters' => [
                'search' => $search,
                'event_id' => $eventId ?: 'all',
                'status' => $status,
            ],
        ]);
    }

    public function approve(Request $request, Registration $registration): RedirectResponse
    {
        if ($registration->status === 'approved') {
            return back()->with('info', 'Pendaftaran ini sudah disetujui sebelumnya.');
        }

        $qrCode = $registration->qr_code ?: Registration::generateUniqueQrCode();

        $registration->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'rejection_reason' => null,
            'qr_code' => $qrCode,
            'invitation_sent' => false,
        ]);

        ActivityLog::record(
            'registration.approve',
            "Menyetujui pendaftaran {$registration->name} dan menerbitkan kode QR {$qrCode}",
            $request
        );

        try {
            Mail::to($registration->email)->send(new RegistrationApprovedMail($registration));
            $registration->update(['invitation_sent' => true]);

            ActivityLog::record('email.registration_approved', "Mengirim email tiket QR {$qrCode} ke {$registration->email}", $request);

            return back()->with('success', "Pendaftaran {$registration->name} disetujui. Tiket {$qrCode} telah dikirim ke {$registration->email}.");
        } catch (Throwable $e) {
            return back()->with('info', "Pendaftaran {$registration->name} disetujui (kode: {$qrCode}), tetapi gagal mengirim email: {$e->getMessage()}");
        }
    }

    public function resendEmail(Request $request, Registration $registration): RedirectResponse
    {
        if ($registration->status !== 'approved' || empty($registration->qr_code)) {
            return back()->with('error', 'Email tiket hanya bisa dikirim untuk pendaftaran yang sudah disetujui.');
        }

        try {
            Mail::to($registration->email)->send(new RegistrationApprovedMail($registration));
            $registration->update(['invitation_sent' => true]);

            ActivityLog::record('email.registration_resent', "Mengirim ulang tiket QR {$registration->qr_code} ke {$registration->email}", $request);

            return back()->with('success', "Email tiket berhasil dikirim ulang ke {$registration->email}.");
        } catch (Throwable $e) {
            return back()->with('error', "Gagal mengirim email ke {$registration->email}: {$e->getMessage()}");
        }
    }

    public function reject(Request $request, Registration $registration): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $registration->update([
            'status' => 'rejected',
            'approved_at' => null,
            'approved_by' => $request->user()->id,
            'rejection_reason' => $validated['rejection_reason'] ?: 'Tidak memenuhi kriteria acara.',
        ]);

        ActivityLog::record(
            'registration.reject',
            "Menolak pendaftaran {$registration->name}",
            $request
        );

        return back()->with('info', "Pendaftaran {$registration->name} ditolak.");
    }

    public function destroy(Request $request, Registration $registration): RedirectResponse
    {
        $name = $registration->name;
        $registration->delete();

        ActivityLog::record('registration.delete', "Menghapus data pendaftaran {$name}", $request);

        return back()->with('success', "Pendaftaran {$name} telah dihapus.");
    }
}
