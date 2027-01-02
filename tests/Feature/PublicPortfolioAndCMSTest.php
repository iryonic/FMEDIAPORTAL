<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\ContentCategory;
use App\Models\PortfolioProject;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VideoShowcase;
use App\Services\SiteContentManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPortfolioAndCMSTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_media_portfolio_videos_and_blog_pages_render_cleanly(): void
    {
        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('Daily News Dispatch & Evening Policy Briefing');
        $home->assertSee('Network Flagship Showreel');
        $home->assertSee('id="latest-blogs"', false);
        $latestHomeBlogs = BlogPost::published()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(3)
            ->pluck('title')
            ->all();
        $home->assertSeeInOrder($latestHomeBlogs);
        $home->assertSee('/images/studio-hero.jpg');
        $home->assertSee('sh-marquee-track', false);
        $home->assertDontSee('font-mono');

        foreach (['/work', '/videos', '/blog', '/blogs', '/blog/designing-calm-editorial-workflows-at-scale', '/blogs/designing-calm-editorial-workflows-at-scale'] as $publicUri) {
            $this->get($publicUri)->assertStatus(200)->assertDontSee('font-mono');
        }

        $this->get('/work')->assertStatus(200)->assertSee('Daily News Desk');
        $this->get('/videos')->assertStatus(200)->assertSee('Original Show');
        $this->get('/blogs')->assertStatus(200)->assertSee('How UPI & Public Digital Infrastructure Changed Everyday Payments in India');
        $this->get('/blogs/designing-calm-editorial-workflows-at-scale')->assertStatus(200)->assertSee('How Integrated Newsrooms Verify Fast Stories Without Losing Depth');
    }

    public function test_draft_showcase_items_never_leak_to_public_site(): void
    {
        BlogPost::create([
            'user_id' => User::first()->id,
            'title' => 'Secret Unreleased Embargo Story',
            'slug' => 'secret-unreleased-embargo-story',
            'excerpt' => 'Private internal draft.',
            'body' => 'Confidential internal product roadmap text not yet cleared for release.',
            'status' => 'draft',
            'is_featured' => false,
        ]);

        $this->get('/blog')->assertDontSee('Secret Unreleased Embargo Story');
        $this->get('/blog/secret-unreleased-embargo-story')->assertStatus(404);
    }

    public function test_cms_rbac_and_crud_for_portfolio_videos_and_blogs(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        // Creator creating a blog forces draft status and blocks deleting
        $this->actingAs($creator)->post('/manage/blogs', [
            'title' => 'Creator Studio Essay',
            'body' => 'Detailed narrative from the studio floor covering lighting and audio workflows for modern crews.',
            'status' => 'published', // Creator attempts to self-publish -> forced to draft
        ])->assertRedirect(route('manage.blogs.index'));

        $creatorBlog = BlogPost::where('title', 'Creator Studio Essay')->firstOrFail();
        $this->assertSame('draft', $creatorBlog->status);
        $this->get('/blog')->assertDontSee('Creator Studio Essay');

        // Creator cannot delete showcase entries or edit admin-authored items
        $this->actingAs($creator)->delete("/manage/blogs/{$creatorBlog->id}")->assertStatus(403);
        $adminPortfolio = PortfolioProject::where('slug', 'daily-news-flagship-briefing')->firstOrFail();
        $this->actingAs($creator)->put("/manage/portfolio/{$adminPortfolio->id}", [
            'title' => 'Hijacked Title',
            'discipline' => 'Brand Campaign',
            'summary' => 'Attempted tamper.',
            'status' => 'published',
        ])->assertStatus(403);

        // Admin publishes blog -> immediately visible live
        $this->actingAs($admin)->put("/manage/blogs/{$creatorBlog->id}", [
            'title' => 'Published Creator Essay',
            'body' => 'Detailed narrative from the studio floor covering lighting and audio workflows for modern crews.',
            'status' => 'published',
            'is_featured' => '1',
        ])->assertRedirect(route('manage.blogs.index'));

        $this->assertSame('published', $creatorBlog->fresh()->status);
        $this->get('/blog')->assertSee('Published Creator Essay');

        // Admin adds video & portfolio project
        $this->actingAs($admin)->post('/manage/videos', [
            'title' => 'Client Spotlight Reel',
            'category_label' => 'Commercial',
            'video_url' => 'https://example.com/reel.mp4',
            'status' => 'published',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(VideoShowcase::where('title', 'Client Spotlight Reel')->where('status', 'published')->exists());
        $this->get('/videos')->assertSee('Client Spotlight Reel');

        // Verify badge de-slop: badges no longer wrap everything in rounded-full border boxes
        $badgeHtml = view('components.ui.status-badge', ['status' => 'active'])->render();
        $this->assertStringNotContainsString('border-[#BBF7D0]', $badgeHtml);
        $platformHtml = view('components.ui.platform-badge', ['platform' => 'instagram'])->render();
        $this->assertStringNotContainsString('border-[#E4E4E7]', $platformHtml);
    }

    public function test_admin_can_manage_all_dynamic_public_site_content_with_rbac(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->first();

        // Creators cannot access Website Content CMS
        $this->actingAs($creator)->get('/manage/site')->assertStatus(403);
        $this->actingAs($creator)->put('/manage/site', ['app_name' => 'Hacked'])->assertStatus(403);

        // Admin renders /manage/site cleanly with Theme Color control
        $this->actingAs($admin)
            ->get('/manage/site')
            ->assertStatus(200)
            ->assertSee('Website content CMS')
            ->assertSee('Public showcase background tone')
            ->assertSee('site_bg_color');

        $heroFile = UploadedFile::fake()->image('hero-set.jpg', 1200, 900);

        $payload = [
            'app_name' => 'ApexFrame',
            'company_name' => 'ApexFrame Cinema Studio',
            'company_email' => 'hello@apexframe.studio',
            'site_footer_tagline' => 'Independent films and commercial creative production.',
            'site_footer_copyright' => 'Studio rights reserved.',
            'site_work_title_main' => 'ARCHIVE',
            'site_work_title_accent' => 'REELS.',
            'site_videos_title_main' => 'MOTION',
            'site_videos_title_accent' => 'VAULT.',
            'site_journal_title_main' => 'CREW',
            'site_journal_title_accent' => 'NOTES.',
            'site_hero_line_1' => 'BOLD',
            'site_hero_line_2' => 'VISUAL',
            'site_hero_line_3' => 'CINEMA.',
            'site_hero_subtitle' => 'We direct documentaries and vertical reels that stick.',
            'site_hero_cta_primary' => 'Book a shoot',
            'site_hero_cta_secondary' => 'Play film reel',
            'site_about_title_1' => 'CRAFTED ON SET',
            'site_about_title_2' => 'EVERY SINGLE DAY.',
            'site_about_kicker' => 'About Us',
            'site_about_lead' => 'Full crew production in house.',
            'site_about_body' => 'Directors, editors, colorists, and social producers collaborating cleanly.',
            'site_about_focus_label' => 'Focus',
            'site_about_focus_value' => 'Cinema & Social',
            'site_about_workflow_label' => 'Speed',
            'site_about_workflow_value' => 'Script to Feed',
            'site_services_title' => 'CAPABILITIES',
            'site_services_intro' => 'Dedicated services for modern visual brands.',
            'services' => [
                [
                    'title' => 'Feature Commercials',
                    'description' => 'Full camera package commercial shoots.',
                    'cta_label' => 'Watch commercials',
                    'link_url' => '/videos',
                    'image_url' => '',
                ],
            ],
            'site_work_section_title_main' => 'FEATURED',
            'site_work_section_title_accent' => 'RELEASES',
            'site_work_section_cta' => 'Full archive',
            'site_videos_section_title' => 'SCREENING WALL',
            'site_videos_section_cta' => 'Watch more',
            'site_stats_title' => 'BY THE NUMBERS',
            'site_stat_1_label' => 'Total Works',
            'site_stat_2_label' => 'Video Cuts',
            'site_stat_3_label' => 'Live Campaigns',
            'site_stat_4_label' => 'Brand Networks',
            'site_process_title_1' => 'STUDIO',
            'site_process_title_2' => 'EXECUTION',
            'site_process_intro' => 'Step by step from pitch to publish.',
            'process_stages' => [
                [
                    'num' => '01',
                    'title' => 'TREATMENT',
                    'description' => 'Visual scripting and moodboards.',
                    'image_url' => '',
                ],
            ],
            'site_testimonials_title' => 'CLIENT WORDS',
            'testimonials' => [
                [
                    'quote' => 'ApexFrame delivered our entire global launch film ahead of schedule.',
                    'name' => 'Maya Lin',
                    'role' => 'VP Brand',
                    'company' => 'Helios Mobility',
                ],
            ],
            'site_studio_title_1' => 'THE EDIT',
            'site_studio_title_2' => 'SUITES.',
            'site_studio_intro' => 'Inside our camera bays and edit workstations.',
            'site_studio_team_title' => 'OUR PRODUCERS',
            'site_studio_journal_title' => 'LATEST ESSAYS',
            'site_studio_journal_cta' => 'View essays',
            'site_brands_custom_list' => 'Helios Mobility, Polaroid Lab',
            'site_contact_title_1' => 'NEED A CREW?',
            'site_contact_title_2' => 'BOOK THE STUDIO.',
            'site_contact_body' => 'Send your treatment or campaign brief to our producers.',
        ];

        $response = $this->actingAs($admin)->put('/manage/site', array_merge($payload, [
            'site_hero_image_file' => $heroFile,
        ]));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $homeHtml = $this->get('/')->assertStatus(200);
        $homeHtml->assertSee('ApexFrame Cinema Studio');
        $homeHtml->assertSee('We direct documentaries and vertical reels that stick.');
        $homeHtml->assertSee('Feature Commercials');
        $homeHtml->assertSee('ApexFrame delivered our entire global launch film ahead of schedule.');
        $homeHtml->assertSee('Helios Mobility');
        $homeHtml->assertSee('NEED A CREW?');
        $homeHtml->assertSee('--pub-bg: #F5F500;', false);
        $homeHtml->assertDontSee('font-mono');

        $this->get('/work')->assertStatus(200)->assertSee('ARCHIVE');
        $this->get('/videos')->assertStatus(200)->assertSee('MOTION');
        $this->get('/blog')->assertStatus(200)->assertSee('CREW');

        // Verify custom frontend background color management & accessible contrast calculation
        $this->actingAs($admin)->put('/manage/site', array_merge($payload, [
            'site_bg_color' => '#1e293b',
        ]))->assertSessionHasNoErrors();

        foreach (['/', '/work', '/videos', '/blog', '/blog/designing-calm-editorial-workflows-at-scale'] as $pubPath) {
            $this->get($pubPath)
                ->assertStatus(200)
                ->assertSee('--pub-bg: #1E293B;', false)
                ->assertSee('--pub-on-bg: #FFFFFF;', false)
                ->assertDontSee('bg-[#F5F500]');
        }

        // Light hex code switches contrast ink back to deep black
        $this->actingAs($admin)->put('/manage/site', array_merge($payload, [
            'site_bg_color' => '#f5f5f0',
        ]))->assertSessionHasNoErrors();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('--pub-bg: #F5F5F0;', false)
            ->assertSee('--pub-on-bg: #080808;', false);

        // 3-digit shorthand hex expands cleanly
        $this->actingAs($admin)->put('/manage/site', array_merge($payload, [
            'site_bg_color' => '#abc',
        ]))->assertSessionHasNoErrors();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('--pub-bg: #AABBCC;', false);

        // Invalid hex color fails validation cleanly
        $this->actingAs($admin)->put('/manage/site', array_merge($payload, [
            'site_bg_color' => 'not-a-hex',
        ]))->assertSessionHasErrors('site_bg_color');
    }

    public function test_stale_localhost_8000_urls_normalize_to_active_request_origin_and_hero_audio_controls_render(): void
    {
        $project = PortfolioProject::where('slug', 'daily-news-flagship-briefing')->firstOrFail();
        $project->update(['cover_url' => 'http://localhost:8000/images/studio-hero.jpg']);

        SiteContentManager::set('site_hero_image', 'http://localhost:8000/images/studio-hero.jpg', 'public_site');

        $home = $this->get('/')->assertStatus(200);
        $home->assertDontSee('localhost:8000');
        $home->assertSee('/images/studio-hero.jpg');
        $home->assertSee('toggleHeroSound()', false);
        $home->assertSee('checkHeroAudio()', false);
    }

    public function test_behind_the_creation_section_is_fully_admin_manageable(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $defaults = SiteContentManager::defaults();

        $basePayload = [
            'app_name' => 'Fmmedia',
            'company_name' => 'Frontier Mashall Media Network',
            'company_email' => 'news@fmmedia.internal',
            'site_footer_tagline' => $defaults['site_footer_tagline'],
            'site_footer_copyright' => $defaults['site_footer_copyright'],
            'site_work_title_main' => $defaults['site_work_title_main'],
            'site_work_title_accent' => $defaults['site_work_title_accent'],
            'site_videos_title_main' => $defaults['site_videos_title_main'],
            'site_videos_title_accent' => $defaults['site_videos_title_accent'],
            'site_journal_title_main' => $defaults['site_journal_title_main'],
            'site_journal_title_accent' => $defaults['site_journal_title_accent'],
            'site_hero_line_1' => $defaults['site_hero_line_1'],
            'site_hero_line_2' => $defaults['site_hero_line_2'],
            'site_hero_line_3' => $defaults['site_hero_line_3'],
            'site_hero_subtitle' => $defaults['site_hero_subtitle'],
            'site_hero_cta_primary' => $defaults['site_hero_cta_primary'],
            'site_hero_cta_secondary' => $defaults['site_hero_cta_secondary'],
            'site_about_title_1' => $defaults['site_about_title_1'],
            'site_about_title_2' => $defaults['site_about_title_2'],
            'site_about_kicker' => $defaults['site_about_kicker'],
            'site_about_lead' => $defaults['site_about_lead'],
            'site_about_body' => $defaults['site_about_body'],
            'site_about_focus_label' => $defaults['site_about_focus_label'],
            'site_about_focus_value' => $defaults['site_about_focus_value'],
            'site_about_workflow_label' => $defaults['site_about_workflow_label'],
            'site_about_workflow_value' => $defaults['site_about_workflow_value'],
            'site_services_title' => $defaults['site_services_title'],
            'site_services_intro' => $defaults['site_services_intro'],
            'services' => $defaults['site_services'],
            'site_work_section_title_main' => $defaults['site_work_section_title_main'],
            'site_work_section_title_accent' => $defaults['site_work_section_title_accent'],
            'site_work_section_cta' => $defaults['site_work_section_cta'],
            'site_videos_section_title' => $defaults['site_videos_section_title'],
            'site_videos_section_cta' => $defaults['site_videos_section_cta'],
            'site_stats_title' => $defaults['site_stats_title'],
            'site_stat_1_label' => $defaults['site_stat_1_label'],
            'site_stat_2_label' => $defaults['site_stat_2_label'],
            'site_stat_3_label' => $defaults['site_stat_3_label'],
            'site_stat_4_label' => $defaults['site_stat_4_label'],
            'site_process_title_1' => $defaults['site_process_title_1'],
            'site_process_title_2' => $defaults['site_process_title_2'],
            'site_process_intro' => $defaults['site_process_intro'],
            'process_stages' => $defaults['site_process_stages'],
            'site_testimonials_title' => $defaults['site_testimonials_title'],
            'site_studio_title_1' => 'NEWSROOM',
            'site_studio_title_2' => 'DISPATCH BAY.',
            'site_studio_intro' => 'Live editing and investigative fact-checking.',
            'site_studio_team_title' => 'CORRESPONDENTS',
            'site_studio_journal_title' => 'MORNING BRIEFINGS',
            'site_studio_journal_cta' => 'Read all briefings',
            'site_contact_title_1' => $defaults['site_contact_title_1'],
            'site_contact_title_2' => $defaults['site_contact_title_2'],
            'site_contact_body' => $defaults['site_contact_body'],
        ];

        $this->actingAs($admin)->put('/manage/site', array_merge($basePayload, [
            'studio_cms_mounted' => '1',
            'site_studio_kicker' => 'Live Studio Floor',
            'site_studio_body' => 'Our broadcast reporters and editors ship daily dispatches.',
            'site_studio_cta_label' => 'Meet the newsroom',
            'site_studio_cta_url' => '/work',
            'site_studio_main_caption' => 'Main studio desk at 6 AM',
            'site_studio_show_team' => '1',
            'site_studio_show_journal' => '1',
            'studio_highlights' => [
                ['label' => 'Verification', 'value' => 'Dual-source checks on every news bulletin'],
            ],
            'studio_team_members' => [
                ['name' => 'Amina Patel', 'role' => 'Chief News Anchor', 'avatar_url' => ''],
            ],
        ]))->assertSessionHasNoErrors();

        $home = $this->get('/')->assertStatus(200);
        $home->assertSee('Live Studio Floor');
        $home->assertSee('DISPATCH BAY.');
        $home->assertSee('Our broadcast reporters and editors ship daily dispatches.');
        $home->assertSee('Meet the newsroom');
        $home->assertSee('Main studio desk at 6 AM');
        $home->assertSee('Dual-source checks on every news bulletin');
        $home->assertSee('Amina Patel');
        $home->assertSee('Chief News Anchor');
        $home->assertSee('MORNING BRIEFINGS');

        // Toggling team roster off hides custom and fallback team list
        $this->actingAs($admin)->put('/manage/site', array_merge($basePayload, [
            'studio_cms_mounted' => '1',
            'site_studio_show_journal' => '1',
        ]))->assertSessionHasNoErrors();

        $this->get('/')->assertStatus(200)->assertDontSee('CORRESPONDENTS');
    }

    public function test_uploaded_local_video_overrides_stale_external_url_and_modals_use_inline_close_svg(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->first();
        $reel = VideoShowcase::where('slug', 'socialhub-studio-reel-2026')->firstOrFail();

        // Replacing via admin edit modal with an uploaded MP4 clears legacy video_url and keeps news formats valid
        $this->actingAs($admin)->put("/manage/videos/{$reel->id}", [
            'title' => $reel->title,
            'client_name' => $reel->client_name,
            'category_label' => 'Original Show',
            'description' => $reel->description,
            'duration' => $reel->duration,
            'video_file' => UploadedFile::fake()->create('news_showreel.mp4', 512, 'video/mp4'),
            'video_url' => $reel->video_url,
            'status' => 'published',
            'is_featured' => '1',
        ])->assertSessionHasNoErrors();

        $reel->refresh();
        $this->assertNotNull($reel->media_asset_id);
        $this->assertNull($reel->video_url);
        $this->assertStringContainsString('/storage/media/videos/', (string) $reel->resolved_video_url);

        // Even if a local MediaAsset and stale external video_url both exist, local MediaAsset wins
        $reel->update(['video_url' => 'https://example.com/stale-fallback.mp4']);
        $this->assertStringContainsString('/storage/media/videos/', (string) $reel->fresh()->resolved_video_url);

        // Seeded external placeholder image asset does NOT hijack video_url
        $explainer = VideoShowcase::where('slug', 'feature-sprint-60s-walkthrough')->firstOrFail();
        $this->assertStringContainsString('ForBiggerEscapes.mp4', (string) $explainer->resolved_video_url);

        // Admin manage/videos renders newsroom formats and library video selector in Edit modal
        $this->actingAs($admin)->get('/manage/videos')
            ->assertStatus(200)
            ->assertSee('Original Show')
            ->assertSee('Explainer Reel')
            ->assertSee('Or Media Library video');

        // Public home, videos, and work modals use inline SVG close icons instead of unhydrated Lucide tags
        $home = $this->get('/')->assertStatus(200);
        $this->assertMatchesRegularExpression('/aria-label="Close video player"[^>]*>\s*<svg\b/s', $home->getContent());
        $this->assertMatchesRegularExpression('/aria-label="Close modal"[^>]*>\s*<svg\b/s', $home->getContent());
        $home->assertSee('isDirectVideo(', false);
        $home->assertSee('preload="auto"', false);
        $home->assertSee('/storage/media/videos/');

        $videos = $this->get('/videos')->assertStatus(200);
        $this->assertMatchesRegularExpression('/aria-label="Close video"[^>]*>\s*<svg\b/s', $videos->getContent());
        $videos->assertSee('openVideo(', false);

        $work = $this->get('/work')->assertStatus(200);
        $this->assertMatchesRegularExpression('/aria-label="Close modal"[^>]*>\s*<svg\b/s', $work->getContent());
    }

    public function test_rich_blog_system_uploads_customization_and_blogs_dynamics(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $category = ContentCategory::firstOrFail();

        $cover = UploadedFile::fake()->image('kashmir-cover.jpg', 1600, 900);
        $companionVideo = UploadedFile::fake()->create('field-brief.mp4', 1024, 'video/mp4');
        $gal1 = UploadedFile::fake()->image('frame-1.jpg', 1200, 800);
        $gal2 = UploadedFile::fake()->image('frame-2.jpg', 1200, 800);

        $this->actingAs($admin)->post('/manage/blogs', [
            'editor_customization_mounted' => '1',
            'title' => 'Winter Solar Microgrids Across Kashmir & Ladakh',
            'subtitle' => 'How rural feeders stay powered through sub-zero nights.',
            'category_id' => $category->id,
            'format_label' => 'Field Report',
            'location_tag' => 'Srinagar, J&K',
            'layout_style' => 'video_lead',
            'tags_input' => 'Kashmir, Solar Power, Infrastructure',
            'body' => '<h2>Key Findings</h2><p>Community battery installations stabilized evening voltage across mountain valleys.</p><script>alert("xss")</script><blockquote><p>Clean backup power keeps local clinics running all night.</p></blockquote>',
            'cover_file' => $cover,
            'cover_caption' => 'Photo: Towseef Dar',
            'video_file' => $companionVideo,
            'gallery_files' => [$gal1, $gal2],
            'show_toc' => '1',
            'show_author_box' => '1',
            'is_featured' => '1',
            'is_breaking' => '1',
            'status' => 'published',
            'seo_title' => 'Kashmir Microgrids SEO Title',
            'seo_description' => 'Detailed field report on winter clean energy in J&K.',
        ])->assertRedirect(route('manage.blogs.index'))->assertSessionHasNoErrors();

        $post = BlogPost::where('title', 'Winter Solar Microgrids Across Kashmir & Ladakh')->firstOrFail();
        $this->assertSame('Field Report', $post->format_label);
        $this->assertSame('Srinagar, J&K', $post->location_tag);
        $this->assertSame('video_lead', $post->layout_style);
        $this->assertSame(['Kashmir', 'Solar Power', 'Infrastructure'], $post->tags);
        $this->assertCount(2, $post->gallery_media_ids);
        $this->assertNotNull($post->media_asset_id);
        $this->assertNotNull($post->video_asset_id);
        $this->assertStringNotContainsString('<script>', $post->body);
        $this->assertStringContainsString('id="key-findings"', $post->body);

        // Global /blogs layout customization settings save and affect /blogs dynamically
        $this->actingAs($admin)->post('/manage/blogs/settings', [
            'blog_hero_kicker' => 'Pan-India Dispatch Desk',
            'site_journal_title_main' => 'INDIA',
            'site_journal_title_accent' => 'STORIES.',
            'blog_hero_subtitle' => 'Verified journalism and visual guides from every state.',
            'blog_layout_mode' => 'compact_feed',
            'blog_posts_per_page' => '12',
            'blog_show_breaking_ticker' => '1',
            'blog_show_featured_banner' => '1',
            'blog_show_trending_strip' => '1',
            'blog_show_reading_progress' => '1',
            'blog_show_author_avatars' => '1',
        ])->assertSessionHasNoErrors();

        // /blogs supports rich filters, dynamic feed mode, and topic tags
        $blogsRes = $this->get('/blogs?format=Field+Report&tag=Kashmir&sort=popular')->assertStatus(200);
        $blogsRes->assertSee('Pan-India Dispatch Desk');
        $blogsRes->assertSee('INDIA');
        $blogsRes->assertSee('Winter Solar Microgrids Across Kashmir & Ladakh');
        $blogsRes->assertSee('Breaking');

        // /blogs/{slug} increments views_count and renders TOC, video, gallery, lightbox inline SVG
        $initialViews = $post->views_count;
        $showRes = $this->get("/blogs/{$post->slug}")->assertStatus(200);
        $this->assertSame($initialViews + 1, $post->fresh()->views_count);
        $showRes->assertSee('How rural feeders stay powered through sub-zero nights.');
        $showRes->assertSee('On This Page');
        $showRes->assertSee('href="#key-findings"', false);
        $showRes->assertSee('STORY PHOTO GALLERY');
        $this->assertMatchesRegularExpression('/aria-label="Close gallery photo"[^>]*>\s*<svg\b/s', $showRes->getContent());

        // Management dynamics: duplicate as draft, preview draft, quick toggle, bulk publish
        $this->actingAs($admin)->post("/manage/blogs/{$post->id}/duplicate")->assertRedirect();
        $copy = BlogPost::where('title', 'LIKE', 'Winter Solar Microgrids Across Kashmir & Ladakh (Copy)%')->firstOrFail();
        $this->assertSame('draft', $copy->status);

        $this->actingAs($admin)->get("/manage/blogs/{$copy->id}/preview")
            ->assertStatus(200)
            ->assertSee('Editorial Draft Preview');

        $this->actingAs($admin)->post('/manage/blogs/bulk', [
            'action' => 'publish',
            'blog_ids' => [$copy->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame('published', $copy->fresh()->status);

        $this->actingAs($admin)->patch("/manage/blogs/{$copy->id}/quick", ['field' => 'status'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $copy->fresh()->status);
    }

    public function test_public_privacy_policy_terms_and_admin_legal_cms_workflow(): void
    {
        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();
        $creator = User::where('email', 'towseef.dar@fmmedia.in')->firstOrFail();

        // Public homepage footer links both Privacy Policy and Terms & Conditions
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('/privacy-policy')
            ->assertSee('/terms-and-conditions');

        // Shorthand redirects work cleanly
        $this->get('/privacy')->assertRedirect('/privacy-policy');
        $this->get('/terms')->assertRedirect('/terms-and-conditions');

        // Default industry-grade Privacy Policy renders with entity details, TOC, Google Limited Use & Meta deletion instructions
        $privacyRes = $this->get('/privacy-policy')->assertStatus(200);
        $privacyRes->assertSee('Privacy Policy')
            ->assertSee('Google API Services User Data Policy')
            ->assertSee('https://myaccount.google.com/permissions')
            ->assertSee('User Data Deletion')
            ->assertSee('frontiermashaal@gmail.com')
            ->assertSee('Fmmedia Network India Pvt. Ltd.')
            ->assertSee('Print / PDF');

        // Login page also links Privacy Policy & Terms for OAuth verification reviewers
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('/privacy-policy')
            ->assertSee('/terms-and-conditions');

        // Default industry-grade Terms & Conditions renders with YouTube/Meta compliance and TOC
        $termsRes = $this->get('/terms-and-conditions')->assertStatus(200);
        $termsRes->assertSee('Terms & Conditions')
            ->assertSee('YouTube Terms of Service')
            ->assertSee('Editorial Content & Intellectual Property Rights');

        // Creators cannot access or modify Admin Legal CMS
        $this->actingAs($creator)->get('/manage/legal')->assertStatus(403);
        $this->actingAs($creator)->put('/manage/legal', [])->assertStatus(403);
        $this->actingAs($creator)->post('/manage/legal/preview', ['body' => '<p>Test</p>'])->assertStatus(403);
        $this->actingAs($creator)->post('/manage/legal/reset/privacy')->assertStatus(403);

        // Admin renders CMS & tests live preview endpoint with token interpolation and XSS stripping
        $this->actingAs($admin)->get('/manage/legal')
            ->assertStatus(200)
            ->assertSee('Legal & compliance CMS')
            ->assertSee('Privacy Policy document')
            ->assertSee('Terms & Conditions document');

        $previewRes = $this->actingAs($admin)->postJson('/manage/legal/preview', [
            'body' => '<h2>1. Compliance Test</h2><p>Contact {{email}}</p><script>alert(1)</script>',
            'email' => 'legal@fmmedianetwork.com',
        ]);
        $previewRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertStringContainsString('legal@fmmedianetwork.com', $previewRes->json('html'));
        $this->assertStringNotContainsString('<script>', $previewRes->json('html'));
        $this->assertSame('1. Compliance Test', $previewRes->json('headings.0.text'));

        // Admin saves customized legal entity & XSS-hardened HTML bodies
        $this->actingAs($admin)->put('/manage/legal', [
            'active_tab' => 'privacy',
            'legal_entity_name' => 'Fmmedia Network India Pvt. Ltd.',
            'legal_domain' => 'https://fmmedianetwork.com',
            'legal_contact_email' => 'compliance@fmmedianetwork.com',
            'legal_dpo_name' => 'Chief Compliance Officer',
            'legal_jurisdiction' => 'New Delhi, India',
            'legal_privacy_enabled' => '1',
            'legal_privacy_title' => 'Global Privacy Notice',
            'legal_privacy_subtitle' => 'Updated legal commitment for {{company_name}}.',
            'legal_privacy_badge' => 'ISO & DPDP Compliant',
            'legal_privacy_effective_date' => 'January 1, 2027',
            'legal_privacy_version' => 'v3.0',
            'legal_privacy_body' => '<h2>1. Data Governance</h2><p>Reach {{email}} anytime.</p><img src="javascript:alert(1)" onerror="alert(1)"><script>alert(2)</script>',
            'legal_terms_enabled' => '1',
            'legal_terms_title' => 'Platform Terms of Use',
            'legal_terms_subtitle' => 'Binding terms for {{domain}}.',
            'legal_terms_badge' => 'v3 Terms',
            'legal_terms_effective_date' => 'January 1, 2027',
            'legal_terms_version' => 'v3.0',
            'legal_terms_body' => '<h2>1. Acceptance</h2><p>Governed by {{jurisdiction}}.</p>',
        ])->assertRedirect(route('manage.legal.edit', ['tab' => 'privacy']))->assertSessionHasNoErrors();

        $updatedPrivacy = $this->get('/privacy-policy')->assertStatus(200);
        $updatedPrivacy->assertSee('Global Privacy Notice')
            ->assertSee('v3.0')
            ->assertSee('compliance@fmmedianetwork.com')
            ->assertSee('Chief Compliance Officer')
            ->assertSee('New Delhi, India')
            ->assertDontSee('alert(2)', false)
            ->assertDontSee('onerror=', false)
            ->assertDontSee('javascript:alert(1)', false);

        $savedBody = (string) SystemSetting::get('legal_privacy_body', '');
        $this->assertStringNotContainsString('<script', $savedBody);
        $this->assertStringNotContainsString('onerror=', $savedBody);

        // Toggling visibility off returns 404 on /terms-and-conditions
        $this->actingAs($admin)->put('/manage/legal', [
            'active_tab' => 'terms',
            'legal_entity_name' => 'Fmmedia Network India Pvt. Ltd.',
            'legal_domain' => 'https://fmmedianetwork.com',
            'legal_contact_email' => 'compliance@fmmedianetwork.com',
            'legal_dpo_name' => 'Chief Compliance Officer',
            'legal_jurisdiction' => 'New Delhi, India',
            'legal_privacy_enabled' => '1',
            'legal_privacy_title' => 'Global Privacy Notice',
            'legal_privacy_subtitle' => 'Updated legal commitment.',
            'legal_privacy_effective_date' => 'January 1, 2027',
            'legal_privacy_version' => 'v3.0',
            'legal_privacy_body' => '<h2>1. Data Governance</h2><p>Valid text.</p>',
            'legal_terms_title' => 'Platform Terms of Use',
            'legal_terms_subtitle' => 'Binding terms.',
            'legal_terms_effective_date' => 'January 1, 2027',
            'legal_terms_version' => 'v3.0',
            'legal_terms_body' => '<h2>1. Acceptance</h2><p>Valid terms.</p>',
        ])->assertSessionHasNoErrors();

        $this->get('/terms-and-conditions')->assertStatus(404);

        // Reset restores industry default template & re-enables page
        $this->actingAs($admin)->post('/manage/legal/reset/terms')
            ->assertRedirect(route('manage.legal.edit', ['tab' => 'terms']));

        $this->get('/terms-and-conditions')
            ->assertStatus(200)
            ->assertSee('Terms & Conditions');
    }

    public function test_editorial_blog_studio_modular_sections_customization_and_grammar_check(): void
    {
        $this->postJson('/manage/blogs/grammar-check', ['text' => 'Sample text.'])->assertStatus(401);

        $admin = User::where('email', 'zeeshan.khan@fmmedia.in')->firstOrFail();

        // /manage/blogs/create renders clean article editor and collapsible advanced options
        $this->actingAs($admin)->get('/manage/blogs/create')
            ->assertStatus(200)
            ->assertSee('New article')
            ->assertSee('Write your article title')
            ->assertSee('Add photo')
            ->assertSee('Advanced options (optional)')
            ->assertSee('Extra blocks')
            ->assertSee('Check spelling')
            ->assertSee('Deep check')
            ->assertSee('Google preview');

        $sectionsPayload = [
            [
                'id' => 'sec-takeaways',
                'type' => 'key_takeaways',
                'title' => 'Executive Takeaways',
                'placement' => 'before_body',
                'enabled' => true,
                'items' => ['Solar capacity grew 42% YoY.', 'Battery dispatch eliminated evening blackouts.'],
            ],
            [
                'id' => 'sec-metrics',
                'type' => 'metrics_grid',
                'title' => 'Grid Numbers',
                'placement' => 'after_body',
                'enabled' => true,
                'items' => [['value' => '42%', 'label' => 'Capacity Growth', 'note' => 'FY26 telemetry']],
            ],
            [
                'id' => 'sec-timeline',
                'type' => 'timeline',
                'title' => 'Project Rollout',
                'placement' => 'after_body',
                'enabled' => true,
                'items' => [['date' => 'Jan 2026', 'title' => 'Feeder Commissioned', 'description' => 'All 12 substations synced cleanly.']],
            ],
            [
                'id' => 'sec-faq',
                'type' => 'faq',
                'title' => 'Reader FAQ',
                'placement' => 'after_body',
                'enabled' => true,
                'items' => [['question' => 'Who maintains the microgrids?', 'answer' => 'Local municipal cooperatives operate each feeder.']],
            ],
            [
                'id' => 'sec-cta-unsafe',
                'type' => 'cta_banner',
                'title' => 'Action Banner',
                'placement' => 'after_body',
                'enabled' => true,
                'description' => 'Read our companion briefing.',
                'button_label' => 'Watch Dispatch',
                'button_url' => 'javascript:alert(1)',
            ],
            [
                'id' => 'sec-disabled',
                'type' => 'quote',
                'title' => 'Hidden Section',
                'placement' => 'after_body',
                'enabled' => false,
                'quote_text' => 'THIS HIDDEN SECTION MUST NOT RENDER ON PUBLIC PAGE.',
            ],
        ];

        $this->actingAs($admin)->post('/manage/blogs', [
            'editor_customization_mounted' => '1',
            'article_settings_mounted' => '1',
            'title' => 'Modular Newsroom Architecture Launch',
            'slug' => 'custom-modular-newsroom-slug',
            'subtitle' => 'Composable story blocks with strict sanitization.',
            'body' => '<h2>Main Investigation</h2><div><div></div></div><p>Independent field teams audited every district substation.</p>',
            'content_sections_json' => json_encode($sectionsPayload),
            'tags_input' => 'HiddenTagSection, Microgrids',
            'status' => 'published',
            'show_toc' => '1',
            'show_author_box' => '0',
            'article_settings' => [
                'show_hero_media' => '1',
                'show_meta_bar' => '1',
                'show_companion_video' => '1',
                'show_gallery' => '0',
                'show_tags' => '0',
                'show_related_posts' => '0',
                'show_share_bar' => '0',
                'show_reading_progress' => '0',
                'enable_dropcap' => '1',
                'header_align' => 'center',
                'canvas_width' => 'focused',
                'spelling_locale' => 'en-IN',
                'custom_byline' => 'Reported by Fmmedia Clean Energy Desk',
                'canonical_url' => 'https://fmmedianetwork.com/blogs/canonical-source',
            ],
        ])->assertRedirect(route('manage.blogs.index'))->assertSessionHasNoErrors();

        $post = BlogPost::where('slug', 'custom-modular-newsroom-slug')->firstOrFail();
        $this->assertStringNotContainsString('<div><div></div></div>', $post->body);
        $this->assertFalse($post->show_author_box);
        $this->assertTrue($post->resolved_settings['enable_dropcap']);
        $this->assertSame('center', $post->resolved_settings['header_align']);
        $this->assertSame('focused', $post->resolved_settings['canvas_width']);
        $this->assertFalse($post->resolved_settings['show_tags']);

        $ctaSection = collect($post->resolved_sections)->firstWhere('id', 'sec-cta-unsafe');
        $this->assertNull($ctaSection['button_url']);

        // Public render shows enabled sections, drop-cap, canonical link, custom byline, and hides removed sections
        $publicHtml = $this->get('/blogs/custom-modular-newsroom-slug')
            ->assertStatus(200)
            ->assertSee('Executive Takeaways')
            ->assertSee('Solar capacity grew 42% YoY.')
            ->assertSee('Capacity Growth')
            ->assertSee('Feeder Commissioned')
            ->assertSee('Who maintains the microgrids?')
            ->assertSee('Reported by Fmmedia Clean Energy Desk')
            ->assertSee('https://fmmedianetwork.com/blogs/canonical-source')
            ->assertDontSee('THIS HIDDEN SECTION MUST NOT RENDER ON PUBLIC PAGE.')
            ->assertDontSee('#HiddenTagSection')
            ->assertDontSee('About the Correspondent')
            ->assertDontSee('MORE FROM THE JOURNAL')
            ->getContent();

        $this->assertStringContainsString('blog-dropcap', $publicHtml);
        $this->assertStringNotContainsString('javascript:alert(1)', $publicHtml);

        // Removing all body & sections rejects empty article creation cleanly
        $this->actingAs($admin)->post('/manage/blogs', [
            'title' => 'Empty Story Should Fail Validation',
            'body' => '',
            'content_sections_json' => '[]',
            'status' => 'draft',
        ])->assertSessionHasErrors('body');

        // Grammar check proxies/falls back safely when authenticated
        Http::fake([
            'https://api.languagetool.org/v2/check' => Http::response([
                'matches' => [[
                    'message' => 'Possible spelling mistake found.',
                    'shortMessage' => 'Spelling mistake',
                    'offset' => 0,
                    'length' => 3,
                    'context' => ['text' => 'Teh news desk.', 'offset' => 0, 'length' => 3],
                    'replacements' => [['value' => 'The']],
                    'rule' => ['category' => ['name' => 'Possible Typo'], 'issueType' => 'misspelling'],
                ]],
            ], 200),
        ]);

        $this->actingAs($admin)->postJson('/manage/blogs/grammar-check', [
            'text' => 'Teh news desk.',
            'language' => 'en-IN',
        ])->assertStatus(200)
            ->assertJsonPath('source', 'languagetool')
            ->assertJsonPath('matches.0.replacements.0', 'The');
    }
}
