<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Services\Social\PublishingManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublishingQueueController extends Controller
{
    protected PublishingManager $publishingManager;

    public function __construct(PublishingManager $publishingManager)
    {
        $this->publishingManager = $publishingManager;
    }

    public function index(Request $request): View
    {
        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount'])
            ->whereIn('status', ['queued', 'processing', 'scheduled'])
            ->orderBy('scheduled_at');

        if ($platform = $request->input('platform')) {
            $query->where('platform_slug', $platform);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $jobs = $query->paginate(15)->withQueryString();
        $connectedAccounts = SocialAccount::all();

        return view('publishing.queue', compact('jobs', 'connectedAccounts'));
    }

    public function published(Request $request): View
    {
        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount', 'metrics'])
            ->where('status', 'published')
            ->latest('published_at');

        if ($platform = $request->input('platform')) {
            $query->where('platform_slug', $platform);
        }

        $publishedJobs = $query->paginate(15)->withQueryString();

        return view('publishing.published', compact('publishedJobs'));
    }

    public function failed(Request $request): View
    {
        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount'])
            ->where('status', 'failed')
            ->latest('updated_at');

        if ($platform = $request->input('platform')) {
            $query->where('platform_slug', $platform);
        }

        $failedJobs = $query->paginate(15)->withQueryString();

        return view('publishing.failed', compact('failedJobs'));
    }

    public function retry(PublishingJob $job): RedirectResponse
    {
        if (auth()->user()->hasRole('Creator')) {
            abort(403, 'Creators are not authorized to retry publishing jobs.');
        }

        $result = $this->publishingManager->retryJob($job);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'publishing_job_retried',
            'description' => "Retried publishing job #{$job->id} for {$job->platform_slug}.",
            'subject_type' => PublishingJob::class,
            'subject_id' => $job->id,
        ]);

        return back()->with('success', $result['message']);
    }

    public function cancel(PublishingJob $job): RedirectResponse
    {
        if (auth()->user()->hasRole('Creator')) {
            abort(403, 'Creators are not authorized to cancel publishing jobs.');
        }

        $result = $this->publishingManager->cancelJob($job);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'publishing_job_cancelled',
            'description' => "Cancelled publishing job #{$job->id} for {$job->platform_slug}.",
            'subject_type' => PublishingJob::class,
            'subject_id' => $job->id,
        ]);

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}

