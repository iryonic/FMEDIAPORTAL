@extends('layouts.app')

@section('title', 'Blogs & Editorial Desk')
@section('page_title', 'Editorial Desk')

@section('content')
@php
    $canManage = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);
    $leadPost = ($blogs->currentPage() === 1 && !request()->hasAny(['search', 'status', 'category_id', 'format', 'flag']))
        ? ($blogs->firstWhere('is_featured', true) ?? $blogs->first())
        : null;

    $statusOpts = [
        '' => 'All statuses',
        'published' => 'Published',
        'draft' => 'Drafts',
    ];

    $categoryOpts = ['' => 'All categories'];
    foreach ($categories as $cat) {
        $categoryOpts[(string) $cat->id] = $cat->name;
    }

    $formatOpts = ['' => 'All formats'];
    foreach ($formats as $fmt) {
        $formatOpts[$fmt] = $fmt;
    }

    $sortOpts = [
        'latest' => 'Newest first',
        'popular' => 'Most read',
        'oldest' => 'Oldest first',
    ];

    $layoutOpts = [
        'editorial_grid' => 'Editorial Grid',
        'magazine_split' => 'Magazine Split',
        'compact_feed' => 'Compact News Feed',
    ];

    $perPageOpts = [
        '6' => '6 per page',
        '9' => '9 per page',
        '12' => '12 per page',
        '15' => '15 per page',
    ];
@endphp

<div class="space-y-6 pb-20 lg:pb-6"
     x-data="{
        selectedIds: [],
        pageIds: @js($blogs->getCollection()->pluck('id')->map(fn ($id) => (string) $id)->values()),
        portalOpen: false,
        toggleSelect(id) {
            const key = String(id);
            if (this.selectedIds.includes(key)) this.selectedIds = this.selectedIds.filter(x => x !== key);
            else this.selectedIds.push(key);
        },
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.pageIds] : [];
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

    <x-ui.page-header title="Editorial desk"
                      description="Manage long-form journalism, modular sections, SEO snippets, and portal layout.">
        <x-slot:actions>
            <a href="{{ route('public.blogs.index') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>Live /blogs</span>
            </a>
            @if($canManage)
                <button type="button" @click="portalOpen = true" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="sliders" class="w-4 h-4" />
                    <span>Portal settings</span>
                </button>
            @endif
            <a href="{{ route('manage.blogs.create') }}" class="btn-base btn-primary btn-sm">
                <x-ui.icon name="pen-square" class="w-4 h-4" />
                <span>Write article</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Quiet Inline Editorial Counts -->
    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-[12.5px] text-[#5D6078] dark:text-[#A1A1AA] px-0.5 tabular-nums">
        <span><span class="font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">{{ $stats['total'] }}</span> stories</span>
        <span><span class="font-semibold text-[#00865A] dark:text-emerald-400">{{ $stats['published'] }}</span> published</span>
        <span><span class="font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">{{ $stats['drafts'] }}</span> drafts</span>
        <span><span class="font-semibold text-primary dark:text-primary-dark-text">{{ $stats['featured'] }}</span> featured</span>
        @if(($stats['breaking'] ?? 0) > 0)
            <span><span class="font-semibold text-[#D92D20] dark:text-rose-400">{{ $stats['breaking'] }}</span> breaking</span>
        @endif
        <span><span class="font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">{{ number_format($stats['total_views']) }}</span> reader views</span>
    </div>

    <!-- Lead Article Spotlight -->
    @if($leadPost)
        <div class="hub-card overflow-hidden grid grid-cols-1 lg:grid-cols-12 border-primary-border dark:border-[#2C2C32] bg-[#F9F9FE] dark:bg-[#121216]">
            <div class="lg:col-span-5 aspect-video lg:aspect-auto min-h-[210px] bg-[#1D1E2C] relative overflow-hidden">
                @if($leadPost->resolved_cover_url)
                    <img src="{{ $leadPost->resolved_cover_url }}"
                         alt="{{ $leadPost->title }}"
                         class="w-full h-full object-cover"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display: none;" class="w-full h-full items-center justify-center bg-gradient-to-br from-primary/85 to-[#1D1E2C] text-white">
                        <x-ui.icon name="newspaper" class="w-10 h-10 opacity-80" />
                    </div>
                @else
                    <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-primary/85 to-[#1D1E2C] text-white">
                        <x-ui.icon name="newspaper" class="w-10 h-10 opacity-80" />
                    </div>
                @endif
                <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                    <span class="px-2.5 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[11px] font-medium">
                        {{ $leadPost->is_featured ? 'Lead featured story' : 'Latest dispatch' }}
                    </span>
                    @if($leadPost->is_breaking)
                        <span class="px-2.5 py-0.5 rounded-full bg-[#D92D20] text-white text-[11px] font-medium">Breaking</span>
                    @endif
                </div>
            </div>
            <div class="lg:col-span-7 p-5 sm:p-6 flex flex-col justify-between gap-4 bg-white dark:bg-[#0B0B0D]">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-[12px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">
                        <x-ui.status-badge :status="$leadPost->status" />
                        <span>{{ $leadPost->format_label ?? 'Feature Article' }}</span>
                        @if($leadPost->category) <span>· {{ $leadPost->category->name }}</span> @endif
                        <span>· {{ number_format($leadPost->views_count) }} views</span>
                    </div>
                    <h2 class="text-[19px] sm:text-[21px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] leading-snug">{{ $leadPost->title }}</h2>
                    @if($leadPost->excerpt)
                        <p class="text-[13px] font-medium text-[#5D6078] dark:text-[#B0B0BA] line-clamp-2 leading-relaxed">{{ $leadPost->excerpt }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#B0B0BA]">
                        By {{ $leadPost->author?->name ?? 'Desk' }} · {{ ($leadPost->published_at ?? $leadPost->updated_at)->diffForHumans() }}
                    </span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('manage.blogs.preview', $leadPost) }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                            <x-ui.icon name="eye" class="w-3.5 h-3.5" />
                            <span>Preview</span>
                        </a>
                        <a href="{{ route('manage.blogs.edit', $leadPost) }}" class="btn-base btn-primary btn-sm">
                            <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                            <span>Edit in Studio</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Filters Bar -->
    <x-ui.filter-bar action="{{ route('manage.blogs.index') }}"
                     search-placeholder="Search headlines, excerpts, tags, or cities..."
                     :clear-url="request()->hasAny(['search', 'status', 'category_id', 'format', 'flag', 'sort']) ? route('manage.blogs.index') : null">
        <div class="w-full sm:w-36">
            <x-ui.select name="status" :value="request('status', '')" :options="$statusOpts" placeholder="Status" :submit-on-change="true" />
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="category_id" :value="request('category_id', '')" :options="$categoryOpts" placeholder="Category" :submit-on-change="true" />
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="format" :value="request('format', '')" :options="$formatOpts" placeholder="Format" :submit-on-change="true" />
        </div>
        <div class="w-full sm:w-36">
            <x-ui.select name="sort" :value="request('sort', 'latest')" :options="$sortOpts" placeholder="Sort" :submit-on-change="true" />
        </div>
    </x-ui.filter-bar>

    <!-- Articles Grid -->
    @if($blogs->isEmpty())
        <x-ui.empty-state icon="newspaper" title="No articles match this query" description="Start a fresh dispatch or clear your filters to inspect all stories.">
            <x-slot:action>
                <a href="{{ route('manage.blogs.create') }}" class="btn-base btn-primary btn-sm">Write new article</a>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        @if($canManage)
            <div class="flex items-center justify-between gap-3">
                <x-ui.checkbox ::checked="isAllSelected()"
                               ::indeterminate.prop="isIndeterminate()"
                               @change="toggleSelectAllPage()"
                               label="Select all on page" />
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#B0B0BA]">Showing {{ $blogs->firstItem() }}–{{ $blogs->lastItem() }} of {{ $blogs->total() }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($blogs as $post)
                <article class="hub-card overflow-hidden flex flex-col justify-between transition-all"
                         :class="selectedIds.includes('{{ $post->id }}') ? 'ring-2 ring-primary border-primary' : ''">
                    <div>
                        <div class="aspect-video bg-primary-soft dark:bg-[#141418] relative overflow-hidden">
                            @if($post->resolved_cover_url)
                                <img src="{{ $post->resolved_cover_url }}"
                                     alt="{{ $post->title }}"
                                     class="w-full h-full object-cover"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div style="display: none;" class="w-full h-full items-center justify-center text-[#5D6078] dark:text-[#B0B0BA]">
                                    <x-ui.icon name="file-text" class="w-9 h-9" />
                                </div>
                            @else
                                <div class="w-full h-full flex items-center justify-center text-[#5D6078] dark:text-[#B0B0BA]">
                                    <x-ui.icon name="file-text" class="w-9 h-9" />
                                </div>
                            @endif

                            @if($canManage)
                                <div class="absolute top-2.5 left-2.5 z-10 rounded-[8px] bg-white/95 dark:bg-black/80 p-1 shadow-xs">
                                    <x-ui.checkbox ::checked="selectedIds.includes('{{ $post->id }}')"
                                                   @change="toggleSelect('{{ $post->id }}')"
                                                   aria-label="Select {{ $post->title }}" />
                                </div>
                            @endif

                            <div class="absolute top-2.5 right-2.5 flex flex-wrap gap-1.5 justify-end">
                                @if($post->is_breaking)
                                    <span class="px-2 py-0.5 rounded-full bg-[#D92D20] text-white text-[10.5px] font-medium">Breaking</span>
                                @endif
                                @if($post->is_featured)
                                    <span class="px-2 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[10.5px] font-medium">Featured</span>
                                @endif
                                <x-ui.status-badge :status="$post->status" />
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 space-y-2">
                            <div class="flex items-center justify-between gap-2 text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">
                                <span class="text-primary dark:text-primary-dark-text truncate">{{ $post->format_label ?? 'Feature Article' }}</span>
                                <span class="tabular-nums shrink-0">{{ $post->read_time_minutes ?? 1 }} min · {{ number_format($post->views_count) }} views</span>
                            </div>

                            <h3 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] leading-snug line-clamp-2">{{ $post->title }}</h3>
                            @if($post->subtitle || $post->excerpt)
                                <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] line-clamp-2">{{ $post->subtitle ?: $post->excerpt }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-3 border-t border-[#E5E7F0] dark:border-[#26262C] bg-[#F9F9FE] dark:bg-[#121216] space-y-2.5">
                        @if($canManage)
                            <div class="flex flex-wrap items-center gap-1.5">
                                <form action="{{ route('manage.blogs.quick', $post) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="field" value="status">
                                    <button type="submit" class="px-2.5 py-1 min-h-[34px] sm:min-h-[26px] rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] text-[11px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] hover:border-primary">
                                        {{ $post->status === 'published' ? 'Move to Draft' : 'Publish live' }}
                                    </button>
                                </form>
                                <form action="{{ route('manage.blogs.quick', $post) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="field" value="is_featured">
                                    <button type="submit" class="px-2.5 py-1 min-h-[34px] sm:min-h-[26px] rounded-[7px] border text-[11px] font-medium transition-colors {{ $post->is_featured ? 'bg-primary-soft dark:bg-primary-soft border-primary-border dark:border-[#2C2C32] text-primary dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#B0B0BA]' }}">
                                        {{ $post->is_featured ? '★ Featured' : 'Feature' }}
                                    </button>
                                </form>
                                <form action="{{ route('manage.blogs.quick', $post) }}" method="POST">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="field" value="is_breaking">
                                    <button type="submit" class="px-2.5 py-1 min-h-[34px] sm:min-h-[26px] rounded-[7px] border text-[11px] font-medium transition-colors {{ $post->is_breaking ? 'bg-[#FFF0F3] dark:bg-[#31121A] border-[#D92D20]/30 dark:border-[#FB7185]/35 text-[#D92D20] dark:text-[#FB7185]' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#B0B0BA]' }}">
                                        Breaking
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-[#E5E7F0]/80 dark:border-[#26262C]/80">
                            <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#B0B0BA] truncate">{{ $post->author?->name ?? 'Desk' }}</span>
                            <div class="flex items-center gap-1">
                                <a href="{{ route('manage.blogs.preview', $post) }}" target="_blank" rel="noopener noreferrer" class="btn-icon" aria-label="Preview article" title="Preview">
                                    <x-ui.icon name="eye" class="w-4 h-4" />
                                </a>
                                <form action="{{ route('manage.blogs.duplicate', $post) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-icon" aria-label="Duplicate article" title="Duplicate as draft">
                                        <x-ui.icon name="copy" class="w-4 h-4" />
                                    </button>
                                </form>
                                <a href="{{ route('manage.blogs.edit', $post) }}" class="btn-base btn-secondary btn-sm min-h-[36px] sm:min-h-[30px]">
                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </a>
                                @if($canManage)
                                    <form action="{{ route('manage.blogs.destroy', $post) }}" method="POST"
                                          data-confirm="Move article '{{ $post->title }}' to archive?"
                                          data-confirm-title="Delete blog article">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-icon hover:text-[#D92D20] dark:hover:text-[#FB7185] hover:bg-[#FFF0F3] dark:hover:bg-[#31121A]" aria-label="Delete article">
                                            <x-ui.icon name="trash-2" class="w-4 h-4" />
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if($blogs->hasPages())
            <div class="pt-1">{{ $blogs->links() }}</div>
        @endif
    @endif

    <!-- Floating Bulk Action Bar -->
    @if($canManage)
        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <form action="{{ route('manage.blogs.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="blog_ids[]" :value="id">
                </template>
                <button type="submit" name="action" value="publish" class="px-3 py-1.5 rounded-full bg-[#00865A] hover:opacity-90 text-[11.5px] font-medium">Publish</button>
                <button type="submit" name="action" value="draft" class="px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-[11.5px] font-medium">Draft</button>
                <button type="submit" name="action" value="feature" class="px-3 py-1.5 rounded-full bg-primary hover:opacity-90 text-[11.5px] font-medium">Feature</button>
                <button type="submit" name="action" value="delete" class="px-3 py-1.5 rounded-full bg-[#D92D20] hover:opacity-90 text-[11.5px] font-medium">Delete</button>
            </form>
        </x-ui.bulk-bar>
    @endif

    <!-- Public /blogs Portal Customizer Drawer -->
    @if($canManage)
    <x-ui.drawer show="portalOpen" title="Customize public /blogs portal" subtitle="Control public masthead copy, grid mode, accent color, and reader widgets.">
        <form action="{{ route('manage.blogs.settings') }}" method="POST" class="space-y-4" data-single-submit>
            @csrf

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Portal hero kicker</label>
                <input type="text" name="blog_hero_kicker" value="{{ old('blog_hero_kicker', $site['blog_hero_kicker'] ?? 'FM MEDIA JOURNAL') }}" class="form-input uppercase" required>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Heading word 1</label>
                    <input type="text" name="site_journal_title_main" value="{{ old('site_journal_title_main', $site['site_journal_title_main']) }}" class="form-input uppercase" required>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Accent word</label>
                    <input type="text" name="site_journal_title_accent" value="{{ old('site_journal_title_accent', $site['site_journal_title_accent']) }}" class="form-input uppercase" required>
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Masthead intro summary</label>
                <textarea name="blog_hero_subtitle" rows="2" class="form-input !h-auto py-2.5" required>{{ old('blog_hero_subtitle', $site['blog_hero_subtitle'] ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Layout mode</label>
                    <x-ui.select name="blog_layout_mode" :value="old('blog_layout_mode', $site['blog_layout_mode'] ?? 'editorial_grid')" :options="$layoutOpts" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Stories per page</label>
                    <x-ui.select name="blog_posts_per_page" :value="(string) old('blog_posts_per_page', $site['blog_posts_per_page'] ?? '9')" :options="$perPageOpts" />
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Optional portal accent hex</label>
                <input type="text" name="blog_accent_color" value="{{ old('blog_accent_color', $site['blog_accent_color'] ?? '') }}" class="form-input font-mono" placeholder="#673DE6 or leave blank">
            </div>

            <div class="space-y-2 pt-2 border-t border-[#E5E7F0] dark:border-[#26262C]">
                @foreach([
                    'blog_show_featured_banner' => 'Featured lead banner',
                    'blog_show_breaking_ticker' => 'Breaking news ticker',
                    'blog_show_trending_strip' => 'Trending stories strip',
                    'blog_show_reading_progress' => 'Reader progress indicator',
                    'blog_show_author_avatars' => 'Display author avatars',
                ] as $toggleKey => $toggleLabel)
                    <label class="p-3 rounded-[11px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] flex items-center justify-between gap-3 cursor-pointer">
                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">{{ $toggleLabel }}</span>
                        <span class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="{{ $toggleKey }}" value="1" {{ old($toggleKey, $site[$toggleKey] ?? '1') ? 'checked' : '' }} class="peer sr-only">
                            <span class="w-9 h-5 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-base btn-primary btn-md w-full">Save portal settings</button>
            </div>
        </form>
    </x-ui.drawer>
    @endif
</div>
@endsection
