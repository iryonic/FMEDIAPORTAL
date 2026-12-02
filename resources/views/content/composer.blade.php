@extends('layouts.app')

@php
    $isEdit = isset($content);
    $seedSource = $content ?? ($duplicateSource ?? null);
    $pageTitle = $isEdit ? 'Edit post' : 'Content studio';
    $selectedPlatforms = old('target_platforms', $seedSource ? $seedSource->target_platforms : ['instagram', 'linkedin', 'twitter']);
    $selectedMediaIds = old('media_ids', $seedSource ? $seedSource->media->pluck('id')->toArray() : []);
    $isCreator = auth()->user()->hasRole('Creator');
    $autoApproveEnabled = \App\Models\SystemSetting::isAutoApproveEnabled();
    $canDirectPublish = !$isCreator || $autoApproveEnabled;

    $allSlugs = ['instagram', 'facebook', 'linkedin', 'youtube', 'twitter', 'tiktok', 'threads', 'whatsapp'];
    $defaultCategorySelection = old('category_id', $seedSource ? $seedSource->category_id : ($defaultCategoryId ?? ''));

    $initialVariants = [];
    foreach ($allSlugs as $pSlug) {
        $existingVar = $seedSource ? $seedSource->getVariant($pSlug) : null;
        $existingSettings = is_array($existingVar?->platform_settings) ? $existingVar->platform_settings : [];
        $oldVar = old("variants.{$pSlug}", []);
        $oldSettings = is_array($oldVar['settings'] ?? null) ? $oldVar['settings'] : [];

        $mergedSettings = array_merge([
            'post_type' => $pSlug === 'instagram' ? 'feed' : 'standard',
            'first_comment' => '',
            'location' => '',
            'link_url' => '',
            'privacy' => $pSlug === 'tiktok' ? 'PUBLIC_TO_EVERYONE' : 'public',
            'category_id' => '25',
            'tags' => '',
            'made_for_kids' => false,
            'visibility' => 'PUBLIC',
            'disable_reshare' => false,
            'reply_settings' => 'everyone',
            'allow_comments' => true,
            'allow_duet' => true,
            'allow_stitch' => true,
            'reply_control' => 'everyone',
            'topic_tag' => '',
            'link_attachment' => '',
            'recipient' => '',
            'cta_url' => '',
            'broadcast_mode' => 'media_caption',
        ], $existingSettings, $oldSettings);

        foreach (['made_for_kids', 'disable_reshare', 'allow_comments', 'allow_duet', 'allow_stitch'] as $boolKey) {
            $mergedSettings[$boolKey] = filter_var($mergedSettings[$boolKey] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        $initialVariants[$pSlug] = [
            'custom_title' => $oldVar['custom_title'] ?? ($existingVar?->custom_title ?? ''),
            'custom_caption' => $oldVar['custom_caption'] ?? ($existingVar?->custom_caption ?? ''),
            'custom_hashtags' => $oldVar['custom_hashtags'] ?? ($existingVar?->custom_hashtags ?? ''),
            'settings' => $mergedSettings,
        ];
    }

    $accountMeta = [];
    foreach ($allSlugs as $pSlug) {
        $acc = isset($accountsByPlatform) ? $accountsByPlatform->get($pSlug) : null;
        $accountMeta[$pSlug] = $acc ? [
            'name' => $acc->account_name,
            'username' => $acc->account_username,
            'status' => $acc->connection_status,
            'avatar' => $acc->account_avatar,
        ] : null;
    }

    $initialMedia = $seedSource ? $seedSource->media : ($preselectedMedia ?? collect());
    if (!empty($selectedMediaIds) && $initialMedia->isEmpty()) {
        $initialMedia = \App\Models\MediaAsset::whereIn('id', $selectedMediaIds)->get();
    }
    $selectedMediaPayload = $initialMedia->map(fn($m) => [
        'id' => $m->id,
        'original_name' => $m->original_name,
        'url' => $m->url,
        'thumbnail_url' => $m->thumbnail_url,
        'has_thumbnail_image' => (bool) $m->has_thumbnail_image,
        'is_video' => (bool) $m->is_video,
        'is_reel' => (bool) $m->is_reel,
        'is_purged' => (bool) $m->is_purged,
        'aspect_label' => $m->aspect_label ?? ($m->is_reel ? '9:16 Vertical' : ($m->is_video ? '16:9 Video' : 'Image')),
    ])->values()->all();
@endphp

@section('title', $pageTitle)
@section('page_title', $pageTitle)

@section('content')
<div x-data="contentComposer()"
     x-init="init()"
     @keydown.ctrl.s.prevent="submitForm('draft')"
     @keydown.meta.s.prevent="submitForm('draft')"
     class="space-y-5 sm:space-y-6">

    <!-- Enterprise Studio Action Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
        <div class="flex flex-wrap items-center gap-2.5">
            @if($isEdit)
                <x-ui.status-badge :status="$content->status" />
            @elseif(isset($duplicateSource) && $duplicateSource)
                <span class="px-2.5 py-1 rounded-[8px] bg-[#FEF9C3] text-[#854D0E] text-[12px] font-semibold">Duplicated Draft</span>
            @endif
            <span class="text-[13px] text-[#52525B]">Multi-channel publishing studio &bull; <span class="font-medium text-[#111114]" x-text="selectedPlatforms.length + ' channels'"></span></span>
            <span x-show="isDirty" x-cloak class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#A16207]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#EAB308]"></span> Unsaved changes (Ctrl+S)
            </span>
            <span x-show="!isDirty && {{ $isEdit ? 'true' : 'false' }}" class="text-[12px] text-[#71717A]">
                Saved
            </span>
        </div>

        <div class="hidden lg:flex items-center gap-2.5 shrink-0">
            @if($isCreator && $autoApproveEnabled)
                <span class="px-2.5 py-1 rounded-[8px] bg-[#DCFCE7] text-[#15803D] text-[12px] font-semibold">Auto-approve active</span>
            @endif
            @if($isEdit)
                <a href="{{ route('content.create', ['duplicate_from' => $content->id]) }}" class="btn-base btn-ghost btn-sm" title="Clone into a new post">
                    <i data-lucide="copy" class="w-4 h-4"></i>
                    <span>Duplicate</span>
                </a>
            @endif
            <a href="{{ route('content.index') }}" class="btn-base btn-secondary">Cancel</a>
            <button type="button" @click="submitForm('draft')" :disabled="submitting" class="btn-base btn-outline">
                Save draft
            </button>
            @if(!$canDirectPublish)
                <button type="button" @click="submitForm('submit')" :disabled="submitting" class="btn-base btn-primary">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Submit for review</span>
                </button>
            @else
                <button type="button" @click="openScheduleModal()" :disabled="submitting" class="btn-base btn-dark">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                    <span>Schedule</span>
                </button>
                <button type="button" @click="submitForm('publish_now')" :disabled="submitting" class="btn-base btn-primary">
                    <i data-lucide="zap" class="w-4 h-4"></i>
                    <span>{{ $isCreator ? 'Publish (Auto-approved)' : 'Publish now' }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Mobile Step Tabs (< lg) -->
    <div class="lg:hidden flex items-center gap-1.5 overflow-x-auto pb-1 border-b border-[#E4E4E7]" role="tablist" aria-label="Composer steps">
        @foreach(['content' => '1. Content', 'platforms' => '2. Channels', 'preview' => '3. Preview', 'submit' => '4. Publish'] as $stepKey => $stepLabel)
        <button type="button"
                role="tab"
                :aria-selected="mobileStep === '{{ $stepKey }}'"
                @click="mobileStep = '{{ $stepKey }}'"
                class="min-h-[40px] px-3.5 rounded-[10px] text-[13px] font-medium whitespace-nowrap shrink-0 transition-colors"
                :class="mobileStep === '{{ $stepKey }}' ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE]'">
            {{ $stepLabel }}
        </button>
        @endforeach
    </div>

    <!-- Master Form -->
    <form id="composer-form"
          action="{{ $isEdit ? route('content.update', $content) : route('content.store') }}"
          method="POST"
          enctype="multipart/form-data"
          @input="markDirty()"
          @change="markDirty()">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="action" x-ref="actionInput" :value="formAction">
        <input type="hidden" name="scheduled_at" x-ref="scheduledAtInput" :value="scheduledDateTime">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7">
            <!-- Left 7 Cols: Authoring Workspace -->
            <div class="lg:col-span-7 space-y-5">

                <!-- Step 1: Broadcast Copy, Smart Tools, Media Carousel, Metadata -->
                <div class="space-y-5" :class="mobileStep === 'content' ? 'block' : 'hidden lg:block'">

                    <!-- Card 1: Smart Broadcast Composer -->
                    <div class="hub-card p-4 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E4E4E7]">
                            <div>
                                <label for="default_caption" class="form-label !mb-0 text-[15px]">Broadcast copy & authoring tools</label>
                                <p class="text-[12px] text-[#71717A] mt-0.5">Master copy syncs across all selected channels unless customized per network</p>
                            </div>
                            <div class="flex items-center gap-2 text-[12px] text-[#71717A] tabular-nums">
                                <span x-text="wordCount + ' words'"></span>
                                <span>&bull;</span>
                                <span x-text="masterCaption.length + ' chars'"></span>
                            </div>
                        </div>

                        <!-- Industry Authoring Toolbar -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="showTemplateModal = true" class="btn-base btn-secondary btn-sm">
                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                <span>Templates</span>
                            </button>
                            <button type="button" @click="showHashtagModal = true" class="btn-base btn-secondary btn-sm">
                                <i data-lucide="hash" class="w-3.5 h-3.5"></i>
                                <span>Hashtags</span>
                            </button>
                            <button type="button" @click="showBlogPickerModal = true" class="btn-base btn-secondary btn-sm">
                                <i data-lucide="newspaper" class="w-3.5 h-3.5"></i>
                                <span>Share /blogs Story</span>
                            </button>
                            <button type="button" @click="showUtmModal = true" class="btn-base btn-secondary btn-sm">
                                <i data-lucide="link" class="w-3.5 h-3.5"></i>
                                <span>UTM Link</span>
                            </button>
                            <button type="button" @click="boldSelection()" class="btn-base btn-ghost btn-sm !px-2.5 border border-[#E4E4E7]" title="Convert highlighted text to bold Unicode (LinkedIn/X)">
                                <strong class="text-[12px]">B</strong>
                            </button>

                            <!-- Quick Emoji Bar -->
                            <div class="flex items-center gap-0.5 pl-1 ml-auto">
                                @foreach(['🔴', '⚡', '📍', '🎥', '👇', '✅', '🇮🇳'] as $em)
                                    <button type="button"
                                            @click="insertAtCursor('{{ $em }} ')"
                                            class="w-7 h-7 rounded-[6px] hover:bg-[#F4F4F5] text-[14px] flex items-center justify-center transition-colors"
                                            title="Insert {{ $em }}">
                                        {{ $em }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <textarea id="default_caption"
                                  x-ref="captionInput"
                                  name="default_caption"
                                  rows="6"
                                  x-model="masterCaption"
                                  class="form-input leading-relaxed"
                                  placeholder="Write your core broadcast copy. Add breaking context, quotes, or call-to-action links — customize per platform below if needed."></textarea>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="default_hashtags" class="form-label !mb-0">Master Hashtags</label>
                                <span class="text-[11px] font-medium tabular-nums"
                                      :class="hashtagCount(masterHashtags) > 30 ? 'text-[#DC2626]' : 'text-[#71717A]'"
                                      x-text="hashtagCount(masterHashtags) + ' / 30 tags (IG max)'"></span>
                            </div>
                            <input type="text"
                                   id="default_hashtags"
                                   name="default_hashtags"
                                   x-model="masterHashtags"
                                   class="form-input"
                                   placeholder="#FmmediaIndia #IndiaNewsroom #DigitalIndia">
                        </div>
                    </div>

                    <!-- Card 2: Media Studio (Carousel Ordering + Direct Upload + Library Picker) -->
                    <div class="hub-card p-4 sm:p-6 space-y-4 transition-colors"
                         :class="mediaDragging ? 'border-[#111114] bg-[#FFFBEB]' : ''"
                         @dragover.prevent="mediaDragging = true"
                         @dragleave.prevent="mediaDragging = false"
                         @drop.prevent="handleMediaDrop($event)">
                        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <label class="form-label !mb-0 text-[15px]">Media & Carousel Studio</label>
                                    <span x-show="selectedMedia.length > 1" x-cloak class="px-2 py-0.5 rounded-[6px] bg-[#111114] text-[#FFD426] text-[11px] font-semibold" x-text="selectedMedia.length + '-slide carousel'"></span>
                                </div>
                                <p class="text-[12px] text-[#52525B] mt-0.5">Upload images, videos, or 9:16 reels (max {{ $maxUploadSizeMb ?? 100 }} MB). Drag/reorder slides — Slide #1 is the cover.</p>
                                @if(!empty($r2Usage['is_active']))
                                    <p class="text-[11px] font-medium mt-1 tabular-nums {{ ($r2Usage['tone'] ?? 'healthy') === 'critical' ? 'text-[#DC2626]' : 'text-[#52525B]' }}">
                                        Cloudflare R2 storage: {{ $r2Usage['effective_formatted'] }} / {{ $r2Usage['quota_formatted'] }} ({{ $r2Usage['percent_used'] }}% used &bull; {{ $r2Usage['remaining_formatted'] }} remaining)
                                    </p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <select x-model="uploadAssetKind"
                                        aria-label="Upload media classification"
                                        class="form-input !min-h-[34px] !py-1 !px-2.5 !text-[12px] w-auto">
                                    <option value="auto">Auto format</option>
                                    <option value="video">Video (16:9)</option>
                                    <option value="reel">Reel / Short (9:16)</option>
                                    <option value="image">Image</option>
                                </select>
                                <label class="btn-base btn-primary btn-sm btn-mobile-touch cursor-pointer">
                                    <i data-lucide="upload" class="w-4 h-4"></i>
                                    <span x-text="mediaUploading ? ('Uploading ' + uploadProgress + '%') : 'Upload from system'"></span>
                                    <input type="file"
                                           multiple
                                           :disabled="mediaUploading"
                                           accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv"
                                           @change="uploadDirectMedia($event.target.files, $event.target)"
                                           class="sr-only">
                                </label>
                                <button type="button" @click="openMediaPicker()" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                                    <i data-lucide="image-plus" class="w-4 h-4"></i>
                                    <span>Select library</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="mediaUploading" x-cloak class="space-y-1">
                            <div class="flex justify-between text-[12px] font-medium text-[#111114]">
                                <span>Uploading directly to media library & attaching...</span>
                                <span class="font-semibold tabular-nums" x-text="uploadProgress + '%'"></span>
                            </div>
                            <div class="w-full h-1.5 rounded-full bg-[#ECECEE] overflow-hidden">
                                <div class="h-full bg-[#FFD426] transition-all duration-150" :style="'width:' + uploadProgress + '%'"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <template x-for="(item, idx) in selectedMedia" :key="item.id">
                                <div class="rounded-[10px] overflow-hidden border border-[#E4E4E7] bg-white flex flex-col">
                                    <div class="relative aspect-video bg-[#111114]/10 flex items-center justify-center overflow-hidden">
                                        <template x-if="item.is_purged">
                                            <div class="w-full h-full flex flex-col items-center justify-center bg-[#F4F4F5] text-[#71717A] gap-1 px-2 text-center">
                                                <i data-lucide="cloud-off" class="w-4 h-4"></i>
                                                <span class="text-[10px] font-medium">Freed from R2</span>
                                            </div>
                                        </template>
                                        <template x-if="!item.is_purged && item.has_thumbnail_image">
                                            <img :src="item.thumbnail_url" :alt="item.original_name || ''" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="!item.is_purged && !item.has_thumbnail_image && item.is_video">
                                            <video :src="item.url" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                                        </template>
                                        <input type="hidden" name="media_ids[]" :value="item.id">

                                        <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-[5px] text-[10px] font-bold bg-[#111114]/90 text-[#FFD426]"
                                              x-text="idx === 0 ? '#1 Cover' : ('Slide #' + (idx + 1))"></span>

                                        <template x-if="item.is_video && !item.is_purged">
                                            <button type="button"
                                                    @click="previewMediaItem = item"
                                                    aria-label="Play video preview"
                                                    class="absolute inset-0 m-auto w-9 h-9 rounded-full bg-[#111114]/85 text-[#FFD426] hover:scale-105 transition-transform flex items-center justify-center shadow-sm">
                                                <i data-lucide="play" class="w-4 h-4 ml-0.5"></i>
                                            </button>
                                        </template>

                                        <button type="button"
                                                @click="removeMedia(item.id)"
                                                aria-label="Remove media"
                                                class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-[#111114]/85 text-white hover:bg-[#DC2626] flex items-center justify-center transition-colors z-10">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>

                                    <div class="px-2.5 py-2 bg-[#F4F4F5] border-t border-[#E4E4E7] flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-medium text-[#111114] truncate" x-text="item.is_reel ? 'Reel 9:16' : (item.is_video ? 'Video' : (item.original_name || 'Image'))"></span>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <button type="button"
                                                    @click="moveMedia(idx, -1)"
                                                    :disabled="idx === 0"
                                                    class="px-1.5 py-0.5 rounded bg-white border border-[#E4E4E7] text-[#111114] disabled:opacity-35"
                                                    title="Move slide left">&larr;</button>
                                            <button type="button"
                                                    @click="moveMedia(idx, 1)"
                                                    :disabled="idx === selectedMedia.length - 1"
                                                    class="px-1.5 py-0.5 rounded bg-white border border-[#E4E4E7] text-[#111114] disabled:opacity-35"
                                                    title="Move slide right">&rarr;</button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="selectedMedia.length === 0" class="col-span-full py-7 px-4 border border-dashed border-[#D4D4D8] rounded-[12px] bg-[#F4F4F5] text-center text-[13px] text-[#52525B]">
                                Drag & drop images, videos, or reels here — or use <strong>Upload from system</strong> / <strong>Select library</strong>.
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Post Metadata & Campaign Context -->
                    <div class="hub-card p-4 sm:p-6 space-y-4">
                        <h3 class="text-[15px] font-semibold text-[#111114]">Post metadata & campaign attribution</h3>

                        <div>
                            <label for="title" class="form-label">
                                Post title <span class="text-[#DC2626]">*</span>
                            </label>
                            <input type="text"
                                   id="title"
                                   name="title"
                                   required
                                   value="{{ old('title', $seedSource ? ($duplicateSource ? $seedSource->title . ' (Copy)' : $seedSource->title) : '') }}"
                                   class="form-input"
                                   placeholder="e.g. Evening News Bulletin — Digital Infrastructure Dispatch">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="campaign_id" class="form-label">Campaign</label>
                                <select id="campaign_id" name="campaign_id" class="form-input">
                                    <option value="">No campaign (Standalone)</option>
                                    @foreach($campaigns as $camp)
                                        <option value="{{ $camp->id }}" {{ old('campaign_id', $seedSource ? $seedSource->campaign_id : '') == $camp->id ? 'selected' : '' }}>
                                            {{ $camp->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="category_id" class="form-label">Category</label>
                                <select id="category_id" name="category_id" class="form-input">
                                    <option value="">Select category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ (string) $defaultCategorySelection === (string) $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="internal_notes" class="form-label">Internal reviewer & newsroom notes</label>
                            <textarea id="internal_notes"
                                      name="internal_notes"
                                      rows="2"
                                      class="form-input !min-h-[72px]"
                                      placeholder="Editorial source verification links, embargo time, or legal sign-off notes for Zeeshan Khan / Irfan Manzoor">{{ old('internal_notes', $seedSource ? $seedSource->internal_notes : '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Destinations, Channel Health & Platform-Native Settings -->
                <div class="space-y-5" :class="mobileStep === 'platforms' ? 'block' : 'hidden lg:block'">
                    <div class="hub-card p-4 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <label class="form-label !mb-0 text-[15px]">Target channels <span class="text-[#DC2626]">*</span></label>
                                <p class="text-[12px] text-[#71717A] mt-0.5">Live connection status synced from Social Accounts</p>
                            </div>
                            <span class="text-[12px] font-semibold text-[#111114] tabular-nums" x-text="selectedPlatforms.length + ' selected'"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach([
                                'instagram' => ['Instagram', '#C13584'],
                                'facebook' => ['Facebook', '#1877F2'],
                                'linkedin' => ['LinkedIn', '#0A66C2'],
                                'youtube' => ['YouTube', '#E62117'],
                                'twitter' => ['X (Twitter)', '#111111'],
                                'tiktok' => ['TikTok', '#000000'],
                                'threads' => ['Threads', '#101010'],
                                'whatsapp' => ['WhatsApp', '#25D366'],
                            ] as $slug => [$label, $hex])
                            @php
                                $acct = $accountMeta[$slug] ?? null;
                                $isReauth = $acct && $acct['status'] === 'reauth_required';
                                $isDisconnected = !$acct || $acct['status'] === 'disconnected';
                            @endphp
                            <button type="button"
                                    @click="togglePlatform('{{ $slug }}')"
                                    :aria-pressed="selectedPlatforms.includes('{{ $slug }}')"
                                    class="p-3 rounded-[10px] border text-left transition-all cursor-pointer select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426]"
                                    :class="selectedPlatforms.includes('{{ $slug }}') ? 'bg-[#111114] text-white border-[#111114]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:bg-[#F4F4F5] hover:text-[#111114]'">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 font-semibold text-[13px]">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $hex }};" aria-hidden="true"></span>
                                        <span>{{ $label }}</span>
                                    </span>
                                    @if($isReauth)
                                        <span class="px-1.5 py-0.5 rounded bg-[#FEF9C3] text-[#854D0E] text-[10px] font-semibold">Re-auth</span>
                                    @elseif(!$isDisconnected)
                                        <span class="w-2 h-2 rounded-full bg-[#22C55E]" title="Connected"></span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded bg-[#F4F4F5] text-[#71717A] text-[10px] font-medium">Unlinked</span>
                                    @endif
                                </div>
                                <span class="text-[11px] block mt-1 truncate opacity-75">
                                    {{ $acct ? ($acct['username'] ?: $acct['name']) : 'Connect in Social Accounts' }}
                                </span>
                            </button>
                            @endforeach
                        </div>

                        <template x-for="p in selectedPlatforms" :key="p">
                            <input type="hidden" name="target_platforms[]" :value="p">
                        </template>
                    </div>

                    <!-- Per-Network Copy Overrides & Native Controls -->
                    <div class="hub-card p-4 sm:p-6 space-y-4" x-show="selectedPlatforms.length > 0">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#E4E4E7]">
                            <div>
                                <h3 class="text-[15px] font-semibold text-[#111114]">Per-network customization & native settings</h3>
                                <p class="text-[12px] text-[#52525B]">Tailor copy, hashtags, privacy, and first-comment boosts per channel</p>
                            </div>
                            <div class="flex items-center gap-1 overflow-x-auto pb-1 sm:pb-0">
                                <template x-for="p in selectedPlatforms" :key="p">
                                    <button type="button"
                                            @click="activePlatformTab = p; previewPlatform = p;"
                                            class="min-h-[34px] px-3 rounded-[8px] text-[12px] font-medium capitalize shrink-0 transition-colors inline-flex items-center gap-1.5"
                                            :class="activePlatformTab === p ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE]'">
                                        <span x-text="p === 'twitter' ? 'X' : (p === 'whatsapp' ? 'WhatsApp' : p)"></span>
                                        <span x-show="hasPlatformOverride(p)" class="w-1.5 h-1.5 rounded-full bg-[#15803D]"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Instagram Native Tab -->
                        <div x-show="activePlatformTab === 'instagram'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Max 2,200 chars &bull; Max 30 hashtags &bull; Image or Video required</span>
                                <button type="button" @click="copyMasterTo('instagram')" class="btn-base btn-ghost btn-sm !text-[11px]">Copy from master</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Instagram Format</label>
                                    <select name="variants[instagram][settings][post_type]" x-model="variants.instagram.settings.post_type" class="form-input">
                                        <option value="feed">Feed Post / Carousel</option>
                                        <option value="reels">Reels (9:16 Video)</option>
                                        <option value="story">Story Frame</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label">Location Tag</label>
                                    <input type="text" name="variants[instagram][settings][location]" x-model="variants.instagram.settings.location" class="form-input" placeholder="e.g. Srinagar, India">
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Override Caption (optional)</label>
                                <textarea name="variants[instagram][custom_caption]" x-model="variants.instagram.custom_caption" rows="3" class="form-input" placeholder="Override caption for Instagram (leave blank to use Master)"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Custom Hashtags</label>
                                    <input type="text" name="variants[instagram][custom_hashtags]" x-model="variants.instagram.custom_hashtags" class="form-input" placeholder="Leave blank for Master tags">
                                </div>
                                <div>
                                    <label class="form-label">Pinned First Comment</label>
                                    <input type="text" name="variants[instagram][settings][first_comment]" x-model="variants.instagram.settings.first_comment" class="form-input" placeholder="Extra tags or CTA link note">
                                </div>
                            </div>
                        </div>

                        <!-- LinkedIn Native Tab -->
                        <div x-show="activePlatformTab === 'linkedin'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Max 3,000 chars &bull; Professional commentary</span>
                                <button type="button" @click="copyMasterTo('linkedin')" class="btn-base btn-ghost btn-sm !text-[11px]">Copy from master</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <div>
                                    <label class="form-label">Feed Visibility</label>
                                    <select name="variants[linkedin][settings][visibility]" x-model="variants.linkedin.settings.visibility" class="form-input">
                                        <option value="PUBLIC">Public (Anyone on LinkedIn)</option>
                                        <option value="CONNECTIONS">Connections / Followers only</option>
                                    </select>
                                </div>
                                <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer">
                                    <input type="hidden" name="variants[linkedin][settings][disable_reshare]" value="0">
                                    <input type="checkbox" name="variants[linkedin][settings][disable_reshare]" value="1" x-model="variants.linkedin.settings.disable_reshare" class="w-4 h-4 accent-[#111114]">
                                    <span class="text-[13px] font-medium text-[#111114]">Disable reshares on post</span>
                                </label>
                            </div>
                            <div>
                                <label class="form-label">Override Commentary (optional)</label>
                                <textarea name="variants[linkedin][custom_caption]" x-model="variants.linkedin.custom_caption" rows="3" class="form-input" placeholder="Custom editorial commentary for LinkedIn"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Custom Hashtags</label>
                                    <input type="text" name="variants[linkedin][custom_hashtags]" x-model="variants.linkedin.custom_hashtags" class="form-input" placeholder="Optional override tags">
                                </div>
                                <div>
                                    <label class="form-label">First Comment Link / Note</label>
                                    <input type="text" name="variants[linkedin][settings][first_comment]" x-model="variants.linkedin.settings.first_comment" class="form-input" placeholder="Read full report at /blogs/...">
                                </div>
                            </div>
                        </div>

                        <!-- YouTube Native Tab -->
                        <div x-show="activePlatformTab === 'youtube'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Requires Video &bull; Title max 100 chars</span>
                                <button type="button" @click="copyMasterTo('youtube')" class="btn-base btn-ghost btn-sm !text-[11px]">Copy from master</button>
                            </div>
                            <div>
                                <div class="flex justify-between">
                                    <label class="form-label">YouTube Video Title</label>
                                    <span class="text-[11px] tabular-nums" :class="(variants.youtube.custom_title || '').length > 100 ? 'text-[#DC2626]' : 'text-[#71717A]'" x-text="(variants.youtube.custom_title || '').length + ' / 100'"></span>
                                </div>
                                <input type="text" name="variants[youtube][custom_title]" x-model="variants.youtube.custom_title" class="form-input" placeholder="Defaults to Post Title if left blank">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Privacy Status</label>
                                    <select name="variants[youtube][settings][privacy]" x-model="variants.youtube.settings.privacy" class="form-input">
                                        <option value="public">Public</option>
                                        <option value="unlisted">Unlisted</option>
                                        <option value="private">Private</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label">YouTube Category</label>
                                    <select name="variants[youtube][settings][category_id]" x-model="variants.youtube.settings.category_id" class="form-input">
                                        <option value="25">News & Politics</option>
                                        <option value="28">Science & Technology</option>
                                        <option value="27">Education</option>
                                        <option value="22">People & Blogs</option>
                                        <option value="24">Entertainment</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Video Description Override</label>
                                <textarea name="variants[youtube][custom_caption]" x-model="variants.youtube.custom_caption" rows="3" class="form-input" placeholder="Description with chapters, links, and credits"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <div>
                                    <label class="form-label">Custom Hashtags / Keywords</label>
                                    <input type="text" name="variants[youtube][custom_hashtags]" x-model="variants.youtube.custom_hashtags" class="form-input" placeholder="#Shorts #IndiaNews">
                                </div>
                                <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer">
                                    <input type="hidden" name="variants[youtube][settings][made_for_kids]" value="0">
                                    <input type="checkbox" name="variants[youtube][settings][made_for_kids]" value="1" x-model="variants.youtube.settings.made_for_kids" class="w-4 h-4 accent-[#111114]">
                                    <span class="text-[13px] font-medium text-[#111114]">Declared Made for Kids</span>
                                </label>
                            </div>
                        </div>

                        <!-- X (Twitter) Native Tab -->
                        <div x-show="activePlatformTab === 'twitter'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Maximum 280 characters total (caption + hashtags)</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="trimForX()" class="btn-base btn-secondary btn-sm !text-[11px]">Trim Master to 280</button>
                                    <span class="font-semibold text-[12px] tabular-nums"
                                          :class="xRemainingChars() < 0 ? 'text-[#DC2626]' : 'text-[#15803D]'"
                                          x-text="xRemainingChars() + ' remaining'"></span>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Custom 280-char X Copy (optional)</label>
                                <textarea name="variants[twitter][custom_caption]" x-model="variants.twitter.custom_caption" rows="3" class="form-input" placeholder="Concise breaking headline or takeaway for X (leave blank for Master)"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Custom Hashtags for X</label>
                                    <input type="text" name="variants[twitter][custom_hashtags]" x-model="variants.twitter.custom_hashtags" class="form-input" placeholder="1-2 crisp tags">
                                </div>
                                <div>
                                    <label class="form-label">Who Can Reply</label>
                                    <select name="variants[twitter][settings][reply_settings]" x-model="variants.twitter.settings.reply_settings" class="form-input">
                                        <option value="everyone">Everyone</option>
                                        <option value="following">People you follow</option>
                                        <option value="mentioned">Only mentioned accounts</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Facebook Native Tab -->
                        <div x-show="activePlatformTab === 'facebook'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Page feed & Video post controls</span>
                                <button type="button" @click="copyMasterTo('facebook')" class="btn-base btn-ghost btn-sm !text-[11px]">Copy from master</button>
                            </div>
                            <div>
                                <label class="form-label">Custom Facebook Message</label>
                                <textarea name="variants[facebook][custom_caption]" x-model="variants.facebook.custom_caption" rows="3" class="form-input" placeholder="Custom Facebook post message (optional)"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Link / Story Preview URL</label>
                                    <input type="url" name="variants[facebook][settings][link_url]" x-model="variants.facebook.settings.link_url" class="form-input" placeholder="https://...">
                                </div>
                                <div>
                                    <label class="form-label">First Comment Link / CTA</label>
                                    <input type="text" name="variants[facebook][settings][first_comment]" x-model="variants.facebook.settings.first_comment" class="form-input" placeholder="Full story link in comments">
                                </div>
                            </div>
                        </div>

                        <!-- TikTok Native Tab -->
                        <div x-show="activePlatformTab === 'tiktok'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Vertical 9:16 video required &bull; Max 2,200 chars</span>
                                <button type="button" @click="copyMasterTo('tiktok')" class="btn-base btn-ghost btn-sm !text-[11px]">Copy from master</button>
                            </div>
                            <div>
                                <label class="form-label">TikTok Caption Override</label>
                                <textarea name="variants[tiktok][custom_caption]" x-model="variants.tiktok.custom_caption" rows="2" class="form-input" placeholder="TikTok hook + hashtags"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <div>
                                    <label class="form-label">Privacy Setting</label>
                                    <select name="variants[tiktok][settings][privacy]" x-model="variants.tiktok.settings.privacy" class="form-input">
                                        <option value="PUBLIC_TO_EVERYONE">Everyone (Public)</option>
                                        <option value="MUTUAL_FOLLOW_FRIENDS">Friends</option>
                                        <option value="SELF_ONLY">Private (Self Only)</option>
                                    </select>
                                </div>
                                <div class="flex flex-wrap gap-3 pt-4 text-[12px]">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="variants[tiktok][settings][allow_comments]" value="0">
                                        <input type="checkbox" name="variants[tiktok][settings][allow_comments]" value="1" x-model="variants.tiktok.settings.allow_comments" class="w-4 h-4 accent-[#111114]">
                                        <span>Comments</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="variants[tiktok][settings][allow_duet]" value="0">
                                        <input type="checkbox" name="variants[tiktok][settings][allow_duet]" value="1" x-model="variants.tiktok.settings.allow_duet" class="w-4 h-4 accent-[#111114]">
                                        <span>Duet</span>
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="variants[tiktok][settings][allow_stitch]" value="0">
                                        <input type="checkbox" name="variants[tiktok][settings][allow_stitch]" value="1" x-model="variants.tiktok.settings.allow_stitch" class="w-4 h-4 accent-[#111114]">
                                        <span>Stitch</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Threads Native Tab -->
                        <div x-show="activePlatformTab === 'threads'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Max 500 chars &bull; Image, Video, Carousel (up to 20), or Text</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="trimForLimit('threads', 500)" class="btn-base btn-secondary btn-sm !text-[11px]">Trim Master to 500</button>
                                    <span class="font-semibold text-[12px] tabular-nums"
                                          :class="remainingChars('threads', 500) < 0 ? 'text-[#DC2626]' : 'text-[#15803D]'"
                                          x-text="remainingChars('threads', 500) + ' remaining'"></span>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Threads Post Override (optional)</label>
                                <textarea name="variants[threads][custom_caption]" x-model="variants.threads.custom_caption" rows="3" class="form-input" placeholder="Short conversational update for Threads (leave blank for Master)"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="form-label">Custom Hashtags</label>
                                    <input type="text" name="variants[threads][custom_hashtags]" x-model="variants.threads.custom_hashtags" class="form-input" placeholder="#IndiaNews">
                                </div>
                                <div>
                                    <label class="form-label">Topic Tag (single)</label>
                                    <input type="text" name="variants[threads][settings][topic_tag]" x-model="variants.threads.settings.topic_tag" class="form-input" placeholder="e.g. India News">
                                </div>
                                <div>
                                    <label class="form-label">Who Can Reply</label>
                                    <select name="variants[threads][settings][reply_control]" x-model="variants.threads.settings.reply_control" class="form-input">
                                        <option value="everyone">Everyone</option>
                                        <option value="accounts_you_follow">Profiles you follow</option>
                                        <option value="mentioned_only">Mentioned only</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Link Attachment URL (text-only posts)</label>
                                <input type="url" name="variants[threads][settings][link_attachment]" x-model="variants.threads.settings.link_attachment" class="form-input" placeholder="https://fmmedia.in/blogs/...">
                            </div>
                        </div>

                        <!-- WhatsApp Native Tab -->
                        <div x-show="activePlatformTab === 'whatsapp'" class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[12px] text-[#52525B]">Image / Video / Reel / Dispatch &bull; 1,024 chars with media (4,096 text-only)</span>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="copyMasterTo('whatsapp')" class="btn-base btn-ghost btn-sm !text-[11px]">Copy from master</button>
                                    <span class="font-semibold text-[12px] tabular-nums"
                                          :class="remainingChars('whatsapp', selectedMedia.length > 0 ? 1024 : 4096) < 0 ? 'text-[#DC2626]' : 'text-[#15803D]'"
                                          x-text="remainingChars('whatsapp', selectedMedia.length > 0 ? 1024 : 4096) + ' remaining'"></span>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Recipient Phone / Broadcast Target</label>
                                    <input type="text" name="variants[whatsapp][settings][recipient]" x-model="variants.whatsapp.settings.recipient" class="form-input" placeholder="e.g. +91 98104 00108">
                                </div>
                                <div>
                                    <label class="form-label">Dispatch Format</label>
                                    <select name="variants[whatsapp][settings][broadcast_mode]" x-model="variants.whatsapp.settings.broadcast_mode" class="form-input">
                                        <option value="media_caption">Media + Caption (Image/Video/Reel)</option>
                                        <option value="text_preview">Text + Rich Link Preview</option>
                                        <option value="document_link">Bulletin Alert + Story URL</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">WhatsApp Message Override (optional)</label>
                                <textarea name="variants[whatsapp][custom_caption]" x-model="variants.whatsapp.custom_caption" rows="3" class="form-input" placeholder="Formatted WhatsApp broadcast update (*bold*, crisp bullets, CTA)"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="form-label">Custom Tags</label>
                                    <input type="text" name="variants[whatsapp][custom_hashtags]" x-model="variants.whatsapp.custom_hashtags" class="form-input" placeholder="Optional tags or source line">
                                </div>
                                <div>
                                    <label class="form-label">Story / Action CTA Link</label>
                                    <input type="url" name="variants[whatsapp][settings][cta_url]" x-model="variants.whatsapp.settings.cta_url" class="form-input" placeholder="https://fmmedia.in/blogs/...">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 4 Mobile Submit Summary Card -->
                <div class="lg:hidden space-y-4" x-show="mobileStep === 'submit'" x-cloak>
                    <div class="hub-card p-4 space-y-4">
                        <h3 class="text-[16px] font-semibold text-[#111114]">Ready to {{ $canDirectPublish ? 'publish' : 'submit' }}?</h3>
                        <div class="text-[13px] text-[#52525B] space-y-2 bg-[#F4F4F5] p-3.5 rounded-[10px] border border-[#E4E4E7]">
                            <div class="flex justify-between">
                                <span>Destinations:</span>
                                <span class="font-medium text-[#111114] capitalize" x-text="selectedPlatforms.join(', ')"></span>
                            </div>
                            <div class="flex justify-between">
                                <span>Media attached:</span>
                                <span class="font-medium text-[#111114] tabular-nums" x-text="selectedMedia.length + ' file(s)'"></span>
                            </div>
                            <div class="flex justify-between">
                                <span>Compliance checks:</span>
                                <span class="font-medium tabular-nums" :class="hasPreflightWarnings ? 'text-[#B45309]' : 'text-[#15803D]'" x-text="readyCount + '/' + selectedPlatforms.length + ' ready'"></span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2.5">
                            @if(!$canDirectPublish)
                                <button type="button" @click="submitForm('submit')" :disabled="submitting" class="btn-base btn-primary btn-lg w-full">
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                    <span>Submit for review</span>
                                </button>
                            @else
                                <button type="button" @click="submitForm('publish_now')" :disabled="submitting" class="btn-base btn-primary btn-lg w-full">
                                    <i data-lucide="zap" class="w-4 h-4"></i>
                                    <span>{{ $isCreator ? 'Publish (Auto-approved)' : 'Publish now' }}</span>
                                </button>
                                <button type="button" @click="openScheduleModal()" :disabled="submitting" class="btn-base btn-dark btn-lg w-full">
                                    <i data-lucide="calendar" class="w-4 h-4"></i>
                                    <span>Schedule post</span>
                                </button>
                            @endif
                            <button type="button" @click="submitForm('draft')" :disabled="submitting" class="btn-base btn-secondary btn-lg w-full">
                                Save as draft
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right 5 Cols / Step 3 Mobile: Pre-Flight Readiness & Interactive Multi-Platform Preview -->
            <div class="lg:col-span-5 space-y-5" :class="mobileStep === 'preview' ? 'block' : 'hidden lg:block'">
                <div class="lg:sticky lg:top-24 space-y-4">

                    <!-- Pre-Flight Platform Compliance Inspector -->
                    <div class="hub-card p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[14px] font-semibold text-[#111114] flex items-center gap-2">
                                <i data-lucide="shield-check" class="w-4 h-4 text-[#15803D]"></i>
                                <span>Pre-flight readiness check</span>
                            </h3>
                            <span class="px-2 py-0.5 rounded-[6px] text-[11px] font-semibold tabular-nums"
                                  :class="hasPreflightWarnings ? 'bg-[#FEF9C3] text-[#854D0E]' : 'bg-[#DCFCE7] text-[#15803D]'"
                                  x-text="readyCount + ' / ' + selectedPlatforms.length + ' clear'"></span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="chk in preflightChecks" :key="chk.platform">
                                <button type="button"
                                        @click="activePlatformTab = chk.platform; previewPlatform = chk.platform"
                                        class="w-full text-left px-3 py-2 rounded-[8px] border text-[12px] flex items-center justify-between gap-2 transition-colors"
                                        :class="chk.ok ? 'bg-[#F0FDF4]/60 border-[#BBF7D0] text-[#14532D]' : 'bg-[#FFFBEB] border-[#FDE68A] text-[#854D0E]'">
                                    <span class="font-semibold capitalize" x-text="chk.label"></span>
                                    <span class="truncate" x-text="chk.ok ? 'Ready to publish' : chk.issue"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Preview Toolbar + Viewport Switcher -->
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-[15px] font-semibold text-[#111114] flex items-center gap-2">
                            <i data-lucide="eye" class="w-4 h-4 text-[#52525B]"></i>
                            <span>Live channel preview</span>
                        </h3>
                        <div class="inline-flex rounded-[8px] border border-[#E4E4E7] bg-white p-0.5 text-[11px] font-medium">
                            <button type="button" @click="previewViewport = 'mobile'" class="px-2.5 py-1 rounded-[6px] transition-colors" :class="previewViewport === 'mobile' ? 'bg-[#111114] text-[#FFD426]' : 'text-[#52525B]'">Mobile</button>
                            <button type="button" @click="previewViewport = 'desktop'" class="px-2.5 py-1 rounded-[6px] transition-colors" :class="previewViewport === 'desktop' ? 'bg-[#111114] text-[#FFD426]' : 'text-[#52525B]'">Desktop</button>
                        </div>
                    </div>

                    <!-- Preview Platform Tabs -->
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                        <template x-for="p in selectedPlatforms" :key="p">
                            <button type="button"
                                    @click="previewPlatform = p; activePlatformTab = p"
                                    class="min-h-[34px] px-3 rounded-[9px] text-[12px] font-medium capitalize border shrink-0 transition-colors"
                                    :class="previewPlatform === p ? 'border-[#111114] bg-[#111114] text-[#FFD426]' : 'border-[#E4E4E7] bg-white text-[#52525B] hover:bg-[#F4F4F5]'"
                                    x-text="p === 'twitter' ? 'X' : (p === 'whatsapp' ? 'WhatsApp' : p)">
                            </button>
                        </template>
                    </div>

                    <!-- Preview Stage Width Container -->
                    <div class="mx-auto transition-all" :class="previewViewport === 'mobile' ? 'max-w-[360px]' : 'max-w-full'">

                        <!-- 1. Instagram Preview -->
                        <div x-show="previewPlatform === 'instagram'" class="hub-card p-4 bg-white space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full p-0.5" style="background-color: #C13584;">
                                        <div class="w-full h-full rounded-full bg-white flex items-center justify-center font-semibold text-[11px] text-[#111114]">FM</div>
                                    </div>
                                    <div>
                                        <span class="text-[12px] font-semibold text-[#111114] block leading-none">{{ $accountMeta['instagram']['username'] ?? 'fmmedia_in' }}</span>
                                        <span class="text-[11px] text-[#71717A]" x-text="variants.instagram.settings.location || ('Official · ' + variants.instagram.settings.post_type)"></span>
                                    </div>
                                </div>
                                <span class="px-1.5 py-0.5 rounded bg-[#F4F4F5] text-[10px] font-semibold uppercase text-[#52525B]" x-text="variants.instagram.settings.post_type"></span>
                            </div>

                            <div class="relative bg-[#F4F4F5] rounded-[10px] overflow-hidden flex items-center justify-center border border-[#E4E4E7]"
                                 :class="(variants.instagram.settings.post_type === 'reels' || variants.instagram.settings.post_type === 'story' || (currentSlideMedia() && currentSlideMedia().is_reel)) ? 'aspect-[9/16] max-h-[340px] max-w-[210px] mx-auto' : (currentSlideMedia() && currentSlideMedia().is_video ? 'aspect-video' : 'aspect-square')">
                                <template x-if="currentSlideMedia() && currentSlideMedia().has_thumbnail_image">
                                    <img :src="currentSlideMedia().thumbnail_url" alt="" class="w-full h-full object-cover">
                                </template>
                                <template x-if="currentSlideMedia() && !currentSlideMedia().has_thumbnail_image && currentSlideMedia().is_video">
                                    <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                </template>
                                <template x-if="!currentSlideMedia()">
                                    <div class="text-center text-[#71717A] p-4">
                                        <i data-lucide="image" class="w-7 h-7 mx-auto mb-1"></i>
                                        <span class="text-[12px]">Attach image or video</span>
                                    </div>
                                </template>
                                <template x-if="selectedMedia.length > 1">
                                    <div class="absolute bottom-2 inset-x-2 flex items-center justify-between pointer-events-none">
                                        <button type="button" @click="prevSlide()" class="pointer-events-auto w-7 h-7 rounded-full bg-black/70 text-white text-[12px] flex items-center justify-center">&lsaquo;</button>
                                        <span class="px-2 py-0.5 rounded-full bg-black/70 text-white text-[10px] tabular-nums" x-text="(slideIndex + 1) + ' / ' + selectedMedia.length"></span>
                                        <button type="button" @click="nextSlide()" class="pointer-events-auto w-7 h-7 rounded-full bg-black/70 text-white text-[12px] flex items-center justify-center">&rsaquo;</button>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center justify-between pt-0.5 text-[#111114]">
                                <div class="flex items-center gap-3">
                                    <i data-lucide="heart" class="w-4 h-4"></i>
                                    <i data-lucide="message-circle" class="w-4 h-4"></i>
                                    <i data-lucide="send" class="w-4 h-4"></i>
                                </div>
                                <i data-lucide="bookmark" class="w-4 h-4"></i>
                            </div>

                            <div class="text-[12px] text-[#111114] space-y-1">
                                <p class="leading-relaxed whitespace-pre-line">
                                    <span class="font-semibold">{{ $accountMeta['instagram']['username'] ?? 'fmmedia_in' }}</span>
                                    <span x-text="effectiveCaption('instagram') || 'Your caption renders live here.'"></span>
                                </p>
                                <p class="text-[#A16207] font-medium" x-text="effectiveHashtags('instagram')"></p>
                                <template x-if="variants.instagram.settings.first_comment">
                                    <div class="pt-1.5 mt-1.5 border-t border-[#F4F4F5] text-[11px] text-[#52525B]">
                                        <span class="font-semibold text-[#111114]">First comment:</span>
                                        <span x-text="variants.instagram.settings.first_comment"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- 2. LinkedIn Preview -->
                        <div x-show="previewPlatform === 'linkedin'" class="hub-card p-4 bg-white space-y-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-full text-white flex items-center justify-center font-semibold text-[12px]" style="background-color: #0A66C2;">FM</div>
                                <div>
                                    <span class="text-[12px] font-semibold text-[#111114] block leading-none">{{ $accountMeta['linkedin']['name'] ?? 'Fmmedia Network India Pvt. Ltd.' }}</span>
                                    <span class="text-[11px] text-[#52525B]" x-text="'Visibility: ' + variants.linkedin.settings.visibility + ' · Just now'"></span>
                                </div>
                            </div>

                            <p class="text-[12px] text-[#111114] leading-relaxed whitespace-pre-line" x-text="effectiveCaption('linkedin') || 'Your LinkedIn commentary renders here.'"></p>
                            <p class="text-[12px] font-medium" style="color: #0A66C2;" x-text="effectiveHashtags('linkedin')"></p>

                            <template x-if="selectedMedia.length > 0">
                                <div class="aspect-video bg-[#F4F4F5] rounded-[10px] overflow-hidden flex items-center justify-center border border-[#E4E4E7]">
                                    <template x-if="currentSlideMedia() && currentSlideMedia().has_thumbnail_image">
                                        <img :src="currentSlideMedia().thumbnail_url" alt="" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="currentSlideMedia() && !currentSlideMedia().has_thumbnail_image && currentSlideMedia().is_video">
                                        <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                    </template>
                                </div>
                            </template>

                            <template x-if="variants.linkedin.settings.first_comment">
                                <div class="p-2.5 rounded-[8px] bg-[#F4F4F5] text-[11px] text-[#52525B]">
                                    <strong class="text-[#111114]">Author Note:</strong> <span x-text="variants.linkedin.settings.first_comment"></span>
                                </div>
                            </template>

                            <div class="pt-2 border-t border-[#E4E4E7] flex items-center justify-around text-[12px] font-medium text-[#52525B]">
                                <span class="flex items-center gap-1"><i data-lucide="thumbs-up" class="w-3.5 h-3.5"></i> Like</span>
                                <span class="flex items-center gap-1"><i data-lucide="message-square" class="w-3.5 h-3.5"></i> Comment</span>
                                <span class="flex items-center gap-1"><i data-lucide="repeat" class="w-3.5 h-3.5"></i> Repost</span>
                            </div>
                        </div>

                        <!-- 3. X (Twitter) Preview -->
                        <div x-show="previewPlatform === 'twitter'" class="hub-card p-4 bg-white space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-[#111111] text-white flex items-center justify-center font-semibold text-[11px]">FM</div>
                                    <div>
                                        <span class="text-[12px] font-semibold text-[#111114]">{{ $accountMeta['twitter']['name'] ?? 'Fmmedia Desk' }}</span>
                                        <span class="text-[12px] text-[#52525B]">{{ $accountMeta['twitter']['username'] ?? '@fmmedia_in' }}</span>
                                    </div>
                                </div>
                                <span class="text-[11px] text-[#71717A] capitalize" x-text="'Replies: ' + variants.twitter.settings.reply_settings"></span>
                            </div>

                            <p class="text-[13px] text-[#111114] leading-relaxed whitespace-pre-line" x-text="effectiveCaption('twitter') || 'Your X dispatch renders here.'"></p>
                            <p class="text-[12px] text-[#A16207] font-medium" x-text="effectiveHashtags('twitter')"></p>

                            <template x-if="selectedMedia.length > 0">
                                <div class="rounded-[10px] overflow-hidden border border-[#E4E4E7] aspect-video">
                                    <template x-if="currentSlideMedia() && currentSlideMedia().has_thumbnail_image">
                                        <img :src="currentSlideMedia().thumbnail_url" alt="" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="currentSlideMedia() && !currentSlideMedia().has_thumbnail_image && currentSlideMedia().is_video">
                                        <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                    </template>
                                </div>
                            </template>

                            <div class="flex items-center justify-between pt-1 text-[#52525B]">
                                <i data-lucide="message-circle" class="w-4 h-4"></i>
                                <i data-lucide="repeat" class="w-4 h-4"></i>
                                <i data-lucide="heart" class="w-4 h-4"></i>
                                <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                            </div>
                        </div>

                        <!-- 4. Facebook Preview -->
                        <div x-show="previewPlatform === 'facebook'" class="hub-card p-4 bg-white space-y-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-full text-white flex items-center justify-center font-semibold text-[12px]" style="background-color: #1877F2;">FM</div>
                                <div>
                                    <span class="text-[12px] font-semibold text-[#111114] block leading-none">{{ $accountMeta['facebook']['name'] ?? 'Fmmedia Network India' }}</span>
                                    <span class="text-[11px] text-[#52525B]">Public Page &bull; Just now</span>
                                </div>
                            </div>
                            <p class="text-[13px] text-[#111114] leading-relaxed whitespace-pre-line" x-text="effectiveCaption('facebook') || 'Your Facebook Page update renders here.'"></p>
                            <p class="text-[12px] text-[#1877F2] font-medium" x-text="effectiveHashtags('facebook')"></p>
                            <template x-if="variants.facebook.settings.link_url">
                                <div class="p-2.5 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] text-[11px] text-[#111114] truncate">
                                    <span class="text-[#71717A] uppercase block text-[10px]">Attached Story Link</span>
                                    <span class="font-semibold" x-text="variants.facebook.settings.link_url"></span>
                                </div>
                            </template>
                            <template x-if="selectedMedia.length > 0">
                                <div class="rounded-[10px] overflow-hidden border border-[#E4E4E7] aspect-video">
                                    <template x-if="currentSlideMedia() && currentSlideMedia().has_thumbnail_image">
                                        <img :src="currentSlideMedia().thumbnail_url" alt="" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="currentSlideMedia() && !currentSlideMedia().has_thumbnail_image && currentSlideMedia().is_video">
                                        <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <!-- 5. YouTube Preview -->
                        <div x-show="previewPlatform === 'youtube'" class="hub-card overflow-hidden bg-white">
                            <div class="bg-black flex items-center justify-center" :class="currentSlideMedia() && currentSlideMedia().is_reel ? 'aspect-[9/16] max-h-[340px] mx-auto w-[210px]' : 'aspect-video'">
                                <template x-if="selectedMedia.some(m => m.is_video)">
                                    <video :src="selectedMedia.find(m => m.is_video).url" controls muted playsinline class="w-full h-full object-cover"></video>
                                </template>
                                <template x-if="!selectedMedia.some(m => m.is_video)">
                                    <div class="p-6 text-center text-white/70 text-[12px]">
                                        <i data-lucide="youtube" class="w-8 h-8 mx-auto mb-1 text-[#E62117]"></i>
                                        <span>Attach a video file to preview player</span>
                                    </div>
                                </template>
                            </div>
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="font-semibold text-[14px] text-[#111114] line-clamp-2" x-text="variants.youtube.custom_title || document.getElementById('title')?.value || 'Untitled YouTube Upload'"></h4>
                                    <span class="px-2 py-0.5 rounded bg-[#F4F4F5] text-[10px] font-semibold uppercase text-[#52525B] shrink-0" x-text="variants.youtube.settings.privacy"></span>
                                </div>
                                <div class="text-[11px] text-[#71717A]">{{ $accountMeta['youtube']['name'] ?? 'Fmmedia India' }}</div>
                                <p class="text-[12px] text-[#52525B] line-clamp-3 whitespace-pre-line" x-text="effectiveCaption('youtube')"></p>
                            </div>
                        </div>

                        <!-- 6. TikTok Preview -->
                        <div x-show="previewPlatform === 'tiktok'" class="rounded-[16px] overflow-hidden bg-[#080808] text-white border border-[#1F1F24] max-w-[270px] mx-auto relative aspect-[9/16]">
                            <template x-if="selectedMedia.some(m => m.is_video)">
                                <video :src="selectedMedia.find(m => m.is_video).url" controls muted playsinline class="w-full h-full object-cover"></video>
                            </template>
                            <template x-if="!selectedMedia.some(m => m.is_video)">
                                <div class="w-full h-full flex items-center justify-center p-6 text-center text-white/60 text-[12px]">
                                    Attach a 9:16 video for TikTok preview
                                </div>
                            </template>
                            <div class="pointer-events-none absolute inset-x-0 bottom-0 p-4 bg-gradient-to-t from-black/90 via-black/45 to-transparent space-y-1">
                                <span class="text-[12px] font-bold block">{{ $accountMeta['tiktok']['username'] ?? '@fmmediashorts' }}</span>
                                <p class="text-[11px] text-white/90 line-clamp-2" x-text="effectiveCaption('tiktok') || 'TikTok caption preview'"></p>
                                <p class="text-[10px] text-[#FFD426]" x-text="effectiveHashtags('tiktok')"></p>
                            </div>
                        </div>

                        <!-- 7. Threads Preview -->
                        <div x-show="previewPlatform === 'threads'" class="hub-card p-4 bg-white space-y-3">
                            <div class="flex items-start gap-2.5">
                                <div class="flex flex-col items-center shrink-0">
                                    <div class="w-8 h-8 rounded-full bg-[#101010] text-white flex items-center justify-center font-semibold text-[11px]">FM</div>
                                    <div class="w-0.5 flex-1 bg-[#E4E4E7] mt-1.5 min-h-[24px]"></div>
                                </div>
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[12px] font-semibold text-[#111114]">{{ $accountMeta['threads']['username'] ?? '@fmmedia_in' }}</span>
                                        <span class="text-[10px] text-[#71717A] capitalize" x-text="'Replies: ' + variants.threads.settings.reply_control.replaceAll('_', ' ')"></span>
                                    </div>
                                    <p class="text-[13px] text-[#111114] leading-relaxed whitespace-pre-line" x-text="effectiveCaption('threads') || 'Your Threads post renders here.'"></p>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <template x-if="variants.threads.settings.topic_tag">
                                            <span class="px-2 py-0.5 rounded-full bg-[#F4F4F5] text-[11px] font-medium text-[#52525B]" x-text="variants.threads.settings.topic_tag"></span>
                                        </template>
                                        <span class="text-[12px] text-[#52525B] font-medium" x-text="effectiveHashtags('threads')"></span>
                                    </div>
                                    <template x-if="selectedMedia.length > 0">
                                        <div class="relative rounded-[10px] overflow-hidden border border-[#E4E4E7] bg-[#F4F4F5] aspect-video">
                                            <template x-if="currentSlideMedia() && currentSlideMedia().has_thumbnail_image">
                                                <img :src="currentSlideMedia().thumbnail_url" alt="" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="currentSlideMedia() && !currentSlideMedia().has_thumbnail_image && currentSlideMedia().is_video">
                                                <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                            </template>
                                            <template x-if="selectedMedia.length > 1">
                                                <div class="absolute bottom-2 inset-x-2 flex items-center justify-between pointer-events-none">
                                                    <button type="button" @click="prevSlide()" class="pointer-events-auto w-7 h-7 rounded-full bg-black/70 text-white text-[12px] flex items-center justify-center">&lsaquo;</button>
                                                    <span class="px-2 py-0.5 rounded-full bg-black/70 text-white text-[10px] tabular-nums" x-text="(slideIndex + 1) + ' / ' + selectedMedia.length"></span>
                                                    <button type="button" @click="nextSlide()" class="pointer-events-auto w-7 h-7 rounded-full bg-black/70 text-white text-[12px] flex items-center justify-center">&rsaquo;</button>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="selectedMedia.length === 0 && variants.threads.settings.link_attachment">
                                        <div class="p-2.5 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] text-[11px] text-[#111114] truncate">
                                            <span class="text-[#71717A] uppercase block text-[10px]">Link Attachment</span>
                                            <span class="font-semibold" x-text="variants.threads.settings.link_attachment"></span>
                                        </div>
                                    </template>
                                    <div class="flex items-center gap-4 pt-1 text-[#52525B]">
                                        <i data-lucide="heart" class="w-4 h-4"></i>
                                        <i data-lucide="message-circle" class="w-4 h-4"></i>
                                        <i data-lucide="repeat" class="w-4 h-4"></i>
                                        <i data-lucide="send" class="w-4 h-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 8. WhatsApp Preview -->
                        <div x-show="previewPlatform === 'whatsapp'" class="rounded-[14px] overflow-hidden border border-[#E4E4E7] shadow-xs bg-[#EFEAE2]">
                            <div class="px-3.5 py-2.5 bg-[#075E54] text-white flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-[#25D366] text-[#111114] flex items-center justify-center font-bold text-[11px] shrink-0">WA</div>
                                    <div class="min-w-0">
                                        <span class="text-[12px] font-semibold block truncate">{{ $accountMeta['whatsapp']['name'] ?? 'Fmmedia WhatsApp Desk' }}</span>
                                        <span class="text-[10px] text-white/80 block truncate" x-text="variants.whatsapp.settings.recipient || '{{ $accountMeta['whatsapp']['username'] ?? '+91 98104 00108' }}'"></span>
                                    </div>
                                </div>
                                <span class="px-1.5 py-0.5 rounded bg-white/15 text-[10px] font-medium shrink-0">Verified</span>
                            </div>

                            <div class="p-3.5 space-y-2">
                                <div class="bg-white rounded-[10px] rounded-tl-none p-2.5 shadow-xs space-y-2 max-w-[92%]">
                                    <template x-if="selectedMedia.length > 0">
                                        <div class="rounded-[8px] overflow-hidden bg-[#111114]/10 aspect-video border border-[#E4E4E7]">
                                            <template x-if="currentSlideMedia() && currentSlideMedia().has_thumbnail_image">
                                                <img :src="currentSlideMedia().thumbnail_url" alt="" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="currentSlideMedia() && !currentSlideMedia().has_thumbnail_image && currentSlideMedia().is_video">
                                                <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                            </template>
                                        </div>
                                    </template>
                                    <p class="text-[12.5px] text-[#111114] leading-relaxed whitespace-pre-line" x-text="effectiveCaption('whatsapp') || 'Your WhatsApp broadcast caption renders here.'"></p>
                                    <template x-if="effectiveHashtags('whatsapp')">
                                        <p class="text-[11px] text-[#075E54] font-medium" x-text="effectiveHashtags('whatsapp')"></p>
                                    </template>
                                    <template x-if="variants.whatsapp.settings.cta_url">
                                        <p class="text-[11px] text-[#0284C7] underline break-all" x-text="variants.whatsapp.settings.cta_url"></p>
                                    </template>
                                    <div class="flex items-center justify-end gap-1 text-[10px] text-[#71717A]">
                                        <span>Now</span>
                                        <span class="text-[#0284C7] font-bold">&check;&check;</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Sticky Mobile Quick Action Footer above Bottom Nav (< lg) -->
    <div class="lg:hidden sticky bottom-[64px] -mx-4 px-4 py-2.5 bg-white border-t border-[#E4E4E7] flex items-center justify-between gap-2 z-20"
         x-show="mobileStep !== 'submit'">
        <button type="button" @click="submitForm('draft')" :disabled="submitting" class="btn-base btn-secondary btn-mobile-touch flex-1">
            Save draft
        </button>
        @if(!$canDirectPublish)
            <button type="button" @click="submitForm('submit')" :disabled="submitting" class="btn-base btn-primary btn-mobile-touch flex-1">
                Submit
            </button>
        @else
            <button type="button" @click="openScheduleModal()" :disabled="submitting" class="btn-base btn-dark btn-mobile-touch">
                Schedule
            </button>
            <button type="button" @click="submitForm('publish_now')" :disabled="submitting" class="btn-base btn-primary btn-mobile-touch flex-1">
                Publish
            </button>
        @endif
    </div>

    <!-- MEDIA LIBRARY PICKER MODAL -->
    <x-ui.modal show="showMediaPicker" title="Select or upload brand media" description="Choose existing images, videos, and reels or upload directly from your computer." size="lg">
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-[#E4E4E7]">
                <div class="flex items-center gap-1.5">
                    @foreach(['all' => 'All', 'image' => 'Images', 'video' => 'Videos', 'reel' => 'Reels'] as $pk => $pl)
                    <button type="button"
                            @click="setPickerType('{{ $pk }}')"
                            class="px-3 py-1.5 rounded-[8px] text-[12px] font-medium transition-colors"
                            :class="pickerType === '{{ $pk }}' ? 'bg-[#111114] text-[#FFD426]' : 'bg-[#F4F4F5] text-[#52525B] hover:text-[#111114]'">
                        {{ $pl }}
                    </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    <input type="text" x-model="pickerSearch" @input.debounce.250ms="refreshLibraryAssets()" placeholder="Filter by filename..." class="form-input !min-h-[36px] !text-[12px] sm:w-44">
                    <label class="btn-base btn-primary btn-sm cursor-pointer shrink-0">
                        <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                        <span>Upload</span>
                        <input type="file"
                               multiple
                               :disabled="mediaUploading"
                               accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv"
                               @change="uploadDirectMedia($event.target.files, $event.target)"
                               class="sr-only">
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-[55vh] overflow-y-auto pr-0.5">
                <template x-for="asset in filteredLibraryAssets" :key="asset.id">
                    <button type="button"
                            @click="toggleSelectAsset(asset)"
                            class="group relative aspect-video rounded-[10px] overflow-hidden border text-left transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426]"
                            :class="isSelected(asset.id) ? 'ring-2 ring-[#FFD426] border-[#111114]' : 'border-[#E4E4E7] hover:border-[#D4D4D8]'">
                        <template x-if="asset.has_thumbnail_image">
                            <img :src="asset.thumbnail_url" :alt="asset.original_name" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!asset.has_thumbnail_image && asset.is_video">
                            <video :src="asset.url" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                        </template>
                        <span x-show="asset.is_video" class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-[6px] text-[10px] font-semibold bg-[#111114]/85 text-[#FFD426]" x-text="asset.is_reel ? 'Reel 9:16' : 'Video'"></span>
                        <span class="absolute bottom-1.5 left-1.5 right-1.5 px-1.5 py-0.5 rounded-[6px] text-[11px] font-medium bg-[#111114]/80 text-white truncate block" x-text="asset.original_name"></span>
                        <div x-show="isSelected(asset.id)" class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-[#FFD426] text-[#111114] flex items-center justify-center shadow-xs">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        </div>
                    </button>
                </template>
                <div x-show="libraryLoading" class="col-span-full py-6 text-center text-[13px] text-[#71717A]">
                    Loading media library...
                </div>
                <div x-show="!libraryLoading && filteredLibraryAssets.length === 0" class="col-span-full py-8 text-center text-[13px] text-[#71717A]">
                    No matching assets. Use Upload above to add from your computer.
                </div>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" @click="showMediaPicker = false" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Done</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- SHARE /blogs ARTICLE INTO SOCIAL STUDIO MODAL -->
    <x-ui.modal show="showBlogPickerModal" title="Promote a /blogs story" description="Select a published story to import headline, excerpt, story URL, and cover visual." size="lg">
        <div class="space-y-2.5 max-h-[55vh] overflow-y-auto">
            @forelse($recentBlogs ?? [] as $bItem)
            <button type="button"
                    @click="importBlogStory({{ json_encode($bItem) }})"
                    class="w-full text-left p-3.5 rounded-[10px] border border-[#E4E4E7] hover:border-[#111114] hover:bg-[#FFFBEB] transition-colors flex items-center gap-3.5">
                @if(!empty($bItem['cover_url']))
                    <img src="{{ $bItem['cover_url'] }}" alt="{{ $bItem['title'] }}" class="w-16 h-12 object-cover rounded-[6px] border border-[#E4E4E7] shrink-0">
                @endif
                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-semibold uppercase text-[#71717A]">{{ $bItem['category'] }} @if(!empty($bItem['location'])) &bull; {{ $bItem['location'] }} @endif</span>
                    <span class="font-semibold text-[13px] text-[#111114] block truncate">{{ $bItem['title'] }}</span>
                    <p class="text-[12px] text-[#52525B] line-clamp-1 mt-0.5">{{ $bItem['excerpt'] }}</p>
                </div>
            </button>
            @empty
            <p class="text-[13px] text-[#71717A] py-4 text-center">No published /blogs stories available yet.</p>
            @endforelse
        </div>
    </x-ui.modal>

    <!-- UTM LINK BUILDER MODAL -->
    <x-ui.modal show="showUtmModal" title="UTM campaign link builder" description="Build tracked attribution links and insert cleanly into your post." size="sm">
        <div class="space-y-3">
            <div>
                <label class="form-label">Destination URL <span class="text-[#DC2626]">*</span></label>
                <input type="url" x-model="utm.url" class="form-input" placeholder="https://fmmedia.in/blogs/...">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="form-label">utm_source</label>
                    <input type="text" x-model="utm.source" class="form-input" placeholder="social">
                </div>
                <div>
                    <label class="form-label">utm_medium</label>
                    <input type="text" x-model="utm.medium" class="form-input" placeholder="fmmedia">
                </div>
            </div>
            <div>
                <label class="form-label">utm_campaign</label>
                <input type="text" x-model="utm.campaign" class="form-input" placeholder="india_dispatch_dec">
            </div>
            <div class="p-2.5 rounded-[8px] bg-[#F4F4F5] border border-[#E4E4E7] text-[11px] font-mono text-[#111114] break-all" x-text="builtUtmUrl() || 'Enter a destination URL above...'"></div>
        </div>
        <x-slot:footer>
            <button type="button" @click="showUtmModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="button" @click="insertUtmIntoCaption()" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Insert tracked link</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- CAPTION TEMPLATES MODAL -->
    <x-ui.modal show="showTemplateModal" title="Insert caption template" description="Select a format to replace your current draft copy." size="md">
        <div class="space-y-2.5">
            @foreach($captionTemplates as $tmpl)
            <button type="button"
                    @click="insertTemplate({{ json_encode($tmpl->content) }})"
                    class="w-full text-left p-3.5 rounded-[10px] border border-[#E4E4E7] hover:border-[#EAB308] hover:bg-[#FFFBEB] transition-colors">
                <span class="font-semibold text-[13px] text-[#111114] block">{{ $tmpl->title }}</span>
                <p class="text-[12px] text-[#52525B] line-clamp-2 mt-1">{{ $tmpl->content }}</p>
            </button>
            @endforeach
        </div>
    </x-ui.modal>

    <!-- HASHTAG LIBRARY MODAL -->
    <x-ui.modal show="showHashtagModal" title="Hashtag groups" description="Append curated hashtag sets to your post." size="md">
        <div class="space-y-2.5">
            @foreach($hashtagTemplates as $ht)
            <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] bg-[#F4F4F5] flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="font-semibold text-[13px] text-[#111114] block">{{ $ht->name }}</span>
                    <p class="text-[12px] text-[#A16207] font-medium mt-0.5 truncate">{{ $ht->tags }}</p>
                </div>
                <button type="button" @click="insertHashtags({{ json_encode($ht->tags) }})" class="btn-base btn-primary btn-sm shrink-0">
                    Insert
                </button>
            </div>
            @endforeach
        </div>
    </x-ui.modal>

    <!-- SMART SCHEDULE MODAL -->
    <x-ui.modal show="showScheduleModal" title="Schedule post" description="Choose an exact slot or pick a recommended peak slot ({{ $activeTimezone ?? 'Asia/Kolkata' }})." size="sm">
        <div class="space-y-4">
            <div>
                <label for="modal_scheduled_at" class="form-label">Date & time ({{ $activeTimezone ?? 'Asia/Kolkata' }})</label>
                <input id="modal_scheduled_at" type="datetime-local" x-model="scheduledDateTime" class="form-input">
            </div>
            <div class="space-y-1.5">
                <span class="text-[11px] font-semibold uppercase tracking-wide text-[#71717A] block">Quick peak slots</span>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="setPeakSlot(0, 8, 30)" class="px-2.5 py-2 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] hover:border-[#111114] text-[11px] font-semibold text-[#111114] text-left">
                        Morning Bulletin &bull; 08:30
                    </button>
                    <button type="button" @click="setPeakSlot(0, 13, 0)" class="px-2.5 py-2 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] hover:border-[#111114] text-[11px] font-semibold text-[#111114] text-left">
                        Midday Peak &bull; 13:00
                    </button>
                    <button type="button" @click="setPeakSlot(0, 19, 30)" class="px-2.5 py-2 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] hover:border-[#111114] text-[11px] font-semibold text-[#111114] text-left">
                        Evening Prime &bull; 19:30
                    </button>
                    <button type="button" @click="setPeakSlot(1, 9, 0)" class="px-2.5 py-2 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] hover:border-[#111114] text-[11px] font-semibold text-[#111114] text-left">
                        Tomorrow &bull; 09:00
                    </button>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <button type="button" @click="showScheduleModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="button" @click="confirmSchedule()" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Confirm schedule</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- ATTACHED VIDEO PREVIEW MODAL -->
    <x-ui.modal show="previewMediaItem !== null" title="Video & reel preview" size="lg" close="previewMediaItem = null">
        <template x-if="previewMediaItem">
            <div class="bg-black rounded-[10px] overflow-hidden flex items-center justify-center max-h-[65vh]">
                <video :src="previewMediaItem.url" controls autoplay playsinline class="max-h-[65vh] w-full"></video>
            </div>
        </template>
    </x-ui.modal>

</div>
@endsection

@push('scripts')
<script>
    function contentComposer() {
        return {
            mobileStep: 'content',
            previewViewport: 'mobile',
            slideIndex: 0,
            selectedPlatforms: @json($selectedPlatforms),
            activePlatformTab: 'instagram',
            previewPlatform: 'instagram',
            masterCaption: @json(old('default_caption', $seedSource ? $seedSource->default_caption : '')),
            masterHashtags: @json(old('default_hashtags', $seedSource ? $seedSource->default_hashtags : '')),
            variants: @json($initialVariants),
            formAction: 'draft',
            scheduledDateTime: @json(old('scheduled_at', $isEdit && $content->scheduled_at ? $content->scheduled_at->copy()->timezone($activeTimezone ?? 'Asia/Kolkata')->format('Y-m-d\TH:i') : '')),
            libraryAssets: @json($mediaAssets),
            selectedMedia: @json($selectedMediaPayload),
            pickerType: 'all',
            pickerSearch: '',
            libraryLoading: false,
            uploadAssetKind: 'auto',
            mediaDragging: false,
            mediaUploading: false,
            uploadProgress: 0,
            showMediaPicker: false,
            showBlogPickerModal: false,
            showUtmModal: false,
            utm: { url: '', source: 'social', medium: 'fmmedia', campaign: 'india_desk' },
            previewMediaItem: null,
            showTemplateModal: false,
            showHashtagModal: false,
            showScheduleModal: false,
            isDirty: false,
            submitting: false,

            get wordCount() {
                const txt = (this.masterCaption || '').trim();
                return txt ? txt.split(/\s+/).filter(Boolean).length : 0;
            },

            get filteredLibraryAssets() {
                const q = this.pickerSearch.trim().toLowerCase();
                return this.libraryAssets.filter(a => {
                    if (this.pickerType === 'image' && !a.is_image) return false;
                    if (this.pickerType === 'video' && !a.is_video) return false;
                    if (this.pickerType === 'reel' && !a.is_reel) return false;
                    if (q && !(a.original_name || '').toLowerCase().includes(q)) return false;
                    return true;
                });
            },

            effectiveCaption(slug) {
                const custom = (this.variants[slug]?.custom_caption || '').trim();
                return custom || this.masterCaption || '';
            },

            effectiveHashtags(slug) {
                const custom = (this.variants[slug]?.custom_hashtags || '').trim();
                return custom || this.masterHashtags || '';
            },

            hashtagCount(str) {
                const m = (str || '').match(/#[\p{L}\p{N}_]+/gu);
                return m ? m.length : 0;
            },

            hasPlatformOverride(slug) {
                const v = this.variants[slug];
                return Boolean(v && ((v.custom_caption || '').trim() || (v.custom_hashtags || '').trim() || (v.custom_title || '').trim()));
            },

            copyMasterTo(slug) {
                if (!this.variants[slug]) return;
                this.variants[slug].custom_caption = this.masterCaption || '';
                this.variants[slug].custom_hashtags = this.masterHashtags || '';
                this.markDirty();
                window.AppToast?.success('Copied master copy into ' + slug + '.');
            },

            remainingChars(slug, maxChars) {
                const cap = this.effectiveCaption(slug).trim();
                const tags = this.effectiveHashtags(slug).trim();
                const joined = tags ? (cap + ' ' + tags).trim() : cap;
                return maxChars - joined.length;
            },

            xRemainingChars() {
                return this.remainingChars('twitter', 280);
            },

            trimForLimit(slug, maxChars) {
                if (!this.variants[slug]) return;
                const tags = this.effectiveHashtags(slug).trim();
                const reserved = tags ? (tags.length + 2) : 0;
                const budget = Math.max(40, maxChars - reserved - 3);
                const src = (this.variants[slug].custom_caption || this.masterCaption || '').trim();
                this.variants[slug].custom_caption = src.length > budget ? src.slice(0, budget).trimEnd() + '...' : src;
                this.markDirty();
                window.AppToast?.success('Copy trimmed cleanly within ' + maxChars + ' chars.');
            },

            trimForX() {
                this.trimForLimit('twitter', 280);
            },

            get preflightChecks() {
                const labels = {
                    instagram: 'Instagram',
                    facebook: 'Facebook',
                    linkedin: 'LinkedIn',
                    youtube: 'YouTube',
                    twitter: 'X (Twitter)',
                    tiktok: 'TikTok',
                    threads: 'Threads',
                    whatsapp: 'WhatsApp',
                };
                const hasMedia = this.selectedMedia.length > 0;
                const hasVideo = this.selectedMedia.some(m => m.is_video);

                return this.selectedPlatforms.map(p => {
                    const text = (this.effectiveCaption(p) + ' ' + this.effectiveHashtags(p)).trim();
                    let issue = '';

                    if (p === 'instagram') {
                        if (!hasMedia) issue = 'Needs image or video attachment';
                        else if (text.length > 2200) issue = 'Over 2,200 character cap';
                        else if (this.hashtagCount(text) > 30) issue = 'Exceeds 30 hashtag cap';
                    } else if (p === 'youtube') {
                        const t = (this.variants.youtube?.custom_title || document.getElementById('title')?.value || '').trim();
                        if (!hasVideo) issue = 'Video attachment required';
                        else if (t.length > 100) issue = 'Video title exceeds 100 chars';
                    } else if (p === 'tiktok') {
                        if (!hasVideo) issue = 'Vertical video required';
                        else if (text.length > 2200) issue = 'Over 2,200 character cap';
                    } else if (p === 'twitter') {
                        if (this.xRemainingChars() < 0) issue = Math.abs(this.xRemainingChars()) + ' chars over 280 limit';
                        else if (!text && !hasMedia) issue = 'Needs text or media';
                    } else if (p === 'threads') {
                        if (this.remainingChars('threads', 500) < 0) issue = Math.abs(this.remainingChars('threads', 500)) + ' chars over 500 limit';
                        else if (!text && !hasMedia) issue = 'Needs text or media';
                    } else if (p === 'whatsapp') {
                        const waLimit = hasMedia ? 1024 : 4096;
                        if (!text && !hasMedia) issue = 'Needs message or media';
                        else if (this.remainingChars('whatsapp', waLimit) < 0) issue = Math.abs(this.remainingChars('whatsapp', waLimit)) + ' chars over ' + waLimit + ' limit';
                    } else if (p === 'linkedin') {
                        if (text.length > 3000) issue = 'Over 3,000 character limit';
                        else if (!text && !hasMedia) issue = 'Needs commentary or media';
                    } else if (p === 'facebook') {
                        if (!text && !hasMedia) issue = 'Needs message or media';
                    }

                    return {
                        platform: p,
                        label: labels[p] || p,
                        ok: issue === '',
                        issue,
                    };
                });
            },

            get readyCount() {
                return this.preflightChecks.filter(c => c.ok).length;
            },

            get hasPreflightWarnings() {
                return this.preflightChecks.some(c => !c.ok);
            },

            currentSlideMedia() {
                if (!this.selectedMedia.length) return null;
                if (this.slideIndex >= this.selectedMedia.length) this.slideIndex = 0;
                return this.selectedMedia[this.slideIndex];
            },

            nextSlide() {
                if (!this.selectedMedia.length) return;
                this.slideIndex = (this.slideIndex + 1) % this.selectedMedia.length;
            },

            prevSlide() {
                if (!this.selectedMedia.length) return;
                this.slideIndex = (this.slideIndex - 1 + this.selectedMedia.length) % this.selectedMedia.length;
            },

            moveMedia(idx, delta) {
                const target = idx + delta;
                if (target < 0 || target >= this.selectedMedia.length) return;
                const copy = [...this.selectedMedia];
                const [item] = copy.splice(idx, 1);
                copy.splice(target, 0, item);
                this.selectedMedia = copy;
                this.slideIndex = target;
                this.markDirty();
            },

            insertAtCursor(snippet) {
                const el = this.$refs.captionInput;
                if (!el) {
                    this.masterCaption = (this.masterCaption || '') + snippet;
                    this.markDirty();
                    return;
                }
                const start = el.selectionStart ?? this.masterCaption.length;
                const end = el.selectionEnd ?? this.masterCaption.length;
                this.masterCaption = (this.masterCaption || '').slice(0, start) + snippet + (this.masterCaption || '').slice(end);
                this.markDirty();
                this.$nextTick(() => {
                    el.focus();
                    el.setSelectionRange(start + snippet.length, start + snippet.length);
                });
            },

            boldSelection() {
                const el = this.$refs.captionInput;
                if (!el) return;
                const start = el.selectionStart ?? 0;
                const end = el.selectionEnd ?? 0;
                const sel = (this.masterCaption || '').slice(start, end);
                if (!sel) {
                    window.AppToast?.warning('Highlight words inside Caption first to format bold.');
                    return;
                }
                const bolded = Array.from(sel).map(ch => {
                    const code = ch.charCodeAt(0);
                    if (code >= 65 && code <= 90) return String.fromCodePoint(0x1D5D4 + (code - 65));
                    if (code >= 97 && code <= 122) return String.fromCodePoint(0x1D5EE + (code - 97));
                    if (code >= 48 && code <= 57) return String.fromCodePoint(0x1D7EC + (code - 48));
                    return ch;
                }).join('');
                this.masterCaption = this.masterCaption.slice(0, start) + bolded + this.masterCaption.slice(end);
                this.markDirty();
            },

            builtUtmUrl() {
                const raw = (this.utm.url || '').trim();
                if (!raw) return '';
                try {
                    const u = new URL(raw);
                    if (this.utm.source) u.searchParams.set('utm_source', this.utm.source.trim());
                    if (this.utm.medium) u.searchParams.set('utm_medium', this.utm.medium.trim());
                    if (this.utm.campaign) u.searchParams.set('utm_campaign', this.utm.campaign.trim());
                    return u.toString();
                } catch (e) {
                    return raw;
                }
            },

            insertUtmIntoCaption() {
                const url = this.builtUtmUrl();
                if (!url) return;
                this.insertAtCursor((this.masterCaption && !this.masterCaption.endsWith('\n') ? '\n\n' : '') + url);
                this.showUtmModal = false;
                window.AppToast?.success('Tracked UTM link inserted.');
            },

            importBlogStory(story) {
                if (!story) return;
                const titleInput = document.getElementById('title');
                if (titleInput && !titleInput.value.trim()) {
                    titleInput.value = story.title || '';
                }
                this.masterCaption = `${story.title}\n\n${story.excerpt || ''}\n\nRead full story: ${story.url}`.trim();
                if (story.media_asset_id && story.cover_url && !this.isSelected(story.media_asset_id)) {
                    this.selectedMedia.unshift({
                        id: story.media_asset_id,
                        original_name: story.title,
                        url: story.cover_url,
                        thumbnail_url: story.cover_url,
                        has_thumbnail_image: true,
                        is_video: false,
                        is_reel: false,
                    });
                }
                this.showBlogPickerModal = false;
                this.markDirty();
                window.AppToast?.success('Imported story details from /blogs.');
            },

            setPeakSlot(daysAhead, hour, minute) {
                const d = new Date();
                d.setDate(d.getDate() + daysAhead);
                if (daysAhead === 0 && (d.getHours() > hour || (d.getHours() === hour && d.getMinutes() >= minute))) {
                    d.setDate(d.getDate() + 1);
                }
                d.setHours(hour, minute, 0, 0);
                const pad = n => String(n).padStart(2, '0');
                this.scheduledDateTime = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
            },

            async openMediaPicker() {
                this.showMediaPicker = true;
                await this.refreshLibraryAssets();
            },

            async setPickerType(type) {
                this.pickerType = type;
                await this.refreshLibraryAssets();
            },

            async refreshLibraryAssets() {
                this.libraryLoading = true;
                try {
                    const params = new URLSearchParams();
                    if (this.pickerType && this.pickerType !== 'all') params.set('type', this.pickerType);
                    if (this.pickerSearch.trim()) params.set('search', this.pickerSearch.trim());
                    const res = await fetch('{{ route('media.api.list') }}?' + params.toString(), {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        const rows = await res.json();
                        if (Array.isArray(rows)) {
                            const merged = [...rows];
                            for (const existing of this.libraryAssets) {
                                if (!merged.some(r => r.id === existing.id)) merged.push(existing);
                            }
                            this.libraryAssets = merged;
                        }
                    }
                } catch (e) {
                } finally {
                    this.libraryLoading = false;
                }
            },

            init() {
                if (this.selectedPlatforms.length > 0) {
                    this.activePlatformTab = this.selectedPlatforms[0];
                    this.previewPlatform = this.selectedPlatforms[0];
                }
                window.addEventListener('beforeunload', (e) => {
                    if (this.isDirty && !this.submitting) {
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });
            },

            markDirty() {
                this.isDirty = true;
            },

            togglePlatform(p) {
                this.markDirty();
                if (this.selectedPlatforms.includes(p)) {
                    if (this.selectedPlatforms.length > 1) {
                        this.selectedPlatforms = this.selectedPlatforms.filter(item => item !== p);
                        if (this.previewPlatform === p) {
                            this.previewPlatform = this.selectedPlatforms[0];
                        }
                        if (this.activePlatformTab === p) {
                            this.activePlatformTab = this.selectedPlatforms[0];
                        }
                    } else {
                        window.AppToast.warning('At least one platform must remain selected.');
                    }
                } else {
                    this.selectedPlatforms.push(p);
                    this.previewPlatform = p;
                    this.activePlatformTab = p;
                }
            },

            isSelected(id) {
                return this.selectedMedia.some(m => m.id === id);
            },

            toggleSelectAsset(asset) {
                this.markDirty();
                if (this.isSelected(asset.id)) {
                    this.removeMedia(asset.id);
                } else {
                    this.selectedMedia.push({
                        id: asset.id,
                        original_name: asset.original_name || '',
                        url: asset.url,
                        thumbnail_url: asset.thumbnail_url || asset.url || asset.path,
                        has_thumbnail_image: Boolean(asset.has_thumbnail_image),
                        is_video: Boolean(asset.is_video || (asset.mime_type && asset.mime_type.startsWith('video/'))),
                        is_reel: Boolean(asset.is_reel)
                    });
                }
            },

            handleMediaDrop(event) {
                this.mediaDragging = false;
                if (event.dataTransfer?.files?.length) {
                    this.uploadDirectMedia(event.dataTransfer.files);
                }
            },

            async uploadDirectMedia(fileList, inputEl = null) {
                const files = Array.from(fileList || []);
                if (files.length === 0 || this.mediaUploading) return;

                this.mediaUploading = true;
                this.uploadProgress = 0;

                try {
                    const extra = {
                        asset_kind: this.uploadAssetKind || 'auto',
                    };

                    const uploadedAssets = await window.uploadMediaFiles(
                        files,
                        extra,
                        (pct) => { this.uploadProgress = pct; }
                    );

                    for (const asset of uploadedAssets) {
                        this.libraryAssets.unshift(asset);
                        if (!this.isSelected(asset.id)) {
                            this.toggleSelectAsset(asset);
                        }
                    }

                    window.AppToast?.success(uploadedAssets.length + ' media file(s) uploaded and attached cleanly.');
                    this.$nextTick(() => { if (window.initLucide) window.initLucide(); });
                } catch (err) {
                    window.AppToast?.error(err.message || 'Could not upload selected file.');
                } finally {
                    this.mediaUploading = false;
                    if (inputEl) inputEl.value = '';
                }
            },

            removeMedia(id) {
                this.markDirty();
                this.selectedMedia = this.selectedMedia.filter(m => m.id !== id);
                if (this.slideIndex >= this.selectedMedia.length) {
                    this.slideIndex = Math.max(0, this.selectedMedia.length - 1);
                }
            },

            insertTemplate(content) {
                this.masterCaption = content;
                this.showTemplateModal = false;
                this.markDirty();
                window.AppToast.success('Caption template inserted.');
            },

            insertHashtags(tags) {
                this.masterHashtags = this.masterHashtags.length > 0
                    ? this.masterHashtags + ' ' + tags
                    : tags;
                this.showHashtagModal = false;
                this.markDirty();
                window.AppToast.success('Hashtags added.');
            },

            openScheduleModal() {
                this.showScheduleModal = true;
            },

            confirmSchedule() {
                if (!this.scheduledDateTime) {
                    window.AppToast.error('Please pick a date and time.');
                    return;
                }
                this.showScheduleModal = false;
                this.submitForm('schedule');
            },

            submitForm(action) {
                const form = document.getElementById('composer-form');
                if (!form) {
                    return;
                }

                const titleInput = form.querySelector('#title');
                if (titleInput && !titleInput.value.trim()) {
                    this.mobileStep = 'content';
                    window.AppDialog.alert({
                        title: 'Post title required',
                        message: 'Please enter a post title before saving or publishing.',
                        type: 'warning'
                    });
                    this.$nextTick(() => titleInput.focus());
                    return;
                }

                if (this.selectedPlatforms.length === 0) {
                    this.mobileStep = 'platforms';
                    window.AppDialog.alert({
                        title: 'Destination required',
                        message: 'Please select at least one social media platform.',
                        type: 'warning'
                    });
                    return;
                }

                this.submitting = true;
                this.isDirty = false;
                this.formAction = action;

                // Write hidden inputs synchronously so form.submit() never races ahead of Alpine's microtask queue.
                if (this.$refs.actionInput) {
                    this.$refs.actionInput.value = action;
                }
                if (this.$refs.scheduledAtInput) {
                    this.$refs.scheduledAtInput.value = this.scheduledDateTime || '';
                }

                this.$nextTick(() => form.submit());
            }
        };
    }
</script>
@endpush
