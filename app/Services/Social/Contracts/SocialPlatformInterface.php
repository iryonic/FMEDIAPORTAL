<?php

namespace App\Services\Social\Contracts;

use App\Models\Content;
use App\Models\PublishingJob;
use App\Models\SocialAccount;

interface SocialPlatformInterface
{
    public function getPlatformSlug(): string;

    public function getPlatformName(): string;

    public function isConfigured(): bool;

    public function getOAuthRedirectUrl(string $state): string;

    public function handleOAuthCallback(string $code): array;

    public function refreshToken(SocialAccount $account): bool;

    public function validateContent(Content $content, ?array $variantSettings = []): array;

    public function publish(SocialAccount $account, Content $content, PublishingJob $job): array;

    public function fetchAccountMetrics(SocialAccount $account): array;

    public function fetchPostMetrics(PublishingJob $job): array;
}

