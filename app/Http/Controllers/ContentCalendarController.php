<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContentCalendarController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Content::class);

        $user = auth()->user();
        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
        $appTz = config('app.timezone', 'UTC');

        $month = $request->string('month')->trim()->value() ?: now($workspaceTz)->format('Y-m');
        try {
            $date = Carbon::createFromFormat('!Y-m', $month, $workspaceTz)->startOfMonth();
        } catch (\Throwable $e) {
            $date = now($workspaceTz)->startOfMonth();
        }

        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();

        // Visible calendar range converted cleanly from workspace timezone to DB/app timezone
        $startLocal = $date->copy()->startOfMonth()->subDays(7)->startOfDay();
        $endLocal = $date->copy()->endOfMonth()->addDays(7)->endOfDay();
        $start = $startLocal->copy()->setTimezone($appTz);
        $end = $endLocal->copy()->setTimezone($appTz);

        $eventsQuery = Content::with(['media', 'author', 'campaign'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('scheduled_at', [$start, $end])
                  ->orWhereBetween('published_at', [$start, $end]);
            });

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $eventsQuery->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhereIn('status', ['published', 'approved', 'scheduled']);
            });
        }

        if ($platform = $request->string('platform')->trim()->value()) {
            $eventsQuery->whereJsonContains('target_platforms', $platform);
        }

        if ($status = $request->string('status')->trim()->value()) {
            $eventsQuery->where('status', $status);
        }

        $events = $eventsQuery->orderByRaw('COALESCE(scheduled_at, published_at, created_at) ASC')->get();

        // Unscheduled queue: approved, submitted, or draft items ready to drag onto the calendar
        $unscheduledQuery = Content::with(['media', 'author', 'campaign'])
            ->whereNull('scheduled_at')
            ->whereIn('status', $user->hasAnyRole(['Super Admin', 'Admin'])
                ? ['approved', 'submitted', 'draft']
                : ['approved', 'draft']);

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $unscheduledQuery->where('user_id', $user->id);
        }

        $unscheduledItems = $unscheduledQuery
            ->latest('updated_at')
            ->limit(18)
            ->get();

        return view('calendar.index', compact(
            'events',
            'unscheduledItems',
            'date',
            'connectedAccounts',
            'workspaceTz'
        ));
    }

    public function events(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Content::class);

        $user = auth()->user();
        try {
            $startStr = $request->string('start')->trim()->value();
            $endStr = $request->string('end')->trim()->value();
            $start = $startStr !== '' ? Carbon::parse($startStr) : now()->startOfMonth();
            $end = $endStr !== '' ? Carbon::parse($endStr) : now()->endOfMonth();
        } catch (\Throwable $e) {
            $start = now()->startOfMonth();
            $end = now()->endOfMonth();
        }

        $query = Content::with(['media', 'author'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('scheduled_at', [$start, $end])
                  ->orWhereBetween('published_at', [$start, $end]);
            });

        if (!$user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhereIn('status', ['published', 'approved', 'scheduled']);
            });
        }

        $contents = $query->get();

        $data = $contents->map(function ($item) use ($user) {
            $eventDate = $item->scheduled_at ?? $item->published_at;
            return [
                'id' => $item->id,
                'title' => $item->title,
                'start' => $eventDate?->toIso8601String(),
                'status' => $item->status,
                'platforms' => $item->target_platforms,
                'url' => $user->can('update', $item) ? route('content.edit', $item) : route('calendar.index'),
                'thumbnail' => $item->media->first()?->thumbnail_url,
            ];
        });

        return response()->json($data);
    }

    public function reschedule(Request $request, Content $content): RedirectResponse|JsonResponse
    {
        Gate::authorize('schedule', $content);

        $isJson = $request->wantsJson() || $request->expectsJson();

        if (! in_array($content->status, ['scheduled', 'approved', 'publishing'], true)) {
            $msg = "Only scheduled or approved posts can be rescheduled cleanly (current status: {$content->status}).";
            if ($isJson) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
        ]);

        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
        $localWhen = Carbon::parse($validated['scheduled_at'], $workspaceTz);
        $utcScheduledAt = $localWhen->copy()->setTimezone(config('app.timezone', 'UTC'));

        $content->scheduled_at = $utcScheduledAt;
        $content->status = 'scheduled';
        $content->save();

        // Update corresponding publishing jobs (or keep any existing queued/scheduled job in sync)
        PublishingJob::where('content_id', $content->id)
            ->whereIn('status', ['scheduled', 'queued'])
            ->update([
                'scheduled_at' => $utcScheduledAt,
                'status' => 'scheduled',
            ]);

        $msg = "Post '{$content->title}' rescheduled to ".$localWhen->format('M d, Y h:i A');

        if ($isJson) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'event' => [
                    'id' => $content->id,
                    'date' => $localWhen->format('Y-m-d'),
                    'date_label' => $localWhen->format('D, M j'),
                    'time_label' => $localWhen->format('h:i A'),
                    'time_24' => $localWhen->format('H:i'),
                    'hour' => (int) $localWhen->format('G'),
                    'datetime_local' => $localWhen->format('Y-m-d\TH:i'),
                    'status' => $content->status,
                    'can_reschedule' => true,
                ],
            ]);
        }

        return back()->with('success', $msg);
    }
}

