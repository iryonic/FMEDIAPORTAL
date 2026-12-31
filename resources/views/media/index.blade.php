@extends('layouts.app')

@section('title', 'Media Library')
@section('page_title', 'Media Library')

@section('content')
<div x-data="mediaLibrary({{ $maxUploadSizeMb }})"
     @keydown.escape.window="previewAsset = null; uploadModal = false; folderModal = false"
     @paste.window="if (uploadModal) handleClipboardPaste($event)"
     class="space-y-5">

    <x-ui.page-header
        title="Media assets"
        description="{{ $totalAssetsCount }} files · {{ number_format($totalStorageBytes / 1048576, 1) }} MB used · {{ ($activeStorageDisk ?? 'public') === 'r2' ? 'Cloudflare R2' . (!empty($activeBucketName) ? ' (' . $activeBucketName . ')' : '') : 'Local Storage' }}">
        <x-slot:actions>
            <button type="button" @click="folderModal = true" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                <x-ui.icon name="folder-plus" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                <span>New folder</span>
            </button>
            <button type="button" @click="uploadModal = true" class="btn-base btn-primary btn-mobile-touch">
                <x-ui.icon name="upload" class="w-4 h-4" />
                <span>Upload media</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- R2 Quota Bar -->
    @if(($r2Usage['is_active'] ?? false) || ($r2Usage['db_r2_count'] ?? 0) > 0 || ($r2Usage['purged_count'] ?? 0) > 0)
    <div class="rounded-[10px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] px-4 py-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3 min-w-0">
            <span class="inline-flex items-center gap-2 text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">
                <x-ui.icon name="hard-drive" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                <span>R2 storage:</span>
                <span class="tabular-nums text-primary-ink dark:text-primary-dark-text" x-text="(r2Usage.effective_formatted || '0 B') + ' / ' + (r2Usage.quota_formatted || '10.00 GB')"></span>
            </span>
            <div class="w-28 h-1.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] overflow-hidden shrink-0">
                <div class="h-full rounded-full transition-all duration-200"
                     :class="r2Usage.tone === 'critical' ? 'bg-[#D92D20]' : (r2Usage.tone === 'warning' ? 'bg-[#D97706]' : 'bg-primary')"
                     :style="'width: ' + Math.min(100, Math.max(Number(r2Usage.effective_bytes || 0) > 0 ? 3 : 0, Number(r2Usage.percent_used || 0))) + '%'"></div>
            </div>
            <span class="text-[12px] font-normal tabular-nums"
                  :class="r2Usage.tone === 'critical' ? 'text-[#D92D20] dark:text-rose-400' : (r2Usage.tone === 'warning' ? 'text-[#B45309] dark:text-amber-300' : 'text-[#00865A] dark:text-emerald-400')"
                  x-text="(r2Usage.percent_used ?? 0) + '% used (' + (r2Usage.remaining_formatted || '10.00 GB') + ' free)'"></span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="refreshR2Usage()" :disabled="refreshingR2" class="btn-base btn-secondary btn-sm !min-h-[32px]">
                <x-ui.icon name="refresh-cw" class="w-3.5 h-3.5" ::class="refreshingR2 ? 'animate-spin' : ''" />
                <span x-text="refreshingR2 ? 'Syncing...' : 'Sync R2'"></span>
            </button>
            @role('Super Admin')
                <a href="{{ route('settings.storage') }}" class="btn-base btn-soft btn-sm !min-h-[32px]">
                    <span x-text="Number(r2Usage.purgeable_count || 0) > 0 ? ('Purge ' + r2Usage.purgeable_count) : 'Settings'"></span>
                </a>
            @endrole
        </div>
    </div>
    @endif

    <!-- Compact Folder & Search Strip -->
    <div class="space-y-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
            <a href="{{ route('media.index', array_filter(['type' => request('type'), 'sort' => request('sort')])) }}"
               class="min-h-[34px] px-3 inline-flex items-center gap-1.5 rounded-[8px] text-[12.5px] font-medium shrink-0 border transition-colors {{ !request('folder_id') ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary-border dark:border-primary/40' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#1E1E24] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white hover:bg-[#F9F9FE] dark:hover:bg-[#141418]' }}">
                <x-ui.icon name="folder" class="w-3.5 h-3.5" />
                <span>All folders ({{ $totalAssetsCount }})</span>
            </a>
            @foreach($folders as $f)
            <a href="{{ route('media.index', array_filter(['folder_id' => $f->id, 'type' => request('type'), 'sort' => request('sort')])) }}"
               class="min-h-[34px] px-3 inline-flex items-center gap-1.5 rounded-[8px] text-[12.5px] font-medium shrink-0 border transition-colors {{ request('folder_id') == $f->id ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary-border dark:border-primary/40' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#1E1E24] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white hover:bg-[#F9F9FE] dark:hover:bg-[#141418]' }}">
                <span>{{ $f->name }}</span>
                <span class="text-[11px] opacity-75 tabular-nums">({{ $f->assets_count }})</span>
            </a>
            @endforeach
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <form action="{{ route('media.index') }}" method="GET" class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1 min-w-0">
                @if(request('folder_id'))
                    <input type="hidden" name="folder_id" value="{{ request('folder_id') }}">
                @endif
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 shrink-0">
                    <div class="sm:w-36">
                        <x-ui.select
                            name="type"
                            size="sm"
                            :value="request('type', '')"
                            placeholder="All formats"
                            :submitOnChange="true"
                            :options="[
                                '' => 'All formats',
                                'image' => 'Images',
                                'video' => 'Videos',
                                'reel' => 'Reels / Shorts',
                            ]" />
                    </div>
                    <div class="sm:w-40">
                        <x-ui.select
                            name="sort"
                            size="sm"
                            :value="request('sort', 'latest')"
                            placeholder="Newest first"
                            :submitOnChange="true"
                            :options="[
                                'latest' => 'Newest first',
                                'largest' => 'Largest size',
                                'popular' => 'Most used',
                                'name' => 'Name A–Z',
                            ]" />
                    </div>
                </div>
                <div class="relative flex-1 min-w-0 sm:max-w-xs">
                    <x-ui.icon name="search" class="w-4 h-4 text-[#686278] dark:text-[#B0B0BA] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           aria-label="Search media assets"
                           class="form-input min-h-[38px] pl-9 text-[13px]"
                           placeholder="Search filename, alt text, tag">
                </div>
            </form>

            <!-- Segmented Grid / List Switcher -->
            <div class="inline-flex items-center self-start sm:self-auto p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] shrink-0" role="group" aria-label="View mode">
                <button type="button"
                        @click="viewMode = 'grid'"
                        aria-label="Grid view"
                        class="min-h-[32px] px-3 rounded-[6px] inline-flex items-center gap-1.5 text-[12.5px] font-medium transition-colors cursor-pointer"
                        :class="viewMode === 'grid' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                    <x-ui.icon name="layout-grid" class="w-3.5 h-3.5" />
                    <span>Grid</span>
                </button>
                <button type="button"
                        @click="viewMode = 'list'"
                        aria-label="List view"
                        class="min-h-[32px] px-3 rounded-[6px] inline-flex items-center gap-1.5 text-[12.5px] font-medium transition-colors cursor-pointer"
                        :class="viewMode === 'list' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                    <x-ui.icon name="list" class="w-3.5 h-3.5" />
                    <span>List</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Media Library Bulk Selection Strip (Unified Sticky Floating Bar) -->
    <form x-ref="bulkMediaForm"
          action="{{ route('media.bulk') }}"
          method="POST">
        @csrf
        <input type="hidden" name="action" x-ref="bulkActionInput" value="move">
        <template x-for="id in selectedIds" :key="'mb-' + id">
            <input type="hidden" name="asset_ids[]" :value="id">
        </template>

        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <select name="target_folder_id" aria-label="Move selected to folder" class="form-input !h-8 !min-h-[32px] !py-0.5 !px-2.5 !text-[11.5px] !text-[#1D1E2C] !bg-white !rounded-[7px] w-auto max-w-[165px]">
                <option value="">Folder: Root</option>
                @foreach($folders as $f)
                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                @endforeach
            </select>
            <button type="button" @click="createPostFromSelection()" class="px-3 py-1.5 rounded-[7px] bg-primary hover:opacity-90 text-[11.5px] font-medium inline-flex items-center gap-1.5 cursor-pointer">
                <x-ui.icon name="send" class="w-3.5 h-3.5" />
                <span>Create post</span>
            </button>
            <button type="submit" @click="$refs.bulkActionInput.value = 'move'" class="px-3 py-1.5 rounded-[7px] bg-white/15 hover:bg-white/25 text-white text-[11.5px] font-medium cursor-pointer">
                Move
            </button>
            <x-ui.hold-button label="Hold to delete unused"
                              holding-label="Keep holding..."
                              done-label="Deleting..."
                              icon="trash-2"
                              variant="danger"
                              :duration="900"
                              @hold-confirmed="$refs.bulkActionInput.value = 'delete'; $refs.bulkMediaForm.submit()" />
        </x-ui.bulk-bar>
    </form>

    @if($assets->isEmpty())
        <x-ui.empty-state
            icon="video"
            title="No media assets yet"
            description="Upload photos, MP4/MOV/WebM videos, or vertical 9:16 reels from your computer.">
            <button type="button" @click="uploadModal = true" class="btn-base btn-primary btn-sm">
                <x-ui.icon name="upload" class="w-4 h-4" />
                <span>Upload first asset</span>
            </button>
        </x-ui.empty-state>
    @else
        <!-- LARGE SPACIOUS MEDIA GALLERY GRID -->
        <div x-show="viewMode === 'grid'" class="grid grid-cols-1 min-[360px]:grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
            @foreach($assets as $asset)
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
                    'width' => $asset->width,
                    'height' => $asset->height,
                    'alt_text' => $asset->alt_text,
                    'tags' => $asset->tags ?? [],
                    'folder_id' => $asset->folder_id,
                    'usage_count' => (int) $asset->usage_count,
                    'created_at' => $asset->created_at?->format('M j, Y') ?? '—',
                ];
            @endphp
            <div class="hub-card overflow-hidden flex flex-col justify-between relative group transition-colors hover:border-primary-border dark:hover:border-primary/45"
                 :class="selectedIds.includes({{ $asset->id }}) ? 'ring-2 ring-primary border-primary' : ''">

                <div class="absolute top-2.5 right-2.5 z-10 rounded-[6px] bg-white/95 dark:bg-black/85 p-1 transition-opacity"
                     :class="selectedIds.includes({{ $asset->id }}) ? 'opacity-100 ring-1 ring-primary' : 'sm:opacity-0 sm:group-hover:opacity-100 focus-within:opacity-100'"
                     title="Select asset">
                    <x-ui.checkbox ::checked="selectedIds.includes({{ $asset->id }})"
                                   @change="toggleSelect({{ $asset->id }})"
                                   aria-label="Select {{ $asset->original_name }}" />
                </div>

                <span class="absolute top-2.5 left-2.5 z-10 pointer-events-none px-2 py-0.5 rounded-[5px] bg-[#1D1E2C]/80 text-white text-[10.5px] font-medium">
                    {{ $asset->is_video ? ($asset->is_reel ? 'Reel 9:16' : 'Video') : $asset->aspect_label }}
                </span>

                <button type="button"
                        @click="openPreview({{ json_encode($previewPayload) }})"
                        class="aspect-[4/3] bg-primary-soft dark:bg-[#141418] relative overflow-hidden flex items-center justify-center w-full text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35 cursor-pointer"
                        aria-label="Preview {{ $asset->original_name }}">
                    @if($asset->has_thumbnail_image)
                        <img src="{{ $asset->thumbnail_url }}"
                             alt="{{ $asset->alt_text ?: $asset->original_name }}"
                             loading="lazy"
                             onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
                             class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.02]">
                        <span class="hidden text-primary/70"><x-ui.icon :name="$asset->is_video ? 'video' : 'image'" class="w-8 h-8" /></span>
                    @elseif($asset->is_video)
                        <div class="w-full h-full flex flex-col items-center justify-center gap-1.5 bg-primary-soft dark:bg-[#141418] text-primary-ink dark:text-primary-dark-text px-3 text-center">
                            <span class="w-9 h-9 rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-primary-border dark:border-[#2C2C36] flex items-center justify-center">
                                <x-ui.icon name="video" class="w-4 h-4" />
                            </span>
                            <span class="text-[11px] font-medium text-[#5D6078] dark:text-[#A1A1AA] truncate max-w-full">{{ $asset->aspect_label ?: 'Video clip' }}@if($asset->duration_seconds) &middot; {{ gmdate($asset->duration_seconds >= 3600 ? 'H:i:s' : 'i:s', (int) $asset->duration_seconds) }}@endif</span>
                        </div>
                    @else
                        <x-ui.icon name="file" class="w-8 h-8 text-[#5D6078] dark:text-[#A1A1AA]" />
                    @endif

                    @if($asset->is_video)
                        <span class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <span class="w-9 h-9 rounded-full bg-primary text-[var(--color-on-primary)] flex items-center justify-center">
                                <x-ui.icon name="play" class="w-4 h-4 ml-0.5" />
                            </span>
                        </span>
                    @endif
                </button>

                <!-- Minimal Thumbnail Caption & Quick Actions -->
                <div class="p-3 bg-white dark:bg-[#0B0B0D] border-t border-[#E5E7F0] dark:border-[#1E1E24] space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <button type="button" @click="openPreview({{ json_encode($previewPayload) }})" class="font-medium text-[12.5px] text-[#1D1E2C] dark:text-[#F4F4F6] hover:text-primary dark:hover:text-primary-dark-text truncate text-left flex-1 cursor-pointer" title="{{ $asset->original_name }}">
                            {{ $asset->original_name }}
                        </button>
                        <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums shrink-0">{{ $asset->formatted_size }}</span>
                    </div>

                    <div class="flex items-center justify-between gap-1">
                        @can('create', \App\Models\Content::class)
                        <a href="{{ route('content.create', ['media_id' => $asset->id]) }}"
                           class="inline-flex items-center gap-1 px-2.5 min-h-[28px] rounded-[6px] bg-primary-soft dark:bg-primary/18 hover:bg-primary hover:text-[var(--color-on-primary)] text-[11.5px] font-medium text-primary-ink dark:text-primary-dark-text transition-colors whitespace-nowrap shrink-0">
                            <x-ui.icon name="plus" class="w-3 h-3" />
                            <span class="hidden sm:inline">Use in post</span>
                            <span class="sm:hidden">Use</span>
                        </a>
                        @endcan
                        <div class="flex items-center gap-0.5 ml-auto shrink-0">
                            <button type="button"
                                    @click="copyUrl('{{ $asset->url }}')"
                                    class="hidden sm:inline-flex w-7 h-7 rounded-[6px] items-center justify-center text-[#5D6078] dark:text-[#A1A1AA] hover:text-primary dark:hover:text-primary-dark-text hover:bg-[#F9F9FE] dark:hover:bg-[#141418] transition-colors cursor-pointer"
                                    aria-label="Copy URL"
                                    title="Copy URL">
                                <x-ui.icon name="link-2" class="w-3.5 h-3.5" />
                            </button>
                            <a href="{{ $asset->url }}" target="_blank" rel="noopener noreferrer"
                               class="w-7 h-7 rounded-[6px] inline-flex items-center justify-center text-[#5D6078] dark:text-[#A1A1AA] hover:text-primary dark:hover:text-primary-dark-text hover:bg-[#F9F9FE] dark:hover:bg-[#141418] transition-colors"
                               aria-label="Open asset"
                               title="Open file">
                                <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                            </a>
                            @can('delete', $asset)
                            <form action="{{ route('media.destroy', $asset) }}" method="POST"
                                  data-confirm="Delete asset '{{ $asset->original_name }}'? {{ $asset->usage_count > 0 ? 'Linked to ' . $asset->usage_count . ' post(s).' : '' }}"
                                  data-confirm-title="Delete media asset">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        class="w-7 h-7 rounded-[6px] inline-flex items-center justify-center text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#D92D20] dark:hover:text-rose-400 hover:bg-[#FEF2F2] dark:hover:bg-rose-500/15 transition-colors cursor-pointer"
                                        aria-label="Delete {{ $asset->original_name }}"
                                        title="Delete">
                                    <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                                </button>
                            </form>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- COMPACT TABLE / LIST VIEW -->
        <div x-show="viewMode === 'list'" x-cloak class="hub-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="w-10">
                                <x-ui.checkbox ::checked="isAllSelected()" ::indeterminate.prop="isIndeterminate()" @change="toggleSelectAllPage()" aria-label="Select all assets on page" />
                            </th>
                            <th>Asset</th>
                            <th class="hidden sm:table-cell">Type &amp; Size</th>
                            <th class="hidden md:table-cell">Dimensions</th>
                            <th class="hidden lg:table-cell">Usage</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assets as $asset)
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
                                'width' => $asset->width,
                                'height' => $asset->height,
                                'alt_text' => $asset->alt_text,
                                'tags' => $asset->tags ?? [],
                                'folder_id' => $asset->folder_id,
                                'usage_count' => (int) $asset->usage_count,
                                'created_at' => $asset->created_at?->format('M j, Y') ?? '—',
                            ];
                        @endphp
                        <tr>
                            <td>
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $asset->id }})"
                                               @change="toggleSelect({{ $asset->id }})"
                                               aria-label="Select {{ $asset->original_name }}" />
                            </td>
                            <td>
                                <div class="flex items-center gap-3 min-w-0">
                                    <button type="button" @click="openPreview({{ json_encode($previewPayload) }})" class="w-10 h-10 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] overflow-hidden shrink-0 flex items-center justify-center cursor-pointer">
                                        @if($asset->has_thumbnail_image)
                                            <img src="{{ $asset->thumbnail_url }}" alt="{{ $asset->original_name }}" loading="lazy" class="w-full h-full object-cover">
                                        @elseif($asset->is_video)
                                            <x-ui.icon name="video" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                                        @else
                                            <x-ui.icon name="file" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA]" />
                                        @endif
                                    </button>
                                    <div class="min-w-0">
                                        <button type="button" @click="openPreview({{ json_encode($previewPayload) }})" class="font-medium text-[13px] text-[#1D1E2C] dark:text-[#F4F4F6] hover:text-primary dark:hover:text-primary-dark-text truncate block max-w-[260px] text-left cursor-pointer">
                                            {{ $asset->original_name }}
                                        </button>
                                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">{{ $asset->folder?->name ?? 'Root folder' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="hidden sm:table-cell">
                                <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $asset->is_video ? ($asset->is_reel ? 'Reel 9:16' : 'Video') : 'Image (' . $asset->aspect_label . ')' }}</span>
                                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">{{ $asset->formatted_size }}</span>
                            </td>
                            <td class="hidden md:table-cell text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
                                {{ $asset->width && $asset->height ? "{$asset->width} × {$asset->height}" : '—' }}
                            </td>
                            <td class="hidden lg:table-cell">
                                <span class="text-[12px] font-medium {{ $asset->usage_count > 0 ? 'text-[#00865A] dark:text-emerald-400' : 'text-[#5D6078] dark:text-[#A1A1AA]' }} block">
                                    {{ $asset->usage_count > 0 ? "Used in {$asset->usage_count} post(s)" : 'Unused' }}
                                </span>
                                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">{{ $asset->created_at?->format('M j, Y') }}</span>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @can('create', \App\Models\Content::class)
                                    <a href="{{ route('content.create', ['media_id' => $asset->id]) }}" class="btn-base btn-soft btn-sm">
                                        Use in post
                                    </a>
                                    @endcan
                                    <button type="button" @click="openPreview({{ json_encode($previewPayload) }})" class="btn-icon !w-8 !h-8" title="Inspect &amp; edit">
                                        <x-ui.icon name="sliders-horizontal" class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($assets->hasPages())
            <div>{{ $assets->links() }}</div>
        @endif
    @endif

    <!-- UPLOAD MODAL -->
    <x-ui.modal show="uploadModal" title="Upload media assets" description="Supports JPG, PNG, WebP, GIF, AVIF and MP4, MOV, WebM up to {{ $maxUploadSizeMb }} MB." size="lg">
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
                    <label for="upload_alt" class="form-label">Alt text / Description</label>
                    <input id="upload_alt" type="text" x-model="uploadAltText" class="form-input" placeholder="Accessibility description">
                </div>
            </div>

            <div class="group relative p-6 sm:p-8 border-2 border-dashed rounded-[12px] text-center cursor-pointer transition-colors overflow-hidden"
                 :class="dragging ? 'border-primary bg-primary-soft' : 'border-primary-border dark:border-primary/35 bg-[#F9F9FE] dark:bg-[#121215] hover:border-primary'"
                 @dragover.prevent="dragging = true"
                 @dragleave.prevent="dragging = false"
                 @drop.prevent="handleDrop($event)">
                <input type="file"
                       x-ref="fileInput"
                       @change="handleFiles($event.target.files)"
                       accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv"
                       multiple
                       aria-label="Choose images, videos or reels"
                       class="absolute inset-0 opacity-0 cursor-pointer w-full h-full z-10">

                <div class="w-11 h-11 rounded-[10px] bg-primary text-[var(--color-on-primary)] mx-auto mb-3 flex items-center justify-center pointer-events-none">
                    <x-ui.icon name="upload-cloud" class="w-5 h-5" />
                </div>

                <p class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">Drop files here or click to browse</p>
                <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1">Max {{ $maxUploadSizeMb }} MB/file &bull; Ctrl+V clipboard paste supported</p>
            </div>

            <template x-if="queuedFiles.length > 0">
                <div class="space-y-2 max-h-56 overflow-y-auto thin-scrollbar p-3 rounded-[10px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                    <div class="flex items-center justify-between text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">
                        <span class="tabular-nums" x-text="queuedFiles.length + ' file(s) staged'"></span>
                        <button type="button" x-show="!uploading" @click="clearQueue()" class="text-[#D92D20] dark:text-rose-400 font-medium cursor-pointer">Clear all</button>
                    </div>
                    <template x-for="(q, idx) in queuedFiles" :key="q.uid">
                        <div class="p-2.5 rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] flex items-center justify-between gap-2.5 text-[12px]">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-[6px] bg-[#F4F5FF] dark:bg-[#141418] overflow-hidden shrink-0 flex items-center justify-center">
                                    <img x-show="!q.isVideo && q.previewUrl" :src="q.previewUrl" class="w-full h-full object-cover">
                                    <video x-show="q.isVideo && q.previewUrl" :src="q.previewUrl" muted class="w-full h-full object-cover"></video>
                                </div>
                                <div class="min-w-0">
                                    <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block truncate" x-text="q.name"></span>
                                    <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-text="(q.file.size / 1048576).toFixed(2) + ' MB' + (q.isVideo ? ' · Video' : ' · Image')"></span>
                                </div>
                            </div>
                            <button type="button" @click="removeQueuedFile(idx)" x-show="!uploading" class="px-2 py-1 rounded-[6px] text-[#D92D20] dark:text-rose-400 hover:bg-[#FEF2F2] dark:hover:bg-rose-500/15 text-[11.5px] font-medium shrink-0 cursor-pointer">Remove</button>
                        </div>
                    </template>
                </div>
            </template>

            <div x-show="uploading" x-cloak class="space-y-1.5">
                <div class="flex items-center justify-between text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">
                    <span>Uploading to studio library</span>
                    <span class="tabular-nums text-primary-ink dark:text-primary-dark-text" x-text="uploadProgress + '%'"></span>
                </div>
                <div class="w-full h-2 rounded-full bg-[#F4F5FF] dark:bg-[#141418] overflow-hidden">
                    <div class="h-full bg-primary transition-[width] duration-150 rounded-full" :style="'width:' + uploadProgress + '%'"></div>
                </div>
            </div>

            <div x-show="uploadError" x-cloak class="p-3 rounded-[8px] bg-[#FEF2F2] dark:bg-rose-500/15 border border-[#D92D20]/30 text-[#D92D20] dark:text-rose-400 text-[12px] font-medium" x-text="uploadError"></div>
        </form>

        <x-slot:footer>
            <button type="button" @click="uploadModal = false" :disabled="uploading" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit"
                    form="media-upload-form"
                    :disabled="uploading || queuedFiles.length === 0"
                    class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto ui-morph-btn"
                    :class="uploadMorphState === 'progress' ? 'is-morphing' : (uploadMorphState === 'done' ? 'is-done' : (uploadMorphState === 'error' ? 'is-error' : ''))"
                    :style="'--morph-pct:' + uploadProgress + '%'">
                <span x-show="uploadMorphState !== 'idle'" class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                <span class="relative z-10 inline-flex items-center justify-center gap-1.5">
                    <template x-if="uploadMorphState === 'idle'">
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="upload" class="w-4 h-4" />
                            <span x-text="'Upload ' + (queuedFiles.length || '') + ' file(s)'"></span>
                        </span>
                    </template>
                    <template x-if="uploadMorphState === 'progress'">
                        <span class="px-2.5 py-0.5 rounded-[5px] bg-white/95 dark:bg-[#0B0B0D]/95 text-[#1D1E2C] dark:text-[#F4F4F6] text-[11.5px] font-medium tabular-nums"
                              x-text="'Uploading · ' + uploadProgress + '%'"></span>
                    </template>
                    <template x-if="uploadMorphState === 'done'">
                        <span class="inline-flex items-center gap-1.5 text-white font-medium">
                            <x-ui.icon name="check" class="w-4 h-4" />
                            <span>Uploaded</span>
                        </span>
                    </template>
                    <template x-if="uploadMorphState === 'error'">
                        <span class="font-medium">Upload failed — retry</span>
                    </template>
                </span>
            </button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- CREATE FOLDER MODAL -->
    <x-ui.modal show="folderModal" title="Create folder" size="sm">
        <form id="folder-create-form" action="{{ route('media.folder.store') }}" method="POST" class="space-y-3" data-single-submit>
            @csrf
            <div>
                <label for="folder_name" class="form-label">Folder name <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
                <input id="folder_name" type="text" name="name" required class="form-input" placeholder="e.g. Shorts & Reels 2026">
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="folderModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="folder-create-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Create folder</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- MEDIA DETAIL SLIDE-OVER DRAWER -->
    <x-ui.drawer show="previewAsset !== null" title="Asset details" subtitle="Inspect media preview, specs & tags" size="lg" close="previewAsset = null">
        <template x-if="previewAsset">
            <div class="space-y-5">
                <div class="bg-[#18181D] border border-[#E5E7F0] dark:border-[#1E1E24] rounded-[10px] overflow-hidden flex items-center justify-center min-h-[220px] max-h-[38vh]">
                    <template x-if="previewAsset.is_video">
                        <video :src="previewAsset.url" controls autoplay class="max-h-[36vh] w-full"></video>
                    </template>
                    <template x-if="!previewAsset.is_video">
                        <img :src="previewAsset.url" :alt="previewAsset.original_name" class="max-h-[36vh] w-auto object-contain">
                    </template>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Size</span>
                        <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums" x-text="previewAsset.formatted_size"></span>
                    </div>
                    <div class="p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Dimensions</span>
                        <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums" x-text="previewAsset.width ? (previewAsset.width + '×' + previewAsset.height) : '—'"></span>
                    </div>
                    <div class="p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Usage</span>
                        <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="previewAsset.usage_count > 0 ? (previewAsset.usage_count + ' post(s)') : 'Unused'"></span>
                    </div>
                    <div class="p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block">Uploaded</span>
                        <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="previewAsset.created_at || '—'"></span>
                    </div>
                </div>

                <form :action="'/media/' + previewAsset.id" method="POST" class="space-y-3.5">
                    @csrf @method('PATCH')
                    <div>
                        <label class="form-label">Asset filename</label>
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
                        <x-ui.checkbox name="mark_as_reel" value="1" ::checked="Boolean(previewAsset.is_reel)" label="Classify as Vertical Reel / Short" />
                    </template>

                    <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#26262C] flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn-base btn-primary btn-sm flex-1">Save details</button>
                        @can('create', \App\Models\Content::class)
                        <a :href="'{{ route('content.create') }}?media_id=' + previewAsset.id" class="btn-base btn-soft btn-sm">Use in post</a>
                        @endcan
                        <button type="button" @click="copyUrl(previewAsset.url)" class="btn-base btn-secondary btn-sm">Copy URL</button>
                    </div>
                </form>
            </div>
        </template>
    </x-ui.drawer>
</div>
@endsection

@push('scripts')
<script>
function mediaLibrary(maxUploadMb) {
    return {
        viewMode: 'grid',
        uploadModal: false,
        folderModal: false,
        previewAsset: null,
        dragging: false,
        selectedIds: [],
        pageIds: @js($assets->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values()),
        uploadFolderId: @json((string) request('folder_id', '')),
        uploadKind: 'auto',
        uploadTags: '',
        uploadAltText: '',
        queuedFiles: [],
        uploading: false,
        uploadProgress: 0,
        uploadMorphState: 'idle',
        uploadError: '',
        r2Usage: @json($r2Usage ?? []),
        refreshingR2: false,

        async refreshR2Usage() {
            if (this.refreshingR2) return;
            this.refreshingR2 = true;
            try {
                const res = await fetch(@json(route('media.storage-usage')) + '?live=1', { headers: { 'Accept': 'application/json' } });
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
            if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(i => i !== id);
            else this.selectedIds.push(id);
        },
        isAllSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        isIndeterminate() {
            return this.selectedIds.length > 0 && !this.isAllSelected();
        },
        toggleSelectAllPage() {
            this.selectedIds = this.isAllSelected() ? [] : [...this.pageIds];
        },
        openPreview(asset) { this.previewAsset = asset; },
        handleDrop(event) { this.dragging = false; this.handleFiles(event.dataTransfer.files); },
        handleFiles(fileList) {
            this.uploadError = '';
            const maxBytes = maxUploadMb * 1024 * 1024;
            const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'mp4', 'mov', 'webm', 'm4v', 'ogg', 'ogv'];
            const videoExts = ['mp4', 'mov', 'webm', 'm4v', 'ogg', 'ogv'];
            const added = Array.from(fileList || []);
            for (const f of added) {
                const ext = String(f.name || '').split('.').pop().toLowerCase();
                if (!allowedExt.includes(ext)) { this.uploadError = `"${f.name}" has unsupported format (.${ext}).`; continue; }
                if (f.size > maxBytes) { this.uploadError = `"${f.name}" exceeds the ${maxUploadMb} MB upload limit.`; continue; }
                const isVideo = (f.type || '').startsWith('video/') || videoExts.includes(ext);
                this.queuedFiles.push({
                    uid: Date.now() + '_' + Math.random().toString(36).slice(2, 8),
                    file: f, name: f.name, isVideo,
                    previewUrl: window.URL ? URL.createObjectURL(f) : '',
                });
            }
        },
        handleClipboardPaste(e) {
            const items = Array.from(e.clipboardData?.items || []);
            const pasted = items.filter((it) => it.kind === 'file' && (it.type.startsWith('image/') || it.type.startsWith('video/'))).map((it) => it.getAsFile()).filter(Boolean);
            if (pasted.length > 0) {
                e.preventDefault();
                this.handleFiles(pasted);
                window.AppToast?.success(pasted.length + ' clipboard asset(s) staged.');
            }
        },
        removeQueuedFile(idx) {
            const item = this.queuedFiles[idx];
            if (item?.previewUrl) URL.revokeObjectURL(item.previewUrl);
            this.queuedFiles.splice(idx, 1);
        },
        clearQueue() {
            this.queuedFiles.forEach((q) => { if (q.previewUrl) URL.revokeObjectURL(q.previewUrl); });
            this.queuedFiles = [];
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
            this.uploadMorphState = 'progress';
            this.uploadProgress = 0;
            this.uploadError = '';
            try {
                await window.uploadMediaFiles(
                    this.queuedFiles.map((q) => q.file),
                    { folder_id: this.uploadFolderId, asset_kind: this.uploadKind, tags: this.uploadTags, alt_text: this.uploadAltText },
                    (pct) => { this.uploadProgress = pct; }
                );
                this.uploadProgress = 100;
                this.uploadMorphState = 'done';
                this.clearQueue();
                window.AppToast?.success('Media uploaded cleanly to library.');
                setTimeout(() => {
                    this.uploadMorphState = 'idle';
                    this.uploading = false;
                    setTimeout(() => window.location.reload(), 260);
                }, 950);
            } catch (err) {
                this.uploading = false;
                this.uploadMorphState = 'error';
                this.uploadError = err.message || 'Upload failed. Verify format and size.';
                setTimeout(() => {
                    if (this.uploadMorphState === 'error') this.uploadMorphState = 'idle';
                }, 1500);
            }
        }
    };
}
</script>
@endpush
