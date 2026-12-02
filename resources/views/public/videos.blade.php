@extends('layouts.public')

@section('title', $site['site_videos_title_main'] . ' ' . $site['site_videos_title_accent'] . ' — ' . $site['company_name'])

@section('content')
@php
    $videoPayloads = $videos->map(fn ($vid) => [
        'title' => $vid->title,
        'client' => $vid->client_name ?: $site['company_name'],
        'category' => $vid->category_label,
        'is_reel' => str_contains(strtolower((string) $vid->category_label), 'reel') || (bool) $vid->mediaAsset?->is_reel,
        'description' => $vid->description,
        'duration' => $vid->duration,
        'url' => $vid->resolved_video_url,
        'embed' => $vid->youtube_embed_url,
        'thumb' => $vid->resolved_thumbnail_url,
    ])->values()->all();
@endphp
<div x-data="publicVideosGallery()" @keydown.escape.window="activeVideo = null" class="bg-pub-bg text-pub-on-bg">

    <!-- Editorial Admin-Themed Header -->
    <section class="pt-10 sm:pt-16 pb-12 sm:pb-16">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div>
                    <h1 class="font-display text-[64px] sm:text-[96px] lg:text-[118px] leading-[0.86] uppercase text-pub-on-bg">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_videos_title_main'] }} <span class="italic">{{ $site['site_videos_title_accent'] }}</span></span>
                        </span>
                    </h1>
                </div>

                <form action="{{ route('public.videos') }}" method="GET" data-reveal="slide-left" data-delay="140" class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search videos" class="px-4 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[14px] placeholder:text-[#777777] focus:outline-none sm:w-56">
                    <select name="category" onchange="this.form.submit()" class="px-4 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[14px] focus:outline-none sm:w-auto">
                        <option value="">All formats</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-6 min-h-[44px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[13px] font-semibold uppercase tracking-wide transition-opacity">Filter</button>
                </form>
            </div>

            @if($categories->isNotEmpty())
            <div class="flex items-center gap-7 overflow-x-auto pb-1 border-b border-pub-on-bg/15 text-[13px] font-semibold" data-reveal="fade" data-delay="200">
                <a href="{{ route('public.videos', array_filter(['search' => request('search')])) }}"
                   class="pb-3 border-b-2 transition-colors whitespace-nowrap {{ !request('category') ? 'border-pub-on-bg text-pub-on-bg' : 'border-transparent text-pub-on-bg/60 hover:text-pub-on-bg' }}">
                    All formats
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('public.videos', array_filter(['category' => $cat, 'search' => request('search')])) }}"
                       class="pb-3 border-b-2 transition-colors whitespace-nowrap {{ request('category') === $cat ? 'border-pub-on-bg text-pub-on-bg' : 'border-transparent text-pub-on-bg/60 hover:text-pub-on-bg' }}">
                        {{ $cat }}
                    </a>
                @endforeach
            </div>
            @endif
        </div>
    </section>

    <!-- Secondary Black Screening Stage -->
    <section class="bg-[#151515] text-white py-16 sm:py-24 min-h-[60vh]">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-12">
            @if($videos->isEmpty())
                <div class="p-12 bg-[#080808] border border-white/10 text-center space-y-3" data-reveal="scale">
                    <p class="font-display text-[32px] uppercase text-white">No videos matched</p>
                    <a href="{{ route('public.videos') }}" class="inline-block text-[13px] font-semibold uppercase text-[#F5F500] editorial-underline-yellow">Show all videos</a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($videos as $vid)
                    @php
                        $hasDirectMp4 = $vid->resolved_video_url && !$vid->youtube_embed_url && preg_match('/\.(mp4|webm|mov|m4v|ogg)(\?|$)/i', $vid->resolved_video_url);
                        $hasVidPoster = !empty($vid->thumbnail_url) || $vid->thumbnailAsset !== null || ($vid->mediaAsset?->thumbnail_path !== null);
                    @endphp
                    <article data-reveal="scale"
                             data-stagger="{{ $loop->index % 3 }}"
                             @mouseenter="previewEnter($el)"
                             @mouseleave="previewLeave($el)"
                             class="group bg-[#080808] border border-white/10 hover:border-[#F5F500] transition-colors overflow-hidden flex flex-col">
                        <button type="button" @click="openVideo(videos[{{ $loop->index }}])" class="relative aspect-video w-full bg-black overflow-hidden text-left media-zoom-wrap">
                            @if($hasDirectMp4)
                                <video data-hover-preview
                                       src="{{ $vid->resolved_video_url }}"
                                       @if($hasVidPoster && $vid->resolved_thumbnail_url) poster="{{ $vid->resolved_thumbnail_url }}" @endif
                                       muted loop playsinline preload="metadata"
                                       class="w-full h-full object-cover opacity-85 group-hover:opacity-100"></video>
                            @elseif($vid->resolved_thumbnail_url)
                                <img src="{{ $vid->resolved_thumbnail_url }}" alt="{{ $vid->title }}" loading="lazy" class="w-full h-full object-cover opacity-85 group-hover:opacity-100">
                            @endif

                            <span class="absolute inset-0 flex items-center justify-center bg-black/20 group-hover:bg-black/0 transition-colors">
                                <span class="w-12 h-12 bg-pub-bg text-pub-on-bg border border-white/15 flex items-center justify-center transition-transform duration-300 group-hover:scale-110">
                                    <i data-lucide="play" class="w-5 h-5 ml-0.5"></i>
                                </span>
                            </span>
                        </button>

                        <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-[12px] font-semibold text-white/60">
                                    <span class="text-[#F5F500] uppercase tracking-wide">{{ $vid->category_label }}</span>
                                    @if($vid->duration)<span class="tabular-nums">{{ $vid->duration }}</span>@endif
                                </div>
                                <h2 class="font-display text-[26px] leading-tight uppercase text-white group-hover:text-[#F5F500] transition-colors">{{ $vid->title }}</h2>
                                @if($vid->description)
                                    <p class="text-[13px] text-white/65 line-clamp-2 leading-relaxed">{{ $vid->description }}</p>
                                @endif
                            </div>

                            @if($vid->client_name)
                                <div class="pt-3 border-t border-white/10 text-[12px] font-medium text-white/60">
                                    Desk: <span class="text-white">{{ $vid->client_name }}</span>
                                </div>
                            @endif
                        </div>
                    </article>
                    @endforeach
                </div>

                @if($videos->hasPages())
                    <div class="pt-4 bg-[#FFFFFF] text-[#080808] p-4">{{ $videos->links() }}</div>
                @endif
            @endif
        </div>
    </section>

    <!-- Video Theater Player Modal -->
    <template x-teleport="body">
        <div x-show="activeVideo"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             class="fixed inset-0 w-screen h-[100dvh] z-50 bg-[#080808]/92 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto"
             @click.self="activeVideo = null">
            <div class="bg-[#080808] text-white border border-[#F5F500]/40 w-full my-auto max-h-[90dvh] overflow-y-auto shadow-2xl"
                 :class="activeVideo && activeVideo.is_reel ? 'max-w-[440px]' : 'max-w-3xl'"
                 x-show="activeVideo"
                 x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100">
            <template x-if="activeVideo">
                <div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3.5 border-b border-white/15">
                        <div>
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-[#F5F500]" x-text="activeVideo.category"></span>
                            <h3 class="font-display text-[22px] leading-tight uppercase text-white" x-text="activeVideo.title"></h3>
                        </div>
                        <button type="button" @click="activeVideo = null" aria-label="Close video" class="w-9 h-9 inline-flex items-center justify-center shrink-0 bg-pub-bg text-pub-on-bg border border-white/25 hover:opacity-85 transition-opacity cursor-pointer">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 6 6 18"></path>
                                <path d="m6 6 12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="bg-black flex items-center justify-center relative" :class="activeVideo.is_reel ? 'aspect-[9/16] max-h-[72vh] mx-auto' : 'aspect-video'">
                        <template x-if="activeVideo.embed">
                            <iframe :src="activeVideo.embed + '?autoplay=1'" class="w-full h-full" allowfullscreen allow="autoplay; encrypted-media"></iframe>
                        </template>
                        <template x-if="!activeVideo.embed && isDirectVideo(activeVideo.url) && !videoError">
                            <video :src="activeVideo.url"
                                   :poster="activeVideo.thumb && !isDirectVideo(activeVideo.thumb) ? activeVideo.thumb : ''"
                                   preload="auto"
                                   controls
                                   autoplay
                                   playsinline
                                   x-on:loadeddata="videoError = false"
                                   x-on:error="videoError = true"
                                   class="w-full h-full"></video>
                        </template>
                        <template x-if="!activeVideo.embed && (videoError || !isDirectVideo(activeVideo.url))">
                            <div class="relative w-full h-full flex items-center justify-center">
                                <template x-if="activeVideo.thumb && !isDirectVideo(activeVideo.thumb)">
                                    <img :src="activeVideo.thumb" :alt="activeVideo.title" class="w-full h-full object-cover opacity-70">
                                </template>
                                <a :href="activeVideo.url || '#'" target="_blank" rel="noopener noreferrer" class="relative z-10 px-6 py-3 bg-pub-bg text-pub-on-bg border border-white/25 font-semibold uppercase text-[13px]">
                                    Open video stream
                                </a>
                            </div>
                        </template>
                    </div>
                    <template x-if="activeVideo.description">
                        <div class="px-5 py-4 text-[13px] text-white/75" x-text="activeVideo.description"></div>
                    </template>
                </div>
            </template>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
    function publicVideosGallery() {
        return {
            activeVideo: null,
            videoError: false,
            videos: @json($videoPayloads),
            isDirectVideo(url) {
                return Boolean(url && /\.(mp4|webm|mov|m4v|ogg)(\?|$)/i.test(url));
            },
            openVideo(v) {
                if (!v) return;
                this.videoError = false;
                this.activeVideo = v;
                this.$nextTick(() => { window.initLucide?.(); });
            },
            previewEnter(cardEl) {
                const v = cardEl.querySelector('video[data-hover-preview]');
                if (v) v.play().catch(() => {});
            },
            previewLeave(cardEl) {
                const v = cardEl.querySelector('video[data-hover-preview]');
                if (v) { v.pause(); v.currentTime = 0; }
            }
        };
    }
</script>
@endpush
