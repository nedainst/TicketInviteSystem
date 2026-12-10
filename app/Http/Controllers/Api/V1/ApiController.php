<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Admin\ScannerController;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function events(): JsonResponse
    {
        $events = Event::query()
            ->withCount([
                'invitations',
                'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
                'attendances',
            ])
            ->orderByDesc('event_date')
            ->get();

        return response()->json(['data' => $events]);
    }

    public function eventStats(Event $event): JsonResponse
    {
        $invitations = $event->invitations()->count();
        $approved = $event->registrations()->where('status', 'approved')->count();
        $pending = $event->registrations()->where('status', 'pending')->count();
        $checkins = $event->attendances()->count();
        $totalPasses = $invitations + $approved;

        return response()->json([
            'data' => [
                'event' => $event,
                'invitations' => $invitations,
                'approved_registrations' => $approved,
                'pending_registrations' => $pending,
                'total_passes' => $totalPasses,
                'checked_in' => $checkins,
                'attendance_rate' => $totalPasses > 0 ? round(($checkins / $totalPasses) * 100, 1) : 0,
            ],
        ]);
    }

    public function ticket(string $code): JsonResponse
    {
        $invitation = Invitation::with(['event', 'attendance'])
            ->where('invitation_code', $code)
            ->first();

        if ($invitation) {
            return response()->json([
                'data' => [
                    'source' => 'invitation',
                    'code' => $invitation->invitation_code,
                    'guest_name' => $invitation->guest_name,
                    'tier' => $invitation->ticket_tier,
                    'rsvp_status' => $invitation->rsvp_status,
                    'checked_in' => (bool) $invitation->attendance,
                    'scan_time' => $invitation->attendance?->scan_time?->toIso8601String(),
                    'event' => $invitation->event,
                ],
            ]);
        }

        $registration = Registration::with(['event', 'attendance'])
            ->where('qr_code', $code)
            ->where('status', 'approved')
            ->first();

        if ($registration) {
            return response()->json([
                'data' => [
                    'source' => 'registration',
                    'code' => $registration->qr_code,
                    'guest_name' => $registration->name,
                    'tier' => 'Peserta Terdaftar',
                    'rsvp_status' => 'confirmed',
                    'checked_in' => (bool) $registration->attendance,
                    'scan_time' => $registration->attendance?->scan_time?->toIso8601String(),
                    'event' => $registration->event,
                ],
            ]);
        }

        return response()->json(['message' => 'Tiket tidak ditemukan.'], 404);
    }

    public function checkin(Request $request): JsonResponse
    {
        return app(ScannerController::class)->validateCode($request);
    }
}
