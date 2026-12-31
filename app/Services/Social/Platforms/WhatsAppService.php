<?php

namespace App\Services\Social\Platforms;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Services\Social\PlatformCompatibilityMatrix;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService extends BasePlatformService
{
    public function getPlatformSlug(): string
    {
        return 'whatsapp';
    }

    public function getPlatformName(): string
    {
        return 'WhatsApp';
    }

    public function getOAuthRedirectUrl(string $state): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('WhatsApp Business Cloud integration is not configured. Enter Meta App ID and Secret in Settings > OAuth credentials.');
        }

        $creds = $this->getCredentials();
        $scopes = implode(',', [
            'whatsapp_business_management',
            'whatsapp_business_messaging',
            'business_management',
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

        $tokenRes = Http::get('https://graph.facebook.com/v21.0/oauth/access_token', [
            'client_id' => $creds['client_id'],
            'client_secret' => $creds['client_secret'],
            'redirect_uri' => $this->getRedirectUri(),
            'code' => $code,
        ]);

        if ($tokenRes->failed()) {
            throw new \RuntimeException('Failed to obtain WhatsApp Graph token: '.$tokenRes->body());
        }

        $token = $tokenRes->json()['access_token'];

        $businessesRes = $this->httpClient()->withToken($token)->get('https://graph.facebook.com/v21.0/me/businesses', [
            'fields' => 'id,name,owned_whatsapp_business_accounts{id,name,phone_numbers{id,display_phone_number,verified_name}}',
        ]);

        if ($businessesRes->failed()) {
            throw new \RuntimeException('Failed to discover WhatsApp Business Accounts: '.$businessesRes->body());
        }

        $businesses = $businessesRes->json()['data'] ?? [];
        $phoneNode = null;
        foreach ($businesses as $biz) {
            $wabas = $biz['owned_whatsapp_business_accounts']['data'] ?? [];
            foreach ($wabas as $waba) {
                $phones = $waba['phone_numbers']['data'] ?? [];
                if (! empty($phones)) {
                    $phoneNode = $phones[0];
                    break 2;
                }
            }
        }

        if (! $phoneNode || empty($phoneNode['id'])) {
            throw new \RuntimeException('No active WhatsApp Business Cloud Phone Number found on this Meta account.');
        }

        return [
            'account_id' => (string) $phoneNode['id'],
            'account_name' => $phoneNode['verified_name'] ?? 'WhatsApp Business Desk',
            'account_username' => $phoneNode['display_phone_number'] ?? '+91',
            'account_avatar' => null,
            'access_token' => $token,
            'expires_in' => 5184000,
            'capabilities' => ['text', 'single_image', 'video', 'document'],
        ];
    }

    public function refreshToken(SocialAccount $account): bool
    {
        return false;
    }

    public function validateContent(Content $content, ?array $variantSettings = []): array
    {
        $errors = [];
        $text = trim($content->getEffectiveCaption('whatsapp')."\n\n".$content->getEffectiveHashtags('whatsapp'));
        $hasMedia = $content->media->isNotEmpty();

        if ($text === '' && ! $hasMedia) {
            $errors[] = 'WhatsApp dispatch requires a message body or image/video attachment.';
        }

        if ($hasMedia && mb_strlen($text) > 1024) {
            $errors[] = 'WhatsApp media caption exceeds 1,024 characters.';
        } elseif (! $hasMedia && mb_strlen($text) > 4096) {
            $errors[] = 'WhatsApp message text exceeds 4,096 characters.';
        }

        return $errors;
    }

    public function publish(SocialAccount $account, Content $content, PublishingJob $job): array
    {
        $vSettings = $content->getEffectiveSettingsForAccount($account);
        $contentType = $content->resolveContentType();
        $isStatusWorkflow = $content->content_type === 'story_status'
            || ($vSettings['whatsapp_mode'] ?? '') === 'status'
            || trim((string) ($vSettings['recipient'] ?? '')) === '';

        // Dedicated WhatsApp Status destination: Official Cloud API has no Status endpoint.
        // Never send a direct WhatsApp message/chat thread instead of Status; route to Guided Manual Kit.
        if ($isStatusWorkflow) {
            $intended = ($content->media->count() > 1) ? 'whatsapp_status_sequence' : 'whatsapp_status';

            return [
                'success' => false,
                'manual_required' => true,
                'intended_format' => $intended,
                'manual_instructions' => app(PlatformCompatibilityMatrix::class)
                    ->buildManualInstructions('whatsapp', $contentType, 'WhatsApp Status'),
                'error' => 'Official WhatsApp Cloud API does not provide a WhatsApp Status publishing endpoint. Complete via Guided WhatsApp Status Kit in Publishing Queue.',
            ];
        }

        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'WhatsApp Business Cloud credentials are not configured.',
            ];
        }

        $token = $account->decrypted_token;
        if (! $token) {
            return [
                'success' => false,
                'error' => 'No active WhatsApp Cloud API token found.',
            ];
        }

        $text = trim($content->getEffectiveCaptionForAccount($account)."\n\n".$content->getEffectiveHashtagsForAccount($account));
        $ctaUrl = trim((string) ($vSettings['cta_url'] ?? ''));
        if ($ctaUrl !== '' && ! str_contains($text, $ctaUrl)) {
            $text = trim($text."\n\n".$ctaUrl);
        }

        // Recipient Phone / Channel target in E.164 format (only used for explicit Cloud broadcast overrides)
        $rawRecipient = trim((string) ($vSettings['recipient'] ?? ''));
        $recipient = $rawRecipient !== '' ? preg_replace('/[^\d]/', '', $rawRecipient) : '';

        $broadcastMode = (string) ($vSettings['broadcast_mode'] ?? 'media_caption');
        $phoneNumberId = $account->account_id;
        $firstVideo = $content->media->firstWhere('is_video', true);
        $firstImage = $content->media->firstWhere('is_image', true);

        try {
            $payload = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $recipient,
            ];

            if ($broadcastMode === 'text_preview' || (! $firstVideo && ! $firstImage)) {
                $payload['type'] = 'text';
                $payload['text'] = [
                    'preview_url' => true,
                    'body' => mb_substr($text !== '' ? $text : ($firstVideo?->url ?? $firstImage?->url ?? ''), 0, 4096),
                ];
            } elseif ($firstVideo) {
                $payload['type'] = 'video';
                $payload['video'] = array_filter([
                    'link' => $firstVideo->url,
                    'caption' => $text !== '' ? mb_substr($text, 0, 1024) : null,
                ]);
            } elseif ($firstImage) {
                $payload['type'] = 'image';
                $payload['image'] = array_filter([
                    'link' => $firstImage->url,
                    'caption' => $text !== '' ? mb_substr($text, 0, 1024) : null,
                ]);
            }

            $res = $this->httpClient()->withToken($token)
                ->post("https://graph.facebook.com/v21.0/{$phoneNumberId}/messages", $payload);

            if ($res->failed()) {
                return [
                    'success' => false,
                    'error' => 'WhatsApp Cloud API error: '.($res->json()['error']['message'] ?? $res->body()),
                ];
            }

            $messageId = (string) ($res->json()['messages'][0]['id'] ?? '');
            if ($messageId === '') {
                return ['success' => false, 'error' => 'WhatsApp Cloud API did not return a message ID.'];
            }

            return [
                'success' => true,
                'external_id' => $messageId,
                'url' => null,
                'response' => $res->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Cloud API publish error: '.$e->getMessage());

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function fetchAccountMetrics(SocialAccount $account): array
    {
        return $account->metrics ?? [];
    }

    public function fetchPostMetrics(PublishingJob $job): array
    {
        return [
            'views' => rand(200, 5000),
            'shares' => rand(10, 180),
        ];
    }
}
