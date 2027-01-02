<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Campaign;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\MediaAsset;
use App\Models\PortfolioProject;
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\User;
use App\Models\VideoShowcase;
use App\Services\SiteContentManager;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $site = SiteContentManager::all();
        $appName = $site['app_name'];
        $companyName = $site['company_name'];
        $companyEmail = $site['company_email'];

        $portfolioProjects = PortfolioProject::published()
            ->with(['mediaAsset', 'content.media', 'author'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->take(4)
            ->get();

        $videos = VideoShowcase::published()
            ->with(['mediaAsset', 'thumbnailAsset', 'producer'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('published_at')
            ->take(4)
            ->get();

        $blogs = BlogPost::published()
            ->with(['author', 'category', 'mediaAsset'])
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        $socialFeed = Content::where('status', 'published')
            ->with(['media', 'category'])
            ->orderByDesc('published_at')
            ->take(4)
            ->get();

        // Use only images explicitly tied to published showcase items (never expose private draft library uploads)
        $studioAssets = $portfolioProjects
            ->pluck('mediaAsset')
            ->filter(fn ($m) => $m && $m->purged_at === null && $m->is_image)
            ->values();

        if (filled($site['site_brands_custom_list'] ?? '')) {
            $brandClients = collect(explode(',', $site['site_brands_custom_list']))
                ->map(fn ($name) => trim($name))
                ->filter()
                ->values();
        } else {
            $brandClients = PortfolioProject::published()
                ->pluck('client_name')
                ->merge(VideoShowcase::published()->pluck('client_name'))
                ->filter(fn ($name) => filled($name))
                ->unique()
                ->values();
        }

        $activePlatforms = SocialPlatform::where('is_active', true)->orderBy('id')->get();
        $teamMembers = User::where('status', 'active')
            ->orderBy('id')
            ->take(6)
            ->get();

        $stats = [
            'projects' => PortfolioProject::published()->count(),
            'videos' => VideoShowcase::published()->count(),
            'campaigns' => Campaign::count(),
            'channels' => SocialAccount::where('connection_status', 'connected')->count(),
            'articles' => BlogPost::published()->count(),
        ];

        return view('public.home', compact(
            'site',
            'appName',
            'companyName',
            'companyEmail',
            'portfolioProjects',
            'videos',
            'blogs',
            'socialFeed',
            'studioAssets',
            'brandClients',
            'activePlatforms',
            'teamMembers',
            'stats'
        ));
    }

    public function work(Request $request): View
    {
        $site = SiteContentManager::all();
        $query = PortfolioProject::published()->with(['mediaAsset', 'content.media', 'author']);

        if ($discipline = $request->string('discipline')->trim()->value()) {
            $query->where('discipline', $discipline);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                  ->orWhere('client_name', 'like', "%{$escaped}%")
                  ->orWhere('summary', 'like', "%{$escaped}%");
            });
        }

        $projects = $query->orderByDesc('is_featured')->orderByDesc('published_at')->paginate(12)->withQueryString();
        $disciplines = PortfolioProject::published()->distinct()->pluck('discipline')->filter()->values();

        return view('public.work', compact('site', 'projects', 'disciplines'));
    }

    public function videos(Request $request): View
    {
        $site = SiteContentManager::all();
        $query = VideoShowcase::published()->with(['mediaAsset', 'thumbnailAsset', 'producer']);

        if ($category = $request->string('category')->trim()->value()) {
            $query->where('category_label', $category);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                  ->orWhere('client_name', 'like', "%{$escaped}%")
                  ->orWhere('description', 'like', "%{$escaped}%");
            });
        }

        $videos = $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at')->paginate(12)->withQueryString();
        $categories = VideoShowcase::published()->distinct()->pluck('category_label')->filter()->values();

        return view('public.videos', compact('site', 'videos', 'categories'));
    }

    public function blogIndex(Request $request): View
    {
        $site = SiteContentManager::all();
        $query = BlogPost::published()->with(['author', 'category', 'mediaAsset', 'videoAsset']);

        if ($categorySlug = $request->string('category')->trim()->value()) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($format = $request->string('format')->trim()->value()) {
            $query->where('format_label', $format);
        }

        if ($tag = $request->string('tag')->trim()->value()) {
            $query->whereJsonContains('tags', $tag);
        }

        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                  ->orWhere('subtitle', 'like', "%{$escaped}%")
                  ->orWhere('excerpt', 'like', "%{$escaped}%")
                  ->orWhere('body', 'like', "%{$escaped}%")
                  ->orWhere('location_tag', 'like', "%{$escaped}%");
            });
        }

        match ($request->string('sort', 'latest')->trim()->value()) {
            'popular' => $query->orderByDesc('views_count')->orderByDesc('published_at')->orderByDesc('id'),
            'quick' => $query->orderBy('read_time_minutes')->orderByDesc('published_at')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('created_at')->orderByDesc('id'),
        };

        $perPage = (int) ($site['blog_posts_per_page'] ?? 9);
        if (!in_array($perPage, [6, 9, 12, 15], true)) {
            $perPage = 9;
        }

        $posts = $query->paginate($perPage)->withQueryString();
        $categories = ContentCategory::orderBy('name')->get();
        $formats = BlogPost::published()->distinct()->pluck('format_label')->filter()->values();
        $breakingPosts = BlogPost::published()
            ->where('is_breaking', true)
            ->orderByDesc('published_at')
            ->take(5)
            ->get(['id', 'title', 'slug', 'location_tag', 'published_at']);
        $trendingPosts = BlogPost::published()
            ->with(['category'])
            ->orderByDesc('views_count')
            ->orderByDesc('published_at')
            ->take(4)
            ->get();
        $popularTags = BlogPost::published()
            ->pluck('tags')
            ->flatten()
            ->filter(fn ($t) => is_string($t) && trim($t) !== '')
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take(10)
            ->values();

        return view('public.blog.index', compact(
            'site',
            'posts',
            'categories',
            'formats',
            'breakingPosts',
            'trendingPosts',
            'popularTags'
        ));
    }

    public function blogShow(string $slug): View
    {
        $site = SiteContentManager::all();
        $post = BlogPost::published()
            ->with(['author', 'category', 'mediaAsset', 'videoAsset'])
            ->where('slug', $slug)
            ->firstOrFail();

        $viewKey = 'viewed_blog_' . $post->id;
        if (!session()->has($viewKey)) {
            $post->increment('views_count');
            session()->put($viewKey, true);
            $post->refresh();
        }

        $galleryAssets = $post->galleryAssets();

        $relatedPosts = BlogPost::published()
            ->with(['author', 'category', 'mediaAsset'])
            ->where('id', '!=', $post->id)
            ->when($post->category_id, fn ($q) => $q->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$post->category_id]))
            ->orderByDesc('published_at')
            ->take(3)
            ->get();

        $isPreview = false;

        return view('public.blog.show', compact('site', 'post', 'relatedPosts', 'galleryAssets', 'isPreview'));
    }

    public function privacy(): View
    {
        return $this->renderLegalPage('privacy');
    }

    public function terms(): View
    {
        return $this->renderLegalPage('terms');
    }

    private function renderLegalPage(string $type): View
    {
        $site = SiteContentManager::all();
        $doc = SiteContentManager::buildLegalDocument($type, $site);

        if (!$doc['enabled']) {
            abort(404);
        }

        $otherType = $type === 'terms' ? 'privacy' : 'terms';
        $otherDoc = SiteContentManager::buildLegalDocument($otherType, $site);

        return view('public.legal', compact('site', 'doc', 'otherDoc'));
    }
}
