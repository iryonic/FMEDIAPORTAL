<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\BlogPost;
use App\Models\Campaign;
use App\Models\CaptionTemplate;
use App\Models\Content;
use App\Models\ContentApproval;
use App\Models\ContentCategory;
use App\Models\ContentMedia;
use App\Models\ContentPlatformVariant;
use App\Models\ContentStatusHistory;
use App\Models\HashtagTemplate;
use App\Models\MediaAsset;
use App\Models\MediaFolder;
use App\Models\PortfolioProject;
use App\Models\PublishingJob;
use App\Models\SocialAccount;
use App\Models\SocialAnalytic;
use App\Models\SocialPlatform;
use App\Models\SocialPostMetric;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VideoShowcase;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Permissions
        $permissions = [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'creators.manage',
            'social_accounts.view',
            'social_accounts.manage',
            'content.view',
            'content.create',
            'content.update',
            'content.delete',
            'content.approve',
            'content.reject',
            'content.publish',
            'content.schedule',
            'media.upload',
            'media.manage',
            'analytics.view',
            'settings.manage',
            'audit_logs.view',
            'integrations.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // 2. Create Roles
        $superAdminRole = Role::firstOrCreate(['name' => 'Super Admin']);
        $superAdminRole->syncPermissions(Permission::all());

        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $adminRole->syncPermissions([
            'users.view',
            'creators.manage',
            'social_accounts.view',
            'content.view',
            'content.create',
            'content.update',
            'content.delete',
            'content.approve',
            'content.reject',
            'content.publish',
            'content.schedule',
            'media.upload',
            'media.manage',
            'analytics.view',
            'audit_logs.view',
        ]);

        $creatorRole = Role::firstOrCreate(['name' => 'Creator']);
        $creatorRole->syncPermissions([
            'content.view',
            'content.create',
            'content.update',
            'media.upload',
        ]);

        // 3. Create Users (India-localized identities; preserve IDs when upgrading legacy demo emails)
        $legacyEmailMap = [
            'superadmin@socialhub.internal' => 'irfan.manzoor@fmmedia.in',
            'admin@socialhub.internal' => 'zeeshan.khan@fmmedia.in',
            'creator1@socialhub.internal' => 'towseef.dar@fmmedia.in',
            'creator2@socialhub.internal' => 'aaliya.bhat@fmmedia.in',
        ];
        foreach ($legacyEmailMap as $oldEmail => $newEmail) {
            $legacyUser = User::where('email', $oldEmail)->first();
            if ($legacyUser && !User::where('email', $newEmail)->exists()) {
                $legacyUser->update(['email' => $newEmail]);
            }
        }

        $superAdmin = User::updateOrCreate(
            ['email' => 'irfan.manzoor@fmmedia.in'],
            [
                'name' => 'Irfan Manzoor',
                'role_title' => 'Founder & Super Admin — Network Operations',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'phone' => '+91 94190 11204',
                'bio' => 'Leads integrated editorial strategy, broadcast operations, multi-channel security, and newsroom governance across India.',
                'timezone' => 'Asia/Kolkata',
                'last_login_at' => now()->subMinutes(12),
            ]
        );
        $superAdmin->syncRoles(['Super Admin']);

        $admin = User::updateOrCreate(
            ['email' => 'zeeshan.khan@fmmedia.in'],
            [
                'name' => 'Zeeshan Khan',
                'role_title' => 'Managing Editor & Channel Admin',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'phone' => '+91 98104 32819',
                'bio' => 'Oversees daily newsroom approvals, national desk publishing cadence, fact-checking standards, and campaign scheduling.',
                'timezone' => 'Asia/Kolkata',
                'last_login_at' => now()->subHours(2),
            ]
        );
        $admin->syncRoles(['Admin']);

        $creator1 = User::updateOrCreate(
            ['email' => 'towseef.dar@fmmedia.in'],
            [
                'name' => 'Towseef Dar',
                'role_title' => 'Senior Field Reporter & Content Creator',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'phone' => '+91 99065 44120',
                'bio' => 'Covers ground reporting, civic explainers, digital carousels, and community dispatches across Jammu & Kashmir and metro bureaus.',
                'timezone' => 'Asia/Kolkata',
                'last_login_at' => now()->subHours(4),
            ]
        );
        $creator1->syncRoles(['Creator']);

        $creator2 = User::updateOrCreate(
            ['email' => 'aaliya.bhat@fmmedia.in'],
            [
                'name' => 'Aaliya Bhat',
                'role_title' => 'Video & Motion Producer',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'phone' => '+91 97972 65310',
                'bio' => 'Focuses on short-form video production, YouTube Shorts, motion explainers, and newsroom visual reels.',
                'timezone' => 'Asia/Kolkata',
                'last_login_at' => now()->subDays(1),
            ]
        );
        $creator2->syncRoles(['Creator']);

        $creator3 = User::updateOrCreate(
            ['email' => 'rohan.sharma@fmmedia.in'],
            [
                'name' => 'Rohan Sharma',
                'role_title' => 'Mumbai Bureau Correspondent',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'phone' => '+91 98201 77412',
                'bio' => 'Reports on public digital infrastructure, urban mobility, clean tech startups, and economic policy across Western India.',
                'timezone' => 'Asia/Kolkata',
                'last_login_at' => now()->subHours(9),
            ]
        );
        $creator3->syncRoles(['Creator']);

        // 4. Create Social Platforms
        $platformsData = [
            [
                'name' => 'Instagram',
                'slug' => 'instagram',
                'icon' => 'instagram',
                'description' => 'Instagram Graph API for Business & Creator profiles. Direct single image, video carousel, and Reels publishing.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['instagram_basic', 'instagram_content_publish', 'pages_show_list', 'instagram_manage_insights'],
                'setup_guide' => 'Requires Meta Developer App with Instagram Graph API product enabled. Business Account must be connected to a Facebook Page.',
            ],
            [
                'name' => 'Facebook',
                'slug' => 'facebook',
                'icon' => 'facebook',
                'description' => 'Meta Graph API for verified Company Pages. Multi-image, link preview, video, and audience targeting.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['pages_manage_posts', 'pages_read_engagement', 'pages_show_list', 'read_insights'],
                'setup_guide' => 'Requires Page Admin access and Business verification for extended tokens (60 days validity).',
            ],
            [
                'name' => 'LinkedIn',
                'slug' => 'linkedin',
                'icon' => 'linkedin',
                'description' => 'LinkedIn Community Management API for Organization pages and authorized executive profiles.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['w_organization_social', 'r_organization_social', 'w_member_social', 'r_liteprofile'],
                'setup_guide' => 'Requires LinkedIn Developer Portal App with "Community Management API" product permission verified.',
            ],
            [
                'name' => 'YouTube',
                'slug' => 'youtube',
                'icon' => 'youtube',
                'description' => 'YouTube Data API v3 for official brand channel uploads, Shorts, privacy controls, and playlists.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['https://www.googleapis.com/auth/youtube.upload', 'https://www.googleapis.com/auth/youtube.readonly'],
                'setup_guide' => 'Requires Google Cloud Console Project with YouTube Data API v3 enabled and OAuth Consent Screen approved.',
            ],
            [
                'name' => 'TikTok',
                'slug' => 'tiktok',
                'icon' => 'video',
                'description' => 'TikTok Content Posting API v2 for direct video publishing, privacy configurations, and caption hashtags.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['video.upload', 'video.publish', 'user.info.basic'],
                'setup_guide' => 'Requires TikTok for Developers account with approved Content Posting API v2 scope.',
            ],
            [
                'name' => 'X (Twitter)',
                'slug' => 'twitter',
                'icon' => 'twitter',
                'description' => 'X API v2 for standard text posts, multi-media uploads, and thread management.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['tweet.read', 'tweet.write', 'users.read', 'offline.access'],
                'setup_guide' => 'Requires X Developer Portal project with OAuth 2.0 user context authentication.',
            ],
            [
                'name' => 'Threads',
                'slug' => 'threads',
                'icon' => 'at-sign',
                'description' => 'Meta Threads Publishing API v1.0 for 500-char news updates, images, videos, and multi-slide carousels.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['threads_basic', 'threads_content_publish', 'threads_manage_replies', 'threads_manage_insights'],
                'setup_guide' => 'Requires Meta Developer App with Threads API product enabled.',
            ],
            [
                'name' => 'WhatsApp',
                'slug' => 'whatsapp',
                'icon' => 'message-circle',
                'description' => 'WhatsApp Business Cloud API v21.0 for direct image, video, reel, and broadcast dispatches.',
                'is_active' => true,
                'oauth_supported' => true,
                'scopes' => ['whatsapp_business_management', 'whatsapp_business_messaging', 'business_management'],
                'setup_guide' => 'Requires Meta Business App with WhatsApp Cloud API Phone Number ID.',
            ],
            [
                'name' => 'Pinterest',
                'slug' => 'pinterest',
                'icon' => 'pin',
                'description' => 'Pinterest API v5 for boards and pins (Planned future integration).',
                'is_active' => false,
                'oauth_supported' => true,
                'scopes' => ['boards:read', 'pins:read', 'pins:write'],
                'setup_guide' => 'Requires Pinterest Business Developer Application.',
            ],
        ];

        $platforms = [];
        foreach ($platformsData as $p) {
            $platforms[$p['slug']] = SocialPlatform::updateOrCreate(['slug' => $p['slug']], $p);
        }

        // 5. Create Official Connected Social Accounts
        $accountsData = [
            [
                'platform_slug' => 'instagram',
                'platform_id' => $platforms['instagram']->id,
                'account_id' => 'ig_178414002348911',
                'account_name' => 'Fmmedia Official',
                'account_username' => 'fmmedia_in',
                'account_avatar' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(52),
                'capabilities' => ['single_image', 'video', 'carousel', 'reels', 'stories'],
                'metrics' => ['followers' => 84200, 'following' => 312, 'posts_count' => 918, 'engagement_rate' => '4.6%'],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subHours(1),
            ],
            [
                'platform_slug' => 'facebook',
                'platform_id' => $platforms['facebook']->id,
                'account_id' => 'fb_102948271829',
                'account_name' => 'Fmmedia Network India',
                'account_username' => 'fmmedia.india',
                'account_avatar' => 'https://images.unsplash.com/photo-1557683316-973673baf926?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(45),
                'capabilities' => ['single_image', 'multiple_images', 'video', 'links'],
                'metrics' => ['followers' => 112400, 'likes' => 108200, 'posts_count' => 1340, 'engagement_rate' => '3.9%'],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subHours(2),
            ],
            [
                'platform_slug' => 'linkedin',
                'platform_id' => $platforms['linkedin']->id,
                'account_id' => 'li_org_9928172',
                'account_name' => 'Fmmedia Network India Pvt. Ltd.',
                'account_username' => 'fmmedia-india',
                'account_avatar' => 'https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(28),
                'capabilities' => ['text', 'single_image', 'multiple_images', 'document', 'video'],
                'metrics' => ['followers' => 92500, 'connections' => 500, 'posts_count' => 620, 'engagement_rate' => '5.6%'],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subMinutes(40),
            ],
            [
                'platform_slug' => 'youtube',
                'platform_id' => $platforms['youtube']->id,
                'account_id' => 'yt_UC9281xHubMain',
                'account_name' => 'Fmmedia India',
                'account_username' => '@FmmediaIndia',
                'account_avatar' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(120),
                'capabilities' => ['video', 'shorts'],
                'metrics' => ['subscribers' => 56400, 'videos_count' => 182, 'total_views' => 2450000],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subHours(3),
            ],
            [
                'platform_slug' => 'twitter',
                'platform_id' => $platforms['twitter']->id,
                'account_id' => 'tw_1827491029',
                'account_name' => 'Fmmedia Desk',
                'account_username' => '@fmmedia_in',
                'account_avatar' => 'https://images.unsplash.com/photo-1557683316-973673baf926?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(85),
                'capabilities' => ['text', 'single_image', 'multiple_images', 'video'],
                'metrics' => ['followers' => 148400, 'following' => 450, 'posts_count' => 4320],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subMinutes(15),
            ],
            [
                'platform_slug' => 'tiktok',
                'platform_id' => $platforms['tiktok']->id,
                'account_id' => 'tt_991827361',
                'account_name' => 'Fmmedia Shorts',
                'account_username' => '@fmmediashorts',
                'account_avatar' => 'https://images.unsplash.com/photo-1579546929518-9e396f3cc809?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'reauth_required',
                'token_expires_at' => now()->subDays(2),
                'capabilities' => ['video'],
                'metrics' => ['followers' => 24800, 'likes' => 380000, 'videos_count' => 64],
                'error_message' => 'OAuth token expired on platform. Re-authorization required by Super Admin.',
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subDays(2),
            ],
            [
                'platform_slug' => 'threads',
                'platform_id' => $platforms['threads']->id,
                'account_id' => 'th_7728192011',
                'account_name' => 'Fmmedia Threads',
                'account_username' => '@fmmedia_in',
                'account_avatar' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(50),
                'capabilities' => ['text', 'single_image', 'video', 'carousel'],
                'metrics' => ['followers' => 38900, 'posts_count' => 410, 'engagement_rate' => '4.9%'],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subHours(2),
            ],
            [
                'platform_slug' => 'whatsapp',
                'platform_id' => $platforms['whatsapp']->id,
                'account_id' => 'wa_10928374651',
                'account_name' => 'Fmmedia WhatsApp Desk',
                'account_username' => '+91 98104 00108',
                'account_avatar' => 'https://images.unsplash.com/photo-1557683316-973673baf926?w=120&auto=format&fit=crop&q=80',
                'connection_status' => 'connected',
                'token_expires_at' => now()->addDays(60),
                'capabilities' => ['text', 'single_image', 'video', 'document'],
                'metrics' => ['followers' => 42500, 'posts_count' => 315],
                'connected_by' => $superAdmin->id,
                'last_synced_at' => now()->subHours(1),
            ],
        ];

        $socialAccounts = [];
        foreach ($accountsData as $acc) {
            $account = SocialAccount::updateOrCreate(['account_id' => $acc['account_id']], $acc);
            $account->setAccessTokenEncrypted('mock_access_token_secure_value_'.md5($acc['account_id']));
            $account->setRefreshTokenEncrypted('mock_refresh_token_secure_value_'.md5($acc['account_id']));
            $account->save();
            $socialAccounts[$acc['platform_slug']] = $account;
        }

        // 6. Create Media Folders and Assets
        $brandFolder = MediaFolder::firstOrCreate([
            'slug' => 'brand-assets',
        ], [
            'name' => 'Brand Assets',
            'created_by' => $superAdmin->id,
        ]);

        $campaignFolder = MediaFolder::firstOrCreate([
            'slug' => 'campaign-q4',
        ], [
            'name' => 'Q4 Velocity Campaign',
            'created_by' => $admin->id,
        ]);

        $videoFolder = MediaFolder::firstOrCreate([
            'slug' => 'shorts-reels',
        ], [
            'name' => 'Shorts & Reels',
            'created_by' => $creator2->id,
        ]);

        $mediaItems = [
            [
                'folder_id' => $brandFolder->id,
                'user_id' => $superAdmin->id,
                'filename' => 'socialhub-brand-hero.png',
                'original_name' => 'SocialHub_Hero_Illustration_2026.png',
                'disk' => 'public',
                'path' => 'https://images.unsplash.com/photo-1557804506-669a67965ba0?w=1200&auto=format&fit=crop&q=80',
                'mime_type' => 'image/png',
                'file_size' => 1420500,
                'width' => 1920,
                'height' => 1080,
                'alt_text' => 'SocialHub Platform Overview Graphic',
                'tags' => ['brand', 'hero', 'vector', 'logo'],
                'usage_count' => 12,
            ],
            [
                'folder_id' => $campaignFolder->id,
                'user_id' => $creator1->id,
                'filename' => 'q4-analytics-dashboard-preview.jpg',
                'original_name' => 'Analytics_Insights_Feature_Mockup.jpg',
                'disk' => 'public',
                'path' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=1200&auto=format&fit=crop&q=80',
                'mime_type' => 'image/jpeg',
                'file_size' => 840200,
                'width' => 1600,
                'height' => 1000,
                'alt_text' => 'Enterprise Social Analytics Preview Screen',
                'tags' => ['analytics', 'product', 'dashboard'],
                'usage_count' => 6,
            ],
            [
                'folder_id' => $campaignFolder->id,
                'user_id' => $creator1->id,
                'filename' => 'team-collaboration-workflow.jpg',
                'original_name' => 'Modern_Team_Reviewing_Content.jpg',
                'disk' => 'public',
                'path' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=1200&auto=format&fit=crop&q=80',
                'mime_type' => 'image/jpeg',
                'file_size' => 1120000,
                'width' => 1800,
                'height' => 1200,
                'alt_text' => 'Team collaborating on social media content',
                'tags' => ['culture', 'team', 'enterprise'],
                'usage_count' => 4,
            ],
            [
                'folder_id' => $videoFolder->id,
                'user_id' => $creator2->id,
                'filename' => 'socialhub-feature-walkthrough.mp4',
                'original_name' => 'Feature_Speedrun_60s.mp4',
                'disk' => 'public',
                'path' => 'https://images.unsplash.com/photo-1536240478700-b869070f9279?w=1200&auto=format&fit=crop&q=80',
                'thumbnail_path' => 'https://images.unsplash.com/photo-1536240478700-b869070f9279?w=400&auto=format&fit=crop&q=80',
                'mime_type' => 'video/mp4',
                'file_size' => 18400000,
                'width' => 1080,
                'height' => 1920,
                'duration_seconds' => 58,
                'alt_text' => 'Fast vertical video walkthrough of content approval pipeline',
                'tags' => ['reels', 'shorts', 'video', 'demo'],
                'usage_count' => 3,
            ],
        ];

        $assets = [];
        foreach ($mediaItems as $item) {
            $assets[] = MediaAsset::firstOrCreate(['filename' => $item['filename']], $item);
        }

        // 7. Create Content Categories and Campaigns
        $catProduct = ContentCategory::updateOrCreate(['slug' => 'product-updates'], [
            'name' => 'Product Updates',
            'color' => '#FFD426',
            'description' => 'Features, upgrades, and platform releases.',
        ]);

        $catThought = ContentCategory::updateOrCreate(['slug' => 'thought-leadership'], [
            'name' => 'Thought Leadership',
            'color' => '#111114',
            'description' => 'Industry insights, strategy articles, and executive analysis.',
        ]);

        $catCulture = ContentCategory::updateOrCreate(['slug' => 'company-culture'], [
            'name' => 'Company Culture',
            'color' => '#B45309',
            'description' => 'Team highlights, behind-the-scenes, and company values.',
        ]);

        $catEdu = ContentCategory::updateOrCreate(['slug' => 'tips-education'], [
            'name' => 'Tips & Education',
            'color' => '#15803D',
            'description' => 'How-to guides, infographics, and best practices for social ops.',
        ]);

        $campaignQ4 = Campaign::updateOrCreate(['slug' => 'q4-brand-velocity'], [
            'name' => 'India Digital & Civic Desk Push',
            'color' => '#EAB308',
            'description' => 'Pan-India multi-channel editorial push covering UPI fintech explainers, urban mobility, and field dispatches across New Delhi, Mumbai, Bengaluru & Srinagar.',
            'start_date' => now()->startOfMonth(),
            'end_date' => now()->addMonths(2)->endOfMonth(),
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        // 8. Create Content Items & Life Cycles
        // Post 1: Published Post (multi-platform)
        $postPublished = Content::firstOrCreate(['title' => 'Introducing Unified Enterprise Social Governance'], [
            'user_id' => $admin->id,
            'campaign_id' => $campaignQ4->id,
            'category_id' => $catProduct->id,
            'default_caption' => "Running an integrated Indian newsroom across Srinagar, New Delhi, and Mumbai without bottlenecks requires rock-solid workflow discipline.\n\nToday, Irfan Manzoor and Zeeshan Khan walk through how Fmmedia coordinates multi-platform publishing with strict role boundaries and transparent review queues.",
            'default_hashtags' => '#FmmediaIndia #IndiaNewsroom #MediaOps #DigitalGovernance',
            'internal_notes' => 'Coordinated across LinkedIn, X, and Instagram. Approved by Irfan Manzoor and published from IST desk.',
            'target_platforms' => ['linkedin', 'twitter', 'instagram'],
            'status' => 'published',
            'scheduled_at' => now()->subDays(2),
            'published_at' => now()->subDays(2),
            'approved_by' => $superAdmin->id,
            'approved_at' => now()->subDays(3),
        ]);

        ContentMedia::firstOrCreate([
            'content_id' => $postPublished->id,
            'media_asset_id' => $assets[0]->id,
        ], ['sort_order' => 0]);

        ContentStatusHistory::create([
            'content_id' => $postPublished->id,
            'user_id' => $admin->id,
            'from_status' => 'draft',
            'to_status' => 'approved',
            'note' => 'Editorial review passed with zero revisions needed.',
        ]);
        ContentStatusHistory::create([
            'content_id' => $postPublished->id,
            'user_id' => $admin->id,
            'from_status' => 'approved',
            'to_status' => 'published',
            'note' => 'Published successfully across all 3 selected destinations.',
        ]);

        // Publishing jobs for published post
        $pjLi = PublishingJob::firstOrCreate([
            'content_id' => $postPublished->id,
            'social_account_id' => $socialAccounts['linkedin']->id,
        ], [
            'platform_slug' => 'linkedin',
            'status' => 'published',
            'scheduled_at' => now()->subDays(2),
            'published_at' => now()->subDays(2),
            'attempts' => 1,
            'external_post_id' => 'urn:li:share:719827361928371',
            'external_post_url' => 'https://linkedin.com/feed/update/urn:li:share:719827361928371',
            'response_payload' => ['id' => 'urn:li:share:719827361928371', 'status' => 'SUCCESS'],
        ]);

        SocialPostMetric::firstOrCreate(['publishing_job_id' => $pjLi->id], [
            'external_post_id' => 'urn:li:share:719827361928371',
            'likes' => 384,
            'comments' => 42,
            'shares' => 59,
            'views' => 12400,
            'impressions' => 15200,
            'reach' => 9800,
            'last_synced_at' => now()->subHours(1),
        ]);

        $pjTw = PublishingJob::firstOrCreate([
            'content_id' => $postPublished->id,
            'social_account_id' => $socialAccounts['twitter']->id,
        ], [
            'platform_slug' => 'twitter',
            'status' => 'published',
            'scheduled_at' => now()->subDays(2),
            'published_at' => now()->subDays(2),
            'attempts' => 1,
            'external_post_id' => '17928361928371625',
            'external_post_url' => 'https://x.com/fmmedia_in/status/17928361928371625',
            'response_payload' => ['id' => '17928361928371625', 'text' => 'India newsroom dispatch live...'],
        ]);

        SocialPostMetric::firstOrCreate(['publishing_job_id' => $pjTw->id], [
            'external_post_id' => '17928361928371625',
            'likes' => 642,
            'comments' => 78,
            'shares' => 184,
            'views' => 28500,
            'impressions' => 32100,
            'reach' => 22400,
            'last_synced_at' => now()->subHours(1),
        ]);

        // Post 2: Scheduled Post (Upcoming on Calendar)
        $postScheduled = Content::firstOrCreate(['title' => 'How India Built Real-Time Public Digital Payments at Scale'], [
            'user_id' => $admin->id,
            'campaign_id' => $campaignQ4->id,
            'category_id' => $catEdu->id,
            'default_caption' => "From corner chai stalls in Srinagar to Bengaluru startups, UPI processes billions of real-time transactions every month.\n\nOur editorial explainer breaks down:\n1. Instant settlement rails\n2. Low-cost merchant QR adoption\n3. Security layers protecting citizens\n4. Cross-border corridors opening across Asia\n\nFull video report drops at 7:00 PM IST!",
            'default_hashtags' => '#DigitalIndia #UPIExplainer #FintechIndia #FmmediaOriginals',
            'target_platforms' => ['linkedin', 'facebook'],
            'status' => 'scheduled',
            'scheduled_at' => now()->addHours(6),
            'approved_by' => $superAdmin->id,
            'approved_at' => now()->subHours(8),
        ]);

        ContentMedia::firstOrCreate([
            'content_id' => $postScheduled->id,
            'media_asset_id' => $assets[1]->id,
        ], ['sort_order' => 0]);

        PublishingJob::firstOrCreate([
            'content_id' => $postScheduled->id,
            'social_account_id' => $socialAccounts['linkedin']->id,
        ], [
            'platform_slug' => 'linkedin',
            'status' => 'scheduled',
            'scheduled_at' => now()->addHours(6),
        ]);

        PublishingJob::firstOrCreate([
            'content_id' => $postScheduled->id,
            'social_account_id' => $socialAccounts['facebook']->id,
        ], [
            'platform_slug' => 'facebook',
            'status' => 'scheduled',
            'scheduled_at' => now()->addHours(6),
        ]);

        // Post 3: Pending Review (Submitted by Creator Towseef Dar)
        $postPending = Content::firstOrCreate(['title' => 'Behind The Scenes: Field Dispatch from Dal Lake & Lal Chowk'], [
            'user_id' => $creator1->id,
            'campaign_id' => $campaignQ4->id,
            'category_id' => $catCulture->id,
            'default_caption' => "Morning ground report from Srinagar with Towseef Dar.\n\nWatch how our mobile field crew captures civic stories, verifies local artisan voices, and edits broadcast cuts before the evening bulletin!",
            'default_hashtags' => '#SrinagarDispatch #FieldReporting #FmmediaOriginals #GroundTruth',
            'internal_notes' => 'Prepared carousel plates. Seeking Zeeshan Khan approval for LinkedIn and Instagram publication this evening.',
            'target_platforms' => ['instagram', 'linkedin'],
            'status' => 'submitted',
        ]);

        ContentMedia::firstOrCreate([
            'content_id' => $postPending->id,
            'media_asset_id' => $assets[2]->id,
        ], ['sort_order' => 0]);

        ContentStatusHistory::create([
            'content_id' => $postPending->id,
            'user_id' => $creator1->id,
            'from_status' => 'draft',
            'to_status' => 'submitted',
            'note' => 'Submitted by Towseef Dar for editorial and visual verification.',
        ]);

        // Post 4: Revision Requested (Submitted by Aaliya Bhat, reviewed by Zeeshan Khan)
        $postRevision = Content::firstOrCreate(['title' => '60-Second Reel: Monsoon Drainage Upgrades Across Tier-2 Cities'], [
            'user_id' => $creator2->id,
            'campaign_id' => $campaignQ4->id,
            'category_id' => $catProduct->id,
            'default_caption' => "Quick 60-second explainer on urban flood sensors and smart stormwater drains across Indian municipalities.",
            'default_hashtags' => '#IndiaCivic #Shorts #SmartCities #FmmediaReels',
            'internal_notes' => 'Shorts vertical video cut by Aaliya Bhat.',
            'target_platforms' => ['youtube', 'tiktok'],
            'status' => 'revision_requested',
        ]);

        ContentMedia::firstOrCreate([
            'content_id' => $postRevision->id,
            'media_asset_id' => $assets[3]->id,
        ], ['sort_order' => 0]);

        ContentApproval::create([
            'content_id' => $postRevision->id,
            'reviewer_id' => $admin->id,
            'action' => 'revision_requested',
            'reason' => 'Reel caption needs bilingual hashtags and municipal source attribution.',
            'comments' => 'Please add YouTube chapter timestamps and confirm the civic RTI citation before publishing.',
        ]);

        ContentStatusHistory::create([
            'content_id' => $postRevision->id,
            'user_id' => $admin->id,
            'from_status' => 'under_review',
            'to_status' => 'revision_requested',
            'note' => 'Returned to Aaliya Bhat for municipal data source attribution.',
        ]);

        // Post 5: Creator Draft
        Content::firstOrCreate(['title' => 'Draft: Interview with Clean Energy Engineers in Leh-Ladakh'], [
            'user_id' => $creator3->id,
            'category_id' => $catCulture->id,
            'default_caption' => 'Compiling transcript notes and solar microgrid telemetry charts from Leh...',
            'default_hashtags' => '#LadakhSolar #CleanEnergyIndia #Fmmedia',
            'target_platforms' => ['linkedin'],
            'status' => 'draft',
        ]);

        // Post 6: Failed Post (Demonstrating Queue Error & Retry Capability)
        $postFailed = Content::firstOrCreate(['title' => 'Flash Announcement: Mumbai & Delhi Portal CDN Upgrade Notice'], [
            'user_id' => $admin->id,
            'category_id' => $catProduct->id,
            'default_caption' => 'Scheduled late-night IST maintenance window for our Mumbai and Delhi media edge nodes.',
            'default_hashtags' => '#SystemStatus #FmmediaIndia',
            'target_platforms' => ['twitter', 'tiktok'],
            'status' => 'partially_published',
            'scheduled_at' => now()->subDay(),
            'published_at' => now()->subDay(),
            'approved_by' => $superAdmin->id,
            'approved_at' => now()->subDays(2),
        ]);

        PublishingJob::firstOrCreate([
            'content_id' => $postFailed->id,
            'social_account_id' => $socialAccounts['twitter']->id,
        ], [
            'platform_slug' => 'twitter',
            'status' => 'published',
            'scheduled_at' => now()->subDay(),
            'published_at' => now()->subDay(),
            'attempts' => 1,
            'external_post_id' => '179284910293817',
            'external_post_url' => 'https://x.com/fmmedia_in/status/179284910293817',
        ]);

        PublishingJob::firstOrCreate([
            'content_id' => $postFailed->id,
            'social_account_id' => $socialAccounts['tiktok']->id,
        ], [
            'platform_slug' => 'tiktok',
            'status' => 'failed',
            'scheduled_at' => now()->subDay(),
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'TikTok OAuth access token has expired (HTTP 401 Unauthorized). Account re-authentication is required by Super Admin before retrying.',
        ]);

        // 9. Create Daily Social Analytics Snapshots (Last 14 days)
        foreach (range(13, 0) as $daysAgo) {
            $date = now()->subDays($daysAgo)->toDateString();
            $baseMult = 14 - $daysAgo;

            foreach ($socialAccounts as $slug => $acc) {
                if ($slug === 'pinterest') continue;
                SocialAnalytic::updateOrCreate([
                    'social_account_id' => $acc->id,
                    'date' => $date,
                ], [
                    'platform_slug' => $slug,
                    'impressions' => rand(1500, 4500) + ($baseMult * 120),
                    'reach' => rand(1100, 3200) + ($baseMult * 90),
                    'engagement' => rand(80, 450) + ($baseMult * 15),
                    'likes' => rand(50, 320) + ($baseMult * 10),
                    'comments' => rand(5, 45) + ($baseMult * 2),
                    'shares' => rand(4, 38) + ($baseMult * 2),
                    'views' => rand(800, 5200) + ($baseMult * 150),
                    'clicks' => rand(30, 210) + ($baseMult * 8),
                    'followers_count' => ($acc->metrics['followers'] ?? 10000) + ($baseMult * 18),
                ]);
            }
        }

        // 10. Create Hashtag & Caption Templates
        HashtagTemplate::firstOrCreate(['name' => 'Brand & Core Governance'], [
            'user_id' => $admin->id,
            'tags' => '#FmmediaIndia #IndiaNewsroom #DigitalIndia #BroadcastOps #GroundTruth',
            'group_name' => 'Newsroom',
        ]);

        HashtagTemplate::firstOrCreate(['name' => 'Field Reporting & Kashmiri Culture'], [
            'user_id' => $creator1->id,
            'tags' => '#SrinagarDispatch #FieldReport #IndiaStories #CraftAndHeritage #Fmmedia',
            'group_name' => 'Field Desk',
        ]);

        HashtagTemplate::firstOrCreate(['name' => 'Tech & Policy Explainers'], [
            'user_id' => $admin->id,
            'tags' => '#UPIExplainer #CleanEnergyIndia #TechPolicy #FmmediaOriginals',
            'group_name' => 'Explainers',
        ]);

        CaptionTemplate::firstOrCreate(['title' => 'Feature Announcement Framework'], [
            'user_id' => $admin->id,
            'title' => 'Feature Announcement Framework',
            'content' => "🚀 Big news for enterprise teams: Today we're unveiling [Feature Name].\n\n[Explain core problem solved in 2 sentences].\n\nKey highlights:\n• [Benefit 1]\n• [Benefit 2]\n• [Benefit 3]\n\nExplore how to get started via the link in our bio.",
            'category' => 'Product',
            'tags' => ['announcement', 'feature', 'product'],
        ]);

        CaptionTemplate::firstOrCreate(['title' => 'Weekly Thought Leadership Takeaway'], [
            'user_id' => $admin->id,
            'title' => 'Weekly Thought Leadership Takeaway',
            'content' => "A counter-intuitive truth about [Industry Topic]:\n\nMost teams think [Common Belief]. But after analyzing [Data Point/Experience], the real driver of sustained growth is [Insight].\n\nWhat is your team's approach to this? Let's discuss in the comments below.",
            'category' => 'Thought Leadership',
            'tags' => ['opinion', 'engagement', 'linkedin'],
        ]);

        // 11. Create System Settings (India defaults + Super Admin auto-approve option)
        $settings = [
            'app_name' => ['value' => 'Fmmedia', 'group' => 'general'],
            'company_name' => ['value' => 'Fmmedia Network India Pvt. Ltd.', 'group' => 'general'],
            'company_email' => ['value' => 'desk@fmmedia.in', 'group' => 'general'],
            'app_timezone' => ['value' => 'Asia/Kolkata', 'group' => 'general'],
            'date_format' => ['value' => 'd M Y', 'group' => 'general'],
            'time_format' => ['value' => 'h:i A', 'group' => 'general'],
            'default_language' => ['value' => 'en', 'group' => 'general'],
            'max_upload_size_mb' => ['value' => '100', 'group' => 'content'],
            'require_approval_all' => ['value' => '1', 'group' => 'content'],
            'require_approval_for_creators' => ['value' => '1', 'group' => 'content'],
            'auto_approve_creator_content' => ['value' => '0', 'group' => 'content'],
            'enable_audit_logging' => ['value' => '1', 'group' => 'system'],
            'auto_retry_failed_jobs' => ['value' => '1', 'group' => 'system'],
            'notify_on_submission' => ['value' => '1', 'group' => 'notifications'],
            'notify_on_approval' => ['value' => '1', 'group' => 'notifications'],
            'notify_on_failure' => ['value' => '1', 'group' => 'notifications'],
        ];

        foreach ($settings as $key => $data) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $data['value'], 'group' => $data['group'], 'is_encrypted' => false]
            );
        }

        // 12. Create Activity Logs
        ActivityLog::create([
            'user_id' => $superAdmin->id,
            'event' => 'system_bootstrapped',
            'description' => 'Irfan Manzoor initialized Fmmedia India newsroom platform configuration and role boundaries.',
            'subject_type' => User::class,
            'subject_id' => $superAdmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Internal Setup Engine',
            'created_at' => now()->subDays(5),
        ]);

        ActivityLog::create([
            'user_id' => $superAdmin->id,
            'event' => 'social_account_connected',
            'description' => 'Irfan Manzoor connected official brand accounts: Instagram (@fmmedia_in) and LinkedIn (Fmmedia Network India Pvt. Ltd.).',
            'subject_type' => SocialAccount::class,
            'subject_id' => $socialAccounts['instagram']->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'created_at' => now()->subDays(4),
        ]);

        ActivityLog::create([
            'user_id' => $creator1->id,
            'event' => 'content_submitted',
            'description' => 'Creator Towseef Dar submitted "Behind The Scenes: Field Dispatch from Dal Lake & Lal Chowk" for review.',
            'subject_type' => Content::class,
            'subject_id' => $postPending->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'created_at' => now()->subHours(5),
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'event' => 'content_published',
            'description' => 'Admin Zeeshan Khan published "Introducing Unified Enterprise Social Governance" across 3 channels.',
            'subject_type' => Content::class,
            'subject_id' => $postPublished->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'created_at' => now()->subDays(2),
        ]);

        // 13. Seed Public Integrated Media Showcase (Special Coverage, Videos & Reels, Informative Articles)
        $portfolioSeeds = [
            [
                'slug' => 'daily-news-flagship-briefing',
                'user_id' => $admin->id,
                'content_id' => $postPublished->id,
                'media_asset_id' => $assets[0]->id,
                'title' => 'Daily News Dispatch & Evening Policy Briefing',
                'client_name' => 'Daily News Desk',
                'discipline' => 'Digital Editorial',
                'summary' => 'Our daily multi-format briefing breaking down headline news, civic updates, and economic shifts with fact-checked summaries, video explainers, and quick social reels.',
                'deliverables' => 'Written news dispatch, 4m video brief, 5 vertical reels',
                'cover_url' => '/images/studio-hero.jpg',
                'metrics_highlight' => '1.4M cross-platform reach',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subDays(12),
            ],
            [
                'slug' => 'future-tech-original-docuseries',
                'user_id' => $creator1->id,
                'media_asset_id' => $assets[1]->id,
                'title' => 'How Everyday Tech Works — Original Video Series',
                'client_name' => 'Tech & Science Desk',
                'discipline' => 'Motion & Video',
                'summary' => 'An original four-part video series and visual explainer packet unpacking AI tools, clean energy infrastructure, and consumer privacy in plain English.',
                'deliverables' => '4 original episodes & bite-size visual explainers',
                'metrics_highlight' => '46% average completion',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subDays(8),
            ],
            [
                'slug' => 'field-photojournalism-special',
                'user_id' => $creator1->id,
                'media_asset_id' => $assets[2]->id,
                'title' => 'Voices on the Ground: Community Photojournalism',
                'client_name' => 'Field Reporting Unit',
                'discipline' => 'Photography',
                'summary' => 'On-the-ground documentary photography and audio interviews capturing local innovators, public transit workers, and neighborhood builders.',
                'deliverables' => '36 documentary plates & long-form field notes',
                'metrics_highlight' => 'Featured special report',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(5),
            ],
            [
                'slug' => 'citizen-guide-media-literacy',
                'user_id' => $admin->id,
                'media_asset_id' => $assets[3]->id,
                'title' => 'The Complete Digital & Media Literacy Handbook',
                'client_name' => 'Informative Guides Desk',
                'discipline' => 'Brand Campaign',
                'summary' => 'A practical public-interest resource combining readable step-by-step fact-checking guides with short-form educational reels for students and families.',
                'deliverables' => 'Interactive explainer hub & 18 short video tips',
                'metrics_highlight' => '3.2x reader saves',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(3),
            ],
        ];

        foreach ($portfolioSeeds as $proj) {
            PortfolioProject::firstOrCreate(['slug' => $proj['slug']], $proj);
        }

        $videoSeeds = [
            [
                'slug' => 'socialhub-studio-reel-2026',
                'user_id' => $creator2->id,
                'title' => 'Network Flagship Showreel — News, Originals & Explainers',
                'client_name' => 'Network Originals',
                'category_label' => 'Original Show',
                'description' => 'Selected news dispatches, original documentary interviews, and explainers produced inside our integrated media desk over the past year.',
                'video_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerBlazes.mp4',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1536240478700-b869070f9279?w=1200&auto=format&fit=crop&q=80',
                'duration' => '01:52',
                'status' => 'published',
                'is_featured' => true,
                'sort_order' => 1,
                'published_at' => now()->subDays(10),
            ],
            [
                'slug' => 'feature-sprint-60s-walkthrough',
                'user_id' => $creator2->id,
                'media_asset_id' => $assets[3]->id,
                'title' => '60-Second News Explainer: Reading Headlines Beyond the Spin',
                'client_name' => 'Daily News Desk',
                'category_label' => 'Explainer Reel',
                'description' => 'Fast 60-second vertical explainer showing three quick checks anyone can use to verify breaking viral claims online.',
                'video_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1557804506-669a67965ba0?w=1200&auto=format&fit=crop&q=80',
                'duration' => '00:58',
                'status' => 'published',
                'is_featured' => true,
                'sort_order' => 2,
                'published_at' => now()->subDays(6),
            ],
            [
                'slug' => 'behind-the-lens-color-grading',
                'user_id' => $admin->id,
                'title' => 'Long-Form Report: How Clean Energy Grids Power Modern Cities',
                'client_name' => 'Science & Civic Unit',
                'category_label' => 'Documentary',
                'description' => 'In-depth video report visiting solar storage stations and grid operators to explain how modern cities stay powered year-round.',
                'video_url' => 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4',
                'thumbnail_url' => 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=1200&auto=format&fit=crop&q=80',
                'duration' => '03:14',
                'status' => 'published',
                'is_featured' => true,
                'sort_order' => 3,
                'published_at' => now()->subDays(2),
            ],
        ];

        foreach ($videoSeeds as $vid) {
            VideoShowcase::firstOrCreate(['slug' => $vid['slug']], $vid);
        }

        $blogSeeds = [
            [
                'slug' => 'designing-calm-editorial-workflows-at-scale',
                'user_id' => $admin->id,
                'category_id' => $catThought->id,
                'media_asset_id' => $assets[2]->id,
                'format_label' => 'Field Report',
                'location_tag' => 'Srinagar, J&K',
                'layout_style' => 'magazine',
                'title' => 'How Integrated Newsrooms Verify Fast Stories Without Losing Depth',
                'subtitle' => 'Inside Zeeshan Khan and Towseef Dar’s newsroom workflow linking field dispatches with real-time verification across India.',
                'cover_caption' => 'Editorial review table at Fmmedia Srinagar & New Delhi desk.',
                'tags' => ['India Newsroom', 'Field Report', 'Fact Check', 'Srinagar'],
                'excerpt' => 'Inside our unified news desk process for double-checking facts, recording concise video explainers, and publishing accurately across platforms.',
                'body' => '<h2>Why Speed Needs Dual-Source Verification</h2><p>Audiences across India follow breaking developments live on social feeds before evening television even begins. Too often, outlets separate field reporters from digital video teams, leaving readers with fragmented context.</p><blockquote><p>Verification is not a delay—when structured inside one shared desk, it turns every headline into durable public trust.</p></blockquote><h2>One Connected Bureau: Field Notes to Multi-Format Publishing</h2><p>When correspondents in Srinagar, Mumbai, and New Delhi file directly into a unified newsroom pipeline, editors lock facts once and release verified print dispatches, 16:9 explainers, and 9:16 mobile reels simultaneously.</p><div class="editorial-callout"><strong>Newsroom Standard:</strong> Every civic figure and eyewitness quote is logged with timestamped attribution before distribution.</div>',
                'read_time_minutes' => 4,
                'views_count' => 1420,
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => true,
                'published_at' => now()->subDays(9),
            ],
            [
                'slug' => 'shooting-video-for-both-wide-cinema-and-vertical-feeds',
                'user_id' => $creator1->id,
                'category_id' => $catEdu->id,
                'media_asset_id' => $assets[0]->id,
                'format_label' => 'Explainer Guide',
                'location_tag' => 'Bengaluru & Delhi',
                'layout_style' => 'standard',
                'title' => 'How UPI & Public Digital Infrastructure Changed Everyday Payments in India',
                'subtitle' => 'A practical breakdown of instant QR rails, merchant adoption from Dal Lake houseboats to tech parks, and digital security.',
                'cover_caption' => 'Graphic explainer deck from Fmmedia Bengaluru tech unit.',
                'tags' => ['Digital India', 'UPI', 'Fintech', 'Explainers'],
                'excerpt' => 'How India’s interoperable payment rails process billions of instant transactions monthly—and what makes the architecture resilient.',
                'body' => '<h2>From Tea Stalls to Interoperable Rails</h2><p>Whether paying a shikara operator in Srinagar or settling invoices in Bengaluru, zero-fee peer-to-merchant QR codes flattened decades of card terminal barriers across tier-2 and tier-3 towns.</p><h2>Security Layers Every User Should Know</h2><ul><li>Device-bound SIM cryptographic verification on every registration</li><li>Two-factor UPI PIN isolation separate from banking logins</li><li>Instant transaction disputes and NPCI settlement tracking</li></ul><p>By framing policy through real citizen stories alongside crisp motion graphics, complex financial systems become understandable to everyone.</p>',
                'read_time_minutes' => 5,
                'views_count' => 2380,
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => false,
                'published_at' => now()->subDays(5),
            ],
            [
                'slug' => 'measuring-real-attention-without-vanity-metrics',
                'user_id' => $superAdmin->id,
                'category_id' => $catProduct->id,
                'media_asset_id' => $assets[1]->id,
                'format_label' => 'Opinion & Analysis',
                'location_tag' => 'New Delhi',
                'layout_style' => 'briefing',
                'title' => 'Why Readers Trust All-In-One Media Networks Over Clickbait Feeds',
                'subtitle' => 'Irfan Manzoor on building sustainable regional and national journalism free from sensational noise.',
                'cover_caption' => 'Audience retention analytics reviewed weekly at Fmmedia India.',
                'tags' => ['Media Ethics', 'India', 'Readership', 'Original Shows'],
                'excerpt' => 'Why consistent reporting, original shows, and honest educational guides build long-term community trust across every network.',
                'body' => '<h2>Beyond Empty Clicks</h2><p>Sensational headlines spike traffic for twenty minutes and erode credibility for years. Sustainable media networks win by pairing honest local reporting with deeply researched explainers readers bookmark and share.</p><blockquote><p>Attention earned through clarity always outlasts attention bought with outrage.</p></blockquote><h3>Measuring What Actually Helps Citizens</h3><p>Across Fmmedia articles, YouTube documentaries, and Instagram reels, our editors track full read completions and save rates rather than hollow impression inflation.</p>',
                'read_time_minutes' => 3,
                'views_count' => 980,
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => false,
                'published_at' => now()->subDays(1),
            ],
            [
                'slug' => 'clean-energy-solar-corridors-ladakh-rajasthan',
                'user_id' => $creator3->id,
                'category_id' => $catEdu->id,
                'media_asset_id' => $assets[1]->id,
                'format_label' => 'News Dispatch',
                'location_tag' => 'Leh & Jaipur',
                'layout_style' => 'standard',
                'title' => 'High-Altitude Clean Power: Inside India’s New Solar & Storage Grids',
                'subtitle' => 'Field notes on battery microgrids powering winter towns and desert utility corridors.',
                'cover_caption' => 'Grid storage telemetry studied across northern corridors.',
                'tags' => ['Clean Energy', 'Ladakh', 'Infrastructure', 'Climate'],
                'excerpt' => 'Engineers across Leh and Rajasthan are pairing high-irradiance solar parks with grid-scale batteries to stabilize evening peak demand.',
                'body' => '<h2>Generating Power at 11,500 Feet</h2><p>Crisp mountain air and uninterrupted sunlight give Ladakh among the highest solar yields in Asia. New storage banks ensure villages stay heated after sunset without diesel generators.</p><div class="editorial-callout"><strong>Key Metric:</strong> Battery energy storage systems cut evening voltage drops while reducing diesel logistics across mountain passes.</div>',
                'read_time_minutes' => 4,
                'views_count' => 1150,
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
                'published_at' => now()->subHours(18),
            ],
        ];

        foreach ($blogSeeds as $blog) {
            BlogPost::updateOrCreate(['slug' => $blog['slug']], $blog);
        }
    }
}
