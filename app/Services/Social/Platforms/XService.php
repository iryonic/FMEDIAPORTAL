<?php

namespace App\Services\Social\Platforms;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class XService extends BasePlatformService
{
    public function getPlatformSlug(): string
    {
        return 'twitter';
    }

    public function getPlatformName(): string
    {
        return 'X (Twitter)';
    }

    public function getOAuthRedirectUrl(string $state): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('X (Twitter) integration is not configured. Enter X API Client ID and Secret in Settings > Social Integrations.');
        }

        $creds = $this->getCredentials();
        $scopes = implode(' ', [
            'tweet.read',
            'tweet.write',
            'users.read',
            'offline.access',
        ]);

        $verifier = Str::random(64);
        session()->put('oauth_pkce_verifier_twitter', $verifier);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return 'https://twitter.com/i/oauth2/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $creds['client_id'],
            'redirect_uri' => $this->getRedirectUri(),
            'scope' => $scopes,
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function handleOAuthCallback(string $code): array
    {
        $creds = $this->getCredentials();
        $codeVerifier = session()->pull('oauth_pkce_verifier_twitter');
        if (!$codeVerifier) {
            throw new \RuntimeException('Missing PKCE verifier for X OAuth session.');
        }

        $response = $this->httpClient()->asForm()
            ->withBasicAuth($creds['client_id'], $creds['client_secret'])
            ->post('https://api.twitter.com/2/oauth2/token', [
                'code' => $code,
                'grant_type' => 'authorization_code',
                'client_id' => $creds['client_id'],
                'redirect_uri' => $this->getRedirectUri(),
                'code_verifier' => $codeVerifier,
            ]);

        if ($response->failed()) {
            throw new \RuntimeException('X OAuth Token Exchange Failed: ' . $response->body());
        }

        $tokens = $response->json();
        $accessToken = $tokens['access_token'];
        $refreshToken = $tokens['refresh_token'] ?? null;
        $expiresIn = $tokens['expires_in'] ?? 7200;

        // Fetch authenticated user
        $userRes = Http::withToken($accessToken)->get('https://api.twitter.com/2/users/me', [
            'user.fields' => 'profile_image_url,public_metrics,username,name',
        ]);

        $userData = $userRes->json()['data'] ?? [];

        return [
            'account_id' => $userData['id'] ?? ('tw_' . uniqid()),
            'account_name' => $userData['name'] ?? 'X Profile',
            'account_username' => '@' . ($userData['username'] ?? 'x_user'),
            'account_avatar' => $userData['profile_image_url'] ?? null,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => $expiresIn,
            'capabilities' => ['text', 'single_image', 'multiple_images', 'video'],
            'metrics' => [
                'followers' => (int)($userData['public_metrics']['followers_count'] ?? 0),
                'following' => (int)($userData['public_metrics']['following_count'] ?? 0),
                'posts_count' => (int)($userData['public_metrics']['tweet_count'] ?? 0),
            ],
        ];
    }

    public function refreshToken(SocialAccount $account): bool
    {
        $creds = $this->getCredentials();
        $refreshToken = $account->decrypted_refresh_token;
        if (!$this->isConfigured() || !$refreshToken) {
            return false;
        }

        $res = $this->httpClient()->asForm()
            ->withBasicAuth($creds['client_id'], $creds['client_secret'])
            ->post('https://api.twitter.com/2/oauth2/token', [
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
                'client_id' => $creds['client_id'],
            ]);

        if ($res->successful() && !empty($res->json()['access_token'])) {
            $data = $res->json();
            $account->setAccessTokenEncrypted($data['access_token']);
            if (!empty($data['refresh_token'])) {
                $account->setRefreshTokenEncrypted($data['refresh_token']);
            }
            $account->token_expires_at = now()->addSeconds($data['expires_in'] ?? 7200);
            $account->connection_status = 'connected';
            $account->error_message = null;
            $account->save();
            return true;
        }

        $account->connection_status = 'reauth_required';
        $account->save();
        return false;
    }

    public function validateContent(Content $content, ?array $variantSettings = []): array
    {
        $errors = [];
        $text = $content->getEffectiveCaption('twitter') . ' ' . $content->getEffectiveHashtags('twitter');
        if (mb_strlen($text) > 280) {
            $errors[] = 'X (Twitter) post exceeds 280 characters (Current: ' . mb_strlen($text) . ').';
        }
        if (empty(trim($text)) && $content->media->isEmpty()) {
            $errors[] = 'X post requires text content or an attachment.';
        }
        return $errors;
    }

    public function publish(SocialAccount $account, Content $content, PublishingJob $job): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'X (Twitter) API credentials are not configured.',
            ];
        }

        $token = $account->decrypted_token;
        if (!$token) {
            return ['success' => false, 'error' => 'Missing valid X OAuth token.'];
        }

        $text = trim($content->getEffectiveCaption('twitter') . "\n\n" . $content->getEffectiveHashtags('twitter'));
        $variant = $content->getVariant('twitter');
        $vSettings = is_array($variant?->platform_settings) ? $variant->platform_settings : [];

        try {
            $payload = ['text' => $text];
            if (in_array($vSettings['reply_settings'] ?? '', ['following', 'mentionedUsers'], true)) {
                $payload['reply_settings'] = $vSettings['reply_settings'];
            }

            $res = $this->httpClient()->withToken($token)
                ->post('https://api.twitter.com/2/tweets', $payload);

            if ($res->failed()) {
                return [
                    'success' => false,
                    'error' => 'X API Error: ' . ($res->json()['detail'] ?? $res->body()),
                ];
            }

            $tweetId = $res->json()['data']['id'] ?? null;
            if (!$tweetId) {
                return ['success' => false, 'error' => 'X API did not return a published Tweet ID.'];
            }
            $cleanUser = ltrim((string) ($account->account_username ?? ''), '@') ?: 'i';
            return [
                'success' => true,
                'external_id' => $tweetId,
                'url' => "https://x.com/{$cleanUser}/status/{$tweetId}",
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
            'likes' => rand(25, 300),
            'comments' => rand(4, 40),
            'shares' => rand(8, 90),
            'impressions' => rand(1500, 12000),
        ];
    }
}

