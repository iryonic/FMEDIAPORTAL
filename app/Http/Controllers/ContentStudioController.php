<?php

namespace App\Http\Controllers;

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
use App\Models\SocialAccount;
use App\Models\SocialPlatform;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\MediaManager;
use App\Services\Social\PublishingManager;
use App\Services\Social\R2StorageManager;
use App\Services\Social\SocialAccountManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContentStudioController extends Controller
{
    protected PublishingManager $publishingManager;
    protected SocialAccountManager $accountManager;
    protected MediaManager $mediaManager;

    public function __construct(
        PublishingManager $publishingManager,
        SocialAccountManager $accountManager,
        MediaManager $mediaManager
    ) {
        $this->publishingManager = $publishingManager;
        $this->accountManager = $accountManager;
        $this->mediaManager = $mediaManager;
    }

    public function index(Request $request): View
    {
        $user = auth()->user();
        $query = Content::with(['author', 'media', 'campaign', 'category', 'publishingJobs.socialAccount'])
            ->latest();

        // RBAC filtering
        if ($user->hasRole('Creator')) {
            // Creators see their own content or approved/published company content
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->orWhereIn('status', ['published', 'approved', 'scheduled']);
            });
        }

        // Status filter
        if ($status = $request->input('status')) {
            if ($status === 'pending') {
                $query->whereIn('status', ['submitted', 'under_review']);
            } else {
                $query->where('status', $status);
            }
        }

        // Platform filter
        if ($platform = $request->input('platform')) {
            $query->whereJsonContains('target_platforms', $platform);
        }

        // Search query
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('default_caption', 'like', "%{$search}%")
                  ->orWhere('default_hashtags', 'like', "%{$search}%");
            });
        }

        $contents = $query->paginate(12)->withQueryString();
        $categories = ContentCategory::all();
        $campaigns = Campaign::where('status', 'active')->get();

        return view('content.index', compact('contents', 'categories', 'campaigns'));
    }

    private function composerDependencies(Request $request, ?Content $content = null): array
    {
        $categories = ContentCategory::all();
        $campaigns = Campaign::where('status', 'active')->get();
        $connectedAccounts = SocialAccount::where('connection_status', 'connected')->get();
        $accountsByPlatform = SocialAccount::orderBy('id')->get()->keyBy('platform_slug');
        $mediaAssets = MediaAsset::whereNull('purged_at')->latest()->take(60)->get();
        $captionTemplates = CaptionTemplate::latest()->get();
        $hashtagTemplates = HashtagTemplate::latest()->get();
        $availablePlatforms = $this->accountManager->getAvailablePlatforms();
        $maxUploadSizeMb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100));
        $defaultCategoryId = SystemSetting::get('default_category_id');
        $activeTimezone = SystemSetting::get('app_timezone', 'Asia/Kolkata');

        $recentBlogs = BlogPost::published()
            ->with(['category', 'mediaAsset'])
            ->orderByDesc('published_at')
            ->take(12)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'excerpt' => $b->excerpt,
                'url' => route('public.blogs.show', $b->slug),
                'category' => $b->category?->name ?? 'News & Guides',
                'location' => $b->location_tag,
                'media_asset_id' => $b->media_asset_id,
                'cover_url' => $b->resolved_cover_url,
            ])
            ->values();

        $duplicateSource = null;
        if (!$content && $dupId = (int) $request->input('duplicate_from', 0)) {
            $duplicateSource = Content::with(['media', 'platformVariants'])->find($dupId);
        }

        $rawPreselect = $request->input('media_ids', $request->input('media_id'));
        $preselectIds = collect(is_array($rawPreselect) ? $rawPreselect : explode(',', (string) $rawPreselect))
            ->map(fn ($id) => (int) trim((string) $id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($duplicateSource && $preselectIds->isEmpty()) {
            $preselectIds = $duplicateSource->media->pluck('id')->values();
        }

        $preselectedMedia = $preselectIds->isNotEmpty()
            ? MediaAsset::whereNull('purged_at')->whereIn('id', $preselectIds)->get()
            : collect();

        if ($preselectedMedia->isNotEmpty()) {
            $mediaAssets = $preselectedMedia->merge($mediaAssets)->unique('id')->values();
        }

        $r2Usage = app(R2StorageManager::class)->getRealtimeUsage(queryRemoteBucket: false);

        return compact(
            'content',
            'duplicateSource',
            'categories',
            'campaigns',
            'connectedAccounts',
            'accountsByPlatform',
            'mediaAssets',
            'preselectedMedia',
            'maxUploadSizeMb',
            'defaultCategoryId',
            'activeTimezone',
            'recentBlogs',
            'captionTemplates',
            'hashtagTemplates',
            'availablePlatforms',
            'r2Usage'
        );
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Content::class);

        return view('content.composer', $this->composerDependencies($request));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Content::class);

        $maxKb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100)) * 1024;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'category_id' => ['nullable', 'exists:content_categories,id'],
            'default_caption' => ['nullable', 'string'],
            'default_hashtags' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
            'target_platforms' => ['required', 'array', 'min:1'],
            'target_platforms.*' => ['string'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['exists:media_assets,id'],
            'direct_files' => ['nullable', 'array'],
            'direct_files.*' => ['file', 'mimes:' . MediaLibraryController::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'scheduled_at' => ['nullable', 'date'],
            'action' => ['required', 'in:draft,submit,schedule,publish_now'],
            'variants' => ['nullable', 'array'],
        ]);

        $user = auth()->user();
        $action = $request->input('action');
        ['effectiveAction' => $effectiveAction, 'status' => $status, 'autoApproved' => $autoApproved] = $this->resolveSubmissionWorkflow(
            $user,
            $action,
            $validated['scheduled_at'] ?? null
        );

        $mediaIds = array_map('intval', $validated['media_ids'] ?? []);
        if ($request->hasFile('direct_files')) {
            foreach ($request->file('direct_files') as $uploaded) {
                $asset = $this->mediaManager->storeAsset($uploaded, null, $user->id);
                $mediaIds[] = $asset->id;
            }
        }
        $mediaIds = array_values(array_unique($mediaIds));

        $content = DB::transaction(function () use ($validated, $user, $status, $effectiveAction, $autoApproved, $mediaIds) {
            $isApprovedState = in_array($status, ['scheduled', 'publishing'], true);

            $content = Content::create([
                'user_id' => $user->id,
                'campaign_id' => $validated['campaign_id'] ?? null,
                'category_id' => $validated['category_id'] ?? null,
                'title' => $validated['title'],
                'default_caption' => $validated['default_caption'] ?? '',
                'default_hashtags' => $validated['default_hashtags'] ?? '',
                'internal_notes' => $validated['internal_notes'] ?? null,
                'target_platforms' => $validated['target_platforms'],
                'status' => $status,
                'scheduled_at' => ($status === 'scheduled' && !empty($validated['scheduled_at']))
                    ? $validated['scheduled_at']
                    : null,
                'approved_by' => $isApprovedState ? $user->id : null,
                'approved_at' => $isApprovedState ? now() : null,
            ]);

            // Attach Media
            foreach ($mediaIds as $idx => $mediaId) {
                ContentMedia::create([
                    'content_id' => $content->id,
                    'media_asset_id' => $mediaId,
                    'sort_order' => $idx,
                ]);
                MediaAsset::where('id', $mediaId)->increment('usage_count');
            }

            // Save Platform-Specific Variants
            if (!empty($validated['variants'])) {
                foreach ($validated['variants'] as $platformSlug => $vData) {
                    if (in_array($platformSlug, $validated['target_platforms'])) {
                        ContentPlatformVariant::create([
                            'content_id' => $content->id,
                            'platform_slug' => $platformSlug,
                            'custom_title' => $vData['custom_title'] ?? null,
                            'custom_caption' => $vData['custom_caption'] ?? null,
                            'custom_hashtags' => $vData['custom_hashtags'] ?? null,
                            'platform_settings' => $vData['settings'] ?? null,
                        ]);
                    }
                }
            }

            if ($autoApproved) {
                ContentApproval::create([
                    'content_id' => $content->id,
                    'reviewer_id' => $user->id,
                    'action' => 'approved',
                    'reason' => 'Auto-approved per Super Admin policy',
                    'comments' => 'Automatically approved upon Creator submission.',
                ]);
            }

            // Log status history
            ContentStatusHistory::create([
                'content_id' => $content->id,
                'user_id' => $user->id,
                'from_status' => 'created',
                'to_status' => $status,
                'note' => $autoApproved
                    ? "Auto-approved by workspace policy (Action: {$effectiveAction})."
                    : "Initial creation via Content Studio with action: {$effectiveAction}.",
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'event' => $autoApproved ? 'content_auto_approved' : 'content_created',
                'description' => $autoApproved
                    ? "Creator post '{$content->title}' auto-approved per Super Admin policy (Status: {$status})."
                    : "Created content '{$content->title}' (Status: {$status}).",
                'subject_type' => Content::class,
                'subject_id' => $content->id,
                'properties' => ['action' => $effectiveAction, 'auto_approved' => $autoApproved, 'targets' => $content->target_platforms],
            ]);

            return $content;
        });

        // Trigger publishing dispatch if action is publish_now or schedule (including auto-approved)
        if ($effectiveAction === 'publish_now') {
            $this->publishingManager->dispatchContent($content, immediate: true);
            $msg = $autoApproved
                ? "Post '{$content->title}' auto-approved and queued for immediate publishing."
                : "Post '{$content->title}' enqueued for immediate publishing.";
            return redirect()->route('publishing.queue')->with('success', $msg);
        } elseif ($effectiveAction === 'schedule') {
            $this->publishingManager->dispatchContent($content, immediate: false);
            $formattedTime = $content->scheduled_at ? $content->scheduled_at->format('M d, Y h:i A') : 'scheduled time';
            $msg = $autoApproved
                ? "Post '{$content->title}' auto-approved and scheduled for {$formattedTime}."
                : "Post '{$content->title}' successfully scheduled for {$formattedTime}";
            return redirect()->route('calendar.index')->with('success', $msg);
        } elseif ($effectiveAction === 'submit') {
            return redirect()->route('content.index')->with('success', "Post '{$content->title}' submitted for Admin review.");
        }

        return redirect()->route('content.edit', $content)->with('success', 'Draft saved successfully.');
    }

    private function resolveSubmissionWorkflow(User $user, string $action, ?string $scheduledAt): array
    {
        $autoApprove = SystemSetting::isAutoApproveEnabled();

        if ($user->hasRole('Creator') && !$autoApprove && in_array($action, ['schedule', 'publish_now'], true)) {
            abort(403, 'Creators cannot publish or schedule posts directly. Content must be submitted for Admin approval.');
        }

        $autoApproved = false;
        $effectiveAction = $action;

        if ($user->hasRole('Creator') && $autoApprove && in_array($action, ['submit', 'schedule', 'publish_now'], true)) {
            $autoApproved = true;
            if ($action === 'submit') {
                $effectiveAction = !empty($scheduledAt) ? 'schedule' : 'publish_now';
            }
        }

        $status = match ($effectiveAction) {
            'submit' => 'submitted',
            'schedule' => 'scheduled',
            'publish_now' => 'publishing',
            default => 'draft',
        };

        return compact('effectiveAction', 'status', 'autoApproved');
    }

    public function edit(Request $request, Content $content): View
    {
        Gate::authorize('update', $content);

        $content->load(['media', 'platformVariants', 'campaign', 'category', 'statusHistories.user', 'approvals.reviewer']);

        return view('content.composer', $this->composerDependencies($request, $content));
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        Gate::authorize('update', $content);

        $maxKb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100)) * 1024;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'category_id' => ['nullable', 'exists:content_categories,id'],
            'default_caption' => ['nullable', 'string'],
            'default_hashtags' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
            'target_platforms' => ['required', 'array', 'min:1'],
            'target_platforms.*' => ['string'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['exists:media_assets,id'],
            'direct_files' => ['nullable', 'array'],
            'direct_files.*' => ['file', 'mimes:' . MediaLibraryController::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'scheduled_at' => ['nullable', 'date'],
            'action' => ['required', 'in:draft,submit,schedule,publish_now'],
            'variants' => ['nullable', 'array'],
        ]);

        $user = auth()->user();
        $action = $request->input('action');
        ['effectiveAction' => $effectiveAction, 'status' => $resolvedStatus, 'autoApproved' => $autoApproved] = $this->resolveSubmissionWorkflow(
            $user,
            $action,
            $validated['scheduled_at'] ?? ($content->scheduled_at?->toDateTimeString())
        );

        $oldStatus = $content->status;
        $newStatus = $action === 'draft' ? $oldStatus : $resolvedStatus;

        $uploadedMediaIds = [];
        if ($request->hasFile('direct_files')) {
            foreach ($request->file('direct_files') as $uploaded) {
                $asset = $this->mediaManager->storeAsset($uploaded, null, $user->id);
                $uploadedMediaIds[] = $asset->id;
            }
        }

        DB::transaction(function () use ($content, $validated, $user, $newStatus, $oldStatus, $effectiveAction, $autoApproved, $uploadedMediaIds) {
            $isApprovedState = in_array($newStatus, ['scheduled', 'publishing'], true);

            $content->update([
                'campaign_id' => $validated['campaign_id'] ?? null,
                'category_id' => $validated['category_id'] ?? null,
                'title' => $validated['title'],
                'default_caption' => $validated['default_caption'] ?? '',
                'default_hashtags' => $validated['default_hashtags'] ?? '',
                'internal_notes' => $validated['internal_notes'] ?? null,
                'target_platforms' => $validated['target_platforms'],
                'status' => $newStatus,
                'scheduled_at' => ($newStatus === 'scheduled' && !empty($validated['scheduled_at']))
                    ? $validated['scheduled_at']
                    : $content->scheduled_at,
                'approved_by' => $isApprovedState ? ($content->approved_by ?? $user->id) : $content->approved_by,
                'approved_at' => $isApprovedState ? ($content->approved_at ?? now()) : $content->approved_at,
            ]);

            // Sync media attachments
            $currentMediaIds = $content->media->pluck('id')->toArray();
            $newMediaIds = array_values(array_unique(array_merge(
                array_map('intval', $validated['media_ids'] ?? []),
                $uploadedMediaIds
            )));

            // Decrement usage for removed media
            $removed = array_diff($currentMediaIds, $newMediaIds);
            if (!empty($removed)) {
                MediaAsset::whereIn('id', $removed)->where('usage_count', '>', 0)->decrement('usage_count');
            }

            // Increment usage for newly added media
            $added = array_diff($newMediaIds, $currentMediaIds);
            if (!empty($added)) {
                MediaAsset::whereIn('id', $added)->increment('usage_count');
            }

            // Re-sync content_media pivot
            ContentMedia::where('content_id', $content->id)->delete();
            foreach ($newMediaIds as $idx => $mId) {
                ContentMedia::create([
                    'content_id' => $content->id,
                    'media_asset_id' => $mId,
                    'sort_order' => $idx,
                ]);
            }

            // Sync platform variants
            ContentPlatformVariant::where('content_id', $content->id)->delete();
            if (!empty($validated['variants'])) {
                foreach ($validated['variants'] as $platformSlug => $vData) {
                    if (in_array($platformSlug, $validated['target_platforms'])) {
                        ContentPlatformVariant::create([
                            'content_id' => $content->id,
                            'platform_slug' => $platformSlug,
                            'custom_title' => $vData['custom_title'] ?? null,
                            'custom_caption' => $vData['custom_caption'] ?? null,
                            'custom_hashtags' => $vData['custom_hashtags'] ?? null,
                            'platform_settings' => $vData['settings'] ?? null,
                        ]);
                    }
                }
            }

            if ($autoApproved) {
                ContentApproval::create([
                    'content_id' => $content->id,
                    'reviewer_id' => $user->id,
                    'action' => 'approved',
                    'reason' => 'Auto-approved per Super Admin policy',
                    'comments' => 'Automatically approved on Creator update.',
                ]);
            }

            if ($oldStatus !== $newStatus) {
                ContentStatusHistory::create([
                    'content_id' => $content->id,
                    'user_id' => $user->id,
                    'from_status' => $oldStatus,
                    'to_status' => $newStatus,
                    'note' => "Status transitioned from {$oldStatus} to {$newStatus} via action: {$effectiveAction}.",
                ]);
            }

            ActivityLog::create([
                'user_id' => $user->id,
                'event' => $autoApproved ? 'content_auto_approved' : 'content_updated',
                'description' => "Updated content '{$content->title}' (Status: {$newStatus}).",
                'subject_type' => Content::class,
                'subject_id' => $content->id,
            ]);
        });

        if ($effectiveAction === 'publish_now') {
            $this->publishingManager->dispatchContent($content, immediate: true);
            $msg = $autoApproved
                ? "Post '{$content->title}' auto-approved and queued for immediate publishing."
                : "Post '{$content->title}' updated and enqueued for immediate publishing.";
            return redirect()->route('publishing.queue')->with('success', $msg);
        } elseif ($effectiveAction === 'schedule') {
            $this->publishingManager->dispatchContent($content, immediate: false);
            $formattedTime = $content->scheduled_at ? $content->scheduled_at->format('M d, Y h:i A') : 'scheduled time';
            $msg = $autoApproved
                ? "Post '{$content->title}' auto-approved and scheduled for {$formattedTime}."
                : "Post '{$content->title}' scheduled for {$formattedTime}";
            return redirect()->route('calendar.index')->with('success', $msg);
        } elseif ($effectiveAction === 'submit') {
            return redirect()->route('content.index')->with('success', "Post '{$content->title}' submitted for review.");
        }

        return back()->with('success', 'Changes saved successfully.');
    }

    public function destroy(Content $content): RedirectResponse
    {
        Gate::authorize('delete', $content);

        $title = $content->title;
        // Decrement media asset usage
        $mediaIds = $content->media->pluck('id')->toArray();
        if (!empty($mediaIds)) {
            MediaAsset::whereIn('id', $mediaIds)->where('usage_count', '>', 0)->decrement('usage_count');
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'event' => 'content_deleted',
            'description' => "Deleted content '{$title}'.",
            'subject_type' => Content::class,
            'subject_id' => $content->id,
        ]);

        $content->delete();

        return redirect()->route('content.index')->with('success', "Content '{$title}' removed.");
    }

    public function drafts(): View
    {
        $user = auth()->user();
        $query = Content::with(['media', 'category', 'campaign'])
            ->where('status', 'draft')
            ->latest();

        if ($user->hasRole('Creator')) {
            $query->where('user_id', $user->id);
        }

        $drafts = $query->paginate(12);

        return view('content.drafts', compact('drafts'));
    }
}

