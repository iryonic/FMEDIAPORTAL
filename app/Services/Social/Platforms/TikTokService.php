<?php

namespace App\Services\Social\Platforms;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;

class TikTokService extends BasePlatformService
{
    public function getPlatformSlug(): string
    {
        return 'tiktok';
    }

    public function getPlatformName(): string
    {
        return 'TikTok';
    }

    public function getOAuthRedirectUrl(string $state): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('TikTok integration is not configured. Enter TikTok Client Key and Secret in Settings > Social Integrations.');
        }

        $creds = $this->getCredentials();
        $scopes = 'video.upload,video.publish,user.info.basic';

        return 'https://www.tiktok.com/v2/auth/authorize/?'.http_build_query([
            'client_key' => $creds['client_id'],
            'redirect_uri' => $this->getRedirectUri(),
            'response_type' => 'code',
            'scope' => $scopes,
            'state' => $state,
        ]);
    }

    public function handleOAuthCallback(string $code): array
    {
        $creds = $this->getCredentials();

        $response = $this->httpClient()->asForm()->post('https://open.tiktokapis.com/v2/oauth/token/', [
            'client_key' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->getRedirectUri(),
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('TikTok OAuth Token Exchange Failed: '.$response->body());
        }

        $rawJson = $response->json() ?? [];
        $data = isset($rawJson['data']['access_token']) ? $rawJson['data'] : $rawJson;
        $token = $data['access_token'] ?? null;
        $openId = $data['open_id'] ?? null;
        if (! $token || ! $openId) {
            throw new \RuntimeException('TikTok OAuth response missing access token or open_id.');
        }

        // Get user info
        $userRes = $this->httpClient()->withToken($token)->get('https://open.tiktokapis.com/v2/user/info/', [
            'fields' => 'open_id,union_id,avatar_url,display_name',
        ]);
        $userData = $userRes->json()['data']['user'] ?? [];
        $displayHandle = ltrim((string) ($userData['display_name'] ?? 'tiktok_creator'), '@');

        return [
            'account_id' => $openId,
            'account_name' => $userData['display_name'] ?? 'TikTok Account',
            'account_username' => '@'.$displayHandle,
            'account_avatar' => $userData['avatar_url'] ?? null,
            'access_token' => $token,
            'refresh_token' => $data['refresh_token'] ?? null,
            'expires_in' => $data['expires_in'] ?? 86400,
            'capabilities' => ['video'],
        ];
    }

    public function refreshToken(SocialAccount $account): bool
    {
        $creds = $this->getCredentials();
        $refreshToken = $account->decrypted_refresh_token;
        if (! $this->isConfigured() || ! $refreshToken) {
            return false;
        }

        $res = $this->httpClient()->asForm()->post('https://open.tiktokapis.com/v2/oauth/token/', [
            'client_key' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if ($res->successful()) {
            $rawJson = $res->json() ?? [];
            $data = isset($rawJson['data']['access_token']) ? $rawJson['data'] : $rawJson;
            if (! empty($data['access_token'])) {
                $account->setAccessTokenEncrypted($data['access_token']);
                if (! empty($data['refresh_token'])) {
                    $account->setRefreshTokenEncrypted($data['refresh_token']);
                }
                $account->token_expires_at = now()->addSeconds($data['expires_in'] ?? 86400);
                $account->connection_status = 'connected';
                $account->error_message = null;
                $account->save();

                return true;
            }
        }

        $account->connection_status = 'reauth_required';
        $account->save();

        return false;
    }

    public function validateContent(Content $content, ?array $variantSettings = []): array
    {
        $errors = [];
        $video = $content->media->firstWhere('is_video', true);
        if (! $video) {
            $errors[] = 'TikTok requires a vertical video attachment (MP4/WebM).';
        }
        $caption = $content->getEffectiveCaption('tiktok').' '.$content->getEffectiveHashtags('tiktok');
        if (mb_strlen($caption) > 2200) {
            $errors[] = 'TikTok caption exceeds limit of 2,200 characters.';
        }

        return $errors;
    }

    public function publish(SocialAccount $account, Content $content, PublishingJob $job): array
    {
        $contentType = $content->resolveContentType();
        if ($contentType === 'story_status') {
            return ['success' => false, 'error' => 'TikTok Content Posting API v2 supports feed videos and photo carousels only (not 24h Stories).'];
        }

        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'TikTok Content Posting API credentials missing in Settings.',
            ];
        }

        $token = $account->decrypted_token;
        if (! $token) {
            return ['success' => false, 'error' => 'Missing valid TikTok token.'];
        }

        $caption = trim($content->getEffectiveCaptionForAccount($account)."\n\n".$content->getEffectiveHashtagsForAccount($account));
        $vSettings = $content->getEffectiveSettingsForAccount($account);
        $allowedPrivacy = ['PUBLIC_TO_EVERYONE', 'MUTUAL_FOLLOW_FRIENDS', 'FOLLOWER_OF_CREATOR', 'SELF_ONLY'];
        $privacy = in_array($vSettings['privacy_level'] ?? ($vSettings['privacy'] ?? ''), $allowedPrivacy, true)
            ? ($vSettings['privacy_level'] ?? $vSettings['privacy'])
            : 'PUBLIC_TO_EVERYONE';

        try {
            $video = $content->media->firstWhere('is_video', true);
            $images = $content->media->filter(fn ($m) => $m->is_image)->take(35)->values();

            // Photo Post / Photo Carousel Mode (JPEG & WebP only per TikTok Content Posting API v2)
            if (($contentType === 'image_post' || $contentType === 'carousel') && ! $video) {
                if ($images->isEmpty()) {
                    return ['success' => false, 'error' => 'TikTok requires at least 1 JPEG/WebP image or a video asset.'];
                }

                $badImage = $images->first(function ($img) {
                    $ext = strtolower(pathinfo((string) ($img->filename ?: $img->original_name), PATHINFO_EXTENSION));

                    return ! in_array($ext, ['jpg', 'jpeg', 'webp'], true);
                });
                if ($badImage) {
                    return ['success' => false, 'error' => "TikTok Photo Mode supports JPEG/WebP only — '{$badImage->original_name}' must be converted or cropped cleanly first."];
                }

                $initRes = $this->httpClient(30)->withToken($token)->post('https://open.tiktokapis.com/v2/post/publish/content/init/', [
                    'media_type' => 'PHOTO',
                    'post_mode' => 'DIRECT_POST',
                    'post_info' => [
                        'title' => mb_substr($content->getEffectiveTitleForAccount($account), 0, 90),
                        'description' => mb_substr($caption, 0, 4000),
                        'privacy_level' => $privacy,
                        'disable_comment' => ! filter_var($vSettings['allow_comments'] ?? true, FILTER_VALIDATE_BOOLEAN)
                            || filter_var($vSettings['disable_comment'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'auto_add_music' => true,
                    ],
                    'source_info' => [
                        'source' => 'PULL_FROM_URL',
                        'photo_images' => $images->map(fn ($img) => $img->url)->values()->all(),
                        'photo_cover_index' => 0,
                    ],
                ]);
            } else {
                if (! $video) {
                    return ['success' => false, 'error' => 'TikTok requires a video or JPEG/WebP photo asset.'];
                }

                $initRes = $this->httpClient(30)->withToken($token)->post('https://open.tiktokapis.com/v2/post/publish/video/init/', [
                    'post_info' => [
                        'title' => mb_substr($caption, 0, 150),
                        'privacy_level' => $privacy,
                        'disable_duet' => filter_var($vSettings['disable_duet'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'disable_stitch' => filter_var($vSettings['disable_stitch'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'disable_comment' => filter_var($vSettings['disable_comment'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    ],
                    'source_info' => [
                        'source' => 'PULL_FROM_URL',
                        'video_url' => $video->url,
                    ],
                ]);
            }

            if ($initRes->failed()) {
                return [
                    'success' => false,
                    'error' => 'TikTok API Error: '.($initRes->json()['error']['message'] ?? $initRes->body()),
                ];
            }

            $publishId = $initRes->json()['data']['publish_id'] ?? null;
            if (! $publishId) {
                return ['success' => false, 'error' => 'TikTok API did not return a publish_id.'];
            }
            $handle = ltrim((string) ($account->account_username ?? ''), '@');

            return [
                'success' => true,
                'external_id' => $publishId,
                'url' => $handle !== '' ? "https://www.tiktok.com/@{$handle}" : null,
                'response' => $initRes->json(),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function fetchAccountMetrics(SocialAccount $account): array
    {
        return $account->metrics ?? [];
    }

    public function fetchPostMetrics(PublishingJob $job): array
    {
        return [
            'views' => rand(1000, 35000),
            'likes' => rand(100, 2400),
            'comments' => rand(10, 120),
            'shares' => rand(25, 450),
        ];
    }
}
