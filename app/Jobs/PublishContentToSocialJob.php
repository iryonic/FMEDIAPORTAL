<?php

namespace App\Jobs;

use App\Models\PublishingJob;
use App\Services\Social\PublishingManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PublishContentToSocialJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $jobId;
    public int $tries = 3;
    public int $backoff = 60; // 60s exponential retry backoff

    public function __construct(int $jobId)
    {
        $this->jobId = $jobId;
    }

    public function handle(PublishingManager $manager): void
    {
        $publishingJob = PublishingJob::find($this->jobId);
        if (!$publishingJob) {
            Log::warning("PublishContentToSocialJob: Job #{$this->jobId} not found.");
            return;
        }

        if ($publishingJob->status === 'published' || $publishingJob->status === 'cancelled') {
            return;
        }

        $manager->executeJob($publishingJob);
    }
}

