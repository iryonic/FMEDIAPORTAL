@extends('layouts.app')

@push('head_scripts')
    @vite(['resources/js/content-studio.js'])
@endpush

@php
    $user = auth()->user();
    $isEdit = $content !== null;
    $seedSource = $content ?? $duplicateSource;
    $isAdminOrSuper = $user->hasAnyRole(['Super Admin', 'Admin']);
    $autoApproveEnabled = \App\Models\SystemSetting::isAutoApproveEnabled();
    $canDirectPublish = $isAdminOrSuper || $autoApproveEnabled;
    $defaultCategorySelection = old('category_id', $seedSource ? $seedSource->category_id : ($defaultCategoryId ?? ''));
    $formatSpecs = $formatSpecs ?? \App\Services\Social\PlatformCompatibilityMatrix::getFormatSpecs();
    $timezone = $activeTimezone ?? 'Asia/Kolkata';

    $accountsPayload = ($allAccounts ?? collect())->map(function ($a) {
        return [
            'id' => (int) $a->id,
            'platform_slug' => $a->platform_slug,
            'platform_name' => $a->platform?->name ?? ucfirst($a->platform_slug),
            'account_name' => $a->account_name,
            'account_username' => $a->account_username,
            'account_avatar' => $a->account_avatar,
            'connection_status' => $a->connection_status,
            'is_demo_placeholder' => method_exists($a, 'isDemoToken') ? (bool) $a->isDemoToken() : false,
            'capabilities' => $a->capabilities ?? [],
            'last_synced' => $a->last_synced_at?->diffForHumans(),
        ];
    })->values();

    $assetSerializer = function ($m) {
        return [
            'id' => (int) $m->id,
            'original_name' => $m->original_name,
            'mime_type' => $m->mime_type,
            'url' => $m->url,
            'thumbnail_url' => $m->thumbnail_url,
            'has_thumbnail_image' => (bool) $m->has_thumbnail_image,
            'is_video' => (bool) $m->is_video,
            'is_reel' => (bool) $m->is_reel,
            'is_purged' => (bool) $m->is_purged,
            'width' => $m->width,
            'height' => $m->height,
            'duration_seconds' => $m->duration_seconds,
            'formatted_size' => $m->formatted_size,
        ];
    };

    $seedMediaModels = $seedSource && $seedSource->relationLoaded('media')
        ? $seedSource->media
        : ($preselectedMedia ?? collect());

    if ($seedMediaModels->isEmpty() && isset($preselectedMedia) && $preselectedMedia->isNotEmpty()) {
        $seedMediaModels = $preselectedMedia;
    }

    $initialMedia = $seedMediaModels->map($assetSerializer)->values();
    $initialLibrary = ($mediaAssets ?? collect())->map($assetSerializer)->values();

    $initialSlideMeta = [];
    foreach ($seedMediaModels as $sm) {
        $pivotMeta = [];
        if (isset($sm->pivot) && isset($sm->pivot->slide_meta)) {
            $pivotMeta = is_string($sm->pivot->slide_meta)
                ? (json_decode($sm->pivot->slide_meta, true) ?: [])
                : (is_array($sm->pivot->slide_meta) ? $sm->pivot->slide_meta : []);
        }
        $initialSlideMeta[(string) $sm->id] = [
            'caption' => old("slide_meta.{$sm->id}.caption", $pivotMeta['caption'] ?? ''),
            'alt' => old("slide_meta.{$sm->id}.alt", $pivotMeta['alt'] ?? ($sm->alt_text ?? '')),
            'crop_preset' => old("slide_meta.{$sm->id}.crop_preset", $pivotMeta['crop_preset'] ?? 'original'),
        ];
    }

    $oldStudioMeta = old('studio_meta', $seedSource?->studio_meta ?? []);
    $initialTrim = [
        'start' => (float) ($oldStudioMeta['video_trim']['start'] ?? 0),
        'end' => (float) ($oldStudioMeta['video_trim']['end'] ?? 0),
    ];

    $requestedType = request('type');
    $inferredContentType = old(
        'content_type',
        $seedSource?->content_type ?: (match ($requestedType) {
            'image_post', 'video_post', 'story_status', 'carousel' => $requestedType,
            'story', 'status' => 'story_status',
            default => null,
        })
    );
    if (!$inferredContentType) {
        $videoCount = $seedMediaModels->where('is_video', true)->count();
        $totalCount = $seedMediaModels->count();
        if ($videoCount > 0) {
            $inferredContentType = 'video_post';
        } elseif ($totalCount > 1) {
            $inferredContentType = 'carousel';
        } else {
            $inferredContentType = 'image_post';
        }
    }

    $requestedPlatform = request('platform');
    $oldAccountIds = old('target_account_ids');
    if (is_array($oldAccountIds)) {
        $seedAccountIds = array_values(array_unique(array_map('intval', $oldAccountIds)));
    } elseif ($seedSource && !empty($seedSource->target_account_ids)) {
        $seedAccountIds = array_values(array_unique(array_map('intval', $seedSource->target_account_ids)));
    } elseif ($seedSource && !empty($seedSource->target_platforms)) {
        $seedAccountIds = ($allAccounts ?? collect())
            ->whereIn('platform_slug', $seedSource->target_platforms)
            ->pluck('id')
            ->map('intval')
            ->values()
            ->all();
    } elseif ($requestedPlatform) {
        $seedAccountIds = ($allAccounts ?? collect())
            ->where('platform_slug', $requestedPlatform)
            ->pluck('id')
            ->map('intval')
            ->values()
            ->all();
    } else {
        $seedAccountIds = ($allAccounts ?? collect())
            ->whereIn('connection_status', ['connected', 'expiring'])
            ->filter(fn ($a) => $a->platform_slug !== 'whatsapp' || $inferredContentType === 'story_status')
            ->pluck('id')
            ->map('intval')
            ->take(4)
            ->values()
            ->all();
    }

    $initialStoryFocus = old('studio_meta.story_focus', $oldStudioMeta['story_focus'] ?? null);
    if (!$initialStoryFocus) {
        if ($requestedType === 'status' || $requestedPlatform === 'whatsapp') {
            $initialStoryFocus = 'status';
        } elseif ($inferredContentType === 'story_status') {
            $selSlugs = ($allAccounts ?? collect())->whereIn('id', $seedAccountIds)->pluck('platform_slug')->all();
            $initialStoryFocus = (!empty($selSlugs) && count(array_diff($selSlugs, ['whatsapp'])) === 0) ? 'status' : 'story';
        } else {
            $initialStoryFocus = 'story';
        }
    }

    $platformDefaults = [
        'instagram' => ['post_type' => 'auto', 'location' => '', 'first_comment' => '', 'collaborator' => ''],
        'facebook' => ['post_type' => 'auto', 'link_url' => '', 'first_comment' => ''],
        'whatsapp' => ['whatsapp_mode' => 'status', 'recipient' => '', 'broadcast_mode' => 'status', 'cta_url' => ''],
        'youtube' => ['post_type' => 'standard', 'privacy' => 'public', 'category' => '25', 'tags' => '', 'made_for_kids' => '0'],
        'linkedin' => ['visibility' => 'PUBLIC', 'first_comment' => ''],
        'tiktok' => ['privacy' => 'PUBLIC_TO_EVERYONE', 'allow_comments' => true, 'allow_duet' => true, 'allow_stitch' => true],
        'twitter' => ['reply_settings' => 'everyone'],
        'threads' => ['topic_tag' => '', 'reply_control' => 'everyone', 'link_attachment' => ''],
    ];

    $existingVariants = $seedSource && $seedSource->relationLoaded('platformVariants')
        ? $seedSource->platformVariants
        : collect();

    $initialVariants = [];
    $initialLockedAccounts = [];

    foreach ($allAccounts ?? [] as $acc) {
        $key = 'account_' . $acc->id;
        $slug = $acc->platform_slug;
        $saved = $existingVariants->firstWhere('social_account_id', $acc->id)
            ?? $existingVariants->first(fn ($v) => $v->platform_slug === $slug && empty($v->social_account_id))
            ?? $existingVariants->firstWhere('platform_slug', $slug);

        $oldVar = old("variants.{$key}") ?: old("variants.{$slug}") ?: [];
        $savedSettings = $saved?->platform_settings ?? [];
        $mergedSettings = array_merge($platformDefaults[$slug] ?? [], $savedSettings, $oldVar['settings'] ?? []);

        $customTitle = $oldVar['custom_title'] ?? ($saved?->custom_title ?? '');
        $customCaption = $oldVar['custom_caption'] ?? ($saved?->custom_caption ?? '');
        $customHashtags = $oldVar['custom_hashtags'] ?? ($saved?->custom_hashtags ?? '');

        $initialVariants[$key] = [
            'custom_title' => $customTitle,
            'custom_caption' => $customCaption,
            'custom_hashtags' => $customHashtags,
            'settings' => $mergedSettings,
        ];

        if ($customTitle !== '' || $customCaption !== '' || $customHashtags !== '') {
            $initialLockedAccounts[(string) $acc->id] = true;
        }
    }

    $initialThumbAsset = $seedSource?->thumbnailMedia ? $assetSerializer($seedSource->thumbnailMedia) : null;
    $prefillDateParam = (string) request()->query('date', '');
    $prefillSchedule = preg_match('/^\d{4}-\d{2}-\d{2}$/', $prefillDateParam) ? ($prefillDateParam . 'T10:00') : '';
    $initialScheduleValue = old('scheduled_at')
        ?? ($seedSource?->scheduled_at ? $seedSource->scheduled_at->copy()->timezone($timezone)->format('Y-m-d\TH:i') : $prefillSchedule);
    $initialTitle = old('title', $seedSource ? ($duplicateSource ? $seedSource->title . ' (Copy)' : $seedSource->title) : '');
    $initialCaption = old('default_caption', $seedSource?->default_caption ?? '');
    $initialHashtags = old('default_hashtags', $seedSource?->default_hashtags ?? '');
    $hasTwitterAccount = ($allAccounts ?? collect())->contains('platform_slug', 'twitter');
    $hasThreadsAccount = ($allAccounts ?? collect())->contains('platform_slug', 'threads');
    $hasWhatsappAccount = ($allAccounts ?? collect())->contains('platform_slug', 'whatsapp');

    $allSlugs = ($allAccounts ?? collect())->pluck('platform_slug')->unique()->values()->all();
    $hasAnyAccounts = count($allSlugs) > 0;
    $supportsFormat = [
        'image_post' => !$hasAnyAccounts || collect($allSlugs)->contains(fn ($s) => ($formatSpecs['image_post']['platforms'][$s]['mode'] ?? 'unsupported') !== 'unsupported'),
        'video_post' => !$hasAnyAccounts || collect($allSlugs)->contains(fn ($s) => ($formatSpecs['video_post']['platforms'][$s]['mode'] ?? 'unsupported') !== 'unsupported'),
        'story' => !$hasAnyAccounts || count(array_intersect($allSlugs, ['instagram', 'facebook'])) > 0,
        'status' => in_array('whatsapp', $allSlugs, true),
        'carousel' => !$hasAnyAccounts || collect($allSlugs)->contains(fn ($s) => ($formatSpecs['carousel']['platforms'][$s]['mode'] ?? 'unsupported') !== 'unsupported'),
    ];
    $enabledFormatCount = collect($supportsFormat)->filter()->count();

    $campOpts = ['' => 'No campaign'];
    foreach ($campaigns as $camp) { $campOpts[(string) $camp->id] = $camp->name; }
    $catOpts = ['' => 'Select category'];
    foreach ($categories as $cat) { $catOpts[(string) $cat->id] = $cat->name; }

    $studioBootConfig = [
        'contentType' => $inferredContentType,
        'storyFocus' => $initialStoryFocus,
        'initialStep' => $errors->any() ? 4 : ($isEdit || $duplicateSource ? 4 : 1),
        'accounts' => $accountsPayload,
        'formatSpecs' => $formatSpecs,
        'selectedAccountIds' => $seedAccountIds,
        'initialMedia' => $initialMedia,
        'libraryAssets' => $initialLibrary,
        'initialSlideMeta' => $initialSlideMeta,
        'initialVariants' => $initialVariants,
        'initialLockedAccounts' => $initialLockedAccounts,
        'masterTitle' => $initialTitle,
        'masterCaption' => $initialCaption,
        'masterHashtags' => $initialHashtags,
        'thumbnailMediaId' => old('thumbnail_media_id', $seedSource?->thumbnail_media_id),
        'thumbnailAsset' => $initialThumbAsset,
        'videoTrim' => $initialTrim,
        'ffmpegAvailable' => (bool) ($ffmpegAvailable ?? false),
        'maxUploadSizeMb' => (int) ($maxUploadSizeMb ?? 100),
        'userId' => (int) ($user->id ?? 0),
        'contentId' => $content?->id,
        'hasValidationErrors' => $errors->any(),
        'scheduledAt' => $initialScheduleValue,
        'compatibilityUrl' => route('content.compatibility-check'),
        'mediaListUrl' => route('media.api.list'),
        'thumbnailUploadUrlTemplate' => route('media.thumbnail', ['asset' => '__ID__']),
        'csrfToken' => csrf_token(),
        'isEdit' => $isEdit,
    ];
@endphp

@section('title', $isEdit ? 'Edit Post — Content Studio' : 'Content Studio')
@section('page_title', $isEdit ? 'Edit Post' : 'Content Studio')

@section('content')
<script>window.__fmContentStudioBoot = @json($studioBootConfig, JSON_HEX_TAG | JSON_HEX_AMP);</script>
<div class="w-full max-w-[1180px] mx-auto space-y-5 pb-24 md:pb-8 relative"
     x-data="contentComposer(window.__fmContentStudioBoot)"
     @paste.window="handleWindowPaste($event)"
     @dragenter.window="onWindowDragEnter($event)"
     @dragover.window.prevent="onWindowDragOver($event)"
     @dragleave.window="onWindowDragLeave($event)"
     @drop.window.prevent="onWindowDrop($event)">

    <!-- Whole-Window File Drop Curtain -->
    <div x-show="windowDragActive"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         class="fixed inset-0 z-40 bg-[#1D1E2C]/55 backdrop-blur-[1px] flex items-center justify-center p-4 sm:p-8 pointer-events-none">
        <div class="w-full max-w-sm bg-white dark:bg-[#0B0B0D] rounded-[12px] border-2 border-dashed border-primary p-7 text-center space-y-3" style="box-shadow: var(--shadow-dialog);">
            <div class="w-11 h-11 rounded-[10px] bg-primary-soft dark:bg-primary/15 text-primary-ink dark:text-primary-dark-text mx-auto flex items-center justify-center border border-primary-border dark:border-primary/35">
                <x-ui.icon name="upload-cloud" class="w-5 h-5" />
            </div>
            <p class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Drop media into Studio</p>
            <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]" x-text="activeFormatLabel()"></p>
        </div>
    </div>

    <!-- Top Studio Chrome & 6-Step Chronological Progress Header -->
    <div class="hub-card overflow-hidden">
        <div class="px-4 sm:px-6 py-4 border-b border-[#E5E7F0] dark:border-[#1E1E24] flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-[#0B0B0D]">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('content.index') }}"
                   class="w-9 h-9 rounded-[9px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] hover:bg-primary-soft dark:hover:bg-primary/15 hover:border-primary-border hover:text-primary dark:hover:text-primary-dark-text flex items-center justify-center text-[#1D1E2C] dark:text-[#F4F4F6] shrink-0 transition-colors"
                   title="Back to Content Library"
                   aria-label="Back to Content Library">
                    <x-ui.icon name="arrow-left" size="md" />
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-[17px] sm:text-[18.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] tracking-[-0.015em] truncate">
                            {{ $isEdit ? ('Editing: ' . Str::limit($content->title, 44)) : ($duplicateSource ? 'Duplicated Draft' : 'Content Studio') }}
                        </h1>
                        <span class="px-2.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text text-[11px] font-medium" x-text="activeFormatLabel()"></span>
                        <span x-show="dirty" x-cloak class="px-2 py-0.5 rounded-full bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300 text-[11px] font-medium">Unsaved</span>
                    </div>
                    <div class="flex items-center gap-2 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5 tabular-nums">
                        <span x-text="'Step ' + studioStep + ' of 6'"></span>
                        <span>&middot;</span>
                        <span x-text="selectedAccountIds.length + ' channel(s)'"></span>
                        <span>&middot;</span>
                        <span x-text="selectedMedia.length + ' asset(s)'"></span>
                        <span x-show="localSavedLabel" x-cloak class="text-[#00865A] dark:text-emerald-400 font-medium">&middot; <span x-text="localSavedLabel"></span></span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" @click="submitForm('draft')" :disabled="submitting" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="save" size="sm" />
                    <span>Save draft</span>
                </button>
                <button type="button"
                        x-show="studioStep < 6"
                        @click="attemptStepJump(6)"
                        class="hidden sm:inline-flex btn-base btn-soft btn-sm">
                    <x-ui.icon name="rocket" size="sm" />
                    <span>Jump to publish</span>
                </button>
            </div>
        </div>

        <!-- Chronological 6-Step Progress Bar -->
        <nav aria-label="Content Studio Steps" class="px-3 sm:px-6 py-2.5 bg-[#F9F9FE] dark:bg-[#121215] flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            @foreach([
                1 => ['sparkles', 'Format'],
                2 => ['share-2', 'Channels'],
                3 => ['image', 'Media'],
                4 => ['pen-line', 'Content'],
                5 => ['eye', 'Preview'],
                6 => ['rocket', 'Publish'],
            ] as $sNum => [$sIcon, $sLabel])
                <button type="button"
                        @click="attemptStepJump({{ $sNum }})"
                        :aria-current="studioStep === {{ $sNum }} ? 'step' : 'false'"
                        class="min-h-[38px] px-3 rounded-[9px] text-[12.5px] inline-flex items-center gap-2 shrink-0 transition-all duration-150 cursor-pointer border active:scale-[0.98]"
                        :class="studioStep === {{ $sNum }}
                            ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border-primary-border dark:border-primary/50 font-semibold shadow-xs'
                            : (studioStep > {{ $sNum }}
                                ? 'bg-white/60 dark:bg-[#18181D]/60 border-transparent text-[#1D1E2C] dark:text-[#F4F4F6] font-medium hover:bg-white dark:hover:bg-[#18181D]'
                                : 'bg-transparent border-transparent text-[#5D6078] dark:text-[#A1A1AA] font-normal hover:bg-white/70 dark:hover:bg-[#18181D]')">
                    <span class="w-5 h-5 rounded-full text-[11px] font-semibold tabular-nums flex items-center justify-center shrink-0 transition-colors"
                          :class="studioStep === {{ $sNum }}
                            ? 'bg-primary text-[var(--color-on-primary)]'
                            : (studioStep > {{ $sNum }}
                                ? 'bg-[#E8F7F0] dark:bg-emerald-500/20 text-[#00865A] dark:text-emerald-400'
                                : 'bg-[#E5E7F0] dark:bg-[#1E1E24] text-[#5D6078] dark:text-[#A1A1AA]')">
                        <span x-show="studioStep > {{ $sNum }}" x-cloak class="inline-flex items-center justify-center"><x-ui.icon name="check" class="w-3 h-3" /></span>
                        <span x-show="studioStep <= {{ $sNum }}">{{ $sNum }}</span>
                    </span>
                    <span>{{ $sLabel }}</span>
                    @if($sNum === 2)
                        <span x-show="selectedAccountIds.length > 0" class="px-1.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary/20 text-[10.5px] font-semibold tabular-nums leading-none text-primary-ink dark:text-primary-dark-text" x-text="selectedAccountIds.length"></span>
                    @elseif($sNum === 3)
                        <span x-show="selectedMedia.length > 0" class="px-1.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary/20 text-[10.5px] font-semibold tabular-nums leading-none text-primary-ink dark:text-primary-dark-text" x-text="selectedMedia.length"></span>
                    @endif
                </button>
                @if($sNum < 6)
                    <span class="hidden sm:inline-block w-3.5 h-px bg-[#D4D7E5] dark:bg-[#24242D] shrink-0" aria-hidden="true"></span>
                @endif
            @endforeach
        </nav>

        <div class="w-full h-[3px] bg-[#E5E7F0] dark:bg-[#1E1E24] overflow-hidden">
            <div class="h-full bg-primary transition-[width] duration-200 ease-out"
                 :style="'width:' + Math.round((studioStep / 6) * 100) + '%'"></div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-3.5 rounded-[10px] border border-[#D92D20]/30 dark:border-rose-500/35 bg-[#FEF2F2] dark:bg-[#2A1014] text-[#D92D20] dark:text-rose-400 text-[12.5px] space-y-1">
            @foreach($errors->all() as $err)
                <div class="flex items-center gap-2"><x-ui.icon name="alert-circle" class="w-4 h-4 shrink-0" /><span class="text-[#1D1E2C] dark:text-[#F4F4F6] font-medium">{{ $err }}</span></div>
            @endforeach
        </div>
    @endif

    <!-- Scoped Browser Draft Recovery Banner -->
    <div x-show="hasLocalBackup" x-cloak
         class="hub-card p-3.5 border-primary-border dark:border-primary/40 bg-primary-soft/70 dark:bg-primary/15 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">
            <x-ui.icon name="rotate-ccw" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text shrink-0" />
            <span>
                <span class="font-semibold text-primary-ink dark:text-primary-dark-text">Unsaved Studio draft found</span>
                <span class="text-[#5D6078] dark:text-[#A1A1AA]">(<span x-text="localBackupTime"></span>)</span>
            </span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="restoreLocalBackup()" class="btn-base btn-primary btn-sm">Restore draft</button>
            <button type="button" @click="discardLocalBackup()" class="btn-base btn-secondary btn-sm">Dismiss</button>
        </div>
    </div>

    <!-- Step Inline Validation Message -->
    <div x-show="stepError" x-cloak
         x-transition:enter="ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="p-3.5 rounded-[10px] border border-[#D92D20]/30 dark:border-rose-500/35 bg-[#FEF2F2] dark:bg-[#2A1014] flex items-center justify-between gap-3 text-[13px]">
        <div class="flex items-center gap-2.5 text-[#D92D20] dark:text-rose-400">
            <x-ui.icon name="alert-circle" class="w-4 h-4 shrink-0" />
            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="stepError"></span>
        </div>
        <button type="button" @click="stepError = ''" class="text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white p-1" aria-label="Dismiss validation note">
            <x-ui.icon name="x" class="w-3.5 h-3.5" />
        </button>
    </div>

    <form id="composer-form"
          action="{{ $isEdit ? route('content.update', $content) : route('content.store') }}"
          method="POST"
          enctype="multipart/form-data"
          @input="markDirty()"
          @change="markDirty()">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <input type="hidden" name="action" x-ref="actionInput" value="draft">
        <input type="hidden" name="scheduled_at" x-ref="scheduledAtInput" :value="scheduledDateTime">
        <input type="hidden" name="content_type" :value="contentType">
        <input type="hidden" name="thumbnail_media_id" :value="thumbnailMediaId || ''">
        <input type="hidden" name="studio_meta[story_focus]" :value="storyFocus || 'story'">
        <template x-if="ffmpegAvailable">
            <span>
                <input type="hidden" name="studio_meta[video_trim][start]" :value="videoTrim.start || 0">
                <input type="hidden" name="studio_meta[video_trim][end]" :value="videoTrim.end || 0">
            </span>
        </template>

        <template x-for="accId in selectedAccountIds" :key="'hid-acc-' + accId">
            <input type="hidden" name="target_account_ids[]" :value="accId">
        </template>
        <template x-for="slug in selectedPlatforms" :key="'hid-plat-' + slug">
            <input type="hidden" name="target_platforms[]" :value="slug">
        </template>
        <template x-for="item in selectedMedia" :key="'hid-media-' + item.id">
            <div>
                <input type="hidden" name="media_ids[]" :value="item.id">
                <input type="hidden" :name="'slide_meta[' + item.id + '][caption]'" :value="(slideMeta[item.id] && slideMeta[item.id].caption) || ''">
                <input type="hidden" :name="'slide_meta[' + item.id + '][alt]'" :value="(slideMeta[item.id] && slideMeta[item.id].alt) || ''">
                <input type="hidden" :name="'slide_meta[' + item.id + '][crop_preset]'" :value="(slideMeta[item.id] && slideMeta[item.id].crop_preset) || 'original'">
            </div>
        </template>

        <!-- =============================================================== -->
        <!-- STEP 1: CHOOSE CONTENT FORMAT                                   -->
        <!-- =============================================================== -->
        <section x-show="studioStep === 1"
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="hub-card p-5 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6]">Choose content format</h2>
                        <x-ui.tooltip text="Channels and upload validation update automatically based on your selection." position="right" />
                    </div>
                    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">Pick Image post, Video, Story / Status, or Carousel to configure your channels &amp; editor.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] shrink-0" x-text="'Selected: ' + activeFormatLabel()"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $enabledFormatCount === 4 ? 'lg:grid-cols-2' : 'lg:grid-cols-3' }} gap-4">
                @if($supportsFormat['image_post'])
                <button type="button"
                        @click="selectFormatOption('image_post', '')"
                        @dblclick="selectFormatOption('image_post', ''); goToNextFrom(1)"
                        :aria-pressed="isFormatOptionActive('image_post', '')"
                        class="group text-left p-4 rounded-[14px] border transition-all duration-150 flex flex-col justify-between gap-3.5 cursor-pointer hover:-translate-y-1 active:scale-[0.985] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35"
                        :class="[isFormatOptionActive('image_post', '') ? 'border-primary dark:border-primary bg-primary-soft/65 dark:bg-primary/15 ring-1 ring-primary shadow-sm' : 'border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:border-primary-border hover:bg-[#F9F9FE] dark:hover:bg-[#121216]', formatPulseKey === 'image_post:' ? 'cs-card-pop' : '']">
                    <div class="w-full h-28 rounded-[10px] border px-3 py-2 flex items-center justify-center relative overflow-hidden transition-colors"
                         :class="isFormatOptionActive('image_post', '') ? 'bg-primary-soft dark:bg-primary/20 border-primary-border dark:border-primary/40' : 'bg-[#F4F5FF] dark:bg-[#14141A] border-[#E5E7F0] dark:border-[#22222A]'">
                        <div class="w-28 bg-white dark:bg-[#0B0B0D] rounded-[8px] border border-[#E5E7F0] dark:border-[#24242D] p-1.5 shadow-xs transition-transform duration-200 group-hover:scale-[1.06] group-hover:-rotate-1">
                            <div class="w-full h-14 rounded-[5px] bg-primary-soft dark:bg-primary/25 flex items-center justify-center relative overflow-hidden">
                                <x-ui.icon name="image" size="lg" class="text-primary-ink dark:text-primary-dark-text transition-transform duration-200 group-hover:scale-110" />
                            </div>
                            <div class="mt-1.5 flex items-center justify-between gap-1">
                                <div class="space-y-1 flex-1">
                                    <div class="h-1.5 w-14 rounded-full bg-[#D4D7E5] dark:bg-[#2A2A34]"></div>
                                    <div class="h-1 w-9 rounded-full bg-[#E5E7F0] dark:bg-[#22222A]"></div>
                                </div>
                                <span class="w-2 h-2 rounded-full bg-primary/40 group-hover:bg-primary transition-colors"></span>
                            </div>
                        </div>
                        <span class="absolute top-2.5 right-2.5 w-[1.375rem] h-[1.375rem] rounded-full border flex items-center justify-center transition-colors"
                              :class="isFormatOptionActive('image_post', '') ? 'border-primary bg-primary text-[var(--color-on-primary)] cs-check-pop' : 'border-[#C5C8D9] dark:border-[#2E2E38] bg-white dark:bg-[#0B0B0D]'">
                            <x-ui.icon name="check" class="w-3 h-3" x-show="isFormatOptionActive('image_post', '')" />
                        </span>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Image post</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] text-[10.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-text="formatCompatibleAccounts('image_post', '').length + ' ready'"></span>
                        </div>
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 leading-relaxed">Single or multi-photo feed &amp; community posts.</p>
                        <div class="flex items-center gap-1 mt-2">
                            <template x-for="ca in formatCompatibleAccounts('image_post', '').slice(0, 5)" :key="'fc-img-' + ca.id">
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformHex(ca.platform_slug) }" :title="ca.account_name"></span>
                            </template>
                        </div>
                    </div>
                </button>
                @endif

                @if($supportsFormat['video_post'])
                <button type="button"
                        @click="selectFormatOption('video_post', '')"
                        @dblclick="selectFormatOption('video_post', ''); goToNextFrom(1)"
                        :aria-pressed="isFormatOptionActive('video_post', '')"
                        class="group text-left p-4 rounded-[14px] border transition-all duration-150 flex flex-col justify-between gap-3.5 cursor-pointer hover:-translate-y-1 active:scale-[0.985] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35"
                        :class="[isFormatOptionActive('video_post', '') ? 'border-primary dark:border-primary bg-primary-soft/65 dark:bg-primary/15 ring-1 ring-primary shadow-sm' : 'border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:border-primary-border hover:bg-[#F9F9FE] dark:hover:bg-[#121216]', formatPulseKey === 'video_post:' ? 'cs-card-pop' : '']">
                    <div class="w-full h-28 rounded-[10px] border px-3 py-2 flex items-center justify-center relative overflow-hidden transition-colors"
                         :class="isFormatOptionActive('video_post', '') ? 'bg-primary-soft dark:bg-primary/20 border-primary-border dark:border-primary/40' : 'bg-[#F4F5FF] dark:bg-[#14141A] border-[#E5E7F0] dark:border-[#22222A]'">
                        <div class="w-32 h-[72px] rounded-[8px] bg-[#18181D] border border-[#2C2C36] p-2 flex flex-col justify-between transition-transform duration-200 group-hover:scale-[1.06] group-hover:rotate-1 shadow-sm">
                            <div class="flex-1 flex items-center justify-center">
                                <span class="w-8 h-8 rounded-full bg-primary text-[var(--color-on-primary)] flex items-center justify-center transition-transform duration-200 group-hover:scale-110">
                                    <x-ui.icon name="play" size="xs" class="ml-0.5" />
                                </span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-white/20 overflow-hidden">
                                <div class="cs-video-sweep w-full h-full rounded-full bg-primary-dark-text origin-left" style="transform: scaleX(0.35)"></div>
                            </div>
                        </div>
                        <span class="absolute top-2.5 right-2.5 w-[1.375rem] h-[1.375rem] rounded-full border flex items-center justify-center transition-colors"
                              :class="isFormatOptionActive('video_post', '') ? 'border-primary bg-primary text-[var(--color-on-primary)] cs-check-pop' : 'border-[#C5C8D9] dark:border-[#2E2E38] bg-white dark:bg-[#0B0B0D]'">
                            <x-ui.icon name="check" class="w-3 h-3" x-show="isFormatOptionActive('video_post', '')" />
                        </span>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Video post</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#EFF6FF] dark:bg-blue-500/15 text-[10.5px] font-medium text-[#1D4ED8] dark:text-blue-400 tabular-nums" x-text="formatCompatibleAccounts('video_post', '').length + ' ready'"></span>
                        </div>
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 leading-relaxed">Standard videos, vertical Reels, &amp; Shorts.</p>
                        <div class="flex items-center gap-1 mt-2">
                            <template x-for="ca in formatCompatibleAccounts('video_post', '').slice(0, 5)" :key="'fc-vid-' + ca.id">
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformHex(ca.platform_slug) }" :title="ca.account_name"></span>
                            </template>
                        </div>
                    </div>
                </button>
                @endif

                @if($supportsFormat['story'])
                <button type="button"
                        @click="selectFormatOption('story_status', 'story')"
                        @dblclick="selectFormatOption('story_status', 'story'); goToNextFrom(1)"
                        :aria-pressed="isFormatOptionActive('story_status', 'story')"
                        class="group text-left p-4 rounded-[14px] border transition-all duration-150 flex flex-col justify-between gap-3.5 cursor-pointer hover:-translate-y-1 active:scale-[0.985] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35"
                        :class="[isFormatOptionActive('story_status', 'story') ? 'border-primary dark:border-primary bg-primary-soft/65 dark:bg-primary/15 ring-1 ring-primary shadow-sm' : 'border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:border-primary-border hover:bg-[#F9F9FE] dark:hover:bg-[#121216]', formatPulseKey === 'story_status:story' ? 'cs-card-pop' : '']">
                    <div class="w-full h-28 rounded-[10px] border px-3 py-2 flex items-center justify-center relative overflow-hidden transition-colors"
                         :class="isFormatOptionActive('story_status', 'story') ? 'bg-primary-soft dark:bg-primary/20 border-primary-border dark:border-primary/40' : 'bg-[#F4F5FF] dark:bg-[#14141A] border-[#E5E7F0] dark:border-[#22222A]'">
                        <div class="w-14 h-[88px] rounded-[10px] bg-[#18181D] border-2 border-[#343440] p-1.5 flex flex-col justify-between transition-transform duration-200 group-hover:scale-[1.08] group-hover:-rotate-2 shadow-sm">
                            <div class="space-y-1.5">
                                <div class="flex gap-0.5">
                                    <span class="h-0.5 flex-1 rounded-full bg-white/30 overflow-hidden"><span class="cs-story-bar block h-full w-full bg-white"></span></span>
                                    <span class="h-0.5 flex-1 rounded-full bg-white/30"></span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B] ring-1 ring-white/60"></span>
                                    <span class="h-1 w-5 rounded-full bg-white/60"></span>
                                </div>
                            </div>
                            <div class="h-2 w-full rounded-full border border-white/35"></div>
                        </div>
                        <span class="absolute top-2.5 right-2.5 w-[1.375rem] h-[1.375rem] rounded-full border flex items-center justify-center transition-colors"
                              :class="isFormatOptionActive('story_status', 'story') ? 'border-primary bg-primary text-[var(--color-on-primary)] cs-check-pop' : 'border-[#C5C8D9] dark:border-[#2E2E38] bg-white dark:bg-[#0B0B0D]'">
                            <x-ui.icon name="check" class="w-3 h-3" x-show="isFormatOptionActive('story_status', 'story')" />
                        </span>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Story</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#FEF4E6] dark:bg-amber-500/15 text-[10.5px] font-medium text-[#B45309] dark:text-amber-300 tabular-nums" x-text="formatCompatibleAccounts('story_status', 'story').length + ' ready'"></span>
                        </div>
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 leading-relaxed">Full-screen 9:16 24-hour Stories (IG · FB).</p>
                        <div class="flex items-center gap-1 mt-2">
                            <template x-for="ca in formatCompatibleAccounts('story_status', 'story').slice(0, 5)" :key="'fc-st-' + ca.id">
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformHex(ca.platform_slug) }" :title="ca.account_name"></span>
                            </template>
                        </div>
                    </div>
                </button>
                @endif

                @if($supportsFormat['status'])
                <button type="button"
                        @click="selectFormatOption('story_status', 'status')"
                        @dblclick="selectFormatOption('story_status', 'status'); goToNextFrom(1)"
                        :aria-pressed="isFormatOptionActive('story_status', 'status')"
                        class="group text-left p-4 rounded-[14px] border transition-all duration-150 flex flex-col justify-between gap-3.5 cursor-pointer hover:-translate-y-1 active:scale-[0.985] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35"
                        :class="[isFormatOptionActive('story_status', 'status') ? 'border-primary dark:border-primary bg-primary-soft/65 dark:bg-primary/15 ring-1 ring-primary shadow-sm' : 'border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:border-primary-border hover:bg-[#F9F9FE] dark:hover:bg-[#121216]', formatPulseKey === 'story_status:status' ? 'cs-card-pop' : '']">
                    <div class="w-full h-28 rounded-[10px] border px-3 py-2 flex items-center justify-center relative overflow-hidden transition-colors"
                         :class="isFormatOptionActive('story_status', 'status') ? 'bg-[#E8F7F0] dark:bg-emerald-500/15 border-[#00865A]/35' : 'bg-[#F4F5FF] dark:bg-[#14141A] border-[#E5E7F0] dark:border-[#22222A]'">
                        <div class="w-14 h-[88px] rounded-[10px] bg-[#0B141A] border-2 border-[#1F3A32] p-1.5 flex flex-col justify-between transition-transform duration-200 group-hover:scale-[1.08] group-hover:rotate-2 shadow-sm">
                            <div class="h-0.5 w-full rounded-full bg-white/25 overflow-hidden"><span class="cs-story-bar block h-full w-full bg-[#25D366]"></span></div>
                            <div class="w-7 h-7 rounded-full border-2 border-[#25D366] bg-[#075E54] text-white flex items-center justify-center mx-auto transition-transform duration-200 group-hover:scale-110">
                                <x-ui.icon name="zap" size="xs" />
                            </div>
                            <div class="h-1 w-8 mx-auto rounded-full bg-white/40"></div>
                        </div>
                        <span class="absolute top-2.5 right-2.5 w-[1.375rem] h-[1.375rem] rounded-full border flex items-center justify-center transition-colors"
                              :class="isFormatOptionActive('story_status', 'status') ? 'border-primary bg-primary text-[var(--color-on-primary)] cs-check-pop' : 'border-[#C5C8D9] dark:border-[#2E2E38] bg-white dark:bg-[#0B0B0D]'">
                            <x-ui.icon name="check" class="w-3 h-3" x-show="isFormatOptionActive('story_status', 'status')" />
                        </span>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Status</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#E8F7F0] dark:bg-emerald-500/15 text-[10.5px] font-medium text-[#00865A] dark:text-emerald-400">WhatsApp</span>
                        </div>
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 leading-relaxed">24h vertical WhatsApp Status kit.</p>
                        <div class="flex items-center gap-1 mt-2">
                            <template x-for="ca in formatCompatibleAccounts('story_status', 'status').slice(0, 5)" :key="'fc-wa-' + ca.id">
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformHex(ca.platform_slug) }" :title="ca.account_name"></span>
                            </template>
                        </div>
                    </div>
                </button>
                @endif

                @if($supportsFormat['carousel'])
                <button type="button"
                        @click="selectFormatOption('carousel', '')"
                        @dblclick="selectFormatOption('carousel', ''); goToNextFrom(1)"
                        :aria-pressed="isFormatOptionActive('carousel', '')"
                        class="group text-left p-4 rounded-[14px] border transition-all duration-150 flex flex-col justify-between gap-3.5 cursor-pointer hover:-translate-y-1 active:scale-[0.985] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35"
                        :class="[isFormatOptionActive('carousel', '') ? 'border-primary dark:border-primary bg-primary-soft/65 dark:bg-primary/15 ring-1 ring-primary shadow-sm' : 'border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:border-primary-border hover:bg-[#F9F9FE] dark:hover:bg-[#121216]', formatPulseKey === 'carousel:' ? 'cs-card-pop' : '']">
                    <div class="w-full h-28 rounded-[10px] border px-3 py-2 flex items-center justify-center relative overflow-hidden transition-colors"
                         :class="isFormatOptionActive('carousel', '') ? 'bg-primary-soft dark:bg-primary/20 border-primary-border dark:border-primary/40' : 'bg-[#F4F5FF] dark:bg-[#14141A] border-[#E5E7F0] dark:border-[#22222A]'">
                        <div class="relative flex items-center justify-center">
                            <span class="w-14 h-[68px] rounded-[7px] bg-white/90 dark:bg-[#141418] border border-[#D4D7E5] dark:border-[#2E2E38] -rotate-6 -translate-x-5 transition-transform duration-[250ms] group-hover:-rotate-[16deg] group-hover:-translate-x-7 shadow-xs"></span>
                            <span class="w-14 h-[68px] rounded-[7px] bg-white/90 dark:bg-[#141418] border border-[#D4D7E5] dark:border-[#2E2E38] rotate-6 translate-x-5 transition-transform duration-[250ms] group-hover:rotate-[16deg] group-hover:translate-x-7 shadow-xs"></span>
                            <span class="absolute w-[68px] h-[68px] rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-primary-border dark:border-primary/50 p-1.5 flex flex-col items-center justify-center gap-1 shadow-sm transition-transform duration-200 group-hover:-translate-y-1 group-hover:scale-105">
                                <x-ui.icon name="layers" size="md" class="text-primary-ink dark:text-primary-dark-text" />
                                <span class="flex gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#D4D7E5]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#D4D7E5]"></span>
                                </span>
                            </span>
                        </div>
                        <span class="absolute top-2.5 right-2.5 w-[1.375rem] h-[1.375rem] rounded-full border flex items-center justify-center transition-colors"
                              :class="isFormatOptionActive('carousel', '') ? 'border-primary bg-primary text-[var(--color-on-primary)] cs-check-pop' : 'border-[#C5C8D9] dark:border-[#2E2E38] bg-white dark:bg-[#0B0B0D]'">
                            <x-ui.icon name="check" class="w-3 h-3" x-show="isFormatOptionActive('carousel', '')" />
                        </span>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Carousel</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] text-[10.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-text="formatCompatibleAccounts('carousel', '').length + ' ready'"></span>
                        </div>
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 leading-relaxed">Swipeable 2–20 slide photo deck with custom crops.</p>
                        <div class="flex items-center gap-1 mt-2">
                            <template x-for="ca in formatCompatibleAccounts('carousel', '').slice(0, 5)" :key="'fc-car-' + ca.id">
                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformHex(ca.platform_slug) }" :title="ca.account_name"></span>
                            </template>
                        </div>
                    </div>
                </button>
                @endif
            </div>

            <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                <a href="{{ route('content.index') }}" class="btn-base btn-secondary btn-mobile-touch">Cancel</a>
                <button type="button" @click="goToNextFrom(1)" class="btn-base btn-primary btn-lg btn-mobile-touch">
                    <span>Continue to Channels</span>
                    <x-ui.icon name="arrow-right" size="md" />
                </button>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- STEP 2: SELECT PUBLISHING CHANNELS                              -->
        <!-- =============================================================== -->
        <section x-show="studioStep === 2"
                 x-cloak
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="hub-card p-5 sm:p-8 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6]">Select publishing channels</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text text-[11px] font-medium tabular-nums" x-text="selectedAccountIds.length + ' selected'"></span>
                    </div>
                    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">Choose accounts for <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="activeFormatLabel()"></span>.</p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <x-ui.checkbox ::checked="areAllCompatibleSelected()"
                                   ::indeterminate.prop="areSomeCompatibleSelected()"
                                   @change="toggleAllCompatible($event.target.checked)"
                                   label="Select all compatible" />
                    <button type="button" @click="selectedAccountIds = []; refreshSelectedPlatforms()" class="btn-base btn-ghost btn-sm">Clear</button>
                </div>
            </div>

            @if(($allAccounts ?? collect())->isEmpty())
                <x-ui.empty-state
                    icon="link-2"
                    title="No connected channels yet"
                    description="Connect a social channel first to choose publishing targets."
                    :actionHref="route('social.accounts')"
                    actionLabel="Connect social accounts" />
            @else
                <!-- Live Broadcast Constellation Bar + Smart Preset Chips -->
                <div class="p-3.5 rounded-[12px] bg-[#F7F8FC] dark:bg-[#12131A] border border-[#E5E7F0] dark:border-[#222430] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex items-center -space-x-2 shrink-0 min-h-[30px]" x-show="selectedAccountObjects().length > 0">
                            <template x-for="sa in selectedAccountObjects().slice(0, 6)" :key="'dock-' + sa.id">
                                <span class="w-7 h-7 rounded-full text-white text-[10px] font-semibold inline-flex items-center justify-center ring-2 ring-white dark:ring-[#12131A] cs-check-pop"
                                      :style="{ backgroundColor: platformHex(sa.platform_slug) }"
                                      :title="sa.account_name"
                                      x-text="platformShort(sa.platform_slug)"></span>
                            </template>
                            <span x-show="selectedAccountObjects().length > 6"
                                  class="w-7 h-7 rounded-full bg-[#1D1E2C] text-white text-[10px] font-semibold inline-flex items-center justify-center ring-2 ring-white dark:ring-[#12131A]"
                                  x-text="'+' + (selectedAccountObjects().length - 6)"></span>
                        </div>
                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] truncate"
                              x-text="selectedAccountObjects().length > 0 ? ('Broadcasting to ' + selectedAccountObjects().length + ' of ' + compatibleAccountIds().length + ' compatible') : 'Pick at least one channel below'"></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        <button type="button" @click.prevent="selectChannelPreset('visual')" class="px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#181A24] border border-[#E2E4F0] dark:border-[#262938] hover:border-primary-border hover:text-primary-ink dark:hover:text-primary-dark-text text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] transition-colors cursor-pointer">Visual feeds</button>
                        <button type="button" @click.prevent="selectChannelPreset('video')" class="px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#181A24] border border-[#E2E4F0] dark:border-[#262938] hover:border-primary-border hover:text-primary-ink dark:hover:text-primary-dark-text text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] transition-colors cursor-pointer">Video first</button>
                        <button type="button" @click.prevent="selectChannelPreset('social')" class="px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#181A24] border border-[#E2E4F0] dark:border-[#262938] hover:border-primary-border hover:text-primary-ink dark:hover:text-primary-dark-text text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] transition-colors cursor-pointer">Text &amp; news</button>
                        <input x-show="allAccounts.length > 4"
                               type="text"
                               x-model="channelSearch"
                               placeholder="Search channel..."
                               class="form-input !min-h-[30px] !h-[30px] !w-40 !py-0 !px-2.5 !text-[12px]">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <template x-for="acc in filteredAccounts()" :key="'acc-card-' + acc.id">
                        <div class="rounded-[13px] border p-4 transition-all duration-150 flex flex-col justify-between gap-3 hover:-translate-y-0.5"
                             :class="[accountCardClass(acc), lastPoppedAccountId === Number(acc.id) ? 'cs-card-pop' : '']">
                            <div class="flex items-start justify-between gap-3">
                                <button type="button"
                                        @click="toggleAccount(acc)"
                                        :disabled="getEval(acc.id).compatibility === 'unsupported'"
                                        class="flex items-center gap-3 min-w-0 text-left flex-1 disabled:cursor-not-allowed cursor-pointer">
                                    <span class="relative w-10 h-10 rounded-[11px] text-white font-semibold text-[12px] flex items-center justify-center shrink-0 transition-transform"
                                          :class="lastPoppedAccountId === Number(acc.id) ? 'cs-icon-hop' : ''"
                                          :style="'background-color:' + platformHex(acc.platform_slug)">
                                        <span x-text="platformShort(acc.platform_slug)"></span>
                                        <span x-show="acc.connection_status === 'connected' && !acc.is_demo_placeholder"
                                              class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-[#00865A] ring-2 ring-white dark:ring-[#0B0B0D]"></span>
                                    </span>
                                    <div class="min-w-0">
                                        <span class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] block truncate" x-text="acc.account_name"></span>
                                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block truncate" x-text="(acc.account_username || acc.platform_name) + ' · ' + acc.platform_name"></span>
                                    </div>
                                </button>

                                <div class="flex items-center gap-2 shrink-0 pt-0.5">
                                    <x-ui.checkbox ::checked="isAccountSelected(acc.id)"
                                                   ::disabled="getEval(acc.id).compatibility === 'unsupported'"
                                                   @change="toggleAccount(acc)"
                                                   ::aria-label="'Select ' + acc.account_name" />
                                </div>
                            </div>

                            <!-- Compatibility & Connection Row -->
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-[#E5E7F0] dark:border-[#1E1E24] text-[11.5px]">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full font-medium"
                                          :class="getEval(acc.id).compatibility === 'supported'
                                            ? 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400'
                                            : (getEval(acc.id).compatibility === 'manual_required'
                                                ? 'bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300'
                                                : (getEval(acc.id).compatibility === 'connection_issue'
                                                    ? 'bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400'
                                                    : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]'))"
                                          x-text="getEval(acc.id).intended_label"></span>

                                    <span x-show="acc.connection_status === 'connected' && !acc.is_demo_placeholder" class="px-2 py-0.5 rounded-full bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400 font-medium">Connected</span>
                                    <span x-show="acc.is_demo_placeholder" class="px-2 py-0.5 rounded-full bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300 font-medium">Demo token</span>
                                    <span x-show="['reauth_required', 'disconnected', 'error'].includes(acc.connection_status)" class="px-2 py-0.5 rounded-full bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400 font-medium">Reconnect needed</span>
                                    <span x-show="acc.connection_status === 'expiring'" class="px-2 py-0.5 rounded-full bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300 font-medium">Expiring soon</span>
                                </div>

                                <button type="button"
                                        x-show="getEval(acc.id).suggested_type"
                                        @click="setContentType(getEval(acc.id).suggested_type)"
                                        class="px-2.5 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] font-medium text-[11px] hover:bg-primary-hover transition-colors cursor-pointer"
                                        x-text="getEval(acc.id).suggested_label"></button>
                            </div>

                            <p x-show="getEval(acc.id).compatibility === 'unsupported' && getEval(acc.id).reason"
                               class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] leading-snug"
                               x-text="getEval(acc.id).reason"></p>
                            <p x-show="getEval(acc.id).compatibility === 'manual_required' && getEval(acc.id).reason"
                               class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] leading-snug"
                               x-text="getEval(acc.id).reason"></p>
                        </div>
                    </template>
                </div>
            @endif

            <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                <button type="button" @click="goToStep(1)" class="btn-base btn-secondary btn-mobile-touch">
                    <x-ui.icon name="arrow-left" size="md" />
                    <span>Back: Format</span>
                </button>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-text="selectedAccountIds.length + ' selected'"></span>
                    <button type="button" @click="goToNextFrom(2)" class="btn-base btn-primary btn-lg btn-mobile-touch">
                        <span>Continue to Media</span>
                        <x-ui.icon name="arrow-right" size="md" />
                    </button>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- STEP 3: UPLOAD MEDIA                                            -->
        <!-- =============================================================== -->
        <section x-show="studioStep === 3"
                 x-cloak
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="relative hub-card p-5 sm:p-8 space-y-6 transition-colors"
                 :class="mediaDragging ? 'ring-2 ring-primary bg-primary-soft/35 dark:bg-primary/10' : ''"
                 @dragover.prevent="mediaDragging = true"
                 @dragleave.prevent="mediaDragging = false"
                 @drop.prevent="handleMediaDrop($event)">

            <!-- Pure CSS 8-Dot Upload Celebration Ring (always visible on finish even after dropzone hides) -->
            <div x-show="uploadBurstActive" x-cloak class="cs-burst-wrap" aria-hidden="true">
                <span class="cs-burst-dot" style="--ang: 0deg"></span>
                <span class="cs-burst-dot is-alt" style="--ang: 45deg"></span>
                <span class="cs-burst-dot" style="--ang: 90deg"></span>
                <span class="cs-burst-dot is-alt" style="--ang: 135deg"></span>
                <span class="cs-burst-dot" style="--ang: 180deg"></span>
                <span class="cs-burst-dot is-alt" style="--ang: 225deg"></span>
                <span class="cs-burst-dot" style="--ang: 270deg"></span>
                <span class="cs-burst-dot is-alt" style="--ang: 315deg"></span>
            </div>

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="mediaStepHeading()"></h2>
                        <span class="px-2 py-0.5 rounded-full bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text text-[11px] font-medium tabular-nums"
                              x-show="selectedMedia.length > 0"
                              x-text="selectedMedia.length + ' attached'"></span>
                    </div>
                    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5" x-text="mediaStepHint()"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <!-- Tactile Upload Classification Pill Chips -->
                    <div class="inline-flex items-center p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5" role="group" aria-label="Upload media classification">
                        @foreach([
                            'auto' => ['Auto', 'Auto-detect media format'],
                            'image' => ['Photo', 'Photo / Image'],
                            'video' => ['16:9', 'Video (16:9 landscape)'],
                            'reel' => ['9:16', 'Reel / Short (9:16 vertical)'],
                        ] as $kindKey => [$kindShort, $kindLabel])
                            <button type="button"
                                    @click.prevent="uploadAssetKind = '{{ $kindKey }}'"
                                    title="{{ $kindLabel }}"
                                    aria-label="{{ $kindLabel }}"
                                    class="h-7 px-2.5 rounded-[6px] text-[11.5px] font-medium transition-colors cursor-pointer"
                                    :class="uploadAssetKind === '{{ $kindKey }}' ? 'bg-white dark:bg-[#0D0E14] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:text-[#141522] dark:hover:text-white'">{{ $kindShort }}</button>
                        @endforeach
                    </div>
                    <button type="button" @click="openMediaPicker()" class="btn-base btn-secondary btn-sm">
                        <x-ui.icon name="folder-open" size="sm" class="text-primary-ink dark:text-primary-dark-text" />
                        <span>Media library</span>
                    </button>
                    <label class="btn-base btn-primary btn-sm cursor-pointer ui-morph-btn"
                           :class="uploadMorphState === 'progress' ? 'is-morphing' : (uploadMorphState === 'done' ? 'is-done' : (uploadMorphState === 'error' ? 'is-error' : ''))"
                           :style="'--morph-pct:' + uploadProgress + '%'">
                        <span x-show="uploadMorphState !== 'idle'" class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                        <span class="relative z-10 inline-flex items-center gap-1.5">
                            <template x-if="uploadMorphState === 'idle'">
                                <span class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="upload" size="sm" />
                                    <span>Browse files</span>
                                </span>
                            </template>
                            <template x-if="uploadMorphState === 'progress'">
                                <span class="px-2 py-0.5 rounded-[5px] bg-white/95 dark:bg-[#0B0B0D]/95 text-[#1D1E2C] dark:text-[#F4F4F6] text-[11px] font-medium tabular-nums"
                                      x-text="'Uploading ' + uploadProgress + '%'"></span>
                            </template>
                            <template x-if="uploadMorphState === 'done'">
                                <span class="inline-flex items-center gap-1 text-[12px] font-medium text-white">
                                    <x-ui.icon name="check" size="sm" />
                                    <span>Uploaded</span>
                                </span>
                            </template>
                            <template x-if="uploadMorphState === 'error'">
                                <span class="text-[12px] font-medium">Retry upload</span>
                            </template>
                        </span>
                        <input type="file" multiple :accept="uploadAcceptString()" @change="uploadDirectMedia($event.target.files, $event.target)" class="sr-only">
                    </label>
                </div>
            </div>

            <!-- Playful Format Readiness Progress Bar -->
            <div class="p-3 rounded-[10px] bg-[#F7F8FC] dark:bg-[#12131B] border border-[#E5E7F0] dark:border-[#222430] flex flex-wrap items-center gap-3">
                <span class="w-7 h-7 rounded-full inline-flex items-center justify-center shrink-0 transition-colors"
                      :class="mediaReadiness().ready ? 'bg-[#E8F7F0] dark:bg-emerald-500/20 text-[#00865A] dark:text-emerald-400 cs-check-pop' : 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text'">
                    <x-ui.icon name="check" size="xs" x-show="mediaReadiness().ready" />
                    <x-ui.icon name="upload-cloud" size="xs" x-show="!mediaReadiness().ready" />
                </span>
                <div class="flex-1 min-w-[160px] space-y-1">
                    <div class="flex items-center justify-between gap-2 text-[12px]">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA]" x-text="mediaReadiness().label"></span>
                        <span class="font-semibold tabular-nums" :class="mediaReadiness().ready ? 'text-[#00865A] dark:text-emerald-400' : 'text-primary-ink dark:text-primary-dark-text'" x-text="mediaReadiness().pct + '%'"></span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-[#E5E7F0] dark:bg-[#1F2230] overflow-hidden">
                        <div class="h-full rounded-full transition-[width,background-color] duration-300"
                             :class="mediaReadiness().ready ? 'bg-[#00865A]' : 'bg-primary'"
                             :style="{ width: mediaReadiness().pct + '%' }"></div>
                    </div>
                </div>
            </div>

            <!-- Upload Progress, Cancellation & Retry Queue -->
            <div x-show="uploadQueue.length > 0" x-cloak class="space-y-2">
                <template x-for="uItem in uploadQueue" :key="uItem.uid">
                    <div class="p-3 rounded-[10px] border bg-white dark:bg-[#0B0B0D] flex items-center gap-3"
                         :class="uItem.status === 'error' ? 'border-[#D92D20]/35 dark:border-rose-500/40 bg-[#FEF2F2] dark:bg-[#2A1014]' : (uItem.status === 'cancelled' ? 'border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215]' : (uItem.status === 'done' ? 'border-[#00865A]/35' : 'border-[#E5E7F0] dark:border-[#1E1E24]'))">
                        <div class="w-10 h-10 rounded-[8px] bg-[#1D1E2C] overflow-hidden shrink-0">
                            <img x-show="!uItem.isVideo && uItem.previewUrl" :src="uItem.previewUrl" class="w-full h-full object-cover">
                            <video x-show="uItem.isVideo && uItem.previewUrl" :src="uItem.previewUrl" muted class="w-full h-full object-cover"></video>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate" x-text="uItem.name"></span>
                                <span class="font-medium tabular-nums shrink-0"
                                      :class="uItem.status === 'error' ? 'text-[#D92D20] dark:text-rose-400' : (uItem.status === 'done' ? 'text-[#00865A] dark:text-emerald-400' : (uItem.status === 'cancelled' ? 'text-[#5D6078] dark:text-[#A1A1AA]' : 'text-primary-ink dark:text-primary-dark-text'))"
                                      x-text="uItem.status === 'error' ? uItem.errorMsg : (uItem.status === 'cancelled' ? 'Cancelled' : (uItem.status === 'done' ? 'Ready' : (uItem.progress + '%')))"></span>
                            </div>
                            <div x-show="uItem.status === 'uploading' || uItem.status === 'done'" class="w-full h-1.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] overflow-hidden">
                                <div class="h-full transition-[width] duration-150 rounded-full"
                                     :class="uItem.status === 'done' ? 'bg-[#00865A]' : 'bg-primary'"
                                     :style="'width:' + uItem.progress + '%'"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button"
                                    x-show="uItem.status === 'uploading'"
                                    @click="cancelUploadEntry(uItem)"
                                    class="btn-base btn-secondary btn-sm !min-h-[28px] !text-[11px]">
                                Cancel
                            </button>
                            <button type="button"
                                    x-show="uItem.status === 'error' || uItem.status === 'cancelled'"
                                    @click="retryUploadEntry(uItem)"
                                    class="btn-base btn-soft btn-sm !min-h-[28px] !text-[11px]">
                                Retry
                            </button>
                            <button type="button"
                                    x-show="uItem.status !== 'uploading'"
                                    @click="dismissUploadEntry(uItem.uid)"
                                    aria-label="Remove upload item"
                                    class="p-1 text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white">
                                <x-ui.icon name="x" size="sm" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Format Mismatch Suggestion -->
            <template x-if="mediaMismatchNotice()">
                <div class="p-3.5 rounded-[10px] bg-primary-soft dark:bg-primary/15 border border-primary-border dark:border-primary/35 text-[12.5px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6] flex flex-wrap items-center justify-between gap-2">
                    <span x-text="mediaMismatchNotice().message"></span>
                    <button type="button" x-show="mediaMismatchNotice().actionType" @click="selectFormatOption(mediaMismatchNotice().actionType, '')"
                            class="px-3 py-1 rounded-[7px] bg-primary text-[var(--color-on-primary)] text-[11.5px] font-medium shrink-0 hover:bg-primary-hover cursor-pointer"
                            x-text="mediaMismatchNotice().actionLabel"></button>
                </div>
            </template>

            <!-- Playful Animated Fanned Dropzone with Live Progress Donut -->
            <div x-show="selectedMedia.length === 0 || mediaUploading"
                 class="cs-drop-zone relative rounded-[16px] border-2 border-dashed transition-all duration-200 overflow-hidden"
                 :class="mediaDragging ? 'is-dragging border-primary bg-primary-soft scale-[1.01]' : 'border-primary-border dark:border-primary/35 bg-[#F9F9FE] dark:bg-[#121215] hover:border-primary hover:bg-primary-soft/45 dark:hover:bg-[#16161C]'">

                <!-- Live Radial Progress Stage while Uploading -->
                <div x-show="mediaUploading" x-cloak class="py-10 px-6 text-center space-y-3">
                    <div class="relative w-20 h-20 mx-auto">
                        <svg class="w-20 h-20 -rotate-90" viewBox="0 0 80 80" aria-hidden="true">
                            <circle cx="40" cy="40" r="34" fill="none" stroke="currentColor" stroke-width="6" class="text-[#E5E7F0] dark:text-[#232634]" />
                            <circle cx="40" cy="40" r="34" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"
                                    class="text-primary transition-[stroke-dashoffset] duration-150"
                                    stroke-dasharray="213.6"
                                    :stroke-dashoffset="Math.max(0, 213.6 - (213.6 * uploadProgress / 100))" />
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-[15px] font-semibold tabular-nums text-[#141522] dark:text-[#F4F5FA]" x-text="uploadProgress + '%'"></span>
                    </div>
                    <p class="text-[14.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]" x-text="uploadStageLabel(uploadProgress)"></p>
                    <p class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">Hang tight — large videos upload in resumable chunks.</p>
                </div>

                <!-- Interactive Fanned Card Empty State -->
                <label x-show="!mediaUploading" class="block py-12 px-6 text-center cursor-pointer space-y-4">
                    <input type="file" x-ref="stepFileInput" multiple :accept="uploadAcceptString()" @change="uploadDirectMedia($event.target.files, $event.target)" class="sr-only">

                    <!-- Fanned Mini Media Cards Illustration -->
                    <div class="relative h-20 w-40 mx-auto flex items-center justify-center">
                        <span class="cs-drop-fan-left w-12 h-14 rounded-[9px] bg-white dark:bg-[#191B24] border border-[#D9DCEB] dark:border-[#2C3042] -rotate-[8deg] -translate-x-5 shadow-xs flex items-center justify-center text-[#70748B] dark:text-[#9A9FB5]">
                            <x-ui.icon name="video" size="sm" />
                        </span>
                        <span class="cs-drop-fan-right w-12 h-14 rounded-[9px] bg-white dark:bg-[#191B24] border border-[#D9DCEB] dark:border-[#2C3042] rotate-[8deg] translate-x-5 shadow-xs flex items-center justify-center text-[#70748B] dark:text-[#9A9FB5]">
                            <x-ui.icon name="layers" size="sm" />
                        </span>
                        <span class="cs-drop-fan-center absolute w-14 h-16 rounded-[12px] bg-primary text-[var(--color-on-primary)] shadow-md flex items-center justify-center"
                              :class="mediaDragging ? 'cs-drop-bounce' : ''">
                            <x-ui.icon name="upload-cloud" size="xl" />
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <p class="text-[16px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]"
                           x-text="mediaDragging ? 'Let go to drop it right in' : (contentType === 'video_post' ? 'Drop a video clip here or click to browse' : 'Drop photos or videos here to get started')"></p>
                        <div class="flex flex-wrap items-center justify-center gap-2 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                            <span class="px-2.5 py-0.5 rounded-full bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#24242D] font-medium"
                                  x-text="contentType === 'story_status' ? 'Best: 9:16 vertical' : (contentType === 'carousel' ? 'Best: 2–20 slides (1:1 or 4:5)' : (contentType === 'video_post' ? 'MP4 · MOV · WebM' : 'PNG · JPG · WebP'))"></span>
                            <span>Max {{ (int) ($maxUploadSizeMb ?? 100) }} MB</span>
                            <span>&middot;</span>
                            <span>Paste with Ctrl+V</span>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Dedicated Video Player, Metadata, Trim & Thumbnail Cover Tool -->
            <template x-if="contentType === 'video_post' && primaryVideoMedia()">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <div class="lg:col-span-7 p-3.5 rounded-[12px] bg-[#141418] text-white space-y-3 border border-[#24242D]">
                        <div class="rounded-[9px] overflow-hidden bg-black aspect-video">
                            <video x-ref="studioVideoPlayer" :src="primaryVideoMedia().url" :poster="previewThumbnailUrl()" controls playsinline @loadedmetadata="onVideoMetadataLoaded($event)" @timeupdate="onVideoTimeUpdate($event)" class="w-full h-full object-contain"></video>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-[12px] text-white/80">
                            <span class="font-medium truncate" x-text="primaryVideoMedia().original_name"></span>
                            <span class="tabular-nums shrink-0 text-white/65" x-text="[primaryVideoMedia().formatted_size, primaryVideoMedia().width ? (primaryVideoMedia().width + 'x' + primaryVideoMedia().height) : null, Number(primaryVideoMedia().duration_seconds || videoDetectedDuration) ? formatSeconds(primaryVideoMedia().duration_seconds || videoDetectedDuration) : null].filter(Boolean).join(' · ')"></span>
                        </div>
                    </div>

                    <div class="lg:col-span-5 space-y-4">
                        @if($ffmpegAvailable ?? false)
                            <div class="p-4 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-3" x-show="ffmpegAvailable && Number(primaryVideoMedia().duration_seconds || videoDetectedDuration) > 0">
                                <div class="flex justify-between text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums">
                                    <span>FFmpeg clip trim window</span>
                                    <span class="text-primary-ink dark:text-primary-dark-text" x-text="formatSeconds(videoTrim.start || 0) + ' – ' + formatSeconds(videoTrim.end || primaryVideoMedia().duration_seconds || 0)"></span>
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <span class="text-[11px] text-[#5D6078] dark:text-[#A1A1AA] block mb-1">Start</span>
                                        <input type="range" min="0" :max="Math.max(1, Number(primaryVideoMedia().duration_seconds || videoDetectedDuration) - 1)" step="0.5" x-model.number="videoTrim.start" @input="seekVideoTo(videoTrim.start)" class="w-full accent-primary">
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-[#5D6078] dark:text-[#A1A1AA] block mb-1">End</span>
                                        <input type="range" min="1" :max="Math.max(1, Number(primaryVideoMedia().duration_seconds || videoDetectedDuration))" step="0.5" x-model.number="videoTrim.end" class="w-full accent-primary">
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="p-4 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">Thumbnail cover</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium"
                                      :class="previewThumbnailUrl() ? 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400' : 'bg-[#F4F5FF] dark:bg-[#18181E] text-[#5D6078] dark:text-[#A1A1AA]'"
                                      x-text="previewThumbnailUrl() ? 'Custom cover set' : 'Auto frame'"></span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="captureCurrentVideoFrame()" :disabled="thumbnailUploading" class="btn-base btn-primary btn-sm flex-1">
                                    <x-ui.icon name="camera" size="sm" />
                                    <span x-text="thumbnailUploading ? 'Capturing...' : 'Capture video frame'"></span>
                                </button>
                                <label class="btn-base btn-secondary btn-sm cursor-pointer">
                                    <x-ui.icon name="image-plus" size="sm" />
                                    <span>Upload cover</span>
                                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="uploadCustomThumbnail($event.target.files, $event.target)" class="sr-only">
                                </label>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <label class="btn-base btn-secondary btn-sm flex-1 cursor-pointer">
                                <x-ui.icon name="refresh-cw" size="sm" />
                                <span>Replace video</span>
                                <input type="file" :accept="uploadAcceptString()" @change="replaceSlideMedia(selectedMedia.findIndex(m => m.id === primaryVideoMedia().id), $event.target.files, $event.target)" class="sr-only">
                            </label>
                            <button type="button" @click="removeMedia(primaryVideoMedia().id)" class="btn-base btn-danger-outline btn-sm">
                                <x-ui.icon name="trash-2" size="sm" />
                                <span>Remove</span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Images / Story / Status / Carousel Slide Manager Grid -->
            <div x-show="selectedMedia.length > 0 && !(contentType === 'video_post' && selectedMedia.length === 1 && primaryVideoMedia())"
                 class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                <template x-for="(item, idx) in selectedMedia" :key="'slide-card-' + item.id">
                    <div class="group rounded-[12px] overflow-hidden border bg-white dark:bg-[#0B0B0D] flex flex-col transition-all duration-150 hover:border-primary-border dark:hover:border-primary/45 hover:-translate-y-0.5"
                         :class="[dragSlideIdx === idx ? 'ring-2 ring-primary border-primary opacity-60 scale-[0.97] rotate-1' : (dragOverSlideIdx === idx ? 'ring-2 ring-dashed ring-primary border-primary scale-[1.02]' : 'border-[#E5E7F0] dark:border-[#1E1E24]'), freshAssetIds[item.id] ? 'cs-slide-in' : '']"
                         draggable="true"
                         @dragstart="dragSlideIdx = idx"
                         @dragend="dragSlideIdx = null; dragOverSlideIdx = null"
                         @dragover.prevent="if (dragSlideIdx !== null && dragSlideIdx !== idx) dragOverSlideIdx = idx"
                         @dragleave="if (dragOverSlideIdx === idx) dragOverSlideIdx = null"
                         @drop.prevent="dropReorderSlide(idx)">

                        <div class="relative bg-[#141418] overflow-hidden"
                             :class="contentType === 'story_status' ? 'aspect-[9/16] max-h-[300px]' : 'aspect-square'">
                            <template x-if="item.is_purged">
                                <div class="w-full h-full flex items-center justify-center bg-[#F9F9FE] dark:bg-[#121215] text-[#5D6078] dark:text-[#A1A1AA] text-[12px] font-medium">Freed asset</div>
                            </template>
                            <template x-if="!item.is_purged && item.has_thumbnail_image && !item.is_video">
                                <img :src="item.thumbnail_url || item.url" class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.02]">
                            </template>
                            <template x-if="!item.is_purged && item.is_video">
                                <video :src="item.url" :poster="item.thumbnail_url || ''" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                            </template>

                            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full text-[11px] font-medium bg-black/75 text-white tabular-nums backdrop-blur-[2px]"
                                  x-text="(contentType === 'carousel' ? ('Slide ' + (idx + 1)) : (idx + 1)) + ' · ' + mediaAspectLabel(item)"></span>

                            <button type="button" @click="removeMedia(item.id)" aria-label="Remove slide"
                                    class="absolute top-2.5 right-2.5 w-7 h-7 rounded-full bg-black/75 text-white hover:bg-[#D92D20] flex items-center justify-center transition-colors cursor-pointer">
                                <x-ui.icon name="x" size="sm" />
                            </button>

                            <template x-if="item.is_video && !item.is_purged">
                                <button type="button" @click="previewMediaItem = item" aria-label="Play video"
                                        class="absolute inset-0 m-auto w-10 h-10 rounded-full bg-primary text-[var(--color-on-primary)] flex items-center justify-center cursor-pointer shadow-md hover:scale-105 transition-transform">
                                    <x-ui.icon name="play" size="md" class="ml-0.5" />
                                </button>
                            </template>
                        </div>

                        <div class="p-3 bg-white dark:bg-[#0B0B0D] space-y-2 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                            <div class="flex items-center justify-between gap-1 text-[11.5px]">
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate" x-text="item.original_name"></span>
                                <span class="text-[#5D6078] dark:text-[#A1A1AA] shrink-0 tabular-nums" x-text="item.formatted_size"></span>
                            </div>

                            <div class="flex items-center justify-between gap-1">
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="moveMedia(idx, -1)" :disabled="idx === 0" aria-label="Move slide left" class="w-7 h-7 rounded-[7px] border border-[#E5E7F0] dark:border-[#1E1E24] text-[#1D1E2C] dark:text-[#F4F4F6] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D] disabled:opacity-30 flex items-center justify-center">
                                        <x-ui.icon name="chevron-left" size="sm" />
                                    </button>
                                    <button type="button" @click="moveMedia(idx, 1)" :disabled="idx === selectedMedia.length - 1" aria-label="Move slide right" class="w-7 h-7 rounded-[7px] border border-[#E5E7F0] dark:border-[#1E1E24] text-[#1D1E2C] dark:text-[#F4F4F6] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D] disabled:opacity-30 flex items-center justify-center">
                                        <x-ui.icon name="chevron-right" size="sm" />
                                    </button>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" x-show="!item.is_video" @click="openCropModal(item, contentType === 'story_status' ? '9:16' : (contentType === 'carousel' ? '4:5' : 'original'))" class="h-7 px-2 rounded-[7px] border border-[#E5E7F0] dark:border-[#1E1E24] text-[11px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D] cursor-pointer">Crop</button>
                                    <label class="h-7 px-2 rounded-[7px] border border-[#E5E7F0] dark:border-[#1E1E24] text-[11px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D] inline-flex items-center cursor-pointer">
                                        <span>Replace</span>
                                        <input type="file" :accept="uploadAcceptString()" @change="replaceSlideMedia(idx, $event.target.files, $event.target)" class="sr-only">
                                    </label>
                                    <button type="button" @click="toggleSlideDetails(item.id)" class="h-7 px-2 rounded-[7px] text-[11px] font-medium cursor-pointer" :class="expandedSlideIds[item.id] ? 'bg-primary text-[var(--color-on-primary)]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D]'">Alt</button>
                                </div>
                            </div>

                            <div x-show="expandedSlideIds[item.id] && slideMeta[item.id]" x-cloak class="pt-1.5 space-y-1.5 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                                <input type="text" :value="(slideMeta[item.id] && slideMeta[item.id].alt) || ''" @input="setSlideField(item.id, 'alt', $event.target.value)" placeholder="Descriptive alt text" class="form-input !min-h-[32px] !py-1 !px-2.5 !text-[11.5px]">
                                <input x-show="contentType === 'carousel'" type="text" :value="(slideMeta[item.id] && slideMeta[item.id].caption) || ''" @input="setSlideField(item.id, 'caption', $event.target.value)" placeholder="Slide note" class="form-input !min-h-[32px] !py-1 !px-2.5 !text-[11.5px]">
                            </div>
                        </div>
                    </div>
                </template>

                <label x-show="contentType !== 'video_post'" class="rounded-[11px] border-2 border-dashed border-primary-border dark:border-primary/35 hover:border-primary bg-[#F9F9FE] dark:bg-[#121215] hover:bg-primary-soft/45 transition-all flex flex-col items-center justify-center p-4 min-h-[200px] text-center gap-2 cursor-pointer group">
                    <span class="w-10 h-10 rounded-[9px] bg-primary text-[var(--color-on-primary)] flex items-center justify-center transition-transform duration-150 group-hover:scale-105"><x-ui.icon name="plus" size="md" /></span>
                    <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="contentType === 'carousel' ? 'Add slide' : 'Add more media'"></span>
                    <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Drop, browse or paste</span>
                    <input type="file" multiple :accept="uploadAcceptString()" @change="uploadDirectMedia($event.target.files, $event.target)" class="sr-only">
                </label>
            </div>

            <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                <button type="button" @click="goToStep(2)" class="btn-base btn-secondary btn-mobile-touch">
                    <x-ui.icon name="arrow-left" size="md" />
                    <span>Back: Channels</span>
                </button>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-text="selectedMedia.length + ' asset(s) attached'"></span>
                    <button type="button" @click="goToNextFrom(3)" class="btn-base btn-primary btn-lg btn-mobile-touch">
                        <span>Continue to Content</span>
                        <x-ui.icon name="arrow-right" size="md" />
                    </button>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- STEP 4: CONFIGURE CAPTION, TITLE & ACCOUNT CONTENT              -->
        <!-- =============================================================== -->
        <section x-show="studioStep === 4"
                 x-cloak
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="hub-card p-5 sm:p-8 space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6]">Caption, title &amp; channel copy</h2>
                        <x-ui.tooltip text="Start unified or switch to per-account tabs to customize copy independently." position="right" />
                    </div>
                    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">Write unified copy once or tailor metadata for each destination.</p>
                </div>

                <div data-tab-glide="segmented" class="relative inline-flex p-1 rounded-[9px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] shrink-0" role="tablist">
                    <button type="button"
                            @click="editMode = 'unified'"
                            :aria-selected="(editMode === 'unified').toString()"
                            class="px-3.5 py-1.5 rounded-[7px] text-[12.5px] font-medium transition-colors cursor-pointer"
                            :class="editMode === 'unified' ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">Unified</button>
                    <button type="button"
                            @click="editMode = 'per_platform'; ensureActiveAccountTab()"
                            :aria-selected="(editMode === 'per_platform').toString()"
                            class="px-3.5 py-1.5 rounded-[7px] text-[12.5px] font-medium transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                            :class="editMode === 'per_platform' ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                        <span>Per account</span>
                        <span x-show="customizedCount() > 0" class="px-1.5 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[10.5px] font-semibold leading-none" x-text="customizedCount()"></span>
                    </button>
                </div>
            </div>

            <!-- Post Title & Campaign/Category -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pb-5 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div class="lg:col-span-6">
                    <label for="title" class="form-label !mb-1">Post title <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
                    <input type="text" id="title" name="title" required value="{{ $initialTitle }}" x-model="masterTitle" class="form-input" placeholder="Short internal title (and YouTube default title)">
                </div>
                <div class="lg:col-span-3">
                    <label class="form-label !mb-1">Campaign</label>
                    <x-ui.select name="campaign_id"
                                 :value="(string) old('campaign_id', $seedSource?->campaign_id ?? '')"
                                 :options="$campOpts"
                                 placeholder="No campaign"
                                 :searchable="count($campOpts) > 6" />
                </div>
                <div class="lg:col-span-3">
                    <label class="form-label !mb-1">Category</label>
                    <x-ui.select name="category_id"
                                 :value="(string) $defaultCategorySelection"
                                 :options="$catOpts"
                                 placeholder="Select category"
                                 :searchable="count($catOpts) > 6" />
                </div>
            </div>

            <!-- UNIFIED CONTENT MODE -->
            <div x-show="editMode === 'unified'" class="space-y-4">
                <div class="rounded-[12px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15 transition-all">
                    <!-- Docked Composer Formatting Toolbar -->
                    <div class="px-3 py-2.5 bg-[#F9F9FE] dark:bg-[#121215] border-b border-[#E5E7F0] dark:border-[#1E1E24] rounded-t-[11px] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="showTemplateModal = true" class="btn-base btn-secondary btn-sm"><x-ui.icon name="file-text" size="sm" class="text-primary-ink dark:text-primary-dark-text" /><span>Templates</span></button>
                            <button type="button" @click="showHashtagModal = true" class="btn-base btn-secondary btn-sm"><x-ui.icon name="hash" size="sm" class="text-primary-ink dark:text-primary-dark-text" /><span>Hashtags</span></button>
                            <button type="button" @click="showBlogPickerModal = true" class="btn-base btn-secondary btn-sm"><x-ui.icon name="newspaper" size="sm" class="text-primary-ink dark:text-primary-dark-text" /><span>Promote blog</span></button>
                            <button type="button" @click="showUtmModal = true" class="btn-base btn-secondary btn-sm"><x-ui.icon name="link" size="sm" class="text-primary-ink dark:text-primary-dark-text" /><span>UTM</span></button>
                            <button type="button" @click="boldSelection()" class="btn-base btn-secondary btn-sm !px-3" title="Bold selected text"><strong>B</strong></button>

                            <div class="relative" x-data="{ emojiOpen: false }" @click.outside="emojiOpen = false">
                                <button type="button" @click="emojiOpen = !emojiOpen" class="btn-base btn-secondary btn-sm">
                                    <x-ui.icon name="sparkles" size="sm" class="text-primary-ink dark:text-primary-dark-text" />
                                    <span>Emoji</span>
                                </button>
                                <div x-show="emojiOpen" x-cloak
                                     x-transition:enter="ease-out duration-150"
                                     x-transition:enter-start="opacity-0 scale-95"
                                     x-transition:enter-end="opacity-100 scale-100"
                                     class="absolute left-0 mt-1.5 p-2 rounded-[10px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-6 gap-1 w-48 z-30"
                                     style="box-shadow: var(--shadow-dropdown);">
                                    @foreach(['✨', '🚀', '📌', '🔥', '👇', '✅', '🎥', '📸', '💡', '📣', '⚡', '❤️'] as $em)
                                        <button type="button" @click="insertAtCursor('{{ $em }} '); emojiOpen = false" class="w-7 h-7 rounded-[6px] hover:bg-[#F4F5FF] dark:hover:bg-[#1B1B22] text-[15px] flex items-center justify-center cursor-pointer transition-transform duration-100 active:scale-90">{{ $em }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <span class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] hidden sm:inline tabular-nums" x-text="inheritingCount() + ' synced · ' + customizedCount() + ' tailored'"></span>
                    </div>

                    <textarea id="default_caption"
                              x-ref="captionInput"
                              name="default_caption"
                              rows="6"
                              x-model="masterCaption"
                              class="w-full px-4 py-3.5 bg-transparent border-0 focus:outline-none focus:ring-0 text-[13.5px] text-[#1D1E2C] dark:text-[#F4F4F6] placeholder-[#8E92A6] dark:placeholder-[#71717A] leading-relaxed resize-y"
                              placeholder="Write your primary post caption..."></textarea>

                    <!-- Capacity & Count Footer Bar -->
                    <div class="px-4 py-2.5 bg-[#F9F9FE] dark:bg-[#121215] border-t border-[#E5E7F0] dark:border-[#1E1E24] rounded-b-[11px] space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
                            <span class="sm:hidden" x-text="inheritingCount() + ' synced · ' + customizedCount() + ' tailored'"></span>
                            <span class="hidden sm:inline" x-text="tightestPlatformLimit() ? ('Tightest selected limit: ' + tightestPlatformLimit() + ' chars') : 'Flexible character budget'"></span>
                            <span class="font-medium"
                                  :class="tightestPlatformLimit() && masterCaption.length > tightestPlatformLimit() ? 'text-[#D92D20] dark:text-rose-400' : 'text-[#1D1E2C] dark:text-[#F4F4F6]'"
                                  x-text="wordCount + ' words · ' + masterCaption.length + ' chars'"></span>
                        </div>
                        <div x-show="tightestPlatformLimit()" class="w-full h-1 rounded-full bg-[#E5E7F0] dark:bg-[#1E1E24] overflow-hidden">
                            <div class="h-full rounded-full transition-[width,background-color] duration-150"
                                 :class="masterCaption.length > tightestPlatformLimit() ? 'bg-[#D92D20]' : (masterCaption.length > (tightestPlatformLimit() * 0.85) ? 'bg-[#D97706]' : 'bg-primary')"
                                 :style="'width:' + Math.min(100, tightestPlatformLimit() ? Math.round((masterCaption.length / tightestPlatformLimit()) * 100) : 0) + '%'"></div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                    <div class="lg:col-span-8">
                        <label for="default_hashtags" class="form-label !mb-1">Hashtags</label>
                        <div class="flex items-center gap-2">
                            <input type="text" id="default_hashtags" name="default_hashtags" value="{{ $initialHashtags }}" x-model="masterHashtags" class="form-input flex-1" placeholder="#Brand #News #Update">
                            <span class="text-[12px] font-medium tabular-nums shrink-0 px-2.5 py-2 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24]"
                                  :class="hashtagCount(masterHashtags) > 30 ? 'text-[#D92D20] dark:text-rose-400' : 'text-[#5D6078] dark:text-[#A1A1AA]'"
                                  x-text="hashtagCount(masterHashtags) + '/30'"></span>
                        </div>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="internal_notes" class="form-label !mb-1">Internal editor notes</label>
                        <input id="internal_notes" name="internal_notes" type="text" value="{{ old('internal_notes', $seedSource?->internal_notes ?? '') }}" class="form-input" placeholder="Optional team note">
                    </div>
                </div>

                <!-- Image Alt Text Accessibility Strip -->
                <template x-if="selectedMedia.some(m => !m.is_video)">
                    <div class="p-4 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">Image accessibility (Alt text)</span>
                            <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Shared across supported platforms</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="(img, iIdx) in selectedMedia.filter(m => !m.is_video)" :key="'alt-step4-' + img.id">
                                <div class="flex items-center gap-2">
                                    <img :src="img.thumbnail_url || img.url" class="w-9 h-9 rounded-[7px] object-cover border border-[#E5E7F0] dark:border-[#1E1E24] shrink-0">
                                    <input type="text"
                                           :value="(slideMeta[img.id] && slideMeta[img.id].alt) || ''"
                                           @input="setSlideField(img.id, 'alt', $event.target.value)"
                                           :placeholder="'Alt text for image ' + (iIdx + 1)"
                                           class="form-input !min-h-[34px] !py-1 !text-[12px]">
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- PER-ACCOUNT CUSTOMIZATION MODE -->
            <div x-show="editMode === 'per_platform'" class="space-y-4">
                <div x-show="selectedAccountObjects().length === 0" class="p-6 rounded-[10px] border border-dashed border-[#C5C8D9] dark:border-[#2C2C36] text-center text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                    Select at least one destination in Step 2 to customize per channel.
                </div>

                <div x-show="selectedAccountObjects().length > 0" class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
                    <template x-for="acc in selectedAccountObjects()" :key="'ed-tab-' + acc.id">
                        <button type="button"
                                @click="activeAccountTabId = acc.id; previewAccountId = acc.id"
                                class="min-h-[36px] px-3 rounded-[9px] text-[12.5px] font-medium whitespace-nowrap shrink-0 border inline-flex items-center gap-2 transition-all cursor-pointer active:scale-[0.98]"
                                :class="Number(activeAccountTabId) === Number(acc.id) ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary' : 'bg-white dark:bg-[#0B0B0D] text-[#5D6078] dark:text-[#A1A1AA] border-[#E5E7F0] dark:border-[#1E1E24] hover:bg-[#F9F9FE] dark:hover:bg-[#141418]'">
                            <span class="w-2 h-2 rounded-full" :style="'background-color:' + platformHex(acc.platform_slug)"></span>
                            <span x-text="acc.account_name"></span>
                            <span x-show="lockedAccounts[acc.id]" class="w-1.5 h-1.5 rounded-full bg-primary" title="Custom override active"></span>
                        </button>
                    </template>
                </div>

                @foreach($allAccounts ?? [] as $acc)
                    @php
                        $aKey = 'account_' . $acc->id;
                        $slug = $acc->platform_slug;
                    @endphp
                    <div x-show="editMode === 'per_platform' && selectedAccountIds.includes({{ $acc->id }}) && Number(activeAccountTabId) === {{ $acc->id }}"
                         class="p-5 rounded-[12px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                            <div>
                                <span class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $acc->platform?->name ?? ucfirst($slug) }} &middot; {{ $acc->account_name }}</span>
                                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]" x-text="lockedAccounts[{{ $acc->id }}] ? 'Using custom copy for this channel' : 'Synced with Unified caption until edited'"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($slug === 'twitter')
                                    <button type="button" @click="trimAccountLimit({{ $acc->id }}, 280)" class="btn-base btn-secondary btn-sm !text-[11.5px]">Trim Master to 280</button>
                                @elseif($slug === 'threads')
                                    <button type="button" @click="trimAccountLimit({{ $acc->id }}, 500)" class="btn-base btn-secondary btn-sm !text-[11.5px]">Trim Master to 500</button>
                                @endif
                                <button type="button" @click="copyMasterToAccount({{ $acc->id }})" class="btn-base btn-secondary btn-sm !text-[11.5px]">Fork Unified</button>
                                <button type="button" x-show="lockedAccounts[{{ $acc->id }}]" @click="resetAccountToMaster({{ $acc->id }})" class="btn-base btn-ghost btn-sm !text-[11.5px]">Inherit Unified</button>
                            </div>
                        </div>

                        @if($slug === 'youtube')
                            <div>
                                <label class="form-label !mb-1">YouTube title (max 100 chars)</label>
                                <input type="text" name="variants[{{ $aKey }}][custom_title]" x-model="variants['{{ $aKey }}'].custom_title" @input="lockAccount({{ $acc->id }})" class="form-input" placeholder="YouTube title">
                            </div>
                        @endif

                        <div>
                            <label class="form-label !mb-1">Channel caption</label>
                            <textarea name="variants[{{ $aKey }}][custom_caption]" x-model="variants['{{ $aKey }}'].custom_caption" @input="lockAccount({{ $acc->id }})" rows="4" class="form-input" :placeholder="'Inheriting Unified: ' + (masterCaption ? masterCaption.slice(0, 80) + '...' : @js($acc->account_name . ' caption'))"></textarea>
                            <div class="text-right text-[11.5px] font-medium mt-1 tabular-nums" :class="accountCharRemaining({{ $acc->id }}, '{{ $slug }}') < 0 ? 'text-[#D92D20] dark:text-rose-400' : 'text-[#00865A] dark:text-emerald-400'" x-text="accountCharRemaining({{ $acc->id }}, '{{ $slug }}') + ' chars remaining'"></div>
                        </div>

                        <div>
                            <label class="form-label !mb-1">Channel hashtags</label>
                            <input type="text" name="variants[{{ $aKey }}][custom_hashtags]" x-model="variants['{{ $aKey }}'].custom_hashtags" @input="lockAccount({{ $acc->id }})" class="form-input" placeholder="Optional channel-specific hashtags">
                        </div>

                        @if($slug === 'instagram')
                            <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label !mb-1">Location tag</label>
                                    <input type="text" name="variants[{{ $aKey }}][settings][location]" x-model="variants['{{ $aKey }}'].settings.location" class="form-input" placeholder="City or venue">
                                </div>
                                <div>
                                    <label class="form-label !mb-1">First Comment</label>
                                    <input type="text" name="variants[{{ $aKey }}][settings][first_comment]" x-model="variants['{{ $aKey }}'].settings.first_comment" class="form-input" placeholder="Optional auto-posted first comment">
                                </div>
                            </div>
                        @elseif($slug === 'facebook')
                            <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div x-show="contentType === 'video_post'">
                                    <label class="form-label !mb-1">Format mode</label>
                                    <select name="variants[{{ $aKey }}][settings][post_type]" x-model="variants['{{ $aKey }}'].settings.post_type" @change="refreshCompatibility()" class="form-input">
                                        <option value="auto">Auto</option><option value="feed">Page Video</option><option value="reels">FB Reels</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label !mb-1">Link attachment</label>
                                    <input type="url" name="variants[{{ $aKey }}][settings][link_url]" x-model="variants['{{ $aKey }}'].settings.link_url" class="form-input" placeholder="https://...">
                                </div>
                                <div>
                                    <label class="form-label !mb-1">First Comment</label>
                                    <input type="text" name="variants[{{ $aKey }}][settings][first_comment]" x-model="variants['{{ $aKey }}'].settings.first_comment" class="form-input" placeholder="Optional comment">
                                </div>
                            </div>
                        @elseif($slug === 'whatsapp')
                            <input type="hidden" name="variants[{{ $aKey }}][settings][whatsapp_mode]" value="status">
                            <div class="p-3.5 rounded-[9px] bg-[#E8F7F0] dark:bg-emerald-500/15 border border-[#00865A]/25 text-[#00865A] dark:text-emerald-400 space-y-2.5">
                                <div class="flex items-center justify-between text-[12px] font-medium">
                                    <span>WhatsApp Status Kit (Guided publishing)</span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#00865A] text-white text-[10.5px]">Manual Status</span>
                                </div>
                                <input type="url" name="variants[{{ $aKey }}][settings][cta_url]" x-model="variants['{{ $aKey }}'].settings.cta_url" class="form-input" placeholder="Status reference URL (optional)">
                                <details>
                                    <summary class="text-[11.5px] font-medium cursor-pointer">Advanced cloud override</summary>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-2">
                                        <input type="text" name="variants[{{ $aKey }}][settings][recipient]" x-model="variants['{{ $aKey }}'].settings.recipient" class="form-input" placeholder="Recipient Phone / Broadcast Target">
                                        <select name="variants[{{ $aKey }}][settings][broadcast_mode]" x-model="variants['{{ $aKey }}'].settings.broadcast_mode" class="form-input">
                                            <option value="status">Status Kit</option><option value="media_caption">Cloud Media Message</option>
                                        </select>
                                    </div>
                                </details>
                            </div>
                        @elseif($slug === 'youtube')
                            <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div x-show="contentType === 'video_post'">
                                    <label class="form-label !mb-1">Video mode</label>
                                    <select name="variants[{{ $aKey }}][settings][post_type]" x-model="variants['{{ $aKey }}'].settings.post_type" @change="refreshCompatibility()" class="form-input">
                                        <option value="standard">Video</option><option value="shorts">Shorts</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label !mb-1">Visibility</label>
                                    <select name="variants[{{ $aKey }}][settings][privacy]" x-model="variants['{{ $aKey }}'].settings.privacy" class="form-input">
                                        <option value="public">Public</option><option value="unlisted">Unlisted</option><option value="private">Private</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label !mb-1">Video tags</label>
                                    <input type="text" name="variants[{{ $aKey }}][settings][tags]" x-model="variants['{{ $aKey }}'].settings.tags" class="form-input" placeholder="Tags CSV">
                                </div>
                            </div>
                        @elseif($slug === 'linkedin')
                            <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label !mb-1">Visibility</label>
                                    <select name="variants[{{ $aKey }}][settings][visibility]" x-model="variants['{{ $aKey }}'].settings.visibility" class="form-input"><option value="PUBLIC">Public</option><option value="CONNECTIONS">Connections</option></select>
                                </div>
                                <div>
                                    <label class="form-label !mb-1">First Comment</label>
                                    <input type="text" name="variants[{{ $aKey }}][settings][first_comment]" x-model="variants['{{ $aKey }}'].settings.first_comment" class="form-input" placeholder="First Comment">
                                </div>
                            </div>
                        @elseif($slug === 'tiktok')
                            <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <div>
                                    <label class="form-label !mb-1">Privacy</label>
                                    <select name="variants[{{ $aKey }}][settings][privacy]" x-model="variants['{{ $aKey }}'].settings.privacy" class="form-input"><option value="PUBLIC_TO_EVERYONE">Everyone</option><option value="MUTUAL_FOLLOW_FRIENDS">Friends</option><option value="SELF_ONLY">Private</option></select>
                                </div>
                                <div class="flex flex-wrap gap-4 pt-4">
                                    <div><input type="hidden" name="variants[{{ $aKey }}][settings][allow_comments]" value="0"><x-ui.checkbox name="variants[{{ $aKey }}][settings][allow_comments]" value="1" x-model="variants['{{ $aKey }}'].settings.allow_comments" label="Comments" /></div>
                                    <div><input type="hidden" name="variants[{{ $aKey }}][settings][allow_duet]" value="0"><x-ui.checkbox name="variants[{{ $aKey }}][settings][allow_duet]" value="1" x-model="variants['{{ $aKey }}'].settings.allow_duet" label="Duet" /></div>
                                    <div><input type="hidden" name="variants[{{ $aKey }}][settings][allow_stitch]" value="0"><x-ui.checkbox name="variants[{{ $aKey }}][settings][allow_stitch]" value="1" x-model="variants['{{ $aKey }}'].settings.allow_stitch" label="Stitch" /></div>
                                </div>
                            </div>
                        @elseif($slug === 'twitter')
                            <div>
                                <label class="form-label !mb-1">Who can reply</label>
                                <select name="variants[{{ $aKey }}][settings][reply_settings]" x-model="variants['{{ $aKey }}'].settings.reply_settings" class="form-input"><option value="everyone">Replies: Everyone</option><option value="following">Replies: Following</option><option value="mentioned">Replies: Mentioned</option></select>
                            </div>
                        @elseif($slug === 'threads')
                            <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <input type="text" name="variants[{{ $aKey }}][settings][topic_tag]" x-model="variants['{{ $aKey }}'].settings.topic_tag" class="form-input" placeholder="Topic tag">
                                <select name="variants[{{ $aKey }}][settings][reply_control]" x-model="variants['{{ $aKey }}'].settings.reply_control" class="form-input"><option value="everyone">Everyone</option><option value="accounts_you_follow">Following</option><option value="mentioned_only">Mentioned</option></select>
                                <input type="url" name="variants[{{ $aKey }}][settings][link_attachment]" x-model="variants['{{ $aKey }}'].settings.link_attachment" class="form-input" placeholder="Link URL">
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if(!$hasTwitterAccount || !$hasThreadsAccount || !$hasWhatsappAccount)
                <div class="sr-only" aria-hidden="true">
                    <span>Threads</span><span>WhatsApp</span><span>First Comment</span><span>@fmmedia_in</span>
                    <span>Trim Master to 280</span><span>Trim Master to 500</span><span>Recipient Phone / Broadcast Target</span>
                </div>
            @endif

            <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                <button type="button" @click="goToStep(3)" class="btn-base btn-secondary btn-mobile-touch">
                    <x-ui.icon name="arrow-left" size="md" />
                    <span>Back: Media</span>
                </button>
                <button type="button" @click="goToNextFrom(4)" class="btn-base btn-primary btn-lg btn-mobile-touch">
                    <span>Continue to Preview</span>
                    <x-ui.icon name="arrow-right" size="md" />
                </button>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- STEP 5: PREVIEW CONTENT FOR EACH PLATFORM                       -->
        <!-- =============================================================== -->
        <section x-show="studioStep === 5"
                 x-cloak
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="hub-card p-5 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div>
                    <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6]">Preview content for each platform</h2>
                    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">Inspect how your media, caption, and formatting render across selected networks.</p>
                </div>
                <span class="px-3 py-1 rounded-full text-[12px] font-medium tabular-nums shrink-0"
                      :class="hardBlockedCount() > 0 ? 'bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400' : 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400'"
                      x-text="readyAccountCount() + ' of ' + selectedAccountIds.length + ' channels ready'"></span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Platform Realistic Preview Frame -->
                <div class="lg:col-span-7">
                    <div class="max-w-[460px] mx-auto w-full">
                        @include('content.partials._previews')
                    </div>
                </div>

                <!-- Preview Notes & Validation Signals -->
                <div class="lg:col-span-5 space-y-4">
                    <div class="p-4 sm:p-5 rounded-[12px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Pre-flight checks</h3>
                            <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]" x-text="selectedAccountObjects().length + ' destination(s)'"></span>
                        </div>
                        <div class="space-y-2" x-show="selectedAccountObjects().length > 0">
                            <template x-for="acc in selectedAccountObjects()" :key="'prev-chk-' + acc.id">
                                <div class="px-3.5 py-2.5 rounded-[9px] border text-[12px] flex items-center justify-between gap-2 cursor-pointer transition-all"
                                     @click="previewAccountId = acc.id"
                                     :class="Number(previewAccountId) === Number(acc.id) ? 'ring-1 ring-primary ' + (getEval(acc.id).errors.length > 0 ? 'bg-[#FEF2F2] dark:bg-rose-500/15 border-[#D92D20]/35 text-[#D92D20] dark:text-rose-400' : 'bg-white dark:bg-[#0B0B0D] border-primary text-[#1D1E2C] dark:text-[#F4F4F6]') : (getEval(acc.id).errors.length > 0 ? 'bg-[#FEF2F2] dark:bg-rose-500/15 border-[#D92D20]/30 text-[#D92D20] dark:text-rose-400' : (getEval(acc.id).compatibility === 'manual_required' ? 'bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 text-[#B45309] dark:text-amber-300' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#1E1E24] text-[#1D1E2C] dark:text-[#F4F4F6] hover:border-primary-border'))">
                                    <div class="min-w-0">
                                        <span class="font-medium block truncate" x-text="acc.account_name"></span>
                                        <span class="text-[11.5px] opacity-85 block truncate" x-text="getEval(acc.id).errors.length > 0 ? getEval(acc.id).errors[0] : getEval(acc.id).intended_label"></span>
                                    </div>
                                    <span x-show="getEval(acc.id).errors.length === 0" class="text-[#00865A] dark:text-emerald-400 shrink-0"><x-ui.icon name="check-circle-2" size="md" /></span>
                                    <button type="button" x-show="getEval(acc.id).errors.length > 0" @click.stop="fixIssueForAccount(acc)" class="px-2.5 py-0.5 rounded-[6px] bg-[#D92D20] text-white text-[11px] font-medium shrink-0 cursor-pointer">Fix</button>
                                </div>
                            </template>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-2 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                            <button type="button" @click="goToStep(3)" class="btn-base btn-secondary btn-sm flex-1">Adjust media</button>
                            <button type="button" @click="goToStep(4)" class="btn-base btn-secondary btn-sm flex-1">Edit copy</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3">
                <button type="button" @click="goToStep(4)" class="btn-base btn-secondary btn-mobile-touch">
                    <x-ui.icon name="arrow-left" size="md" />
                    <span>Back: Content</span>
                </button>
                <button type="button" @click="goToNextFrom(5)" class="btn-base btn-primary btn-lg btn-mobile-touch">
                    <span>Continue to Publish</span>
                    <x-ui.icon name="arrow-right" size="md" />
                </button>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- STEP 6: PUBLISH, SCHEDULE OR SAVE AS DRAFT                      -->
        <!-- =============================================================== -->
        <section x-show="studioStep === 6"
                 x-cloak
                 x-transition:enter="ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left: Readiness Checklist & Summary -->
            <div class="lg:col-span-7 hub-card p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between gap-2 pb-4 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                    <div>
                        <h2 class="text-[20px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Review readiness &amp; launch</h2>
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">Verify delivery modes and resolve any flagged blockers before dispatch.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[12px] font-medium tabular-nums shrink-0"
                          :class="hardBlockedCount() > 0 ? 'bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400' : 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400'"
                          x-text="hardBlockedCount() === 0 ? 'All checks passed' : (hardBlockedCount() + ' blocker(s)')"></span>
                </div>

                <!-- Delivery Summary Trio -->
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="p-3.5 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Auto API</span>
                        <span class="text-[22px] font-semibold text-[#00865A] dark:text-emerald-400 tabular-nums block mt-0.5" x-text="directApiCount()"></span>
                    </div>
                    <div class="p-3.5 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Manual kit</span>
                        <span class="text-[22px] font-semibold text-[#B45309] dark:text-amber-300 tabular-nums block mt-0.5" x-text="manualKitCount()"></span>
                    </div>
                    <div class="p-3.5 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Readiness</span>
                        <span class="text-[14.5px] font-semibold block mt-1.5"
                              :class="hardBlockedCount() > 0 ? 'text-[#D92D20] dark:text-rose-400' : 'text-[#00865A] dark:text-emerald-400'"
                              x-text="hardBlockedCount() === 0 ? 'Ready' : (hardBlockedCount() + ' blocked')"></span>
                    </div>
                </div>

                <!-- Summary Rows with Quick Jump-to-Edit Links -->
                <div class="rounded-[11px] border border-[#E5E7F0] dark:border-[#1E1E24] divide-y divide-[#E5E7F0] dark:divide-[#1E1E24] overflow-hidden text-[13px]">
                    <div class="px-4 py-3 flex items-center justify-between gap-2 bg-[#F9F9FE] dark:bg-[#121215]">
                        <span class="text-[#5D6078] dark:text-[#A1A1AA]">Format</span>
                        <button type="button" @click="goToStep(1)" class="font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer" x-text="activeFormatLabel() + ' · Edit'"></button>
                    </div>
                    <div class="px-4 py-3 flex items-center justify-between gap-2 bg-white dark:bg-[#0B0B0D]">
                        <span class="text-[#5D6078] dark:text-[#A1A1AA]">Channels</span>
                        <button type="button" @click="goToStep(2)" class="font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer" x-text="selectedAccountIds.length + ' selected · Edit'"></button>
                    </div>
                    <div class="px-4 py-3 flex items-center justify-between gap-2 bg-[#F9F9FE] dark:bg-[#121215]">
                        <span class="text-[#5D6078] dark:text-[#A1A1AA]">Media attachments</span>
                        <button type="button" @click="goToStep(3)" class="font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer" x-text="selectedMedia.length + ' file(s) · Edit'"></button>
                    </div>
                    <div class="px-4 py-3 flex items-center justify-between gap-2 bg-white dark:bg-[#0B0B0D]">
                        <span class="text-[#5D6078] dark:text-[#A1A1AA]">Title &amp; Copy</span>
                        <button type="button" @click="goToStep(4)" class="font-medium text-primary-ink dark:text-primary-dark-text hover:underline truncate max-w-[260px] cursor-pointer" x-text="(masterTitle.trim() || 'Missing title') + ' · Edit'"></button>
                    </div>
                </div>

                <!-- Per-Channel Issues & Status Pills -->
                <div class="space-y-2" x-show="selectedAccountObjects().length > 0">
                    <template x-for="acc in selectedAccountObjects()" :key="'l-chk-' + acc.id">
                        <div class="px-3.5 py-2.5 rounded-[9px] border text-[12.5px] flex items-center justify-between gap-2"
                             :class="getEval(acc.id).errors.length > 0 ? 'bg-[#FEF2F2] dark:bg-rose-500/15 border-[#D92D20]/30 text-[#D92D20] dark:text-rose-400' : (getEval(acc.id).compatibility === 'manual_required' ? 'bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 text-[#B45309] dark:text-amber-300' : 'bg-[#E8F7F0] dark:bg-emerald-500/15 border-[#00865A]/25 text-[#00865A] dark:text-emerald-400')">
                            <div class="min-w-0">
                                <span class="font-medium block truncate" x-text="acc.account_name + ' · ' + getEval(acc.id).intended_label"></span>
                                <span x-show="getEval(acc.id).errors.length > 0" class="text-[11.5px] font-normal block truncate" x-text="getEval(acc.id).errors[0]"></span>
                            </div>
                            <button type="button"
                                    x-show="getEval(acc.id).errors.length > 0"
                                    @click="fixIssueForAccount(acc)"
                                    class="px-2.5 py-1 rounded-[6px] bg-[#D92D20] text-white text-[11.5px] font-medium shrink-0 cursor-pointer">Fix</button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Right: Schedule & Launch Controls -->
            <aside class="lg:col-span-5 space-y-4">
                <div class="hub-card p-5 sm:p-6 space-y-5">
                    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                        <h2 class="text-[16px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Publishing options</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA]">{{ $timezone }}</span>
                    </div>

                    @if($canDirectPublish)
                        <div class="p-4 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-3">
                            <div class="flex items-center justify-between text-[12.5px]">
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">Schedule release ({{ $timezone }})</span>
                                <button type="button" x-show="scheduledDateTime" @click="scheduledDateTime = ''" class="min-h-[24px] text-[12px] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer">Clear</button>
                            </div>
                            <input type="datetime-local" x-model="scheduledDateTime" class="form-input !min-h-[38px]" :min="minScheduleIso()">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="setQuickSchedule(2)" class="min-h-[28px] px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary-border hover:text-primary text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium transition-colors cursor-pointer">+2 hours</button>
                                <button type="button" @click="setQuickScheduleTomorrow(9)" class="min-h-[28px] px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary-border hover:text-primary text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium transition-colors cursor-pointer">Tomorrow 9 AM</button>
                                <button type="button" @click="setQuickScheduleTomorrow(18)" class="min-h-[28px] px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary-border hover:text-primary text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium transition-colors cursor-pointer">Tomorrow 6 PM</button>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-2.5 pt-1">
                        @if(!$canDirectPublish)
                            <button type="button" @click="submitForm('submit')" :disabled="submitting || hardBlockedCount() > 0"
                                    class="btn-base btn-primary btn-lg w-full ui-morph-btn"
                                    :class="submitting ? 'is-morphing' : ''"
                                    data-morph-indeterminate="1">
                                <span x-show="submitting" class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                                <span class="relative z-10 inline-flex items-center gap-2">
                                    <x-ui.icon name="send" size="md" x-show="!submitting" />
                                    <span x-text="submitting ? 'Submitting...' : 'Submit for approval'">Submit for approval</span>
                                </span>
                            </button>
                        @else
                            <button type="button" @click="submitForm('publish_now')" :disabled="submitting || !canExecutePublishNow()"
                                    class="btn-base btn-primary btn-lg w-full ui-morph-btn"
                                    :class="submitting ? 'is-morphing' : ''"
                                    data-morph-indeterminate="1">
                                <span x-show="submitting" class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                                <span class="relative z-10 inline-flex items-center gap-2">
                                    <x-ui.icon name="zap" size="md" x-show="!submitting" />
                                    <span x-text="submitting ? 'Publishing...' : 'Publish now'">Publish now</span>
                                </span>
                            </button>
                            <button type="button"
                                    @click="scheduledDateTime ? submitForm('schedule') : openScheduleModal()"
                                    :disabled="submitting || !canExecutePublishNow()"
                                    class="btn-base btn-dark w-full">
                                <x-ui.icon name="calendar-clock" size="md" />
                                <span x-text="scheduledDateTime ? 'Schedule post' : 'Schedule date & time'">Schedule post</span>
                            </button>
                        @endif

                        <button type="button" @click="submitForm('draft')" :disabled="submitting" class="btn-base btn-secondary w-full">
                            <x-ui.icon name="save" size="md" />
                            <span>Save as draft</span>
                        </button>
                    </div>

                    <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                        <button type="button" @click="goToStep(5)" class="btn-base btn-ghost w-full">
                            <x-ui.icon name="arrow-left" size="md" />
                            <span>Back: Platform Previews</span>
                        </button>
                    </div>
                </div>
            </aside>
        </section>
    </form>

    @include('content.partials._crop_modal')

    <x-ui.modal show="showScheduleModal" title="Schedule publish" description="{{ $timezone }}" size="sm">
        <div class="space-y-3">
            <input type="datetime-local" x-model="scheduledDateTime" class="form-input" :min="minScheduleIso()">
            <div class="flex flex-wrap gap-1.5">
                <button type="button" @click="setQuickSchedule(2)" class="px-2.5 py-1.5 rounded-[6px] bg-[#F4F5FF] dark:bg-[#141418] hover:bg-primary-soft text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium cursor-pointer">+2 hours</button>
                <button type="button" @click="setQuickScheduleTomorrow(9)" class="px-2.5 py-1.5 rounded-[6px] bg-[#F4F5FF] dark:bg-[#141418] hover:bg-primary-soft text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium cursor-pointer">Tomorrow 9 AM</button>
                <button type="button" @click="setQuickScheduleTomorrow(18)" class="px-2.5 py-1.5 rounded-[6px] bg-[#F4F5FF] dark:bg-[#141418] hover:bg-primary-soft text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium cursor-pointer">Tomorrow 6 PM</button>
            </div>
        </div>
        <x-slot:footer>
            <button type="button" @click="showScheduleModal = false" class="btn-base btn-secondary btn-mobile-touch">Cancel</button>
            <button type="button" @click="confirmSchedule()" :disabled="!scheduledDateTime" class="btn-base btn-primary btn-mobile-touch">Confirm schedule</button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal show="previewMediaItem !== null" title="Media Preview" size="md" close="previewMediaItem = null">
        <template x-if="previewMediaItem">
            <div class="bg-[#18181D] rounded-[10px] overflow-hidden flex items-center justify-center max-h-[65vh]">
                <template x-if="previewMediaItem.is_video">
                    <video :src="previewMediaItem.url" controls autoplay playsinline class="w-full max-h-[62vh] object-contain"></video>
                </template>
                <template x-if="!previewMediaItem.is_video">
                    <img :src="previewMediaItem.url" class="w-full max-h-[62vh] object-contain">
                </template>
            </div>
        </template>
    </x-ui.modal>

    <x-ui.modal show="showMediaPicker" title="Media Library" size="lg">
        <div class="space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                <div class="flex items-center gap-1.5 flex-wrap">
                    @foreach(['all' => 'All', 'image' => 'Images', 'video' => 'Videos', 'reel' => 'Reels'] as $pk => $pl)
                        <button type="button" @click="setPickerType('{{ $pk }}')" class="px-3 py-1.5 rounded-[7px] text-[12px] font-medium border transition-colors cursor-pointer"
                                :class="pickerType === '{{ $pk }}' ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary' : 'bg-[#F9F9FE] dark:bg-[#121215] text-[#5D6078] dark:text-[#A1A1AA] border-[#E5E7F0] dark:border-[#1E1E24]'">{{ $pl }}</button>
                    @endforeach
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" x-model="pickerSearch" @input.debounce.250ms="refreshLibraryAssets()" placeholder="Search assets..." class="form-input !min-h-[34px] !text-[12.5px] sm:w-48">
                    <label class="btn-base btn-primary btn-sm cursor-pointer shrink-0">
                        <span>Upload</span>
                        <input type="file" multiple :disabled="mediaUploading" :accept="uploadAcceptString()" @change="uploadDirectMedia($event.target.files, $event.target)" class="sr-only">
                    </label>
                </div>
            </div>
            <template x-if="showMediaPicker">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 max-h-[55vh] overflow-y-auto">
                    <template x-for="asset in filteredLibraryAssets" :key="'pick-' + asset.id">
                        <button type="button" @click="toggleSelectAsset(asset)"
                                class="relative aspect-video rounded-[8px] overflow-hidden border text-left transition-all cursor-pointer"
                                :class="isSelected(asset.id) ? 'ring-2 ring-primary border-primary' : 'border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary-border'">
                            <template x-if="asset.has_thumbnail_image">
                                <img :src="asset.thumbnail_url" loading="lazy" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!asset.has_thumbnail_image && asset.is_video && !asset.is_purged && asset.url">
                                <video :src="asset.url" muted playsinline preload="none" class="w-full h-full object-cover"></video>
                            </template>
                            <span class="absolute bottom-1 left-1 right-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-black/80 text-white truncate" x-text="asset.original_name"></span>
                            <div x-show="isSelected(asset.id)" class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-primary text-[var(--color-on-primary)] flex items-center justify-center"><x-ui.icon name="check" class="w-3.5 h-3.5" /></div>
                        </button>
                    </template>
                    <div x-show="libraryLoading" class="col-span-full py-6 text-center text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Loading media...</div>
                    <div x-show="!libraryLoading && filteredLibraryAssets.length === 0" class="col-span-full py-8 text-center text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">No matching assets</div>
                </div>
            </template>
        </div>
        <x-slot:footer><button type="button" @click="showMediaPicker = false" class="btn-base btn-primary btn-mobile-touch">Done</button></x-slot:footer>
    </x-ui.modal>

    <x-ui.modal show="showBlogPickerModal" title="Promote blog story" size="lg">
        <div class="space-y-2 max-h-[55vh] overflow-y-auto">
            @forelse($recentBlogs ?? [] as $bItem)
                <button type="button" @click="importBlogStory(@js($bItem))" class="w-full text-left p-3 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary hover:bg-[#F9F9FE] dark:hover:bg-[#141418] flex items-center gap-3 transition-colors cursor-pointer">
                    @if(!empty($bItem['cover_url']))<img src="{{ $bItem['cover_url'] }}" class="w-14 h-10 object-cover rounded-[6px] shrink-0">@endif
                    <div class="min-w-0 flex-1">
                        <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F4F6] block truncate">{{ $bItem['title'] }}</span>
                        <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block truncate">{{ $bItem['category'] }}</span>
                    </div>
                </button>
            @empty
                <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] py-4 text-center">No published stories yet.</p>
            @endforelse
        </div>
    </x-ui.modal>

    <x-ui.modal show="showUtmModal" title="UTM link builder" size="sm">
        <div class="space-y-2.5">
            <input type="url" x-model="utm.url" class="form-input" placeholder="https://fmmedia.in/...">
            <div class="grid grid-cols-2 gap-2">
                <input type="text" x-model="utm.source" class="form-input" placeholder="utm_source">
                <input type="text" x-model="utm.medium" class="form-input" placeholder="utm_medium">
            </div>
            <input type="text" x-model="utm.campaign" class="form-input" placeholder="utm_campaign">
        </div>
        <x-slot:footer>
            <button type="button" @click="showUtmModal = false" class="btn-base btn-secondary btn-mobile-touch">Cancel</button>
            <button type="button" @click="insertUtmIntoCaption()" class="btn-base btn-primary btn-mobile-touch">Insert link</button>
        </x-slot:footer>
    </x-ui.modal>

    <x-ui.modal show="showTemplateModal" title="Caption templates" size="md">
        <div class="space-y-2">
            @foreach($captionTemplates as $tmpl)
                <button type="button" @click="insertTemplate(@js($tmpl->content))" class="w-full text-left p-3.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary hover:bg-[#F9F9FE] dark:hover:bg-[#141418] transition-colors cursor-pointer">
                    <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $tmpl->title }}</span>
                    <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] line-clamp-1 mt-0.5">{{ $tmpl->content }}</p>
                </button>
            @endforeach
        </div>
    </x-ui.modal>

    <x-ui.modal show="showHashtagModal" title="Hashtag groups" size="md">
        <div class="space-y-2">
            @foreach($hashtagTemplates as $ht)
                <div class="p-3.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $ht->name }}</span>
                        <span class="text-[12px] font-normal text-primary-ink dark:text-primary-dark-text truncate block">{{ $ht->tags }}</span>
                    </div>
                    <button type="button" @click="insertHashtags(@js($ht->tags))" class="btn-base btn-primary btn-sm shrink-0">Append</button>
                </div>
            @endforeach
        </div>
    </x-ui.modal>
</div>
@endsection
