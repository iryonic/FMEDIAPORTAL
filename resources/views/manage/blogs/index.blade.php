@extends('layouts.app')

@section('title', 'Blogs')
@section('page_title', 'Blogs')

@section('content')
@php
    $canManage = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);
    $activeStatus = (string) request('status', '');

    $categoryOpts = ['' => 'All categories'];
    foreach ($categories as $cat) {
        $categoryOpts[(string) $cat->id] = $cat->name;
    }

    $sortOpts = [
        'latest' => 'Newest first',
        'popular' => 'Most viewed',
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

    $tabQueryBase = request()->except(['page', 'status']);
    $statusTabs = [
        ['value' => '', 'label' => 'All', 'count' => (int) ($stats['total'] ?? 0)],
        ['value' => 'published', 'label' => 'Published', 'count' => (int) ($stats['published'] ?? 0)],
        ['value' => 'draft', 'label' => 'Drafts', 'count' => (int) ($stats['drafts'] ?? 0)],
    ];
@endphp

<div class="space-y-5 pb-20 lg:pb-8"
     x-data="{
        selectedIds: [],
        pageIds: @js($blogs->getCollection()->pluck('id')->map(fn ($id) => (string) $id)->values()),
        portalOpen: false,
        toggleSelect(id) {
            const key = String(id);
            if (this.selectedIds.includes(key)) this.selectedIds = this.selectedIds.filter(x => x !== key);
            else this.selectedIds.push(key);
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

    <!-- Clean Page Header -->
    <x-ui.page-header title="Blogs"
                      description="Write, edit, and publish articles on your website.">
        <x-slot:actions>
            <a href="{{ route('public.blogs.index') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>View live</span>
            </a>
            @if($canManage)
                <button type="button" @click="portalOpen = true" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="sliders" class="w-4 h-4" />
                    <span>Page settings</span>
                </button>
            @endif
            <a href="{{ route('manage.blogs.create') }}" class="btn-base btn-primary btn-sm">
                <x-ui.icon name="plus" class="w-4 h-4" />
                <span>New article</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Status Filter Tabs (doubles as quick count summary) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="Filter articles by status" class="inline-flex items-center p-1 rounded-[10px] bg-[#F4F5FA] dark:bg-[#12131A] border border-[#E5E7F0] dark:border-[#22242E]">
            @foreach($statusTabs as $tab)
                @php
                    $isActive = $activeStatus === $tab['value'];
                    $tabUrl = route('manage.blogs.index', array_filter(array_merge($tabQueryBase, $tab['value'] !== '' ? ['status' => $tab['value']] : [])));
                @endphp
                <a href="{{ $tabUrl }}"
                   class="inline-flex items-center gap-2 px-3.5 h-8 rounded-[8px] text-[12.5px] transition-colors {{ $isActive ? 'bg-white dark:bg-[#0B0B0D] text-[#1D1E2C] dark:text-[#F5F5F7] font-semibold shadow-xs border border-[#E5E7F0] dark:border-[#262834]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-[#F5F5F7] font-medium border border-transparent' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="text-[11.5px] tabular-nums {{ $isActive ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#686B84] dark:text-[#8E93AA]' }}">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </nav>

        <span class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
            {{ number_format($stats['total_views'] ?? 0) }} total views
        </span>
    </div>

    <!-- Simple Search & Filters -->
    <x-ui.filter-bar action="{{ route('manage.blogs.index') }}"
                     search-placeholder="Search articles..."
                     :clear-url="request()->hasAny(['search', 'status', 'category_id', 'format', 'flag', 'sort']) ? route('manage.blogs.index') : null">
        @if($activeStatus !== '')
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        @endif
        <div class="w-full sm:w-44">
            <x-ui.select name="category_id" :value="request('category_id', '')" :options="$categoryOpts" placeholder="Category" :submit-on-change="true" />
        </div>
        <div class="w-full sm:w-40">
            <x-ui.select name="sort" :value="request('sort', 'latest')" :options="$sortOpts" placeholder="Sort" :submit-on-change="true" />
        </div>
    </x-ui.filter-bar>

    <!-- Scannable Articles List -->
    @if($blogs->isEmpty())
        <x-ui.empty-state icon="newspaper"
                          title="{{ request()->hasAny(['search', 'status', 'category_id']) ? 'No articles found' : 'No articles yet' }}"
                          description="{{ request()->hasAny(['search', 'status', 'category_id']) ? 'Try a different search term or clear your filters.' : 'Create your first article to publish it on your website.' }}">
            <x-slot:action>
                <a href="{{ route('manage.blogs.create') }}" class="btn-base btn-primary btn-sm">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    <span>New Blog</span>
                </a>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="hub-card overflow-visible">
            @if($canManage)
                <div class="px-4 sm:px-5 py-2.5 border-b border-[#E5E7F0] dark:border-[#22242E] flex items-center justify-between gap-3 bg-[#F9FAFD] dark:bg-[#12131A] rounded-t-[12px]">
                    <x-ui.checkbox ::checked="isAllSelected()"
                                   ::indeterminate.prop="isIndeterminate()"
                                   @change="toggleSelectAllPage()"
                                   label="Select all on page" />
                    <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
                        {{ $blogs->firstItem() }}–{{ $blogs->lastItem() }} of {{ $blogs->total() }}
                    </span>
                </div>
            @endif

            <div class="divide-y divide-[#E5E7F0] dark:divide-[#22242E]">
                @foreach($blogs as $post)
                    <article class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 transition-colors hover:bg-[#FAFBFD] dark:hover:bg-[#111218]"
                             :class="selectedIds.includes('{{ $post->id }}') ? 'bg-primary-soft/35 dark:bg-primary/10' : ''"
                             x-data="{ menuOpen: false }">

                        <div class="flex items-start sm:items-center gap-3 sm:gap-4 min-w-0 flex-1">
                            @if($canManage)
                                <div class="pt-1 sm:pt-0 shrink-0">
                                    <x-ui.checkbox ::checked="selectedIds.includes('{{ $post->id }}')"
                                                   @change="toggleSelect('{{ $post->id }}')"
                                                   aria-label="Select {{ $post->title }}" />
                                </div>
                            @endif

                            <!-- Clean Compact Thumbnail -->
                            <a href="{{ route('manage.blogs.edit', $post) }}"
                               class="w-20 h-14 sm:w-28 sm:h-16 rounded-[8px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#262834] overflow-hidden shrink-0 flex items-center justify-center">
                                @if($post->resolved_cover_url)
                                    <img src="{{ $post->resolved_cover_url }}"
                                         alt="{{ $post->title }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span style="display: none;" class="w-full h-full items-center justify-center text-[#686B84] dark:text-[#8E93AA]">
                                        <x-ui.icon name="file-text" class="w-5 h-5" />
                                    </span>
                                @else
                                    <x-ui.icon name="file-text" class="w-5 h-5 text-[#686B84] dark:text-[#8E93AA]" />
                                @endif
                            </a>

                            <!-- Title + One Calm Metadata Line -->
                            <div class="min-w-0 flex-1 space-y-1">
                                <a href="{{ route('manage.blogs.edit', $post) }}"
                                   class="text-[14.5px] sm:text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors line-clamp-1">
                                    {{ $post->title }}
                                </a>

                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-[#5D6078] dark:text-[#A1A1AA]">
                                    <span>{{ $post->category?->name ?? 'General' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ $post->author?->name ?? 'Desk' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ ($post->published_at ?? $post->updated_at)->format('M j, Y') }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="tabular-nums">{{ number_format($post->views_count) }} views</span>
                                    @if($post->is_featured)
                                        <span class="inline-flex items-center gap-1 text-primary-ink dark:text-primary-dark-text font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>Featured
                                        </span>
                                    @endif
                                    @if($post->is_breaking)
                                        <span class="inline-flex items-center gap-1 text-[#D92D20] dark:text-rose-400 font-medium">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#D92D20]"></span>Breaking
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Right: Status + One Clear Edit Button + Overflow Menu -->
                        <div class="flex items-center justify-between sm:justify-end gap-2 sm:gap-2.5 pl-0 sm:pl-2 shrink-0">
                            <x-ui.status-badge :status="$post->status" />

                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('manage.blogs.edit', $post) }}" class="btn-base btn-secondary btn-sm min-h-[34px]">
                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </a>

                                <div class="relative">
                                    <button type="button"
                                            @click="menuOpen = !menuOpen"
                                            :aria-expanded="menuOpen.toString()"
                                            class="btn-icon !w-[34px] !h-[34px]"
                                            aria-label="More actions for {{ $post->title }}"
                                            title="More actions">
                                        <x-ui.icon name="more-horizontal" class="w-4 h-4" />
                                    </button>

                                    <div x-show="menuOpen"
                                         x-cloak
                                         @click.outside="menuOpen = false"
                                         @keydown.escape.window="menuOpen = false"
                                         x-transition:enter="transition ease-out duration-120"
                                         x-transition:enter-start="opacity-0 translate-y-1"
                                         x-transition:enter-end="opacity-100 translate-y-0"
                                         class="absolute right-0 top-[calc(100%+4px)] w-48 rounded-[10px] bg-white dark:bg-[#0E0F15] border border-[#E5E7F0] dark:border-[#262834] p-1.5 z-30"
                                         style="box-shadow: var(--shadow-dialog);">
                                        <a href="{{ route('manage.blogs.preview', $post) }}" target="_blank" rel="noopener noreferrer"
                                           class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FA] dark:hover:bg-[#171923]">
                                            <x-ui.icon name="eye" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA]" />
                                            <span>Preview article</span>
                                        </a>

                                        @if($canManage)
                                            <form action="{{ route('manage.blogs.quick', $post) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="field" value="status">
                                                <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FA] dark:hover:bg-[#171923] text-left cursor-pointer">
                                                    <x-ui.icon name="check-circle" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA]" />
                                                    <span>{{ $post->status === 'published' ? 'Move to draft' : 'Publish now' }}</span>
                                                </button>
                                            </form>

                                            <form action="{{ route('manage.blogs.quick', $post) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="field" value="is_featured">
                                                <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FA] dark:hover:bg-[#171923] text-left cursor-pointer">
                                                    <x-ui.icon name="sparkles" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA]" />
                                                    <span>{{ $post->is_featured ? 'Remove featured' : 'Mark featured' }}</span>
                                                </button>
                                            </form>

                                            <form action="{{ route('manage.blogs.quick', $post) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="field" value="is_breaking">
                                                <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FA] dark:hover:bg-[#171923] text-left cursor-pointer">
                                                    <x-ui.icon name="zap" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA]" />
                                                    <span>{{ $post->is_breaking ? 'Remove breaking' : 'Mark breaking' }}</span>
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('manage.blogs.duplicate', $post) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FA] dark:hover:bg-[#171923] text-left cursor-pointer">
                                                <x-ui.icon name="copy" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA]" />
                                                <span>Duplicate as draft</span>
                                            </button>
                                        </form>

                                        @if($canManage)
                                            <div class="my-1 border-t border-[#E5E7F0] dark:border-[#262834]"></div>
                                            <form action="{{ route('manage.blogs.destroy', $post) }}" method="POST"
                                                  data-confirm="Delete '{{ $post->title }}'? This cannot be undone."
                                                  data-confirm-title="Delete article">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-[#D92D20] dark:text-rose-400 hover:bg-[#FFF0F3] dark:hover:bg-[#31121A] text-left cursor-pointer">
                                                    <x-ui.icon name="trash-2" class="w-4 h-4" />
                                                    <span>Delete</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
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
                <button type="submit" name="action" value="draft" class="px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-[11.5px] font-medium">Move to draft</button>
                <button type="submit" name="action" value="feature" class="px-3 py-1.5 rounded-full bg-primary hover:opacity-90 text-[11.5px] font-medium">Feature</button>
                <button type="submit" name="action" value="delete" class="px-3 py-1.5 rounded-full bg-[#D92D20] hover:opacity-90 text-[11.5px] font-medium">Delete</button>
            </form>
        </x-ui.bulk-bar>
    @endif

    <!-- Public /blogs Page Settings Drawer -->
    @if($canManage)
    <x-ui.drawer show="portalOpen" title="Blog page settings" subtitle="Customize how your public /blogs page looks to visitors.">
        <form action="{{ route('manage.blogs.settings') }}" method="POST" class="space-y-4" data-single-submit>
            @csrf

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Small label above heading</label>
                <input type="text" name="blog_hero_kicker" value="{{ old('blog_hero_kicker', $site['blog_hero_kicker'] ?? 'FM MEDIA JOURNAL') }}" class="form-input" required>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Main title</label>
                    <input type="text" name="site_journal_title_main" value="{{ old('site_journal_title_main', $site['site_journal_title_main']) }}" class="form-input" required>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Highlighted word</label>
                    <input type="text" name="site_journal_title_accent" value="{{ old('site_journal_title_accent', $site['site_journal_title_accent']) }}" class="form-input" required>
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Intro sentence</label>
                <textarea name="blog_hero_subtitle" rows="2" class="form-input !h-auto py-2.5" required>{{ old('blog_hero_subtitle', $site['blog_hero_subtitle'] ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Page layout</label>
                    <x-ui.select name="blog_layout_mode" :value="old('blog_layout_mode', $site['blog_layout_mode'] ?? 'editorial_grid')" :options="$layoutOpts" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Articles per page</label>
                    <x-ui.select name="blog_posts_per_page" :value="(string) old('blog_posts_per_page', $site['blog_posts_per_page'] ?? '9')" :options="$perPageOpts" />
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Accent color (optional)</label>
                <input type="text" name="blog_accent_color" value="{{ old('blog_accent_color', $site['blog_accent_color'] ?? '') }}" class="form-input font-mono" placeholder="#673DE6 or leave blank">
            </div>

            <div class="space-y-2 pt-2 border-t border-[#E5E7F0] dark:border-[#26262C]">
                @foreach([
                    'blog_show_featured_banner' => 'Featured top banner',
                    'blog_show_breaking_ticker' => 'Breaking news ticker',
                    'blog_show_trending_strip' => 'Trending articles strip',
                    'blog_show_reading_progress' => 'Reading progress bar',
                    'blog_show_author_avatars' => 'Show author photos',
                ] as $toggleKey => $toggleLabel)
                    <label class="p-3 rounded-[10px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] flex items-center justify-between gap-3 cursor-pointer">
                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">{{ $toggleLabel }}</span>
                        <span class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="{{ $toggleKey }}" value="1" {{ old($toggleKey, $site[$toggleKey] ?? '1') ? 'checked' : '' }} class="peer sr-only">
                            <span class="w-9 h-5 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-base btn-primary btn-md w-full">Save settings</button>
            </div>
        </form>
    </x-ui.drawer>
    @endif
</div>
@endsection
