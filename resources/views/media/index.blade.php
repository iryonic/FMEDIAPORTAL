@extends('layouts.app')

@section('title', 'Media Library')
@section('page_title', 'Media Library')

@section('content')
<div x-data="mediaLibrary({{ $maxUploadSizeMb }})"
     @keydown.escape.window="previewAsset = null; uploadModal = false; folderModal = false"
     class="space-y-6">

    <x-ui.page-header
        title="Media library"
        description="Images, landscape films, vertical reels &bull; {{ $totalAssetsCount }} assets ({{ number_format($totalStorageBytes / 1048576, 2) }} MB) &bull; {{ ($activeStorageDisk ?? 'public') === 'r2' ? 'Cloudflare R2' . (!empty($activeBucketName) ? ' (' . $activeBucketName . ')' : '') : 'Local Storage' }}">
        <x-slot:actions>
            <button type="button" @click="folderModal = true" class="btn-base btn-secondary btn-mobile-touch">
                <i data-lucide="folder-plus" class="w-4 h-4"></i>
                <span>New folder</span>
            </button>
            <button type="button" @click="uploadModal = true" class="btn-base btn-primary btn-mobile-touch">
                <i data-lucide="upload" class="w-4 h-4"></i>
                <span>Upload from system</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Format Overview Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
        <a href="{{ route('media.index', array_filter(['folder_id' => request('folder_id')])) }}"
           class="hub-card p-4 transition-colors {{ !request('type') ? 'border-[#111114] bg-white' : 'hover:border-[#D4D4D8]' }}">
            <span class="text-[12px] text-[#52525B] block">All assets</span>
            <span class="text-xl font-semibold text-[#111114] mt-1 block tabular-nums">{{ $totalAssetsCount }}</span>
        </a>
        <a href="{{ route('media.index', array_filter(['folder_id' => request('folder_id'), 'type' => 'image'])) }}"
           class="hub-card p-4 transition-colors {{ request('type') === 'image' ? 'border-[#111114] bg-[#FFFBEB]' : 'hover:border-[#D4D4D8]' }}">
            <span class="text-[12px] text-[#52525B] block">Images & photography</span>
            <span class="text-xl font-semibold text-[#111114] mt-1 block tabular-nums">{{ $imageCount }}</span>
        </a>
        <a href="{{ route('media.index', array_filter(['folder_id' => request('folder_id'), 'type' => 'video'])) }}"
           class="hub-card p-4 transition-colors {{ request('type') === 'video' ? 'border-[#111114] bg-[#FFFBEB]' : 'hover:border-[#D4D4D8]' }}">
            <span class="text-[12px] text-[#52525B] block">Videos & films</span>
            <span class="text-xl font-semibold text-[#111114] mt-1 block tabular-nums">{{ $videoCount }}</span>
        </a>
        <a href="{{ route('media.index', array_filter(['folder_id' => request('folder_id'), 'type' => 'reel'])) }}"
           class="hub-card p-4 transition-colors {{ request('type') === 'reel' ? 'border-[#111114] bg-[#FFFBEB]' : 'hover:border-[#D4D4D8]' }}">
            <span class="text-[12px] text-[#52525B] block">Reels & Shorts (9:16)</span>
            <span class="text-xl font-semibold text-[#111114] mt-1 block tabular-nums">{{ $reelCount }}</span>
        </a>
    </div>

    @if(($r2Usage['is_active'] ?? false) || ($r2Usage['db_r2_count'] ?? 0) > 0 || ($r2Usage['purged_count'] ?? 0) > 0)
    <!-- Real-Time Cloudflare R2 Quota Strip -->
    <div class="hub-card p-4 sm:px-5 space-y-2.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#111114]">
                    <i data-lucide="hard-drive" class="w-4 h-4"></i>
                    <span>R2 storage usage:</span>
                    <span class="tabular-nums" x-text="(r2Usage.effective_formatted || '0 B') + ' / ' + (r2Usage.quota_formatted || '10.00 GB')"></span>
                </span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums"
                      :class="r2Usage.tone === 'critical' ? 'bg-[#FEF2F2] text-[#991B1B] border border-[#FECACA]' : (r2Usage.tone === 'warning' ? 'bg-[#FFFBEB] text-[#92400E] border border-[#FDE68A]' : 'bg-[#F0FDF4] text-[#14532D] border border-[#BBF7D0]')"
                      x-text="(r2Usage.percent_used ?? 0) + '% used &bull; ' + (r2Usage.remaining_formatted || '10.00 GB') + ' free'"></span>
                <template x-if="Number(r2Usage.purged_count || 0) > 0">
                    <span class="text-[12px] text-[#52525B] tabular-nums"
                          x-text="'(' + r2Usage.reclaimed_formatted + ' reclaimed from ' + r2Usage.purged_count + ' published post(s))'"></span>
                </template>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="refreshR2Usage()"
                        :disabled="refreshingR2"
                        class="btn-base btn-secondary btn-sm">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="refreshingR2 ? 'animate-spin' : ''"></i>
                    <span x-text="refreshingR2 ? 'Syncing...' : 'Sync R2'"></span>
                </button>
                @role('Super Admin')
                    <a href="{{ route('settings.storage') }}" class="btn-base btn-dark btn-sm">
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span x-text="Number(r2Usage.purgeable_count || 0) > 0 ? ('Purge ' + r2Usage.purgeable_count + ' published') : 'Quota settings'"></span>
                    </a>
                @endrole
            </div>
        </div>
        <div class="w-full h-2 rounded-full bg-[#ECECEE] overflow-hidden">
            <div class="h-full rounded-full transition-all duration-500"
                 :class="r2Usage.tone === 'critical' ? 'bg-[#DC2626]' : (r2Usage.tone === 'warning' ? 'bg-[#D97706]' : 'bg-[#111114]')"
                 :style="'width: ' + Math.min(100, Math.max(Number(r2Usage.effective_bytes || 0) > 0 ? 2 : 0, Number(r2Usage.percent_used || 0))) + '%'"></div>
        </div>
    </div>
    @endif

    <!-- Folders, Sort & Search Bar -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
            <a href="{{ route('media.index', array_filter(['type' => request('type'), 'sort' => request('sort')])) }}"
               class="min-h-[36px] px-3.5 inline-flex items-center rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ !request('folder_id') ? 'bg-[#111114] text-[#FFD426] font-semibold' : 'bg-white border border-[#E4E4E7] text-[#52525B] hover:bg-[#F4F4F5]' }}">
                All folders ({{ $totalAssetsCount }})
            </a>
            @foreach($folders as $f)
            <a href="{{ route('media.index', array_filter(['folder_id' => $f->id, 'type' => request('type'), 'sort' => request('sort')])) }}"
               class="min-h-[36px] px-3.5 inline-flex items-center rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request('folder_id') == $f->id ? 'bg-[#111114] text-[#FFD426] font-semibold' : 'bg-white border border-[#E4E4E7] text-[#52525B] hover:bg-[#F4F4F5]' }}">
                {{ $f->name }} ({{ $f->assets_count }})
            </a>
            @endforeach
        </div>

        <form action="{{ route('media.index') }}" method="GET" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
            @if(request('folder_id'))
                <input type="hidden" name="folder_id" value="{{ request('folder_id') }}">
            @endif
            <select name="type" onchange="this.form.submit()" aria-label="Filter media type" class="form-input !min-h-[40px] w-full sm:w-auto">
                <option value="">All formats</option>
                <option value="image" {{ request('type') === 'image' ? 'selected' : '' }}>Images</option>
                <option value="video" {{ request('type') === 'video' ? 'selected' : '' }}>Videos</option>
                <option value="reel" {{ request('type') === 'reel' ? 'selected' : '' }}>Reels / Shorts</option>
            </select>
            <select name="sort" onchange="this.form.submit()" aria-label="Sort assets" class="form-input !min-h-[40px] w-full sm:w-auto">
                <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Newest first</option>
                <option value="largest" {{ request('sort') === 'largest' ? 'selected' : '' }}>Largest size</option>
                <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Most used</option>
                <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Name A–Z</option>
            </select>
            <div class="relative flex-1 sm:min-w-[200px]">
                <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       aria-label="Search media assets"
                       class="form-input !min-h-[40px] pl-9"
                       placeholder="Search filename, alt text, tag">
            </div>
        </form>
    </div>

    <!-- Contextual Bulk Selection Bar -->
    <form x-show="selectedIds.length > 0"
          x-cloak
          action="{{ route('media.bulk') }}"
          method="POST"
          class="p-3.5 rounded-[12px] bg-[#111114] text-white flex flex-col md:flex-row md:items-center justify-between gap-3">
        @csrf
        <template x-for="id in selectedIds" :key="id">
            <input type="hidden" name="asset_ids[]" :value="id">
        </template>

        <div class="flex items-center gap-3 text-[13px]">
            <span class="font-semibold text-[#FFD426] tabular-nums" x-text="selectedIds.length + ' selected'"></span>
            <button type="button" @click="selectedIds = []" class="text-white/70 hover:text-white underline text-[12px]">Clear</button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select name="target_folder_id" aria-label="Move selected to folder" class="form-input !min-h-[36px] !py-1 !text-[12px] !bg-[#1F1F24] !border-white/15 !text-white w-auto">
                <option value="">Root / Uncategorized</option>
                @foreach($folders as $f)
                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                @endforeach
            </select>
            <button type="button" @click="createPostFromSelection()" class="btn-base btn-sm bg-[#FFD426] hover:bg-[#FFE047] text-[#111114] font-semibold">
                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                <span>Create social post</span>
            </button>
            <button type="submit" name="action" value="move" class="btn-base btn-sm bg-white/10 hover:bg-white/20 text-white border-white/15">
                Move folder
            </button>
            <button type="submit" name="action" value="delete"
                    onclick="return confirm('Delete unused selected media assets? Linked assets will stay protected.')"
                    class="btn-base btn-sm bg-[#DC2626] hover:bg-[#B91C1C] text-white">
                Delete unused
            </button>
        </div>
    </form>

    <!-- Media Grid -->
    @if($assets->isEmpty())
        <x-ui.empty-state
            icon="film"
            title="No media assets found"
            description="Upload images, MP4/MOV/WebM videos, or 9:16 reels directly from your computer.">
            <button type="button" @click="uploadModal = true" class="btn-base btn-primary btn-sm">
                <i data-lucide="upload" class="w-4 h-4"></i>
                <span>Upload from system</span>
            </button>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 min-[360px]:grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-3.5 sm:gap-4">
            @foreach($assets as $asset)
            <div class="hub-card hub-card-hover overflow-hidden flex flex-col justify-between relative group"
                 :class="selectedIds.includes({{ $asset->id }}) ? 'ring-2 ring-[#FFD426] border-[#111114]' : ''">

                <label class="absolute top-2 right-2 z-10 cursor-pointer" title="Select asset">
                    <input type="checkbox"
                           :checked="selectedIds.includes({{ $asset->id }})"
                           @change="toggleSelect({{ $asset->id }})"
                           class="w-4 h-4 rounded-[4px] border-[#D4D4D8] accent-[#111114] shadow-xs cursor-pointer">
                </label>

                @php
                    $previewPayload = [
                        'id' => $asset->id,
                        'original_name' => $asset->original_name,
                        'url' => $asset->url,
                        'thumbnail_url' => $asset->thumbnail_url,
                        'has_thumbnail_image' => (bool) $asset->has_thumbnail_image,
                        'is_video' => (bool) $asset->is_video,
                        'is_reel' => (bool) $asset->is_reel,
                        'aspect_label' => $asset->aspect_label,
                        'formatted_size' => $asset->formatted_size,
                        'mime_type' => $asset->mime_type,
                        'alt_text' => $asset->alt_text,
                        'tags' => $asset->tags ?? [],
                        'folder_id' => $asset->folder_id,
                    ];
                @endphp
                <button type="button"
                        @click="openPreview({{ json_encode($previewPayload) }})"
                        class="aspect-square bg-[#111114]/5 relative overflow-hidden flex items-center justify-center w-full text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD426]"
                        aria-label="Preview {{ $asset->original_name }}">
                    @if($asset->has_thumbnail_image)
                        <img src="{{ $asset->thumbnail_url }}" alt="{{ $asset->alt_text ?: $asset->original_name }}" class="w-full h-full object-cover">
                    @elseif($asset->is_video)
                        <video src="{{ $asset->url }}" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                    @else
                        <i data-lucide="file" class="w-8 h-8 text-[#71717A]"></i>
                    @endif

                    @if($asset->is_video)
                        <span class="absolute bottom-2 left-2 w-7 h-7 rounded-full bg-[#111114]/85 text-[#FFD426] flex items-center justify-center">
                            <i data-lucide="play" class="w-3.5 h-3.5 ml-0.5"></i>
                        </span>
                    @endif
                </button>

                <div class="p-3 bg-white border-t border-[#E4E4E7] space-y-1">
                    <span class="font-semibold text-[12px] text-[#111114] block truncate" title="{{ $asset->original_name }}">{{ $asset->original_name }}</span>
                    <div class="flex items-center justify-between text-[11px] text-[#52525B] tabular-nums">
                        <span>{{ $asset->aspect_label }} &bull; {{ $asset->formatted_size }}</span>
                    </div>
                    <div class="text-[11px] {{ $asset->usage_count > 0 ? 'text-[#15803D] font-medium' : 'text-[#71717A]' }}">
                        {{ $asset->usage_count > 0 ? "Used in {$asset->usage_count} post(s)" : 'Unused' }}
                    </div>
                </div>

                <div class="px-3 py-2 bg-[#F4F4F5] border-t border-[#E4E4E7] flex items-center justify-between gap-1">
                    <div class="flex items-center gap-2">
                        @can('create', \App\Models\Content::class)
                        <a href="{{ route('content.create', ['media_id' => $asset->id]) }}"
                           class="text-[12px] font-semibold text-[#111114] hover:underline"
                           title="Create social post with this media">
                            Use in post
                        </a>
                        @endcan
                        <button type="button"
                                @click="copyUrl('{{ $asset->url }}')"
                                class="text-[12px] text-[#52525B] hover:text-[#111114]"
                                title="Copy public asset URL">
                            Copy link
                        </button>
                        <a href="{{ $asset->url }}" target="_blank" rel="noopener noreferrer" class="text-[12px] text-[#52525B] hover:text-[#111114]" title="Open raw asset">
                            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                    @can('delete', $asset)
                    <form action="{{ route('media.destroy', $asset) }}" method="POST"
                          data-confirm="Delete asset '{{ $asset->original_name }}'? {{ $asset->usage_count > 0 ? 'Warning: This asset is linked to ' . $asset->usage_count . ' post(s).' : '' }}"
                          data-confirm-title="Delete media asset">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="w-7 h-7 rounded-[6px] inline-flex items-center justify-center text-[#DC2626] hover:bg-[#FEF2F2] transition-colors"
                                aria-label="Delete {{ $asset->original_name }}"
                                title="Delete">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                    @endcan
                </div>
            </div>
            @endforeach
        </div>

        @if($assets->hasPages())
        <div>{{ $assets->links() }}</div>
        @endif
    @endif

    <!-- ADVANCED UPLOAD MODAL (Images, Videos & Reels with Progress) -->
    <x-ui.modal show="uploadModal" title="Upload media from computer" description="Supports JPG, PNG, WebP, GIF, AVIF images and MP4, MOV, WebM videos & vertical reels up to {{ $maxUploadSizeMb }} MB." size="lg">
        <form id="media-upload-form" @submit.prevent="submitUpload" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="upload_folder_id" class="form-label">Target folder</label>
                    <select id="upload_folder_id" x-model="uploadFolderId" class="form-input">
                        <option value="">Uncategorized / Root</option>
                        @foreach($folders as $f)
                            <option value="{{ $f->id }}" {{ request('folder_id') == $f->id ? 'selected' : '' }}>{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="upload_kind" class="form-label">Format classification</label>
                    <select id="upload_kind" x-model="uploadKind" class="form-input">
                        <option value="auto">Auto-detect from file</option>
                        <option value="reel">Vertical Reel / Short (9:16)</option>
                        <option value="video">Landscape Video (16:9)</option>
                        <option value="image">Image / Photography</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="upload_tags" class="form-label">Tags (comma separated)</label>
                    <input id="upload_tags" type="text" x-model="uploadTags" class="form-input" placeholder="e.g. reel, launch, campaign">
                </div>
                <div>
                    <label for="upload_alt" class="form-label">Alt text / Caption note</label>
                    <input id="upload_alt" type="text" x-model="uploadAltText" class="form-input" placeholder="Optional accessibility description">
                </div>
            </div>

            <div class="p-7 border border-dashed border-[#D4D4D8] rounded-[14px] bg-[#F4F4F5] text-center cursor-pointer hover:border-[#111114] transition-colors relative"
                 :class="dragging ? 'border-[#111114] bg-[#FFFBEB]' : ''"
                 @dragover.prevent="dragging = true"
                 @dragleave.prevent="dragging = false"
                 @drop.prevent="handleDrop($event)">
                <input type="file"
                       x-ref="fileInput"
                       @change="handleFiles($event.target.files)"
                       accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv"
                       multiple
                       aria-label="Choose images, videos or reels"
                       class="absolute inset-0 opacity-0 cursor-pointer w-full h-full">
                <i data-lucide="upload-cloud" class="w-8 h-8 mx-auto text-[#EAB308] mb-2"></i>
                <p class="text-[14px] font-semibold text-[#111114]">Select images, videos, or reels or drag and drop</p>
                <p class="text-[12px] text-[#52525B] mt-0.5">JPG, PNG, WebP, GIF, AVIF &bull; MP4, MOV, WebM (max {{ $maxUploadSizeMb }} MB/file)</p>
            </div>

            <!-- Selected File Queue -->
            <template x-if="queuedFiles.length > 0">
                <div class="space-y-2 max-h-40 overflow-y-auto p-3 rounded-[10px] bg-white border border-[#E4E4E7]">
                    <template x-for="(f, idx) in queuedFiles" :key="idx">
                        <div class="flex items-center justify-between gap-2 text-[12px]">
                            <span class="font-medium text-[#111114] truncate" x-text="f.name"></span>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-[#71717A] tabular-nums" x-text="(f.size / 1048576).toFixed(2) + ' MB'"></span>
                                <button type="button" @click="removeQueuedFile(idx)" x-show="!uploading" class="text-[#DC2626] hover:underline">Remove</button>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            <!-- Live Progress Bar -->
            <div x-show="uploading" x-cloak class="space-y-1.5">
                <div class="flex items-center justify-between text-[12px] font-medium text-[#111114]">
                    <span>Uploading to studio library...</span>
                    <span class="font-mono tabular-nums" x-text="uploadProgress + '%'"></span>
                </div>
                <div class="w-full h-2 rounded-full bg-[#ECECEE] overflow-hidden">
                    <div class="h-full bg-[#FFD426] transition-all duration-150" :style="'width:' + uploadProgress + '%'"></div>
                </div>
            </div>

            <div x-show="uploadError" x-cloak class="p-3 rounded-[10px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-[12px] font-medium" x-text="uploadError"></div>
        </form>

        <x-slot:footer>
            <button type="button" @click="uploadModal = false" :disabled="uploading" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="media-upload-form" :disabled="uploading || queuedFiles.length === 0" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <span x-text="uploading ? ('Uploading ' + uploadProgress + '%') : ('Upload ' + (queuedFiles.length || '') + ' file(s)')"></span>
            </button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- CREATE FOLDER MODAL -->
    <x-ui.modal show="folderModal" title="Create folder" size="sm">
        <form id="folder-create-form" action="{{ route('media.folder.store') }}" method="POST" class="space-y-3" data-single-submit>
            @csrf
            <div>
                <label for="folder_name" class="form-label">Folder name <span class="text-[#DC2626]">*</span></label>
                <input id="folder_name" type="text" name="name" required class="form-input" placeholder="e.g. Shorts & Reels 2026">
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="folderModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="folder-create-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Create folder</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- PREVIEW & METADATA INSPECTOR MODAL -->
    <x-ui.modal show="previewAsset !== null" title="Asset preview & metadata" size="xl" close="previewAsset = null">
        <template x-if="previewAsset">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <div class="lg:col-span-7 bg-[#111114] border border-[#E4E4E7] rounded-[12px] overflow-hidden flex items-center justify-center min-h-[260px] max-h-[60vh]">
                    <template x-if="previewAsset.is_video">
                        <video :src="previewAsset.url" controls autoplay class="max-h-[58vh] w-full"></video>
                    </template>
                    <template x-if="!previewAsset.is_video">
                        <img :src="previewAsset.url" :alt="previewAsset.original_name" class="max-h-[58vh] w-auto object-contain">
                    </template>
                </div>

                <form :action="'/media/' + previewAsset.id" method="POST" class="lg:col-span-5 space-y-3.5">
                    @csrf
                    @method('PATCH')
                    <div class="p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px] space-y-1 text-[#52525B]">
                        <div class="flex justify-between"><span>Type</span><span class="font-mono text-[#111114]" x-text="previewAsset.mime_type"></span></div>
                        <div class="flex justify-between"><span>Size</span><span class="font-mono text-[#111114] tabular-nums" x-text="previewAsset.formatted_size"></span></div>
                        <template x-if="previewAsset.width">
                            <div class="flex justify-between"><span>Dimensions</span><span class="font-mono text-[#111114] tabular-nums" x-text="previewAsset.width + '×' + previewAsset.height"></span></div>
                        </template>
                    </div>

                    <div>
                        <label class="form-label">Asset name</label>
                        <input type="text" name="original_name" :value="previewAsset.original_name" required class="form-input">
                    </div>

                    <div>
                        <label class="form-label">Folder</label>
                        <select name="folder_id" class="form-input">
                            <option value="">Uncategorized / Root</option>
                            @foreach($folders as $f)
                                <option value="{{ $f->id }}" :selected="previewAsset.folder_id == {{ $f->id }}">{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Alt text / Description</label>
                        <input type="text" name="alt_text" :value="previewAsset.alt_text || ''" class="form-input" placeholder="Describe asset...">
                    </div>

                    <div>
                        <label class="form-label">Tags</label>
                        <input type="text" name="tags" :value="(previewAsset.tags || []).join(', ')" class="form-input" placeholder="reel, campaign, hero">
                    </div>

                    <template x-if="previewAsset.is_video">
                        <label class="inline-flex items-center gap-2 text-[13px] font-medium text-[#111114] cursor-pointer">
                            <input type="checkbox" name="mark_as_reel" value="1" :checked="previewAsset.is_reel" class="w-4 h-4 rounded-[4px] accent-[#111114]">
                            <span>Classify as Vertical Reel / Short</span>
                        </label>
                    </template>

                    <div class="pt-2 flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn-base btn-primary btn-sm flex-1">Save details</button>
                        @can('create', \App\Models\Content::class)
                        <a :href="'{{ route('content.create') }}?media_id=' + previewAsset.id" class="btn-base btn-dark btn-sm">Use in post</a>
                        @endcan
                        <button type="button" @click="copyUrl(previewAsset.url)" class="btn-base btn-secondary btn-sm">Copy URL</button>
                    </div>
                </form>
            </div>
        </template>
    </x-ui.modal>

</div>
@endsection

@push('scripts')
<script>
function mediaLibrary(maxUploadMb) {
    return {
        uploadModal: false,
        folderModal: false,
        previewAsset: null,
        dragging: false,
        selectedIds: [],
        uploadFolderId: @json((string) request('folder_id', '')),
        uploadKind: 'auto',
        uploadTags: '',
        uploadAltText: '',
        queuedFiles: [],
        uploading: false,
        uploadProgress: 0,
        uploadError: '',
        r2Usage: @json($r2Usage ?? []),
        refreshingR2: false,

        async refreshR2Usage() {
            if (this.refreshingR2) return;
            this.refreshingR2 = true;
            try {
                const res = await fetch(@json(route('media.storage-usage')) + '?live=1', {
                    headers: { 'Accept': 'application/json' },
                });
                const payload = await res.json();
                if (payload.success && payload.usage) {
                    this.r2Usage = payload.usage;
                    window.AppToast?.success('R2 bucket usage refreshed.');
                }
            } catch (e) {
                window.AppToast?.error(e.message || 'Unable to sync R2 usage.');
            } finally {
                this.refreshingR2 = false;
            }
        },

        toggleSelect(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        },

        openPreview(asset) {
            this.previewAsset = asset;
        },

        handleDrop(event) {
            this.dragging = false;
            this.handleFiles(event.dataTransfer.files);
        },

        handleFiles(fileList) {
            this.uploadError = '';
            const maxBytes = maxUploadMb * 1024 * 1024;
            const added = Array.from(fileList || []);
            for (const f of added) {
                if (f.size > maxBytes) {
                    this.uploadError = `"${f.name}" exceeds the ${maxUploadMb} MB upload limit.`;
                    continue;
                }
                this.queuedFiles.push(f);
            }
        },

        removeQueuedFile(idx) {
            this.queuedFiles.splice(idx, 1);
        },

        copyUrl(url) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url);
                window.AppToast?.success('Asset URL copied to clipboard.');
            }
        },

        createPostFromSelection() {
            if (this.selectedIds.length === 0) return;
            const query = this.selectedIds.map((id) => 'media_ids[]=' + encodeURIComponent(id)).join('&');
            window.location.href = '{{ route('content.create') }}?' + query;
        },

        async submitUpload() {
            if (this.queuedFiles.length === 0 || this.uploading) return;
            this.uploading = true;
            this.uploadProgress = 0;
            this.uploadError = '';

            try {
                await window.uploadMediaFiles(
                    this.queuedFiles,
                    {
                        folder_id: this.uploadFolderId,
                        asset_kind: this.uploadKind,
                        tags: this.uploadTags,
                        alt_text: this.uploadAltText,
                    },
                    (pct) => { this.uploadProgress = pct; }
                );
                this.uploading = false;
                window.location.reload();
            } catch (err) {
                this.uploading = false;
                this.uploadError = err.message || 'Upload failed. Verify format and size.';
            }
        }
    };
}
</script>
@endpush
