<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $events = Event::query()
            ->withCount([
                'invitations',
                'registrations',
                'registrations as approved_registrations_count' => fn ($q) => $q->where('status', 'approved'),
                'registrations as pending_registrations_count' => fn ($q) => $q->where('status', 'pending'),
                'attendances',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('event_name', 'like', "%{$search}%")
                        ->orWhere('event_location', 'like', "%{$search}%")
                        ->orWhere('organizer', 'like', "%{$search}%");
                });
            })
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByDesc('event_date')
            ->get();

        return Inertia::render('Admin/Events', [
            'events' => $events,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'event_date' => ['required', 'date'],
            'event_time' => ['required', 'string'],
            'event_end_time' => ['nullable', 'string'],
            'event_location' => ['required', 'string', 'max:255'],
            'event_description' => ['nullable', 'string', 'max:2000'],
            'quota' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:active,draft,completed'],
            'registration_open' => ['boolean'],
        ]);

        $event = Event::create([
            ...$validated,
            'quota' => $validated['quota'] ?? 0,
            'registration_open' => (bool) ($validated['registration_open'] ?? true),
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record('event.create', "Membuat acara: {$event->event_name}", $request);

        return back()->with('success', "Acara \"{$event->event_name}\" berhasil dibuat.");
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'event_date' => ['required', 'date'],
            'event_time' => ['required', 'string'],
            'event_end_time' => ['nullable', 'string'],
            'event_location' => ['required', 'string', 'max:255'],
            'event_description' => ['nullable', 'string', 'max:2000'],
            'quota' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'in:active,draft,completed'],
            'registration_open' => ['boolean'],
        ]);

        $event->update([
            ...$validated,
            'quota' => $validated['quota'] ?? 0,
            'registration_open' => (bool) ($validated['registration_open'] ?? false),
        ]);

        ActivityLog::record('event.update', "Memperbarui acara: {$event->event_name}", $request);

        return back()->with('success', "Acara \"{$event->event_name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $name = $event->event_name;
        $event->delete();

        ActivityLog::record('event.delete', "Menghapus acara: {$name}", $request);

        return back()->with('success', "Acara \"{$name}\" telah dihapus.");
    }
}
