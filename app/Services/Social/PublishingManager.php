<?php

namespace App\Services\Social;

use App\Jobs\PublishContentToSocialJob;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\ContentApproval;
use App\Models\ContentStatusHistory;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialPostMetric;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PublishingManager
{
    protected SocialAccountManager $accountManager;

    public function __construct(SocialAccountManager $accountManager)
    {
        $this->accountManager = $accountManager;
    }

    /**
     * Dispatch content to all targeted social accounts
     */
    public function dispatchContent(Content $content, bool $immediate = false): array
    {
        $targets = $content->target_platforms ?? [];
        if (empty($targets)) {
            return ['success' => false, 'message' => 'No target platforms selected.'];
        }

        $jobsCreated = [];

        DB::transaction(function () use ($content, $targets, $immediate, &$jobsCreated) {
            // Find active connected accounts for each target platform
            foreach ($targets as $platformSlug) {
                $account = SocialAccount::where('platform_slug', $platformSlug)
                    ->whereIn('connection_status', ['connected', 'expiring'])
                    ->first();

                if (!$account) {
                    continue;
                }

                // Create or find publishing job for this content & account
                $job = PublishingJob::firstOrCreate([
                    'content_id' => $content->id,
                    'social_account_id' => $account->id,
                ], [
                    'platform_slug' => $platformSlug,
                    'status' => $immediate ? 'queued' : 'scheduled',
                    'scheduled_at' => $immediate ? now() : $content->scheduled_at ?? now(),
                    'attempts' => 0,
                    'max_attempts' => 3,
                ]);

                $jobsCreated[] = $job;

                if ($immediate) {
                    PublishContentToSocialJob::dispatch($job->id);
                }
            }

            $content->status = $immediate ? 'publishing' : 'scheduled';
            $content->save();

            ContentStatusHistory::create([
                'content_id' => $content->id,
                'user_id' => auth()->id(),
                'from_status' => 'approved',
                'to_status' => $content->status,
                'note' => $immediate ? 'Enqueued for immediate multi-platform publishing.' : 'Scheduled for future publication.',
            ]);
        });

        return [
            'success' => true,
            'jobs_count' => count($jobsCreated),
            'message' => count($jobsCreated) . ' publishing jobs created.',
        ];
    }

    /**
     * Execute publishing of an individual destination job
     */
    public function executeJob(PublishingJob $job): array
    {
        // 1. Lock job to avoid duplicate publishing race conditions
        if ($job->locked_at && $job->locked_at->diffInMinutes(now()) < 5) {
            return ['success' => false, 'error' => 'Job currently locked by another worker.'];
        }

        $job->locked_at = now();
        $job->attempts += 1;
        $job->status = 'processing';
        $job->save();

        $account = $job->socialAccount;
        $content = $job->content;

        try {
            $service = $this->accountManager->getPlatform($job->platform_slug);

            // Execute platform adapter publishing
            $result = $service->publish($account, $content, $job);

            if ($result['success']) {
                $job->status = 'published';
                $job->published_at = now();
                $job->external_post_id = $result['external_id'] ?? null;
                $job->external_post_url = $result['url'] ?? null;
                $job->response_payload = $result['response'] ?? null;
                $job->error_message = null;
                $job->locked_at = null;
                $job->save();

                // Create initial post metric record
                SocialPostMetric::updateOrCreate(
                    ['publishing_job_id' => $job->id],
                    [
                        'external_post_id' => $job->external_post_id,
                        'last_synced_at' => now(),
                    ]
                );

                ActivityLog::create([
                    'user_id' => $content->user_id,
                    'event' => 'post_published',
                    'description' => "Published post '{$content->title}' to {$account->platform_slug} ({$account->account_name}).",
                    'subject_type' => PublishingJob::class,
                    'subject_id' => $job->id,
                ]);

                $this->syncContentOverallStatus($content);

                return ['success' => true, 'job' => $job];
            } else {
                $job->status = ($job->attempts >= $job->max_attempts) ? 'failed' : 'queued';
                $job->error_message = $result['error'] ?? 'Unknown publishing error';
                $job->locked_at = null;
                $job->save();

                $this->syncContentOverallStatus($content);

                return ['success' => false, 'error' => $job->error_message];
            }
        } catch (\Throwable $e) {
            Log::error('PublishingManager error on job #' . $job->id . ': ' . $e->getMessage());

            $job->status = ($job->attempts >= $job->max_attempts) ? 'failed' : 'queued';
            $job->error_message = 'Exception: ' . $e->getMessage();
            $job->locked_at = null;
            $job->save();

            $this->syncContentOverallStatus($content);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Compute aggregated status for content based on destination jobs
     */
    public function syncContentOverallStatus(Content $content): void
    {
        $content->unsetRelation('publishingJobs');
        $jobs = $content->publishingJobs;
        if ($jobs->isEmpty()) return;

        $statuses = $jobs->pluck('status')->unique();

        if ($statuses->count() === 1 && $statuses->first() === 'published') {
            $content->status = 'published';
            $content->published_at = now();
        } elseif ($statuses->contains('published') && ($statuses->contains('failed') || $statuses->contains('queued'))) {
            $content->status = 'partially_published';
        } elseif ($statuses->every(fn($s) => $s === 'failed')) {
            $content->status = 'failed';
        }

        $content->save();

        if ($content->status === 'published') {
            app(R2StorageManager::class)->purgePublishedMedia($content, manualSweep: false, actorId: $content->user_id);
        }
    }

    /**
     * Retry a failed publishing job
     */
    public function retryJob(PublishingJob $job): array
    {
        $job->status = 'queued';
        $job->error_message = null;
        $job->locked_at = null;
        $job->save();

        PublishContentToSocialJob::dispatch($job->id);

        return ['success' => true, 'message' => 'Publishing job re-queued for execution.'];
    }

    /**
     * Cancel an upcoming scheduled job
     */
    public function cancelJob(PublishingJob $job): array
    {
        if (in_array($job->status, ['published', 'processing'])) {
            return ['success' => false, 'message' => 'Cannot cancel job currently processing or already published.'];
        }

        $job->status = 'cancelled';
        $job->save();

        return ['success' => true, 'message' => 'Publishing job cancelled.'];
    }

    /**
     * Approve a submitted content post and enqueue immediate/scheduled publishing.
     */
    public function approveAndDispatch(
        Content $content,
        User $reviewer,
        string $scheduleType = 'auto',
        ?string $scheduledAt = null,
        ?string $comments = null,
        string $reason = 'Approved by editor'
    ): string {
        $oldStatus = $content->status;
        $dispatchImmediate = null;

        if ($scheduleType === 'auto') {
            if ($content->scheduled_at && $content->scheduled_at->isFuture()) {
                $newStatus = 'scheduled';
                $dispatchImmediate = false;
            } else {
                $newStatus = 'publishing';
                $dispatchImmediate = true;
            }
        } elseif ($scheduleType === 'now') {
            $newStatus = 'publishing';
            $dispatchImmediate = true;
        } elseif ($scheduleType === 'scheduled') {
            $newStatus = 'scheduled';
            if ($scheduledAt) {
                $content->scheduled_at = $scheduledAt;
            } elseif (!$content->scheduled_at) {
                $content->scheduled_at = now()->addMinutes(5);
            }
            $dispatchImmediate = false;
        } else {
            $newStatus = 'approved';
        }

        $content->status = $newStatus;
        $content->approved_by = $reviewer->id;
        $content->approved_at = now();
        $content->save();

        ContentApproval::create([
            'content_id' => $content->id,
            'reviewer_id' => $reviewer->id,
            'action' => 'approved',
            'reason' => $reason,
            'comments' => $comments,
        ]);

        ContentStatusHistory::create([
            'content_id' => $content->id,
            'user_id' => $reviewer->id,
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'note' => "Approved by {$reviewer->name}. Action: {$scheduleType}.",
        ]);

        ActivityLog::create([
            'user_id' => $reviewer->id,
            'event' => 'content_approved',
            'description' => "Approved post '{$content->title}' (Next status: {$newStatus}).",
            'subject_type' => Content::class,
            'subject_id' => $content->id,
        ]);

        if ($dispatchImmediate !== null) {
            $this->dispatchContent($content, immediate: $dispatchImmediate);
        }

        return $newStatus;
    }

    /**
     * Bulk approve and dispatch pending submissions without manual one-by-one review.
     */
    public function approvePendingBatch(
        User $reviewer,
        ?array $contentIds = null,
        ?int $creatorId = null,
        ?int $campaignId = null
    ): int {
        $query = Content::whereIn('status', ['submitted', 'under_review'])->orderBy('id');

        if (!empty($contentIds)) {
            $query->whereIn('id', array_map('intval', $contentIds));
        }
        if ($creatorId) {
            $query->where('user_id', $creatorId);
        }
        if ($campaignId) {
            $query->where('campaign_id', $campaignId);
        }

        $count = 0;
        foreach ($query->get() as $item) {
            $this->approveAndDispatch(
                $item,
                $reviewer,
                scheduleType: 'auto',
                reason: 'Auto-approved batch publishing'
            );
            $count++;
        }

        return $count;
    }
}

