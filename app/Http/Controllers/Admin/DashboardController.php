<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $totalEvents = Event::count();
        $activeEvents = Event::where('status', 'active')->count();
        $totalInvitations = Invitation::count();
        $approvedRegistrations = Registration::where('status', 'approved')->count();
        $pendingRegistrations = Registration::where('status', 'pending')->count();
        $totalPasses = $totalInvitations + $approvedRegistrations;
        $totalCheckins = Attendance::count();
        $attendanceRate = $totalPasses > 0 ? round(($totalCheckins / $totalPasses) * 100, 1) : 0;

        $trendDays = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = Carbon::today()->subDays($daysAgo);
            $count = Attendance::whereDate('scan_time', $date)->count();

            return [
                'date' => $date->format('d M'),
                'full_date' => $date->toDateString(),
                'checkins' => $count,
            ];
        })->values();

        $eventBreakdown = Event::query()
            ->withCount([
                'invitations',
                'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
                'attendances',
            ])
            ->orderByDesc('event_date')
            ->limit(6)
            ->get()
            ->map(function (Event $event) {
                $totalGuests = $event->invitations_count + $event->approved_registrations_count;

                return [
                    'id' => $event->id,
                    'name' => $event->event_name,
                    'short_name' => mb_strlen($event->event_name) > 22
                        ? mb_substr($event->event_name, 0, 22).'...'
                        : $event->event_name,
                    'total_guests' => $totalGuests,
                    'checked_in' => $event->attendances_count,
                    'rate' => $totalGuests > 0 ? round(($event->attendances_count / $totalGuests) * 100, 1) : 0,
                    'status' => $event->status,
                    'event_date' => $event->event_date?->format('Y-m-d'),
                ];
            });

        $recentCheckins = Attendance::query()
            ->with(['event:id,event_name', 'scanner:id,name'])
            ->latest('scan_time')
            ->limit(8)
            ->get();

        $pendingQueue = Registration::query()
            ->with('event:id,event_name')
            ->where('status', 'pending')
            ->latest('registered_at')
            ->limit(5)
            ->get();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_events' => $totalEvents,
                'active_events' => $activeEvents,
                'total_passes' => $totalPasses,
                'total_invitations' => $totalInvitations,
                'approved_registrations' => $approvedRegistrations,
                'pending_registrations' => $pendingRegistrations,
                'total_checkins' => $totalCheckins,
                'attendance_rate' => $attendanceRate,
            ],
            'trendDays' => $trendDays,
            'eventBreakdown' => $eventBreakdown,
            'recentCheckins' => $recentCheckins,
            'pendingQueue' => $pendingQueue,
        ]);
    }
}
