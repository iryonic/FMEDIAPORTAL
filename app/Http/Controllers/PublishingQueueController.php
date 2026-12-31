<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\PublishingManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        $user = auth()->user();
        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount'])
            ->whereHas('content')
            ->whereIn('status', ['queued', 'processing', 'scheduled', 'manual_action_required'])
            ->orderBy('scheduled_at')
            ->orderBy('id');

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->whereHas('content', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($platform = $request->string('platform')->trim()->value()) {
            $query->where('platform_slug', $platform);
        }

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }

        $jobs = $query->paginate(15)->withQueryString();
        $connectedAccounts = SocialAccount::all();

        $initialJobsPayload = $jobs->getCollection()
            ->map(fn (PublishingJob $job) => $this->serializeQueueJob($job, $workspaceTz, $user))
            ->values()
            ->all();

        $queueStats = $this->buildQueueStats($user);

        return view('publishing.queue', compact(
            'jobs',
            'connectedAccounts',
            'workspaceTz',
            'initialJobsPayload',
            'queueStats'
        ));
    }

    public function status(Request $request): JsonResponse
    {
        $user = auth()->user();
        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        $trackedIds = collect(explode(',', (string) $request->input('tracked_ids', '')))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50)
            ->values();

        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount'])
            ->whereHas('content')
            ->where(function ($q) use ($trackedIds) {
                $q->whereIn('status', ['queued', 'processing', 'scheduled', 'manual_action_required']);
                if ($trackedIds->isNotEmpty()) {
                    $q->orWhereIn('id', $trackedIds->all());
                }
            })
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->limit(50);

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->whereHas('content', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($platform = $request->string('platform')->trim()->value()) {
            $query->where('platform_slug', $platform);
        }

        $jobsPayload = $query->get()
            ->map(fn (PublishingJob $job) => $this->serializeQueueJob($job, $workspaceTz, $user))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'jobs' => $jobsPayload,
            'stats' => $this->buildQueueStats($user),
            'server_time' => now()->copy()->timezone($workspaceTz)->format('h:i:s A T'),
        ]);
    }

    public function processJob(Request $request, PublishingJob $job): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $job->loadMissing(['content.author', 'content.media', 'socialAccount']);

        if (! $this->canOperateOnJob($user, $job)) {
            abort(403, 'You are not authorized to process this publishing job.');
        }

        $force = $request->boolean('force');
        if ($force && ! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Only administrators can dispatch scheduled broadcasts early.');
        }

        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        if ($job->status === 'scheduled' && $job->scheduled_at && $job->scheduled_at->isFuture() && ! $force) {
            $msg = 'Scheduled for '.$job->scheduled_at->copy()->timezone($workspaceTz)->format('M d, Y h:i A T').'.';
            if ($request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'skipped' => true,
                    'message' => $msg,
                    'job' => $this->serializeQueueJob($job, $workspaceTz, $user),
                    'stats' => $this->buildQueueStats($user),
                ], 422);
            }

            return back()->with('error', $msg);
        }

        if ($job->status === 'scheduled') {
            $job->update(['status' => 'queued', 'locked_at' => null]);
        }

        $result = $this->publishingManager->executeJob($job);
        $fresh = $job->fresh(['content.author', 'content.media', 'socialAccount']) ?? $job;

        if (! ($result['skipped'] ?? false)) {
            ActivityLog::create([
                'user_id' => $user->id,
                'event' => 'publishing_job_processed',
                'description' => ($result['success'] ?? false)
                    ? "Published job #{$fresh->id} to {$fresh->platform_slug}."
                    : "Attempt #{$fresh->attempts} failed for job #{$fresh->id} ({$fresh->platform_slug}): ".($fresh->error_message ?? 'Unknown error'),
                'subject_type' => PublishingJob::class,
                'subject_id' => $fresh->id,
            ]);
        }

        $message = ($result['success'] ?? false)
            ? "Published '".($fresh->content?->title ?? 'Post')."' to ".ucfirst($fresh->platform_slug).'.'
            : ($result['error'] ?? $fresh->error_message ?? 'Publishing attempt did not succeed.');

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => (bool) ($result['success'] ?? false),
                'skipped' => (bool) ($result['skipped'] ?? false),
                'message' => $message,
                'job' => $this->serializeQueueJob($fresh, $workspaceTz, $user),
                'stats' => $this->buildQueueStats($user),
            ]);
        }

        return back()->with(($result['success'] ?? false) ? 'success' : 'error', $message);
    }

    public function processQueued(Request $request): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        $dueQuery = PublishingJob::with(['content.author', 'content.media', 'socialAccount'])
            ->whereHas('content', fn ($q) => $q->whereIn('status', ['publishing', 'scheduled', 'partially_published', 'approved']))
            ->where(function ($q) {
                $q->where('status', 'queued')
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'scheduled')
                            ->where(fn ($t) => $t->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()));
                    });
            })
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->limit(10);

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $dueQuery->whereHas('content', fn ($q) => $q->where('user_id', $user->id));
        }

        $dueJobs = $dueQuery->get();
        $succeeded = 0;
        $failed = 0;
        $processedJobs = [];

        foreach ($dueJobs as $job) {
            if ($job->status === 'scheduled') {
                $job->update(['status' => 'queued', 'locked_at' => null]);
            }

            $res = $this->publishingManager->executeJob($job);
            if (! ($res['skipped'] ?? false)) {
                if ($res['success'] ?? false) {
                    $succeeded++;
                } else {
                    $failed++;
                }
            }

            $fresh = $job->fresh(['content.author', 'content.media', 'socialAccount']) ?? $job;
            $processedJobs[] = $this->serializeQueueJob($fresh, $workspaceTz, $user);
        }

        $message = ($succeeded + $failed) === 0
            ? 'No due queued jobs needed execution.'
            : 'Processed '.($succeeded + $failed)." job(s): {$succeeded} published, {$failed} failed.";

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'succeeded' => $succeeded,
                'failed' => $failed,
                'jobs' => $processedJobs,
                'stats' => $this->buildQueueStats($user),
                'message' => $message,
            ]);
        }

        return back()->with($failed > 0 && $succeeded === 0 ? 'error' : 'success', $message);
    }

    public function published(Request $request): View
    {
        $user = auth()->user();
        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount', 'metrics'])
            ->whereHas('content')
            ->where('status', 'published')
            ->latest('published_at');

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->whereHas('content', fn ($q) => $q->where('user_id', $user->id));
        }

        if ($platform = $request->string('platform')->trim()->value()) {
            $query->where('platform_slug', $platform);
        }

        if ($contentType = $request->string('content_type')->trim()->value()) {
            $query->whereHas('content', fn ($q) => $q->where('content_type', $contentType));
        }

        if ($search = $request->string('search')->trim()->value()) {
            $query->whereHas('content', fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhere('default_caption', 'like', "%{$search}%"));
        }

        $publishedJobs = $query->paginate(15)->withQueryString();

        return view('publishing.published', compact('publishedJobs', 'workspaceTz'));
    }

    public function failed(Request $request): View
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Failed publishing diagnostics are restricted to administrators.');
        }

        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        $query = PublishingJob::with(['content.author', 'content.media', 'socialAccount'])
            ->where('status', 'failed')
            ->latest('updated_at');

        if ($platform = $request->string('platform')->trim()->value()) {
            $query->where('platform_slug', $platform);
        }

        $failedJobs = $query->paginate(15)->withQueryString();

        return view('publishing.failed', compact('failedJobs', 'workspaceTz'));
    }

    public function retry(PublishingJob $job): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Creators are not authorized to retry publishing jobs.');
        }

        $result = $this->publishingManager->retryJob($job);

        if ($result['success']) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'event' => 'publishing_job_retried',
                'description' => "Retried publishing job #{$job->id} for {$job->platform_slug}.",
                'subject_type' => PublishingJob::class,
                'subject_id' => $job->id,
            ]);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function cancel(PublishingJob $job): RedirectResponse
    {
        if (! auth()->user()->hasAnyRole(['Super Admin', 'Admin'])) {
            abort(403, 'Creators are not authorized to cancel publishing jobs.');
        }

        $result = $this->publishingManager->cancelJob($job);

        if ($result['success']) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'event' => 'publishing_job_cancelled',
                'description' => "Cancelled publishing job #{$job->id} for {$job->platform_slug}.",
                'subject_type' => PublishingJob::class,
                'subject_id' => $job->id,
            ]);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function completeManual(Request $request, PublishingJob $job): JsonResponse|RedirectResponse
    {
        $user = auth()->user();
        $job->loadMissing(['content', 'socialAccount']);

        if (! $this->canOperateOnJob($user, $job)) {
            abort(403, 'You are not authorized to confirm manual publication for this job.');
        }

        $validated = $request->validate([
            'external_post_url' => ['nullable', 'url:http,https', 'max:500'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
        $result = $this->publishingManager->completeManualJob(
            $job,
            $user,
            $validated['external_post_url'] ?? null,
            $validated['notes'] ?? null
        );

        $fresh = $job->fresh(['content.author', 'content.media', 'socialAccount']) ?? $job;

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => (bool) ($result['success'] ?? false),
                'message' => $result['message'] ?? 'Manual status confirmed.',
                'job' => $this->serializeQueueJob($fresh, $workspaceTz, $user),
                'stats' => $this->buildQueueStats($user),
            ], ($result['success'] ?? false) ? 200 : 422);
        }

        return back()->with(($result['success'] ?? false) ? 'success' : 'error', $result['message'] ?? 'Updated.');
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'action' => ['required', 'in:process,retry,cancel,duplicate'],
            'job_ids' => ['required', 'array', 'min:1'],
            'job_ids.*' => ['integer', 'exists:publishing_jobs,id'],
        ]);

        $action = $validated['action'];
        $jobs = PublishingJob::with(['content.media', 'socialAccount'])
            ->whereIn('id', $validated['job_ids'])
            ->get();

        $processed = 0;
        $skipped = 0;

        if ($action === 'duplicate') {
            if (! $user->can('content.create')) {
                abort(403, 'You are not authorized to duplicate posts.');
            }
            $contentIds = $jobs->pluck('content_id')->filter()->unique();
            $contents = Content::with('media')->whereIn('id', $contentIds)->get();
            foreach ($contents as $src) {
                $copy = $src->replicate(['status', 'scheduled_at', 'approved_by', 'approved_at', 'published_at']);
                $copy->user_id = $user->id;
                $copy->title = Str::limit(($src->title ?: 'Post').' (Copy)', 240);
                $copy->status = 'draft';
                $copy->save();
                foreach ($src->media as $idx => $m) {
                    $copy->media()->attach($m->id, ['sort_order' => $m->pivot->sort_order ?? $idx]);
                    $m->increment('usage_count');
                }
                $processed++;
            }

            return redirect()->route('content.drafts')->with('success', "Created {$processed} draft copy(ies) in Drafts.");
        }

        foreach ($jobs as $job) {
            if ($action === 'process') {
                if (! $this->canOperateOnJob($user, $job) || ! in_array($job->status, ['queued', 'scheduled', 'failed'], true)) {
                    $skipped++;

                    continue;
                }
                if ($job->status === 'scheduled' && $job->scheduled_at && $job->scheduled_at->isFuture() && ! $user->hasAnyRole(['Super Admin', 'Admin'])) {
                    $skipped++;

                    continue;
                }
                if ($job->status === 'scheduled') {
                    $job->update(['status' => 'queued', 'locked_at' => null]);
                }
                $res = $this->publishingManager->executeJob($job);
                ($res['success'] ?? false) ? $processed++ : $skipped++;

                continue;
            }

            if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
                abort(403, 'Only Admins or Super Admins can retry or cancel publishing jobs in bulk.');
            }

            if ($action === 'retry') {
                $res = $this->publishingManager->retryJob($job);
                ($res['success'] ?? false) ? $processed++ : $skipped++;
            } else {
                $res = $this->publishingManager->cancelJob($job);
                ($res['success'] ?? false) ? $processed++ : $skipped++;
            }
        }

        ActivityLog::create([
            'user_id' => $user->id,
            'event' => 'publishing_bulk_action',
            'description' => "Applied bulk queue action '{$action}' ({$processed} succeeded, {$skipped} skipped).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $label = match ($action) {
            'process' => 'Published',
            'retry' => 'Re-queued',
            'cancel' => 'Cancelled',
        };
        $msg = "{$label} {$processed} publishing job(s).";
        if ($skipped > 0) {
            $msg .= " {$skipped} job(s) skipped.";
        }

        return back()->with($processed > 0 ? 'success' : 'warning', $msg);
    }

    private function canOperateOnJob(User $user, PublishingJob $job): bool
    {
        if (! $job->content) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return true;
        }

        if ((int) $job->content->user_id !== (int) $user->id) {
            return false;
        }

        return in_array($job->content->status, ['publishing', 'scheduled', 'partially_published', 'approved'], true);
    }

    private function buildQueueStats(User $user): array
    {
        $base = PublishingJob::query()->whereHas('content');
        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $base->whereHas('content', fn ($q) => $q->where('user_id', $user->id));
        }

        $queued = (clone $base)->where('status', 'queued')->count();
        $processing = (clone $base)->where('status', 'processing')->count();
        $scheduled = (clone $base)->where('status', 'scheduled')->count();
        $manualPending = (clone $base)->where('status', 'manual_action_required')->count();
        $due = (clone $base)
            ->where(function ($q) {
                $q->where('status', 'queued')
                    ->orWhere(function ($sub) {
                        $sub->where('status', 'scheduled')
                            ->where(fn ($t) => $t->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now()));
                    });
            })
            ->count();

        return [
            'queued' => $queued,
            'processing' => $processing,
            'scheduled' => $scheduled,
            'manual_pending' => $manualPending,
            'due' => $due,
        ];
    }

    private function serializeQueueJob(PublishingJob $job, string $workspaceTz, User $user): array
    {
        $platformLabels = [
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
            'youtube' => 'YouTube',
            'twitter' => 'X (Twitter)',
            'tiktok' => 'TikTok',
            'threads' => 'Threads',
            'whatsapp' => 'WhatsApp',
        ];
        $platformLabel = $platformLabels[$job->platform_slug] ?? ucfirst((string) $job->platform_slug);

        $mediaCount = $job->content?->media?->count() ?? 0;
        $firstMedia = $job->content?->media?->first();
        $hasVideo = $firstMedia?->is_video ?? false;
        $isDue = ! $job->scheduled_at || $job->scheduled_at->lte(now());

        $scheduledLabel = $job->scheduled_at
            ? $job->scheduled_at->copy()->timezone($workspaceTz)->format('M d, Y • h:i A')
            : 'Immediate';

        $publishedLabel = $job->published_at
            ? $job->published_at->copy()->timezone($workspaceTz)->format('M d, Y • h:i A')
            : null;

        [$progressPercent, $stageLabel] = match ($job->status) {
            'published' => [100, "Published live to {$platformLabel}".($publishedLabel ? " ({$publishedLabel})" : '')],
            'manual_action_required' => [65, 'Manual action required — open publishing kit to post & confirm'],
            'failed' => [100, "Failed after {$job->attempts}/{$job->max_attempts} attempt(s)"],
            'cancelled' => [0, 'Cancelled'],
            'processing' => [
                75,
                $hasVideo
                    ? "Uploading video & publishing to {$platformLabel}..."
                    : ($mediaCount > 0
                        ? "Uploading media & posting to {$platformLabel}..."
                        : "Sending post to {$platformLabel}..."),
            ],
            'scheduled' => [
                $isDue ? 25 : 14,
                $isDue
                    ? "Schedule window reached — ready to dispatch to {$platformLabel}"
                    : "Waiting for {$scheduledLabel}",
            ],
            default => [
                $job->attempts > 0 ? 45 : 28,
                $job->attempts > 0
                    ? "Attempt {$job->attempts}/{$job->max_attempts} didn't complete — ready to retry"
                    : "Queued — waiting to send to {$platformLabel}",
            ],
        };

        $safeExternalUrl = null;
        if (is_string($job->external_post_url)) {
            $trimmedUrl = trim($job->external_post_url);
            if (str_starts_with($trimmedUrl, 'https://') || str_starts_with($trimmedUrl, 'http://')) {
                $safeExternalUrl = $trimmedUrl;
            }
        }

        $isAuthIssue = (bool) ($job->socialAccount?->isDemoPlaceholder())
            || str_contains(strtolower((string) $job->error_message), 'placeholder token')
            || str_contains(strtolower((string) $job->error_message), 'oauth')
            || str_contains(strtolower((string) $job->error_message), 're-authorize');

        $connectUrl = null;
        if ($isAuthIssue) {
            $connectUrl = $user->hasRole('Super Admin')
                ? route('social.connect', $job->platform_slug)
                : ($user->hasRole('Admin') ? route('social.accounts') : null);
        }

        $captionCopy = '';
        $hashtagsCopy = '';
        if ($job->content && $job->socialAccount) {
            $captionCopy = $job->content->getEffectiveCaptionForAccount($job->socialAccount);
            $hashtagsCopy = $job->content->getEffectiveHashtagsForAccount($job->socialAccount);
        } elseif ($job->content) {
            $captionCopy = $job->content->getEffectiveCaption($job->platform_slug);
            $hashtagsCopy = $job->content->getEffectiveHashtags($job->platform_slug);
        }

        $mediaItems = $job->content?->media?->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->original_name,
            'url' => $m->url,
            'thumbnail_url' => $m->thumbnail_url,
            'is_video' => (bool) $m->is_video,
        ])->values()->all() ?? [];

        return [
            'id' => $job->id,
            'title' => $job->content?->title ?? 'Untitled post',
            'author' => $job->content?->author?->name ?? 'Former Staff',
            'account_name' => $job->socialAccount?->account_name ?? 'Official channel',
            'account_username' => $job->socialAccount?->account_username ?? '',
            'platform_slug' => $job->platform_slug,
            'platform_label' => $platformLabel,
            'delivery_mode' => $job->delivery_mode ?? 'api',
            'intended_format' => $job->intended_format,
            'manual_instructions' => $job->manual_instructions,
            'caption_copy' => trim($captionCopy.($hashtagsCopy !== '' ? "\n\n".$hashtagsCopy : '')),
            'media_items' => $mediaItems,
            'status' => $job->status,
            'attempts' => (int) $job->attempts,
            'max_attempts' => max(1, (int) $job->max_attempts),
            'has_media' => $mediaCount > 0,
            'media_count' => $mediaCount,
            'has_video' => (bool) $hasVideo,
            'is_due' => $isDue,
            'scheduled_label' => $scheduledLabel,
            'published_label' => $publishedLabel,
            'error_message' => $job->error_message,
            'is_auth_error' => $isAuthIssue,
            'connect_url' => $connectUrl,
            'connect_label' => $user->hasRole('Super Admin') ? "Authorize {$platformLabel}" : 'Open Social Accounts',
            'external_post_url' => $safeExternalUrl,
            'progress_percent' => $progressPercent,
            'stage_label' => $stageLabel,
            'can_cancel' => $user->hasAnyRole(['Super Admin', 'Admin']) && in_array($job->status, ['scheduled', 'queued', 'manual_action_required'], true),
            'can_run' => $this->canOperateOnJob($user, $job) && in_array($job->status, ['queued', 'scheduled', 'failed'], true),
            'can_complete_manual' => $this->canOperateOnJob($user, $job) && ($job->delivery_mode === 'manual' || $job->status === 'manual_action_required') && ! in_array($job->status, ['published', 'cancelled'], true),
            'is_admin' => $user->hasAnyRole(['Super Admin', 'Admin']),
            'process_url' => route('publishing.process', $job),
            'cancel_url' => route('publishing.cancel', $job),
            'retry_url' => route('publishing.retry', $job),
            'complete_manual_url' => route('publishing.complete-manual', $job),
        ];
    }
}
