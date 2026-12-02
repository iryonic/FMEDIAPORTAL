<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $date = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();

        // Get all posts scheduled or published in visible month range
        $start = $date->copy()->startOfMonth()->subDays(7);
        $end = $date->copy()->endOfMonth()->addDays(7);

        $eventsQuery = Content::with(['media', 'author', 'campaign'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('scheduled_at', [$start, $end])
                  ->orWhereBetween('published_at', [$start, $end]);
            });

        if ($platform = $request->input('platform')) {
            $eventsQuery->whereJsonContains('target_platforms', $platform);
        }

        if ($status = $request->input('status')) {
            $eventsQuery->where('status', $status);
        }

        $events = $eventsQuery->get();

        return view('calendar.index', compact('events', 'date', 'connectedAccounts'));
    }

    public function events(Request $request): JsonResponse
    {
        $start = Carbon::parse($request->input('start', now()->startOfMonth()));
        $end = Carbon::parse($request->input('end', now()->endOfMonth()));

        $contents = Content::with(['media', 'author'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('scheduled_at', [$start, $end])
                  ->orWhereBetween('published_at', [$start, $end]);
            })
            ->get();

        $data = $contents->map(function ($item) {
            $eventDate = $item->scheduled_at ?? $item->published_at;
            return [
                'id' => $item->id,
                'title' => $item->title,
                'start' => $eventDate?->toIso8601String(),
                'status' => $item->status,
                'platforms' => $item->target_platforms,
                'url' => route('content.edit', $item),
                'thumbnail' => $item->media->first()?->thumbnail_url,
            ];
        });

        return response()->json($data);
    }

    public function reschedule(Request $request, Content $content): RedirectResponse
    {
        if (auth()->user()->hasRole('Creator')) {
            abort(403, 'Creators cannot independently reschedule content.');
        }

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date'],
        ]);

        $content->scheduled_at = $validated['scheduled_at'];
        $content->status = 'scheduled';
        $content->save();

        // Update corresponding publishing jobs
        PublishingJob::where('content_id', $content->id)
            ->whereIn('status', ['scheduled', 'queued'])
            ->update([
                'scheduled_at' => $validated['scheduled_at'],
                'status' => 'scheduled',
            ]);

        return back()->with('success', "Post '{$content->title}' rescheduled to " . Carbon::parse($validated['scheduled_at'])->format('M d, Y h:i A'));
    }
}

