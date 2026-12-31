@extends('layouts.app')

@section('title', 'Creator Studio Hub')
@section('page_title', 'My Studio')

@section('content')
@php
    $firstName = Str::before(auth()->user()->name, ' ');
    $clearedTotal = $approvedCount + $publishedCount;
    $revisionsTotal = $revisionCount + $rejectedCount;
    $clearancePct = $creatorTotal > 0 ? min(100, round(($clearedTotal / max(1, $creatorTotal)) * 100)) : 0;

    $studioFormats = [
        ['type' => 'image_post', 'title' => 'Image', 'hint' => 'Photo post', 'icon' => 'image', 'tone' => 'bg-primary-soft text-primary-ink dark:text-primary-dark-text'],
        ['type' => 'video_post', 'title' => 'Video', 'hint' => 'Reels & Shorts', 'icon' => 'video', 'tone' => 'bg-[#EFF6FF] dark:bg-sky-500/15 text-[#1D4ED8] dark:text-sky-400'],
        ['type' => 'story_status', 'title' => 'Story', 'hint' => '24h vertical', 'icon' => 'smartphone', 'tone' => 'bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300'],
        ['type' => 'carousel', 'title' => 'Carousel', 'hint' => 'Swipe deck', 'icon' => 'layers', 'tone' => 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]'],
    ];

    $ideaPrompts = [
        ['hook' => '60-second behind-the-scenes setup clip before going live', 'type' => 'video_post'],
        ['hook' => '3 myths vs. reality swipe deck for this week\'s topic', 'type' => 'carousel'],
        ['hook' => '1 crisp poll or quick tip for today\'s 24-hour story', 'type' => 'story_status'],
        ['hook' => 'High-contrast quote card paired with one strong visual', 'type' => 'image_post'],
        ['hook' => 'Quick breakdown of 3 tools your audience asked about', 'type' => 'carousel'],
    ];
@endphp

<div class="w-full max-w-[960px] mx-auto space-y-6 pb-8">
    <!-- App-Style Greeting Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-1">
        <div class="flex items-center gap-3.5 min-w-0">
            <a href="{{ route('settings.profile') }}" title="Change profile photo" class="shrink-0 rounded-[14px] focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/35">
                <x-ui.avatar :user="auth()->user()" size="2xl" rounded="rounded-[14px]" tone="solid" :live-self="true" />
            </a>
            <div class="space-y-1 min-w-0">
                <h1 class="text-[26px] sm:text-[30px] font-semibold tracking-[-0.03em] text-[#141522] dark:text-[#F4F5FA] leading-tight truncate">
                    Hey {{ $firstName }}
                </h1>
                <div class="flex flex-wrap items-center gap-2.5 text-[13px] text-[#5D6078] dark:text-[#9A9FB5]">
                    <span>What are we creating today?</span>
                    @if(($postsThisWeek ?? 0) > 0)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-primary-soft text-primary-ink dark:text-primary-dark-text text-[11.5px] font-semibold tabular-nums">
                            <x-ui.icon name="flame" class="w-3 h-3" />
                            {{ $postsThisWeek }} this week
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0 w-full sm:w-auto">
            <a href="{{ route('content.create') }}" class="btn-base btn-primary rounded-full px-5 min-h-[44px] sm:min-h-[38px] w-full sm:w-auto justify-center active:scale-[0.97] transition-transform">
                <x-ui.icon name="plus" class="w-4 h-4" />
                <span>New post</span>
            </a>
        </div>
    </div>

    <!-- Tactile 4-Tile App Format Launcher Dock -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        @foreach($studioFormats as $fmt)
            <a href="{{ route('content.create', ['type' => $fmt['type']]) }}"
               class="group p-4 sm:p-5 rounded-[18px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] hover:border-primary hover:-translate-y-1 active:scale-[0.97] transition-all duration-200 flex flex-col gap-3.5"
               style="box-shadow: var(--shadow-card);">
                <span class="w-11 h-11 rounded-[14px] {{ $fmt['tone'] }} inline-flex items-center justify-center transition-transform duration-200 group-hover:scale-110 group-hover:-rotate-3">
                    <x-ui.icon :name="$fmt['icon']" class="w-5 h-5" />
                </span>
                <div>
                    <span class="text-[15.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] block leading-tight">{{ $fmt['title'] }}</span>
                    <span class="text-[12px] text-[#686B84] dark:text-[#8E93AA] block mt-0.5">{{ $fmt['hint'] }}</span>
                </div>
            </a>
        @endforeach
    </div>

    <!-- Focus Duo: Continue Draft + Playful Idea Spark -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-stretch">
        <!-- Resume Draft -->
        @if($latestDraft)
            <a href="{{ route('content.edit', $latestDraft) }}"
               class="group p-5 rounded-[18px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] hover:border-primary transition-all flex items-center justify-between gap-4"
               style="box-shadow: var(--shadow-card);">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-14 h-14 rounded-[12px] border border-[#E5E7F0] dark:border-[#222430] bg-[#F4F5FA] dark:bg-[#14151D] overflow-hidden shrink-0">
                        @if($latestDraft->media->first())
                            <x-ui.media-thumb :media="$latestDraft->media->first()" class="w-full h-full" />
                        @else
                            <div class="w-full h-full flex items-center justify-center text-primary-ink dark:text-primary-dark-text"><x-ui.icon name="file-text" class="w-5 h-5" /></div>
                        @endif
                    </div>
                    <div class="min-w-0 space-y-0.5">
                        <span class="text-[11.5px] font-semibold text-primary-ink dark:text-primary-dark-text block">Pick up where you left off</span>
                        <p class="text-[14.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] truncate">{{ $latestDraft->title ?: Str::limit($latestDraft->default_caption ?: 'Untitled draft', 38) }}</p>
                        <p class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">Edited {{ $latestDraft->updated_at->diffForHumans() }}</p>
                    </div>
                </div>
                <span class="w-9 h-9 rounded-full bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:translate-x-0.5">
                    <x-ui.icon name="chevron-right" class="w-4 h-4" />
                </span>
            </a>
        @else
            <a href="{{ route('content.create') }}"
               class="group p-5 rounded-[18px] bg-white dark:bg-[#0D0E12] border border-dashed border-[#D1D5E6] dark:border-[#2C3040] hover:border-primary hover:bg-primary-soft/30 transition-all flex items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="text-[11.5px] font-semibold text-[#00865A] dark:text-[#34D399] block">Fresh canvas</span>
                    <p class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">No unfinished drafts</p>
                    <p class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">Tap a format above or open Studio to start.</p>
                </div>
                <span class="w-10 h-10 rounded-full bg-primary text-[var(--color-on-primary)] inline-flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105">
                    <x-ui.icon name="wand-2" class="w-4 h-4" />
                </span>
            </a>
        @endif

        <!-- Idea Spark Shuffle Card -->
        <div class="p-5 rounded-[18px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] flex flex-col justify-between gap-3"
             style="box-shadow: var(--shadow-card);"
             x-data="{
                 ideas: @js($ideaPrompts),
                 mood: 'all',
                 idx: 0,
                 spinning: false,
                 get pool() { return this.mood === 'all' ? this.ideas : this.ideas.filter(i => i.type === this.mood); },
                 setMood(m) { this.mood = m; this.idx = 0; },
                 nextIdea() {
                     this.spinning = true;
                     const p = this.pool;
                     this.idx = (this.idx + 1) % Math.max(1, p.length);
                     setTimeout(() => { this.spinning = false; }, 220);
                 },
                 get current() { const p = this.pool; return p[this.idx % Math.max(1, p.length)] || this.ideas[0]; },
                 get studioUrl() { return '{{ route('content.create') }}?type=' + this.current.type; }
             }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-primary-ink dark:text-primary-dark-text">
                    <x-ui.icon name="sparkles" class="w-3.5 h-3.5" />
                    <span>Idea Spark</span>
                </span>
                <div class="inline-flex items-center gap-1 text-[11px]">
                    <button type="button" @click="setMood('all')" class="h-6 px-2 rounded-full transition-colors cursor-pointer" :class="mood === 'all' ? 'bg-primary text-[var(--color-on-primary)] font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:bg-[#F4F5FA] dark:hover:bg-[#14151D]'">All</button>
                    <button type="button" @click="setMood('video_post')" class="h-6 px-2 rounded-full transition-colors cursor-pointer" :class="mood === 'video_post' ? 'bg-primary text-[var(--color-on-primary)] font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:bg-[#F4F5FA] dark:hover:bg-[#14151D]'">Video</button>
                    <button type="button" @click="setMood('carousel')" class="h-6 px-2 rounded-full transition-colors cursor-pointer" :class="mood === 'carousel' ? 'bg-primary text-[var(--color-on-primary)] font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:bg-[#F4F5FA] dark:hover:bg-[#14151D]'">Carousel</button>
                    <button type="button" @click="setMood('story_status')" class="h-6 px-2 rounded-full transition-colors cursor-pointer" :class="mood === 'story_status' ? 'bg-primary text-[var(--color-on-primary)] font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:bg-[#F4F5FA] dark:hover:bg-[#14151D]'">Story</button>
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <p class="text-[14px] font-medium text-[#141522] dark:text-[#F4F5FA] leading-snug line-clamp-2 transition-opacity duration-150 flex-1" :class="spinning ? 'opacity-35' : 'opacity-100'" x-text="current.hook"></p>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="nextIdea()" title="Shuffle idea" aria-label="Shuffle idea"
                            class="w-9 h-9 rounded-full border border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#14151D] text-[#4C4F67] dark:text-[#B0B4C8] hover:text-primary dark:hover:text-primary-dark-text hover:border-primary inline-flex items-center justify-center transition-transform duration-200 cursor-pointer"
                            :class="spinning ? 'rotate-180' : ''">
                        <x-ui.icon name="refresh-cw" class="w-4 h-4" />
                    </button>
                    <a :href="studioUrl" class="btn-base btn-soft btn-sm rounded-full px-3.5">Use</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Minimal Momentum Pill Strip + Full-Width Mobile Live Clock -->
    <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-[12.5px] tabular-nums">
            <a href="{{ route('content.drafts') }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] hover:border-primary text-[#5D6078] dark:text-[#9A9FB5] transition-colors">
                <span class="font-semibold text-[#141522] dark:text-[#F4F5FA]">{{ $myDraftsCount }}</span>
                <span>drafts</span>
            </a>
            <a href="{{ route('content.index', ['status' => 'submitted']) }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] hover:border-primary text-[#5D6078] dark:text-[#9A9FB5] transition-colors">
                <span class="font-semibold text-[#141522] dark:text-[#F4F5FA]">{{ $submittedCount }}</span>
                <span>in review</span>
            </a>
            @if($revisionsTotal > 0)
                <a href="{{ route('content.index', ['status' => 'revision_requested']) }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-[#FEF3F2] dark:bg-[#2C0B0E] border border-[#FECACA] dark:border-[#4F1519] text-[#D92D20] dark:text-[#F87171] font-medium">
                    <span class="font-semibold">{{ $revisionsTotal }}</span>
                    <span>needs tweak</span>
                </a>
            @endif
            <a href="{{ route('publishing.published') }}" class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full bg-[#ECFDF5] dark:bg-[#06281D] border border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399] font-medium">
                <span class="font-semibold">{{ $clearedTotal }}</span>
                <span>live</span>
            </a>
        </div>

        @if($creatorTotal > 0)
            <div class="flex items-center gap-2.5 text-[12px] text-[#5D6078] dark:text-[#9A9FB5] tabular-nums">
                <span>{{ $clearancePct }}% cleared</span>
                <div class="w-24 h-1.5 rounded-full bg-[#E5E7F0] dark:bg-[#222430] overflow-hidden">
                    <div class="h-full rounded-full bg-[#00865A] transition-[width] duration-300" style="width: {{ $clearedTotal > 0 ? max(6, $clearancePct) : 0 }}%"></div>
                </div>
            </div>
        @endif

        <x-ui.live-clock align="left" class="w-full sm:w-auto" />
    </div>

    <!-- Visual Recent Drops Grid (App Feed Feel) -->
    <section class="space-y-3.5">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-[16px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Your recent drops</h2>
            <a href="{{ route('content.index') }}" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">See all</a>
        </div>

        @if($recentSubmissions->isEmpty())
            <div class="rounded-[18px] border border-dashed border-[#D1D5E6] dark:border-[#2C3040] bg-white dark:bg-[#0D0E12] p-10 text-center space-y-2.5">
                <span class="w-11 h-11 rounded-[14px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center mx-auto">
                    <x-ui.icon name="wand-2" class="w-5 h-5" />
                </span>
                <p class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Your feed starts here</p>
                <p class="text-[13px] text-[#686B84] dark:text-[#8E93AA]">Pick a format above and drop your first creation.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($recentSubmissions->take(6) as $sub)
                    <a href="{{ route('content.edit', $sub) }}"
                       class="group rounded-[16px] overflow-hidden bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] hover:border-primary hover:-translate-y-0.5 transition-all duration-200 flex flex-col"
                       style="box-shadow: var(--shadow-card);">
                        <div class="relative aspect-[4/3] bg-[#F4F5FA] dark:bg-[#14151D] overflow-hidden">
                            @if($sub->media->first())
                                <x-ui.media-thumb :media="$sub->media->first()" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" />
                            @else
                                <div class="w-full h-full flex items-center justify-center text-primary/60 dark:text-primary-dark-text/60">
                                    <x-ui.icon name="file-text" class="w-8 h-8" />
                                </div>
                            @endif
                            <div class="absolute top-2.5 left-2.5">
                                <x-ui.status-badge :status="$sub->status" />
                            </div>
                        </div>
                        <div class="p-3.5 space-y-0.5">
                            <span class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] group-hover:text-primary dark:group-hover:text-primary-dark-text transition-colors block truncate">
                                {{ $sub->title ?: Str::limit($sub->default_caption ?: 'Untitled post', 42) }}
                            </span>
                            <span class="text-[11.5px] text-[#686B84] dark:text-[#8E93AA] block">{{ $sub->updated_at->diffForHumans() }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Conditional Gentle Notes / Coming Up Next (Only Shown When Present) -->
    @if($recentFeedback->isNotEmpty() || ($upcomingMine ?? collect())->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
            @if($recentFeedback->isNotEmpty())
                <section class="rounded-[18px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] overflow-hidden">
                    <header class="px-4 py-3 border-b border-[#E5E7F0] dark:border-[#222430] flex items-center justify-between">
                        <h2 class="text-[14px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Notes from editors</h2>
                        <span class="text-[11.5px] text-[#686B84] dark:text-[#8E93AA] tabular-nums">{{ $recentFeedback->count() }}</span>
                    </header>
                    <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                        @foreach($recentFeedback->take(3) as $fb)
                            @php $latestLog = $fb->approvals->last(); @endphp
                            <a href="{{ route('content.edit', $fb) }}" class="block p-4 space-y-1.5 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[13px] font-semibold text-[#141522] dark:text-[#F4F5FA] truncate">{{ $fb->title ?: 'Post #' . $fb->id }}</span>
                                    <x-ui.status-badge :status="$fb->status" />
                                </div>
                                @if($latestLog?->comments)
                                    <p class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5] line-clamp-2">&ldquo;{{ $latestLog->comments }}&rdquo;</p>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(($upcomingMine ?? collect())->isNotEmpty())
                <section class="rounded-[18px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] overflow-hidden">
                    <header class="px-4 py-3 border-b border-[#E5E7F0] dark:border-[#222430] flex items-center justify-between">
                        <h2 class="text-[14px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Coming up next</h2>
                        <a href="{{ route('calendar.index') }}" class="text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Calendar</a>
                    </header>
                    <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                        @foreach($upcomingMine as $um)
                            <a href="{{ route('content.edit', $um) }}" class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors">
                                <span class="text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA] truncate">{{ $um->title ?: 'Scheduled post' }}</span>
                                <span class="text-[11.5px] font-semibold text-primary-ink dark:text-primary-dark-text shrink-0 tabular-nums">{{ optional($um->scheduled_at)->format('M j · h:i A') }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
</div>
@endsection
