<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\SystemSetting;

class SiteContentManager
{
    public static function defaults(): array
    {
        $heroFallback = asset('images/studio-hero.jpg');

        return [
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
        ];
    }

    public static function all(): array
    {
        $defaults = self::defaults();

        $stored = SystemSetting::whereIn('group', ['public_site', 'general'])
            ->get()
            ->mapWithKeys(function ($row) {
                return [$row->key => $row->value];
            })
            ->all();

        // Preserve compatibility with pre-existing client_testimonials key if set outside group
        if (!array_key_exists('client_testimonials', $stored)) {
            $rawTestimonials = SystemSetting::where('key', 'client_testimonials')->value('value');
            if ($rawTestimonials !== null) {
                $stored['client_testimonials'] = $rawTestimonials;
            }
        }

        $merged = [];
        foreach ($defaults as $key => $defaultValue) {
            if (!array_key_exists($key, $stored) || $stored[$key] === null) {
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
        ] as $clearableKey) {
            if (array_key_exists($clearableKey, $stored)) {
                $merged[$clearableKey] = trim((string) $stored[$clearableKey]);
            }
        }

        $merged['site_bg_color'] = self::normalizeHexColor($merged['site_bg_color'] ?? '#F5F500');

        foreach ([
            'site_hero_image',
            'site_hero_overlap_image',
            'site_hero_video_url',
            'site_about_image',
            'site_studio_main_image',
            'site_studio_overlap_image',
        ] as $mediaUrlKey) {
            if (!empty($merged[$mediaUrlKey])) {
                $merged[$mediaUrlKey] = (string) self::normalizeLocalMediaUrl($merged[$mediaUrlKey]);
            }
        }

        foreach (['site_services', 'site_process_stages'] as $arrayKey) {
            if (isset($merged[$arrayKey]) && is_array($merged[$arrayKey])) {
                foreach ($merged[$arrayKey] as $i => $row) {
                    if (!empty($row['image_url'])) {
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

            return '#' . $r . $r . $g . $g . $b . $b;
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
        if (!$value) {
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
        if (!$url) {
            return null;
        }
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/)([a-zA-Z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
    }
}
