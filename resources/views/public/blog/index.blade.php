@extends('layouts.public')

@section('title', $site['site_journal_title_main'] . ' ' . $site['site_journal_title_accent'] . ' — ' . $site['company_name'])

@section('content')
@php
    $layoutMode = $site['blog_layout_mode'] ?? 'editorial_grid';
    $accentHex = !empty($site['blog_accent_color'])
        ? \App\Services\SiteContentManager::normalizeHexColor($site['blog_accent_color'])
        : '#F5F500';
    $hasFilters = request()->hasAny(['search', 'category', 'format', 'tag', 'sort']);
@endphp

<div class="bg-pub-bg text-pub-on-bg">

    <!-- Minimal Header -->
    <section class="pt-10 sm:pt-14 pb-8">
        <div class="w-full max-w-[1200px] mx-auto px-4 sm:px-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-5">
                <div class="space-y-1.5">
                    @if(!empty($site['blog_hero_kicker']))
                        <p class="text-[12px] font-medium uppercase tracking-wider text-pub-on-bg/65">{{ $site['blog_hero_kicker'] }}</p>
                    @endif
                    <h1 class="font-display text-[44px] sm:text-[60px] leading-[0.92] uppercase text-pub-on-bg">
                        {{ $site['site_journal_title_main'] }} <span class="italic">{{ $site['site_journal_title_accent'] }}</span>
                    </h1>
                    @if(!empty($site['blog_hero_subtitle']))
                        <p class="text-[15px] text-pub-on-bg/80 max-w-[50ch] leading-relaxed">{{ $site['blog_hero_subtitle'] }}</p>
                    @endif
                </div>

                <form action="{{ route('public.blogs.index') }}" method="GET" class="flex w-full sm:w-auto gap-2 shrink-0">
                    @if(request('category'))<input type="hidden" name="category" value="{{ request('category') }}">@endif
                    @if(request('format'))<input type="hidden" name="format" value="{{ request('format') }}">@endif
                    @if(request('tag'))<input type="hidden" name="tag" value="{{ request('tag') }}">@endif
                    @if(request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search articles"
                           aria-label="Search articles"
                           class="w-full sm:w-56 px-3.5 h-10 bg-white text-[#080808] border border-[#080808]/75 text-[14px] placeholder:text-[#6B6B6B] focus:outline-none focus:border-[#080808]">
                    <button type="submit" class="px-4 h-10 bg-pub-on-bg hover:opacity-90 text-pub-bg text-[13px] font-semibold transition-opacity shrink-0">
                        Search
                    </button>
                </form>
            </div>

            <!-- Simple Category Links -->
            @if($categories->isNotEmpty() || $hasFilters)
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-pub-on-bg/15">
                <nav aria-label="Categories" class="flex items-center gap-5 overflow-x-auto text-[13.5px]">
                    <a href="{{ route('public.blogs.index') }}"
                       class="py-1.5 border-b-2 transition-colors whitespace-nowrap {{ !request('category') ? 'border-pub-on-bg text-pub-on-bg font-semibold' : 'border-transparent text-pub-on-bg/65 hover:text-pub-on-bg font-medium' }}">
                        All
                    </a>
                    @foreach($categories as $cat)
                        <a href="{{ route('public.blogs.index', ['category' => $cat->slug]) }}"
                           class="py-1.5 border-b-2 transition-colors whitespace-nowrap {{ request('category') === $cat->slug ? 'border-pub-on-bg text-pub-on-bg font-semibold' : 'border-transparent text-pub-on-bg/65 hover:text-pub-on-bg font-medium' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </nav>

                @if($hasFilters)
                    <a href="{{ route('public.blogs.index') }}" class="text-[12.5px] font-semibold underline underline-offset-4 text-pub-on-bg shrink-0">Clear filters</a>
                @endif
            </div>
            @endif
        </div>
    </section>

    <!-- Simple, Uniform Articles List -->
    <section class="bg-[#FFFFFF] text-[#080808] py-12 sm:py-16 min-h-[55vh] border-t border-[#080808]/10">
        <div class="w-full max-w-[1200px] mx-auto px-4 sm:px-8 space-y-10">

            @if($posts->isEmpty())
                <div class="py-16 text-center space-y-2.5">
                    <p class="text-[20px] font-semibold text-[#080808]">No articles found</p>
                    <p class="text-[14px] text-[#666666]">Try another search or browse all articles.</p>
                    <a href="{{ route('public.blogs.index') }}" class="inline-block pt-1 text-[13.5px] font-semibold text-[#080808] underline underline-offset-4">View all</a>
                </div>
            @elseif($layoutMode === 'compact_feed')
                <div class="divide-y divide-[#E8E8E3]">
                    @foreach($posts as $article)
                    <a href="{{ route('public.blogs.show', $article->slug) }}" class="group flex flex-col sm:flex-row sm:items-center gap-5 py-6 first:pt-0 hover:opacity-90 transition-opacity">
                        @if($article->resolved_cover_url)
                            <img src="{{ $article->resolved_cover_url }}" alt="{{ $article->title }}" loading="lazy" class="w-full sm:w-44 h-44 sm:h-28 object-cover shrink-0 bg-[#F4F4F0]">
                        @endif
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex items-center gap-2 text-[12px] text-[#666666]">
                                @if($article->is_breaking)<span class="px-1.5 py-0.5 bg-[#DC2626] text-white text-[10px] font-semibold uppercase">Breaking</span>@endif
                                <span class="tabular-nums">{{ ($article->published_at ?? $article->created_at)?->format('M j, Y') }}</span>
                                <span>&middot;</span>
                                <span class="tabular-nums">{{ $article->read_time_minutes }} min read</span>
                            </div>
                            <h2 class="text-[20px] font-bold text-[#080808] leading-snug group-hover:underline decoration-2 underline-offset-4" style="text-decoration-color: {{ $accentHex }};">
                                {{ $article->title }}
                            </h2>
                            @if($article->excerpt)
                                <p class="text-[14.5px] text-[#525252] line-clamp-2">{{ $article->excerpt }}</p>
                            @endif
                        </div>
                    </a>
                    @endforeach
                </div>
            @else
                <div class="grid grid-cols-1 {{ $layoutMode === 'magazine_split' ? 'md:grid-cols-2' : 'md:grid-cols-2 lg:grid-cols-3' }} gap-x-7 gap-y-10">
                    @foreach($posts as $article)
                    <a href="{{ route('public.blogs.show', $article->slug) }}" class="group flex flex-col space-y-3.5">
                        <div class="aspect-[16/10] bg-[#F4F4F0] overflow-hidden relative flex items-center justify-center">
                            @if($article->resolved_cover_url)
                                <img src="{{ $article->resolved_cover_url }}" alt="{{ $article->title }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                            @else
                                <x-ui.icon name="file-text" class="w-7 h-7 text-[#999999]" />
                            @endif
                            @if($article->is_breaking)
                                <span class="absolute top-3 left-3 px-2 py-0.5 bg-[#DC2626] text-white text-[10.5px] font-semibold uppercase tracking-wide">Breaking</span>
                            @endif
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2 text-[12px] text-[#666666]">
                                <span class="tabular-nums">{{ ($article->published_at ?? $article->created_at)?->format('M j, Y') }}</span>
                                <span>&middot;</span>
                                <span class="tabular-nums">{{ $article->read_time_minutes }} min read</span>
                            </div>

                            <h2 class="text-[18.5px] leading-[1.3] font-bold tracking-[-0.01em] text-[#080808] group-hover:underline decoration-2 underline-offset-4 line-clamp-2"
                                style="text-decoration-color: {{ $accentHex }};">
                                {{ $article->title }}
                            </h2>

                            @if($article->excerpt)
                                <p class="text-[14px] text-[#525252] leading-relaxed line-clamp-2">{{ $article->excerpt }}</p>
                            @endif
                        </div>
                    </a>
                    @endforeach
                </div>
            @endif

            @if($posts->hasPages())
                <div class="pt-4">{{ $posts->links() }}</div>
            @endif
        </div>
    </section>
</div>
@endsection
