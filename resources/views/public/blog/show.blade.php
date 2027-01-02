@extends('layouts.public')

@section('title', $post->seo_title ?: $post->title)

@php
    $settings = $post->resolved_settings;
    $resolvedSeoDesc = $post->seo_description ?: $post->excerpt;
    $resolvedSections = collect($post->resolved_sections)->where('enabled', true);
    $beforeSections = $resolvedSections->where('placement', 'before_body')->values();
    $afterSections = $resolvedSections->where('placement', 'after_body')->values();
@endphp

@push('meta')
    @if($resolvedSeoDesc)
        <meta name="description" content="{{ $resolvedSeoDesc }}">
        <meta property="og:description" content="{{ $resolvedSeoDesc }}">
    @endif
    <meta property="og:title" content="{{ $post->seo_title ?: $post->title }}">
    @if(!empty($settings['canonical_url']))
        <link rel="canonical" href="{{ $settings['canonical_url'] }}">
    @endif
@endpush

@push('styles')
<style>
    .blog-prose h2 { font-family: 'Bebas Neue', sans-serif; font-size: 1.95rem; line-height: 1.08; text-transform: uppercase; letter-spacing: 0.015em; margin: 2.1rem 0 0.75rem; color: #080808; scroll-margin-top: 6rem; }
    .blog-prose h3 { font-size: 1.25rem; font-weight: 700; margin: 1.65rem 0 0.55rem; color: #080808; scroll-margin-top: 6rem; }
    .blog-prose h4 { font-size: 1.08rem; font-weight: 600; margin: 1.3rem 0 0.45rem; color: #080808; }
    .blog-prose p { margin: 1.1rem 0; }
    .blog-prose mark { background: var(--story-accent, #F5F500); color: #080808; padding: 0.05rem 0.25rem; }
    .blog-prose code { background: #F5F5F0; border: 1px solid rgba(8,8,8,0.12); padding: 0.1rem 0.35rem; font-size: 0.88em; }
    .blog-prose blockquote { border-left: 3px solid var(--story-accent, #F5F500); background: #F7F7F3; padding: 1rem 1.3rem; margin: 1.65rem 0; font-size: 1.08rem; font-style: italic; color: #111114; }
    .blog-prose ul { list-style: disc; padding-left: 1.45rem; margin: 1.15rem 0; }
    .blog-prose ol { list-style: decimal; padding-left: 1.45rem; margin: 1.15rem 0; }
    .blog-prose li { margin: 0.4rem 0; }
    .blog-prose figure { margin: 1.85rem 0; }
    .blog-prose figure img, .blog-prose figure video { width: 100%; max-height: 540px; object-fit: cover; display: block; border: 1px solid rgba(8,8,8,0.1); }
    .blog-prose figcaption { font-size: 0.8125rem; color: #525252; padding-top: 0.55rem; text-align: center; }
    .blog-prose .editorial-callout { border: 1px solid rgba(8,8,8,0.18); background: #FAF9F2; padding: 1.15rem 1.35rem; margin: 1.6rem 0; }
    .blog-prose table { width: 100%; border-collapse: collapse; margin: 1.65rem 0; font-size: 0.94rem; border: 1px solid rgba(8,8,8,0.18); }
    .blog-prose th { background: #080808; color: var(--story-accent, #F5F500); text-align: left; padding: 0.65rem 0.85rem; font-weight: 600; }
    .blog-prose td { border-top: 1px solid rgba(8,8,8,0.12); padding: 0.6rem 0.85rem; }
    .blog-prose a { color: #080808; font-weight: 600; text-decoration: underline; text-decoration-color: var(--story-accent, #F5F500); text-decoration-thickness: 2px; text-underline-offset: 3px; }
    .blog-prose hr { border: 0; border-top: 1px solid #E5E5E0; margin: 2rem 0; }
    .blog-dropcap > p:first-of-type::first-letter { font-family: 'Bebas Neue', sans-serif; float: left; font-size: 3.6rem; line-height: 0.82; padding-right: 0.65rem; padding-top: 0.25rem; color: #080808; }
</style>
@endpush

@section('content')
@php
    $showProgress = (($site['blog_show_reading_progress'] ?? '1') === '1') && ($settings['show_reading_progress'] ?? true);
    $layoutStyle = $post->layout_style ?? 'standard';
    $storyAccent = $post->accent_color
        ?: (!empty($site['blog_accent_color']) ? \App\Services\SiteContentManager::normalizeHexColor($site['blog_accent_color']) : '#F5F500');
    $headings = $post->show_toc ? $post->table_of_contents : [];
    $videoUrl = $post->resolved_video_url;
    $youtubeEmbed = $post->youtube_embed_url;
    $isDirectMp4 = $videoUrl && preg_match('/\.(mp4|mov|webm|m4v|ogg)(\?|$)/i', $videoUrl);
    $coverUrl = $post->resolved_cover_url;
    $headerIsDark = $layoutStyle === 'magazine';
    $isCentered = ($settings['header_align'] ?? 'left') === 'center';
    $widthClass = match ($settings['canvas_width'] ?? 'standard') {
        'focused' => 'max-w-[65ch] mx-auto',
        'wide' => 'max-w-[1040px] mx-auto',
        default => 'max-w-[74ch] mx-auto',
    };
@endphp

<div x-data="{ lightboxSrc: null, lightboxAlt: '', copied: false }" @keydown.escape.window="lightboxSrc = null">

@if($showProgress)
<div class="fixed top-16 sm:top-20 left-0 right-0 h-[3px] bg-transparent z-30 pointer-events-none" aria-hidden="true">
    <div data-article-progress class="public-scroll-progress h-full w-full bg-pub-on-bg"></div>
</div>
@endif

@if(!empty($isPreview))
<div class="bg-[#111114] text-[#FFD426] py-2.5 px-4 text-center text-[13px] font-medium border-b border-white/15">
    Editorial Draft Preview — Only visible to editors.
    <a href="{{ route('manage.blogs.edit', $post) }}" class="underline ml-2 text-white">Back to editor</a>
</div>
@endif

<article style="--story-accent: {{ $storyAccent }};" class="{{ $headerIsDark ? 'bg-[#080808] text-white' : 'bg-pub-bg text-pub-on-bg' }}">

    <!-- Focused, Easy-to-Read Article Header -->
    <section class="pt-8 sm:pt-12 pb-10 sm:pb-12">
        <div class="w-full max-w-[820px] mx-auto px-4 sm:px-8 space-y-6">
            <div class="flex items-center justify-between gap-4">
                <a href="{{ route('public.blogs.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium {{ $headerIsDark ? 'text-white/80 hover:text-white' : 'text-pub-on-bg/80 hover:text-pub-on-bg' }} transition-colors">
                    <x-ui.icon name="arrow-left" class="w-4 h-4" />
                    <span>All stories</span>
                </a>

                @if($settings['show_share_bar'] ?? true)
                <button type="button"
                        @click="navigator.clipboard?.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 border text-[12px] font-medium {{ $headerIsDark ? 'border-white/25 text-white hover:border-white' : 'border-pub-on-bg/25 text-pub-on-bg hover:bg-pub-on-bg hover:text-pub-bg' }} transition-colors cursor-pointer">
                    <x-ui.icon name="share-2" class="w-3.5 h-3.5" />
                    <span x-text="copied ? 'Copied' : 'Share'">Share</span>
                </button>
                @endif
            </div>

            @if($settings['show_meta_bar'] ?? true)
            <div class="flex flex-wrap items-center {{ $isCentered ? 'justify-center' : '' }} gap-2 text-[12.5px] {{ $headerIsDark ? 'text-white/75' : 'text-pub-on-bg/75' }}">
                @if($post->is_breaking)
                    <span class="bg-[#DC2626] text-white px-2 py-0.5 text-[11px] font-semibold uppercase">Breaking</span>
                @endif
                @if($post->category)
                    <span class="font-semibold {{ $headerIsDark ? 'text-white' : 'text-pub-on-bg' }}">{{ $post->category->name }}</span>
                    <span aria-hidden="true">&middot;</span>
                @endif
                <span class="tabular-nums">{{ $post->published_at?->format('M j, Y') ?? 'Draft' }}</span>
                <span aria-hidden="true">&middot;</span>
                <span class="tabular-nums">{{ $post->read_time_minutes }} min read</span>
            </div>
            @endif

            <h1 class="text-[32px] sm:text-[46px] leading-[1.08] font-bold tracking-[-0.025em] {{ $isCentered ? 'text-center' : '' }}">
                {{ $post->title }}
            </h1>

            @if($post->subtitle)
                <p class="text-[18px] sm:text-[20px] leading-relaxed {{ $isCentered ? 'text-center mx-auto' : '' }} max-w-[60ch] {{ $headerIsDark ? 'text-white/85' : 'text-pub-on-bg/85' }}">{{ $post->subtitle }}</p>
            @elseif($post->excerpt)
                <p class="text-[17px] leading-relaxed {{ $isCentered ? 'text-center mx-auto' : '' }} max-w-[60ch] {{ $headerIsDark ? 'text-white/80' : 'text-pub-on-bg/80' }}">{{ $post->excerpt }}</p>
            @endif

            @if(!empty($settings['custom_byline']))
                <div class="flex items-center {{ $isCentered ? 'justify-center' : '' }} gap-3 pt-4 border-t {{ $headerIsDark ? 'border-white/15' : 'border-pub-on-bg/15' }}">
                    <div>
                        <span class="text-[13.5px] font-semibold block">{{ $settings['custom_byline'] }}</span>
                        @if($post->author)<span class="text-[12px] {{ $headerIsDark ? 'text-white/60' : 'text-pub-on-bg/65' }}">{{ $post->author->name }}</span>@endif
                    </div>
                </div>
            @elseif($post->author)
                <div class="flex items-center {{ $isCentered ? 'justify-center' : '' }} gap-3 pt-4 border-t {{ $headerIsDark ? 'border-white/15' : 'border-pub-on-bg/15' }}">
                    <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="w-9 h-9 rounded-full object-cover border {{ $headerIsDark ? 'border-white/25' : 'border-pub-on-bg/25' }}">
                    <div class="{{ $isCentered ? 'text-left' : '' }}">
                        <span class="text-[13.5px] font-semibold block leading-tight">{{ $post->author->name }}</span>
                        @if($post->author->role_title)
                            <span class="text-[12px] {{ $headerIsDark ? 'text-white/60' : 'text-pub-on-bg/65' }}">{{ $post->author->role_title }}</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- Pure White Reading Canvas -->
    <section class="bg-[#FFFFFF] text-[#080808] py-10 sm:py-16 border-t border-[#080808]/10">
        <div class="w-full max-w-[1040px] mx-auto px-4 sm:px-8 space-y-12">

            @if(($settings['show_hero_media'] ?? true))
                @if($layoutStyle === 'video_lead' && $videoUrl)
                    <div class="max-w-[880px] mx-auto bg-black overflow-hidden">
                        <div class="aspect-video w-full">
                            @if($youtubeEmbed)
                                <iframe src="{{ $youtubeEmbed }}" class="w-full h-full" allowfullscreen allow="autoplay; encrypted-media"></iframe>
                            @elseif($isDirectMp4)
                                <video src="{{ $videoUrl }}" @if($coverUrl) poster="{{ $coverUrl }}" @endif controls playsinline preload="metadata" class="w-full h-full"></video>
                            @endif
                        </div>
                    </div>
                @elseif($coverUrl && $layoutStyle !== 'briefing')
                    <figure class="max-w-[880px] mx-auto space-y-2">
                        <div class="aspect-[16/9] w-full overflow-hidden bg-[#141414] border border-[#080808]/10">
                            <img src="{{ $coverUrl }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                        </div>
                        @if($post->cover_caption)
                            <figcaption class="text-[12.5px] text-[#666666] text-center">{{ $post->cover_caption }}</figcaption>
                        @endif
                    </figure>
                @endif
            @endif

            @if(($settings['show_companion_video'] ?? true) && $videoUrl && $layoutStyle !== 'video_lead')
                <div class="max-w-[820px] mx-auto bg-black overflow-hidden">
                    <div class="aspect-video w-full">
                        @if($youtubeEmbed)
                            <iframe src="{{ $youtubeEmbed }}" class="w-full h-full" allowfullscreen allow="autoplay; encrypted-media"></iframe>
                        @elseif($isDirectMp4)
                            <video src="{{ $videoUrl }}" @if($coverUrl) poster="{{ $coverUrl }}" @endif controls playsinline preload="metadata" class="w-full h-full"></video>
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 bg-white text-[#080808] font-semibold text-[13px]">Watch video</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Calm Single-Column Reading Area -->
            <div data-article-body class="{{ $widthClass }} space-y-8">
                @if(count($headings) > 0)
                    <nav class="p-4 sm:p-5 bg-[#F7F7F3] border border-[#080808]/10 space-y-2" aria-label="Article table of contents">
                        <span class="text-[12px] font-semibold uppercase tracking-wide text-[#525252] block">On This Page</span>
                        <div class="flex flex-col gap-1.5 text-[14px]">
                            @foreach($headings as $h)
                                <a href="#{{ $h['id'] }}" class="hover:underline underline-offset-4 {{ $h['level'] === 3 ? 'pl-4 text-[#525252]' : 'font-medium text-[#080808]' }}">
                                    {{ $h['text'] }}
                                </a>
                            @endforeach
                        </div>
                    </nav>
                @endif

                @if($beforeSections->isNotEmpty())
                    @include('public.blog._sections', ['sections' => $beforeSections])
                @endif

                <div class="blog-prose {{ ($settings['enable_dropcap'] ?? false) ? 'blog-dropcap' : '' }} text-[17px] sm:text-[18px] text-[#1A1A1A] leading-[1.82]">
                    {!! $post->rendered_body !!}
                </div>

                @if($afterSections->isNotEmpty())
                    @include('public.blog._sections', ['sections' => $afterSections])
                @endif

                @if(($settings['show_gallery'] ?? true) && $galleryAssets->isNotEmpty())
                    <div class="pt-8 border-t border-[#E5E5E0] space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[15px] font-bold uppercase tracking-wide text-[#080808]">STORY PHOTO GALLERY</h2>
                            <span class="text-[12px] text-[#666666] tabular-nums">{{ $galleryAssets->count() }} photos</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($galleryAssets as $gal)
                            <button type="button"
                                    @click="lightboxSrc = '{{ $gal->url }}'; lightboxAlt = {{ \Illuminate\Support\Js::from($gal->alt_text ?: $gal->original_name) }}"
                                    class="group aspect-[16/10] bg-[#18181B] border border-[#080808]/10 overflow-hidden cursor-pointer">
                                <img src="{{ $gal->url }}" alt="{{ $gal->alt_text ?: $gal->original_name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-200">
                            </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(($settings['show_tags'] ?? true) && !empty($post->tags))
                    <div class="flex flex-wrap items-center gap-2 pt-6 border-t border-[#E5E5E0]">
                        @foreach($post->tags as $t)
                            <a href="{{ route('public.blogs.index', ['tag' => $t]) }}" class="px-3 py-1 bg-[#F5F5F0] hover:bg-[#EAEAE3] text-[12.5px] font-medium text-[#1A1A1A] transition-colors">
                                #{{ $t }}
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($post->show_author_box && $post->author)
                    <div class="bg-[#F7F7F3] border border-[#080808]/10 p-5 sm:p-6 flex items-start gap-4">
                        <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="w-12 h-12 rounded-full object-cover border border-[#080808]/15 shrink-0">
                        <div class="space-y-1 min-w-0">
                            <span class="text-[11.5px] font-medium text-[#666666] block">About the Correspondent</span>
                            <h3 class="text-[16px] font-bold text-[#080808]">{{ $post->author->name }}</h3>
                            @if($post->author->bio)
                                <p class="text-[14px] text-[#525252] leading-relaxed">{{ $post->author->bio }}</p>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            @if(($settings['show_related_posts'] ?? true) && $relatedPosts->isNotEmpty())
                <div class="pt-10 border-t border-[#080808]/15 space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-[16px] font-bold uppercase tracking-wide text-[#080808]">MORE FROM THE JOURNAL</h2>
                        <a href="{{ route('public.blogs.index') }}" class="text-[13px] font-medium text-[#080808] underline underline-offset-4">All stories</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($relatedPosts as $rel)
                        <a href="{{ route('public.blogs.show', $rel->slug) }}"
                           class="group bg-[#F7F7F3] border border-[#080808]/10 hover:border-[#080808]/45 p-5 block transition-colors space-y-1.5">
                            <span class="text-[12px] text-[#666666]">{{ $rel->category->name ?? ($rel->format_label ?? 'Journal') }} &middot; {{ $rel->read_time_minutes }} min</span>
                            <h3 class="text-[17px] leading-snug font-bold text-[#080808] group-hover:underline decoration-2 underline-offset-4" style="text-decoration-color: var(--story-accent);">{{ $rel->title }}</h3>
                            @if($rel->excerpt)
                                <p class="text-[13.5px] text-[#525252] line-clamp-2">{{ $rel->excerpt }}</p>
                            @endif
                        </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</article>

<!-- Lightbox Gallery Modal with Inline SVG Close -->
<template x-teleport="body">
    <div x-show="lightboxSrc"
         x-cloak
         @click.self="lightboxSrc = null"
         class="fixed inset-0 w-screen h-[100dvh] z-50 bg-black/90 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
        <template x-if="lightboxSrc">
            <div class="relative max-w-4xl w-full my-auto bg-[#080808] border border-white/20 p-2">
                <button type="button" @click="lightboxSrc = null" aria-label="Close gallery photo" class="absolute -top-4 -right-4 w-9 h-9 bg-[#FFFFFF] text-[#080808] border border-[#080808]/20 inline-flex items-center justify-center shadow-lg cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
                <img :src="lightboxSrc" :alt="lightboxAlt" class="w-full max-h-[80vh] object-contain mx-auto">
            </div>
        </template>
    </div>
</template>
</div>
@endsection
