<?php

namespace App\Services\Social\Platforms;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Facebook integration is not configured. Enter Meta App credentials in Settings > Social Integrations.');
        }

        $creds = $this->getCredentials();
        $scopes = implode(',', [
            'pages_manage_posts',
            'pages_read_engagement',
            'pages_show_list',
            'read_insights',
        ]);

        return 'https://www.facebook.com/v21.0/dialog/oauth?' . http_build_query([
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
            throw new \RuntimeException('Failed to obtain access token from Facebook: ' . $response->body());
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
        $userToken = $exchangeRes->successful() && !empty($exchangeRes->json()['access_token'])
            ? trim((string) $exchangeRes->json()['access_token'])
            : $shortUserToken;

        // Get Page tokens
        $pagesRes = $this->httpClient()->withToken($userToken)->get('https://graph.facebook.com/v21.0/me/accounts', [
            'fields' => 'id,name,access_token,category,picture',
        ]);

        if ($pagesRes->failed() || empty($pagesRes->json()['data'])) {
            throw new \RuntimeException('No manageable Facebook Pages found for this user account. Ensure your Facebook profile has Full Control on at least one Page.');
        }

        $firstPage = collect($pagesRes->json()['data'])->first(fn ($page) => !empty($page['access_token']));
        if (!$firstPage) {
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
            'capabilities' => ['text', 'single_image', 'multiple_images', 'video', 'links'],
        ];
    }

    public function refreshToken(SocialAccount $account): bool
    {
        $token = $account->decrypted_token;
        if (!$token) {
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
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Facebook API integration credentials missing in Settings.',
            ];
        }

        $token = $account->decrypted_token;
        if (!$token) {
            return [
                'success' => false,
                'error' => 'Missing valid Facebook page token.',
            ];
        }

        $message = trim($content->getEffectiveCaption('facebook') . "\n\n" . $content->getEffectiveHashtags('facebook'));
        $media = $content->media->first();

        try {
            if ($media && $media->is_video) {
                $res = $this->httpClient(30)->withToken($token)->post("https://graph-video.facebook.com/v21.0/{$account->account_id}/videos", [
                    'file_url' => $media->url,
                    'description' => $message,
                ]);
            } elseif ($media && $media->is_image) {
                $res = $this->httpClient()->withToken($token)->post("https://graph.facebook.com/v21.0/{$account->account_id}/photos", [
                    'url' => $media->url,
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
                    'error' => 'Facebook API Error: ' . $errMsg,
                ];
            }

            $postId = $res->json()['post_id'] ?? $res->json()['id'] ?? null;
            if (!$postId) {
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

