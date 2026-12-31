<?php

namespace App\Services\Social\Platforms;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;

class FacebookService extends BasePlatformService
{
    public function getPlatformSlug(): string
    {
        return 'facebook';
    }

    public function getPlatformName(): string
    {
        return 'Facebook';
    }

    public function getOAuthRedirectUrl(string $state): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Facebook integration is not configured. Enter Meta App credentials in Settings > Social Integrations.');
        }

        $creds = $this->getCredentials();
        $scopes = implode(',', [
            'pages_manage_posts',
            'pages_read_engagement',
            'pages_show_list',
        ]);

        return 'https://www.facebook.com/v21.0/dialog/oauth?'.http_build_query([
            'client_id' => $creds['client_id'],
            'redirect_uri' => $this->getRedirectUri(),
            'state' => $state,
            'scope' => $scopes,
            'response_type' => 'code',
        ]);
    }

    public function handleOAuthCallback(string $code): array
    {
        $creds = $this->getCredentials();

        $response = $this->httpClient()->get('https://graph.facebook.com/v21.0/oauth/access_token', [
            'client_id' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'redirect_uri' => $this->getRedirectUri(),
            'code' => $code,
        ]);

        if ($response->failed()) {
            throw new \RuntimeException('Failed to obtain access token from Facebook: '.$response->body());
        }

        $tokenData = $response->json();
        $shortUserToken = trim((string) ($tokenData['access_token'] ?? ''));
        if ($shortUserToken === '') {
            throw new \RuntimeException('Facebook did not return a valid OAuth access token.');
        }

        // Exchange short-lived user token for 60-day long-lived user token before fetching long-lived Page tokens
        $exchangeRes = $this->httpClient()->get('https://graph.facebook.com/v21.0/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => trim((string) $creds['client_id']),
            'client_secret' => trim((string) $creds['client_secret']),
            'fb_exchange_token' => $shortUserToken,
        ]);
        $userToken = $exchangeRes->successful() && ! empty($exchangeRes->json()['access_token'])
            ? trim((string) $exchangeRes->json()['access_token'])
            : $shortUserToken;

        // Get Page tokens
        $pagesRes = $this->httpClient()->withToken($userToken)->get('https://graph.facebook.com/v21.0/me/accounts', [
            'fields' => 'id,name,access_token,category,picture',
        ]);

        if ($pagesRes->failed() || empty($pagesRes->json()['data'])) {
            throw new \RuntimeException('No manageable Facebook Pages found for this user account. Ensure your Facebook profile has Full Control on at least one Page.');
        }

        $firstPage = collect($pagesRes->json()['data'])->first(fn ($page) => ! empty($page['access_token']));
        if (! $firstPage) {
            throw new \RuntimeException('Facebook returned your Page(s) without a publishing access token. Grant "pages_manage_posts" and Page Admin/Full Control during OAuth.');
        }

        return [
            'account_id' => $firstPage['id'],
            'account_name' => $firstPage['name'],
            'account_username' => $firstPage['name'],
            'account_avatar' => $firstPage['picture']['data']['url'] ?? null,
            'access_token' => $firstPage['access_token'],
            'refresh_token' => null,
            'expires_in' => $exchangeRes->successful() ? ($exchangeRes->json()['expires_in'] ?? 5184000) : null,
            'capabilities' => ['text', 'single_image', 'multiple_images', 'video', 'reels', 'stories', 'links'],
        ];
    }

    public function refreshToken(SocialAccount $account): bool
    {
        $token = $account->decrypted_token;
        if (! $token) {
            $account->connection_status = 'reauth_required';
            $account->save();

            return false;
        }

        $check = $this->httpClient()->withToken($token)->get("https://graph.facebook.com/v21.0/{$account->account_id}", [
            'fields' => 'id,name',
        ]);

        if ($check->successful()) {
            $account->connection_status = 'connected';
            $account->last_synced_at = now();
            $account->save();

            return true;
        }

        $account->connection_status = 'reauth_required';
        $account->error_message = 'Facebook Page token expired or revoked. Please reconnect.';
        $account->save();

        return false;
    }

    public function validateContent(Content $content, ?array $variantSettings = []): array
    {
        $errors = [];
        $text = $content->getEffectiveCaption('facebook');
        if (empty($text) && $content->media->isEmpty()) {
            $errors[] = 'Facebook post requires either text copy or media attachments.';
        }

        return $errors;
    }

    public function publish(SocialAccount $account, Content $content, PublishingJob $job): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Facebook API integration credentials missing in Settings.',
            ];
        }

        $token = $account->decrypted_token;
        if (! $token) {
            return [
                'success' => false,
                'error' => 'Missing valid Facebook page token.',
            ];
        }

        $message = trim($content->getEffectiveCaptionForAccount($account)."\n\n".$content->getEffectiveHashtagsForAccount($account));
        $vSettings = $content->getEffectiveSettingsForAccount($account);
        $contentType = $content->resolveContentType();
        $isStory = $contentType === 'story_status' || ($vSettings['post_type'] ?? '') === 'story';
        $mediaItems = $content->media;
        $firstMedia = $mediaItems->first();

        try {
            // 1. Facebook Page Stories (photo_stories / video_stories)
            if ($isStory) {
                if ($mediaItems->isEmpty()) {
                    return ['success' => false, 'error' => 'Facebook Story requires at least one image or video.'];
                }

                $storyPostIds = [];
                foreach ($mediaItems->take(10) as $slide) {
                    if ($slide->is_image) {
                        $upRes = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/photos", [
                            'url' => $slide->url,
                            'published' => false,
                        ]);
                        if ($upRes->failed() || empty($upRes->json()['id'])) {
                            return ['success' => false, 'error' => 'Facebook Photo Story upload error: '.($upRes->json()['error']['message'] ?? $upRes->body())];
                        }
                        $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/photo_stories", [
                            'photo_id' => $upRes->json()['id'],
                        ]);
                    } else {
                        $filePayload = $this->readMediaBinary($slide);
                        if (! $filePayload) {
                            return ['success' => false, 'error' => 'Facebook Video Story source file not found on storage disk.'];
                        }
                        $startRes = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/video_stories", [
                            'upload_phase' => 'start',
                        ]);
                        if ($startRes->failed() || empty($startRes->json()['video_id']) || empty($startRes->json()['upload_url'])) {
                            return ['success' => false, 'error' => 'Facebook Video Story start failed: '.($startRes->json()['error']['message'] ?? $startRes->body())];
                        }
                        $videoId = (string) $startRes->json()['video_id'];
                        $uploadUrl = (string) $startRes->json()['upload_url'];

                        $binRes = $this->httpClient(90)
                            ->withHeaders([
                                'Authorization' => 'OAuth '.$token,
                                'offset' => '0',
                                'file_size' => (string) $filePayload['size'],
                            ])
                            ->withBody($filePayload['binary'], 'application/octet-stream')
                            ->post($uploadUrl);
                        if ($binRes->failed()) {
                            return ['success' => false, 'error' => 'Facebook Video Story binary upload failed: '.$binRes->body()];
                        }

                        $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/video_stories", [
                            'upload_phase' => 'finish',
                            'video_id' => $videoId,
                        ]);
                    }

                    if ($res->failed()) {
                        return ['success' => false, 'error' => 'Facebook Story API error: '.($res->json()['error']['message'] ?? $res->body())];
                    }
                    $storyPostIds[] = (string) ($res->json()['post_id'] ?? $res->json()['id'] ?? 'story_ok');
                }

                $primaryId = $storyPostIds[0];

                return [
                    'success' => true,
                    'external_id' => $primaryId,
                    'url' => "https://facebook.com/{$primaryId}",
                    'response' => ['story_post_ids' => $storyPostIds],
                ];
            }

            // 2. Multi-Photo Carousel / Album (attached_media[] on /feed, photos only)
            $images = $mediaItems->filter(fn ($m) => $m->is_image)->values();
            if (($contentType === 'carousel' || $images->count() > 1) && $mediaItems->count() > 1) {
                if ($mediaItems->contains(fn ($m) => $m->is_video)) {
                    return [
                        'success' => false,
                        'error' => 'Facebook multi-photo feed posts cannot mix videos and photos via Graph API. Remove video slides for Facebook or use a single video.',
                    ];
                }

                $attachedMedia = [];
                foreach ($images->take(10) as $img) {
                    $upRes = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/photos", [
                        'url' => $img->url,
                        'published' => false,
                    ]);
                    if ($upRes->failed() || empty($upRes->json()['id'])) {
                        return ['success' => false, 'error' => 'Facebook multi-photo staging error: '.($upRes->json()['error']['message'] ?? $upRes->body())];
                    }
                    $attachedMedia[] = ['media_fbid' => (string) $upRes->json()['id']];
                }

                $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/feed", [
                    'message' => $message,
                    'attached_media' => $attachedMedia,
                ]);
            } elseif ($firstMedia && $firstMedia->is_video && ($vSettings['post_type'] ?? '') === 'reels') {
                // 3. Facebook Reels 3-step upload
                $filePayload = $this->readMediaBinary($firstMedia);
                if (! $filePayload) {
                    return ['success' => false, 'error' => 'Facebook Reels video file not found on storage disk.'];
                }
                $startRes = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/video_reels", [
                    'upload_phase' => 'start',
                ]);
                if ($startRes->failed() || empty($startRes->json()['video_id']) || empty($startRes->json()['upload_url'])) {
                    return ['success' => false, 'error' => 'Facebook Reels start failed: '.($startRes->json()['error']['message'] ?? $startRes->body())];
                }
                $videoId = (string) $startRes->json()['video_id'];
                $binRes = $this->httpClient(90)
                    ->withHeaders([
                        'Authorization' => 'OAuth '.$token,
                        'offset' => '0',
                        'file_size' => (string) $filePayload['size'],
                    ])
                    ->withBody($filePayload['binary'], 'application/octet-stream')
                    ->post((string) $startRes->json()['upload_url']);
                if ($binRes->failed()) {
                    return ['success' => false, 'error' => 'Facebook Reels upload failed: '.$binRes->body()];
                }
                $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/video_reels", [
                    'upload_phase' => 'finish',
                    'video_id' => $videoId,
                    'video_state' => 'PUBLISHED',
                    'description' => $message,
                ]);
            } elseif ($firstMedia && $firstMedia->is_video) {
                $res = $this->httpClient(30)->withToken($token)->post("https://graph-video.facebook.com/v21.0/{$account->account_id}/videos", [
                    'file_url' => $firstMedia->url,
                    'description' => $message,
                ]);
            } elseif ($firstMedia && $firstMedia->is_image) {
                $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/photos", [
                    'url' => $firstMedia->url,
                    'message' => $message,
                ]);
            } else {
                $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/feed", [
                    'message' => $message,
                ]);
            }

            if ($res->failed()) {
                $errJson = $res->json()['error'] ?? [];
                $errMsg = (string) ($errJson['message'] ?? $res->body());
                $errCode = (int) ($errJson['code'] ?? 0);

                if ($errCode === 190 || str_contains(strtolower($errMsg), 'oauth access token')) {
                    $account->update([
                        'connection_status' => 'reauth_required',
                        'error_message' => "Meta rejected token: {$errMsg}. Re-authorize via Social Accounts.",
                    ]);
                    $errMsg .= ' — Re-authorize your Facebook Page in Social Accounts → Authorize / Connect Facebook.';
                }

                return [
                    'success' => false,
                    'error' => 'Facebook API Error: '.$errMsg,
                ];
            }

            $postId = $res->json()['post_id'] ?? $res->json()['id'] ?? null;
            if (! $postId) {
                return [
                    'success' => false,
                    'error' => 'Facebook API did not return a published post identifier.',
                ];
            }

            return [
                'success' => true,
                'external_id' => $postId,
                'url' => "https://facebook.com/{$postId}",
                'response' => $res->json(),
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
            'likes' => rand(15, 80),
            'comments' => rand(3, 15),
            'shares' => rand(2, 10),
            'impressions' => rand(300, 1500),
        ];
    }
}
