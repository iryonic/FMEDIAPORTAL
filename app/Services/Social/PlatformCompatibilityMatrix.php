<?php

namespace App\Services\Social;

use App\Models\MediaAsset;
use App\Models\SocialAccount;
use Illuminate\Support\Collection;

class PlatformCompatibilityMatrix
{
    protected SocialAccountManager $accountManager;

    public function __construct(SocialAccountManager $accountManager)
    {
        $this->accountManager = $accountManager;
    }

    /**
     * Static specification metadata shared with the frontend studio for instant compatibility calculations.
     */
    public static function getFormatSpecs(): array
    {
        return [
            'image_post' => [
                'label' => 'Image Post',
                'tagline' => 'Single or multi-photo feed post & visual updates',
                'icon' => 'image',
                'allows_images' => true,
                'allows_videos' => false,
                'min_media' => 0,
                'max_media' => 10,
                'recommended_ratios' => ['1:1', '4:5', '16:9'],
                'platforms' => [
                    'instagram' => [
                        'mode' => 'api',
                        'intended_format' => 'ig_feed_photo',
                        'intended_label' => 'Instagram Feed Photo',
                        'min_slides' => 1,
                        'max_slides' => 10,
                        'max_caption' => 2200,
                        'max_hashtags' => 30,
                        'max_image_mb' => 8,
                        'recommended_ratio' => '4:5 or 1:1',
                        'note' => 'Single image or multi-image container via Instagram Graph API v21.0.',
                    ],
                    'facebook' => [
                        'mode' => 'api',
                        'intended_format' => 'fb_page_photo',
                        'intended_label' => 'Facebook Page Photo',
                        'min_slides' => 0,
                        'max_slides' => 10,
                        'max_caption' => 63206,
                        'max_hashtags' => 30,
                        'max_image_mb' => 10,
                        'recommended_ratio' => '1.91:1 or 1:1',
                        'note' => 'Direct Page Photo or multi-photo feed post via Graph API v21.0.',
                    ],
                    'whatsapp' => [
                        'mode' => 'manual',
                        'intended_format' => 'whatsapp_status',
                        'intended_label' => 'WhatsApp Status (Guided)',
                        'min_slides' => 1,
                        'max_slides' => 10,
                        'max_caption' => 700,
                        'max_hashtags' => 10,
                        'max_image_mb' => 16,
                        'recommended_ratio' => '9:16 Vertical',
                        'note' => 'WhatsApp Business Cloud API only sends B2C messages—there is no Status API. Creates a Guided WhatsApp Status Kit.',
                    ],
                    'youtube' => [
                        'mode' => 'manual',
                        'intended_format' => 'youtube_community',
                        'intended_label' => 'YouTube Community (Guided)',
                        'min_slides' => 1,
                        'max_slides' => 5,
                        'max_caption' => 5000,
                        'max_hashtags' => 15,
                        'max_image_mb' => 16,
                        'recommended_ratio' => '1:1 Square',
                        'note' => 'YouTube Community Posts API (v3.posts) is a restricted partner pilot. Prepares a Guided Community Image Kit.',
                    ],
                    'linkedin' => [
                        'mode' => 'api',
                        'intended_format' => 'li_image_post',
                        'intended_label' => 'LinkedIn Image Post',
                        'min_slides' => 0,
                        'max_slides' => 20,
                        'max_caption' => 3000,
                        'max_hashtags' => 15,
                        'max_image_mb' => 10,
                        'recommended_ratio' => '1.91:1 or 1:1',
                        'note' => 'Uploads image(s) via LinkedIn Images API and publishes to REST Posts API.',
                    ],
                    'twitter' => [
                        'mode' => 'api',
                        'intended_format' => 'x_image_post',
                        'intended_label' => 'X Photo Post',
                        'min_slides' => 0,
                        'max_slides' => 4,
                        'max_caption' => 280,
                        'max_hashtags' => 10,
                        'max_image_mb' => 5,
                        'recommended_ratio' => '16:9 or 1:1',
                        'note' => 'Up to 4 images attached via X API v2 /media/upload.',
                    ],
                    'threads' => [
                        'mode' => 'api',
                        'intended_format' => 'threads_image',
                        'intended_label' => 'Threads Image Post',
                        'min_slides' => 0,
                        'max_slides' => 20,
                        'max_caption' => 500,
                        'max_hashtags' => 10,
                        'max_image_mb' => 8,
                        'recommended_ratio' => '4:5 or 1:1',
                        'note' => 'Direct Threads Publishing API container (text, image, or multi-image).',
                    ],
                    'tiktok' => [
                        'mode' => 'api',
                        'intended_format' => 'tiktok_photo',
                        'intended_label' => 'TikTok Photo Mode',
                        'min_slides' => 1,
                        'max_slides' => 35,
                        'max_caption' => 4000,
                        'max_hashtags' => 20,
                        'max_image_mb' => 20,
                        'accepted_extensions' => ['jpg', 'jpeg', 'webp'],
                        'recommended_ratio' => '9:16 Vertical',
                        'note' => 'TikTok Photo Content API (JPEG or WebP only; PNG/GIF rejected by TikTok).',
                    ],
                ],
            ],

            'video_post' => [
                'label' => 'Video Post',
                'tagline' => 'Reels, Shorts, TikTok clips, and widescreen video',
                'icon' => 'video',
                'allows_images' => false,
                'allows_videos' => true,
                'min_media' => 1,
                'max_media' => 1,
                'recommended_ratios' => ['9:16', '16:9', '1:1'],
                'platforms' => [
                    'instagram' => [
                        'mode' => 'api',
                        'intended_format' => 'ig_reels',
                        'intended_label' => 'Instagram Reels',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 2200,
                        'max_hashtags' => 30,
                        'max_duration_seconds' => 900,
                        'recommended_ratio' => '9:16 Vertical Reels',
                        'note' => 'Published via Instagram Graph API as REELS container.',
                    ],
                    'facebook' => [
                        'mode' => 'api',
                        'intended_format' => 'fb_video',
                        'intended_label' => 'Facebook Video / Reel',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 63206,
                        'max_hashtags' => 30,
                        'max_duration_seconds' => 14400,
                        'recommended_ratio' => '16:9 or 9:16 Reel',
                        'note' => 'Direct Graph API Page Video or Reels 3-step upload.',
                    ],
                    'whatsapp' => [
                        'mode' => 'manual',
                        'intended_format' => 'whatsapp_status',
                        'intended_label' => 'WhatsApp Video Status (Guided)',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 700,
                        'max_hashtags' => 10,
                        'max_duration_seconds' => 30,
                        'recommended_ratio' => '9:16 (<= 30s per clip)',
                        'note' => 'WhatsApp Status has no official Cloud API. Creates a Guided Video Status Kit (<=30s recommendation).',
                    ],
                    'youtube' => [
                        'mode' => 'api',
                        'intended_format' => 'youtube_video',
                        'intended_label' => 'YouTube Video / Shorts',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 5000,
                        'max_title' => 100,
                        'max_hashtags' => 15,
                        'recommended_ratio' => '16:9 Video or 9:16 Shorts (<= 60s)',
                        'note' => 'Resumable upload via YouTube Data API v3 + custom thumbnail endpoint.',
                    ],
                    'linkedin' => [
                        'mode' => 'api',
                        'intended_format' => 'li_video_post',
                        'intended_label' => 'LinkedIn Video',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 3000,
                        'max_hashtags' => 15,
                        'max_duration_seconds' => 600,
                        'recommended_ratio' => '16:9 or 1:1',
                        'note' => 'Uploads video via LinkedIn Videos API and attaches URN to /rest/posts.',
                    ],
                    'twitter' => [
                        'mode' => 'api',
                        'intended_format' => 'x_video_post',
                        'intended_label' => 'X Video Post',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 280,
                        'max_hashtags' => 10,
                        'max_duration_seconds' => 140,
                        'recommended_ratio' => '16:9 or 9:16 (<= 140s)',
                        'note' => 'Chunked media upload via X API v2 /media/upload.',
                    ],
                    'tiktok' => [
                        'mode' => 'api',
                        'intended_format' => 'tiktok_video',
                        'intended_label' => 'TikTok Video',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 2200,
                        'max_hashtags' => 20,
                        'max_duration_seconds' => 600,
                        'recommended_ratio' => '9:16 Vertical',
                        'note' => 'Direct PULL_FROM_URL publish via TikTok Content Posting API v2.',
                    ],
                    'threads' => [
                        'mode' => 'api',
                        'intended_format' => 'threads_video',
                        'intended_label' => 'Threads Video',
                        'min_slides' => 1,
                        'max_slides' => 1,
                        'max_caption' => 500,
                        'max_hashtags' => 10,
                        'max_duration_seconds' => 300,
                        'recommended_ratio' => '9:16 or 1:1',
                        'note' => 'Direct Threads Video container & status poll.',
                    ],
                ],
            ],

            'story_status' => [
                'label' => 'Story / Status',
                'tagline' => '24-hour vertical stories & dedicated WhatsApp Status',
                'icon' => 'smartphone',
                'allows_images' => true,
                'allows_videos' => true,
                'min_media' => 1,
                'max_media' => 10,
                'recommended_ratios' => ['9:16'],
                'platforms' => [
                    'instagram' => [
                        'mode' => 'api',
                        'intended_format' => 'instagram_story',
                        'intended_label' => 'Instagram Story',
                        'min_slides' => 1,
                        'max_slides' => 10,
                        'max_caption' => 0,
                        'max_duration_seconds' => 60,
                        'recommended_ratio' => '9:16 Vertical (1080x1920)',
                        'note' => 'Publishes each slide sequentially via Graph API media_type=STORIES. API Stories do not display text captions—bake text into visuals.',
                    ],
                    'facebook' => [
                        'mode' => 'api',
                        'intended_format' => 'facebook_story',
                        'intended_label' => 'Facebook Page Story',
                        'min_slides' => 1,
                        'max_slides' => 10,
                        'max_caption' => 0,
                        'max_duration_seconds' => 60,
                        'recommended_ratio' => '9:16 Vertical',
                        'note' => 'Publishes via /{page-id}/photo_stories & /{page-id}/video_stories.',
                    ],
                    'whatsapp' => [
                        'mode' => 'manual',
                        'intended_format' => 'whatsapp_status',
                        'intended_label' => 'WhatsApp Status (Dedicated Workflow)',
                        'min_slides' => 1,
                        'max_slides' => 10,
                        'max_caption' => 700,
                        'max_duration_seconds' => 30,
                        'recommended_ratio' => '9:16 Vertical (Video <= 30s)',
                        'note' => 'Publishes strictly as WhatsApp Status (never chat message). Official WhatsApp Cloud API does not expose a Status endpoint, so this prepares a Guided WhatsApp Status Publish Kit.',
                    ],
                    'youtube' => [
                        'mode' => 'unsupported',
                        'intended_format' => 'unsupported',
                        'intended_label' => 'Not Equivalent',
                        'reason' => 'YouTube discontinued YouTube Stories and offers no Stories API.',
                        'suggested_type' => 'video_post',
                        'suggested_label' => 'Switch to Video Post (YouTube Shorts)',
                    ],
                    'linkedin' => [
                        'mode' => 'unsupported',
                        'intended_format' => 'unsupported',
                        'intended_label' => 'Unsupported',
                        'reason' => 'LinkedIn retired Stories globally; only feed image, video, and document posts exist.',
                        'suggested_type' => 'image_post',
                        'suggested_label' => 'Switch to Image or Video Post',
                    ],
                    'tiktok' => [
                        'mode' => 'unsupported',
                        'intended_format' => 'unsupported',
                        'intended_label' => 'Unsupported via API',
                        'reason' => 'TikTok Content Posting API v2 publishes feed videos and photo carousels only (not 24h Stories).',
                        'suggested_type' => 'video_post',
                        'suggested_label' => 'Switch to Video Post (Vertical 9:16)',
                    ],
                    'twitter' => [
                        'mode' => 'unsupported',
                        'intended_format' => 'unsupported',
                        'intended_label' => 'Unsupported',
                        'reason' => 'X retired Fleets; vertical ephemeral stories are unsupported.',
                        'suggested_type' => 'image_post',
                        'suggested_label' => 'Switch to Image or Video Post',
                    ],
                    'threads' => [
                        'mode' => 'unsupported',
                        'intended_format' => 'unsupported',
                        'intended_label' => 'Unsupported',
                        'reason' => 'Threads Publishing API v1.0 supports permanent feed posts & carousels only.',
                        'suggested_type' => 'image_post',
                        'suggested_label' => 'Switch to Image Post or Carousel',
                    ],
                ],
            ],

            'carousel' => [
                'label' => 'Carousel Post',
                'tagline' => 'Swipeable multi-slide narrative with custom slide order',
                'icon' => 'gallery-horizontal-end',
                'allows_images' => true,
                'allows_videos' => true,
                'min_media' => 2,
                'max_media' => 20,
                'recommended_ratios' => ['1:1', '4:5'],
                'platforms' => [
                    'instagram' => [
                        'mode' => 'api',
                        'intended_format' => 'ig_carousel',
                        'intended_label' => 'Instagram Carousel',
                        'min_slides' => 2,
                        'max_slides' => 10,
                        'allows_mixed_media' => true,
                        'max_caption' => 2200,
                        'max_hashtags' => 30,
                        'recommended_ratio' => '4:5 or 1:1 Uniform',
                        'note' => 'Meta Content Publishing API caps carousels at 2-10 image/video slides.',
                    ],
                    'facebook' => [
                        'mode' => 'api',
                        'intended_format' => 'fb_multi_photo',
                        'intended_label' => 'Facebook Multi-Photo Post',
                        'min_slides' => 2,
                        'max_slides' => 10,
                        'allows_mixed_media' => false,
                        'images_only' => true,
                        'max_caption' => 63206,
                        'recommended_ratio' => '1:1 or 4:5 Photos Only',
                        'note' => 'Facebook /feed attached_media supports 2-10 photos only (cannot mix videos in the same carousel via Graph API).',
                    ],
                    'linkedin' => [
                        'mode' => 'api',
                        'intended_format' => 'li_multi_image',
                        'intended_label' => 'LinkedIn Multi-Image',
                        'min_slides' => 2,
                        'max_slides' => 20,
                        'allows_mixed_media' => false,
                        'images_only' => true,
                        'max_caption' => 3000,
                        'recommended_ratio' => '1:1 or 4:5 Photos Only',
                        'note' => 'Publishes 2-20 images via LinkedIn MultiImage REST Posts API.',
                    ],
                    'threads' => [
                        'mode' => 'api',
                        'intended_format' => 'threads_carousel',
                        'intended_label' => 'Threads Carousel',
                        'min_slides' => 2,
                        'max_slides' => 20,
                        'allows_mixed_media' => true,
                        'max_caption' => 500,
                        'recommended_ratio' => '4:5 or 1:1',
                        'note' => 'Supports 2-20 mixed image/video slides via Threads Graph API.',
                    ],
                    'twitter' => [
                        'mode' => 'api',
                        'intended_format' => 'x_multi_photo',
                        'intended_label' => 'X Multi-Image (Max 4)',
                        'min_slides' => 2,
                        'max_slides' => 4,
                        'allows_mixed_media' => false,
                        'images_only' => true,
                        'max_caption' => 280,
                        'recommended_ratio' => '16:9 or 1:1 (<= 4 images)',
                        'note' => 'X supports up to 4 images per post (no mixed video + images via standard v2 tweet).',
                    ],
                    'tiktok' => [
                        'mode' => 'api',
                        'intended_format' => 'tiktok_photo_carousel',
                        'intended_label' => 'TikTok Photo Carousel',
                        'min_slides' => 2,
                        'max_slides' => 35,
                        'allows_mixed_media' => false,
                        'images_only' => true,
                        'accepted_extensions' => ['jpg', 'jpeg', 'webp'],
                        'max_caption' => 4000,
                        'recommended_ratio' => '9:16 Vertical (JPEG/WebP)',
                        'note' => 'TikTok Photo Mode supports 2-35 JPEG/WebP images (PNG/Video not mixed).',
                    ],
                    'youtube' => [
                        'mode' => 'manual',
                        'intended_format' => 'youtube_community_carousel',
                        'intended_label' => 'YouTube Community Images (Guided)',
                        'min_slides' => 2,
                        'max_slides' => 5,
                        'allows_mixed_media' => false,
                        'images_only' => true,
                        'max_caption' => 5000,
                        'recommended_ratio' => '1:1 Square Photos',
                        'note' => 'YouTube Community multi-image API is partner-only. Generates a Guided Community Post Kit (up to 5 images).',
                    ],
                    'whatsapp' => [
                        'mode' => 'manual',
                        'intended_format' => 'whatsapp_status_sequence',
                        'intended_label' => 'WhatsApp Status Slides (Guided)',
                        'min_slides' => 2,
                        'max_slides' => 10,
                        'allows_mixed_media' => true,
                        'max_caption' => 700,
                        'recommended_ratio' => '9:16 Vertical',
                        'note' => 'WhatsApp has no carousel post format; creates a sequential multi-slide WhatsApp Status Manual Kit.',
                    ],
                ],
            ],
        ];
    }

    public function evaluateAccount(
        SocialAccount $account,
        string $contentType,
        Collection $mediaAssets,
        array $variantSettings = [],
        ?string $caption = null,
        ?string $title = null
    ): array {
        $specs = self::getFormatSpecs();
        $typeSpec = $specs[$contentType] ?? $specs['image_post'];
        $slug = $account->platform_slug;
        $rule = $typeSpec['platforms'][$slug] ?? [
            'mode' => 'unsupported',
            'intended_format' => 'unsupported',
            'intended_label' => 'Unsupported',
            'reason' => ucfirst($slug).' has no adapter configured for '.$typeSpec['label'].'.',
        ];

        $platformNames = [
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
            'youtube' => 'YouTube',
            'twitter' => 'X (Twitter)',
            'tiktok' => 'TikTok',
            'threads' => 'Threads',
            'whatsapp' => 'WhatsApp Status',
        ];
        $platformName = $platformNames[$slug] ?? ucfirst($slug);

        $isConfigured = true;
        try {
            $service = $this->accountManager->getPlatform($slug);
            $isConfigured = $service->isConfigured();
        } catch (\Throwable $e) {
            $isConfigured = false;
        }

        $isDemo = $account->isDemoPlaceholder();
        $hasConnIssue = in_array($account->connection_status, ['reauth_required', 'disconnected', 'error'], true)
            || ($account->token_expires_at && $account->token_expires_at->isPast());

        $errors = [];
        $warnings = [];
        $mode = $rule['mode'] ?? 'unsupported';

        if ($mode === 'unsupported') {
            return [
                'account_id' => $account->id,
                'platform_slug' => $slug,
                'platform_name' => $platformName,
                'account_name' => $account->account_name,
                'account_username' => $account->account_username,
                'account_avatar' => $account->account_avatar,
                'connection_status' => $account->connection_status,
                'is_demo_placeholder' => $isDemo,
                'is_configured' => $isConfigured,
                'compatibility' => 'unsupported',
                'delivery_mode' => 'blocked',
                'intended_format' => 'unsupported',
                'intended_label' => $rule['intended_label'] ?? 'Unsupported',
                'reason' => $rule['reason'] ?? 'Not supported for this format.',
                'suggested_type' => $rule['suggested_type'] ?? null,
                'suggested_label' => $rule['suggested_label'] ?? null,
                'constraints' => $rule,
                'errors' => [$rule['reason'] ?? 'Unsupported destination format.'],
                'warnings' => [],
                'manual_instructions' => null,
            ];
        }

        // Media count & file type checks
        $count = $mediaAssets->count();
        $images = $mediaAssets->filter(fn (MediaAsset $m) => $m->is_image);
        $videos = $mediaAssets->filter(fn (MediaAsset $m) => $m->is_video);
        $minSlides = (int) ($rule['min_slides'] ?? 0);
        $maxSlides = (int) ($rule['max_slides'] ?? 10);

        if ($count < $minSlides) {
            $errors[] = $minSlides === 1
                ? "Requires at least 1 media file for {$platformName} {$typeSpec['label']}."
                : "Requires at least {$minSlides} slides for {$platformName} {$typeSpec['label']}.";
        }
        if ($maxSlides > 0 && $count > $maxSlides) {
            $errors[] = "Maximum {$maxSlides} media item(s) allowed on {$platformName} for this format (currently {$count}).";
        }

        if ($contentType === 'image_post' && $videos->isNotEmpty()) {
            $errors[] = 'Image Post destinations require images only—switch to Video Post for video clips.';
        }

        if ($contentType === 'video_post') {
            if ($images->isNotEmpty() && $videos->isEmpty()) {
                $errors[] = "{$platformName} Video Post requires a video attachment (MP4/MOV/WebM).";
            } elseif ($videos->isNotEmpty() && $count > 1) {
                $errors[] = 'Video Post supports 1 primary video file per broadcast.';
            }
        }

        if (! empty($rule['images_only']) && $videos->isNotEmpty()) {
            $errors[] = "{$platformName} supports photo-only {$typeSpec['label']} via official API (remove video slides or post elsewhere).";
        }

        if (! empty($rule['accepted_extensions']) && $images->isNotEmpty()) {
            $allowedExts = $rule['accepted_extensions'];
            $badImages = $images->filter(function (MediaAsset $img) use ($allowedExts) {
                $ext = strtolower(pathinfo((string) ($img->filename ?: $img->original_name), PATHINFO_EXTENSION));

                return $ext !== '' && ! in_array($ext, $allowedExts, true);
            });
            if ($badImages->isNotEmpty()) {
                $errors[] = "{$platformName} accepts ".strtoupper(implode('/', $allowedExts)).' images only ('.$badImages->first()->original_name.' uses another format).';
            }
        }

        if (! empty($rule['max_duration_seconds']) && $videos->isNotEmpty()) {
            $limitSec = (int) $rule['max_duration_seconds'];
            foreach ($videos as $vid) {
                if ($vid->duration_seconds && $vid->duration_seconds > $limitSec) {
                    $warnings[] = "{$vid->original_name} is {$vid->duration_seconds}s; {$platformName} caps this format at {$limitSec}s (use Video Trim controls).";
                }
            }
        }

        // Caption & hashtag checks
        $capLen = mb_strlen(trim((string) ($caption ?? '')));
        if (! empty($rule['max_caption']) && $capLen > (int) $rule['max_caption']) {
            $errors[] = "{$platformName} text exceeds {$rule['max_caption']} characters ({$capLen} used).";
        }
        if ($contentType === 'story_status' && in_array($slug, ['instagram', 'facebook'], true) && $capLen > 0) {
            $warnings[] = "{$platformName} Stories API does not attach caption text overlays automatically—overlay text directly on media if needed.";
        }
        if ($slug === 'youtube' && $contentType === 'video_post' && mb_strlen(trim((string) ($title ?? ''))) > 100) {
            $errors[] = 'YouTube title exceeds 100 characters.';
        }

        // Account capability & OAuth warnings/issues
        $caps = is_array($account->capabilities) ? $account->capabilities : [];
        if ($slug === 'twitter' && $count > 0 && ! empty($caps) && ! in_array('media_write', $caps, true) && ! in_array('single_image', $caps, true)) {
            $warnings[] = 'Re-authorize X if media upload fails due to missing media.write OAuth scope.';
        }
        if ($mode === 'api' && ! $isConfigured && ! app()->runningUnitTests()) {
            $warnings[] = "{$platformName} developer OAuth keys are not yet configured in Settings > OAuth Credentials.";
        }
        if ($isDemo && $mode === 'api') {
            $warnings[] = 'Demo placeholder token attached — authorize a real account in Social Accounts before live API broadcast.';
        }
        if ($hasConnIssue) {
            $warnings[] = $account->error_message ?: 'Account token expired or disconnected — reconnect in Social Accounts.';
        }

        $intendedFormat = (string) ($rule['intended_format'] ?? $contentType);
        $intendedLabel = (string) ($rule['intended_label'] ?? $typeSpec['label']);
        if ($slug === 'youtube' && $contentType === 'video_post') {
            $isShorts = ($variantSettings['post_type'] ?? '') === 'shorts'
                || ($videos->first()?->is_reel ?? false);
            if ($isShorts) {
                $intendedFormat = 'youtube_shorts';
                $intendedLabel = 'YouTube Shorts';
            }
        } elseif ($slug === 'facebook' && $contentType === 'video_post' && (($variantSettings['post_type'] ?? '') === 'reels' || ($videos->first()?->is_reel ?? false))) {
            $intendedFormat = 'facebook_reels';
            $intendedLabel = 'Facebook Reels';
        }

        $compatibility = match (true) {
            $mode === 'manual' => 'manual_required',
            $hasConnIssue => 'connection_issue',
            default => 'supported',
        };

        $manualInstructions = null;
        if ($mode === 'manual') {
            $manualInstructions = $this->buildManualInstructions($slug, $contentType, $intendedLabel);
        }

        return [
            'account_id' => $account->id,
            'platform_slug' => $slug,
            'platform_name' => $platformName,
            'account_name' => $account->account_name,
            'account_username' => $account->account_username,
            'account_avatar' => $account->account_avatar,
            'connection_status' => $account->connection_status,
            'is_demo_placeholder' => $isDemo,
            'is_configured' => $isConfigured,
            'compatibility' => $compatibility,
            'delivery_mode' => $mode === 'manual' ? 'manual' : 'api',
            'intended_format' => $intendedFormat,
            'intended_label' => $intendedLabel,
            'reason' => $rule['note'] ?? '',
            'suggested_type' => null,
            'suggested_label' => null,
            'constraints' => $rule,
            'errors' => $errors,
            'warnings' => $warnings,
            'manual_instructions' => $manualInstructions,
        ];
    }

    public function buildManualInstructions(string $platformSlug, string $contentType, string $intendedLabel): string
    {
        if ($platformSlug === 'whatsapp') {
            return implode("\n", [
                '1. Download the prepared vertical asset(s) below to your phone or desktop WhatsApp device.',
                '2. Copy the formatted WhatsApp Status caption & hashtags.',
                '3. Open WhatsApp -> Updates tab -> My Status -> select downloaded media (never send to a chat thread or broadcast list).',
                "4. Paste caption and publish your {$intendedLabel}, then click 'Confirm Published Manually' below to record completion.",
            ]);
        }

        if ($platformSlug === 'youtube') {
            return implode("\n", [
                '1. Download the prepared Community image(s) below.',
                '2. Copy the formatted Community Post caption.',
                '3. Open YouTube Studio -> Create (+) -> Create post -> Image -> upload media and paste copy.',
                "4. Publish in YouTube Studio, then paste the post link (optional) and click 'Confirm Published Manually' below.",
            ]);
        }

        return "Download the attached media, post natively to {$intendedLabel}, and confirm completion in the queue.";
    }

    public function evaluateAllAccounts(
        Collection $accounts,
        string $contentType,
        Collection $mediaAssets,
        array $variantsBySlug = [],
        ?string $defaultCaption = null,
        ?string $defaultTitle = null
    ): array {
        return $accounts->map(function (SocialAccount $acc) use ($contentType, $mediaAssets, $variantsBySlug, $defaultCaption, $defaultTitle) {
            $v = $variantsBySlug['account_'.$acc->id] ?? $variantsBySlug[$acc->platform_slug] ?? [];
            $settings = is_array($v['settings'] ?? null) ? $v['settings'] : [];
            $cap = trim((string) (($v['custom_caption'] ?? '') !== '' ? $v['custom_caption'] : ($defaultCaption ?? '')));
            $tags = trim((string) (($v['custom_hashtags'] ?? '') !== '' ? $v['custom_hashtags'] : ''));
            $fullCopy = trim($cap.' '.$tags);
            $title = trim((string) (($v['custom_title'] ?? '') !== '' ? $v['custom_title'] : ($defaultTitle ?? '')));

            return $this->evaluateAccount($acc, $contentType, $mediaAssets, $settings, $fullCopy, $title);
        })->values()->all();
    }
}
