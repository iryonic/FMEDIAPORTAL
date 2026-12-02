@extends('layouts.public')

@section('title', $site['site_journal_title_main'] . ' ' . $site['site_journal_title_accent'] . ' — ' . $site['company_name'])

@section('content')
@php
    $layoutMode = $site['blog_layout_mode'] ?? 'editorial_grid';
    $showBreaking = ($site['blog_show_breaking_ticker'] ?? '1') === '1' && $breakingPosts->isNotEmpty();
    $showFeaturedBanner = ($site['blog_show_featured_banner'] ?? '1') === '1';
    $showTrendingStrip = ($site['blog_show_trending_strip'] ?? '1') === '1' && $trendingPosts->isNotEmpty();
    $showAuthorAvatars = ($site['blog_show_author_avatars'] ?? '1') === '1';
    $accentHex = !empty($site['blog_accent_color'])
        ? \App\Services\SiteContentManager::normalizeHexColor($site['blog_accent_color'])
        : '#F5F500';
@endphp
<div class="bg-pub-bg text-pub-on-bg">

    @if($showBreaking)
    <!-- Breaking News Dispatch Ticker -->
    <div class="bg-[#080808] text-white border-b border-white/15">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 py-2.5 flex items-center gap-4 overflow-x-auto">
            <span class="px-2.5 py-0.5 bg-[#DC2626] text-white text-[11px] font-bold uppercase tracking-wider shrink-0">Breaking</span>
            <div class="flex items-center gap-6 text-[13px] font-medium whitespace-nowrap">
                @foreach($breakingPosts as $bp)
                    <a href="{{ route('public.blogs.show', $bp->slug) }}" class="hover:text-[#F5F500] transition-colors inline-flex items-center gap-2">
                        @if($bp->location_tag)
                            <span class="text-[#F5F500] uppercase text-[11px] font-bold">{{ $bp->location_tag }}:</span>
                        @endif
                        <span>{{ $bp->title }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Editorial Header + Dynamic Filter Bar -->
    <section class="pt-10 sm:pt-14 pb-10 sm:pb-14">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-7">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <span class="inline-block text-[12px] font-semibold uppercase tracking-widest px-3 py-1 bg-pub-on-bg text-pub-bg">
                        {{ $site['blog_hero_kicker'] ?? 'Integrated News & Original Journalism' }}
                    </span>
                    <h1 class="font-display text-[60px] sm:text-[92px] lg:text-[112px] leading-[0.86] uppercase text-pub-on-bg">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_journal_title_main'] }} <span class="italic">{{ $site['site_journal_title_accent'] }}</span></span>
                        </span>
                    </h1>
                    @if(!empty($site['blog_hero_subtitle']))
                        <p class="text-[15px] sm:text-[17px] text-pub-on-bg/80 max-w-[60ch] leading-relaxed">{{ $site['blog_hero_subtitle'] }}</p>
                    @endif
                </div>

                <form action="{{ route('public.blogs.index') }}" method="GET" data-reveal="slide-left" data-delay="120" class="flex flex-wrap sm:flex-nowrap gap-2.5">
                    @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                    @if(request('tag'))<input type="hidden" name="tag" value="{{ request('tag') }}">@endif
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search stories, city, topic" class="px-4 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[14px] placeholder:text-[#777777] focus:outline-none sm:w-52">
                    <select name="format" onchange="this.form.submit()" class="px-3.5 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[13px] focus:outline-none">
                        <option value="">All formats</option>
                        @foreach($formats as $fmt)
                            <option value="{{ $fmt }}" {{ request('format') === $fmt ? 'selected' : '' }}>{{ $fmt }}</option>
                        @endforeach
                    </select>
                    <select name="sort" onchange="this.form.submit()" class="px-3.5 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[13px] focus:outline-none">
                        <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Latest</option>
                        <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Most Read</option>
                        <option value="quick" {{ request('sort') === 'quick' ? 'selected' : '' }}>Quick Reads</option>
                    </select>
                    <button type="submit" class="px-6 min-h-[44px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[13px] font-semibold uppercase tracking-wide transition-opacity">Search</button>
                </form>
            </div>

            <!-- Topic Category Tabs + Popular Tags -->
            <div class="space-y-4">
                @if($categories->isNotEmpty())
                <div class="flex items-center gap-7 overflow-x-auto pb-1 border-b border-pub-on-bg/15 text-[13px] font-semibold">
                    <a href="{{ route('public.blogs.index', array_filter(['search' => request('search'), 'format' => request('format'), 'sort' => request('sort')])) }}"
                       class="pb-3 border-b-2 transition-colors whitespace-nowrap {{ !request('category') ? 'border-pub-on-bg text-pub-on-bg' : 'border-transparent text-pub-on-bg/60 hover:text-pub-on-bg' }}">
                        All stories
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('public.blogs.index', array_filter(['category' => $cat->slug, 'search' => request('search'), 'format' => request('format'), 'sort' => request('sort')])) }}"
                           class="pb-3 border-b-2 transition-colors whitespace-nowrap {{ request('category') === $cat->slug ? 'border-pub-on-bg text-pub-on-bg' : 'border-transparent text-pub-on-bg/60 hover:text-pub-on-bg' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
                @endif

                @if($popularTags->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 text-[12px]">
                    <span class="font-semibold uppercase tracking-wider text-pub-on-bg/65 mr-1">Topics:</span>
                    @foreach($popularTags as $tag)
                        <a href="{{ route('public.blogs.index', array_filter(['tag' => request('tag') === $tag ? null : $tag, 'category' => request('category'), 'format' => request('format')])) }}"
                           class="px-2.5 py-1 border transition-colors {{ request('tag') === $tag ? 'bg-pub-on-bg text-pub-bg border-pub-on-bg font-semibold' : 'bg-white/75 text-[#080808] border-[#080808]/20 hover:border-[#080808]' }}">
                            #{{ $tag }}
                        </a>
                    @endforeach
                    @if(request()->hasAny(['search', 'category', 'format', 'tag', 'sort']))
                        <a href="{{ route('public.blogs.index') }}" class="px-2.5 py-1 underline font-semibold text-pub-on-bg">Reset all filters</a>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </section>

    <!-- Off-White Dynamic Archive Section -->
    <section class="bg-[#F5F5F0] text-[#080808] py-14 sm:py-20 min-h-[55vh]">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-14">

            @if($showTrendingStrip && !request()->hasAny(['search', 'tag']))
            <div class="border-b-2 border-[#080808] pb-8 space-y-4">
                <div class="flex items-center justify-between">
                    <span class="font-display text-[22px] uppercase tracking-wide text-[#080808]">MOST READ ON FMMEDIA</span>
                    <a href="{{ route('public.blogs.index', ['sort' => 'popular']) }}" class="text-[12px] font-semibold uppercase editorial-underline-dark">View trending</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($trendingPosts as $tp)
                    <a href="{{ route('public.blogs.show', $tp->slug) }}" class="group bg-white border border-[#080808]/12 hover:border-[#080808] p-4 flex items-start gap-3.5 transition-colors">
                        <span class="font-display text-[30px] leading-none text-[#080808]/25 group-hover:text-[#080808] tabular-nums">0{{ $loop->iteration }}</span>
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-[#777777] block">{{ $tp->format_label ?: ($tp->category->name ?? 'Story') }}</span>
                            <h3 class="text-[14px] font-bold text-[#080808] line-clamp-2 mt-1 group-hover:underline">{{ $tp->title }}</h3>
                        </div>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if($posts->isEmpty())
                <div class="bg-white border border-[#080808]/15 p-12 text-center space-y-3" data-reveal="scale">
                    <p class="font-display text-[32px] uppercase text-[#080808]">No stories matched your filters</p>
                    <a href="{{ route('public.blogs.index') }}" class="inline-block text-[13px] font-semibold uppercase text-[#080808] editorial-underline-dark">View all stories</a>
                </div>
            @else
                @if($layoutMode === 'compact_feed')
                    <!-- Compact Newspaper Feed Layout -->
                    <div class="divide-y divide-[#080808]/15 border-y border-[#080808]/15 bg-white">
                        @foreach($posts as $article)
                        <a href="{{ route('public.blogs.show', $article->slug) }}" class="group grid grid-cols-1 md:grid-cols-12 gap-6 p-6 sm:p-8 hover:bg-[#FAFAF6] transition-colors items-center">
                            <div class="md:col-span-3 text-[12px] font-medium text-[#777777] space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($article->is_breaking)<span class="px-2 py-0.5 bg-[#DC2626] text-white text-[10px] font-bold uppercase">Breaking</span>@endif
                                    <span class="text-[#080808] font-semibold uppercase">{{ $article->format_label ?? 'Article' }}</span>
                                </div>
                                <div class="tabular-nums">{{ $article->published_at?->format('d M Y') }} @if($article->location_tag) &bull; {{ $article->location_tag }} @endif</div>
                            </div>
                            <div class="md:col-span-6 space-y-2">
                                <h2 class="font-display text-[28px] sm:text-[32px] leading-[0.95] uppercase text-[#080808] group-hover:underline">{{ $article->title }}</h2>
                                @if($article->subtitle)<p class="text-[14px] font-medium text-[#333333]">{{ $article->subtitle }}</p>@endif
                                <p class="text-[13px] text-[#525252] line-clamp-2">{{ $article->excerpt }}</p>
                            </div>
                            <div class="md:col-span-3 flex items-center justify-between md:justify-end gap-4">
                                @if($article->resolved_cover_url)
                                    <img src="{{ $article->resolved_cover_url }}" alt="{{ $article->title }}" class="w-28 h-20 object-cover border border-[#080808]/15 shrink-0">
                                @endif
                                <span class="text-[12px] font-semibold uppercase text-[#080808] shrink-0">{{ $article->read_time_minutes }}m &rarr;</span>
                            </div>
                        </a>
                        @endforeach
                    </div>
                @else
                    <!-- Editorial Grid or Magazine Split -->
                    <div class="grid grid-cols-1 {{ $layoutMode === 'magazine_split' ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3' }} gap-8">
                        @foreach($posts as $article)
                        @php
                            $isFeaturedFirst = $showFeaturedBanner
                                && $layoutMode === 'editorial_grid'
                                && $loop->first
                                && $posts->currentPage() === 1
                                && !request('search')
                                && !request('category')
                                && !request('format')
                                && !request('tag')
                                && $posts->count() >= 3;
                        @endphp
                        <a href="{{ route('public.blogs.show', $article->slug) }}"
                           data-reveal="{{ $isFeaturedFirst ? 'up' : 'scale' }}"
                           data-stagger="{{ $isFeaturedFirst ? 0 : ($loop->index % 3) }}"
                           class="group bg-white border border-[#080808]/12 hover:border-[#080808] transition-colors overflow-hidden {{ $isFeaturedFirst ? 'md:col-span-2 lg:col-span-3 grid grid-cols-1 lg:grid-cols-12' : 'flex flex-col' }}">
                            @if($article->resolved_cover_url)
                                <div class="{{ $isFeaturedFirst ? 'lg:col-span-6 aspect-[16/10] lg:aspect-auto lg:min-h-[380px] border-b lg:border-b-0 lg:border-r border-[#080808]/12' : 'aspect-[16/10] border-b border-[#080808]/12' }} relative bg-[#151515] overflow-hidden media-zoom-wrap">
                                    <div data-reveal="media" data-stagger="{{ $loop->index % 3 }}" class="w-full h-full">
                                        <img src="{{ $article->resolved_cover_url }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-cover">
                                    </div>
                                    <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                        @if($article->is_breaking)
                                            <span class="px-2.5 py-1 bg-[#DC2626] text-white text-[10px] font-bold uppercase tracking-wider">Breaking</span>
                                        @endif
                                        @if($article->format_label)
                                            <span class="px-2.5 py-1 bg-[#080808]/90 text-white text-[10px] font-semibold uppercase tracking-wide">{{ $article->format_label }}</span>
                                        @endif
                                        @if($article->resolved_video_url)
                                            <span class="px-2.5 py-1 text-[#080808] text-[10px] font-bold uppercase tracking-wide" style="background-color: {{ $accentHex }};">Video Inside</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            <div class="{{ $isFeaturedFirst ? 'lg:col-span-6 p-7 sm:p-12' : 'p-6 flex-1' }} flex flex-col justify-between gap-4">
                                <div class="space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] font-semibold text-[#777777]">
                                        <span class="text-[#080808] uppercase">{{ $article->category->name ?? 'Journal' }}@if($article->location_tag) &bull; {{ $article->location_tag }} @endif</span>
                                        <span class="tabular-nums">{{ $article->read_time_minutes }} min read &bull; {{ number_format($article->views_count ?? 0) }} reads</span>
                                    </div>
                                    <h2 class="{{ $isFeaturedFirst ? 'font-display text-[36px] sm:text-[48px] leading-[0.94] uppercase' : 'font-display text-[26px] leading-[0.98] uppercase' }} text-[#080808] group-hover:underline decoration-4 underline-offset-4"
                                        style="text-decoration-color: {{ $accentHex }};">
                                        {{ $article->title }}
                                    </h2>
                                    @if($article->subtitle && $isFeaturedFirst)
                                        <p class="text-[15px] font-medium text-[#222222]">{{ $article->subtitle }}</p>
                                    @endif
                                    <p class="text-[14px] text-[#525252] {{ $isFeaturedFirst ? 'line-clamp-3' : 'line-clamp-2' }} leading-relaxed">{{ $article->excerpt }}</p>

                                    @if(!empty($article->tags))
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            @foreach(array_slice($article->tags, 0, 3) as $t)
                                                <span class="px-2 py-0.5 bg-[#F4F4F5] text-[#52525B] text-[11px] font-medium">#{{ $t }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-4 border-t border-[#E5E5E0] flex items-center justify-between text-[12px] font-medium text-[#777777]">
                                    @if($showAuthorAvatars && $article->author)
                                        <span class="inline-flex items-center gap-2 text-[#080808]">
                                            <img src="{{ $article->author->avatar_url }}" alt="{{ $article->author->name }}" class="w-6 h-6 rounded-full object-cover border border-[#080808]/20">
                                            <span>{{ $article->author->name }}</span>
                                        </span>
                                    @else
                                        <span>{{ $article->author->name ?? 'Fmmedia Desk' }}</span>
                                    @endif
                                    <span class="tabular-nums">{{ $article->published_at?->format('d M Y') }}</span>
                                </div>
                            </div>
                        </a>
                        @endforeach
                    </div>
                @endif

                <div class="pt-4">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>
</div>
@endsection
