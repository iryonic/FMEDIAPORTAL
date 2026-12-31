<?php

namespace App\Http\Controllers;

use App\Jobs\TrimMediaJob;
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
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Social\MediaManager;
use App\Services\Social\MediaProcessor;
use App\Services\Social\PlatformCompatibilityMatrix;
use App\Services\Social\PublishingManager;
use App\Services\Social\R2StorageManager;
use App\Services\Social\SocialAccountManager;
use App\Support\ShellCache;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContentStudioController extends Controller
{
    protected PublishingManager $publishingManager;

    protected SocialAccountManager $accountManager;

    protected MediaManager $mediaManager;

    protected PlatformCompatibilityMatrix $compatibility;

    public function __construct(
        PublishingManager $publishingManager,
        SocialAccountManager $accountManager,
        MediaManager $mediaManager,
        ?PlatformCompatibilityMatrix $compatibility = null
    ) {
        $this->publishingManager = $publishingManager;
        $this->accountManager = $accountManager;
        $this->mediaManager = $mediaManager;
        $this->compatibility = $compatibility ?? app(PlatformCompatibilityMatrix::class);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Content::class);

        $user = auth()->user();
        $query = Content::with(['author', 'media', 'campaign', 'category'])
            ->latest();

        // RBAC filtering (non-Admin roles only see own content or approved/scheduled/published)
        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereIn('status', ['published', 'approved', 'scheduled']);
            });
        }

        // Status filter
        if ($status = $request->string('status')->trim()->value()) {
            if ($status === 'pending') {
                $query->whereIn('status', ['submitted', 'under_review']);
            } else {
                $query->where('status', $status);
            }
        }

        // Platform filter
        if ($platform = $request->string('platform')->trim()->value()) {
            $query->whereJsonContains('target_platforms', $platform);
        }

        // Search query
        if ($search = $request->string('search')->trim()->value()) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('default_caption', 'like', "%{$escaped}%")
                    ->orWhere('default_hashtags', 'like', "%{$escaped}%");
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
        $allAccounts = SocialAccount::with('platform')
            ->orderByRaw("CASE connection_status WHEN 'connected' THEN 0 WHEN 'expiring' THEN 1 ELSE 2 END")
            ->orderBy('platform_slug')
            ->orderBy('id')
            ->get();
        $connectedAccounts = $allAccounts->where('connection_status', 'connected')->values();
        $accountsByPlatform = $allAccounts
            ->whereIn('connection_status', ['connected', 'expiring'])
            ->sortBy([
                fn ($a, $b) => ($a->connected_by === null ? 0 : 1) <=> ($b->connected_by === null ? 0 : 1),
                fn ($a, $b) => $a->id <=> $b->id,
            ])
            ->keyBy('platform_slug');
        $mediaAssets = MediaAsset::whereNull('purged_at')->latest()->take(60)->get();
        $captionTemplates = CaptionTemplate::latest()->get();
        $hashtagTemplates = HashtagTemplate::latest()->get();
        $availablePlatforms = $this->accountManager->getAvailablePlatforms();
        $formatSpecs = PlatformCompatibilityMatrix::getFormatSpecs();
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
        if (! $content && $dupId = (int) $request->input('duplicate_from', 0)) {
            $candidate = Content::with(['media', 'platformVariants', 'thumbnailMedia'])->find($dupId);
            if ($candidate) {
                Gate::authorize('view', $candidate);
                $duplicateSource = $candidate;
            }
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
        $ffmpegAvailable = app(MediaProcessor::class)->hasFfmpeg();

        return compact(
            'content',
            'duplicateSource',
            'categories',
            'campaigns',
            'allAccounts',
            'connectedAccounts',
            'accountsByPlatform',
            'mediaAssets',
            'preselectedMedia',
            'formatSpecs',
            'maxUploadSizeMb',
            'defaultCategoryId',
            'activeTimezone',
            'recentBlogs',
            'captionTemplates',
            'hashtagTemplates',
            'availablePlatforms',
            'r2Usage',
            'ffmpegAvailable'
        );
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Content::class);

        return view('content.composer', $this->composerDependencies($request));
    }

    public function checkCompatibility(Request $request): JsonResponse
    {
        Gate::authorize('create', Content::class);

        $validated = $request->validate([
            'content_type' => ['required', Rule::in(array_keys(Content::CONTENT_TYPES))],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['integer'],
            'title' => ['nullable', 'string', 'max:255'],
            'default_caption' => ['nullable', 'string'],
            'variants' => ['nullable', 'array'],
        ]);

        $mediaIds = array_values(array_unique(array_filter(array_map('intval', $validated['media_ids'] ?? []))));
        $mediaAssets = $mediaIds
            ? MediaAsset::whereNull('purged_at')->whereIn('id', $mediaIds)->get()
                ->sortBy(fn ($a) => array_search($a->id, $mediaIds))
                ->values()
            : collect();

        $accounts = SocialAccount::orderBy('platform_slug')->orderBy('id')->get();
        $results = $this->compatibility->evaluateAllAccounts(
            $accounts,
            $validated['content_type'],
            $mediaAssets,
            $validated['variants'] ?? [],
            $validated['default_caption'] ?? '',
            $validated['title'] ?? ''
        );

        return response()->json([
            'success' => true,
            'evaluations' => collect($results)->keyBy('account_id'),
        ]);
    }

    private function contentValidationRules(int $maxKb): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content_type' => ['nullable', Rule::in(array_keys(Content::CONTENT_TYPES))],
            'campaign_id' => ['nullable', 'exists:campaigns,id'],
            'category_id' => ['nullable', 'exists:content_categories,id'],
            'thumbnail_media_id' => ['nullable', Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'default_caption' => ['nullable', 'string'],
            'default_hashtags' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
            'studio_meta' => ['nullable', 'array'],
            'slide_meta' => ['nullable', 'array'],
            'target_account_ids' => ['nullable', 'array', 'required_without:target_platforms'],
            'target_account_ids.*' => ['integer', 'exists:social_accounts,id'],
            'target_platforms' => ['nullable', 'array', 'required_without:target_account_ids'],
            'target_platforms.*' => ['string', 'in:instagram,facebook,linkedin,youtube,tiktok,twitter,threads,whatsapp'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => [Rule::exists('media_assets', 'id')->whereNull('purged_at')],
            'direct_files' => ['nullable', 'array', 'max:10'],
            'direct_files.*' => ['file', 'extensions:'.MediaLibraryController::ALLOWED_EXTENSIONS, "max:{$maxKb}"],
            'scheduled_at' => ['nullable', 'required_if:action,schedule', 'date'],
            'action' => ['required', 'in:draft,submit,schedule,publish_now'],
            'variants' => ['nullable', 'array'],
            'variants.*' => ['array'],
            'variants.*.custom_title' => ['nullable', 'string', 'max:255'],
            'variants.*.custom_caption' => ['nullable', 'string'],
            'variants.*.custom_hashtags' => ['nullable', 'string'],
            'variants.*.settings' => ['nullable', 'array'],
            'variants.*.settings.*' => ['nullable'],
            'variants.*.settings.cta_url' => ['nullable', 'url:http,https', 'max:500'],
            'variants.*.settings.link_attachment' => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    /**
     * Resolve exact target accounts & enforce format compatibility rules.
     *
     * @return array{account_ids: array<int>, platform_slugs: array<string>, accounts: Collection}
     */
    private function resolveTargetDestinationsAndValidate(
        Request $request,
        array $validated,
        array $mediaIds,
        string $action
    ): array {
        $rawAccountIds = array_values(array_unique(array_filter(array_map('intval', $validated['target_account_ids'] ?? []))));
        $rawPlatforms = array_values(array_unique(array_filter($validated['target_platforms'] ?? [])));

        if (! empty($rawAccountIds)) {
            $accounts = SocialAccount::whereIn('id', $rawAccountIds)->orderBy('id')->get();
            $platformSlugs = $accounts->pluck('platform_slug')->unique()->values()->all();
        } else {
            $accounts = SocialAccount::whereIn('platform_slug', $rawPlatforms)
                ->orderByRaw("CASE connection_status WHEN 'connected' THEN 0 WHEN 'expiring' THEN 1 ELSE 2 END")
                ->orderByRaw('CASE WHEN connected_by IS NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('id')
                ->get()
                ->unique('platform_slug')
                ->values();
            $platformSlugs = $rawPlatforms;
            $rawAccountIds = $accounts->pluck('id')->all();
        }

        if (empty($platformSlugs)) {
            throw ValidationException::withMessages([
                'target_account_ids' => 'Select at least one destination account or channel.',
            ]);
        }

        $explicitContentType = $request->filled('content_type') ? (string) $validated['content_type'] : null;
        if ($explicitContentType !== null) {
            $mediaAssets = $mediaIds
                ? MediaAsset::whereNull('purged_at')->whereIn('id', $mediaIds)->get()
                    ->sortBy(fn ($a) => array_search($a->id, $mediaIds))
                    ->values()
                : collect();

            $variants = $validated['variants'] ?? [];
            $compatErrors = [];
            foreach ($accounts as $account) {
                $v = $variants['account_'.$account->id] ?? $variants[$account->platform_slug] ?? [];
                $settings = is_array($v['settings'] ?? null) ? $v['settings'] : [];
                $cap = trim((string) (($v['custom_caption'] ?? '') !== '' ? $v['custom_caption'] : ($validated['default_caption'] ?? '')));
                $tags = trim((string) (($v['custom_hashtags'] ?? '') !== '' ? $v['custom_hashtags'] : ($validated['default_hashtags'] ?? '')));
                $title = trim((string) (($v['custom_title'] ?? '') !== '' ? $v['custom_title'] : ($validated['title'] ?? '')));

                $eval = $this->compatibility->evaluateAccount(
                    $account,
                    $explicitContentType,
                    $mediaAssets,
                    $settings,
                    trim($cap.' '.$tags),
                    $title
                );

                if ($eval['compatibility'] === 'unsupported') {
                    $compatErrors[] = "{$account->account_name} ({$eval['platform_name']}): {$eval['reason']}";
                } elseif ($action !== 'draft' && ! empty($eval['errors'])) {
                    foreach ($eval['errors'] as $err) {
                        $compatErrors[] = "{$account->account_name} ({$eval['platform_name']}): {$err}";
                    }
                }
            }

            if (! empty($compatErrors)) {
                throw ValidationException::withMessages([
                    'target_account_ids' => implode(' ', array_slice(array_unique($compatErrors), 0, 4)),
                ]);
            }
        }

        return [
            'account_ids' => $rawAccountIds,
            'platform_slugs' => $platformSlugs,
            'accounts' => $accounts,
        ];
    }

    private function persistContentMediaAndVariants(
        Content $content,
        array $mediaIds,
        array $validated,
        array $targetAccounts,
        array $platformSlugs
    ): void {
        $rawSlideMeta = is_array($validated['slide_meta'] ?? null) ? $validated['slide_meta'] : [];

        ContentMedia::where('content_id', $content->id)->delete();
        foreach ($mediaIds as $idx => $mediaId) {
            $metaForSlide = $rawSlideMeta[(string) $mediaId] ?? $rawSlideMeta[$mediaId] ?? null;
            $cleanSlideMeta = null;
            if (is_array($metaForSlide)) {
                $cleanSlideMeta = array_filter([
                    'caption' => isset($metaForSlide['caption']) ? mb_substr(trim((string) $metaForSlide['caption']), 0, 300) : null,
                    'alt' => isset($metaForSlide['alt']) ? mb_substr(trim((string) $metaForSlide['alt']), 0, 300) : null,
                    'crop_preset' => isset($metaForSlide['crop_preset']) ? mb_substr(trim((string) $metaForSlide['crop_preset']), 0, 32) : null,
                ], fn ($v) => $v !== null && $v !== '');
            }

            ContentMedia::create([
                'content_id' => $content->id,
                'media_asset_id' => $mediaId,
                'sort_order' => $idx,
                'slide_meta' => ! empty($cleanSlideMeta) ? $cleanSlideMeta : null,
            ]);
        }

        ContentPlatformVariant::where('content_id', $content->id)->delete();
        $variants = $validated['variants'] ?? [];
        if (empty($variants)) {
            return;
        }

        $savedAccountKeys = [];
        foreach ($targetAccounts as $account) {
            $accountKey = 'account_'.$account->id;
            $vData = $variants[$accountKey] ?? $variants[$account->platform_slug] ?? null;
            if (! is_array($vData)) {
                continue;
            }
            ContentPlatformVariant::create([
                'content_id' => $content->id,
                'social_account_id' => $account->id,
                'platform_slug' => $account->platform_slug,
                'custom_title' => $vData['custom_title'] ?? null,
                'custom_caption' => $vData['custom_caption'] ?? null,
                'custom_hashtags' => $vData['custom_hashtags'] ?? null,
                'platform_settings' => $vData['settings'] ?? null,
            ]);
            $savedAccountKeys[] = $accountKey;
            $savedAccountKeys[] = $account->platform_slug;
        }

        // Preserve platform-keyed variants when legacy payload has no matching SocialAccount row
        foreach ($variants as $key => $vData) {
            if (! is_string($key) || str_starts_with($key, 'account_') || in_array($key, $savedAccountKeys, true)) {
                continue;
            }
            if (in_array($key, $platformSlugs, true) && is_array($vData)) {
                ContentPlatformVariant::create([
                    'content_id' => $content->id,
                    'social_account_id' => null,
                    'platform_slug' => $key,
                    'custom_title' => $vData['custom_title'] ?? null,
                    'custom_caption' => $vData['custom_caption'] ?? null,
                    'custom_hashtags' => $vData['custom_hashtags'] ?? null,
                    'platform_settings' => $vData['settings'] ?? null,
                ]);
            }
        }
    }

    private function sanitizeStudioMeta(?array $rawMeta, bool $ffmpegAvailable): ?array
    {
        if (! is_array($rawMeta) || empty($rawMeta)) {
            return null;
        }
        $clean = $rawMeta;
        if (! $ffmpegAvailable) {
            unset($clean['video_trim']);
        } elseif (isset($clean['video_trim']) && is_array($clean['video_trim'])) {
            $start = max(0.0, (float) ($clean['video_trim']['start'] ?? 0));
            $end = (float) ($clean['video_trim']['end'] ?? 0);
            if ($end <= $start) {
                unset($clean['video_trim']);
            } else {
                $clean['video_trim'] = ['start' => $start, 'end' => $end];
            }
        }

        return empty($clean) ? null : $clean;
    }

    private function dispatchVideoTrimIfRequested(Content $content, array $mediaIds, ?array $studioMeta, bool $ffmpegAvailable): void
    {
        if (! $ffmpegAvailable || empty($mediaIds) || empty($studioMeta['video_trim']) || ! is_array($studioMeta['video_trim'])) {
            return;
        }

        $start = max(0.0, (float) ($studioMeta['video_trim']['start'] ?? 0));
        $end = (float) ($studioMeta['video_trim']['end'] ?? 0);
        if ($end <= $start) {
            return;
        }

        $videoAsset = MediaAsset::whereNull('purged_at')->whereIn('id', $mediaIds)->get()->first(fn ($m) => $m->is_video);
        if (! $videoAsset) {
            return;
        }

        TrimMediaJob::dispatch($content->id, $videoAsset->id, $start, $end);
    }

    private function parseWorkspaceSchedule(?string $raw): ?Carbon
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        $workspaceTz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');

        return Carbon::parse($raw, $workspaceTz)->setTimezone(config('app.timezone', 'UTC'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Content::class);

        $maxKb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100)) * 1024;
        $validated = $request->validate($this->contentValidationRules($maxKb));

        $user = auth()->user();
        $action = $request->input('action');
        ['effectiveAction' => $effectiveAction, 'status' => $status, 'autoApproved' => $autoApproved] = $this->resolveSubmissionWorkflow(
            $user,
            $action,
            $validated['scheduled_at'] ?? null
        );

        $mediaIds = array_map('intval', $validated['media_ids'] ?? []);
        $newlyUploadedAssets = [];
        try {
            if ($request->hasFile('direct_files')) {
                Gate::authorize('create', MediaAsset::class);
                foreach ($request->file('direct_files') as $uploaded) {
                    $asset = $this->mediaManager->storeAsset($uploaded, null, $user->id);
                    $newlyUploadedAssets[] = $asset;
                    $mediaIds[] = $asset->id;
                }
            }
        } catch (\RuntimeException $e) {
            foreach ($newlyUploadedAssets as $cleanup) {
                $this->mediaManager->deleteAsset($cleanup, force: true);
            }

            return back()->withInput()->withErrors(['direct_files' => $e->getMessage()]);
        }
        $mediaIds = array_values(array_unique(array_filter($mediaIds)));

        $resolvedTargets = $this->resolveTargetDestinationsAndValidate($request, $validated, $mediaIds, $effectiveAction);

        $scheduledUtc = ($status === 'scheduled' && ! empty($validated['scheduled_at']))
            ? $this->parseWorkspaceSchedule($validated['scheduled_at'])
            : null;
        $ffmpegAvailable = app(MediaProcessor::class)->hasFfmpeg();
        $cleanStudioMeta = $this->sanitizeStudioMeta($validated['studio_meta'] ?? null, $ffmpegAvailable);

        try {
            $content = DB::transaction(function () use ($validated, $user, $status, $effectiveAction, $autoApproved, $mediaIds, $scheduledUtc, $resolvedTargets, $request, $cleanStudioMeta) {
                $isApprovedState = in_array($status, ['scheduled', 'publishing'], true);

                $content = Content::create([
                    'user_id' => $user->id,
                    'campaign_id' => $validated['campaign_id'] ?? null,
                    'category_id' => $validated['category_id'] ?? null,
                    'thumbnail_media_id' => $validated['thumbnail_media_id'] ?? null,
                    'content_type' => $request->filled('content_type') ? $validated['content_type'] : null,
                    'title' => $validated['title'],
                    'default_caption' => $validated['default_caption'] ?? '',
                    'default_hashtags' => $validated['default_hashtags'] ?? '',
                    'internal_notes' => $validated['internal_notes'] ?? null,
                    'studio_meta' => $cleanStudioMeta,
                    'target_platforms' => $resolvedTargets['platform_slugs'],
                    'target_account_ids' => $resolvedTargets['account_ids'],
                    'status' => $status,
                    'scheduled_at' => $scheduledUtc,
                    'approved_by' => $isApprovedState ? $user->id : null,
                    'approved_at' => $isApprovedState ? now() : null,
                ]);

                if (! empty($mediaIds)) {
                    MediaAsset::whereIn('id', $mediaIds)->increment('usage_count');
                }

                $this->persistContentMediaAndVariants(
                    $content,
                    $mediaIds,
                    $validated,
                    $resolvedTargets['accounts']->all(),
                    $resolvedTargets['platform_slugs']
                );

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
        } catch (\Throwable $e) {
            foreach ($newlyUploadedAssets as $cleanup) {
                $this->mediaManager->deleteAsset($cleanup, force: true);
            }
            throw $e;
        }

        $this->dispatchVideoTrimIfRequested($content, $mediaIds, $cleanStudioMeta, $ffmpegAvailable);

        // Trigger publishing dispatch if action is publish_now or schedule (including auto-approved)
        if ($effectiveAction === 'publish_now') {
            $dispatchResult = $this->publishingManager->dispatchContent($content, immediate: true);
            if (! ($dispatchResult['success'] ?? false)) {
                return redirect()->route('publishing.queue')->with(
                    'error',
                    $dispatchResult['message'] ?? "Could not dispatch '{$content->title}' because no selected social account is connected."
                );
            }
            $msg = $autoApproved
                ? "Post '{$content->title}' auto-approved and queued for immediate publishing."
                : "Post '{$content->title}' enqueued for immediate publishing.";

            return redirect()->route('publishing.queue')->with('success', $msg);
        } elseif ($effectiveAction === 'schedule') {
            $dispatchResult = $this->publishingManager->dispatchContent($content, immediate: false);
            if (! ($dispatchResult['success'] ?? false)) {
                return redirect()->route('calendar.index')->with(
                    'error',
                    $dispatchResult['message'] ?? "Could not schedule '{$content->title}' because no selected social account is connected."
                );
            }
            $tz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
            $formattedTime = $content->scheduled_at ? $content->scheduled_at->copy()->timezone($tz)->format('M d, Y h:i A') : 'scheduled time';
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

        if (! $user->hasAnyRole(['Super Admin', 'Admin']) && ! $autoApprove && in_array($action, ['schedule', 'publish_now'], true)) {
            abort(403, 'Creators cannot publish or schedule posts directly. Content must be submitted for Admin approval.');
        }

        $autoApproved = false;
        $effectiveAction = $action;

        if (! $user->hasAnyRole(['Super Admin', 'Admin']) && $autoApprove && in_array($action, ['submit', 'schedule', 'publish_now'], true)) {
            $autoApproved = true;
            if ($action === 'submit') {
                $effectiveAction = ! empty($scheduledAt) ? 'schedule' : 'publish_now';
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

        $content->load(['media', 'platformVariants', 'campaign', 'category', 'thumbnailMedia', 'statusHistories.user', 'approvals.reviewer']);

        return view('content.composer', $this->composerDependencies($request, $content));
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        Gate::authorize('update', $content);

        $maxKb = max(5, (int) SystemSetting::get('max_upload_size_mb', 100)) * 1024;
        $validated = $request->validate($this->contentValidationRules($maxKb));

        $user = auth()->user();
        $action = $request->input('action');
        if ($content->status === 'published' && $action !== 'draft') {
            return back()->with('error', 'Already published posts cannot be moved back into submission or scheduling.');
        }

        ['effectiveAction' => $effectiveAction, 'status' => $resolvedStatus, 'autoApproved' => $autoApproved] = $this->resolveSubmissionWorkflow(
            $user,
            $action,
            $validated['scheduled_at'] ?? ($content->scheduled_at?->toDateTimeString())
        );

        $oldStatus = $content->status;
        $newStatus = $action === 'draft' ? $oldStatus : $resolvedStatus;

        $uploadedMediaIds = [];
        $newlyUploadedAssets = [];
        try {
            if ($request->hasFile('direct_files')) {
                Gate::authorize('create', MediaAsset::class);
                foreach ($request->file('direct_files') as $uploaded) {
                    $asset = $this->mediaManager->storeAsset($uploaded, null, $user->id);
                    $newlyUploadedAssets[] = $asset;
                    $uploadedMediaIds[] = $asset->id;
                }
            }
        } catch (\RuntimeException $e) {
            foreach ($newlyUploadedAssets as $cleanup) {
                $this->mediaManager->deleteAsset($cleanup, force: true);
            }

            return back()->withInput()->withErrors(['direct_files' => $e->getMessage()]);
        }

        $newMediaIds = array_values(array_unique(array_merge(
            array_map('intval', $validated['media_ids'] ?? []),
            $uploadedMediaIds
        )));

        $resolvedTargets = $this->resolveTargetDestinationsAndValidate($request, $validated, $newMediaIds, $effectiveAction);

        $scheduledUtc = ($newStatus === 'scheduled' && ! empty($validated['scheduled_at']))
            ? $this->parseWorkspaceSchedule($validated['scheduled_at'])
            : $content->scheduled_at;
        $ffmpegAvailable = app(MediaProcessor::class)->hasFfmpeg();
        $cleanStudioMeta = $request->has('studio_meta')
            ? $this->sanitizeStudioMeta($validated['studio_meta'] ?? null, $ffmpegAvailable)
            : $content->studio_meta;

        try {
            DB::transaction(function () use ($content, $validated, $user, $newStatus, $oldStatus, $effectiveAction, $autoApproved, $newMediaIds, $scheduledUtc, $resolvedTargets, $request, $cleanStudioMeta) {
                $isApprovedState = in_array($newStatus, ['scheduled', 'publishing'], true);

                $content->update([
                    'campaign_id' => $validated['campaign_id'] ?? null,
                    'category_id' => $validated['category_id'] ?? null,
                    'thumbnail_media_id' => $validated['thumbnail_media_id'] ?? $content->thumbnail_media_id,
                    'content_type' => $request->filled('content_type') ? $validated['content_type'] : $content->content_type,
                    'title' => $validated['title'],
                    'default_caption' => $validated['default_caption'] ?? '',
                    'default_hashtags' => $validated['default_hashtags'] ?? '',
                    'internal_notes' => $validated['internal_notes'] ?? null,
                    'studio_meta' => $cleanStudioMeta,
                    'target_platforms' => $resolvedTargets['platform_slugs'],
                    'target_account_ids' => $resolvedTargets['account_ids'],
                    'status' => $newStatus,
                    'scheduled_at' => $scheduledUtc,
                    'approved_by' => $isApprovedState ? ($content->approved_by ?? $user->id) : $content->approved_by,
                    'approved_at' => $isApprovedState ? ($content->approved_at ?? now()) : $content->approved_at,
                ]);

                // Sync media attachments usage counts
                $currentMediaIds = $content->media->pluck('id')->toArray();

                $removed = array_diff($currentMediaIds, $newMediaIds);
                if (! empty($removed)) {
                    MediaAsset::whereIn('id', $removed)->where('usage_count', '>', 0)->decrement('usage_count');
                }

                $added = array_diff($newMediaIds, $currentMediaIds);
                if (! empty($added)) {
                    MediaAsset::whereIn('id', $added)->increment('usage_count');
                }

                $this->persistContentMediaAndVariants(
                    $content,
                    $newMediaIds,
                    $validated,
                    $resolvedTargets['accounts']->all(),
                    $resolvedTargets['platform_slugs']
                );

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
        } catch (\Throwable $e) {
            foreach ($newlyUploadedAssets as $cleanup) {
                $this->mediaManager->deleteAsset($cleanup, force: true);
            }
            throw $e;
        }

        if ($request->has('studio_meta')) {
            $this->dispatchVideoTrimIfRequested($content, $newMediaIds, $cleanStudioMeta, $ffmpegAvailable);
        }

        if ($effectiveAction === 'publish_now') {
            $dispatchResult = $this->publishingManager->dispatchContent($content, immediate: true);
            if (! ($dispatchResult['success'] ?? false)) {
                return redirect()->route('publishing.queue')->with(
                    'error',
                    $dispatchResult['message'] ?? "Could not dispatch '{$content->title}' because no selected social account is connected."
                );
            }
            $msg = $autoApproved
                ? "Post '{$content->title}' auto-approved and queued for immediate publishing."
                : "Post '{$content->title}' updated and enqueued for immediate publishing.";

            return redirect()->route('publishing.queue')->with('success', $msg);
        } elseif ($effectiveAction === 'schedule') {
            $dispatchResult = $this->publishingManager->dispatchContent($content, immediate: false);
            if (! ($dispatchResult['success'] ?? false)) {
                return redirect()->route('calendar.index')->with(
                    'error',
                    $dispatchResult['message'] ?? "Could not schedule '{$content->title}' because no selected social account is connected."
                );
            }
            $tz = (string) SystemSetting::get('app_timezone', 'Asia/Kolkata');
            $formattedTime = $content->scheduled_at ? $content->scheduled_at->copy()->timezone($tz)->format('M d, Y h:i A') : 'scheduled time';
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
        if (! empty($mediaIds)) {
            MediaAsset::whereIn('id', $mediaIds)->where('usage_count', '>', 0)->decrement('usage_count');
        }

        // Cancel any pending/scheduled publishing jobs for deleted content cleanly
        $content->publishingJobs()
            ->whereIn('status', ['queued', 'scheduled', 'processing', 'failed'])
            ->update(['status' => 'cancelled', 'locked_at' => null]);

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
        Gate::authorize('viewAny', Content::class);

        $user = auth()->user();
        $query = Content::with(['media', 'category', 'campaign'])
            ->where('status', 'draft')
            ->latest();

        if (! $user->hasAnyRole(['Super Admin', 'Admin'])) {
            $query->where('user_id', $user->id);
        }

        $drafts = $query->paginate(12);

        return view('content.drafts', compact('drafts'));
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'action' => ['required', 'in:submit,draft,delete'],
            'content_ids' => ['required', 'array', 'min:1'],
            'content_ids.*' => ['integer', 'exists:contents,id'],
        ]);

        $action = $validated['action'];
        $items = Content::with('media')->whereIn('id', $validated['content_ids'])->get();
        $processed = 0;
        $skipped = 0;

        foreach ($items as $item) {
            if ($action === 'delete') {
                if (Gate::denies('delete', $item)) {
                    $skipped++;

                    continue;
                }
                $mediaIds = $item->media->pluck('id')->toArray();
                if (! empty($mediaIds)) {
                    MediaAsset::whereIn('id', $mediaIds)->where('usage_count', '>', 0)->decrement('usage_count');
                }
                $item->publishingJobs()
                    ->whereIn('status', ['queued', 'scheduled', 'processing', 'failed'])
                    ->update(['status' => 'cancelled', 'locked_at' => null]);

                ActivityLog::create([
                    'user_id' => $user->id,
                    'event' => 'content_deleted',
                    'description' => "Deleted content '{$item->title}' via bulk action.",
                    'subject_type' => Content::class,
                    'subject_id' => $item->id,
                ]);
                $item->delete();
                $processed++;

                continue;
            }

            if (Gate::denies('update', $item)) {
                $skipped++;

                continue;
            }

            if ($action === 'draft') {
                if ($item->status === 'published') {
                    $skipped++;

                    continue;
                }
                $item->publishingJobs()
                    ->whereIn('status', ['queued', 'scheduled', 'failed'])
                    ->update(['status' => 'cancelled', 'locked_at' => null]);
                $item->update([
                    'status' => 'draft',
                    'scheduled_at' => null,
                ]);
                $processed++;

                continue;
            }

            // submit
            if (in_array($item->status, ['published', 'publishing'], true)
                || (empty($item->target_platforms) && empty($item->target_account_ids))) {
                $skipped++;

                continue;
            }

            $autoApproved = $user->hasAnyRole(['Super Admin', 'Admin']) || SystemSetting::isAutoApproveEnabled();
            if ($autoApproved) {
                $item->update([
                    'status' => 'publishing',
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);
                $this->publishingManager->dispatchContent($item, immediate: false);
            } else {
                $item->update(['status' => 'submitted']);
            }
            $processed++;
        }

        ShellCache::forgetGlobal();

        $label = match ($action) {
            'submit' => 'Queued / submitted',
            'draft' => 'Moved to Draft',
            'delete' => 'Deleted',
        };
        $msg = "{$label} {$processed} content item(s).";
        if ($skipped > 0) {
            $msg .= " {$skipped} item(s) skipped (permissions, published state, or missing channels).";
        }

        return back()->with($processed > 0 ? 'success' : 'warning', $msg);
    }
}
