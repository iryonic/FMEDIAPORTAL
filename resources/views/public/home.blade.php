@extends('layouts.public')

@section('title', $companyName . ' — Creative Media & Production Studio')

@section('content')
@php
    $heroStill = filled($site['site_hero_image']) ? $site['site_hero_image'] : asset('images/studio-hero.jpg');
    $customHeroVideoUrl = trim((string) ($site['site_hero_video_url'] ?? ''));

    $heroVideo = $videos->first(fn ($v) => $v->resolved_video_url && !$v->youtube_embed_url) ?? $videos->first();
    $effectiveHeroVideoUrl = $customHeroVideoUrl !== ''
        ? $customHeroVideoUrl
        : ($heroVideo && !$heroVideo->youtube_embed_url ? $heroVideo->resolved_video_url : null);

    $heroVideoPayload = $customHeroVideoUrl !== ''
        ? [
            'title' => $companyName . ' Showreel',
            'client' => $companyName,
            'category' => 'Showreel',
            'is_reel' => false,
            'description' => $site['site_hero_subtitle'],
            'duration' => '',
            'url' => $customHeroVideoUrl,
            'embed' => null,
            'thumb' => $heroStill,
        ]
        : ($heroVideo ? [
            'title' => $heroVideo->title,
            'client' => $heroVideo->client_name ?: $companyName,
            'category' => $heroVideo->category_label,
            'is_reel' => str_contains(strtolower((string) $heroVideo->category_label), 'reel') || (bool) $heroVideo->mediaAsset?->is_reel,
            'description' => $heroVideo->description,
            'duration' => $heroVideo->duration,
            'url' => $heroVideo->resolved_video_url,
            'embed' => $heroVideo->youtube_embed_url,
            'thumb' => $heroVideo->resolved_thumbnail_url,
        ] : null);

    $studioImgs = $studioAssets->map(fn ($m) => $m->url)->filter()->values();
    $imgOverlap = filled($site['site_hero_overlap_image']) ? $site['site_hero_overlap_image'] : ($studioImgs->get(0) ?? $heroStill);
    $imgAbout = filled($site['site_about_image']) ? $site['site_about_image'] : ($studioImgs->get(2) ?? $studioImgs->get(0) ?? $heroStill);
    $imgStudioMain = filled($site['site_studio_main_image']) ? $site['site_studio_main_image'] : $heroStill;
    $imgStudioOverlap = filled($site['site_studio_overlap_image']) ? $site['site_studio_overlap_image'] : ($studioImgs->get(1) ?? '');

    $serviceFallbacks = [
        $videos->first()?->resolved_thumbnail_url ?? $studioImgs->get(1) ?? $heroStill,
        $portfolioProjects->first()?->resolved_cover_url ?? $studioImgs->get(0) ?? $heroStill,
        $blogs->first()?->resolved_cover_url ?? $studioImgs->get(2) ?? $heroStill,
    ];

    $processFallbacks = [
        $studioImgs->get(0) ?? $heroStill,
        $studioImgs->get(1) ?? $heroStill,
        $heroStill,
        $studioImgs->get(2) ?? $heroStill,
    ];

    $configuredTestimonials = $site['client_testimonials'] ?? [];
    if (is_array($configuredTestimonials) && count($configuredTestimonials) > 0) {
        $highlightSlides = collect($configuredTestimonials)->map(fn ($t) => [
            'quote' => $t['quote'] ?? '',
            'author' => $t['name'] ?? '',
            'role' => $t['role'] ?? '',
            'context' => $t['company'] ?? '',
        ])->filter(fn ($t) => filled($t['quote']))->values()->all();
    } else {
        $highlightSlides = $portfolioProjects->map(fn ($p) => [
            'quote' => $p->summary,
            'author' => $p->author?->name ?? $companyName,
            'role' => $p->author?->role_title ?: ($p->discipline . ' Lead'),
            'context' => ($p->client_name ?: $companyName) . ($p->metrics_highlight ? ' — ' . $p->metrics_highlight : ''),
        ])->values()->all();
    }

    $projectPayloads = $portfolioProjects->map(fn ($proj) => [
        'title' => $proj->title,
        'client' => $proj->client_name ?: $companyName,
        'discipline' => $proj->discipline,
        'summary' => $proj->summary,
        'deliverables' => $proj->deliverables,
        'metrics' => $proj->metrics_highlight,
        'cover' => $proj->resolved_cover_url,
    ])->values()->all();

    $videoPayloads = $videos->take(3)->map(fn ($vid) => [
        'title' => $vid->title,
        'client' => $vid->client_name ?: $companyName,
        'category' => $vid->category_label,
        'is_reel' => str_contains(strtolower((string) $vid->category_label), 'reel') || (bool) $vid->mediaAsset?->is_reel,
        'description' => $vid->description,
        'duration' => $vid->duration,
        'url' => $vid->resolved_video_url,
        'embed' => $vid->youtube_embed_url,
        'thumb' => $vid->resolved_thumbnail_url,
    ])->values()->all();
@endphp

<div x-data="publicHomeShowcase()" @keydown.escape.window="activeVideo = null; activeProject = null" class="overflow-x-clip">

    <!-- =====================================================================
         01. CINEMATIC HERO / COMPANY INTRODUCTION
         ===================================================================== -->
    <section class="relative bg-pub-bg text-pub-on-bg pt-8 sm:pt-12 lg:pt-14 pb-20 sm:pb-28">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

                <!-- Left: Oversized Condensed Typography & Company Intro -->
                <div class="lg:col-span-6 relative z-20 space-y-6 lg:pr-6">
                    <div class="space-y-3">
                        <div data-reveal="up" data-delay="40" class="flex items-center gap-3 text-[13px] font-semibold tracking-wide uppercase text-pub-on-bg/85">
                            <span class="w-2.5 h-2.5 bg-pub-on-bg" aria-hidden="true"></span>
                            <span>{{ $companyName }}</span>
                        </div>
                        <div data-reveal="line" data-delay="100" class="h-[2px] w-16 bg-pub-on-bg"></div>
                    </div>

                    <h1 class="font-display text-[64px] sm:text-[96px] lg:text-[116px] xl:text-[138px] leading-[0.87] uppercase text-pub-on-bg">
                        <span class="reveal-mask" data-reveal="mask" data-delay="130">
                            <span class="reveal-mask-line">{{ $site['site_hero_line_1'] }}</span>
                        </span>
                        <span class="reveal-mask" data-reveal="mask" data-delay="230">
                            <span class="reveal-mask-line">{{ $site['site_hero_line_2'] }}</span>
                        </span>
                        <span class="reveal-mask" data-reveal="mask" data-delay="330">
                            <span class="reveal-mask-line italic">{{ $site['site_hero_line_3'] }}</span>
                        </span>
                    </h1>

                    <p data-reveal="up" data-delay="430" class="text-[16px] sm:text-[18px] text-pub-on-bg/80 leading-relaxed max-w-[44ch] font-medium">
                        {{ $site['site_hero_subtitle'] }}
                    </p>

                    <div data-reveal="scale" data-delay="520" class="flex flex-wrap items-center gap-3.5 pt-2">
                        <a href="#services"
                           @click.prevent="document.getElementById('services')?.scrollIntoView({ behavior: 'smooth' })"
                           class="inline-flex items-center gap-2.5 px-6 min-h-[48px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[14px] font-semibold uppercase tracking-wide transition-[opacity,transform] link-arrow-shift">
                            <span>{{ $site['site_hero_cta_primary'] }}</span>
                            <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                        </a>

                        @if($heroVideoPayload)
                            <button type="button"
                                    @click="openVideo(heroVideo)"
                                    class="inline-flex items-center gap-2.5 px-6 min-h-[48px] bg-[#FFFFFF] hover:bg-[#F5F5F0] text-[#080808] border border-[#080808] text-[14px] font-semibold uppercase tracking-wide transition-colors">
                                <x-ui.icon name="play" class="w-4 h-4" />
                                <span>{{ $site['site_hero_cta_secondary'] }}</span>
                            </button>
                        @else
                            <a href="{{ route('public.work') }}"
                               class="inline-flex items-center gap-2.5 px-6 min-h-[48px] bg-[#FFFFFF] hover:bg-[#F5F5F0] text-[#080808] border border-[#080808] text-[14px] font-semibold uppercase tracking-wide transition-colors">
                                <span>{{ $site['site_hero_cta_secondary'] }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Right / Center: Asymmetric Hero Video Stage + Boundary-Crossing Studio Frame -->
                <div class="lg:col-span-6 relative">
                    <div data-reveal="media" data-delay="180" class="relative aspect-square sm:aspect-[16/11] lg:aspect-[1/1] bg-[#080808] overflow-hidden shadow-[0_30px_80px_rgba(8,8,8,0.22)]">
                        <div data-parallax="14" data-parallax-scale="1.04" class="w-full h-full">
                            @if($effectiveHeroVideoUrl)
                                <video x-ref="heroVideoPlayer"
                                       src="{{ $effectiveHeroVideoUrl }}"
                                       poster="{{ $heroStill }}"
                                       autoplay
                                       muted
                                       loop
                                       playsinline
                                       preload="auto"
                                       @loadeddata="checkHeroAudio()"
                                       class="w-full h-full object-cover"></video>
                            @else
                                <img src="{{ $heroStill }}"
                                     alt="{{ $companyName }} camera crew and studio set"
                                     class="w-full h-full object-cover">
                            @endif
                        </div>

                        <div class="absolute inset-0 bg-gradient-to-t from-[#080808]/55 via-transparent to-transparent pointer-events-none"></div>

                        @if($effectiveHeroVideoUrl)
                        <div class="absolute bottom-4 right-4 z-10 flex items-center gap-2">
                            <button type="button"
                                    @click="toggleHeroSound()"
                                    :title="heroNoAudio ? 'This video file does not contain an audio track' : (heroMuted ? 'Click to unmute video audio' : 'Click to mute video audio')"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 bg-[#080808]/85 hover:bg-[#080808] text-[#F5F500] text-[12px] font-semibold uppercase tracking-wide backdrop-blur-xs transition-colors">
                                <x-ui.icon name="volume-x" class="w-3.5 h-3.5" x-show="heroMuted || heroNoAudio" />
                                <x-ui.icon name="volume-2" class="w-3.5 h-3.5" x-show="!heroMuted && !heroNoAudio" x-cloak />
                                <span x-text="heroNoAudio ? 'Silent Clip (No Audio)' : (heroMuted ? 'Sound Off' : 'Sound On')">Sound Off</span>
                            </button>
                        </div>
                        @endif
                    </div>

                   
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         LATEST ARTICLES (3 newest published blogs directly below hero)
         ===================================================================== -->
    @if($blogs->isNotEmpty())
    <section id="latest-blogs" class="bg-[#FFFFFF] text-[#080808] py-14 sm:py-20 border-y border-[#080808]/10">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4 pb-4 border-b border-[#080808]/12">
                <h2 class="font-display text-[36px] sm:text-[48px] leading-none uppercase text-[#080808]">Latest articles</h2>
                <a href="{{ route('public.blogs.index') }}"
                   class="inline-flex items-center gap-1.5 text-[13px] font-semibold uppercase tracking-wide text-[#080808] editorial-underline-dark link-arrow-shift shrink-0">
                    <span>All articles</span>
                    <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                @foreach($blogs->take(3) as $latestBlog)
                    <a href="{{ route('public.blogs.show', $latestBlog->slug) }}"
                       class="group bg-[#F7F7F3] border border-[#080808]/10 hover:border-[#080808]/45 transition-colors overflow-hidden flex flex-col">
                        <div class="aspect-[16/10] bg-[#141414] overflow-hidden relative flex items-center justify-center">
                            @if($latestBlog->resolved_cover_url)
                                <img src="{{ $latestBlog->resolved_cover_url }}"
                                     alt="{{ $latestBlog->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                            @else
                                <x-ui.icon name="file-text" class="w-7 h-7 text-white/45" />
                            @endif
                            @if($latestBlog->is_breaking)
                                <span class="absolute top-3 left-3 px-2 py-0.5 bg-[#DC2626] text-white text-[10.5px] font-semibold uppercase tracking-wide">Breaking</span>
                            @endif
                        </div>

                        <div class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex items-center gap-2 text-[12px] text-[#666666]">
                                    <span class="font-medium text-[#080808]">{{ $latestBlog->category->name ?? ($latestBlog->format_label ?? 'Article') }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="tabular-nums">{{ $latestBlog->read_time_minutes }} min read</span>
                                </div>

                                <h3 class="text-[19px] leading-[1.3] font-bold tracking-[-0.01em] text-[#080808] group-hover:underline decoration-[#F5F500] decoration-2 underline-offset-4 line-clamp-2">
                                    {{ $latestBlog->title }}
                                </h3>

                                @if($latestBlog->excerpt)
                                    <p class="text-[14px] text-[#525252] leading-relaxed line-clamp-2">{{ $latestBlog->excerpt }}</p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-[#E5E5E0] flex items-center justify-between text-[12.5px] text-[#666666]">
                                <span>{{ $latestBlog->author->name ?? $companyName }}</span>
                                <span class="tabular-nums">{{ ($latestBlog->published_at ?? $latestBlog->created_at)?->format('M j, Y') }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- =====================================================================
         02. ABOUT THE COMPANY
         ===================================================================== -->
    <section id="about" class="relative bg-pub-bg text-pub-on-bg pt-8 sm:pt-14 pb-20 sm:pb-28">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-0 items-start">

                <div class="lg:col-span-7 space-y-8">
                    <h2 class="font-display text-[52px] sm:text-[78px] lg:text-[96px] leading-[0.88] uppercase text-pub-on-bg">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_about_title_1'] }}</span>
                        </span>
                        <span class="reveal-mask" data-reveal="mask" data-delay="120">
                            <span class="reveal-mask-line underline decoration-[4px] underline-offset-4">{{ $site['site_about_title_2'] }}</span>
                        </span>
                    </h2>

                    <div data-parallax="12" class="w-full lg:w-11/12 aspect-[16/10] overflow-hidden bg-[#151515]">
                        <div data-reveal="media" class="w-full h-full">
                            <img src="{{ $imgAbout }}" alt="{{ $companyName }} creative team" loading="lazy" class="w-full h-full object-cover">
                        </div>
                    </div>
                </div>

                <div data-reveal="slide-left"
                     class="lg:col-span-5 lg:-ml-12 lg:mt-24 bg-[#FFFFFF] text-[#080808] p-8 sm:p-12 lg:p-14 shadow-[0_24px_60px_rgba(8,8,8,0.12)] relative z-20 space-y-6">
                    <p class="font-display text-[22px] tracking-wide uppercase text-[#080808]">{{ $site['site_about_kicker'] }}</p>
                    <p class="text-[17px] sm:text-[19px] font-semibold leading-snug text-[#080808]">
                        {{ $site['site_about_lead'] }}
                    </p>
                    <p class="text-[15px] text-[#525252] leading-relaxed">
                        {{ $site['site_about_body'] }}
                    </p>

                    <div class="pt-4 border-t border-[#E5E5E0] grid grid-cols-2 gap-6 text-[13px]">
                        <div>
                            <span class="block text-[#777777]">{{ $site['site_about_focus_label'] }}</span>
                            <span class="font-semibold text-[#080808] mt-0.5 block">{{ $site['site_about_focus_value'] }}</span>
                        </div>
                        <div>
                            <span class="block text-[#777777]">{{ $site['site_about_workflow_label'] }}</span>
                            <span class="font-semibold text-[#080808] mt-0.5 block">{{ $site['site_about_workflow_value'] }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- =====================================================================
         03. OUR SERVICES ("WHAT WE DO" — Dynamic Asymmetric Composition)
         ===================================================================== -->
    <section id="services" class="relative bg-[#FFFFFF] text-[#080808] pt-20 sm:pt-28 pb-24 sm:pb-32">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-14 sm:space-y-20">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div>
                    <h2 class="font-display text-[56px] sm:text-[84px] lg:text-[104px] leading-[0.88] uppercase text-[#080808]">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_services_title'] }}</span>
                        </span>
                    </h2>
                </div>

                <p data-reveal="up" data-delay="120" class="text-[15px] sm:text-[16px] text-[#525252] max-w-[42ch]">
                    {{ $site['site_services_intro'] }}
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-10 items-start">
                @foreach($site['site_services'] as $service)
                @php
                    [$svcAspect, $svcOffset] = match ($loop->index % 3) {
                        0 => ['aspect-[3/4]', ''],
                        1 => ['aspect-[4/3]', 'lg:mt-20'],
                        default => ['aspect-[4/5]', 'lg:mt-8'],
                    };
                    $svcImage = filled($service['image_url'] ?? '')
                        ? \App\Services\SiteContentManager::normalizeLocalMediaUrl($service['image_url'])
                        : ($serviceFallbacks[$loop->index % 3] ?? $heroStill);
                    $svcLink = \App\Services\SiteContentManager::sanitizeSafeUrl($service['link_url'] ?? '/work') ?? '/work';
                @endphp
                <div class="lg:col-span-4 {{ $svcOffset }} space-y-5 group" data-reveal="up" data-stagger="{{ $loop->index % 3 }}">
                    <a href="{{ $svcLink }}" class="block overflow-hidden {{ $svcAspect }} bg-[#151515]">
                        <div data-reveal="media" data-delay="{{ ($loop->index % 3) * 100 }}" class="w-full h-full media-zoom-wrap">
                            <img src="{{ $svcImage }}" alt="{{ $service['title'] }}" loading="lazy" class="w-full h-full object-cover">
                        </div>
                    </a>
                    <div class="space-y-2 pt-2">
                        <h3 class="font-display text-[32px] leading-none uppercase text-[#080808]">
                            <a href="{{ $svcLink }}" class="editorial-underline-dark">{{ $service['title'] }}</a>
                        </h3>
                        <p class="text-[14px] text-[#525252] leading-relaxed">
                            {{ $service['description'] }}
                        </p>
                        <a href="{{ $svcLink }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold uppercase tracking-wide text-[#080808] pt-1 link-arrow-shift">
                            <span>{{ $service['cta_label'] ?: 'Explore' }}</span>
                            <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- =====================================================================
         04. FEATURED PROJECTS / SELECTED WORK EXHIBITION (Deep Black)
         ===================================================================== -->
    <section id="work" class="relative bg-[#080808] text-white pt-20 sm:pt-28 pb-24 sm:pb-32">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-16 sm:space-y-20">

            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-6 border-b border-white/15 pb-8">
                <div>
                    <h2 class="font-display text-[56px] sm:text-[86px] lg:text-[108px] leading-[0.86] uppercase text-white">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_work_section_title_main'] }} <span class="text-[#F5F500]">{{ $site['site_work_section_title_accent'] }}</span></span>
                        </span>
                    </h2>
                </div>

                <a href="{{ route('public.work') }}" data-reveal="slide-left" class="inline-flex items-center gap-2 text-[14px] font-semibold uppercase tracking-wide text-[#F5F500] editorial-underline-yellow link-arrow-shift self-start sm:self-auto">
                    <span>{{ $site['site_work_section_cta'] }}</span>
                    <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                </a>
            </div>

            @if($portfolioProjects->isEmpty())
                <div class="p-12 bg-[#151515] border border-white/10 text-center text-white/70">
                    Published news features and special reports will appear here automatically.
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                    @foreach($portfolioProjects as $proj)
                    @php
                        [$colClasses, $aspectClass, $parallaxAmt] = match ($loop->index) {
                            0 => ['lg:col-span-8', 'aspect-[16/10]', '12'],
                            1 => ['lg:col-span-4 lg:mt-20', 'aspect-[4/5]', '-14'],
                            2 => ['lg:col-span-5 lg:-mt-8', 'aspect-[4/3]', '10'],
                            default => ['lg:col-span-7 lg:mt-8', 'aspect-[16/9]', '-10'],
                        };
                    @endphp
                    <article data-reveal="scale" data-stagger="{{ $loop->index % 2 }}" class="{{ $colClasses }} group">
                        <button type="button" @click="openProject(projects[{{ $loop->index }}])" class="text-left w-full block space-y-4">
                            <div data-parallax="{{ $parallaxAmt }}" class="relative {{ $aspectClass }} w-full overflow-hidden bg-[#151515]">
                                <div data-reveal="media" class="w-full h-full media-zoom-wrap">
                                    @if($proj->resolved_cover_url)
                                        <img src="{{ $proj->resolved_cover_url }}" alt="{{ $proj->title }}" loading="lazy" class="w-full h-full object-cover opacity-90 group-hover:opacity-100">
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pt-1">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2.5 text-[12px] font-semibold uppercase tracking-wide text-[#F5F500]">
                                        <span>{{ $proj->client_name ?: $companyName }}</span>
                                        <span class="text-white/35">/</span>
                                        <span class="text-white/70">{{ $proj->discipline }}</span>
                                    </div>
                                    <h3 class="font-display text-[32px] sm:text-[38px] leading-[0.95] text-white group-hover:text-[#F5F500] transition-colors uppercase">
                                        {{ $proj->title }}
                                    </h3>
                                </div>
                                @if($proj->metrics_highlight)
                                    <span class="text-[13px] font-medium text-white/75 shrink-0 pb-1">{{ $proj->metrics_highlight }}</span>
                                @endif
                            </div>
                        </button>
                    </article>
                    @endforeach
                </div>
            @endif

            @if($videos->isNotEmpty())
            <div class="pt-14 border-t border-white/15 space-y-8">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <h3 class="font-display text-[40px] sm:text-[52px] leading-none uppercase text-white" data-reveal="up">{{ $site['site_videos_section_title'] }}</h3>
                    <a href="{{ route('public.videos') }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold uppercase tracking-wide text-[#F5F500] editorial-underline-yellow link-arrow-shift">
                        <span>{{ $site['site_videos_section_cta'] }}</span>
                        <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($videos->take(3) as $vid)
                    @php
                        $hasDirectMp4 = $vid->resolved_video_url && !$vid->youtube_embed_url && preg_match('/\.(mp4|webm|mov|m4v|ogg)(\?|$)/i', $vid->resolved_video_url);
                        $hasVidPoster = !empty($vid->thumbnail_url) || $vid->thumbnailAsset !== null || ($vid->mediaAsset?->thumbnail_path !== null);
                    @endphp
                    <article data-reveal="scale"
                             data-stagger="{{ $loop->index }}"
                             @mouseenter="previewEnter($el)"
                             @mouseleave="previewLeave($el)"
                             class="group bg-[#151515] border border-white/10 hover:border-[#F5F500] transition-colors overflow-hidden flex flex-col">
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

                            <span class="absolute inset-0 flex items-center justify-center bg-black/25 group-hover:bg-black/5 transition-colors">
                                <span class="w-12 h-12 bg-pub-bg text-pub-on-bg border border-white/15 flex items-center justify-center transition-transform duration-300 group-hover:scale-110">
                                    <x-ui.icon name="play" class="w-5 h-5 ml-0.5" />
                                </span>
                            </span>
                        </button>
                        <div class="p-5 space-y-1.5">
                            <div class="flex items-center justify-between text-[12px] font-semibold text-white/60">
                                <span class="text-[#F5F500] uppercase tracking-wide">{{ $vid->category_label }}</span>
                                @if($vid->duration)<span class="tabular-nums">{{ $vid->duration }}</span>@endif
                            </div>
                            <h4 class="font-display text-[24px] leading-tight text-white group-hover:text-[#F5F500] transition-colors uppercase">{{ $vid->title }}</h4>
                        </div>
                    </article>
                    @endforeach
                </div>
            </div>
            @endif

        </div>
    </section>

    <!-- =====================================================================
         05. COMPANY STATISTICS — BOLD NUMERICAL BAND
         ===================================================================== -->
    <section class="bg-pub-bg text-pub-on-bg pt-20 sm:pt-28 pb-16 sm:pb-24 border-b border-pub-on-bg/15">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-10">
            <h2 class="font-display text-[40px] sm:text-[56px] leading-none uppercase text-pub-on-bg" data-reveal="up">{{ $site['site_stats_title'] }}</h2>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 sm:gap-12 pt-4">
                @php
                    $statItems = [
                        ['value' => $stats['projects'], 'label' => $site['site_stat_1_label']],
                        ['value' => $stats['videos'], 'label' => $site['site_stat_2_label']],
                        ['value' => $stats['campaigns'], 'label' => $site['site_stat_3_label']],
                        ['value' => $stats['channels'], 'label' => $site['site_stat_4_label']],
                    ];
                @endphp
                @foreach($statItems as $st)
                <div data-reveal="scale" data-stagger="{{ $loop->index }}" class="border-t-2 border-pub-on-bg pt-5 space-y-2">
                    <span data-countup="{{ $st['value'] }}" class="font-display text-[68px] sm:text-[96px] lg:text-[116px] leading-[0.85] text-pub-on-bg block tabular-nums">{{ $st['value'] }}</span>
                    <span class="inline-block bg-[#FFFFFF] text-[#080808] px-2.5 py-1 text-[12px] font-semibold uppercase tracking-wide">{{ $st['label'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- =====================================================================
         06. OUR CREATIVE PROCESS — DYNAMIC STAGES ON OFF-WHITE
         ===================================================================== -->
    <section class="bg-[#F5F5F0] text-[#080808] py-20 sm:py-28">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-14">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <h2 class="font-display text-[54px] sm:text-[80px] leading-[0.88] uppercase text-[#080808]">
                    <span class="reveal-mask" data-reveal="mask">
                        <span class="reveal-mask-line">{{ $site['site_process_title_1'] }}</span>
                    </span>
                    <span class="reveal-mask" data-reveal="mask" data-delay="120">
                        <span class="reveal-mask-line">{{ $site['site_process_title_2'] }}</span>
                    </span>
                </h2>
                <p data-reveal="up" data-delay="140" class="text-[15px] text-[#525252] max-w-[40ch]">
                    {{ $site['site_process_intro'] }}
                </p>
            </div>

            <div data-reveal="line" class="h-[2px] w-full bg-[#080808]/20"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-6 items-start">
                @foreach($site['site_process_stages'] as $stage)
                @php
                    [$stageAspect, $stageOffset] = match ($loop->index % 4) {
                        0 => ['aspect-[4/3]', ''],
                        1 => ['aspect-[3/4]', 'lg:mt-12'],
                        2 => ['aspect-[16/10]', ''],
                        default => ['aspect-[4/5]', 'lg:mt-12'],
                    };
                    $stageImg = filled($stage['image_url'] ?? '')
                        ? $stage['image_url']
                        : ($processFallbacks[$loop->index % 4] ?? $heroStill);
                @endphp
                <div data-reveal="up" data-stagger="{{ $loop->index % 4 }}" class="space-y-4 {{ $stageOffset }}">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 bg-[#080808] text-[#F5F500] font-display text-[20px] flex items-center justify-center">{{ $stage['num'] }}</span>
                        <div class="h-px flex-1 bg-[#080808]/20"></div>
                    </div>

                    <div class="{{ $stageAspect }} w-full overflow-hidden bg-[#151515]">
                        <div data-reveal="media" data-delay="{{ ($loop->index % 4) * 80 }}" class="w-full h-full media-zoom-wrap">
                            <img src="{{ $stageImg }}" alt="{{ $stage['title'] }}" loading="lazy" class="w-full h-full object-cover">
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-1">
                        <h3 class="font-display text-[26px] leading-none uppercase text-[#080808]">{{ $stage['title'] }}</h3>
                        <p class="text-[13px] sm:text-[14px] text-[#525252] leading-relaxed">{{ $stage['description'] }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- =====================================================================
         07. CLIENT TESTIMONIALS / STUDIO IMPACT SWITCHER
         ===================================================================== -->
    @if(count($highlightSlides) > 0)
    <section class="bg-pub-bg py-16 sm:py-24">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16">
            <div data-reveal="scale" class="bg-[#151515] text-white p-8 sm:p-14 lg:p-20 grid grid-cols-1 lg:grid-cols-12 gap-10 items-end">
                <div class="lg:col-span-4 space-y-5">
                    <h2 class="font-display text-[48px] sm:text-[64px] leading-[0.88] uppercase text-white">
                        {{ $site['site_testimonials_title'] }}
                    </h2>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="button" @click="prevSlide()" aria-label="Previous highlight" class="w-11 h-11 bg-pub-bg hover:bg-white text-pub-on-bg hover:text-[#080808] border border-white/15 flex items-center justify-center transition-colors">
                            <x-ui.icon name="arrow-left" class="w-5 h-5" />
                        </button>
                        <button type="button" @click="nextSlide()" aria-label="Next highlight" class="w-11 h-11 bg-pub-bg hover:bg-white text-pub-on-bg hover:text-[#080808] border border-white/15 flex items-center justify-center transition-colors">
                            <x-ui.icon name="arrow-right" class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-8 min-h-[190px] flex flex-col justify-between gap-6 border-t lg:border-t-0 lg:border-l border-white/15 pt-8 lg:pt-0 lg:pl-12">
                    <template x-if="currentSlide">
                        <div class="space-y-6">
                            <p class="text-[20px] sm:text-[26px] font-medium leading-relaxed text-white" x-text="'“' + currentSlide.quote + '”'"></p>
                            <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-white/10">
                                <div>
                                    <span class="block text-[15px] font-semibold text-[#F5F500]" x-text="currentSlide.author"></span>
                                    <span class="block text-[13px] text-white/65" x-text="currentSlide.role"></span>
                                </div>
                                <span class="text-[13px] font-medium text-white/85" x-text="currentSlide.context"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- =====================================================================
         08. BEHIND THE CREATION / OUR NEWSROOM + EDITORIAL JOURNAL
         ===================================================================== -->
    @php
        $studioCustomMembers = collect($site['studio_team_members'] ?? [])
            ->filter(fn ($m) => is_array($m) && filled($m['name'] ?? ''))
            ->values();
        $studioHighlights = collect($site['studio_highlights'] ?? [])
            ->filter(fn ($h) => is_array($h) && (filled($h['label'] ?? '') || filled($h['value'] ?? '')))
            ->values();
        $showStudioTeam = ($site['site_studio_show_team'] ?? '1') !== '0';
        $showStudioJournal = ($site['site_studio_show_journal'] ?? '1') !== '0';
        $teamAvatarByName = $teamMembers->mapWithKeys(fn ($member) => [
            mb_strtolower(trim((string) $member->name)) => $member->local_avatar_url,
        ]);
        $resolvedTeamRows = $studioCustomMembers->isNotEmpty()
            ? $studioCustomMembers->map(function ($m) use ($teamAvatarByName) {
                $customAvatar = filled($m['avatar_url'] ?? '')
                    ? \App\Services\SiteContentManager::normalizeLocalMediaUrl($m['avatar_url'])
                    : null;
                $matchedAvatar = $teamAvatarByName->get(mb_strtolower(trim((string) ($m['name'] ?? ''))));

                return [
                    'name' => $m['name'],
                    'role' => $m['role'] ?: 'Editorial Contributor',
                    'avatar_url' => $customAvatar ?: $matchedAvatar,
                ];
            })
            : $teamMembers->take(4)->map(fn ($member) => [
                'name' => $member->name,
                'role' => $member->role_title ?: 'Editorial Producer',
                'avatar_url' => $member->local_avatar_url,
            ]);
    @endphp
    <section id="studio" class="bg-pub-bg text-pub-on-bg pt-8 sm:pt-14 pb-24 sm:pb-32">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-7 space-y-3">
                    @if(filled($site['site_studio_kicker'] ?? ''))
                        <div data-reveal="up" class="flex items-center gap-2.5 text-[12px] font-semibold uppercase tracking-wide text-pub-on-bg/80">
                            <span class="w-2 h-2 bg-pub-on-bg" aria-hidden="true"></span>
                            <span>{{ $site['site_studio_kicker'] }}</span>
                        </div>
                    @endif
                    <h2 class="font-display text-[60px] sm:text-[88px] lg:text-[112px] leading-[0.86] uppercase text-pub-on-bg">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_studio_title_1'] }}</span>
                        </span>
                        <span class="reveal-mask" data-reveal="mask" data-delay="120">
                            <span class="reveal-mask-line">{{ $site['site_studio_title_2'] }}</span>
                        </span>
                    </h2>
                </div>
                <div class="lg:col-span-5 pb-2 space-y-4" data-reveal="up" data-delay="140">
                    <p class="text-[15px] sm:text-[16px] text-pub-on-bg/85 leading-relaxed font-medium">
                        {{ $site['site_studio_intro'] }}
                    </p>
                    @if(filled($site['site_studio_body'] ?? ''))
                        <p class="text-[14px] text-pub-on-bg/75 leading-relaxed">
                            {{ $site['site_studio_body'] }}
                        </p>
                    @endif
                    @php
                        $studioCtaSafeUrl = \App\Services\SiteContentManager::sanitizeSafeUrl($site['site_studio_cta_url'] ?? '');
                    @endphp
                    @if(filled($site['site_studio_cta_label'] ?? '') && filled($studioCtaSafeUrl))
                        <div class="pt-1">
                            <a href="{{ $studioCtaSafeUrl }}"
                               class="inline-flex items-center gap-2 px-5 min-h-[42px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[13px] font-semibold uppercase tracking-wide transition-[opacity,transform] link-arrow-shift">
                                <span>{{ $site['site_studio_cta_label'] }}</span>
                                <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-7 relative space-y-5">
                    <div>
                        <div data-parallax="12" class="aspect-[16/10] w-full overflow-hidden bg-[#080808]">
                            <div data-reveal="media" class="w-full h-full">
                                <img src="{{ $imgStudioMain }}" alt="{{ $site['site_studio_main_caption'] ?: ($site['site_studio_title_1'] . ' ' . $site['site_studio_title_2']) }}" loading="lazy" class="w-full h-full object-cover">
                            </div>
                        </div>

                    
                    </div>

                    @if(filled($site['site_studio_main_caption'] ?? '') || $studioHighlights->isNotEmpty())
                        <div class="space-y-4 pt-1">
                            @if(filled($site['site_studio_main_caption'] ?? ''))
                                <p data-reveal="fade" class="text-[12px] font-medium text-pub-on-bg/70">{{ $site['site_studio_main_caption'] }}</p>
                            @endif

                            @if($studioHighlights->isNotEmpty())
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-pub-on-bg/15">
                                    @foreach($studioHighlights as $hl)
                                        <div data-reveal="up" data-stagger="{{ $loop->index % 2 }}" class="space-y-1">
                                            @if(filled($hl['label'] ?? ''))
                                                <span class="text-[11px] font-semibold uppercase tracking-wide text-pub-on-bg/65 block">{{ $hl['label'] }}</span>
                                            @endif
                                            @if(filled($hl['value'] ?? ''))
                                                <p class="text-[14px] font-semibold text-pub-on-bg">{{ $hl['value'] }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                @if(($showStudioTeam && $resolvedTeamRows->isNotEmpty()) || ($showStudioJournal && $blogs->isNotEmpty()))
                <div class="lg:col-span-5 bg-[#FFFFFF] p-7 sm:p-10 space-y-8 shadow-[0_24px_60px_rgba(8,8,8,0.1)]" data-reveal="slide-left">
                    @if($showStudioTeam && $resolvedTeamRows->isNotEmpty())
                    <div class="space-y-4">
                        <h3 class="font-display text-[26px] leading-none uppercase text-[#080808]">{{ $site['site_studio_team_title'] }}</h3>
                        <div class="space-y-3">
                            @foreach($resolvedTeamRows as $member)
                            <div class="flex items-center gap-3.5 pt-3 border-t border-[#E5E5E0] first:border-t-0 first:pt-0">
                                @if(!empty($member['avatar_url']))
                                    <img src="{{ $member['avatar_url'] }}" alt="{{ $member['name'] }}" loading="lazy" class="w-10 h-10 rounded-full object-cover object-center bg-[#080808]/5 border border-[#080808]/15 shrink-0">
                                @else
                                    <span class="w-10 h-10 rounded-full bg-[#080808] text-[#F5F500] font-display text-[18px] flex items-center justify-center shrink-0">
                                        {{ mb_strtoupper(mb_substr(trim($member['name']), 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <span class="text-[14px] font-semibold text-[#080808] block truncate">{{ $member['name'] }}</span>
                                    <span class="text-[12px] text-[#777777] block truncate">{{ $member['role'] }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    @if($showStudioJournal && $blogs->isNotEmpty())
                    <div class="{{ ($showStudioTeam && $resolvedTeamRows->isNotEmpty()) ? 'pt-6 border-t border-[#080808]/15' : '' }} space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="font-display text-[26px] leading-none uppercase text-[#080808]">{{ $site['site_studio_journal_title'] }}</h3>
                            <a href="{{ route('public.blogs.index') }}" class="text-[12px] font-semibold uppercase tracking-wide text-[#080808] editorial-underline-dark">{{ $site['site_studio_journal_cta'] }}</a>
                        </div>
                        <div class="space-y-3.5">
                            @foreach($blogs as $article)
                            <a href="{{ route('public.blogs.show', $article->slug) }}" class="group block pt-3 border-t border-[#E5E5E0] first:border-t-0 first:pt-0">
                                <div class="flex items-center justify-between text-[12px] font-medium text-[#777777]">
                                    <span>{{ $article->category->name ?? 'News & Guides' }}</span>
                                    <span>{{ $article->read_time_minutes }} min read</span>
                                </div>
                                <span class="text-[15px] font-semibold text-[#080808] mt-1 block group-hover:underline decoration-[#F5F500] decoration-2 underline-offset-4">{{ $article->title }}</span>
                            </a>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </section>

    <!-- =====================================================================
         09. COVERAGE DESKS MARQUEE + LIVE CHANNELS (Pure White Contrast Surface)
         ===================================================================== -->
    @if($brandClients->isNotEmpty() || $activePlatforms->isNotEmpty())
    <section class="bg-[#FFFFFF] text-[#080808] py-14 sm:py-20 border-y border-[#080808]/10 overflow-hidden">
        @if($brandClients->isNotEmpty())
            @php
                $marqueeItems = $brandClients->values();
                if ($marqueeItems->count() < 6) {
                    $seedCycle = $marqueeItems->all();
                    while ($marqueeItems->count() < 8) {
                        foreach ($seedCycle as $cycleItem) {
                            $marqueeItems->push($cycleItem);
                        }
                    }
                }
            @endphp
            <div class="sh-marquee mb-10 sm:mb-12" role="region" aria-label="Coverage desks and beats">
                <div class="sh-marquee-track">
                    <div class="flex items-center shrink-0 gap-8 sm:gap-12 lg:gap-16 pr-8 sm:pr-12 lg:pr-16">
                        @foreach($marqueeItems as $client)
                        <div class="border-l-2 border-[#F5F500] pl-4 sm:pl-5 py-1.5 shrink-0 whitespace-nowrap transition-opacity hover:opacity-70">
                            <span class="font-display text-[32px] sm:text-[38px] lg:text-[42px] leading-none uppercase text-[#080808]">{{ $client }}</span>
                        </div>
                        @endforeach
                    </div>
                    <div class="flex items-center shrink-0 gap-8 sm:gap-12 lg:gap-16 pr-8 sm:pr-12 lg:pr-16" aria-hidden="true">
                        @foreach($marqueeItems as $client)
                        <div class="border-l-2 border-[#F5F500] pl-4 sm:pl-5 py-1.5 shrink-0 whitespace-nowrap transition-opacity hover:opacity-70">
                            <span class="font-display text-[26px] sm:text-[34px] lg:text-[38px] leading-none uppercase text-[#080808]">{{ $client }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if($activePlatforms->isNotEmpty())
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16">
            <div class="{{ $brandClients->isNotEmpty() ? 'pt-8 border-t border-[#E5E5E0]' : '' }} flex flex-wrap items-center justify-between gap-6">
                @foreach($activePlatforms as $plat)
                    <span class="text-[13px] font-semibold text-[#080808]/75 hover:text-[#080808] transition-colors">{{ $plat->name }}</span>
                @endforeach
            </div>
        </div>
        @endif
    </section>
    @endif

    <!-- =====================================================================
         10. CONTACT — FINAL CINEMATIC CTA
         ===================================================================== -->
    <section id="contact" class="bg-pub-bg text-pub-on-bg pt-20 sm:pt-28 pb-20 sm:pb-28">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-10">
            <h2 class="font-display text-[68px] sm:text-[110px] lg:text-[148px] leading-[0.84] uppercase text-pub-on-bg">
                <span class="reveal-mask" data-reveal="mask">
                    <span class="reveal-mask-line">{{ $site['site_contact_title_1'] }}</span>
                </span>
                <span class="reveal-mask" data-reveal="mask" data-delay="120">
                    <span class="reveal-mask-line italic">{{ $site['site_contact_title_2'] }}</span>
                </span>
            </h2>

            <div data-reveal="up" data-delay="220" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center pt-6 border-t-2 border-pub-on-bg">
                <p class="lg:col-span-6 text-[17px] sm:text-[20px] font-medium text-pub-on-bg/85 max-w-[44ch]">
                    {{ $site['site_contact_body'] }}
                </p>

                <div class="lg:col-span-6 flex flex-wrap items-center lg:justify-end gap-3.5">
                    <a href="mailto:{{ $companyEmail }}"
                       class="inline-flex items-center gap-3 px-7 min-h-[54px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[14px] font-semibold uppercase tracking-wide transition-[opacity,transform] link-arrow-shift">
                        <span>{{ $companyEmail }}</span>
                        <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                    </a>

                    <button type="button"
                            @click="copyContactEmail()"
                            class="inline-flex items-center gap-2 px-5 min-h-[54px] bg-[#FFFFFF] hover:bg-[#F5F5F0] text-[#080808] border border-[#080808] text-[13px] font-semibold uppercase tracking-wide transition-colors">
                        <x-ui.icon name="copy" class="w-4 h-4" x-show="!emailCopied" />
                        <x-ui.icon name="check" class="w-4 h-4" x-show="emailCopied" x-cloak />
                        <span x-text="emailCopied ? 'Copied' : 'Copy Email'">Copy Email</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Project Case Study Modal -->
    <template x-teleport="body">
        <div x-show="activeProject"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 w-screen h-[100dvh] z-50 bg-[#080808]/85 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
             @click.self="activeProject = null">
            <div class="bg-[#FFFFFF] text-[#080808] border-2 border-[#080808] w-full max-w-2xl my-auto max-h-[90dvh] overflow-y-auto shadow-2xl"
                 x-show="activeProject"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100">
            <template x-if="activeProject">
                <div>
                    <template x-if="activeProject.cover">
                        <div class="aspect-video bg-[#F5F5F0] border-b border-[#080808]/15 overflow-hidden">
                            <img :src="activeProject.cover" :alt="activeProject.title" class="w-full h-full object-cover">
                        </div>
                    </template>
                    <div class="p-6 sm:p-8 space-y-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span class="text-[12px] font-semibold uppercase tracking-wide text-[#777777]" x-text="activeProject.client + ' · ' + activeProject.discipline"></span>
                                <h3 class="font-display text-[32px] leading-tight uppercase text-[#080808] mt-1" x-text="activeProject.title"></h3>
                            </div>
                            <button type="button" @click="activeProject = null" aria-label="Close modal" class="w-10 h-10 bg-[#080808] text-[#F5F500] hover:opacity-85 transition-opacity inline-flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M18 6 6 18"></path>
                                    <path d="m6 6 12 12"></path>
                                </svg>
                            </button>
                        </div>
                        <p class="text-[14px] text-[#525252] leading-relaxed whitespace-pre-line" x-text="activeProject.summary"></p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#E5E5E0] text-[13px]">
                            <template x-if="activeProject.deliverables">
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#777777] block">Formats</span>
                                    <span class="font-semibold text-[#080808]" x-text="activeProject.deliverables"></span>
                                </div>
                            </template>
                            <template x-if="activeProject.metrics">
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#777777] block">Reach & Impact</span>
                                    <span class="font-semibold text-[#080808]" x-text="activeProject.metrics"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
            </div>
        </div>
    </template>

    <!-- Video Theater Player Modal (16:9 & 9:16 Reel aware) -->
    <template x-teleport="body">
        <div x-show="activeVideo"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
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
                        <button type="button" @click="activeVideo = null" aria-label="Close video player" class="w-9 h-9 inline-flex items-center justify-center shrink-0 bg-pub-bg text-pub-on-bg border border-white/25 hover:opacity-85 transition-opacity cursor-pointer">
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
    function publicHomeShowcase() {
        return {
            activeVideo: null,
            activeProject: null,
            videoError: false,
            heroMuted: true,
            heroNoAudio: false,
            emailCopied: false,
            slideIdx: 0,
            slides: @json($highlightSlides),
            heroVideo: @json($heroVideoPayload),
            projects: @json($projectPayloads),
            videos: @json($videoPayloads),
            companyEmail: @json($companyEmail),

            get currentSlide() {
                return this.slides.length ? this.slides[this.slideIdx] : null;
            },
            nextSlide() {
                if (!this.slides.length) return;
                this.slideIdx = (this.slideIdx + 1) % this.slides.length;
            },
            prevSlide() {
                if (!this.slides.length) return;
                this.slideIdx = (this.slideIdx - 1 + this.slides.length) % this.slides.length;
            },
            checkHeroAudio() {
                const vid = this.$refs.heroVideoPlayer;
                if (!vid) return;
                if (typeof vid.mozHasAudio === 'boolean' && !vid.mozHasAudio) {
                    this.heroNoAudio = true;
                } else if (vid.audioTracks && typeof vid.audioTracks.length === 'number' && vid.audioTracks.length === 0) {
                    this.heroNoAudio = true;
                }
            },
            async toggleHeroSound() {
                const vid = this.$refs.heroVideoPlayer;
                if (!vid) return;

                if (this.heroNoAudio) {
                    this.heroMuted = true;
                    vid.muted = true;
                    return;
                }

                const nextMuted = !this.heroMuted;
                this.heroMuted = nextMuted;

                if (!nextMuted) {
                    vid.removeAttribute('muted');
                    vid.defaultMuted = false;
                    vid.muted = false;
                    vid.volume = 1;
                    try {
                        await vid.play();
                    } catch (e) {
                        this.heroMuted = true;
                        vid.muted = true;
                        return;
                    }

                    setTimeout(() => {
                        if (this.heroMuted || vid.muted) return;
                        const noMoz = typeof vid.mozHasAudio === 'boolean' && !vid.mozHasAudio;
                        const noTracks = vid.audioTracks && typeof vid.audioTracks.length === 'number' && vid.audioTracks.length === 0;
                        const noDecodedWebkit = typeof vid.webkitAudioDecodedByteCount === 'number' && !vid.paused && vid.readyState >= 2 && vid.webkitAudioDecodedByteCount === 0;
                        if (noMoz || noTracks || noDecodedWebkit) {
                            this.heroNoAudio = true;
                            this.heroMuted = true;
                            vid.muted = true;
                        }
                    }, 500);
                } else {
                    vid.muted = true;
                    vid.defaultMuted = true;
                }
            },
            isDirectVideo(url) {
                return Boolean(url && /\.(mp4|webm|mov|m4v|ogg)(\?|$)/i.test(url));
            },
            openVideo(v) {
                if (!v) return;
                const vid = this.$refs.heroVideoPlayer;
                if (vid && !vid.muted) { vid.muted = true; this.heroMuted = true; }
                this.videoError = false;
                this.activeVideo = v;
                this.$nextTick(() => { window.initLucide?.(); });
            },
            openProject(p) {
                this.activeProject = p;
                this.$nextTick(() => { window.initLucide?.(); });
            },
            previewEnter(cardEl) {
                const v = cardEl.querySelector('video[data-hover-preview]');
                if (v) v.play().catch(() => {});
            },
            previewLeave(cardEl) {
                const v = cardEl.querySelector('video[data-hover-preview]');
                if (v) { v.pause(); v.currentTime = 0; }
            },
            async copyContactEmail() {
                try {
                    await navigator.clipboard.writeText(this.companyEmail);
                    this.emailCopied = true;
                    setTimeout(() => { this.emailCopied = false; }, 2200);
                } catch (e) {}
            }
        };
    }
</script>
@endpush
