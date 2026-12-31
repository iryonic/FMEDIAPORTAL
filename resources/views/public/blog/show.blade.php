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
    .blog-prose h2 { font-family: 'Bebas Neue', sans-serif; font-size: 2.25rem; line-height: 1.05; text-transform: uppercase; letter-spacing: 0.015em; margin: 2.2rem 0 0.85rem; color: #080808; scroll-margin-top: 6rem; }
    .blog-prose h3 { font-size: 1.35rem; font-weight: 700; margin: 1.75rem 0 0.65rem; color: #080808; scroll-margin-top: 6rem; }
    .blog-prose h4 { font-size: 1.1rem; font-weight: 700; margin: 1.35rem 0 0.5rem; color: #080808; }
    .blog-prose p { margin: 1.15rem 0; }
    .blog-prose mark { background: var(--story-accent, #F5F500); color: #080808; padding: 0.05rem 0.25rem; }
    .blog-prose code { background: #F5F5F0; border: 1px solid rgba(8,8,8,0.12); padding: 0.1rem 0.35rem; font-size: 0.88em; }
    .blog-prose blockquote { border-left: 4px solid var(--story-accent, #F5F500); background: #F7F7F3; padding: 1.15rem 1.4rem; margin: 1.75rem 0; font-size: 1.125rem; font-style: italic; color: #111114; }
    .blog-prose ul { list-style: disc; padding-left: 1.5rem; margin: 1.25rem 0; space-y: 0.45rem; }
    .blog-prose ol { list-style: decimal; padding-left: 1.5rem; margin: 1.25rem 0; }
    .blog-prose li { margin: 0.45rem 0; }
    .blog-prose figure { margin: 2rem 0; background: #F5F5F0; border: 1px solid rgba(8,8,8,0.12); padding: 0.75rem; }
    .blog-prose figure img, .blog-prose figure video { width: 100%; max-height: 560px; object-fit: cover; display: block; }
    .blog-prose figcaption { font-size: 0.8125rem; color: #525252; padding-top: 0.65rem; }
    .blog-prose .editorial-callout { border: 2px solid #080808; background: #FFFDF0; padding: 1.25rem 1.45rem; margin: 1.75rem 0; }
    .blog-prose table { width: 100%; border-collapse: collapse; margin: 1.75rem 0; font-size: 0.94rem; border: 1px solid rgba(8,8,8,0.2); }
    .blog-prose th { background: #080808; color: var(--story-accent, #F5F500); text-align: left; padding: 0.7rem 0.9rem; font-weight: 600; }
    .blog-prose td { border-top: 1px solid rgba(8,8,8,0.15); padding: 0.65rem 0.9rem; }
    .blog-prose a { color: #080808; font-weight: 600; text-decoration: underline; text-decoration-color: var(--story-accent, #F5F500); text-decoration-thickness: 3px; text-underline-offset: 4px; }
    .blog-prose hr { border: 0; border-top: 2px solid #E5E5E0; margin: 2rem 0; }
    .blog-dropcap > p:first-of-type::first-letter { font-family: 'Bebas Neue', sans-serif; float: left; font-size: 3.9rem; line-height: 0.82; padding-right: 0.7rem; padding-top: 0.25rem; color: #080808; }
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
        'wide' => 'max-w-none',
        default => 'max-w-[74ch]',
    };
@endphp

<div x-data="{ lightboxSrc: null, lightboxAlt: '', copied: false }" @keydown.escape.window="lightboxSrc = null">

@if($showProgress)
<div class="fixed top-16 sm:top-20 left-0 right-0 h-[3px] bg-transparent z-30 pointer-events-none" aria-hidden="true">
    <div data-article-progress class="public-scroll-progress h-full w-full bg-pub-on-bg"></div>
</div>
@endif

@if(!empty($isPreview))
<div class="bg-[#111114] text-[#FFD426] py-2.5 px-4 text-center text-[13px] font-semibold border-b border-white/15">
    Editorial Draft Preview — Only visible to authorized newsroom editors.
    <a href="{{ route('manage.blogs.edit', $post) }}" class="underline ml-2 text-white">Return to editor</a>
</div>
@endif

<article style="--story-accent: {{ $storyAccent }};" class="{{ $headerIsDark ? 'bg-[#080808] text-white' : 'bg-pub-bg text-pub-on-bg' }}">
    <!-- Editorial Article Header -->
    <section class="pt-10 sm:pt-14 pb-12 sm:pb-16">
        <div class="w-full max-w-[1160px] mx-auto px-4 sm:px-8 space-y-7">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('public.blogs.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold uppercase tracking-wide {{ $headerIsDark ? 'text-white hover:text-[#F5F500]' : 'text-pub-on-bg editorial-underline-dark' }}">
                    <x-ui.icon name="arrow-left" class="w-4 h-4" />
                    <span>All news & stories</span>
                </a>

                @if($settings['show_share_bar'] ?? true)
                <button type="button"
                        @click="navigator.clipboard?.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 border text-[12px] font-semibold uppercase tracking-wide {{ $headerIsDark ? 'border-white/25 text-white hover:border-[#F5F500]' : 'border-pub-on-bg/30 text-pub-on-bg hover:bg-pub-on-bg hover:text-pub-bg' }} transition-colors">
                    <x-ui.icon name="share-2" class="w-3.5 h-3.5" />
                    <span x-text="copied ? 'Link Copied' : 'Share Story'"></span>
                </button>
                @endif
            </div>

            @if($settings['show_meta_bar'] ?? true)
            <div class="flex flex-wrap items-center {{ $isCentered ? 'justify-center' : '' }} gap-2.5 text-[12px] font-semibold uppercase tracking-wide {{ $headerIsDark ? 'text-white/75' : 'text-pub-on-bg/80' }}">
                @if($post->is_breaking)
                    <span class="bg-[#DC2626] text-white px-2.5 py-1">Breaking</span>
                @endif
                <span class="px-2.5 py-1 {{ $headerIsDark ? 'text-[#080808]' : 'bg-pub-on-bg text-pub-bg' }}" @if($headerIsDark) style="background-color: var(--story-accent);" @endif>{{ $post->format_label ?: ($post->category->name ?? 'Feature Article') }}</span>
                @if($post->category)
                    <span>&bull; {{ $post->category->name }}</span>
                @endif
                @if($post->location_tag)
                    <span>&bull; {{ $post->location_tag }}</span>
                @endif
                <span>&bull; {{ $post->published_at?->format('d M Y') ?? 'Draft' }}</span>
                <span>&bull; {{ $post->read_time_minutes }} min read</span>
                <span>&bull; {{ number_format($post->views_count ?? 0) }} reads</span>
            </div>
            @endif

            <h1 class="font-display text-[46px] sm:text-[68px] lg:text-[84px] leading-[0.9] uppercase {{ $isCentered ? 'text-center' : '' }}">
                <span class="reveal-mask" data-reveal="mask">
                    <span class="reveal-mask-line">{{ $post->title }}</span>
                </span>
            </h1>

            @if($post->subtitle)
                <p class="text-[20px] sm:text-[23px] font-medium leading-snug max-w-[58ch] {{ $isCentered ? 'mx-auto text-center' : '' }} {{ $headerIsDark ? 'text-white/90' : 'text-pub-on-bg/90' }}">{{ $post->subtitle }}</p>
            @elseif($post->excerpt)
                <p class="text-[17px] sm:text-[19px] font-medium leading-relaxed max-w-[60ch] {{ $isCentered ? 'mx-auto text-center' : '' }} {{ $headerIsDark ? 'text-white/75' : 'text-pub-on-bg/85' }}">{{ $post->excerpt }}</p>
            @endif

            @if(!empty($settings['custom_byline']))
                <div class="flex items-center {{ $isCentered ? 'justify-center' : '' }} gap-3 pt-4 border-t {{ $headerIsDark ? 'border-white/15' : 'border-pub-on-bg/15' }}">
                    <div>
                        <span class="text-[14px] font-semibold block">{{ $settings['custom_byline'] }}</span>
                        @if($post->author)<span class="text-[12px] {{ $headerIsDark ? 'text-white/65' : 'text-pub-on-bg/70' }}">Filed with {{ $post->author->name }}</span>@endif
                    </div>
                </div>
            @elseif($post->author)
                <div class="flex items-center {{ $isCentered ? 'justify-center' : '' }} gap-3 pt-4 border-t {{ $headerIsDark ? 'border-white/15' : 'border-pub-on-bg/15' }}">
                    <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="w-11 h-11 rounded-full object-cover border {{ $headerIsDark ? 'border-white/30' : 'border-pub-on-bg' }}">
                    <div class="{{ $isCentered ? 'text-left' : '' }}">
                        <span class="text-[14px] font-semibold block">{{ $post->author->name }}</span>
                        <span class="text-[12px] {{ $headerIsDark ? 'text-white/65' : 'text-pub-on-bg/70' }}">{{ $post->author->role_title ?: 'Fmmedia Correspondent' }}</span>
                    </div>
                </div>
            @endif

            @if(($settings['show_hero_media'] ?? true))
                @if($layoutStyle === 'video_lead' && $videoUrl)
                    <div class="bg-black border border-white/15 shadow-[0_24px_60px_rgba(8,8,8,0.22)]">
                        <div class="aspect-video w-full">
                            @if($youtubeEmbed)
                                <iframe src="{{ $youtubeEmbed }}" class="w-full h-full" allowfullscreen allow="autoplay; encrypted-media"></iframe>
                            @elseif($isDirectMp4)
                                <video src="{{ $videoUrl }}" @if($coverUrl) poster="{{ $coverUrl }}" @endif controls playsinline preload="metadata" class="w-full h-full"></video>
                            @endif
                        </div>
                    </div>
                @elseif($coverUrl && $layoutStyle !== 'briefing')
                    <figure class="space-y-2">
                        <div data-parallax="10" class="aspect-[16/9] w-full overflow-hidden bg-[#080808] shadow-[0_24px_60px_rgba(8,8,8,0.18)]">
                            <img src="{{ $coverUrl }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                        </div>
                        @if($post->cover_caption)
                            <figcaption class="text-[12px] {{ $headerIsDark ? 'text-white/60' : 'text-pub-on-bg/70' }}">{{ $post->cover_caption }}</figcaption>
                        @endif
                    </figure>
                @endif
            @endif
        </div>
    </section>

    <!-- Pure White Long-Form Reading Canvas -->
    <section class="bg-[#FFFFFF] text-[#080808] py-14 sm:py-20 border-t border-[#080808]/10">
        <div class="w-full max-w-[1160px] mx-auto px-4 sm:px-8 space-y-14">

            @if(($settings['show_companion_video'] ?? true) && $videoUrl && $layoutStyle !== 'video_lead')
                <!-- Companion Explainer Video Block -->
                <div class="bg-[#080808] text-white p-4 sm:p-6 space-y-3 border border-[#080808]">
                    <div class="flex items-center justify-between text-[12px] font-semibold uppercase tracking-wide text-[#F5F500]">
                        <span>Companion Video Dispatch</span>
                        <span>{{ $post->format_label ?: 'Video Story' }}</span>
                    </div>
                    <div class="aspect-video w-full bg-black">
                        @if($youtubeEmbed)
                            <iframe src="{{ $youtubeEmbed }}" class="w-full h-full" allowfullscreen allow="autoplay; encrypted-media"></iframe>
                        @elseif($isDirectMp4)
                            <video src="{{ $videoUrl }}" @if($coverUrl) poster="{{ $coverUrl }}" @endif controls playsinline preload="metadata" class="w-full h-full"></video>
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 bg-[#F5F500] text-[#080808] font-semibold uppercase text-[13px]">Open companion stream</a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 {{ count($headings) > 0 ? 'lg:grid-cols-12' : '' }} gap-10 items-start">
                @if(count($headings) > 0)
                <aside class="lg:col-span-4 lg:sticky lg:top-28 bg-[#F5F5F0] border border-[#080808]/12 p-5 space-y-3">
                    <span class="font-display text-[20px] uppercase tracking-wide text-[#080808] block">On This Page</span>
                    <nav class="space-y-2 text-[13px]" aria-label="Article table of contents">
                        @foreach($headings as $h)
                            <a href="#{{ $h['id'] }}" class="block hover:underline {{ $h['level'] === 3 ? 'pl-3 text-[#525252]' : 'font-semibold text-[#080808]' }}">
                                {{ $h['text'] }}
                            </a>
                        @endforeach
                    </nav>
                </aside>
                @endif

                <div data-article-body class="{{ count($headings) > 0 ? 'lg:col-span-8' : $widthClass }} space-y-6">
                    @if($beforeSections->isNotEmpty())
                        @include('public.blog._sections', ['sections' => $beforeSections])
                    @endif

                    <div class="blog-prose {{ ($settings['enable_dropcap'] ?? false) ? 'blog-dropcap' : '' }} text-[17px] sm:text-[18px] text-[#151515] leading-[1.82]">
                        {!! $post->rendered_body !!}
                    </div>

                    @if($afterSections->isNotEmpty())
                        @include('public.blog._sections', ['sections' => $afterSections])
                    @endif
                </div>
            </div>

            @if(($settings['show_gallery'] ?? true) && $galleryAssets->isNotEmpty())
            <!-- Story Photo Gallery -->
            <div class="pt-10 border-t border-[#E5E5E0] space-y-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-[30px] leading-none uppercase text-[#080808]">STORY PHOTO GALLERY</h2>
                    <span class="text-[12px] font-semibold uppercase text-[#777777]">{{ $galleryAssets->count() }} frame(s)</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @foreach($galleryAssets as $gal)
                    <button type="button"
                            @click="lightboxSrc = '{{ $gal->url }}'; lightboxAlt = {{ \Illuminate\Support\Js::from($gal->alt_text ?: $gal->original_name) }}"
                            class="group aspect-[16/10] bg-[#18181B] border border-[#080808]/15 overflow-hidden text-left">
                        <img src="{{ $gal->url }}" alt="{{ $gal->alt_text ?: $gal->original_name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    </button>
                    @endforeach
                </div>
            </div>
            @endif

            @if(($settings['show_tags'] ?? true) && !empty($post->tags))
            <div class="flex flex-wrap items-center gap-2 pt-6 border-t border-[#E5E5E0]">
                <span class="text-[12px] font-semibold uppercase tracking-wide text-[#777777] mr-2">Tags:</span>
                @foreach($post->tags as $t)
                    <a href="{{ route('public.blogs.index', ['tag' => $t]) }}" class="px-3 py-1 bg-[#F5F5F0] border border-[#080808]/15 hover:border-[#080808] text-[12px] font-medium text-[#080808]">
                        #{{ $t }}
                    </a>
                @endforeach
            </div>
            @endif

            @if($post->show_author_box && $post->author)
            <div class="bg-[#F5F5F0] border border-[#080808]/15 p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center gap-5">
                <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="w-16 h-16 rounded-full object-cover border border-[#080808] shrink-0">
                <div class="space-y-1">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#777777]">About the Correspondent</span>
                    <h3 class="text-[18px] font-bold text-[#080808]">{{ $post->author->name }}</h3>
                    <p class="text-[13px] font-medium text-[#333333]">{{ $post->author->role_title ?: 'Fmmedia Editorial Staff' }}</p>
                    @if($post->author->bio)
                        <p class="text-[14px] text-[#525252] leading-relaxed pt-1">{{ $post->author->bio }}</p>
                    @endif
                </div>
            </div>
            @endif

            @if(($settings['show_related_posts'] ?? true) && $relatedPosts->isNotEmpty())
            <div class="pt-12 border-t-2 border-[#080808] space-y-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-display text-[36px] leading-none uppercase text-[#080808]">MORE FROM THE JOURNAL</h2>
                    <a href="{{ route('public.blogs.index') }}" class="text-[13px] font-semibold uppercase text-[#080808] editorial-underline-dark">All stories</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($relatedPosts as $rel)
                    <a href="{{ route('public.blogs.show', $rel->slug) }}"
                       class="group bg-[#F5F5F0] border border-[#080808]/12 hover:border-[#080808] p-6 block transition-colors">
                        <span class="text-[11px] font-semibold uppercase tracking-wide text-[#777777]">{{ $rel->format_label ?: ($rel->category->name ?? 'Journal') }} &bull; {{ $rel->read_time_minutes }} min read</span>
                        <h3 class="font-display text-[25px] leading-tight uppercase text-[#080808] mt-1.5 group-hover:underline decoration-[#F5F500] decoration-4 underline-offset-4">{{ $rel->title }}</h3>
                        <p class="text-[13px] text-[#525252] line-clamp-2 mt-2">{{ $rel->excerpt }}</p>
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
                <button type="button" @click="lightboxSrc = null" aria-label="Close gallery photo" class="absolute -top-4 -right-4 w-9 h-9 bg-[#FFFFFF] text-[#080808] border border-[#080808]/20 inline-flex items-center justify-center shadow-lg">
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
