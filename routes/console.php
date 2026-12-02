<?php

use App\Services\Social\R2StorageManager;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('r2:purge-published {--force : Ignore auto-purge toggle and retention delay}', function (R2StorageManager $r2) {
    $manual = (bool) $this->option('force');
    $result = $r2->purgePublishedMedia(manualSweep: $manual);
    $this->info("Purged {$result['purged_count']} published R2 asset(s), freeing {$result['freed_formatted']}.");
})->purpose('Safely delete published social media files from Cloudflare R2 to stay within storage quota');

Schedule::command('r2:purge-published')->hourly();
