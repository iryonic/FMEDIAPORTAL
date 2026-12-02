@extends('layouts.app')

@section('title', 'Blogs Management')
@section('page_title', 'Editorial Blogs')

@section('content')
@php
    $canManagePortal = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);
    $autoApproveActive = \App\Models\SystemSetting::isAutoApproveEnabled();
    $canPublish = $canManagePortal || $autoApproveActive;
    $blogIdsOnPage = $blogs->pluck('id')->values()->all();
@endphp
<div x-data="{
        settingsModal: false,
        selectedIds: [],
        allIds: @js($blogIdsOnPage),
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.allIds] : [];
        },
        toggleId(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        }
    }" class="space-y-6">

    <x-ui.page-header
        title="Journal & /blogs management"
        description="Write rich multimedia stories, manage news dispatches, customize /blogs layouts, and monitor readership">
        <x-slot:actions>
            @if($canManagePortal)
            <button type="button" @click="settingsModal = true" class="btn-base btn-secondary btn-mobile-touch">
                <i data-lucide="sliders" class="w-4 h-4"></i>
                <span>/blogs Customization</span>
            </button>
            @endif
            <a href="{{ route('public.blogs.index') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-mobile-touch">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span>Open /blogs</span>
            </a>
            <a href="{{ route('manage.blogs.create') }}" class="btn-base btn-primary btn-mobile-touch">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Write rich article</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Editorial KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="hub-card p-4">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[#71717A]">Total Articles</span>
            <p class="text-[22px] font-bold text-[#111114] tabular-nums mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="hub-card p-4">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[#15803D]">Published Live</span>
            <p class="text-[22px] font-bold text-[#111114] tabular-nums mt-1">{{ $stats['published'] }}</p>
        </div>
        <div class="hub-card p-4">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[#B45309]">Drafts</span>
            <p class="text-[22px] font-bold text-[#111114] tabular-nums mt-1">{{ $stats['drafts'] }}</p>
        </div>
        <div class="hub-card p-4">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[#71717A]">Featured</span>
            <p class="text-[22px] font-bold text-[#111114] tabular-nums mt-1">{{ $stats['featured'] }}</p>
        </div>
        <div class="hub-card p-4">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[#DC2626]">Breaking News</span>
            <p class="text-[22px] font-bold text-[#111114] tabular-nums mt-1">{{ $stats['breaking'] }}</p>
        </div>
        <div class="hub-card p-4 bg-[#111114] text-white">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[#FFD426]">Total Reads</span>
            <p class="text-[22px] font-bold text-white tabular-nums mt-1">{{ number_format($stats['total_views']) }}</p>
        </div>
    </div>

    <!-- Advanced Filter Bar -->
    <form action="{{ route('manage.blogs.index') }}" method="GET" class="hub-card p-3.5 sm:p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-center">
        <div class="relative lg:col-span-2">
            <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search headline, city, tag..." class="form-input pl-9">
        </div>
        <select name="format" onchange="this.form.submit()" class="form-input">
            <option value="">All formats</option>
            @foreach($formats as $fmt)
                <option value="{{ $fmt }}" {{ request('format') === $fmt ? 'selected' : '' }}>{{ $fmt }}</option>
            @endforeach
        </select>
        <select name="category_id" onchange="this.form.submit()" class="form-input">
            <option value="">All topics</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="form-input">
            <option value="">All statuses</option>
            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
        </select>
        <select name="sort" onchange="this.form.submit()" class="form-input">
            <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Newest first</option>
            <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Most read</option>
            <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>Oldest first</option>
        </select>
    </form>

    @if($canManagePortal && $blogs->isNotEmpty())
    <div x-show="selectedIds.length > 0" x-cloak class="hub-card p-3.5 bg-[#111114] text-white flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 text-[13px]">
            <input type="checkbox" :checked="selectedIds.length === allIds.length" @change="toggleAll($event.target.checked)" class="w-4 h-4 accent-[#FFD426]">
            <span><strong x-text="selectedIds.length"></strong> article(s) selected</span>
        </div>
        <form action="{{ route('manage.blogs.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2">
            @csrf
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="blog_ids[]" :value="id">
            </template>
            <button type="submit" name="action" value="publish" class="btn-base btn-primary btn-sm">Publish</button>
            <button type="submit" name="action" value="draft" class="btn-base btn-secondary btn-sm">Move to Draft</button>
            <button type="submit" name="action" value="feature" class="btn-base btn-secondary btn-sm">Feature</button>
            <button type="submit" name="action" value="delete" onclick="return confirm('Delete selected articles?')" class="btn-base btn-danger btn-sm">Delete</button>
        </form>
    </div>
    @endif

    @if($blogs->isEmpty())
        <x-ui.empty-state
            icon="book-open"
            title="No blog articles matched"
            description="Write a rich multimedia article with inline photos, videos, and custom layout presets."
            :actionHref="route('manage.blogs.create')"
            actionLabel="Write rich article" />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($blogs as $blog)
            <div class="hub-card hub-card-hover overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="relative aspect-[16/10] bg-[#18181B] border-b border-[#E4E4E7] overflow-hidden">
                        @if($blog->resolved_cover_url)
                            <img src="{{ $blog->resolved_cover_url }}" alt="{{ $blog->title }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-white/30 text-[12px] uppercase tracking-wider font-semibold">
                                {{ $blog->format_label ?: 'Article' }}
                            </div>
                        @endif

                        @if($canManagePortal)
                        <label class="absolute top-2.5 left-2.5 inline-flex items-center justify-center w-7 h-7 rounded-[7px] bg-white/95 border border-[#E4E4E7] cursor-pointer shadow-xs">
                            <input type="checkbox" :checked="selectedIds.includes({{ $blog->id }})" @change="toggleId({{ $blog->id }})" class="w-4 h-4 accent-[#111114]">
                        </label>
                        @endif

                        <div class="absolute top-2.5 right-2.5 flex items-center gap-1.5">
                            @if($blog->is_breaking)
                                <span class="px-2 py-0.5 rounded-[6px] bg-[#DC2626] text-white text-[10px] font-bold uppercase tracking-wide">Breaking</span>
                            @endif
                            @if($blog->resolved_video_url)
                                <span class="px-2 py-0.5 rounded-[6px] bg-[#111114]/90 text-[#FFD426] text-[10px] font-semibold uppercase">Video</span>
                            @endif
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5">
                                <x-ui.status-badge :status="$blog->status" />
                                <span class="px-2 py-0.5 rounded-[6px] bg-[#F4F4F5] text-[#52525B] text-[11px] font-medium">{{ $blog->format_label ?? 'Feature Article' }}</span>
                            </div>
                            <span class="text-[12px] text-[#71717A] font-mono tabular-nums">{{ $blog->read_time_minutes }}m &bull; {{ number_format($blog->views_count ?? 0) }} reads</span>
                        </div>

                        <h3 class="text-[16px] font-semibold text-[#111114] line-clamp-2 leading-snug">{{ $blog->title }}</h3>
                        <p class="text-[13px] text-[#52525B] line-clamp-2">{{ $blog->excerpt }}</p>

                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-[#71717A] pt-1">
                            <span>By <strong class="text-[#111114]">{{ $blog->author?->name ?? 'Editorial Desk' }}</strong></span>
                            @if($blog->location_tag)
                                <span>&bull; {{ $blog->location_tag }}</span>
                            @endif
                            <span>&bull; Layout: {{ ucfirst($blog->layout_style ?? 'standard') }}</span>
                        </div>
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-3 bg-[#F4F4F5] border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    <span class="text-[12px] text-[#71717A] truncate">{{ $blog->category->name ?? 'Editorial' }}@if($blog->is_featured) &bull; Featured @endif</span>
                    <div class="flex items-center gap-1 shrink-0">
                        <a href="{{ $blog->status === 'published' ? route('public.blogs.show', $blog->slug) : route('manage.blogs.preview', $blog) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn-icon !w-8 !h-8"
                           title="{{ $blog->status === 'published' ? 'Open live article' : 'Preview draft' }}"
                           aria-label="Preview or view article">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>

                        @if($canManagePortal)
                        <form action="{{ route('manage.blogs.quick', $blog) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="field" value="status">
                            <button type="submit" class="btn-icon !w-8 !h-8" title="{{ $blog->status === 'published' ? 'Move to Draft' : 'Publish Live' }}" aria-label="Toggle status">
                                <i data-lucide="{{ $blog->status === 'published' ? 'archive' : 'send' }}" class="w-4 h-4"></i>
                            </button>
                        </form>
                        <form action="{{ route('manage.blogs.quick', $blog) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="field" value="is_featured">
                            <button type="submit" class="btn-icon !w-8 !h-8 {{ $blog->is_featured ? '!text-[#B45309] !bg-[#FEF9C3]' : '' }}" title="Toggle featured" aria-label="Toggle featured">
                                <i data-lucide="star" class="w-4 h-4"></i>
                            </button>
                        </form>
                        @endif

                        @if($canManagePortal || $blog->user_id === auth()->id())
                        <form action="{{ route('manage.blogs.duplicate', $blog) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-icon !w-8 !h-8" title="Duplicate as draft" aria-label="Duplicate article">
                                <i data-lucide="copy" class="w-4 h-4"></i>
                            </button>
                        </form>
                        <a href="{{ route('manage.blogs.edit', $blog) }}" class="btn-icon !w-8 !h-8" title="Edit article" aria-label="Edit article">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </a>
                        @endif

                        @if($canManagePortal)
                        <form action="{{ route('manage.blogs.destroy', $blog) }}" method="POST"
                              data-confirm="Delete article '{{ $blog->title }}'?"
                              data-confirm-title="Delete article">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete article">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div>{{ $blogs->links() }}</div>
    @endif

    @if($canManagePortal)
    <!-- GLOBAL /blogs PORTAL CUSTOMIZATION MODAL -->
    <x-ui.modal show="settingsModal" title="Public /blogs portal customization" description="Configure layout presets, header copy, accent colors, and reader features for /blogs" size="lg">
        <form id="blog-settings-form" action="{{ route('manage.blogs.settings') }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Journal title line 1</label>
                    <input type="text" name="site_journal_title_main" value="{{ $site['site_journal_title_main'] }}" required class="form-input">
                </div>
                <div>
                    <label class="form-label">Journal italic accent</label>
                    <input type="text" name="site_journal_title_accent" value="{{ $site['site_journal_title_accent'] }}" required class="form-input">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Top kicker badge</label>
                    <input type="text" name="blog_hero_kicker" value="{{ $site['blog_hero_kicker'] }}" required class="form-input">
                </div>
                <div>
                    <label class="form-label">/blogs highlight accent color (optional hex)</label>
                    <input type="text" name="blog_accent_color" value="{{ $site['blog_accent_color'] }}" placeholder="#F5F500 or leave empty for default" class="form-input font-mono">
                </div>
            </div>

            <div>
                <label class="form-label">Journal intro subtitle</label>
                <textarea name="blog_hero_subtitle" rows="2" required class="form-input">{{ $site['blog_hero_subtitle'] }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Archive layout mode</label>
                    <select name="blog_layout_mode" class="form-input">
                        <option value="editorial_grid" {{ ($site['blog_layout_mode'] ?? 'editorial_grid') === 'editorial_grid' ? 'selected' : '' }}>Editorial Grid (Hero Lead + 3 Columns)</option>
                        <option value="magazine_split" {{ ($site['blog_layout_mode'] ?? '') === 'magazine_split' ? 'selected' : '' }}>Magazine Split (2-Column Wide Feature)</option>
                        <option value="compact_feed" {{ ($site['blog_layout_mode'] ?? '') === 'compact_feed' ? 'selected' : '' }}>Compact Newspaper Feed (List View)</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Articles per page</label>
                    <select name="blog_posts_per_page" class="form-input">
                        @foreach([6, 9, 12, 15] as $pp)
                            <option value="{{ $pp }}" {{ (int) ($site['blog_posts_per_page'] ?? 9) === $pp ? 'selected' : '' }}>{{ $pp }} stories</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2">
                <x-ui.toggle name="blog_show_featured_banner" label="Featured spotlight card" :checked="($site['blog_show_featured_banner'] ?? '1') === '1'" />
                <x-ui.toggle name="blog_show_breaking_ticker" label="Breaking news ticker" :checked="($site['blog_show_breaking_ticker'] ?? '1') === '1'" />
                <x-ui.toggle name="blog_show_trending_strip" label="Most Read trending bar" :checked="($site['blog_show_trending_strip'] ?? '1') === '1'" />
                <x-ui.toggle name="blog_show_reading_progress" label="Article reading progress bar" :checked="($site['blog_show_reading_progress'] ?? '1') === '1'" />
                <x-ui.toggle name="blog_show_author_avatars" label="Display author bylines & avatars" :checked="($site['blog_show_author_avatars'] ?? '1') === '1'" />
            </div>
        </form>
        <x-slot:footer>
            <button type="button" @click="settingsModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="blog-settings-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save /blogs design</button>
        </x-slot:footer>
    </x-ui.modal>
    @endif
</div>
@endsection
