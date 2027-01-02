<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BlogPost;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\MediaAsset;
use App\Models\PortfolioProject;
use App\Models\SystemSetting;
use App\Models\VideoShowcase;
use App\Services\SiteContentManager;
use App\Services\Social\MediaManager;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShowcaseManagementController extends Controller
{
    public const VIDEO_FORMATS = [
        'Original Show',
        'News Dispatch',
        'Explainer Reel',
        'Special Report',
        'Brand Film',
        'Commercial',
        'Documentary',
        'Product Launch',
        'Social Reel',
        'Reel (9:16)',
    ];

    protected MediaManager $mediaManager;

    public function __construct(MediaManager $mediaManager)
    {
        $this->mediaManager = $mediaManager;
    }

    private function canPublishOrFeature(): bool
    {
        $user = auth()->user();
        $overrides = is_array($user->permission_overrides) ? $user->permission_overrides : [];
        if (! $user->hasRole('Super Admin') && array_key_exists('blog_editor.feature', $overrides)) {
            return (bool) $overrides['blog_editor.feature'];
        }

        return $user->hasAnyRole(['Super Admin', 'Admin']);
    }

    private function canAutoPublish(): bool
    {
        $user = auth()->user();
        $overrides = is_array($user->permission_overrides) ? $user->permission_overrides : [];
        if (! $user->hasRole('Super Admin') && array_key_exists('blog_editor.publish', $overrides)) {
            return (bool) $overrides['blog_editor.publish'];
        }

        return $user->hasAnyRole(['Super Admin', 'Admin']) || SystemSetting::isAutoApproveEnabled();
    }

    private function maxUploadKb(): int
    {
        return max(5, (int) SystemSetting::get('max_upload_size_mb', 100)) * 1024;
    }

    private function authorizeEditOrDelete(?int $ownerId, bool $forDelete = false): void
    {
        $user = auth()->user();
        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return;
        }
        if ($forDelete) {
            abort(403, 'Only Admins or Super Admins can remove showcase entries.');
        }
        if ((int) $ownerId !== (int) $user->id) {
            abort(403, 'Creators can only edit entries they authored.');
        }
    }

    private function uniqueSlug(string $modelClass, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'item';
        $slug = $base;
        $counter = 2;

        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);
        $baseQuery = $usesSoftDeletes ? $modelClass::withTrashed() : $modelClass::query();

        while (
            (clone $baseQuery)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    // =========================================================================
    // PORTFOLIO PROJECTS CMS
    // =========================================================================

    public function portfolioIndex(Request $request): View
    {
        $user = auth()->user();
        $query = PortfolioProject::with(['author', 'mediaAsset', 'content'])->latest();

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }
        if ($discipline = $request->string('discipline')->trim()->value()) {
            $query->where('discipline', $discipline);
        }
        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('client_name', 'like', "%{$escaped}%");
            });
        }

        $projects = $query->paginate(12)->withQueryString();
        $mediaAssets = MediaAsset::whereNull('purged_at')->latest()->take(30)->get();
        $publishedContents = Content::where('status', 'published')->latest()->take(20)->get();

        return view('manage.portfolio', compact('projects', 'mediaAssets', 'publishedContents'));
    }

    public function storePortfolio(Request $request): RedirectResponse
    {
        $maxKb = $this->maxUploadKb();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'client_name' => ['nullable', 'string', 'max:120'],
            'discipline' => ['required', 'in:Brand Campaign,Motion & Video,Digital Editorial,Photography'],
            'summary' => ['required', 'string', 'max:2000'],
            'deliverables' => ['nullable', 'string', 'max:255'],
            'metrics_highlight' => ['nullable', 'string', 'max:120'],
            'media_asset_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'content_id' => ['nullable', 'integer', 'exists:contents,id'],
            'cover_url' => ['nullable', 'url:http,https', 'max:500'],
            'cover_file' => ['nullable', 'file', 'extensions:'.MediaLibraryController::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['content_id'])) {
            $linkedContent = Content::find($validated['content_id']);
            if ($linkedContent && ! auth()->user()->hasAnyRole(['Super Admin', 'Admin']) && $linkedContent->status !== 'published' && (int) $linkedContent->user_id !== (int) auth()->id()) {
                abort(403, 'You cannot link another user\'s unpublished social post.');
            }
        }

        $mediaAssetId = $validated['media_asset_id'] ?? null;
        $coverUrl = $validated['cover_url'] ?? null;
        if ($request->hasFile('cover_file')) {
            Gate::authorize('create', MediaAsset::class);
            try {
                $uploaded = $this->mediaManager->storeAsset($request->file('cover_file'), null, auth()->id());
                $mediaAssetId = $uploaded->id;
                $coverUrl = null;
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['cover_file' => $e->getMessage()]);
            }
        }

        $canPublish = $this->canAutoPublish();
        $canFeature = $this->canPublishOrFeature();
        $status = $canPublish ? $validated['status'] : 'draft';
        $isFeatured = $canFeature && $request->boolean('is_featured');

        $project = PortfolioProject::create([
            'user_id' => auth()->id(),
            'title' => trim($validated['title']),
            'slug' => $this->uniqueSlug(PortfolioProject::class, $validated['title']),
            'client_name' => $validated['client_name'] ?? null,
            'discipline' => $validated['discipline'],
            'summary' => trim($validated['summary']),
            'deliverables' => $validated['deliverables'] ?? null,
            'metrics_highlight' => $validated['metrics_highlight'] ?? null,
            'media_asset_id' => $mediaAssetId,
            'content_id' => $validated['content_id'] ?? null,
            'cover_url' => $coverUrl,
            'status' => $status,
            'is_featured' => $isFeatured,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'portfolio_created',
            'description' => "Created portfolio project '{$project->title}' ({$status}).",
            'subject_type' => PortfolioProject::class,
            'subject_id' => $project->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Portfolio project '{$project->title}' saved as {$status}.");
    }

    public function updatePortfolio(Request $request, PortfolioProject $project): RedirectResponse
    {
        $this->authorizeEditOrDelete($project->user_id);
        $maxKb = $this->maxUploadKb();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'client_name' => ['nullable', 'string', 'max:120'],
            'discipline' => ['required', 'in:Brand Campaign,Motion & Video,Digital Editorial,Photography'],
            'summary' => ['required', 'string', 'max:2000'],
            'deliverables' => ['nullable', 'string', 'max:255'],
            'metrics_highlight' => ['nullable', 'string', 'max:120'],
            'media_asset_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'content_id' => ['nullable', 'integer', 'exists:contents,id'],
            'cover_url' => ['nullable', 'url:http,https', 'max:500'],
            'cover_file' => ['nullable', 'file', 'extensions:'.MediaLibraryController::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['content_id'])) {
            $linkedContent = Content::find($validated['content_id']);
            if ($linkedContent && ! auth()->user()->hasAnyRole(['Super Admin', 'Admin']) && $linkedContent->status !== 'published' && (int) $linkedContent->user_id !== (int) auth()->id()) {
                abort(403, 'You cannot link another user\'s unpublished social post.');
            }
        }

        $mediaAssetId = array_key_exists('media_asset_id', $validated)
            ? $validated['media_asset_id']
            : $project->media_asset_id;
        $coverUrl = array_key_exists('cover_url', $validated)
            ? $validated['cover_url']
            : $project->cover_url;

        if ($request->hasFile('cover_file')) {
            Gate::authorize('create', MediaAsset::class);
            try {
                $uploaded = $this->mediaManager->storeAsset($request->file('cover_file'), null, auth()->id());
                $mediaAssetId = $uploaded->id;
                $coverUrl = null;
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['cover_file' => $e->getMessage()]);
            }
        } elseif ($mediaAssetId && (int) $mediaAssetId !== (int) $project->media_asset_id && $coverUrl === $project->cover_url) {
            $coverUrl = null;
        }

        $canPublish = $this->canAutoPublish();
        $canFeature = $this->canPublishOrFeature();
        $status = $canPublish ? $validated['status'] : 'draft';
        $isFeatured = $canFeature ? $request->boolean('is_featured') : $project->is_featured;

        $project->update([
            'title' => trim($validated['title']),
            'client_name' => $validated['client_name'] ?? null,
            'discipline' => $validated['discipline'],
            'summary' => trim($validated['summary']),
            'deliverables' => $validated['deliverables'] ?? null,
            'metrics_highlight' => $validated['metrics_highlight'] ?? null,
            'media_asset_id' => $mediaAssetId,
            'content_id' => array_key_exists('content_id', $validated) ? $validated['content_id'] : $project->content_id,
            'cover_url' => $coverUrl,
            'status' => $status,
            'is_featured' => $isFeatured,
            'published_at' => $status === 'published' ? ($project->published_at ?? now()) : null,
        ]);

        return back()->with('success', "Portfolio project '{$project->title}' updated.");
    }

    public function destroyPortfolio(PortfolioProject $project): RedirectResponse
    {
        $this->authorizeEditOrDelete($project->user_id, forDelete: true);
        $title = $project->title;
        $project->delete();

        return back()->with('success', "Portfolio project '{$title}' deleted.");
    }

    public function bulkPortfolioAction(Request $request): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Bulk portfolio actions are restricted to Admins and Super Admins.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,feature,unfeature,delete'],
            'project_ids' => ['required', 'array', 'min:1'],
            'project_ids.*' => ['integer', 'exists:portfolio_projects,id'],
        ]);

        $projects = PortfolioProject::whereIn('id', $validated['project_ids'])->get();
        $count = $projects->count();

        foreach ($projects as $project) {
            match ($validated['action']) {
                'publish' => $project->update(['status' => 'published', 'published_at' => $project->published_at ?? now()]),
                'draft' => $project->update(['status' => 'draft', 'published_at' => null]),
                'feature' => $project->update(['is_featured' => true]),
                'unfeature' => $project->update(['is_featured' => false]),
                'delete' => $project->delete(),
            };
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'portfolio_bulk_action',
            'description' => "Applied bulk portfolio action '{$validated['action']}' to {$count} case study item(s).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Applied bulk action ({$validated['action']}) to {$count} portfolio item(s).");
    }

    // =========================================================================
    // VIDEO & REEL SHOWCASES CMS
    // =========================================================================

    public function videosIndex(Request $request): View
    {
        $user = auth()->user();
        $query = VideoShowcase::with(['producer', 'mediaAsset', 'thumbnailAsset'])->latest();

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }
        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('client_name', 'like', "%{$escaped}%");
            });
        }

        $videos = $query->paginate(12)->withQueryString();
        $videoAssets = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'video/%')->latest()->take(30)->get();
        $imageAssets = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'image/%')->latest()->take(30)->get();
        $videoFormats = self::VIDEO_FORMATS;

        return view('manage.videos', compact('videos', 'videoAssets', 'imageAssets', 'videoFormats'));
    }

    private function validateVideoPayload(Request $request): array
    {
        $maxKb = $this->maxUploadKb();

        return $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'client_name' => ['nullable', 'string', 'max:120'],
            'category_label' => ['required', 'in:'.implode(',', self::VIDEO_FORMATS)],
            'description' => ['nullable', 'string', 'max:2000'],
            'duration' => ['nullable', 'string', 'max:20'],
            'media_asset_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'thumbnail_asset_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'thumbnail_url' => ['nullable', 'url:http,https', 'max:500'],
            'video_file' => ['nullable', 'file', 'extensions:mp4,mov,webm,m4v,ogg,ogv', "max:{$maxKb}"],
            'thumbnail_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
    }

    private function storeUploadedVideoAsset(Request $request, string $categoryLabel): ?MediaAsset
    {
        if (! $request->hasFile('video_file')) {
            return null;
        }
        Gate::authorize('create', MediaAsset::class);
        $isReelFormat = str_contains(strtolower($categoryLabel), 'reel');

        return $this->mediaManager->storeAsset(
            $request->file('video_file'),
            null,
            auth()->id(),
            ['asset_kind' => $isReelFormat ? 'reel' : 'video', 'tags' => $isReelFormat ? ['reel'] : ['video']]
        );
    }

    public function storeVideo(Request $request): RedirectResponse
    {
        $validated = $this->validateVideoPayload($request);

        if (! $request->hasFile('video_file') && empty($validated['media_asset_id']) && empty($validated['video_url'])) {
            return back()->withInput()->withErrors([
                'video_file' => 'Upload a video/reel from your system, pick one from Media Library, or enter a video URL.',
            ]);
        }

        $mediaAssetId = $validated['media_asset_id'] ?? null;
        $videoUrl = $validated['video_url'] ?? null;
        $thumbAssetId = $validated['thumbnail_asset_id'] ?? null;
        $thumbnailUrl = $validated['thumbnail_url'] ?? null;

        try {
            if ($uploadedVideo = $this->storeUploadedVideoAsset($request, $validated['category_label'])) {
                $mediaAssetId = $uploadedVideo->id;
                $videoUrl = null;
            }

            if ($request->hasFile('thumbnail_file')) {
                Gate::authorize('create', MediaAsset::class);
                $uploadedThumb = $this->mediaManager->storeAsset($request->file('thumbnail_file'), null, auth()->id());
                $thumbAssetId = $uploadedThumb->id;
                $thumbnailUrl = null;
            }
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['video_file' => $e->getMessage()]);
        }

        $canPublish = $this->canAutoPublish();
        $canFeature = $this->canPublishOrFeature();
        $status = $canPublish ? $validated['status'] : 'draft';
        $isFeatured = $canFeature && $request->boolean('is_featured');

        $video = VideoShowcase::create([
            'user_id' => auth()->id(),
            'title' => trim($validated['title']),
            'slug' => $this->uniqueSlug(VideoShowcase::class, $validated['title']),
            'client_name' => $validated['client_name'] ?? null,
            'category_label' => $validated['category_label'],
            'description' => $validated['description'] ?? null,
            'duration' => $validated['duration'] ?? null,
            'media_asset_id' => $mediaAssetId,
            'thumbnail_asset_id' => $thumbAssetId,
            'video_url' => $videoUrl,
            'thumbnail_url' => $thumbnailUrl,
            'status' => $status,
            'is_featured' => $isFeatured,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'video_showcase_created',
            'description' => "Added video/reel '{$video->title}' ({$status}).",
            'subject_type' => VideoShowcase::class,
            'subject_id' => $video->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Video '{$video->title}' saved as {$status}.");
    }

    public function updateVideo(Request $request, VideoShowcase $video): RedirectResponse
    {
        $this->authorizeEditOrDelete($video->user_id);
        $validated = $this->validateVideoPayload($request);

        $mediaAssetId = array_key_exists('media_asset_id', $validated)
            ? ($validated['media_asset_id'] ?: null)
            : $video->media_asset_id;
        $videoUrl = array_key_exists('video_url', $validated)
            ? ($validated['video_url'] ?: null)
            : $video->video_url;

        try {
            if ($uploadedVideo = $this->storeUploadedVideoAsset($request, $validated['category_label'])) {
                $mediaAssetId = $uploadedVideo->id;
                $videoUrl = null;
            } elseif ($mediaAssetId && (int) $mediaAssetId !== (int) $video->media_asset_id && $videoUrl === $video->video_url) {
                $videoUrl = null;
            }

            if (! $mediaAssetId && empty($videoUrl)) {
                return back()->withInput()->withErrors([
                    'video_file' => 'Upload a video/reel from your system, pick one from Media Library, or enter a video URL.',
                ]);
            }

            $thumbAssetId = array_key_exists('thumbnail_asset_id', $validated)
                ? ($validated['thumbnail_asset_id'] ?: null)
                : $video->thumbnail_asset_id;
            $thumbnailUrl = array_key_exists('thumbnail_url', $validated)
                ? ($validated['thumbnail_url'] ?: null)
                : $video->thumbnail_url;

            if ($request->hasFile('thumbnail_file')) {
                Gate::authorize('create', MediaAsset::class);
                $uploadedThumb = $this->mediaManager->storeAsset($request->file('thumbnail_file'), null, auth()->id());
                $thumbAssetId = $uploadedThumb->id;
                $thumbnailUrl = null;
            } elseif ($thumbAssetId && (int) $thumbAssetId !== (int) $video->thumbnail_asset_id && $thumbnailUrl === $video->thumbnail_url) {
                $thumbnailUrl = null;
            }
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['video_file' => $e->getMessage()]);
        }

        $canPublish = $this->canAutoPublish();
        $canFeature = $this->canPublishOrFeature();
        $status = $canPublish ? $validated['status'] : 'draft';
        $isFeatured = $canFeature ? $request->boolean('is_featured') : $video->is_featured;

        $video->update([
            'title' => trim($validated['title']),
            'client_name' => $validated['client_name'] ?? null,
            'category_label' => $validated['category_label'],
            'description' => $validated['description'] ?? null,
            'duration' => $validated['duration'] ?? null,
            'media_asset_id' => $mediaAssetId,
            'thumbnail_asset_id' => $thumbAssetId,
            'video_url' => $videoUrl,
            'thumbnail_url' => $thumbnailUrl,
            'status' => $status,
            'is_featured' => $isFeatured,
            'published_at' => $status === 'published' ? ($video->published_at ?? now()) : null,
        ]);

        return back()->with('success', "Video '{$video->title}' updated.");
    }

    public function destroyVideo(VideoShowcase $video): RedirectResponse
    {
        $this->authorizeEditOrDelete($video->user_id, forDelete: true);
        $title = $video->title;
        $video->delete();

        return back()->with('success', "Video '{$title}' deleted.");
    }

    public function bulkVideoAction(Request $request): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Bulk video catalog actions are restricted to Admins and Super Admins.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,feature,unfeature,delete'],
            'video_ids' => ['required', 'array', 'min:1'],
            'video_ids.*' => ['integer', 'exists:video_showcases,id'],
        ]);

        $videos = VideoShowcase::whereIn('id', $validated['video_ids'])->get();
        $count = $videos->count();

        foreach ($videos as $video) {
            match ($validated['action']) {
                'publish' => $video->update(['status' => 'published', 'published_at' => $video->published_at ?? now()]),
                'draft' => $video->update(['status' => 'draft', 'published_at' => null]),
                'feature' => $video->update(['is_featured' => true]),
                'unfeature' => $video->update(['is_featured' => false]),
                'delete' => $video->delete(),
            };
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'video_bulk_action',
            'description' => "Applied bulk video action '{$validated['action']}' to {$count} production(s).",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "Applied bulk action ({$validated['action']}) to {$count} video(s).");
    }

    // =========================================================================
    // BLOGS & EDITORIAL JOURNAL CMS
    // =========================================================================

    public function blogsIndex(Request $request): View
    {
        $user = auth()->user();
        $baseQuery = BlogPost::query();
        if ($user->hasRole('Creator')) {
            $baseQuery->where('user_id', $user->id);
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->where('status', 'published')->count(),
            'drafts' => (clone $baseQuery)->where('status', 'draft')->count(),
            'featured' => (clone $baseQuery)->where('is_featured', true)->count(),
            'breaking' => (clone $baseQuery)->where('is_breaking', true)->count(),
            'total_views' => (int) (clone $baseQuery)->sum('views_count'),
        ];

        $query = BlogPost::with(['author', 'category', 'mediaAsset', 'videoAsset']);

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->where('user_id', $user->id);
        }
        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', (int) $categoryId);
        }
        if ($format = $request->string('format')->trim()->value()) {
            $query->where('format_label', $format);
        }
        if ($flag = $request->string('flag')->trim()->value()) {
            if ($flag === 'featured') {
                $query->where('is_featured', true);
            } elseif ($flag === 'breaking') {
                $query->where('is_breaking', true);
            }
        }
        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('subtitle', 'like', "%{$escaped}%")
                    ->orWhere('excerpt', 'like', "%{$escaped}%")
                    ->orWhere('location_tag', 'like', "%{$escaped}%")
                    ->orWhere('tags', 'like', "%{$escaped}%");
            });
        }

        match ($request->string('sort', 'latest')->trim()->value()) {
            'popular' => $query->orderByDesc('views_count')->orderByDesc('published_at')->orderByDesc('id'),
            'oldest' => $query->oldest()->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $blogs = $query->paginate(12)->withQueryString();
        $categories = ContentCategory::orderBy('name')->get();
        $formats = BlogPost::FORMAT_LABELS;
        $site = SiteContentManager::all();

        return view('manage.blogs.index', compact('blogs', 'categories', 'formats', 'site', 'stats'));
    }

    private function blogEditorFormDependencies(?BlogPost $blog = null): array
    {
        $editorOptions = \App\Support\AccessControl::blogEditorOptions(auth()->user());
        $canPublish = $this->canAutoPublish();
        $canFeature = $this->canPublishOrFeature();
        $editorOptions['publish'] = $canPublish;
        $editorOptions['feature'] = $canFeature;

        return [
            'blog' => $blog,
            'categories' => ContentCategory::orderBy('name')->get(),
            'mediaAssets' => MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'image/%')->latest()->take(48)->get(),
            'videoAssets' => MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'video/%')->latest()->take(36)->get(),
            'formats' => BlogPost::FORMAT_LABELS,
            'layouts' => BlogPost::LAYOUT_STYLES,
            'sectionTypes' => BlogPost::SECTION_TYPES,
            'headerAligns' => BlogPost::HEADER_ALIGNS,
            'canvasWidths' => BlogPost::CANVAS_WIDTHS,
            'canPublish' => $canPublish,
            'canFeature' => $canFeature,
            'editorOptions' => $editorOptions,
            'autoApproveEnabled' => SystemSetting::isAutoApproveEnabled(),
            'maxUploadSizeMb' => max(5, (int) SystemSetting::get('max_upload_size_mb', 100)),
        ];
    }

    public function createBlog(): View
    {
        return view('manage.blogs.form', $this->blogEditorFormDependencies(null));
    }

    public function editBlog(BlogPost $blog): View
    {
        $this->authorizeEditOrDelete($blog->user_id);

        return view('manage.blogs.form', $this->blogEditorFormDependencies($blog));
    }

    private function resolveBlogAttributesFromRequest(Request $request, ?BlogPost $existing = null): array
    {
        $maxKb = $this->maxUploadKb();

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'category_id' => ['nullable', 'integer', 'exists:content_categories,id'],
            'format_label' => ['nullable', 'in:'.implode(',', BlogPost::FORMAT_LABELS)],
            'location_tag' => ['nullable', 'string', 'max:120'],
            'layout_style' => ['nullable', 'in:'.implode(',', array_keys(BlogPost::LAYOUT_STYLES))],
            'accent_color' => ['nullable', 'regex:/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/'],
            'media_asset_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'cover_image_url' => ['nullable', 'url:http,https', 'max:500'],
            'cover_caption' => ['nullable', 'string', 'max:300'],
            'cover_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'video_asset_id' => ['nullable', 'integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'video_url' => ['nullable', 'url:http,https', 'max:500'],
            'video_file' => ['nullable', 'file', 'extensions:mp4,mov,webm,m4v,ogg,ogv', "max:{$maxKb}"],
            'gallery_media_ids' => ['nullable', 'array'],
            'gallery_media_ids.*' => ['integer', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'gallery_files' => ['nullable', 'array', 'max:10'],
            'gallery_files.*' => ['file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'tags_input' => ['nullable', 'string', 'max:400'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['nullable', 'string'],
            'content_sections_json' => ['nullable', 'string', 'max:250000'],
            'article_settings' => ['nullable', 'array'],
            'read_time_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_breaking' => ['nullable', 'boolean'],
            'show_toc' => ['nullable', 'boolean'],
            'show_author_box' => ['nullable', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:400'],
        ]);

        if ($request->hasFile('cover_file') || $request->hasFile('video_file') || $request->hasFile('gallery_files')) {
            Gate::authorize('create', MediaAsset::class);
        }

        // Cover image resolution
        $mediaAssetId = array_key_exists('media_asset_id', $validated)
            ? ($validated['media_asset_id'] ?: null)
            : $existing?->media_asset_id;
        $coverUrl = array_key_exists('cover_image_url', $validated)
            ? ($validated['cover_image_url'] ?: null)
            : $existing?->cover_image_url;

        if ($request->hasFile('cover_file')) {
            $uploaded = $this->mediaManager->storeAsset($request->file('cover_file'), null, auth()->id(), ['tags' => ['blog-cover']]);
            $mediaAssetId = $uploaded->id;
            $coverUrl = null;
        } elseif ($mediaAssetId && $existing && (int) $mediaAssetId !== (int) $existing->media_asset_id && $coverUrl === $existing->cover_image_url) {
            $coverUrl = null;
        }

        // Companion video resolution
        $videoAssetId = array_key_exists('video_asset_id', $validated)
            ? ($validated['video_asset_id'] ?: null)
            : $existing?->video_asset_id;
        $videoUrl = array_key_exists('video_url', $validated)
            ? ($validated['video_url'] ?: null)
            : $existing?->video_url;

        if ($request->hasFile('video_file')) {
            $uploadedVid = $this->mediaManager->storeAsset($request->file('video_file'), null, auth()->id(), ['asset_kind' => 'video', 'tags' => ['blog-video']]);
            $videoAssetId = $uploadedVid->id;
            $videoUrl = null;
        } elseif ($videoAssetId && $existing && (int) $videoAssetId !== (int) $existing->video_asset_id && $videoUrl === $existing->video_url) {
            $videoUrl = null;
        }

        // Multi-photo story gallery
        $galleryIds = collect($validated['gallery_media_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();

        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $file) {
                $uploadedGal = $this->mediaManager->storeAsset($file, null, auth()->id(), ['tags' => ['blog-gallery']]);
                $galleryIds->push($uploadedGal->id);
            }
        }
        $galleryIds = $galleryIds->unique()->values()->all();

        // Tags parsing
        $tags = collect(preg_split('/[,\n]+/', (string) ($validated['tags_input'] ?? '')) ?: [])
            ->map(fn ($tag) => ltrim(trim($tag), '#'))
            ->filter()
            ->unique(fn ($t) => strtolower($t))
            ->take(12)
            ->values()
            ->all();

        $sections = $request->has('content_sections_json')
            ? BlogPost::sanitizeSections($validated['content_sections_json'] ?? '[]')
            : ($existing?->content_sections ?? []);

        $sanitizedBody = BlogPost::sanitizeRichBody($validated['body'] ?? '');
        $plainBody = trim(strip_tags($sanitizedBody));
        $sectionWords = BlogPost::countSectionWords($sections);
        $hasMediaInBody = preg_match('/<(img|video)\b/i', $sanitizedBody) === 1;
        if (mb_strlen($plainBody) < 20 && $sectionWords < 10 && ! $hasMediaInBody) {
            throw ValidationException::withMessages([
                'body' => 'Please write at least 20 characters in the article body or add content inside modular story sections.',
            ]);
        }

        $wordCount = str_word_count($plainBody) + $sectionWords;
        $readMinutes = ! empty($validated['read_time_minutes'])
            ? min(255, max(1, (int) $validated['read_time_minutes']))
            : min(255, max(1, (int) ceil(max(1, $wordCount) / 200)));

        $articleSettings = $request->boolean('article_settings_mounted')
            ? BlogPost::normalizeArticleSettings($validated['article_settings'] ?? [], fromForm: true)
            : ($existing ? $existing->resolved_settings : BlogPost::defaultArticleSettings());

        $customSlugInput = trim((string) ($validated['slug'] ?? ''));
        $resolvedSlug = $customSlugInput !== ''
            ? $this->uniqueSlug(BlogPost::class, $customSlugInput, $existing?->id)
            : ($existing?->slug ?? $this->uniqueSlug(BlogPost::class, $validated['title'], $existing?->id));

        $editorOptions = \App\Support\AccessControl::blogEditorOptions(auth()->user());
        $canPublish = $this->canAutoPublish();
        $canFeature = $this->canPublishOrFeature();
        $status = $canPublish ? $validated['status'] : 'draft';
        $isFeatured = $canFeature ? $request->boolean('is_featured') : (bool) ($existing?->is_featured ?? false);
        $isBreaking = $canFeature ? $request->boolean('is_breaking') : (bool) ($existing?->is_breaking ?? false);

        if ($status === 'published') {
            $publishedAt = ! empty($validated['published_at'])
                ? Carbon::parse($validated['published_at'])
                : ($existing?->published_at ?? now());
        } else {
            $publishedAt = null;
        }

        // Enforce per-user blog editor permissions server-side (preserve existing values on edit when disallowed)
        if (! $editorOptions['extra_blocks']) {
            $sections = $existing?->content_sections ?? [];
            $articleSettings = $existing ? $existing->resolved_settings : BlogPost::defaultArticleSettings();
        }
        if (! $editorOptions['seo']) {
            $resolvedSlug = $existing?->slug ?? $this->uniqueSlug(BlogPost::class, $validated['title'], $existing?->id);
            $validated['subtitle'] = $existing?->subtitle;
            $validated['seo_title'] = $existing?->seo_title;
            $validated['seo_description'] = $existing?->seo_description;
        }
        if (! $editorOptions['video_gallery']) {
            $videoAssetId = $existing?->video_asset_id;
            $videoUrl = $existing?->video_url;
            $galleryIds = $existing?->gallery_media_ids ?? [];
        }
        if (! $editorOptions['metadata']) {
            $validated['format_label'] = $existing?->format_label ?? 'Feature Article';
            $validated['cover_caption'] = $existing?->cover_caption;
            $validated['location_tag'] = $existing?->location_tag;
            $validated['layout_style'] = $existing?->layout_style ?? 'standard';
            $validated['accent_color'] = $existing?->accent_color;
            if ($existing?->read_time_minutes) {
                $readMinutes = $existing->read_time_minutes;
            }
        }

        $autoExcerptSource = trim($plainBody !== '' ? $plainBody : collect($sections)->pluck('title')->filter()->implode(' • '));

        $attrs = [
            'title' => trim($validated['title']),
            'slug' => $resolvedSlug,
            'subtitle' => ! empty($validated['subtitle']) ? trim($validated['subtitle']) : null,
            'category_id' => $validated['category_id'] ?? null,
            'format_label' => $validated['format_label'] ?? 'Feature Article',
            'location_tag' => ! empty($validated['location_tag']) ? trim($validated['location_tag']) : null,
            'layout_style' => $validated['layout_style'] ?? 'standard',
            'accent_color' => ! empty($validated['accent_color']) ? SiteContentManager::normalizeHexColor($validated['accent_color']) : null,
            'media_asset_id' => $mediaAssetId,
            'cover_image_url' => $coverUrl,
            'cover_caption' => ! empty($validated['cover_caption']) ? trim($validated['cover_caption']) : null,
            'video_asset_id' => $videoAssetId,
            'video_url' => $videoUrl,
            'gallery_media_ids' => $galleryIds,
            'tags' => $tags,
            'excerpt' => ! empty($validated['excerpt'])
                ? trim($validated['excerpt'])
                : Str::limit($autoExcerptSource, 180),
            'body' => $sanitizedBody,
            'content_sections' => $sections,
            'article_settings' => $articleSettings,
            'read_time_minutes' => $readMinutes,
            'status' => $status,
            'is_featured' => $isFeatured,
            'is_breaking' => $isBreaking,
            'show_toc' => ($editorOptions['extra_blocks'] && $request->has('editor_customization_mounted')) ? $request->boolean('show_toc') : (bool) ($existing?->show_toc ?? true),
            'show_author_box' => ($editorOptions['extra_blocks'] && $request->has('editor_customization_mounted')) ? $request->boolean('show_author_box') : (bool) ($existing?->show_author_box ?? true),
            'seo_title' => ! empty($validated['seo_title']) ? trim($validated['seo_title']) : null,
            'seo_description' => ! empty($validated['seo_description']) ? trim($validated['seo_description']) : null,
            'published_at' => $publishedAt,
        ];

        if (! Schema::hasColumns('blog_posts', ['content_sections', 'article_settings'])) {
            if (! empty($sections)) {
                throw ValidationException::withMessages([
                    'body' => 'Database migration pending: please run "php artisan migrate --force" on the server before saving modular story sections.',
                ]);
            }
            unset($attrs['content_sections'], $attrs['article_settings']);
        }

        return $attrs;
    }

    public function storeBlog(Request $request): RedirectResponse
    {
        try {
            $attrs = $this->resolveBlogAttributesFromRequest($request);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['cover_file' => $e->getMessage()]);
        }
        $attrs['user_id'] = auth()->id();

        $blog = BlogPost::create($attrs);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'blog_post_created',
            'description' => "Created blog article '{$blog->title}' ({$blog->status}).",
            'subject_type' => BlogPost::class,
            'subject_id' => $blog->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('manage.blogs.index')->with('success', "Article '{$blog->title}' saved as {$blog->status}.");
    }

    public function blogGrammarCheck(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:3', 'max:25000'],
            'language' => ['nullable', 'in:en-US,en-GB,en-IN'],
        ]);

        $language = $validated['language'] ?? 'en-IN';
        $ltLanguage = $language === 'en-US' ? 'en-US' : 'en-GB';
        $text = $validated['text'];
        $cacheKey = 'lt_check:'.$ltLanguage.':'.sha1($text);

        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json([
                'source' => 'languagetool',
                'cached' => true,
                'language' => $language,
                'matches' => $cached,
            ]);
        }

        try {
            $res = Http::timeout(7)->connectTimeout(3)->asForm()->post('https://api.languagetool.org/v2/check', [
                'text' => $text,
                'language' => $ltLanguage,
                'enabledOnly' => 'false',
            ]);

            if ($res->status() === 429) {
                return response()->json(['source' => 'rate_limited', 'cached' => false, 'matches' => []]);
            }

            if ($res->failed()) {
                return response()->json(['source' => 'unavailable', 'cached' => false, 'matches' => []]);
            }

            $matches = collect($res->json('matches', []))
                ->take(50)
                ->map(function ($m) {
                    $issueType = strtolower((string) ($m['rule']['issueType'] ?? 'grammar'));
                    $categoryId = strtoupper((string) ($m['rule']['category']['id'] ?? ''));
                    $kind = match (true) {
                        $issueType === 'misspelling' || $categoryId === 'TYPOS' => 'spelling',
                        in_array($issueType, ['style', 'locale-violation', 'duplication', 'whitespace', 'non-conformance'], true)
                            || in_array($categoryId, ['STYLE', 'REDUNDANCY', 'PLAIN_ENGLISH', 'COLLOQUIALISMS'], true) => 'style',
                        default => 'grammar',
                    };

                    return [
                        'ruleId' => (string) ($m['rule']['id'] ?? 'LT_RULE'),
                        'message' => (string) ($m['message'] ?? ''),
                        'shortMessage' => (string) ($m['shortMessage'] ?? ''),
                        'offset' => (int) ($m['offset'] ?? 0),
                        'length' => (int) ($m['length'] ?? 0),
                        'contextText' => (string) ($m['context']['text'] ?? ''),
                        'contextOffset' => (int) ($m['context']['offset'] ?? 0),
                        'contextLength' => (int) ($m['context']['length'] ?? 0),
                        'replacements' => collect($m['replacements'] ?? [])->pluck('value')->filter()->unique()->take(4)->values()->all(),
                        'category' => (string) ($m['rule']['category']['name'] ?? ucfirst($kind)),
                        'issueType' => $issueType,
                        'kind' => $kind,
                    ];
                })
                ->values()
                ->all();

            \Illuminate\Support\Facades\Cache::put($cacheKey, $matches, now()->addMinutes(15));

            return response()->json([
                'source' => 'languagetool',
                'cached' => false,
                'language' => $language,
                'matches' => $matches,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['source' => 'unavailable', 'cached' => false, 'matches' => []]);
        }
    }

    public function updateBlog(Request $request, BlogPost $blog): RedirectResponse
    {
        $this->authorizeEditOrDelete($blog->user_id);
        try {
            $attrs = $this->resolveBlogAttributesFromRequest($request, $blog);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['cover_file' => $e->getMessage()]);
        }

        $blog->update($attrs);

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'blog_post_updated',
            'description' => "Updated blog article '{$blog->title}' ({$blog->status}).",
            'subject_type' => BlogPost::class,
            'subject_id' => $blog->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('manage.blogs.index')->with('success', "Article '{$blog->title}' updated.");
    }

    public function previewBlog(BlogPost $blog): View
    {
        $this->authorizeEditOrDelete($blog->user_id);
        $blog->load(['author', 'category', 'mediaAsset', 'videoAsset']);
        $site = SiteContentManager::all();
        $post = $blog;
        $relatedPosts = BlogPost::published()
            ->with(['author', 'category', 'mediaAsset'])
            ->where('id', '!=', $post->id)
            ->orderByDesc('published_at')
            ->take(2)
            ->get();
        $galleryAssets = $post->galleryAssets();
        $isPreview = true;

        return view('public.blog.show', compact('site', 'post', 'relatedPosts', 'galleryAssets', 'isPreview'));
    }

    public function duplicateBlog(BlogPost $blog): RedirectResponse
    {
        $this->authorizeEditOrDelete($blog->user_id);

        $copyTitle = Str::limit($blog->title, 185, '').' (Copy)';
        $clone = $blog->replicate(['views_count', 'published_at']);
        $clone->user_id = auth()->id();
        $clone->title = $copyTitle;
        $clone->slug = $this->uniqueSlug(BlogPost::class, $copyTitle);
        $clone->status = 'draft';
        $clone->is_featured = false;
        $clone->is_breaking = false;
        $clone->views_count = 0;
        $clone->published_at = null;
        $clone->save();

        return redirect()->route('manage.blogs.edit', $clone)->with('success', "Duplicated '{$blog->title}' as a fresh draft.");
    }

    public function quickToggleBlog(Request $request, BlogPost $blog): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can quick-toggle publication flags.');
        }

        $field = $request->input('field');
        if ($field === 'status') {
            $nextStatus = $blog->status === 'published' ? 'draft' : 'published';
            $blog->update([
                'status' => $nextStatus,
                'published_at' => $nextStatus === 'published' ? ($blog->published_at ?? now()) : null,
            ]);

            return back()->with('success', "Article '{$blog->title}' marked as {$nextStatus}.");
        }

        if ($field === 'is_featured') {
            $blog->update(['is_featured' => ! $blog->is_featured]);

            return back()->with('success', $blog->is_featured ? "Featured '{$blog->title}'." : "Unfeatured '{$blog->title}'.");
        }

        if ($field === 'is_breaking') {
            $blog->update(['is_breaking' => ! $blog->is_breaking]);

            return back()->with('success', $blog->is_breaking ? "Marked '{$blog->title}' as Breaking." : 'Cleared Breaking flag.');
        }

        return back();
    }

    public function bulkBlogAction(Request $request): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Bulk blog actions are restricted to Admins and Super Admins.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:publish,draft,feature,unfeature,delete'],
            'blog_ids' => ['required', 'array', 'min:1'],
            'blog_ids.*' => ['integer', 'exists:blog_posts,id'],
        ]);

        $posts = BlogPost::whereIn('id', $validated['blog_ids'])->get();
        $count = $posts->count();

        foreach ($posts as $post) {
            match ($validated['action']) {
                'publish' => $post->update(['status' => 'published', 'published_at' => $post->published_at ?? now()]),
                'draft' => $post->update(['status' => 'draft', 'published_at' => null]),
                'feature' => $post->update(['is_featured' => true]),
                'unfeature' => $post->update(['is_featured' => false]),
                'delete' => $post->delete(),
            };
        }

        return back()->with('success', "Applied bulk action ({$validated['action']}) to {$count} article(s).");
    }

    public function updateBlogSettings(Request $request): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can customize public journal settings.');
        }

        $validated = $request->validate([
            'blog_hero_kicker' => ['required', 'string', 'max:120'],
            'site_journal_title_main' => ['required', 'string', 'max:80'],
            'site_journal_title_accent' => ['required', 'string', 'max:80'],
            'blog_hero_subtitle' => ['required', 'string', 'max:320'],
            'blog_layout_mode' => ['required', 'in:editorial_grid,magazine_split,compact_feed'],
            'blog_posts_per_page' => ['required', 'integer', 'in:6,9,12,15'],
            'blog_accent_color' => ['nullable', 'regex:/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/'],
        ]);

        foreach (['blog_hero_kicker', 'site_journal_title_main', 'site_journal_title_accent', 'blog_hero_subtitle', 'blog_layout_mode', 'blog_posts_per_page'] as $k) {
            SiteContentManager::set($k, trim((string) $validated[$k]), 'public_site');
        }
        SiteContentManager::set(
            'blog_accent_color',
            ! empty($validated['blog_accent_color']) ? SiteContentManager::normalizeHexColor($validated['blog_accent_color']) : '',
            'public_site'
        );

        foreach ([
            'blog_show_featured_banner',
            'blog_show_breaking_ticker',
            'blog_show_trending_strip',
            'blog_show_reading_progress',
            'blog_show_author_avatars',
        ] as $toggleKey) {
            SiteContentManager::set($toggleKey, $request->boolean($toggleKey) ? '1' : '0', 'public_site');
        }

        ActivityLog::log('blog_settings_updated', 'Customized /blogs portal layout, header copy, and reader toggles.');

        return back()->with('success', 'Public /blogs layout & customization settings saved live.');
    }

    public function destroyBlog(BlogPost $blog): RedirectResponse
    {
        $this->authorizeEditOrDelete($blog->user_id, forDelete: true);
        $title = $blog->title;
        $blog->delete();

        return redirect()->route('manage.blogs.index')->with('success', "Article '{$title}' deleted.");
    }

    // -------------------------------------------------------------------------
    // Public Website Dynamic Content & Copy CMS (/manage/site)
    // -------------------------------------------------------------------------

    public function siteEdit(): View
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can edit public website content.');
        }

        $site = SiteContentManager::all();
        $imageAssets = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'image/%')->latest()->take(60)->get();
        $videoAssets = MediaAsset::whereNull('purged_at')->where('mime_type', 'like', 'video/%')->latest()->take(40)->get();

        return view('manage.site', compact('site', 'imageAssets', 'videoAssets'));
    }

    public function siteUpdate(Request $request): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can edit public website content.');
        }

        $maxKb = $this->maxUploadKb();
        $safeNavUrlRule = ['nullable', 'string', 'max:255', 'regex:~^(?:https?://[^\s<>"\']+|/(?!/)[^\s<>"\']*|[#][a-zA-Z0-9_-]*)\z~i'];
        $requiredSafeNavUrlRule = ['required', 'string', 'max:255', 'regex:~^(?:https?://[^\s<>"\']+|/(?!/)[^\s<>"\']*|[#][a-zA-Z0-9_-]*)\z~i'];
        $safeMediaUrlRule = ['nullable', 'string', 'max:500', 'regex:~^(?:https?://[^\s<>"\']+|/(?!/)[^\s<>"\']*)\z~i'];

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'company_name' => ['required', 'string', 'max:180'],
            'company_email' => ['required', 'email', 'max:180'],
            'site_bg_color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],

            'site_footer_tagline' => ['required', 'string', 'max:300'],
            'site_footer_copyright' => ['required', 'string', 'max:140'],
            'site_work_title_main' => ['required', 'string', 'max:60'],
            'site_work_title_accent' => ['required', 'string', 'max:60'],
            'site_videos_title_main' => ['required', 'string', 'max:60'],
            'site_videos_title_accent' => ['required', 'string', 'max:60'],
            'site_journal_title_main' => ['required', 'string', 'max:60'],
            'site_journal_title_accent' => ['required', 'string', 'max:60'],

            'site_hero_line_1' => ['required', 'string', 'max:60'],
            'site_hero_line_2' => ['required', 'string', 'max:60'],
            'site_hero_line_3' => ['required', 'string', 'max:60'],
            'site_hero_subtitle' => ['required', 'string', 'max:360'],
            'site_hero_cta_primary' => ['required', 'string', 'max:60'],
            'site_hero_cta_secondary' => ['required', 'string', 'max:60'],
            'site_hero_image' => $safeMediaUrlRule,
            'site_hero_overlap_image' => $safeMediaUrlRule,
            'site_hero_video_url' => $safeMediaUrlRule,

            'site_hero_image_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'site_hero_overlap_image_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'site_hero_video_file' => ['nullable', 'file', 'extensions:mp4,mov,webm,m4v,ogg,ogv', "max:{$maxKb}"],

            'site_about_title_1' => ['required', 'string', 'max:80'],
            'site_about_title_2' => ['required', 'string', 'max:80'],
            'site_about_kicker' => ['required', 'string', 'max:60'],
            'site_about_lead' => ['required', 'string', 'max:400'],
            'site_about_body' => ['required', 'string', 'max:1200'],
            'site_about_focus_label' => ['required', 'string', 'max:80'],
            'site_about_focus_value' => ['required', 'string', 'max:120'],
            'site_about_workflow_label' => ['required', 'string', 'max:80'],
            'site_about_workflow_value' => ['required', 'string', 'max:120'],
            'site_about_image' => $safeMediaUrlRule,
            'site_about_image_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],

            'site_services_title' => ['required', 'string', 'max:80'],
            'site_services_intro' => ['required', 'string', 'max:360'],
            'services' => ['required', 'array', 'min:1', 'max:6'],
            'services.*.title' => ['required', 'string', 'max:120'],
            'services.*.description' => ['required', 'string', 'max:400'],
            'services.*.cta_label' => ['required', 'string', 'max:80'],
            'services.*.link_url' => $requiredSafeNavUrlRule,
            'services.*.image_url' => $safeMediaUrlRule,
            'service_image_files.*' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],

            'site_work_section_title_main' => ['required', 'string', 'max:60'],
            'site_work_section_title_accent' => ['required', 'string', 'max:60'],
            'site_work_section_cta' => ['required', 'string', 'max:60'],
            'site_videos_section_title' => ['required', 'string', 'max:80'],
            'site_videos_section_cta' => ['required', 'string', 'max:60'],
            'site_stats_title' => ['required', 'string', 'max:80'],
            'site_stat_1_label' => ['required', 'string', 'max:80'],
            'site_stat_2_label' => ['required', 'string', 'max:80'],
            'site_stat_3_label' => ['required', 'string', 'max:80'],
            'site_stat_4_label' => ['required', 'string', 'max:80'],

            'site_process_title_1' => ['required', 'string', 'max:80'],
            'site_process_title_2' => ['required', 'string', 'max:80'],
            'site_process_intro' => ['required', 'string', 'max:360'],
            'process_stages' => ['required', 'array', 'min:1', 'max:6'],
            'process_stages.*.num' => ['required', 'string', 'max:10'],
            'process_stages.*.title' => ['required', 'string', 'max:120'],
            'process_stages.*.description' => ['required', 'string', 'max:400'],
            'process_stages.*.image_url' => $safeMediaUrlRule,
            'process_image_files.*' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],

            'site_testimonials_title' => ['required', 'string', 'max:80'],
            'testimonials' => ['nullable', 'array', 'max:12'],
            'testimonials.*.quote' => ['required_with:testimonials', 'string', 'max:600'],
            'testimonials.*.name' => ['required_with:testimonials', 'string', 'max:120'],
            'testimonials.*.role' => ['nullable', 'string', 'max:120'],
            'testimonials.*.company' => ['nullable', 'string', 'max:120'],

            'site_studio_kicker' => ['nullable', 'string', 'max:80'],
            'site_studio_title_1' => ['required', 'string', 'max:80'],
            'site_studio_title_2' => ['required', 'string', 'max:80'],
            'site_studio_intro' => ['required', 'string', 'max:400'],
            'site_studio_body' => ['nullable', 'string', 'max:1200'],
            'site_studio_cta_label' => ['nullable', 'string', 'max:80'],
            'site_studio_cta_url' => $safeNavUrlRule,
            'site_studio_main_caption' => ['nullable', 'string', 'max:200'],
            'site_studio_overlap_caption' => ['nullable', 'string', 'max:200'],
            'site_studio_team_title' => ['required', 'string', 'max:80'],
            'site_studio_show_team' => ['nullable', 'boolean'],
            'site_studio_journal_title' => ['required', 'string', 'max:80'],
            'site_studio_journal_cta' => ['required', 'string', 'max:60'],
            'site_studio_show_journal' => ['nullable', 'boolean'],
            'site_studio_main_image' => $safeMediaUrlRule,
            'site_studio_overlap_image' => $safeMediaUrlRule,
            'site_studio_main_image_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'site_studio_overlap_image_file' => ['nullable', 'file', 'extensions:jpg,jpeg,png,webp,gif,avif', 'max:20480'],
            'studio_highlights' => ['nullable', 'array', 'max:8'],
            'studio_highlights.*.label' => ['required_with:studio_highlights', 'string', 'max:80'],
            'studio_highlights.*.value' => ['required_with:studio_highlights', 'string', 'max:220'],
            'studio_team_members' => ['nullable', 'array', 'max:12'],
            'studio_team_members.*.name' => ['required_with:studio_team_members', 'string', 'max:120'],
            'studio_team_members.*.role' => ['nullable', 'string', 'max:120'],
            'studio_team_members.*.avatar_url' => $safeMediaUrlRule,

            'site_brands_custom_list' => ['nullable', 'string', 'max:1000'],

            'site_contact_title_1' => ['required', 'string', 'max:80'],
            'site_contact_title_2' => ['required', 'string', 'max:80'],
            'site_contact_body' => ['required', 'string', 'max:400'],
        ], [
            'site_bg_color.regex' => 'Frontend background color must be a valid hex color such as #F5F500.',
        ]);

        // Handle optional direct media uploads via MediaManager so uploaded media stays reusable
        $singleMediaUploads = [
            'site_hero_image_file' => 'site_hero_image',
            'site_hero_overlap_image_file' => 'site_hero_overlap_image',
            'site_hero_video_file' => 'site_hero_video_url',
            'site_about_image_file' => 'site_about_image',
            'site_studio_main_image_file' => 'site_studio_main_image',
            'site_studio_overlap_image_file' => 'site_studio_overlap_image',
        ];

        try {
            foreach ($singleMediaUploads as $fileInput => $settingKey) {
                if ($request->hasFile($fileInput)) {
                    $uploaded = $this->mediaManager->storeAsset($request->file($fileInput), null, auth()->id());
                    $validated[$settingKey] = $uploaded->url;
                }
            }

            $services = array_values($validated['services']);
            foreach ($services as $idx => &$svc) {
                if ($request->hasFile("service_image_files.{$idx}")) {
                    $uploaded = $this->mediaManager->storeAsset($request->file("service_image_files.{$idx}"), null, auth()->id());
                    $svc['image_url'] = $uploaded->url;
                }
                $svc['link_url'] = SiteContentManager::sanitizeSafeUrl($svc['link_url'] ?? '/work') ?? '/work';
                $svc['image_url'] = SiteContentManager::normalizeLocalMediaUrl($svc['image_url'] ?? '') ?? '';
            }
            unset($svc);

            $stages = array_values($validated['process_stages']);
            foreach ($stages as $idx => &$st) {
                if ($request->hasFile("process_image_files.{$idx}")) {
                    $uploaded = $this->mediaManager->storeAsset($request->file("process_image_files.{$idx}"), null, auth()->id());
                    $st['image_url'] = $uploaded->url;
                }
                $st['image_url'] = SiteContentManager::normalizeLocalMediaUrl($st['image_url'] ?? '') ?? '';
            }
            unset($st);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['site_hero_image_file' => $e->getMessage()]);
        }

        $testimonials = collect($request->input('testimonials', []))
            ->filter(fn ($row) => is_array($row) && filled(trim((string) ($row['quote'] ?? ''))))
            ->map(fn ($row) => [
                'quote' => trim((string) ($row['quote'] ?? '')),
                'name' => trim((string) ($row['name'] ?? '')),
                'role' => trim((string) ($row['role'] ?? '')),
                'company' => trim((string) ($row['company'] ?? '')),
            ])
            ->values()
            ->all();

        // Persist core general company settings
        foreach (['app_name', 'company_name', 'company_email'] as $genKey) {
            SiteContentManager::set($genKey, trim((string) $validated[$genKey]), 'general');
        }

        if (array_key_exists('site_bg_color', $validated)) {
            $resolvedBg = filled($validated['site_bg_color'])
                ? SiteContentManager::normalizeHexColor($validated['site_bg_color'])
                : '#F5F500';
            SiteContentManager::set('site_bg_color', $resolvedBg, 'public_site');
        }

        // Persist all dynamic public_site scalars + arrays
        $scalarKeys = [
            'site_footer_tagline',
            'site_footer_copyright',
            'site_work_title_main',
            'site_work_title_accent',
            'site_videos_title_main',
            'site_videos_title_accent',
            'site_journal_title_main',
            'site_journal_title_accent',
            'site_hero_line_1',
            'site_hero_line_2',
            'site_hero_line_3',
            'site_hero_subtitle',
            'site_hero_cta_primary',
            'site_hero_cta_secondary',
            'site_hero_image',
            'site_hero_overlap_image',
            'site_hero_video_url',
            'site_about_title_1',
            'site_about_title_2',
            'site_about_kicker',
            'site_about_lead',
            'site_about_body',
            'site_about_focus_label',
            'site_about_focus_value',
            'site_about_workflow_label',
            'site_about_workflow_value',
            'site_about_image',
            'site_services_title',
            'site_services_intro',
            'site_work_section_title_main',
            'site_work_section_title_accent',
            'site_work_section_cta',
            'site_videos_section_title',
            'site_videos_section_cta',
            'site_stats_title',
            'site_stat_1_label',
            'site_stat_2_label',
            'site_stat_3_label',
            'site_stat_4_label',
            'site_process_title_1',
            'site_process_title_2',
            'site_process_intro',
            'site_testimonials_title',
            'site_studio_title_1',
            'site_studio_title_2',
            'site_studio_intro',
            'site_studio_team_title',
            'site_studio_journal_title',
            'site_studio_journal_cta',
            'site_studio_main_image',
            'site_studio_overlap_image',
            'site_brands_custom_list',
            'site_contact_title_1',
            'site_contact_title_2',
            'site_contact_body',
        ];

        foreach ($scalarKeys as $k) {
            SiteContentManager::set($k, trim((string) ($validated[$k] ?? '')), 'public_site');
        }

        SiteContentManager::set('site_services', $services, 'public_site');
        SiteContentManager::set('site_process_stages', $stages, 'public_site');
        SiteContentManager::set('client_testimonials', $testimonials, 'public_site');

        foreach ([
            'site_studio_kicker',
            'site_studio_body',
            'site_studio_cta_label',
            'site_studio_cta_url',
            'site_studio_main_caption',
            'site_studio_overlap_caption',
        ] as $optStudioKey) {
            if (array_key_exists($optStudioKey, $validated)) {
                $rawOptVal = trim((string) ($validated[$optStudioKey] ?? ''));
                if ($optStudioKey === 'site_studio_cta_url') {
                    $rawOptVal = SiteContentManager::sanitizeSafeUrl($rawOptVal) ?? '';
                }
                SiteContentManager::set($optStudioKey, $rawOptVal, 'public_site');
            }
        }

        if ($request->boolean('studio_cms_mounted') || $request->has('site_studio_show_team')) {
            SiteContentManager::set('site_studio_show_team', $request->boolean('site_studio_show_team') ? '1' : '0', 'public_site');
        }
        if ($request->boolean('studio_cms_mounted') || $request->has('site_studio_show_journal')) {
            SiteContentManager::set('site_studio_show_journal', $request->boolean('site_studio_show_journal') ? '1' : '0', 'public_site');
        }

        if ($request->boolean('studio_cms_mounted') || $request->has('studio_highlights')) {
            $studioHighlights = collect($request->input('studio_highlights', []))
                ->filter(fn ($row) => is_array($row) && (filled(trim((string) ($row['label'] ?? ''))) || filled(trim((string) ($row['value'] ?? '')))))
                ->map(fn ($row) => [
                    'label' => trim((string) ($row['label'] ?? '')),
                    'value' => trim((string) ($row['value'] ?? '')),
                ])
                ->values()
                ->all();
            SiteContentManager::set('studio_highlights', $studioHighlights, 'public_site');
        }

        if ($request->boolean('studio_cms_mounted') || $request->has('studio_team_members')) {
            $studioMembers = collect($request->input('studio_team_members', []))
                ->filter(fn ($row) => is_array($row) && filled(trim((string) ($row['name'] ?? ''))))
                ->map(fn ($row) => [
                    'name' => trim((string) ($row['name'] ?? '')),
                    'role' => trim((string) ($row['role'] ?? '')),
                    'avatar_url' => trim((string) ($row['avatar_url'] ?? '')),
                ])
                ->values()
                ->all();
            SiteContentManager::set('studio_team_members', $studioMembers, 'public_site');
        }

        ActivityLog::log(
            'site_content_updated',
            'Updated public company website sections, messaging, and visual media.'
        );

        return redirect()
            ->route('manage.site.edit', ['tab' => $request->input('active_tab', 'hero')])
            ->with('success', 'Website content updated and published live.');
    }

    // -------------------------------------------------------------------------
    // Legal & Policy Pages CMS (/manage/legal)
    // -------------------------------------------------------------------------

    public function legalEdit(): View
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can edit legal pages.');
        }

        $site = SiteContentManager::all();
        $privacyDoc = SiteContentManager::buildLegalDocument('privacy', $site);
        $termsDoc = SiteContentManager::buildLegalDocument('terms', $site);

        return view('manage.legal', compact('site', 'privacyDoc', 'termsDoc'));
    }

    public function legalUpdate(Request $request): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can edit legal pages.');
        }

        $validated = $request->validate([
            'legal_entity_name' => ['required', 'string', 'max:180'],
            'legal_domain' => ['required', 'url:http,https', 'max:255'],
            'legal_contact_email' => ['required', 'email', 'max:180'],
            'legal_dpo_name' => ['required', 'string', 'max:180'],
            'legal_jurisdiction' => ['required', 'string', 'max:180'],

            'legal_privacy_enabled' => ['nullable', 'boolean'],
            'legal_privacy_title' => ['required', 'string', 'max:120'],
            'legal_privacy_subtitle' => ['required', 'string', 'max:500'],
            'legal_privacy_badge' => ['nullable', 'string', 'max:160'],
            'legal_privacy_effective_date' => ['required', 'string', 'max:80'],
            'legal_privacy_version' => ['required', 'string', 'max:40'],
            'legal_privacy_body' => ['required', 'string', 'max:120000'],

            'legal_terms_enabled' => ['nullable', 'boolean'],
            'legal_terms_title' => ['required', 'string', 'max:120'],
            'legal_terms_subtitle' => ['required', 'string', 'max:500'],
            'legal_terms_badge' => ['nullable', 'string', 'max:160'],
            'legal_terms_effective_date' => ['required', 'string', 'max:80'],
            'legal_terms_version' => ['required', 'string', 'max:40'],
            'legal_terms_body' => ['required', 'string', 'max:120000'],
        ]);

        $safeDomain = SiteContentManager::sanitizeSafeUrl($validated['legal_domain'], allowFragment: false)
            ?? 'https://fmmedianetwork.com';

        $scalarLegalKeys = [
            'legal_entity_name' => trim($validated['legal_entity_name']),
            'legal_domain' => rtrim($safeDomain, '/'),
            'legal_contact_email' => trim($validated['legal_contact_email']),
            'legal_dpo_name' => trim($validated['legal_dpo_name']),
            'legal_jurisdiction' => trim($validated['legal_jurisdiction']),

            'legal_privacy_enabled' => $request->boolean('legal_privacy_enabled') ? '1' : '0',
            'legal_privacy_title' => trim($validated['legal_privacy_title']),
            'legal_privacy_subtitle' => trim($validated['legal_privacy_subtitle']),
            'legal_privacy_badge' => trim((string) ($validated['legal_privacy_badge'] ?? '')),
            'legal_privacy_effective_date' => trim($validated['legal_privacy_effective_date']),
            'legal_privacy_version' => trim($validated['legal_privacy_version']),
            'legal_privacy_body' => BlogPost::sanitizeRichBody($validated['legal_privacy_body']),

            'legal_terms_enabled' => $request->boolean('legal_terms_enabled') ? '1' : '0',
            'legal_terms_title' => trim($validated['legal_terms_title']),
            'legal_terms_subtitle' => trim($validated['legal_terms_subtitle']),
            'legal_terms_badge' => trim((string) ($validated['legal_terms_badge'] ?? '')),
            'legal_terms_effective_date' => trim($validated['legal_terms_effective_date']),
            'legal_terms_version' => trim($validated['legal_terms_version']),
            'legal_terms_body' => BlogPost::sanitizeRichBody($validated['legal_terms_body']),
        ];

        foreach ($scalarLegalKeys as $key => $val) {
            SiteContentManager::set($key, $val, 'public_site');
        }

        ActivityLog::log(
            'legal_pages_updated',
            'Updated Privacy Policy and Terms & Conditions via Admin Legal CMS.'
        );

        return redirect()
            ->route('manage.legal.edit', ['tab' => $request->input('active_tab', 'privacy')])
            ->with('success', 'Privacy Policy and Terms & Conditions saved and published live.');
    }

    public function legalPreview(Request $request)
    {
        if (! $this->canPublishOrFeature()) {
            abort(403);
        }

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:120000'],
            'entity_name' => ['nullable', 'string', 'max:180'],
            'domain' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:180'],
            'dpo_name' => ['nullable', 'string', 'max:180'],
            'jurisdiction' => ['nullable', 'string', 'max:180'],
        ]);

        $site = SiteContentManager::all();
        if (! empty($validated['entity_name'])) {
            $site['legal_entity_name'] = trim($validated['entity_name']);
        }
        if (! empty($validated['domain'])) {
            $site['legal_domain'] = trim($validated['domain']);
        }
        if (! empty($validated['email'])) {
            $site['legal_contact_email'] = trim($validated['email']);
        }
        if (! empty($validated['dpo_name'])) {
            $site['legal_dpo_name'] = trim($validated['dpo_name']);
        }
        if (! empty($validated['jurisdiction'])) {
            $site['legal_jurisdiction'] = trim($validated['jurisdiction']);
        }

        $site['legal_privacy_body'] = (string) ($validated['body'] ?? '');
        $doc = SiteContentManager::buildLegalDocument('privacy', $site);

        return response()->json([
            'success' => true,
            'html' => $doc['html'],
            'headings' => $doc['headings'],
            'reading_minutes' => $doc['reading_minutes'],
        ]);
    }

    public function legalReset(string $type): RedirectResponse
    {
        if (! $this->canPublishOrFeature()) {
            abort(403, 'Only Admins or Super Admins can reset legal templates.');
        }

        if (! in_array($type, ['privacy', 'terms'], true)) {
            abort(404);
        }

        $defaults = SiteContentManager::defaults();
        $prefix = $type === 'terms' ? 'legal_terms_' : 'legal_privacy_';

        foreach (['enabled', 'title', 'subtitle', 'badge', 'effective_date', 'version', 'body'] as $field) {
            $key = $prefix.$field;
            SiteContentManager::set($key, $defaults[$key], 'public_site');
        }

        ActivityLog::log(
            'legal_template_reset',
            'Restored the '.($type === 'terms' ? 'Terms & Conditions' : 'Privacy Policy').' page to the industry default template.'
        );

        return redirect()
            ->route('manage.legal.edit', ['tab' => $type])
            ->with('success', ($type === 'terms' ? 'Terms & Conditions' : 'Privacy Policy').' restored to the industry template.');
    }
}
