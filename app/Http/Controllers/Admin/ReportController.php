<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Invitation;
use App\Models\Registration;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $eventId = $request->query('event_id', 'all');
        $source = (string) $request->query('source', 'all');
        $search = trim((string) $request->query('search', ''));

        $attendances = Attendance::query()
            ->with(['event:id,event_name,event_date', 'scanner:id,name', 'invitation:id,ticket_tier,guest_email,guest_organization', 'registration:id,email,organization'])
            ->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))
            ->when($source !== 'all', fn ($q) => $q->where('source', $source))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('guest_name', 'like', "%{$search}%")
                        ->orWhere('scanned_code', 'like', "%{$search}%");
                });
            })
            ->latest('scan_time')
            ->paginate(25)
            ->withQueryString();

        $events = Event::orderByDesc('event_date')->get(['id', 'event_name', 'event_date']);

        $totalPassesQuery = ($eventId && $eventId !== 'all')
            ? Invitation::where('event_id', $eventId)->count() + Registration::where('event_id', $eventId)->where('status', 'approved')->count()
            : Invitation::count() + Registration::where('status', 'approved')->count();

        $totalCheckinsQuery = Attendance::query()
            ->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))
            ->count();

        return Inertia::render('Admin/Reports', [
            'attendances' => $attendances,
            'events' => $events,
            'summary' => [
                'total_passes' => $totalPassesQuery,
                'total_checkins' => $totalCheckinsQuery,
                'attendance_rate' => $totalPassesQuery > 0 ? round(($totalCheckinsQuery / $totalPassesQuery) * 100, 1) : 0,
                'by_invitation' => Attendance::query()->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))->where('source', 'invitation')->count(),
                'by_registration' => Attendance::query()->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))->where('source', 'registration')->count(),
            ],
            'filters' => [
                'event_id' => $eventId ?: 'all',
                'source' => $source,
                'search' => $search,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $eventId = $request->query('event_id', 'all');
        $source = (string) $request->query('source', 'all');

        $rows = Attendance::query()
            ->with(['event:id,event_name,event_date', 'scanner:id,name', 'invitation:id,guest_email,guest_organization,ticket_tier', 'registration:id,email,organization'])
            ->when($eventId && $eventId !== 'all', fn ($q) => $q->where('event_id', $eventId))
            ->when($source !== 'all', fn ($q) => $q->where('source', $source))
            ->latest('scan_time')
            ->get();

        $filename = 'laporan-kehadiran-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens Indonesian characters cleanly
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode Tiket', 'Nama Tamu', 'Email', 'Instansi', 'Acara', 'Sumber', 'Kategori', 'Waktu Check-In', 'Petugas']);

            foreach ($rows as $row) {
                $email = $row->invitation?->guest_email ?? $row->registration?->email ?? '-';
                $org = $row->invitation?->guest_organization ?? $row->registration?->organization ?? '-';
                $tier = $row->invitation?->ticket_tier ?? 'Peserta Terdaftar';

                fputcsv($out, [
                    $row->scanned_code,
                    $row->guest_name,
                    $email,
                    $org,
                    $row->event?->event_name ?? '-',
                    $row->source === 'invitation' ? 'Undangan' : 'Registrasi Online',
                    $tier,
                    $row->scan_time?->format('Y-m-d H:i:s'),
                    $row->scanner?->name ?? 'Sistem',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
