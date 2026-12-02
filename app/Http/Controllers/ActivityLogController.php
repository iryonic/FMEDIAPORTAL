<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        if (!auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Unauthorized access to activity audit logs.');
        }

        $query = ActivityLog::with('user')->latest();

        if ($event = $request->input('event')) {
            $query->where('event', $event);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $distinctEvents = ActivityLog::select('event')->distinct()->pluck('event');

        return view('activity.index', compact('logs', 'distinctEvents'));
    }
}

