<?php

namespace App\Jobs;

use App\Models\Content;
use App\Models\MediaAsset;
use App\Services\Social\MediaProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TrimMediaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $contentId,
        public int $mediaAssetId,
        public float $startSeconds,
        public float $endSeconds
    ) {}

    public function handle(MediaProcessor $processor): void
    {
        if (! $processor->hasFfmpeg()) {
            Log::info('Skipping TrimMediaJob cleanly because FFmpeg binary is unavailable.', [
                'content_id' => $this->contentId,
                'media_asset_id' => $this->mediaAssetId,
            ]);

            return;
        }

        $asset = MediaAsset::whereNull('purged_at')->find($this->mediaAssetId);
        if (! $asset || ! $asset->is_video) {
            return;
        }

        $processor->trimVideo($asset, $this->startSeconds, $this->endSeconds);

        Content::where('id', $this->contentId)->update([
            'updated_at' => now(),
        ]);
    }
}
