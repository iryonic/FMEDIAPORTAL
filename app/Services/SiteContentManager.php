<?php

namespace App\Services;

use App\Models\BlogPost;
use App\Models\MediaAsset;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;

class SiteContentManager
{
    public static function defaults(): array
    {
        $heroFallback = asset('images/studio-hero.jpg');

        return [
            // Workspace Brand Accent Color, Typography & Page Transitions
            'brand_primary_color' => '#673DE6',
            'admin_font_family' => 'inter',
            'page_transitions_enabled' => '1',
            'page_transition_style' => 'curtain',
            'page_transition_scope' => 'both',

            // Navigation, Theme Colors, Subpage Headers & Footer
            'site_bg_color' => '#F5F500',
            'site_footer_tagline' => 'An all-in-one integrated media company delivering daily news, original video series, and informative stories across every screen.',
            'site_footer_copyright' => 'All rights reserved.',
            'site_work_title_main' => 'SPECIAL',
            'site_work_title_accent' => 'REPORTS.',
            'site_videos_title_main' => 'WATCH &',
            'site_videos_title_accent' => 'REELS.',
            'site_journal_title_main' => 'NEWS &',
            'site_journal_title_accent' => 'GUIDES.',

            // Blog Portal (/blogs) Global Customization
            'blog_hero_kicker' => 'Integrated News & Original Journalism',
            'blog_hero_subtitle' => 'Deep reporting, verified explainers, field photo essays, and commentary from our pan-India editorial desks.',
            'blog_layout_mode' => 'editorial_grid',
            'blog_posts_per_page' => '9',
            'blog_accent_color' => '',
            'blog_show_featured_banner' => '1',
            'blog_show_breaking_ticker' => '1',
            'blog_show_trending_strip' => '1',
            'blog_show_reading_progress' => '1',
            'blog_show_author_avatars' => '1',

            // 01. Hero
            'site_hero_line_1' => 'NEWS, ORIGINAL',
            'site_hero_line_2' => 'STORIES &',
            'site_hero_line_3' => 'IDEAS.',
            'site_hero_subtitle' => 'An all-in-one integrated media company covering daily news, original video shows, vertical reels, and informative deep dives built to keep audiences ahead.',
            'site_hero_cta_primary' => 'Explore coverage',
            'site_hero_cta_secondary' => 'Watch showreel',
            'site_hero_image' => $heroFallback,
            'site_hero_overlap_image' => $heroFallback,
            'site_hero_video_url' => '',

            // 02. About
            'site_about_title_1' => 'ONE INTEGRATED',
            'site_about_title_2' => 'MEDIA NETWORK.',
            'site_about_kicker' => 'Who We Are',
            'site_about_lead' => 'Built as a unified newsroom and original content studio—bringing breaking news, video shows, and practical knowledge together under one roof.',
            'site_about_body' => 'Instead of keeping print desks, video crews, and digital channels separate, our journalists, producers, and editors work side by side to report timely news, craft original programming, and explain complex topics clearly.',
            'site_about_focus_label' => 'What We Cover',
            'site_about_focus_value' => 'News, Originals & Explainers',
            'site_about_workflow_label' => 'Delivery Model',
            'site_about_workflow_value' => 'Integrated Multi-Platform',
            'site_about_image' => '',

            // 03. Formats & Coverage ("ALL-IN-ONE MEDIA")
            'site_services_title' => 'ALL-IN-ONE MEDIA',
            'site_services_intro' => 'Three unified content pillars built for how modern audiences follow news, watch shows, and learn.',
            'site_services' => [
                [
                    'title' => 'Original Video & Reels',
                    'description' => 'Daily video bulletins, deep-dive explainers, studio interviews, and native 9:16 vertical reels produced in-house.',
                    'cta_label' => 'Watch videos & reels',
                    'link_url' => '/videos',
                    'image_url' => '',
                ],
                [
                    'title' => 'News & Special Coverage',
                    'description' => 'Verified news dispatches, special investigative series, field photojournalism, and data-backed coverage across key beats.',
                    'cta_label' => 'Browse special reports',
                    'link_url' => '/work',
                    'image_url' => '',
                ],
                [
                    'title' => 'Informative Articles & Guides',
                    'description' => 'Clear, readable articles, public-interest explainers, technology briefings, and commentary published every week.',
                    'cta_label' => 'Read news & guides',
                    'link_url' => '/blogs',
                    'image_url' => '',
                ],
            ],

            // 04 & 05. Coverage, Videos & Statistics Sections
            'site_work_section_title_main' => 'SPECIAL',
            'site_work_section_title_accent' => 'COVERAGE',
            'site_work_section_cta' => 'All coverage',
            'site_videos_section_title' => 'ORIGINAL VIDEOS & REELS',
            'site_videos_section_cta' => 'Watch all videos',
            'site_stats_title' => 'THE NETWORK IN NUMBERS',
            'site_stat_1_label' => 'Published Special Reports',
            'site_stat_2_label' => 'Original Videos & Reels',
            'site_stat_3_label' => 'Active Coverage Beats',
            'site_stat_4_label' => 'Broadcast & Social Channels',

            // 06. Newsroom Process
            'site_process_title_1' => 'FROM BREAKING',
            'site_process_title_2' => 'STORY TO SCREEN',
            'site_process_intro' => 'Four disciplined newsroom stages turning verified reporting and original concepts into clear, multi-platform media.',
            'site_process_stages' => [
                [
                    'num' => '01',
                    'title' => 'RESEARCH & REPORT',
                    'description' => 'Reporters and researchers verify sources, collect field visuals, and lock the core facts behind every story.',
                    'image_url' => '',
                ],
                [
                    'num' => '02',
                    'title' => 'SCRIPT & FORMAT',
                    'description' => 'Editors shape each piece simultaneously for readable long-form dispatches, 16:9 shows, and 9:16 vertical reels.',
                    'image_url' => '',
                ],
                [
                    'num' => '03',
                    'title' => 'SHOOT & EDIT',
                    'description' => 'Producers capture studio segments, motion graphics, sound mixes, and clear visual pacing in our internal bays.',
                    'image_url' => '',
                ],
                [
                    'num' => '04',
                    'title' => 'PUBLISH EVERYWHERE',
                    'description' => 'Coordinated drops reach readers and viewers simultaneously across our portal, YouTube, Instagram, Facebook, X, LinkedIn, and TikTok.',
                    'image_url' => '',
                ],
            ],

            // 07. Audience & Impact Highlights
            'site_testimonials_title' => 'READER & VIEWER NOTES',
            'client_testimonials' => [],

            // 08. Newsroom / Behind The Creation
            'site_studio_kicker' => 'Behind The Creation',
            'site_studio_title_1' => 'INSIDE OUR',
            'site_studio_title_2' => 'NEWSROOM.',
            'site_studio_intro' => 'Daily news desks, original video rooms, fact-checking notes, and informative dispatches straight from our editorial team.',
            'site_studio_body' => 'Every story we put out passes through a connected newsroom workflow—from field reporting and source verification to multi-format video editing and daily explainers.',
            'site_studio_cta_label' => 'Explore news & guides',
            'site_studio_cta_url' => '/blogs',
            'site_studio_main_caption' => 'Inside our integrated news desk and production studio',
            'site_studio_overlap_caption' => 'Daily broadcast rundown & edit review',
            'site_studio_team_title' => 'EDITORIAL DESK',
            'site_studio_show_team' => '1',
            'site_studio_journal_title' => 'LATEST NEWS & GUIDES',
            'site_studio_journal_cta' => 'All articles',
            'site_studio_show_journal' => '1',
            'site_studio_main_image' => '',
            'site_studio_overlap_image' => '',
            'studio_highlights' => [
                ['label' => 'Editorial Desk', 'value' => 'Daily news bulletins, explainers & fact checks'],
                ['label' => 'Original Production', 'value' => 'Studio series, field reports & 9:16 social reels'],
            ],
            'studio_team_members' => [],

            // 09. Coverage Beats
            'site_brands_custom_list' => '',

            // 10. Contact CTA
            'site_contact_title_1' => 'HAVE A STORY',
            'site_contact_title_2' => 'OR PRESS TIP?',
            'site_contact_body' => 'Send news tips, community stories, press releases, or media collaboration inquiries directly to our editorial desk.',

            // 11. Industry Legal Pages (Privacy Policy & Terms and Conditions)
            'legal_entity_name' => 'Fmmedia Network India Pvt. Ltd.',
            'legal_domain' => 'https://fmmedianetwork.com',
            'legal_contact_email' => 'frontiermashaal@gmail.com',
            'legal_dpo_name' => 'Data Protection & Editorial Compliance Officer',
            'legal_jurisdiction' => 'India (Courts of New Delhi & Srinagar)',

            'legal_privacy_enabled' => '1',
            'legal_privacy_title' => 'Privacy Policy',
            'legal_privacy_subtitle' => 'How {{company_name}} collects, processes, protects, and deletes visitor information, newsroom records, and connected social platform tokens across {{domain}}.',
            'legal_privacy_badge' => 'DPDP Act 2023 • GDPR • Meta & YouTube API Compliant',
            'legal_privacy_effective_date' => 'December 1, 2026',
            'legal_privacy_version' => 'v2.1',
            'legal_privacy_body' => self::defaultPrivacyPolicyHtml(),

            'legal_terms_enabled' => '1',
            'legal_terms_title' => 'Terms & Conditions',
            'legal_terms_subtitle' => 'Governing access to {{domain}}, original journalism, video programming, partner collaborations, and authorized digital publishing workflows operated by {{company_name}}.',
            'legal_terms_badge' => 'Platform Terms • Editorial IP • Commercial Licensing',
            'legal_terms_effective_date' => 'December 1, 2026',
            'legal_terms_version' => 'v2.1',
            'legal_terms_body' => self::defaultTermsAndConditionsHtml(),
        ];
    }

    public static function all(): array
    {
        return Cache::remember('site_content_manager:all', 300, static fn () => self::computeAll());
    }

    private static function computeAll(): array
    {
        $defaults = self::defaults();

        $stored = SystemSetting::whereIn('group', ['public_site', 'general'])
            ->get()
            ->mapWithKeys(function ($row) {
                return [$row->key => $row->value];
            })
            ->all();

        // Preserve compatibility with pre-existing client_testimonials key if set outside group
        if (! array_key_exists('client_testimonials', $stored)) {
            $rawTestimonials = SystemSetting::where('key', 'client_testimonials')->value('value');
            if ($rawTestimonials !== null) {
                $stored['client_testimonials'] = $rawTestimonials;
            }
        }

        $merged = [];
        foreach ($defaults as $key => $defaultValue) {
            if (! array_key_exists($key, $stored) || $stored[$key] === null) {
                $merged[$key] = $defaultValue;

                continue;
            }

            $val = $stored[$key];
            if (is_array($defaultValue)) {
                if (is_string($val)) {
                    $decoded = json_decode($val, true);
                    $merged[$key] = is_array($decoded) ? $decoded : $defaultValue;
                } elseif (is_array($val)) {
                    $merged[$key] = $val;
                } else {
                    $merged[$key] = $defaultValue;
                }
            } else {
                $merged[$key] = trim((string) $val) !== '' ? (string) $val : $defaultValue;
            }
        }

        // General company identity shortcuts
        $merged['app_name'] = trim((string) ($stored['app_name'] ?? '')) ?: 'Fmmedia';
        $merged['company_name'] = trim((string) ($stored['company_name'] ?? '')) ?: 'Fmmedia Network India Pvt. Ltd.';
        $merged['company_email'] = trim((string) ($stored['company_email'] ?? '')) ?: 'desk@fmmedia.in';

        // Allow empty optional strings explicitly when Admin clears them
        foreach ([
            'site_hero_video_url',
            'site_studio_kicker',
            'site_studio_body',
            'site_studio_cta_label',
            'site_studio_cta_url',
            'site_studio_main_caption',
            'site_studio_overlap_caption',
            'legal_privacy_badge',
            'legal_terms_badge',
        ] as $clearableKey) {
            if (array_key_exists($clearableKey, $stored)) {
                $merged[$clearableKey] = trim((string) $stored[$clearableKey]);
            }
        }

        $merged['site_bg_color'] = self::normalizeHexColor($merged['site_bg_color'] ?? '#F5F500');
        $merged['brand_primary_color'] = \App\Support\BrandTheme::normalize($merged['brand_primary_color'] ?? '#673DE6');
        $merged['admin_font_family'] = \App\Support\BrandTheme::normalizeFont($merged['admin_font_family'] ?? 'inter');
        $merged['page_transitions_enabled'] = in_array(strtolower((string) ($stored['page_transitions_enabled'] ?? $merged['page_transitions_enabled'] ?? '1')), ['0', 'false', 'off'], true) ? '0' : '1';
        $merged['page_transition_style'] = \App\Support\BrandTheme::normalizeTransitionStyle($merged['page_transition_style'] ?? 'curtain');
        $merged['page_transition_scope'] = \App\Support\BrandTheme::normalizeTransitionScope($merged['page_transition_scope'] ?? 'both');

        foreach ([
            'site_hero_image',
            'site_hero_overlap_image',
            'site_hero_video_url',
            'site_about_image',
            'site_studio_main_image',
            'site_studio_overlap_image',
        ] as $mediaUrlKey) {
            if (! empty($merged[$mediaUrlKey])) {
                $merged[$mediaUrlKey] = (string) self::normalizeLocalMediaUrl($merged[$mediaUrlKey]);
            }
        }

        foreach (['site_services', 'site_process_stages'] as $arrayKey) {
            if (isset($merged[$arrayKey]) && is_array($merged[$arrayKey])) {
                foreach ($merged[$arrayKey] as $i => $row) {
                    if (! empty($row['image_url'])) {
                        $merged[$arrayKey][$i]['image_url'] = (string) self::normalizeLocalMediaUrl($row['image_url']);
                    }
                }
            }
        }

        return $merged;
    }

    /**
     * Normalize 3- or 6-digit hex codes to uppercase #RRGGBB, falling back safely if invalid.
     */
    public static function normalizeHexColor(?string $value, string $fallback = '#F5F500'): string
    {
        $raw = strtoupper(trim((string) $value));
        if (preg_match('/^#([A-F0-9]{6})$/', $raw)) {
            return $raw;
        }
        if (preg_match('/^#([A-F0-9]{3})$/', $raw, $m)) {
            $r = $m[1][0];
            $g = $m[1][1];
            $b = $m[1][2];

            return '#'.$r.$r.$g.$g.$b.$b;
        }

        return strtoupper($fallback);
    }

    /**
     * Return accessible foreground ink (#080808 or #FFFFFF) for a given hex background using WCAG luminance.
     */
    public static function contrastInk(string $hex): string
    {
        $normalized = self::normalizeHexColor($hex, '#F5F500');
        $r = hexdec(substr($normalized, 1, 2)) / 255;
        $g = hexdec(substr($normalized, 3, 2)) / 255;
        $b = hexdec(substr($normalized, 5, 2)) / 255;

        $toLinear = fn (float $c): float => $c <= 0.03928
            ? $c / 12.92
            : pow(($c + 0.055) / 1.055, 2.4);

        $luminance = 0.2126 * $toLinear($r) + 0.7152 * $toLinear($g) + 0.0722 * $toLinear($b);

        return $luminance > 0.179 ? '#080808' : '#FFFFFF';
    }

    public static function set(string $key, mixed $value, string $group = 'public_site'): void
    {
        $storeVal = is_array($value) ? json_encode(array_values($value)) : (string) $value;

        SystemSetting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storeVal,
                'group' => $group,
                'is_encrypted' => false,
            ]
        );
    }

    /**
     * Validate and sanitize URLs to safe relative paths (single leading '/') or http(s) URLs.
     */
    public static function sanitizeSafeUrl(?string $value, bool $allowFragment = true): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        $collapsed = preg_replace('/[\x00-\x20\s]+/', '', strtolower($trimmed)) ?? '';
        if (
            str_contains($collapsed, 'javascript:') ||
            str_contains($collapsed, 'vbscript:') ||
            str_contains($collapsed, 'data:') ||
            str_contains($collapsed, 'file:')
        ) {
            return null;
        }

        if ($allowFragment && str_starts_with($trimmed, '#')) {
            return $trimmed;
        }

        if (preg_match('~^/(?!/)~', $trimmed) === 1) {
            return $trimmed;
        }

        if (preg_match('~^https?://~i', $trimmed) === 1 && filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return $trimmed;
        }

        if (str_starts_with($collapsed, 'mailto:')) {
            return $trimmed;
        }

        return null;
    }

    /**
     * Rewrite relative (/images/, /storage/) or stale localhost/127.0.0.1 asset URLs to the active app origin.
     */
    public static function normalizeLocalMediaUrl(?string $value): ?string
    {
        $safe = self::sanitizeSafeUrl($value);
        if ($safe === null) {
            return null;
        }

        if (str_starts_with($safe, '/images/') || str_starts_with($safe, '/storage/')) {
            return url($safe);
        }

        if (preg_match('~^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?(/(?:images|storage)/.+)$~i', $safe, $m)) {
            return url($m[1]);
        }

        return $safe;
    }

    public static function resolveMediaUrl(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (is_numeric($value)) {
            $asset = MediaAsset::find((int) $value);

            return $asset?->url;
        }

        return self::normalizeLocalMediaUrl($value);
    }

    public static function parseYoutubeEmbedUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/)([a-zA-Z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }

        return null;
    }

    public static function buildLegalDocument(string $type, ?array $site = null): array
    {
        $site ??= self::all();
        $docType = $type === 'terms' ? 'terms' : 'privacy';

        $entity = trim((string) ($site['legal_entity_name'] ?? '')) ?: ($site['company_name'] ?? 'Fmmedia Network India Pvt. Ltd.');
        $domain = rtrim(trim((string) ($site['legal_domain'] ?? '')), '/') ?: url('/');
        $email = trim((string) ($site['legal_contact_email'] ?? '')) ?: ($site['company_email'] ?? 'frontiermashaal@gmail.com');
        $dpo = trim((string) ($site['legal_dpo_name'] ?? '')) ?: 'Data Protection & Editorial Compliance Officer';
        $jurisdiction = trim((string) ($site['legal_jurisdiction'] ?? '')) ?: 'India';

        $replaceTokens = function (?string $text) use ($entity, $domain, $email, $dpo, $jurisdiction): string {
            $raw = (string) $text;
            $safeDomainHref = self::sanitizeSafeUrl($domain, allowFragment: false) ?? 'https://fmmedianetwork.com';
            $cleanHost = preg_replace('~^https?://~i', '', $safeDomainHref) ?: $safeDomainHref;

            return strtr($raw, [
                '{{company_name}}' => e($entity),
                '{{domain}}' => e($cleanHost),
                '{{domain_url}}' => e($safeDomainHref),
                '{{email}}' => e($email),
                '{{dpo_name}}' => e($dpo),
                '{{jurisdiction}}' => e($jurisdiction),
            ]);
        };

        $prefix = $docType === 'terms' ? 'legal_terms_' : 'legal_privacy_';
        $defaultBody = $docType === 'terms' ? self::defaultTermsAndConditionsHtml() : self::defaultPrivacyPolicyHtml();

        $rawBody = trim((string) ($site[$prefix.'body'] ?? '')) ?: $defaultBody;
        $resolvedBody = $replaceTokens($rawBody);
        $sanitizedHtml = BlogPost::sanitizeRichBody($resolvedBody);
        $headings = BlogPost::extractTableOfContents($sanitizedHtml);
        $plainWords = str_word_count(strip_tags($sanitizedHtml));

        return [
            'type' => $docType,
            'enabled' => ($site[$prefix.'enabled'] ?? '1') === '1',
            'title' => trim((string) ($site[$prefix.'title'] ?? ($docType === 'terms' ? 'Terms & Conditions' : 'Privacy Policy'))),
            'subtitle' => $replaceTokens($site[$prefix.'subtitle'] ?? ''),
            'badge' => trim((string) ($site[$prefix.'badge'] ?? '')),
            'effective_date' => trim((string) ($site[$prefix.'effective_date'] ?? 'December 1, 2026')),
            'version' => trim((string) ($site[$prefix.'version'] ?? 'v2.1')),
            'html' => $sanitizedHtml,
            'headings' => $headings,
            'reading_minutes' => max(1, (int) ceil($plainWords / 210)),
            'entity_name' => $entity,
            'domain' => $domain,
            'contact_email' => $email,
            'dpo_name' => $dpo,
            'jurisdiction' => $jurisdiction,
        ];
    }

    public static function defaultPrivacyPolicyHtml(): string
    {
        return <<<'HTML'
<h2>1. Overview &amp; Data Controller</h2>
<p>This Privacy Policy explains how <strong>{{company_name}}</strong> ("Company", "we", "our", or "us") collects, uses, stores, discloses, and safeguards information across our public digital publication at <a href="{{domain_url}}">{{domain}}</a>, our editorial showcase pages, and our internal multi-channel publishing studio ("Platform").</p>
<div class="editorial-callout">
<p><strong>Data Controller &amp; Grievance Contact:</strong> {{company_name}} &bull; Attention: {{dpo_name}} &bull; Email: <a href="mailto:{{email}}">{{email}}</a> &bull; Governing Region: {{jurisdiction}}.</p>
</div>
<p>By accessing our public website, subscribing to editorial updates, contacting our newsroom, or authorizing an official social media channel through our OAuth 2.0 integrations, you acknowledge the data practices described in this Policy.</p>

<h2>2. Information We Collect</h2>
<h3>2.1 Public Website Visitors &amp; Readers</h3>
<ul>
<li><strong>Technical &amp; Connection Logs:</strong> Standard web request telemetry including IP address, browser user-agent, referring URL, device viewport type, and timestamps processed strictly for security monitoring, abuse prevention, and site reliability.</li>
<li><strong>Editorial Read Deduplication:</strong> Lightweight session markers used to prevent duplicate article view inflation without cross-site behavioral ad tracking.</li>
<li><strong>Direct Reader &amp; Press Inquiries:</strong> Name, email address, organization, and message content voluntarily submitted when you contact our editorial desk at <a href="mailto:{{email}}">{{email}}</a>.</li>
</ul>
<h3>2.2 Team Members &amp; Editorial Staff</h3>
<ul>
<li><strong>Workspace Account Records:</strong> Full name, work email address, encrypted password hash, role assignment (Super Admin, Admin, Creator), optional bio/avatar, phone metadata, and activity audit trails for accountability and role-based access control.</li>
<li><strong>Security &amp; Session Data:</strong> Login timestamps, IP addresses, CSRF session tokens, and password reset tokens.</li>
</ul>
<h3>2.3 Connected Social Media Accounts (OAuth 2.0)</h3>
<p>When an authorized Administrator connects an official brand account via OAuth 2.0 (including Meta Facebook Pages, Instagram Business/Creator profiles, Threads, WhatsApp Business Cloud, YouTube/Google Channels, LinkedIn Pages, X/Twitter, or TikTok), we collect only the permissions explicitly approved on the provider consent screen:</p>
<ul>
<li>Channel identifiers, display names, handles, avatars, and verified Page/Account IDs.</li>
<li>OAuth 2.0 access tokens and refresh tokens stored in AES-256 encrypted database columns.</li>
<li>Content assets, captions, scheduling metadata, and aggregated engagement metrics required solely to publish and measure approved brand posts.</li>
</ul>

<h2>3. Purpose &amp; Legal Basis of Processing</h2>
<p>We process personal and platform data strictly for legitimate editorial operations, contractual service delivery, compliance with legal obligations, and explicit user authorization:</p>
<ul>
<li>Operating our newsroom, portfolio showcase, video screening room, and digital journalism portal.</li>
<li>Publishing authorized posts, reels, articles, and broadcasts across connected official brand social channels.</li>
<li>Monitoring publishing queue execution, error diagnostics, retry handling, and engagement analytics.</li>
<li>Protecting our systems against unauthorized access, cross-site scripting, automated abuse, and fraud.</li>
</ul>
<p><strong>Zero Sale or AI Training Commitment:</strong> {{company_name}} never sells personal data, reader inquiries, or connected social platform data to third-party data brokers, nor do we transfer social platform API data for unauthorized advertising profiling or external AI model training.</p>

<h2>4. Security Controls &amp; Cloud Storage Architecture</h2>
<p>We apply defense-in-depth engineering controls across every layer of our infrastructure:</p>
<ul>
<li><strong>Encryption at Rest &amp; in Transit:</strong> All traffic is served over HTTPS/TLS, passwords are hashed using industry-standard salted adaptive hashing, and OAuth client secrets, access tokens, refresh tokens, and Cloudflare R2 credentials are encrypted using AES-256 application encryption.</li>
<li><strong>Role-Based Least Privilege:</strong> Sensitive administrative actions (OAuth app keys, R2 storage configuration, user provisioning, failed job retries, and legal CMS updates) are gated behind strict role verification.</li>
<li><strong>Media Storage &amp; Automatic Purge Safeguards:</strong> Uploaded production media may be stored on S3-compatible Cloudflare R2 object storage with configurable free-tier quota enforcement and automated post-publish cleanup that removes transient social upload files once broadcasts complete while preserving CMS-linked showcase assets.</li>
</ul>

<h2>5. Third-Party Social Platform APIs &amp; Subprocessors</h2>
<p>When interacting with integrated third-party platforms, your use is also subject to each provider's own privacy policy and API terms (for example, <a href="https://policies.google.com/privacy">Google Privacy Policy</a> for YouTube API Services, Meta Privacy Policy for Facebook/Instagram/Threads/WhatsApp, LinkedIn Privacy Policy, TikTok Privacy Policy, and X Privacy Policy).</p>
<div class="editorial-callout">
<p><strong>Google API Services User Data Policy (Limited Use Disclosure):</strong> {{company_name}}'s use and transfer to any other app of information received from Google APIs (including YouTube Data API v3 scopes such as <code>youtube.upload</code> and <code>youtube.readonly</code>) adheres strictly to the <a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a>, including the Limited Use requirements. Authorized YouTube channel credentials are used exclusively to publish company-approved video content and read basic channel metadata upon user instruction.</p>
</div>
<table>
<thead>
<tr>
<th>Category</th>
<th>Provider / Service</th>
<th>Purpose</th>
</tr>
</thead>
<tbody>
<tr>
<td>Web Hosting &amp; Runtime</td>
<td>Hostinger Infrastructure</td>
<td>Serves public website pages, relational database, and HTTPS edge routing.</td>
</tr>
<tr>
<td>Object Media Storage</td>
<td>Cloudflare R2 &amp; CDN</td>
<td>Stores authorized editorial images/videos and delivers media to connected social APIs.</td>
</tr>
<tr>
<td>Publishing &amp; Analytics APIs</td>
<td>Meta (FB/IG/Threads/WA), Google/YouTube, LinkedIn, TikTok, X</td>
<td>Executes user-initiated OAuth connection, post publishing, and post performance synchronization.</td>
</tr>
</tbody>
</table>

<h2>6. Cookies &amp; Local Storage</h2>
<p>We use strictly necessary first-party session cookies to maintain authenticated workspace login states, enforce CSRF request validation tokens, and prevent duplicate public view counting. We do not deploy intrusive third-party behavioral advertising cookies.</p>

<h2>7. Data Retention &amp; Deletion Schedule</h2>
<p>Personal and operational records are retained only for as long as necessary to fulfill the purposes outlined in this Policy, meet statutory audit obligations, or maintain active publishing workflows:</p>
<ul>
<li><strong>OAuth Tokens:</strong> Deleted or invalidated immediately when an Administrator clicks <em>Disconnect</em> on a channel in Social Accounts or revokes permissions inside the external social platform's Business Integrations settings.</li>
<li><strong>Transient Social Media Assets:</strong> Eligible published-only media files on Cloudflare R2 can be purged automatically on schedule or manually once broadcast jobs finish.</li>
<li><strong>Audit &amp; Publishing Logs:</strong> Retained for security diagnostics and editorial governance while an account remains active, or erased upon verified deletion request where legally permissible.</li>
</ul>

<h2>8. User Data Deletion &amp; OAuth Revocation Instructions (Google, Meta &amp; All Platforms)</h2>
<div class="editorial-callout">
<p><strong>How to Revoke Access &amp; Request Complete Data Deletion:</strong></p>
<ol>
<li><strong>Self-Service Disconnect:</strong> Workspace Administrators can open <em>Social Accounts &rarr; Disconnect</em> to immediately clear encrypted OAuth access tokens and refresh tokens from our database.</li>
<li><strong>Revoke Google / YouTube Access:</strong> Visit your <a href="https://myaccount.google.com/permissions">Google Account Security &amp; Third-Party Permissions</a> page, select the application connected to {{domain}}, and click <em>Remove Access</em>.</li>
<li><strong>Revoke Meta (Facebook / Instagram / Threads) Access:</strong> Visit your Facebook <a href="https://www.facebook.com/settings?tab=business_tools">Settings &rarr; Business Integrations</a>, locate the app connected to {{domain}}, and select <em>Remove</em>.</li>
<li><strong>Written Erasure Request:</strong> Send an email to <a href="mailto:{{email}}">{{email}}</a> with subject line <em>"Data Deletion Request — {{domain}}"</em> including your account email or connected channel ID. We verify and complete deletion within 7 business days (and no later than 30 days).</li>
</ol>
</div>

<h2>9. Your Privacy Rights</h2>
<p>Depending on your jurisdiction—including under India's Digital Personal Data Protection (DPDP) Act 2023, the EU/UK GDPR, and comparable global privacy frameworks—you may have the right to:</p>
<ul>
<li>Request confirmation and access to personal data we hold about you.</li>
<li>Request correction or completion of inaccurate or outdated personal information.</li>
<li>Withdraw previously granted OAuth or communication consent at any time.</li>
<li>Request erasure ("right to be forgotten") or restriction of non-essential processing.</li>
<li>Submit a grievance to our Compliance Officer at <a href="mailto:{{email}}">{{email}}</a>.</li>
</ul>

<h2>10. Children's Privacy &amp; Policy Updates</h2>
<p>Our website, editorial studio, and connected publishing workflows are intended for general audiences and professional media personnel aged 18 and above (or the age of digital consent in the applicable jurisdiction). We do not knowingly collect personal data from children under 13 without verified parental consent.</p>
<p>We may revise this Privacy Policy periodically to reflect legal, technical, or operational developments. Every update records a new Effective Date and Version number at the top of this page. Continued use of {{domain}} after changes take effect constitutes acknowledgment of the updated Policy.</p>
HTML;
    }

    public static function defaultTermsAndConditionsHtml(): string
    {
        return <<<'HTML'
<h2>1. Acceptance of Terms &amp; Parties</h2>
<p>These Terms &amp; Conditions ("Terms") form a legally binding agreement between you ("Reader", "User", "Partner", or "Contributor") and <strong>{{company_name}}</strong> ("Company", "Fmmedia", "we", "our", or "us"), governing your use of <a href="{{domain_url}}">{{domain}}</a>, our digital newsroom portal, special coverage archives, video showcases, articles, and connected publishing systems.</p>
<p>By accessing, browsing, or utilizing any portion of our website or services, you confirm that you have read, understood, and agreed to comply with these Terms and our <a href="/privacy-policy">Privacy Policy</a>.</p>

<h2>2. Editorial Content &amp; Intellectual Property Rights</h2>
<p>Unless explicitly credited to external third-party rights holders, all news dispatches, original video programming, vertical reels, photography, headlines, UI design assets, trademarks, logos, source code, and editorial compilations published on {{domain}} are the exclusive intellectual property of {{company_name}} and are protected under applicable copyright, trademark, and international media laws.</p>
<ul>
<li><strong>Permitted Reader Use:</strong> You may view, read, share canonical links, and quote brief attributed excerpts for non-commercial informational or commentary purposes.</li>
<li><strong>Prohibited Commercial Reuse:</strong> You may not republish, syndicate, mirror, re-cut video footage, strip watermarks/credits, sell, or train commercial scraping datasets on our content without prior written licensing permission from <a href="mailto:{{email}}">{{email}}</a>.</li>
</ul>

<h2>3. Authorized Team Workspace &amp; Account Responsibilities</h2>
<p>Access to internal editorial desks, content composer tools, approval queues, R2 media buckets, and connected social integrations is strictly limited to authorized personnel provisioned by a Super Admin or Admin.</p>
<ul>
<li>Credentials and active sessions are strictly personal and non-transferable; sharing passwords or bypassing RBAC permissions is strictly prohibited.</li>
<li>Team members must ensure captions, headlines, and attached media comply with factual verification standards and do not infringe third-party rights prior to submission or publication.</li>
</ul>

<h2>4. Connected Third-Party Social Platform APIs</h2>
<p>Our publishing platform integrates with official developer APIs operated by Meta (Facebook Pages, Instagram, Threads, WhatsApp Cloud API), Google/YouTube (YouTube Data API v3), LinkedIn, TikTok, and X (Twitter). Whenever you connect accounts or publish content through these integrations:</p>
<div class="editorial-callout">
<p><strong>Platform Compliance Notice:</strong> By using YouTube upload features, you also agree to be bound by the <a href="https://www.youtube.com/t/terms">YouTube Terms of Service</a> and <a href="https://policies.google.com/privacy">Google Privacy Policy</a>. By connecting Meta, LinkedIn, TikTok, or X channels, you agree to abide by each network's respective Platform Terms, Community Guidelines, Spam Policies, and Commercial Messaging rules.</p>
</div>
<ul>
<li>You represent and warrant that you possess full administrative authority to connect each brand page, channel, or WhatsApp Business number linked to the Platform.</li>
<li>{{company_name}} is not liable for rate limits, API deprecations, token expirations, content moderation decisions, or delivery outages caused by external social platform networks.</li>
</ul>

<h2>5. Prohibited Conduct &amp; Technical Security</h2>
<p>To protect our readers, newsroom operations, and hosting infrastructure, you strictly agree NOT to:</p>
<ul>
<li>Deploy automated scrapers, bots, crawlers, or spiders to harvest articles, media files, or endpoints in violation of rate limits or <code>robots.txt</code>.</li>
<li>Upload executable scripts, SVG payloads containing scripts, forged media polyglots, malware, or files exceeding permitted studio upload rules.</li>
<li>Attempt to bypass authentication, CSRF protections, SSRF host safeguards, or access other users' drafts, credentials, or logs.</li>
<li>Use editorial contact channels to transmit spam, defamatory falsehoods, phishing payloads, or unsolicited commercial solicitations.</li>
</ul>

<h2>6. Press Tips, Guest Contributions &amp; Licensing</h2>
<p>When submitting press releases, photography, tips, or guest commentary to <a href="mailto:{{email}}">{{email}}</a> or through editorial workflows, you represent that the submission is original or properly licensed and does not violate confidentiality obligations or third-party copyrights. Unless governed by a separate written talent or syndication contract, submitted editorial leads may be verified, edited for clarity and length, or declined at our sole editorial discretion.</p>

<h2>7. Media Storage, Scheduled Publishing &amp; Availability</h2>
<p>While we engineer our publishing scheduler, retry queues, and Cloudflare R2 media delivery pipeline for high reliability, uninterrupted availability of external network APIs or hosting infrastructure cannot be guaranteed at all times. Temporary media assets uploaded strictly for social broadcast distribution may be automatically purged after successful multi-channel delivery in accordance with storage quota rules.</p>

<h2>8. Copyright Notices &amp; Content Corrections</h2>
<p>We take editorial accuracy and intellectual property rights seriously. If you believe any material published on {{domain}} contains a factual error or infringes your copyright, please notify <a href="mailto:{{email}}">{{email}}</a> with:</p>
<ol>
<li>The exact public URL of the article, video, or showcase entry in question.</li>
<li>Evidence of ownership or clear documentation supporting the requested factual correction.</li>
<li>Your name, title, and direct return contact information.</li>
</ol>

<h2>9. Disclaimers &amp; Limitation of Liability</h2>
<p>Public news, analysis, explainers, and platform tools on {{domain}} are provided on an <em>"AS IS"</em> and <em>"AS AVAILABLE"</em> basis for informational and operational purposes without warranties of any kind, whether express or implied (including fitness for a particular purpose, uninterrupted uptime, or specific audience reach outcomes).</p>
<p>To the fullest extent permitted by applicable law under {{jurisdiction}}, {{company_name}}, its directors, editors, employees, and technology partners shall not be liable for any indirect, incidental, consequential, special, or lost-profit damages arising from your use of, or inability to use, the website or third-party publishing integrations.</p>

<h2>10. Indemnification, Governing Law &amp; Changes</h2>
<p>You agree to indemnify and hold harmless {{company_name}} from claims, liabilities, and reasonable legal expenses arising directly from your breach of these Terms, unauthorized use of connected social channels, or infringement of third-party rights.</p>
<p>These Terms are governed by and construed in accordance with the laws of <strong>{{jurisdiction}}</strong>, without regard to conflict-of-law principles. Any disputes shall fall within the exclusive jurisdiction of the competent courts of {{jurisdiction}}. For legal notices, contact <a href="mailto:{{email}}">{{email}}</a>.</p>
HTML;
    }
}
