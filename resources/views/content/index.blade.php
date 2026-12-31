@extends('layouts.app')

@section('title', 'Content Library')
@section('page_title', 'Content')

@section('content')
@php
    $statusOptions = [
        ['value' => '', 'label' => 'All statuses'],
        ['value' => 'draft', 'label' => 'Drafts'],
        ['value' => 'pending', 'label' => 'Pending approval'],
        ['value' => 'approved', 'label' => 'Approved'],
        ['value' => 'scheduled', 'label' => 'Scheduled'],
        ['value' => 'published', 'label' => 'Published'],
        ['value' => 'failed', 'label' => 'Failed'],
    ];

    $platformOptions = [
        ['value' => '', 'label' => 'All networks'],
        ['value' => 'instagram', 'label' => 'Instagram'],
        ['value' => 'facebook', 'label' => 'Facebook'],
        ['value' => 'linkedin', 'label' => 'LinkedIn'],
        ['value' => 'youtube', 'label' => 'YouTube'],
        ['value' => 'tiktok', 'label' => 'TikTok'],
        ['value' => 'twitter', 'label' => 'X'],
        ['value' => 'whatsapp', 'label' => 'WhatsApp Status'],
    ];

    $pageContentIds = $contents->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values();
@endphp

<div class="space-y-5 pb-20 md:pb-8"
     x-data="{
        view: 'grid',
        selectedIds: [],
        pageIds: @js($pageContentIds),
        toggleSelect(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(x => x !== id);
            } else {
                this.selectedIds.push(id);
            }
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
        submitBulk(actionName) {
            if (!this.selectedIds.length) return;
            this.$refs.contentBulkAction.value = actionName;
            this.$refs.contentBulkForm.submit();
        }
     }">

    <!-- Header -->
    <x-ui.page-header
        title="Content library"
        description="All drafts, queued slots, and published posts across connected channels.">
        <x-slot:actions>
            <div class="inline-flex items-center gap-1 p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24]">
                <button type="button"
                        @click="view = 'grid'"
                        aria-label="Grid view"
                        class="min-h-[32px] px-3 rounded-[6px] text-[12.5px] font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        :class="view === 'grid' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                    <x-ui.icon name="layout-grid" class="w-3.5 h-3.5" />
                    <span>Grid</span>
                </button>
                <button type="button"
                        @click="view = 'list'"
                        aria-label="List view"
                        class="min-h-[32px] px-3 rounded-[6px] text-[12.5px] font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                        :class="view === 'list' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                    <x-ui.icon name="list" class="w-3.5 h-3.5" />
                    <span>List</span>
                </button>
            </div>

            <a href="{{ route('content.drafts') }}" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="file-edit" class="w-3.5 h-3.5 text-primary-ink dark:text-primary-dark-text" />
                <span>Drafts</span>
            </a>

            @can('content.create')
                <a href="{{ route('content.create') }}" class="btn-base btn-primary">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    <span>Create Content</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Search & Filter Bar -->
    <x-ui.filter-bar
        :action="route('content.index')"
        searchPlaceholder="Search titles, captions, or hashtags..."
        :resetHref="route('content.index')"
        :hasActiveFilter="request()->filled('status') || request()->filled('platform')">
        <div class="w-full sm:w-44">
            <x-ui.select
                name="status"
                size="sm"
                placeholder="All statuses"
                :options="$statusOptions"
                :value="request('status', '')"
                :submitOnChange="true" />
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select
                name="platform"
                size="sm"
                placeholder="All networks"
                :options="$platformOptions"
                :value="request('platform', '')"
                :submitOnChange="true" />
        </div>
    </x-ui.filter-bar>

    @if($contents->isEmpty())
        <x-ui.empty-state
            icon="layers"
            title="No content matches this view"
            description="Adjust your search or status filter, or craft a brand-new post in Content Studio."
            :actionHref="auth()->user()->can('content.create') ? route('content.create') : null"
            actionLabel="Create first post" />
    @else
        <!-- Selection Strip -->
        <div class="flex items-center justify-between gap-3 px-1">
            <x-ui.checkbox ::checked="isAllSelected()"
                           ::indeterminate.prop="isIndeterminate()"
                           @change="toggleSelectAllPage()"
                           label="Select all on page" />
            <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
                Showing {{ $contents->firstItem() }}–{{ $contents->lastItem() }} of {{ $contents->total() }}
            </span>
        </div>

        <!-- PRIMARY GRID VIEW -->
        <div x-show="view === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($contents as $post)
                @php
                    $firstMedia = $post->media->first();
                    $formatLabel = match ($post->content_type) {
                        'video_post' => 'Video',
                        'story_status' => 'Story',
                        'carousel' => 'Carousel',
                        default => 'Image',
                    };
                @endphp
                <article class="hub-card overflow-hidden flex flex-col justify-between transition-colors hover:border-primary-border dark:hover:border-primary/45 group"
                         :class="selectedIds.includes({{ $post->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                    <div class="relative aspect-[16/10] bg-[#F9F9FE] dark:bg-[#121215] border-b border-[#E5E7F0] dark:border-[#1E1E24] overflow-hidden">
                        <a href="{{ route('content.edit', $post) }}" class="block w-full h-full">
                            @if($firstMedia)
                                <x-ui.media-thumb :media="$firstMedia" class="w-full h-full transition-transform duration-200 group-hover:scale-[1.02]" />
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-[#5D6078] dark:text-[#A1A1AA] gap-1.5">
                                    <x-ui.icon name="file-text" class="w-5 h-5 text-primary/55" />
                                    <span class="text-[11.5px] font-normal">Text post</span>
                                </div>
                            @endif
                        </a>

                        <div class="absolute top-2.5 left-2.5 z-10 rounded-[6px] bg-white/95 dark:bg-black/85 p-1 transition-opacity"
                             :class="selectedIds.includes({{ $post->id }}) ? 'opacity-100 ring-1 ring-primary' : 'sm:opacity-0 sm:group-hover:opacity-100 focus-within:opacity-100'">
                            <x-ui.checkbox ::checked="selectedIds.includes({{ $post->id }})"
                                           @change="toggleSelect({{ $post->id }})"
                                           aria-label="Select post {{ $post->id }}" />
                        </div>

                        <span class="absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-[5px] bg-[#1D1E2C]/80 text-white text-[11px] font-medium">
                            {{ $formatLabel }}{{ $post->media->count() > 1 ? ' · ' . $post->media->count() : '' }}
                        </span>
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.status-badge :status="$post->status" />
                                <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
                                    {{ optional($post->scheduled_at)->format('M j, H:i') ?? $post->updated_at->diffForHumans(short: true) }}
                                </span>
                            </div>

                            <a href="{{ route('content.edit', $post) }}" class="text-[14.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] hover:text-primary dark:hover:text-primary-dark-text transition-colors inline-flex items-center min-h-[24px] leading-snug line-clamp-1">
                                {{ $post->title ?: Str::limit($post->default_caption ?: 'Untitled creation', 52) }}
                            </a>

                            @if($post->default_caption)
                                <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] line-clamp-2 leading-relaxed">{{ $post->default_caption }}</p>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                @forelse(($post->target_platforms ?? []) as $p)
                                    <x-ui.platform-badge :platform="$p" />
                                @empty
                                    <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">No channels</span>
                                @endforelse
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                @can('content.create')
                                    <x-ui.icon-button icon="copy" label="Duplicate" :href="route('content.create', ['duplicate_from' => $post->id])" />
                                @endcan
                                @can('update', $post)
                                    <x-ui.icon-button icon="edit-2" label="Edit" :href="route('content.edit', $post)" tone="primary" />
                                @endcan
                                @can('delete', $post)
                                    <form action="{{ route('content.destroy', $post) }}" method="POST" data-confirm="Delete this post permanently?" data-confirm-type="danger">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.icon-button type="submit" icon="trash-2" label="Delete" tone="danger" />
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- COMPACT LIST VIEW -->
        <div x-show="view === 'list'" x-cloak class="hub-card overflow-hidden">
            <div class="divide-y divide-[#E5E7F0] dark:divide-[#1E1E24]">
                @foreach($contents as $post)
                    @php $firstMedia = $post->media->first(); @endphp
                    <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 hover:bg-[#F9F9FE] dark:hover:bg-[#141418] transition-colors">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <x-ui.checkbox ::checked="selectedIds.includes({{ $post->id }})"
                                           @change="toggleSelect({{ $post->id }})"
                                           aria-label="Select post {{ $post->id }}"
                                           wrapperClass="shrink-0" />
                            <div class="w-11 h-11 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] shrink-0 overflow-hidden">
                                @if($firstMedia)
                                    <x-ui.media-thumb :media="$firstMedia" class="w-full h-full" />
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-[#5D6078] dark:text-[#A1A1AA]"><x-ui.icon name="file-text" class="w-4 h-4" /></div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('content.edit', $post) }}" class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] hover:text-primary dark:hover:text-primary-dark-text inline-flex items-center min-h-[24px] truncate max-w-full">
                                    {{ $post->title ?: Str::limit($post->default_caption ?: 'Untitled creation', 60) }}
                                </a>
                                <div class="flex flex-wrap items-center gap-2 mt-1">
                                    <x-ui.status-badge :status="$post->status" />
                                    <span class="inline-flex items-center gap-1.5 text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                                        <x-ui.avatar :user="$post->author" :name="$post->author?->name ?? 'Studio'" size="xs" rounded="rounded-full" />
                                        <span>{{ $post->author?->name ?? 'Studio' }} &middot; {{ $post->updated_at->diffForHumans() }}</span>
                                    </span>
                                    @foreach(($post->target_platforms ?? []) as $p)
                                        <x-ui.platform-badge :platform="$p" />
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0 justify-end">
                            @can('content.create')
                                <a href="{{ route('content.create', ['duplicate_from' => $post->id]) }}" class="btn-base btn-secondary btn-sm">Duplicate</a>
                            @endcan
                            @can('update', $post)
                                <a href="{{ route('content.edit', $post) }}" class="btn-base btn-soft btn-sm">Open Studio</a>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="pt-2">
            {{ $contents->links() }}
        </div>

        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <form x-ref="contentBulkForm" action="{{ route('content.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                @csrf
                <input type="hidden" name="action" x-ref="contentBulkAction" value="submit">
                <template x-for="id in selectedIds" :key="'cb-' + id">
                    <input type="hidden" name="content_ids[]" :value="id">
                </template>
                <button type="button" @click="submitBulk('submit')" class="px-3 py-1.5 rounded-[7px] bg-[#00865A] hover:opacity-90 text-[11.5px] font-medium cursor-pointer">
                    Submit / Queue
                </button>
                <button type="button" @click="submitBulk('draft')" class="px-3 py-1.5 rounded-[7px] bg-white/15 hover:bg-white/25 text-[11.5px] font-medium cursor-pointer">
                    Move to Draft
                </button>
                <x-ui.hold-button label="Hold to delete"
                                  holding-label="Keep holding..."
                                  done-label="Deleting..."
                                  icon="trash-2"
                                  variant="danger"
                                  :duration="850"
                                  @hold-confirmed="submitBulk('delete')" />
            </form>
        </x-ui.bulk-bar>
    @endif
</div>
@endsection
