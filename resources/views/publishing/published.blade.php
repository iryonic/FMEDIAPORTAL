@extends('layouts.app')

@section('title', 'Published Archive')
@section('page_title', 'Published')

@section('content')
@php
    $tz = $workspaceTz ?? 'Asia/Kolkata';
    $pageJobIds = $publishedJobs->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values();
@endphp

<div class="space-y-6 pb-20 md:pb-8"
     x-data="{
        view: 'grid',
        selectedIds: [],
        pageIds: @js($pageJobIds),
        toggleSelect(id) {
            if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(x => x !== id);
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
        }
     }">
    <x-ui.page-header
        title="Published archive"
        description="Verified live broadcasts delivered across connected networks ({{ $tz }}).">
        <x-slot:actions>
            <div class="inline-flex items-center gap-1 p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24]">
                <button type="button" @click="view = 'grid'" class="min-h-[32px] px-3 rounded-[6px] text-[12.5px] font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer" :class="view === 'grid' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA]'">
                    <x-ui.icon name="layout-grid" class="w-3.5 h-3.5" /><span>Grid</span>
                </button>
                <button type="button" @click="view = 'list'" class="min-h-[32px] px-3 rounded-[6px] text-[12.5px] font-medium inline-flex items-center gap-1.5 transition-colors cursor-pointer" :class="view === 'list' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA]'">
                    <x-ui.icon name="list" class="w-3.5 h-3.5" /><span>List</span>
                </button>
            </div>

            <a href="{{ route('publishing.queue') }}" class="btn-base btn-secondary btn-sm">Queue</a>
            <a href="{{ route('analytics.index') }}" class="btn-base btn-soft btn-sm">Analytics</a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Search & Network / Type Filter Bar -->
    <x-ui.filter-bar
        :action="route('publishing.published')"
        searchPlaceholder="Search published titles or captions..."
        :resetHref="route('publishing.published')"
        :hasActiveFilter="request()->filled('platform') || request()->filled('content_type')">
        <div class="w-full sm:w-44">
            <x-ui.select
                name="platform"
                size="sm"
                :value="request('platform', '')"
                placeholder="All networks"
                :submitOnChange="true"
                :options="[
                    '' => 'All networks',
                    'instagram' => 'Instagram',
                    'facebook' => 'Facebook',
                    'linkedin' => 'LinkedIn',
                    'youtube' => 'YouTube',
                    'tiktok' => 'TikTok',
                    'twitter' => 'X (Twitter)',
                    'whatsapp' => 'WhatsApp Status',
                ]" />
        </div>
        <div class="w-full sm:w-40">
            <x-ui.select
                name="content_type"
                size="sm"
                :value="request('content_type', '')"
                placeholder="All formats"
                :submitOnChange="true"
                :options="[
                    '' => 'All formats',
                    'image_post' => 'Image post',
                    'video_post' => 'Video / Reel',
                    'story_status' => 'Story / Status',
                    'carousel' => 'Carousel',
                ]" />
        </div>
    </x-ui.filter-bar>

    @if($publishedJobs->isEmpty())
        <x-ui.empty-state
            icon="send"
            title="No published broadcasts yet"
            description="Posts delivered through the publishing queue appear here with verified network links."
            :actionHref="route('content.create')"
            actionLabel="Create post" />
    @else
        @can('content.create')
            <div class="flex items-center justify-between gap-3 px-1">
                <x-ui.checkbox ::checked="isAllSelected()" ::indeterminate.prop="isIndeterminate()" @change="toggleSelectAllPage()" label="Select all broadcasts on page" />
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">{{ $publishedJobs->total() }} total</span>
            </div>
        @endcan

        <!-- CONTENT-FIRST BROADCAST ARCHIVE CARDS -->
        <div x-show="view === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($publishedJobs as $job)
                @php
                    $firstMedia = $job->content?->media?->first();
                    $liveUrl = is_string($job->external_post_url) && (str_starts_with(trim($job->external_post_url), 'https://') || str_starts_with(trim($job->external_post_url), 'http://'))
                        ? trim($job->external_post_url)
                        : null;
                    $latestMetric = $job->metrics instanceof \Illuminate\Support\Collection ? $job->metrics->last() : $job->metrics;
                @endphp
                <article class="hub-card overflow-hidden flex flex-col justify-between hover:border-primary-border dark:hover:border-primary/45 transition-colors group"
                         :class="selectedIds.includes({{ $job->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                    <div class="relative aspect-[16/10] bg-[#F9F9FE] dark:bg-[#121215] border-b border-[#E5E7F0] dark:border-[#1E1E24] overflow-hidden">
                        @if($firstMedia)
                            <x-ui.media-thumb :media="$firstMedia" class="w-full h-full transition-transform duration-200 group-hover:scale-[1.02]" />
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center text-[#5D6078] dark:text-[#A1A1AA]">
                                <x-ui.icon name="send" class="w-6 h-6 text-[#00865A]/70" />
                            </div>
                        @endif
                        @can('content.create')
                            <div class="absolute top-2.5 left-2.5 z-10 rounded-[6px] bg-white/95 dark:bg-black/85 p-1 transition-opacity"
                                 :class="selectedIds.includes({{ $job->id }}) ? 'opacity-100 ring-1 ring-primary' : 'sm:opacity-0 sm:group-hover:opacity-100 focus-within:opacity-100'">
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $job->id }})"
                                               @change="toggleSelect({{ $job->id }})"
                                               aria-label="Select broadcast {{ $job->id }}" />
                            </div>
                        @endcan
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <div class="flex items-center gap-2 min-w-0">
                                    <x-ui.platform-badge :platform="$job->platform_slug" />
                                    <span class="text-[#C5C8D9]">&middot;</span>
                                    <span class="text-[#5D6078] dark:text-[#A1A1AA] truncate">{{ $job->socialAccount?->account_name ?? 'Channel' }}</span>
                                </div>
                                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums shrink-0">{{ $job->published_at?->copy()->timezone($tz)->format('M j, H:i') }}</span>
                            </div>

                            <h2 class="text-[14.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] line-clamp-1">
                                {{ $job->content?->title ?: 'Broadcast #' . $job->id }}
                            </h2>

                            @if($job->content?->default_caption)
                                <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] line-clamp-2 leading-relaxed">{{ $job->content->default_caption }}</p>
                            @endif

                            @if($latestMetric && ($latestMetric->impressions || $latestMetric->likes || $latestMetric->reach))
                                <div class="pt-1 flex items-center gap-3 text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums">
                                    @if($latestMetric->impressions)<span>{{ number_format($latestMetric->impressions) }} views</span>@endif
                                    @if($latestMetric->likes)<span>{{ number_format($latestMetric->likes) }} likes</span>@endif
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24] flex items-center justify-between gap-2">
                            @if($liveUrl)
                                <a href="{{ $liveUrl }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-soft btn-sm">
                                    <span>View post</span>
                                    <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                                </a>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#00865A] dark:text-emerald-400">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#00865A]"></span>
                                    <span>Delivered</span>
                                </span>
                            @endif

                            @if($job->content)
                                @can('content.create')
                                    <a href="{{ route('content.create', ['duplicate_from' => $job->content->id]) }}" class="btn-base btn-secondary btn-sm">Reuse</a>
                                @endcan
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- ARCHIVE LIST VIEW -->
        <div x-show="view === 'list'" x-cloak class="hub-card overflow-hidden">
            <div class="divide-y divide-[#E5E7F0] dark:divide-[#1E1E24]">
                @foreach($publishedJobs as $job)
                    @php
                        $firstMedia = $job->content?->media?->first();
                        $liveUrl = is_string($job->external_post_url) && (str_starts_with(trim($job->external_post_url), 'https://') || str_starts_with(trim($job->external_post_url), 'http://'))
                            ? trim($job->external_post_url)
                            : null;
                    @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#F9F9FE] dark:hover:bg-[#141418] transition-colors"
                         :class="selectedIds.includes({{ $job->id }}) ? 'bg-primary-soft/40 dark:bg-primary/10' : ''">
                        <div class="flex items-center gap-3.5 min-w-0">
                            @can('content.create')
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $job->id }})"
                                               @change="toggleSelect({{ $job->id }})"
                                               aria-label="Select broadcast {{ $job->id }}"
                                               wrapperClass="shrink-0" />
                            @endcan
                            <div class="w-11 h-11 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] shrink-0 overflow-hidden">
                                @if($firstMedia)
                                    <x-ui.media-thumb :media="$firstMedia" class="w-full h-full" />
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-[#00865A] dark:text-emerald-400"><x-ui.icon name="send" class="w-4 h-4" /></div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <span class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block truncate">{{ $job->content?->title ?: 'Broadcast #' . $job->id }}</span>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                                    <x-ui.platform-badge :platform="$job->platform_slug" />
                                    <span>&middot;</span>
                                    <span>{{ $job->socialAccount?->account_name ?? 'Channel' }}</span>
                                    <span>&middot;</span>
                                    <span class="tabular-nums">{{ $job->published_at?->copy()->timezone($tz)->format('M j, Y · H:i') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 justify-end">
                            @if($liveUrl)
                                <a href="{{ $liveUrl }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-soft btn-sm">Open live</a>
                            @endif
                            @if($job->content && auth()->user()->can('content.create'))
                                <a href="{{ route('content.create', ['duplicate_from' => $job->content->id]) }}" class="btn-base btn-secondary btn-sm">Reuse</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="pt-2">{{ $publishedJobs->links() }}</div>

        @can('content.create')
            <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
                <form action="{{ route('publishing.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="action" value="duplicate">
                    <template x-for="id in selectedIds" :key="'pubb-' + id">
                        <input type="hidden" name="job_ids[]" :value="id">
                    </template>
                    <button type="submit" class="px-3.5 py-1.5 rounded-[7px] bg-primary hover:opacity-90 text-[11.5px] font-medium inline-flex items-center gap-1.5 cursor-pointer">
                        <x-ui.icon name="copy" class="w-3.5 h-3.5" />
                        <span>Duplicate to Drafts</span>
                    </button>
                </form>
            </x-ui.bulk-bar>
        @endcan
    @endif
</div>
@endsection
