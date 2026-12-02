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
        $targets = array_values(array_unique(array_filter($content->target_platforms ?? [])));
        if (empty($targets)) {
            return ['success' => false, 'message' => 'No target platforms selected.'];
        }

        $jobsCreated = [];
        $previousStatus = $content->status;
        $hasExistingPublished = false;

        DB::transaction(function () use ($content, $targets, $immediate, $previousStatus, &$jobsCreated, &$hasExistingPublished) {
            // Cancel non-published pending jobs for platforms removed from targets
            PublishingJob::where('content_id', $content->id)
                ->whereNotIn('platform_slug', $targets)
                ->whereIn('status', ['queued', 'scheduled', 'failed'])
                ->update(['status' => 'cancelled', 'locked_at' => null]);

            $accountsBySlug = SocialAccount::whereIn('platform_slug', $targets)
                ->whereIn('connection_status', ['connected', 'expiring'])
                ->orderByRaw('CASE WHEN connected_by IS NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('id')
                ->get()
                ->keyBy('platform_slug');

            $targetTime = $immediate ? now() : ($content->scheduled_at ?? now());
            $targetJobStatus = $immediate ? 'queued' : 'scheduled';

            foreach ($targets as $platformSlug) {
                $account = $accountsBySlug->get($platformSlug);
                if (!$account) {
                    continue;
                }

                $job = PublishingJob::where('content_id', $content->id)
                    ->where('social_account_id', $account->id)
                    ->first();

                if ($job) {
                    if ($job->status === 'published') {
                        $hasExistingPublished = true;
                        continue;
                    }
                    if ($job->status === 'processing') {
                        $jobsCreated[] = $job;
                        continue;
                    }
                    $job->update([
                        'platform_slug' => $platformSlug,
                        'status' => $targetJobStatus,
                        'scheduled_at' => $targetTime,
                        'attempts' => 0,
                        'error_message' => null,
                        'locked_at' => null,
                    ]);
                } else {
                    $job = PublishingJob::create([
                        'content_id' => $content->id,
                        'social_account_id' => $account->id,
                        'platform_slug' => $platformSlug,
                        'status' => $targetJobStatus,
                        'scheduled_at' => $targetTime,
                        'attempts' => 0,
                        'max_attempts' => 3,
                    ]);
                }

                $jobsCreated[] = $job;

                if ($immediate) {
                    PublishContentToSocialJob::dispatch($job->id)->afterCommit();
                }
            }

            if (empty($jobsCreated) && !$hasExistingPublished) {
                $content->status = 'failed';
                $content->save();

                ContentStatusHistory::create([
                    'content_id' => $content->id,
                    'user_id' => auth()->id(),
                    'from_status' => $previousStatus,
                    'to_status' => 'failed',
                    'note' => 'Dispatch aborted: no connected social accounts matched the selected platforms.',
                ]);

                return;
            }

            if (!empty($jobsCreated)) {
                $content->status = $immediate ? 'publishing' : 'scheduled';
                $content->save();

                ContentStatusHistory::create([
                    'content_id' => $content->id,
                    'user_id' => auth()->id(),
                    'from_status' => $previousStatus,
                    'to_status' => $content->status,
                    'note' => $immediate ? 'Enqueued for immediate multi-platform publishing.' : 'Scheduled for future publication.',
                ]);
            }
        });

        if (empty($jobsCreated) && !$hasExistingPublished) {
            return [
                'success' => false,
                'jobs_count' => 0,
                'message' => 'No connected social accounts found for the targeted platforms.',
            ];
        }

        return [
            'success' => true,
            'jobs_count' => count($jobsCreated),
            'message' => count($jobsCreated) . ' publishing jobs created.',
        ];
    }

    /**
     * Execute publishing of an individual destination job with atomic row locking.
     */
    public function executeJob(PublishingJob $job): array
    {
        $acquired = DB::transaction(function () use ($job) {
            $locked = PublishingJob::where('id', $job->id)->lockForUpdate()->first();
            if (!$locked) {
                return ['acquired' => false, 'reason' => 'Publishing job no longer exists.', 'skipped' => true];
            }

            if (in_array($locked->status, ['published', 'cancelled'], true)) {
                return ['acquired' => false, 'reason' => "Job already {$locked->status}.", 'skipped' => true];
            }

            if ($locked->status === 'processing' && $locked->locked_at && $locked->locked_at->diffInMinutes(now()) < 5) {
                return ['acquired' => false, 'reason' => 'Job currently locked by another worker.', 'skipped' => true];
            }

            if ($locked->attempts >= $locked->max_attempts) {
                $locked->update([
                    'status' => 'failed',
                    'locked_at' => null,
                    'error_message' => $locked->error_message ?: 'Maximum retry attempts exceeded.',
                ]);
                return ['acquired' => false, 'reason' => 'Maximum retry attempts exceeded.', 'skipped' => true];
            }

            $locked->forceFill([
                'locked_at' => now(),
                'attempts' => $locked->attempts + 1,
                'status' => 'processing',
            ])->save();

            return ['acquired' => true, 'job' => $locked];
        });

        if (!$acquired['acquired']) {
            return [
                'success' => false,
                'skipped' => $acquired['skipped'] ?? true,
                'error' => $acquired['reason'] ?? 'Unable to acquire publishing lock.',
            ];
        }

        $job = $acquired['job'];
        $account = $job->socialAccount;
        $content = $job->content;

        if (!$content || !$account) {
            $job->update([
                'status' => 'cancelled',
                'locked_at' => null,
                'error_message' => 'Target content or social account was deleted or disconnected.',
            ]);
            $this->syncContentOverallStatus($content);

            return [
                'success' => false,
                'skipped' => true,
                'error' => $job->error_message,
            ];
        }

        try {
            $service = $this->accountManager->getPlatform($job->platform_slug);

            if (!app()->runningUnitTests() && $account->isDemoPlaceholder()) {
                $setupMsg = "Demo channel '{$account->account_name}' uses a seeded placeholder token. Open Social Accounts and click 'Authorize {$service->getPlatformName()}' to connect your live account.";

                $account->update([
                    'connection_status' => 'reauth_required',
                    'error_message' => 'Seeded demo placeholder token — authorize live account via OAuth.',
                ]);

                $job->update([
                    'status' => 'failed',
                    'error_message' => $setupMsg,
                    'locked_at' => null,
                ]);
                $this->syncContentOverallStatus($content);

                return ['success' => false, 'error' => $setupMsg];
            }

            // Attempt transparent inline refresh if token is expired or expiring within 5 minutes
            if ($account->token_expires_at && $account->token_expires_at->lte(now()->addMinutes(5))) {
                $service->refreshToken($account);
                $account->refresh();
            }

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
    public function syncContentOverallStatus(?Content $content): void
    {
        if (!$content) {
            return;
        }

        $content->unsetRelation('publishingJobs');
        $jobs = $content->publishingJobs;
        if ($jobs->isEmpty()) return;

        $activeJobs = $jobs->reject(fn ($j) => $j->status === 'cancelled');
        if ($activeJobs->isEmpty()) {
            $content->status = 'cancelled';
            $content->save();
            return;
        }

        $statuses = $activeJobs->pluck('status')->unique();

        if ($statuses->count() === 1 && $statuses->first() === 'published') {
            $content->status = 'published';
            $content->published_at = now();
        } elseif ($statuses->contains('published')) {
            $content->status = 'partially_published';
        } elseif ($statuses->every(fn ($s) => $s === 'failed')) {
            $content->status = 'failed';
        }

        $content->save();

        if ($content->status === 'published') {
            app(R2StorageManager::class)->purgePublishedMedia($content, manualSweep: false, actorId: $content->user_id);
        }
    }

    /**
     * Retry a failed publishing job safely
     */
    public function retryJob(PublishingJob $job): array
    {
        if (in_array($job->status, ['published', 'processing'], true)) {
            return ['success' => false, 'message' => 'Cannot re-queue a job that is already published or currently processing.'];
        }

        if (!$job->content || !$job->socialAccount) {
            return ['success' => false, 'message' => 'Cannot retry job because its content or connected social account is missing.'];
        }

        $job->status = 'queued';
        $job->attempts = 0;
        $job->error_message = null;
        $job->locked_at = null;
        $job->save();

        if (in_array($job->content->status, ['failed', 'cancelled'], true)) {
            $job->content->update(['status' => 'publishing']);
        }

        PublishContentToSocialJob::dispatch($job->id);

        return ['success' => true, 'message' => 'Publishing job re-queued for execution.'];
    }

    /**
     * Cancel an upcoming scheduled job
     */
    public function cancelJob(PublishingJob $job): array
    {
        if (in_array($job->status, ['published', 'processing'], true)) {
            return ['success' => false, 'message' => 'Cannot cancel job currently processing or already published.'];
        }

        $job->status = 'cancelled';
        $job->locked_at = null;
        $job->save();

        $this->syncContentOverallStatus($job->content);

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

