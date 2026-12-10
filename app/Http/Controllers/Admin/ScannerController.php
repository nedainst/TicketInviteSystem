<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScannerController extends Controller
{
    public function index(): Response
    {
        $events = Event::query()
            ->withCount([
                'invitations',
                'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
                'attendances',
            ])
            ->orderByDesc('event_date')
            ->get();

        $recentCheckins = Attendance::query()
            ->with(['event:id,event_name', 'scanner:id,name'])
            ->latest('scan_time')
            ->limit(15)
            ->get();

        return Inertia::render('Admin/Scanner', [
            'events' => $events,
            'recentCheckins' => $recentCheckins,
        ]);
    }

    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:150'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        $rawCode = trim($validated['code']);
        // Support full ticket URLs scanned from QR codes as well as raw codes
        if (str_contains($rawCode, '/ticket/')) {
            $rawCode = trim((string) last(explode('/ticket/', $rawCode)), "/ \t\n\r\0\x0B");
        }

        $selectedEventId = $validated['event_id'] ?? null;

        $invitation = Invitation::with(['event', 'attendance'])
            ->where('invitation_code', $rawCode)
            ->first();

        if ($invitation) {
            if ($selectedEventId && (int) $invitation->event_id !== (int) $selectedEventId) {
                return response()->json([
                    'status' => 'wrong_event',
                    'message' => "Tiket ini terdaftar untuk acara \"{$invitation->event->event_name}\", bukan acara yang sedang dipilih.",
                    'guest' => [
                        'name' => $invitation->guest_name,
                        'code' => $invitation->invitation_code,
                        'event_name' => $invitation->event->event_name,
                    ],
                ], 422);
            }

            if ($invitation->attendance) {
                return response()->json([
                    'status' => 'already_checked_in',
                    'message' => "{$invitation->guest_name} sudah melakukan check-in sebelumnya.",
                    'guest' => [
                        'name' => $invitation->guest_name,
                        'email' => $invitation->guest_email,
                        'organization' => $invitation->guest_organization,
                        'tier' => $invitation->ticket_tier,
                        'code' => $invitation->invitation_code,
                        'source' => 'invitation',
                        'event_name' => $invitation->event->event_name,
                        'scan_time' => $invitation->attendance->scan_time->toIso8601String(),
                    ],
                ], 200);
            }

            $attendance = Attendance::create([
                'event_id' => $invitation->event_id,
                'invitation_id' => $invitation->id,
                'source' => 'invitation',
                'scanned_code' => $invitation->invitation_code,
                'guest_name' => $invitation->guest_name,
                'scanned_by' => $request->user()?->id,
                'scan_time' => now(),
            ]);

            ActivityLog::record(
                'attendance.checkin',
                "Check-in undangan {$invitation->guest_name} ({$invitation->invitation_code})",
                $request
            );

            return response()->json([
                'status' => 'checked_in',
                'message' => "Check-in berhasil untuk {$invitation->guest_name}.",
                'guest' => [
                    'name' => $invitation->guest_name,
                    'email' => $invitation->guest_email,
                    'organization' => $invitation->guest_organization,
                    'tier' => $invitation->ticket_tier,
                    'code' => $invitation->invitation_code,
                    'source' => 'invitation',
                    'event_name' => $invitation->event->event_name,
                    'scan_time' => $attendance->scan_time->toIso8601String(),
                ],
                'attendance' => $attendance->load(['event:id,event_name', 'scanner:id,name']),
            ]);
        }

        $registration = Registration::with(['event', 'attendance'])
            ->where('qr_code', $rawCode)
            ->first();

        if ($registration) {
            if ($registration->status !== 'approved') {
                return response()->json([
                    'status' => 'not_approved',
                    'message' => "Pendaftaran atas nama {$registration->name} belum disetujui (status: {$registration->status}).",
                ], 422);
            }

            if ($selectedEventId && (int) $registration->event_id !== (int) $selectedEventId) {
                return response()->json([
                    'status' => 'wrong_event',
                    'message' => "Tiket ini terdaftar untuk acara \"{$registration->event->event_name}\", bukan acara yang sedang dipilih.",
                ], 422);
            }

            if ($registration->attendance) {
                return response()->json([
                    'status' => 'already_checked_in',
                    'message' => "{$registration->name} sudah melakukan check-in sebelumnya.",
                    'guest' => [
                        'name' => $registration->name,
                        'email' => $registration->email,
                        'organization' => $registration->organization,
                        'tier' => 'Peserta Terdaftar',
                        'code' => $registration->qr_code,
                        'source' => 'registration',
                        'event_name' => $registration->event->event_name,
                        'scan_time' => $registration->attendance->scan_time->toIso8601String(),
                    ],
                ], 200);
            }

            $attendance = Attendance::create([
                'event_id' => $registration->event_id,
                'registration_id' => $registration->id,
                'source' => 'registration',
                'scanned_code' => $registration->qr_code,
                'guest_name' => $registration->name,
                'scanned_by' => $request->user()?->id,
                'scan_time' => now(),
            ]);

            ActivityLog::record(
                'attendance.checkin',
                "Check-in peserta {$registration->name} ({$registration->qr_code})",
                $request
            );

            return response()->json([
                'status' => 'checked_in',
                'message' => "Check-in berhasil untuk {$registration->name}.",
                'guest' => [
                    'name' => $registration->name,
                    'email' => $registration->email,
                    'organization' => $registration->organization,
                    'tier' => 'Peserta Terdaftar',
                    'code' => $registration->qr_code,
                    'source' => 'registration',
                    'event_name' => $registration->event->event_name,
                    'scan_time' => $attendance->scan_time->toIso8601String(),
                ],
                'attendance' => $attendance->load(['event:id,event_name', 'scanner:id,name']),
            ]);
        }

        return response()->json([
            'status' => 'not_found',
            'message' => "Kode tiket \"{$rawCode}\" tidak ditemukan di dalam sistem.",
        ], 404);
    }
}
