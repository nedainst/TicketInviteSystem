<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $action = (string) $request->query('action', 'all');

        $logs = ActivityLog::query()
            ->with('user:id,name,username,role')
            ->when($action !== 'all', fn ($q) => $q->where('action', $action))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $actions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return Inertia::render('Admin/ActivityLogs', [
            'logs' => $logs,
            'actions' => $actions,
            'filters' => [
                'search' => $search,
                'action' => $action,
            ],
        ]);
    }
}
