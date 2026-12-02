@extends('layouts.public')

@section('title', $site['site_work_title_main'] . ' ' . $site['site_work_title_accent'] . ' — ' . $site['company_name'])

@section('content')
@php
    $workPayloads = $projects->map(fn ($proj) => [
        'title' => $proj->title,
        'client' => $proj->client_name ?: $site['company_name'],
        'discipline' => $proj->discipline,
        'summary' => $proj->summary,
        'deliverables' => $proj->deliverables,
        'metrics' => $proj->metrics_highlight,
        'cover' => $proj->resolved_cover_url,
    ])->values()->all();
@endphp
<div x-data="publicWorkGallery()" @keydown.escape.window="activeProject = null" class="bg-pub-bg text-pub-on-bg">

    <!-- Editorial Admin-Themed Header -->
    <section class="pt-10 sm:pt-16 pb-12 sm:pb-16">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div>
                    <h1 class="font-display text-[64px] sm:text-[96px] lg:text-[118px] leading-[0.86] uppercase text-pub-on-bg">
                        <span class="reveal-mask" data-reveal="mask">
                            <span class="reveal-mask-line">{{ $site['site_work_title_main'] }} <span class="italic">{{ $site['site_work_title_accent'] }}</span></span>
                        </span>
                    </h1>
                </div>

                <form action="{{ route('public.work') }}" method="GET" data-reveal="slide-left" data-delay="140" class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search coverage" class="px-4 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[14px] placeholder:text-[#777777] focus:outline-none sm:w-56">
                    <select name="discipline" onchange="this.form.submit()" class="px-4 min-h-[44px] bg-white text-[#080808] border border-[#080808] text-[14px] focus:outline-none sm:w-auto">
                        <option value="">All disciplines</option>
                        @foreach($disciplines as $disc)
                            <option value="{{ $disc }}" {{ request('discipline') === $disc ? 'selected' : '' }}>{{ $disc }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-6 min-h-[44px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[13px] font-semibold uppercase tracking-wide transition-opacity">Filter</button>
                </form>
            </div>

            @if($disciplines->isNotEmpty())
            <div class="flex items-center gap-7 overflow-x-auto pb-1 border-b border-pub-on-bg/15 text-[13px] font-semibold" data-reveal="fade" data-delay="200">
                <a href="{{ route('public.work', array_filter(['search' => request('search')])) }}"
                   class="pb-3 border-b-2 transition-colors whitespace-nowrap {{ !request('discipline') ? 'border-pub-on-bg text-pub-on-bg' : 'border-transparent text-pub-on-bg/60 hover:text-pub-on-bg' }}">
                    All disciplines
                </a>
                @foreach($disciplines as $disc)
                    <a href="{{ route('public.work', array_filter(['discipline' => $disc, 'search' => request('search')])) }}"
                       class="pb-3 border-b-2 transition-colors whitespace-nowrap {{ request('discipline') === $disc ? 'border-pub-on-bg text-pub-on-bg' : 'border-transparent text-pub-on-bg/60 hover:text-pub-on-bg' }}">
                        {{ $disc }}
                    </a>
                @endforeach
            </div>
            @endif
        </div>
    </section>

    <!-- Asymmetric Deep Black Exhibition Stage -->
    <section class="bg-[#080808] text-white py-16 sm:py-24 min-h-[60vh]">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 space-y-16">
            @if($projects->isEmpty())
                <div class="p-12 bg-[#151515] border border-white/10 text-center space-y-3" data-reveal="scale">
                    <p class="font-display text-[32px] uppercase text-white">No matching coverage</p>
                    <a href="{{ route('public.work') }}" class="inline-block text-[13px] font-semibold uppercase text-[#F5F500] editorial-underline-yellow">Show all coverage</a>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                    @foreach($projects as $proj)
                    @php
                        [$colClasses, $aspectClass, $parallaxAmt] = match ($loop->index % 4) {
                            0 => ['lg:col-span-8', 'aspect-[16/10]', '12'],
                            1 => ['lg:col-span-4 lg:mt-20', 'aspect-[4/5]', '-14'],
                            2 => ['lg:col-span-5 lg:-mt-6', 'aspect-[4/3]', '10'],
                            default => ['lg:col-span-7 lg:mt-6', 'aspect-[16/9]', '-10'],
                        };
                    @endphp
                    <article data-reveal="scale" data-stagger="{{ $loop->index % 2 }}" class="{{ $colClasses }} group">
                        <button type="button" @click="activeProject = projects[{{ $loop->index }}]" class="text-left w-full block space-y-4">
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
                                        <span>{{ $proj->client_name ?: $site['company_name'] }}</span>
                                        <span class="text-white/35">/</span>
                                        <span class="text-white/70">{{ $proj->discipline }}</span>
                                    </div>
                                    <h2 class="font-display text-[32px] sm:text-[38px] leading-[0.95] uppercase text-white group-hover:text-[#F5F500] transition-colors">
                                        {{ $proj->title }}
                                    </h2>
                                    <p class="text-[13px] text-white/65 line-clamp-2 max-w-[52ch]">{{ $proj->summary }}</p>
                                </div>

                                @if($proj->metrics_highlight)
                                    <span class="text-[13px] font-medium text-white/80 shrink-0 pb-1">{{ $proj->metrics_highlight }}</span>
                                @endif
                            </div>
                        </button>
                    </article>
                    @endforeach
                </div>

                @if($projects->hasPages())
                    <div class="pt-6 bg-[#FFFFFF] text-[#080808] p-4">{{ $projects->links() }}</div>
                @endif
            @endif
        </div>
    </section>

    <!-- Project Case Study Modal -->
    <template x-teleport="body">
        <div x-show="activeProject"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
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
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#777777] block">Reach &amp; Impact</span>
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
</div>
@endsection

@push('scripts')
<script>
    function publicWorkGallery() {
        return {
            activeProject: null,
            projects: @json($workPayloads),
        };
    }
</script>
@endpush
