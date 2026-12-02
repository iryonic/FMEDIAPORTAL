<?php

use App\Jobs\PublishContentToSocialJob;
use App\Models\Content;
use App\Models\PublishingJob;
use App\Services\Social\PublishingManager;
use App\Services\Social\R2StorageManager;
use App\Services\Social\TokenManager;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('publishing:dispatch-scheduled', function (PublishingManager $publishingManager) {
    $dispatched = 0;
    $recovered = 0;

    // 1. Recover stale locked 'processing' jobs older than 15 minutes
    $staleJobs = PublishingJob::with('content')
        ->where('status', 'processing')
        ->whereNotNull('locked_at')
        ->where('locked_at', '<', now()->subMinutes(15))
        ->get();

    foreach ($staleJobs as $stale) {
        if ($stale->attempts >= $stale->max_attempts) {
            $stale->update([
                'status' => 'failed',
                'locked_at' => null,
                'error_message' => 'Publishing job timed out while processing.',
            ]);
            if ($stale->content) {
                $publishingManager->syncContentOverallStatus($stale->content);
            }
        } else {
            $stale->update([
                'status' => 'queued',
                'locked_at' => null,
            ]);
            PublishContentToSocialJob::dispatch($stale->id);
            $recovered++;
        }
    }

    // 2. Claim and dispatch due 'scheduled' jobs atomically
    DB::transaction(function () use (&$dispatched) {
        $dueJobs = PublishingJob::with('content')
            ->where('status', 'scheduled')
            ->where(function ($q) {
                $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
            })
            ->lockForUpdate()
            ->get();

        foreach ($dueJobs as $job) {
            if (!$job->content) {
                $job->update(['status' => 'cancelled', 'error_message' => 'Parent content was removed.']);
                continue;
            }

            $job->update(['status' => 'queued', 'locked_at' => null]);
            if ($job->content->status === 'scheduled') {
                $job->content->update(['status' => 'publishing']);
            }

            PublishContentToSocialJob::dispatch($job->id)->afterCommit();
            $dispatched++;
        }
    });

    $this->info("Dispatched {$dispatched} scheduled job(s) and recovered {$recovered} stale lock(s).");
})->purpose('Dispatch due scheduled publishing jobs and recover stale worker locks');

Artisan::command('tokens:refresh-expiring', function (TokenManager $tokens) {
    $res = $tokens->refreshExpiringTokens();
    $this->info("Checked {$res['total_checked']} account(s): {$res['refreshed']} refreshed, {$res['failed']} failed.");
})->purpose('Proactively refresh expiring social OAuth tokens');

Artisan::command('chunks:prune', function () {
    $chunkRoot = storage_path('app' . DIRECTORY_SEPARATOR . 'chunks');
    if (!is_dir($chunkRoot)) {
        return;
    }

    $cutoff = now()->subHours(2)->getTimestamp();
    $pruned = 0;

    foreach (glob($chunkRoot . DIRECTORY_SEPARATOR . '*') ?: [] as $entry) {
        $mtime = @filemtime($entry) ?: 0;
        if ($mtime > 0 && $mtime < $cutoff) {
            if (is_dir($entry)) {
                File::deleteDirectory($entry);
            } else {
                @unlink($entry);
            }
            $pruned++;
        }
    }

    $this->info("Pruned {$pruned} stale chunk upload temporary item(s).");
})->purpose('Remove abandoned temporary upload chunks older than 2 hours');

Artisan::command('r2:purge-published {--force : Ignore auto-purge toggle and retention delay}', function (R2StorageManager $r2) {
    $manual = (bool) $this->option('force');
    $result = $r2->purgePublishedMedia(manualSweep: $manual);
    $this->info("Purged {$result['purged_count']} published R2 asset(s), freeing {$result['freed_formatted']}.");
})->purpose('Safely delete published social media files from Cloudflare R2 to stay within storage quota');

Schedule::command('publishing:dispatch-scheduled')->everyMinute();
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::command('tokens:refresh-expiring')->hourly();
Schedule::command('chunks:prune')->hourly();
Schedule::command('r2:purge-published')->hourly();
