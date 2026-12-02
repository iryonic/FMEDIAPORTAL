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
        $month = $request->string('month')->trim()->value() ?: now()->format('Y-m');
        try {
            $date = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
        } catch (\Throwable $e) {
            $date = now()->startOfMonth();
        }

        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();

        // Get all posts scheduled or published in visible month range
        $start = $date->copy()->startOfMonth()->subDays(7);
        $end = $date->copy()->endOfMonth()->addDays(7);

        $eventsQuery = Content::with(['media', 'author', 'campaign'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('scheduled_at', [$start, $end])
                  ->orWhereBetween('published_at', [$start, $end]);
            });

        if (!$user->hasAnyRole(['Super Admin', 'Admin'])) {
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

        $events = $eventsQuery->get();

        return view('calendar.index', compact('events', 'date', 'connectedAccounts'));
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

    public function reschedule(Request $request, Content $content): RedirectResponse
    {
        Gate::authorize('schedule', $content);

        if (!in_array($content->status, ['scheduled', 'approved', 'publishing'], true)) {
            return back()->with('error', "Only scheduled or approved posts can be rescheduled cleanly (current status: {$content->status}).");
        }

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
        ]);

        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
        $utcScheduledAt = Carbon::parse($validated['scheduled_at'], $workspaceTz)
            ->setTimezone(config('app.timezone', 'UTC'));

        $content->scheduled_at = $utcScheduledAt;
        $content->status = 'scheduled';
        $content->save();

        // Update corresponding publishing jobs
        PublishingJob::where('content_id', $content->id)
            ->whereIn('status', ['scheduled', 'queued'])
            ->update([
                'scheduled_at' => $utcScheduledAt,
                'status' => 'scheduled',
            ]);

        return back()->with('success', "Post '{$content->title}' rescheduled to " . $utcScheduledAt->copy()->timezone($workspaceTz)->format('M d, Y h:i A'));
    }
}

