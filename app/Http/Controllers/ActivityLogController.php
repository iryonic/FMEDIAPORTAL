<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Unauthorized access to activity audit logs.');
        }

        $query = ActivityLog::with('user')->latest();

        if ($event = $request->string('event')->trim()->value()) {
            $query->where('event', $event);
        }

        if ($userId = $request->integer('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('description', 'like', "%{$escaped}%")
                    ->orWhere('ip_address', 'like', "%{$escaped}%");
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $distinctEvents = ActivityLog::select('event')->distinct()->pluck('event');
        $totalLogCount = ActivityLog::count();
        $nonPurgeLogCount = ActivityLog::where('event', '!=', 'activity_logs_cleared')->count();

        return view('activity.index', compact('logs', 'distinctEvents', 'totalLogCount', 'nonPurgeLogCount'));
    }

    public function clear(Request $request): RedirectResponse
    {
        if (! auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Only Super Admins can clear activity audit logs.');
        }

        $validated = $request->validate([
            'scope' => ['required', 'in:older_30,older_7,all'],
            'wipe_purge_record' => ['nullable', 'boolean'],
        ]);

        $scope = $validated['scope'];
        $nonPurgeBefore = ActivityLog::where('event', '!=', 'activity_logs_cleared')->count();

        $deleted = match ($scope) {
            'older_30' => ActivityLog::where('created_at', '<', now()->subDays(30))->delete(),
            'older_7' => ActivityLog::where('created_at', '<', now()->subDays(7))->delete(),
            'all' => ActivityLog::query()->delete(),
        };

        $scopeLabel = match ($scope) {
            'older_30' => 'older than 30 days',
            'older_7' => 'older than 7 days',
            'all' => 'all prior entries',
        };

        $shouldSkipGovernanceRow = $scope === 'all'
            && ($request->boolean('wipe_purge_record') || $nonPurgeBefore === 0);

        if (! $shouldSkipGovernanceRow) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'event' => 'activity_logs_cleared',
                'description' => "Cleared {$deleted} activity log entries ({$scopeLabel}).",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return redirect()->route('activity.index')->with(
            'success',
            $deleted > 0
                ? "Cleared {$deleted} audit log ".($deleted === 1 ? 'entry' : 'entries')." ({$scopeLabel}).".($shouldSkipGovernanceRow ? ' Audit trail is now empty.' : '')
                : "No activity log entries matched '{$scopeLabel}'."
        );
    }
}
