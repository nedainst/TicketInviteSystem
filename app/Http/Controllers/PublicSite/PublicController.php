<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicController extends Controller
{
    public function home(): Response
    {
        $events = Event::query()
            ->withCount([
                'invitations',
                'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
                'attendances',
            ])
            ->whereIn('status', ['active', 'completed'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('event_date')
            ->get();

        $metrics = [
            'active_events' => Event::where('status', 'active')->count(),
            'total_passes' => Invitation::count() + Registration::where('status', 'approved')->count(),
            'total_checkins' => Attendance::count(),
        ];

        return Inertia::render('Public/Home', [
            'events' => $events,
            'metrics' => $metrics,
        ]);
    }

    public function showEvent(Event $event): Response
    {
        $event->loadCount([
            'invitations',
            'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
            'registrations as pending_registrations_count' => fn ($q) => $q->where('status', 'pending'),
        ]);

        $filledSeats = $event->invitations_count + $event->approved_registrations_count;
        $remainingQuota = $event->quota > 0 ? max(0, $event->quota - $filledSeats) : null;

        return Inertia::render('Public/EventDetail', [
            'event' => $event,
            'filledSeats' => $filledSeats,
            'remainingQuota' => $remainingQuota,
        ]);
    }

    public function register(Request $request, Event $event): RedirectResponse
    {
        if (! $event->registration_open || $event->status !== 'active') {
            return back()->with('error', 'Pendaftaran untuk acara ini sedang ditutup.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'organization' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $exists = Registration::where('event_id', $event->id)
            ->where('email', $validated['email'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['email' => 'Email ini sudah terdaftar pada acara tersebut.'])
                ->withInput();
        }

        if ($event->quota > 0) {
            $filled = $event->invitations()->count()
                + $event->registrations()->where('status', 'approved')->count();
            if ($filled >= $event->quota) {
                return back()->with('error', 'Maaf, kuota peserta untuk acara ini sudah penuh.');
            }
        }

        Registration::create([
            'event_id' => $event->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'organization' => $validated['organization'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
            'registered_at' => now(),
        ]);

        return redirect()
            ->route('registration.status', ['email' => $validated['email']])
            ->with('success', 'Pendaftaran Anda berhasil dikirim dan sedang menunggu persetujuan panitia.');
    }

    public function registrationStatus(Request $request): Response
    {
        $email = trim((string) $request->query('email', ''));
        $registrations = [];

        if ($email !== '') {
            $registrations = Registration::query()
                ->with(['event:id,event_name,slug,event_date,event_time,event_location', 'attendance:id,registration_id,scan_time'])
                ->where('email', $email)
                ->latest('registered_at')
                ->get();
        }

        return Inertia::render('Public/RegistrationStatus', [
            'email' => $email,
            'registrations' => $registrations,
        ]);
    }

    public function showTicket(string $code): Response
    {
        $normalized = trim($code);

        $invitation = Invitation::with(['event', 'attendance'])
            ->where('invitation_code', $normalized)
            ->first();

        if ($invitation) {
            return Inertia::render('Public/TicketPass', [
                'found' => true,
                'type' => 'invitation',
                'ticket' => [
                    'code' => $invitation->invitation_code,
                    'guest_name' => $invitation->guest_name,
                    'guest_email' => $invitation->guest_email,
                    'guest_phone' => $invitation->guest_phone,
                    'guest_organization' => $invitation->guest_organization,
                    'ticket_tier' => $invitation->ticket_tier,
                    'rsvp_status' => $invitation->rsvp_status,
                    'rsvp_notes' => $invitation->rsvp_notes,
                    'checked_in' => (bool) $invitation->attendance,
                    'scan_time' => $invitation->attendance?->scan_time?->toIso8601String(),
                    'event' => $invitation->event,
                ],
            ]);
        }

        $registration = Registration::with(['event', 'attendance'])
            ->where('qr_code', $normalized)
            ->where('status', 'approved')
            ->first();

        if ($registration) {
            return Inertia::render('Public/TicketPass', [
                'found' => true,
                'type' => 'registration',
                'ticket' => [
                    'code' => $registration->qr_code,
                    'guest_name' => $registration->name,
                    'guest_email' => $registration->email,
                    'guest_phone' => $registration->phone,
                    'guest_organization' => $registration->organization,
                    'ticket_tier' => 'Peserta Terdaftar',
                    'rsvp_status' => 'confirmed',
                    'rsvp_notes' => $registration->notes,
                    'checked_in' => (bool) $registration->attendance,
                    'scan_time' => $registration->attendance?->scan_time?->toIso8601String(),
                    'event' => $registration->event,
                ],
            ]);
        }

        return Inertia::render('Public/TicketPass', [
            'found' => false,
            'searchedCode' => $normalized,
            'type' => null,
            'ticket' => null,
        ]);
    }

    public function updateRsvp(Request $request, string $code): RedirectResponse
    {
        $invitation = Invitation::where('invitation_code', $code)->firstOrFail();

        $validated = $request->validate([
            'rsvp_status' => ['required', 'in:confirmed,declined'],
            'rsvp_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invitation->update([
            'rsvp_status' => $validated['rsvp_status'],
            'rsvp_notes' => $validated['rsvp_notes'] ?? null,
        ]);

        $label = $validated['rsvp_status'] === 'confirmed'
            ? 'Konfirmasi kehadiran Anda telah disimpan.'
            : 'Status ketidakhadiran Anda telah dicatat. Terima kasih atas informasinya.';

        return back()->with('success', $label);
    }
}
