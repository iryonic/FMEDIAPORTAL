@extends('layouts.app')

@section('title', 'Editorial Calendar')
@section('page_title', 'Calendar')

@section('content')
@php
    $tz = $workspaceTz ?? 'Asia/Kolkata';
    $monthStart = $date->copy()->timezone($tz)->startOfMonth();
    $monthEnd = $date->copy()->timezone($tz)->endOfMonth();
    $gridStart = $monthStart->copy()->startOfWeek(\Carbon\Carbon::SUNDAY);
    $gridEnd = $monthEnd->copy()->endOfWeek(\Carbon\Carbon::SATURDAY);
    $prevMonth = $monthStart->copy()->subMonth()->format('Y-m');
    $nextMonth = $monthStart->copy()->addMonth()->format('Y-m');
    $todayInTz = now($tz)->format('Y-m-d');
    $user = auth()->user();

    $serializeItem = static function ($item, bool $isUnscheduled = false) use ($tz, $user): array {
        $rawWhen = $item->scheduled_at ?? $item->published_at ?? $item->created_at;
        $localWhen = $rawWhen ? $rawWhen->copy()->timezone($tz) : now($tz);
        $firstMedia = $item->media->first();
        $canSchedule = $user->can('schedule', $item) && in_array($item->status, ['scheduled', 'approved', 'publishing'], true);

        return [
            'id' => $item->id,
            'title' => $item->title ?: \Illuminate\Support\Str::limit($item->default_caption ?: 'Untitled broadcast', 52),
            'caption' => (string) ($item->default_caption ?? ''),
            'content_type' => (string) ($item->content_type ?? 'image_post'),
            'date' => $isUnscheduled ? '' : $localWhen->format('Y-m-d'),
            'date_label' => $isUnscheduled ? 'Unscheduled' : $localWhen->format('D, M j'),
            'time_label' => $isUnscheduled ? 'No slot' : $localWhen->format('h:i A'),
            'time_24' => $isUnscheduled ? '10:00' : $localWhen->format('H:i'),
            'hour' => $isUnscheduled ? 10 : (int) $localWhen->format('G'),
            'datetime_local' => $isUnscheduled ? now($tz)->addDay()->setTime(10, 0)->format('Y-m-d\TH:i') : $localWhen->format('Y-m-d\TH:i'),
            'status' => (string) $item->status,
            'platforms' => array_values($item->target_platforms ?? []),
            'author' => $item->author?->name ?? 'Studio',
            'campaign' => $item->campaign?->name ?? '',
            'thumb' => $firstMedia?->thumbnail_url,
            'is_video' => (bool) $firstMedia?->is_video,
            'can_reschedule' => $canSchedule,
            'edit_url' => route('content.edit', $item),
            'reschedule_url' => route('calendar.reschedule', $item),
        ];
    };

    $eventsPayload = $events->map(fn ($item) => $serializeItem($item, false))->values()->all();
    $unscheduledPayload = ($unscheduledItems ?? collect())->map(fn ($item) => $serializeItem($item, true))->values()->all();

    $calendarDays = [];
    for ($cur = $gridStart->copy(); $cur->lte($gridEnd); $cur->addDay()) {
        $calendarDays[] = [
            'date' => $cur->format('Y-m-d'),
            'day_num' => $cur->day,
            'day_short' => $cur->format('D'),
            'day_full' => $cur->format('l'),
            'month_short' => $cur->format('M'),
            'in_month' => $cur->month === $monthStart->month,
            'is_today' => $cur->format('Y-m-d') === $todayInTz,
        ];
    }

    $initialDate = (now($tz)->month === $monthStart->month && now($tz)->year === $monthStart->year)
        ? $todayInTz
        : $monthStart->format('Y-m-d');

    $calendarBoot = [
        'monthKey' => $monthStart->format('Y-m'),
        'monthLabel' => $monthStart->format('F Y'),
        'prevMonthUrl' => route('calendar.index', array_merge(request()->except('month'), ['month' => $prevMonth])),
        'nextMonthUrl' => route('calendar.index', array_merge(request()->except('month'), ['month' => $nextMonth])),
        'todayUrl' => route('calendar.index', array_merge(request()->except('month'), ['month' => now($tz)->format('Y-m')])),
        'todayStr' => $todayInTz,
        'workspaceTz' => $tz,
        'createBaseUrl' => route('content.create'),
        'initialDate' => $initialDate,
        'initialPlatform' => strtolower((string) request('platform', '')),
        'initialStatus' => strtolower((string) request('status', '')),
        'events' => $eventsPayload,
        'unscheduled' => $unscheduledPayload,
        'days' => $calendarDays,
    ];

    $platformChips = [
        '' => 'All',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
        'twitter' => 'X',
        'whatsapp' => 'WhatsApp',
    ];
@endphp

<script type="application/json" id="cal-boot-data">{!! json_encode($calendarBoot, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}</script>

<div class="space-y-4"
     x-data="editorialCalendar(JSON.parse(document.getElementById('cal-boot-data').textContent))"
     @keydown.window="handleKey($event)">

    <!-- 1. MODERN STUDIO HEADER & CONTROL BAR -->
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
        <div class="flex flex-wrap items-center gap-3 min-w-0">
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button"
                        @click.prevent="stepPeriod(-1)"
                        class="btn-icon !w-9 !h-9 !rounded-[9px]"
                        aria-label="Previous period"
                        title="Previous (←)">
                    <x-ui.icon name="chevron-left" size="sm" />
                </button>
                <button type="button"
                        @click.prevent="jumpToday()"
                        class="btn-base btn-secondary btn-sm !h-9 !px-3"
                        title="Jump to today (T)">
                    Today
                </button>
                <button type="button"
                        @click.prevent="stepPeriod(1)"
                        class="btn-icon !w-9 !h-9 !rounded-[9px]"
                        aria-label="Next period"
                        title="Next (→)">
                    <x-ui.icon name="chevron-right" size="sm" />
                </button>
            </div>

            <div class="min-w-0">
                <h1 class="text-[20px] sm:text-[23px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] leading-tight truncate"
                    x-text="periodTitle()">{{ $monthStart->format('F Y') }}</h1>
                <p class="text-[12px] text-[#686B84] dark:text-[#8E93AA] mt-0.5 tabular-nums">
                    <span>{{ $tz }}</span>
                    <span class="mx-1.5 opacity-50">&middot;</span>
                    <span x-text="filteredEvents().length + ' of ' + events.length + ' post(s)'">{{ count($eventsPayload) }} post(s)</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <!-- View Switcher (Month / Week / Day / Agenda) -->
            <div data-tab-glide="segmented" class="inline-flex items-center gap-0.5 p-1 rounded-[10px] bg-white dark:bg-[#0D0E14] border border-[#E2E4F0] dark:border-[#222532]">
                @foreach(['month' => 'Month', 'week' => 'Week', 'day' => 'Day', 'agenda' => 'Agenda'] as $vKey => $vLabel)
                    <button type="button"
                            @click.prevent="setView('{{ $vKey }}')"
                            :aria-selected="(view === '{{ $vKey }}').toString()"
                            title="{{ $vLabel }} view ({{ strtoupper(substr($vKey, 0, 1)) }})"
                            class="{{ $vKey === 'month' ? 'hidden md:inline-flex' : 'inline-flex' }} items-center h-[30px] px-2.5 sm:px-3 rounded-[7px] text-[12.5px] font-medium transition-colors cursor-pointer"
                            :class="view === '{{ $vKey }}' ? 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:text-[#141522] dark:hover:text-white'">
                        {{ $vLabel }}
                    </button>
                @endforeach
            </div>

            <!-- Unscheduled Queue Rail Toggle -->
            <button type="button"
                    @click.prevent="toggleQueue()"
                    :aria-expanded="queueOpen.toString()"
                    title="Toggle unscheduled queue (Q)"
                    class="btn-base btn-sm !h-[38px] border"
                    :class="queueOpen ? 'bg-primary-soft dark:bg-primary/20 border-primary-border text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0D0E14] border-[#E2E4F0] dark:border-[#222532] text-[#4C4F67] dark:text-[#B0B4C8] hover:border-primary-border'">
                <x-ui.icon name="inbox" size="sm" />
                <span>Queue</span>
                <span x-show="unscheduled.length > 0"
                      class="px-1.5 py-0.5 rounded-full text-[10.5px] font-semibold tabular-nums leading-none bg-primary text-[var(--color-on-primary)]"
                      x-text="unscheduled.length">{{ count($unscheduledPayload) }}</span>
            </button>

            @can('content.create')
                <a :href="createUrlFor(selectedDate || todayStr)" href="{{ route('content.create') }}" class="btn-base btn-primary btn-sm !h-[38px]">
                    <x-ui.icon name="plus" size="sm" stroke-width="2.1" />
                    <span>Schedule post</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- 2. CLICKABLE STATUS SUMMARY STRIP (Filters calendar live!) -->
    <div class="hub-card overflow-hidden">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-[#E5E7F0] dark:bg-[#1E202B]">
            <button type="button"
                    @click.prevent="toggleStatusFilter('scheduled')"
                    class="text-left px-4 py-3.5 transition-colors flex items-center justify-between gap-3 cursor-pointer"
                    :class="statusFilter === 'scheduled' ? 'bg-primary-soft/75 dark:bg-primary/18' : 'bg-white dark:bg-[#0B0C10] hover:bg-[#F7F8FC] dark:hover:bg-[#12141C]'">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5]">
                        <span class="w-2 h-2 rounded-full bg-primary" aria-hidden="true"></span>
                        Scheduled
                    </span>
                    <span class="block text-[20px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] tabular-nums mt-0.5" x-text="countByStatus('scheduled')">0</span>
                </div>
                <x-ui.icon name="calendar-clock" size="md" class="text-primary-ink dark:text-primary-dark-text opacity-75 shrink-0" />
            </button>

            <button type="button"
                    @click.prevent="toggleStatusFilter('published')"
                    class="text-left px-4 py-3.5 transition-colors flex items-center justify-between gap-3 cursor-pointer"
                    :class="statusFilter === 'published' ? 'bg-[#E8F7F0] dark:bg-emerald-500/15' : 'bg-white dark:bg-[#0B0C10] hover:bg-[#F7F8FC] dark:hover:bg-[#12141C]'">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5]">
                        <span class="w-2 h-2 rounded-full bg-[#00865A] dark:bg-emerald-400" aria-hidden="true"></span>
                        Published
                    </span>
                    <span class="block text-[20px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] tabular-nums mt-0.5" x-text="countByStatus('published')">0</span>
                </div>
                <x-ui.icon name="send" size="md" class="text-[#00865A] dark:text-emerald-400 opacity-75 shrink-0" />
            </button>

            <button type="button"
                    @click.prevent="toggleQueue()"
                    class="text-left px-4 py-3.5 transition-colors flex items-center justify-between gap-3 cursor-pointer"
                    :class="queueOpen ? 'bg-[#FEF5E7]/75 dark:bg-amber-500/12' : 'bg-white dark:bg-[#0B0C10] hover:bg-[#F7F8FC] dark:hover:bg-[#12141C]'">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5]">
                        <span class="w-2 h-2 rounded-full bg-[#D97706] dark:bg-amber-400" aria-hidden="true"></span>
                        Awaiting slot
                    </span>
                    <span class="block text-[20px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] tabular-nums mt-0.5" x-text="unscheduled.length">{{ count($unscheduledPayload) }}</span>
                </div>
                <x-ui.icon name="layers" size="md" class="text-[#B45309] dark:text-amber-400 opacity-75 shrink-0" />
            </button>

            <button type="button"
                    @click.prevent="toggleStatusFilter('failed')"
                    class="text-left px-4 py-3.5 transition-colors flex items-center justify-between gap-3 cursor-pointer"
                    :class="statusFilter === 'failed' ? 'bg-[#FDECEF] dark:bg-rose-500/15' : 'bg-white dark:bg-[#0B0C10] hover:bg-[#F7F8FC] dark:hover:bg-[#12141C]'">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5]">
                        <span class="w-2 h-2 rounded-full bg-[#D63151] dark:bg-rose-400" aria-hidden="true"></span>
                        Needs attention
                    </span>
                    <span class="block text-[20px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] tabular-nums mt-0.5" x-text="countByStatus('failed')">0</span>
                </div>
                <x-ui.icon name="alert-octagon" size="md" class="text-[#D63151] dark:text-rose-400 opacity-75 shrink-0" />
            </button>
        </div>
    </div>

    <!-- 3. INSTANT CLIENT-SIDE SEARCH & PLATFORM CHIPS -->
    <div class="hub-card p-3 flex flex-col lg:flex-row lg:items-center gap-2.5">
        <div class="relative lg:w-[260px] shrink-0">
            <x-ui.icon name="search" size="sm" class="absolute left-3 top-1/2 -translate-y-1/2 text-[#70748B] dark:text-[#8E93AA] pointer-events-none" />
            <input type="text"
                   x-model="searchQuery"
                   placeholder="Filter posts, authors, campaigns..."
                   aria-label="Filter calendar posts"
                   class="form-input !min-h-[34px] !h-[34px] !pl-9 !pr-8 !text-[12.5px]">
            <button type="button"
                    x-show="searchQuery"
                    x-cloak
                    @click="searchQuery = ''"
                    aria-label="Clear filter"
                    class="absolute right-2 top-1/2 -translate-y-1/2 w-5 h-5 rounded text-[#70748B] hover:text-[#141522] dark:hover:text-white inline-flex items-center justify-center cursor-pointer">
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>

        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar flex-1 min-w-0">
            @foreach($platformChips as $pSlug => $pLabel)
                <button type="button"
                        @click.prevent="platformFilter = '{{ $pSlug }}'"
                        class="inline-flex items-center gap-1.5 h-[32px] px-2.5 rounded-[8px] border text-[12px] font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer"
                        :class="platformFilter === '{{ $pSlug }}'
                            ? 'bg-primary-soft dark:bg-primary/20 border-primary-border dark:border-primary/40 text-primary-ink dark:text-primary-dark-text font-semibold'
                            : 'bg-white dark:bg-[#11131B] border-[#E5E7F0] dark:border-[#222532] text-[#5D6078] dark:text-[#9A9FB5] hover:border-primary-border hover:text-[#141522] dark:hover:text-white'">
                    @if($pSlug !== '')
                        <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: platformColor('{{ $pSlug }}') }" aria-hidden="true"></span>
                    @endif
                    <span>{{ $pLabel }}</span>
                </button>
            @endforeach
        </div>

        <button type="button"
                x-show="hasActiveFilters()"
                x-cloak
                @click.prevent="clearFilters()"
                class="btn-base btn-ghost btn-sm !h-[32px] !text-primary-ink dark:!text-primary-dark-text shrink-0 self-start lg:self-auto">
            Reset
        </button>
    </div>

    <!-- 4. MAIN WORKSPACE: CALENDAR CANVAS + COLLAPSIBLE UNSCHEDULED QUEUE RAIL -->
    <div class="flex flex-col xl:flex-row gap-4 items-start">

        <!-- Calendar Canvas -->
        <div class="flex-1 min-w-0 w-full space-y-4">

            <!-- 4A. MONTH GRID VIEW (Desktop / Tablet, Drag & Drop!) -->
            <section x-show="view === 'month'" class="hidden md:block hub-card overflow-hidden">
                <div class="grid grid-cols-7 border-b border-[#E5E7F0] dark:border-[#1E202B] bg-[#F7F8FC] dark:bg-[#101219]">
                    @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $wd)
                        <div class="py-2.5 px-3 text-[11.5px] font-medium text-[#63667D] dark:text-[#8E93AA] text-center border-r last:border-r-0 border-[#ECEDF5] dark:border-[#1C1F2A]">{{ $wd }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7">
                    <template x-for="(d, idx) in days" :key="'m-' + d.date">
                        <div class="cal-day-cell group/day relative min-h-[138px] p-2 flex flex-col gap-1.5 border-b border-r border-[#ECEDF5] dark:border-[#1A1D27] transition-colors"
                             :class="{
                                 'bg-white dark:bg-[#0B0C10]': d.in_month && !d.is_today && dragOverDate !== d.date,
                                 'bg-primary-tint/70 dark:bg-primary/10': d.is_today && dragOverDate !== d.date,
                                 'bg-[#F9FAFD] dark:bg-[#07080B] opacity-75': !d.in_month && dragOverDate !== d.date,
                                 'cal-drop-active': dragOverDate === d.date,
                                 'border-r-0': (idx + 1) % 7 === 0,
                             }"
                             @dragover.prevent="if (draggingItem) dragOverDate = d.date"
                             @dragleave="if (dragOverDate === d.date) dragOverDate = null"
                             @drop.prevent="onDropDate(d.date, $event)">

                            <!-- Day Number & Quick Add -->
                            <div class="flex items-center justify-between gap-1">
                                <button type="button"
                                        @click.prevent="openDay(d.date)"
                                        class="h-7 min-w-[28px] px-1.5 rounded-full text-[12px] font-semibold tabular-nums inline-flex items-center justify-center transition-colors cursor-pointer"
                                        :class="d.is_today
                                            ? 'bg-primary text-[var(--color-on-primary)]'
                                            : (d.in_month
                                                ? 'text-[#141522] dark:text-[#EAEBF2] hover:bg-primary-soft dark:hover:bg-primary/20 hover:text-primary-ink dark:hover:text-primary-dark-text'
                                                : 'text-[#8E92A6] dark:text-[#666A80] hover:bg-primary-soft')"
                                        x-text="d.day_num === 1 ? (d.month_short + ' 1') : d.day_num"></button>

                                <div class="flex items-center gap-1">
                                    <span x-show="eventsOn(d.date).length > 0"
                                          class="text-[10.5px] font-medium text-[#7A7E96] dark:text-[#7C8098] tabular-nums"
                                          x-text="eventsOn(d.date).length"></span>
                                    @can('content.create')
                                        <a :href="createUrlFor(d.date)"
                                           title="Schedule post on this date"
                                           :aria-label="'Schedule post on ' + d.date"
                                           class="opacity-0 group-hover/day:opacity-100 focus:opacity-100 w-6 h-6 rounded-[6px] bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text hover:bg-primary hover:text-[var(--color-on-primary)] inline-flex items-center justify-center transition-all">
                                            <x-ui.icon name="plus" size="xs" stroke-width="2.2" />
                                        </a>
                                    @endcan
                                </div>
                            </div>

                            <!-- Event Chips (Rich Thumb + Time + Title + Platform Dots) -->
                            <div class="space-y-1 flex-1">
                                <template x-for="ev in eventsOn(d.date).slice(0, 3)" :key="'ev-m-' + ev.id">
                                    <button type="button"
                                            :draggable="ev.can_reschedule"
                                            @dragstart="onDragStart(ev, false, $event)"
                                            @dragend="onDragEnd()"
                                            @click.prevent="openEvent(ev, false)"
                                            class="cal-event-chip w-full text-left p-1.5 rounded-[8px] border transition-colors flex items-center gap-1.5 cursor-pointer"
                                            :class="[eventCardTone(ev.status), ev.can_reschedule ? 'active:cursor-grabbing' : '', draggingItem && draggingItem.id === ev.id ? 'opacity-45' : '']">
                                        <template x-if="ev.thumb">
                                            <img :src="ev.thumb" alt="" class="w-6 h-6 rounded-[5px] object-cover shrink-0 bg-[#E8EAF4] dark:bg-[#1B1E2A]">
                                        </template>
                                        <template x-if="!ev.thumb">
                                            <span class="w-6 h-6 rounded-[5px] bg-white/80 dark:bg-black/30 text-[#5D6078] dark:text-[#9A9FB5] inline-flex items-center justify-center shrink-0">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <use :href="'#sh-ico-' + typeIcon(ev.content_type)"></use>
                                                </svg>
                                            </span>
                                        </template>

                                        <div class="min-w-0 flex-1 leading-tight">
                                            <div class="flex items-center gap-1">
                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="statusDotClass(ev.status)"></span>
                                                <span class="text-[10.5px] font-semibold tabular-nums text-[#5D6078] dark:text-[#A3A8BE] shrink-0" x-text="ev.time_24"></span>
                                                <span class="flex items-center gap-0.5 ml-auto shrink-0">
                                                    <template x-for="pl in (ev.platforms || []).slice(0, 3)" :key="ev.id + '-p-' + pl">
                                                        <span class="w-1.5 h-1.5 rounded-full" :style="{ backgroundColor: platformColor(pl) }" :title="platformLabel(pl)"></span>
                                                    </template>
                                                </span>
                                            </div>
                                            <span class="block text-[11.5px] font-medium text-[#141522] dark:text-[#F4F5FA] truncate mt-0.5" x-text="ev.title"></span>
                                        </div>
                                    </button>
                                </template>

                                <button type="button"
                                        x-show="eventsOn(d.date).length > 3"
                                        @click.prevent="openDay(d.date)"
                                        class="w-full text-left px-2 py-1 rounded-[6px] text-[11px] font-semibold text-primary-ink dark:text-primary-dark-text hover:bg-primary-soft/60 dark:hover:bg-primary/15 transition-colors cursor-pointer"
                                        x-text="'+' + (eventsOn(d.date).length - 3) + ' more posts'"></button>
                            </div>

                            <!-- Subtle Drop Hint Overlay -->
                            <div x-show="dragOverDate === d.date"
                                 x-cloak
                                 class="pointer-events-none absolute inset-1 rounded-[9px] border-2 border-dashed border-primary bg-primary-soft/45 dark:bg-primary/15 flex items-end justify-center pb-2">
                                <span class="px-2 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[10.5px] font-semibold">Drop to schedule</span>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            <!-- 4B. WEEK BOARD VIEW (7 Visual Columns, Drag & Drop!) -->
            <section x-show="view === 'week'" x-cloak class="grid grid-cols-1 md:grid-cols-7 gap-2.5">
                <template x-for="d in selectedWeekDays()" :key="'w-' + d.date">
                    <div class="hub-card overflow-hidden flex flex-col min-h-[340px] transition-colors"
                         :class="{
                             'ring-1 ring-primary border-primary': d.is_today && dragOverDate !== d.date,
                             'cal-drop-active': dragOverDate === d.date,
                         }"
                         @dragover.prevent="if (draggingItem) dragOverDate = d.date"
                         @dragleave="if (dragOverDate === d.date) dragOverDate = null"
                         @drop.prevent="onDropDate(d.date, $event)">
                        <header class="px-3 py-2.5 border-b border-[#ECEDF5] dark:border-[#1D202B] flex items-center justify-between gap-1"
                                :class="d.is_today ? 'bg-primary-soft dark:bg-primary/20' : 'bg-[#F7F8FC] dark:bg-[#101219]'">
                            <button type="button"
                                    @click.prevent="openDay(d.date)"
                                    class="text-left min-w-0 cursor-pointer">
                                <span class="block text-[11px] font-medium" :class="d.is_today ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#686B84] dark:text-[#8E93AA]'" x-text="d.day_short"></span>
                                <span class="block text-[15px] font-semibold tabular-nums leading-tight" :class="d.is_today ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#141522] dark:text-[#F4F5FA]'" x-text="d.day_num"></span>
                            </button>
                            @can('content.create')
                                <a :href="createUrlFor(d.date)"
                                   title="Schedule on this day"
                                   class="w-7 h-7 rounded-[7px] hover:bg-primary-soft dark:hover:bg-primary/20 text-[#686B84] dark:text-[#8E93AA] hover:text-primary-ink dark:hover:text-primary-dark-text inline-flex items-center justify-center transition-colors">
                                    <x-ui.icon name="plus" size="xs" stroke-width="2.2" />
                                </a>
                            @endcan
                        </header>

                        <div class="p-2 space-y-2 flex-1">
                            <template x-for="ev in eventsOn(d.date)" :key="'ev-w-' + ev.id">
                                <button type="button"
                                        :draggable="ev.can_reschedule"
                                        @dragstart="onDragStart(ev, false, $event)"
                                        @dragend="onDragEnd()"
                                        @click.prevent="openEvent(ev, false)"
                                        class="w-full text-left rounded-[10px] border overflow-hidden transition-colors cursor-pointer"
                                        :class="[eventCardTone(ev.status), draggingItem && draggingItem.id === ev.id ? 'opacity-45' : '']">
                                    <template x-if="ev.thumb">
                                        <div class="relative aspect-[16/9] bg-[#E8EAF4] dark:bg-[#1B1E2A] overflow-hidden">
                                            <img :src="ev.thumb" alt="" class="w-full h-full object-cover">
                                            <span x-show="ev.is_video" class="absolute bottom-1.5 right-1.5 w-5 h-5 rounded-full bg-black/70 text-white inline-flex items-center justify-center">
                                                <x-ui.icon name="play" size="xs" />
                                            </span>
                                        </div>
                                    </template>
                                    <div class="p-2 space-y-1">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="text-[11px] font-semibold tabular-nums text-primary-ink dark:text-primary-dark-text" x-text="ev.time_label"></span>
                                            <span class="w-2 h-2 rounded-full shrink-0" :class="statusDotClass(ev.status)" :title="ev.status"></span>
                                        </div>
                                        <span class="text-[12px] font-medium text-[#141522] dark:text-[#F4F5FA] line-clamp-2 leading-snug block" x-text="ev.title"></span>
                                        <div class="flex items-center gap-1 pt-0.5">
                                            <template x-for="pl in (ev.platforms || []).slice(0, 4)" :key="ev.id + '-wp-' + pl">
                                                <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformColor(pl) }" :title="platformLabel(pl)"></span>
                                            </template>
                                        </div>
                                    </div>
                                </button>
                            </template>

                            <p x-show="eventsOn(d.date).length === 0" class="text-[11.5px] text-[#8E92A6] dark:text-[#666A80] text-center py-10">Open day</p>
                        </div>
                    </div>
                </template>
            </section>

            <!-- 4C. DAY TIMELINE STUDIO (Morning / Afternoon / Evening Bands) -->
            <section x-show="view === 'day'" x-cloak class="hub-card overflow-hidden">
                <header class="px-5 py-4 border-b border-[#ECEDF5] dark:border-[#1D202B] flex flex-wrap items-center justify-between gap-3 bg-[#F7F8FC] dark:bg-[#101219]">
                    <div>
                        <h2 class="text-[15.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]" x-text="periodTitle()"></h2>
                        <p class="text-[12px] text-[#686B84] dark:text-[#8E93AA] mt-0.5" x-text="eventsOn(selectedDate).length + ' scheduled or published post(s)'"></p>
                    </div>
                    @can('content.create')
                        <a :href="createUrlFor(selectedDate)" class="btn-base btn-soft btn-sm">
                            <x-ui.icon name="plus" size="xs" />
                            <span>Schedule on this day</span>
                        </a>
                    @endcan
                </header>

                <div class="divide-y divide-[#ECEDF5] dark:divide-[#1D202B]">
                    <template x-for="band in dayBands(selectedDate)" :key="band.key">
                        <div class="p-4 sm:p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[13px] font-semibold text-[#141522] dark:text-[#F4F5FA]" x-text="band.label"></span>
                                    <span class="text-[11.5px] text-[#7A7E96] dark:text-[#7C8098] tabular-nums" x-text="band.range"></span>
                                </div>
                                <span class="text-[11.5px] font-medium text-[#7A7E96] tabular-nums" x-text="band.items.length + ' slot(s)'"></span>
                            </div>

                            <div class="space-y-2.5" x-show="band.items.length > 0">
                                <template x-for="ev in band.items" :key="'ev-d-' + ev.id">
                                    <button type="button"
                                            @click.prevent="openEvent(ev, false)"
                                            class="w-full text-left p-3.5 rounded-[12px] border border-[#E5E7F0] dark:border-[#222532] bg-white dark:bg-[#0E1016] hover:border-primary transition-colors flex items-center gap-4 cursor-pointer">
                                        <span class="px-3 py-2 rounded-[9px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text text-[12.5px] font-semibold tabular-nums shrink-0" x-text="ev.time_label"></span>

                                        <template x-if="ev.thumb">
                                            <img :src="ev.thumb" alt="" class="w-14 h-14 rounded-[9px] object-cover shrink-0 bg-[#E8EAF4] dark:bg-[#1B1E2A]">
                                        </template>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[14px] font-semibold text-[#141522] dark:text-[#F4F5FA] truncate" x-text="ev.title"></span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-medium capitalize border" :class="statusPillClass(ev.status)" x-text="ev.status.replace(/_/g, ' ')"></span>
                                            </div>
                                            <p x-show="ev.caption" class="text-[12.5px] text-[#686B84] dark:text-[#8E93AA] truncate mt-0.5" x-text="ev.caption"></p>
                                            <div class="flex flex-wrap items-center gap-3 mt-1.5 text-[11.5px] text-[#686B84] dark:text-[#8E93AA]">
                                                <span x-text="ev.author"></span>
                                                <span class="inline-flex items-center gap-1.5">
                                                    <template x-for="pl in (ev.platforms || [])" :key="ev.id + '-dp-' + pl">
                                                        <span class="inline-flex items-center gap-1">
                                                            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformColor(pl) }"></span>
                                                            <span x-text="platformLabel(pl)"></span>
                                                        </span>
                                                    </template>
                                                </span>
                                            </div>
                                        </div>

                                        <x-ui.icon name="chevron-right" size="sm" class="text-[#8E92A6] shrink-0" />
                                    </button>
                                </template>
                            </div>

                            <p x-show="band.items.length === 0" class="text-[12.5px] text-[#8E92A6] dark:text-[#666A80] py-2">No posts scheduled in this window</p>
                        </div>
                    </template>
                </div>
            </section>

            <!-- 4D. AGENDA VIEW (Functional Date Strip + Grouped Cards) -->
            <section x-show="view === 'agenda'" x-cloak class="space-y-4">
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
                    <template x-for="d in days.filter(x => x.in_month)" :key="'ag-strip-' + d.date">
                        <button type="button"
                                @click.prevent="scrollAgendaTo(d.date)"
                                class="min-w-[54px] py-2 px-2.5 rounded-[10px] border text-center shrink-0 transition-colors cursor-pointer"
                                :class="selectedDate === d.date
                                    ? 'bg-primary text-[var(--color-on-primary)] border-primary'
                                    : (d.is_today
                                        ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary-border dark:border-primary/35'
                                        : 'bg-white dark:bg-[#0B0C10] text-[#141522] dark:text-[#F4F5FA] border-[#E5E7F0] dark:border-[#202330]')">
                            <span class="text-[10.5px] font-medium block opacity-85" x-text="d.day_short"></span>
                            <span class="text-[14.5px] font-semibold tabular-nums block" x-text="d.day_num"></span>
                            <span class="w-1.5 h-1.5 rounded-full mx-auto mt-1 block"
                                  :class="eventsOn(d.date).length > 0 ? (selectedDate === d.date ? 'bg-current' : 'bg-primary') : 'bg-transparent'"></span>
                        </button>
                    </template>
                </div>

                <template x-if="agendaGroups().length === 0">
                    <x-ui.empty-state
                        icon="calendar"
                        title="No matching broadcasts"
                        description="Try clearing your filters or schedule a new post for {{ $monthStart->format('F Y') }}."
                        :actionHref="auth()->user()->can('content.create') ? route('content.create') : null"
                        actionLabel="Schedule post" />
                </template>

                <div class="space-y-4" x-show="agendaGroups().length > 0">
                    <template x-for="group in agendaGroups()" :key="'ag-grp-' + group.date">
                        <div :id="'cal-ag-' + group.date" class="scroll-mt-24 space-y-2">
                            <div class="flex items-center justify-between gap-2 px-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]" x-text="group.label"></span>
                                    <span x-show="group.is_today" class="px-2 py-0.5 rounded-full bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text text-[10.5px] font-semibold">Today</span>
                                </div>
                                <span class="text-[11.5px] text-[#7A7E96] tabular-nums" x-text="group.items.length + ' post(s)'"></span>
                            </div>

                            <div class="space-y-2">
                                <template x-for="ev in group.items" :key="'ag-ev-' + ev.id">
                                    <button type="button"
                                            @click.prevent="openEvent(ev, false)"
                                            class="w-full text-left hub-card p-3.5 sm:p-4 flex items-center justify-between gap-3.5 hover:border-primary transition-colors cursor-pointer">
                                        <div class="flex items-center gap-3.5 min-w-0">
                                            <template x-if="ev.thumb">
                                                <img :src="ev.thumb" alt="" class="w-12 h-12 rounded-[9px] object-cover shrink-0 bg-[#E8EAF4] dark:bg-[#1B1E2A]">
                                            </template>
                                            <template x-if="!ev.thumb">
                                                <span class="w-12 h-12 rounded-[9px] bg-[#F4F5FA] dark:bg-[#151722] text-[#686B84] dark:text-[#8E93AA] inline-flex items-center justify-center shrink-0">
                                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <use :href="'#sh-ico-' + typeIcon(ev.content_type)"></use>
                                                    </svg>
                                                </span>
                                            </template>

                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[12px] font-semibold text-primary-ink dark:text-primary-dark-text tabular-nums" x-text="ev.time_label"></span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10.5px] font-medium capitalize border" :class="statusPillClass(ev.status)" x-text="ev.status.replace(/_/g, ' ')"></span>
                                                </div>
                                                <span class="text-[14px] font-semibold text-[#141522] dark:text-[#F4F5FA] block truncate mt-0.5" x-text="ev.title"></span>
                                                <div class="flex flex-wrap items-center gap-2 mt-1 text-[11.5px] text-[#686B84] dark:text-[#8E93AA]">
                                                    <span class="inline-flex items-center gap-1">
                                                        <template x-for="pl in (ev.platforms || []).slice(0, 4)" :key="ev.id + '-ap-' + pl">
                                                            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformColor(pl) }" :title="platformLabel(pl)"></span>
                                                        </template>
                                                    </span>
                                                    <span class="truncate" x-text="ev.author + (ev.campaign ? ' · ' + ev.campaign : '')"></span>
                                                </div>
                                            </div>
                                        </div>
                                        <x-ui.icon name="chevron-right" size="sm" class="text-[#8E92A6] shrink-0" />
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            <!-- Subtle Keyboard Shortcut Bar (Desktop) -->
            <div class="hidden lg:flex items-center justify-between gap-4 px-1 text-[11.5px] text-[#7A7E96] dark:text-[#7C8098]">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="inline-flex items-center gap-1"><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">T</kbd> Today</span>
                    <span class="inline-flex items-center gap-1"><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">M</kbd><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">W</kbd><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">D</kbd><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">A</kbd> Views</span>
                    <span class="inline-flex items-center gap-1"><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">&larr;</kbd><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">&rarr;</kbd> Step</span>
                    <span class="inline-flex items-center gap-1"><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">Q</kbd> Queue</span>
                </div>
                <span>Drag scheduled or approved posts onto any date cell to reschedule</span>
            </div>
        </div>

        <!-- 5. COLLAPSIBLE UNSCHEDULED QUEUE RAIL -->
        <aside x-show="queueOpen"
               x-cloak
               x-transition:enter="ease-out duration-[160ms]"
               x-transition:enter-start="opacity-0 translate-y-1 xl:translate-y-0 xl:translate-x-2"
               x-transition:enter-end="opacity-100 translate-y-0 xl:translate-x-0"
               class="w-full xl:w-[296px] shrink-0 hub-card overflow-hidden">
            <header class="px-4 py-3 border-b border-[#ECEDF5] dark:border-[#1D202B] bg-[#F7F8FC] dark:bg-[#101219] flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <h2 class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Unscheduled queue</h2>
                    <p class="text-[11.5px] text-[#686B84] dark:text-[#8E93AA]">Approved posts can be dragged onto a day</p>
                </div>
                <button type="button" @click.prevent="toggleQueue()" aria-label="Close queue panel" class="w-7 h-7 rounded-[7px] text-[#686B84] hover:text-[#141522] dark:hover:text-white hover:bg-[#EAEBF5] dark:hover:bg-[#1A1D29] inline-flex items-center justify-center cursor-pointer shrink-0">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </header>

            <div class="p-3 space-y-2 max-h-[620px] overflow-y-auto thin-scrollbar">
                <template x-for="item in filteredUnscheduled()" :key="'uq-' + item.id">
                    <div :draggable="item.can_reschedule"
                         @dragstart="onDragStart(item, true, $event)"
                         @dragend="onDragEnd()"
                         @click="openEvent(item, true)"
                         class="p-2.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#222532] bg-white dark:bg-[#0E1016] hover:border-primary transition-colors space-y-2"
                         :class="item.can_reschedule ? 'cursor-grab active:cursor-grabbing' : 'cursor-pointer'">
                        <div class="flex items-start gap-2.5">
                            <template x-if="item.thumb">
                                <img :src="item.thumb" alt="" class="w-10 h-10 rounded-[7px] object-cover shrink-0 bg-[#E8EAF4] dark:bg-[#1B1E2A]">
                            </template>
                            <template x-if="!item.thumb">
                                <span class="w-10 h-10 rounded-[7px] bg-[#F4F5FA] dark:bg-[#151722] text-[#686B84] dark:text-[#8E93AA] inline-flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <use :href="'#sh-ico-' + typeIcon(item.content_type)"></use>
                                    </svg>
                                </span>
                            </template>

                            <div class="min-w-0 flex-1">
                                <p class="text-[12.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] line-clamp-2 leading-snug" x-text="item.title"></p>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="px-1.5 py-0.5 rounded-[5px] text-[10px] font-medium capitalize border" :class="statusPillClass(item.status)" x-text="item.status.replace(/_/g, ' ')"></span>
                                    <span class="flex items-center gap-0.5 ml-auto">
                                        <template x-for="pl in (item.platforms || []).slice(0, 3)" :key="item.id + '-qp-' + pl">
                                            <span class="w-1.5 h-1.5 rounded-full" :style="{ backgroundColor: platformColor(pl) }"></span>
                                        </template>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <div x-show="filteredUnscheduled().length === 0" class="py-8 px-4 text-center">
                    <span class="w-9 h-9 rounded-[10px] bg-[#F4F5FA] dark:bg-[#151722] text-[#70748B] inline-flex items-center justify-center mx-auto">
                        <x-ui.icon name="check-circle-2" size="md" />
                    </span>
                    <p class="text-[12.5px] font-medium text-[#141522] dark:text-[#F4F5FA] mt-2">Queue is clear</p>
                    <p class="text-[11.5px] text-[#686B84] dark:text-[#8E93AA] mt-0.5">No unscheduled drafts or approved posts waiting.</p>
                </div>
            </div>
        </aside>
    </div>

    <!-- 6. FLOATING UNDO TOAST AFTER DRAG-AND-DROP -->
    <template x-teleport="body">
        <div x-show="undoData"
             x-cloak
             x-transition:enter="ease-out duration-[180ms]"
             x-transition:enter-start="opacity-0 translate-y-3"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="ease-in duration-[120ms]"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-2"
             role="status"
             class="fixed bottom-20 lg:bottom-6 left-1/2 -translate-x-1/2 z-50 flex items-center gap-3 px-4 py-2.5 rounded-[12px] bg-[#141522] dark:bg-[#1D202E] text-white border border-white/10 text-[13px]"
             style="box-shadow: var(--shadow-dialog);">
            <x-ui.icon name="check-circle-2" size="sm" class="text-emerald-400 shrink-0" />
            <span class="font-medium whitespace-nowrap" x-text="undoData?.label"></span>
            <button type="button"
                    @click.prevent="undoLastMove()"
                    class="px-2.5 py-1 rounded-[7px] bg-white/12 hover:bg-white/22 text-white text-[12px] font-semibold cursor-pointer">
                Undo
            </button>
        </div>
    </template>

    <!-- 7. EVENT INSPECTOR & QUICK-RESCHEDULE DRAWER -->
    <x-ui.drawer show="selectedEvent !== null" title="Broadcast schedule" subtitle="Inspect media, copy & reschedule" size="md" close="selectedEvent = null">
        <template x-if="selectedEvent">
            <div class="space-y-4">
                <!-- Media Banner Preview -->
                <template x-if="selectedEvent.thumb">
                    <div class="relative rounded-[12px] overflow-hidden border border-[#E5E7F0] dark:border-[#222532] bg-[#F4F5FA] dark:bg-[#141620] aspect-[16/9]">
                        <img :src="selectedEvent.thumb" alt="" class="w-full h-full object-cover">
                        <span x-show="selectedEvent.is_video" class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 px-2 py-1 rounded-full bg-black/75 text-white text-[11px] font-medium">
                            <x-ui.icon name="play" size="xs" /> Video
                        </span>
                    </div>
                </template>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold capitalize border" :class="statusPillClass(selectedEvent.status)" x-text="selectedEvent.status.replace(/_/g, ' ')"></span>
                        <span class="text-[11.5px] font-medium text-[#686B84] dark:text-[#8E93AA]" x-text="typeLabel(selectedEvent.content_type)"></span>
                        <span class="ml-auto text-[12px] font-semibold text-primary-ink dark:text-primary-dark-text tabular-nums" x-text="selectedEvent.date_label + ' · ' + selectedEvent.time_label"></span>
                    </div>
                    <h3 class="text-[16.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] mt-2 leading-snug" x-text="selectedEvent.title"></h3>
                </div>

                <!-- Copyable Caption -->
                <div class="p-3.5 rounded-[10px] bg-[#F7F8FC] dark:bg-[#12141C] border border-[#E5E7F0] dark:border-[#222532] space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11.5px] font-medium text-[#686B84] dark:text-[#8E93AA]">Caption</span>
                        <button type="button"
                                x-show="selectedEvent.caption"
                                @click.prevent="copyCaption(selectedEvent.caption)"
                                class="inline-flex items-center gap-1 text-[11.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer">
                            <x-ui.icon name="copy" size="xs" /> Copy
                        </button>
                    </div>
                    <p class="text-[13px] text-[#1D1E2C] dark:text-[#EAEBF2] leading-relaxed whitespace-pre-line max-h-[160px] overflow-y-auto thin-scrollbar" x-text="selectedEvent.caption || 'No caption written yet.'"></p>
                </div>

                <!-- Meta Grid -->
                <div class="grid grid-cols-2 gap-2.5 text-[12px]">
                    <div class="p-3 rounded-[9px] bg-[#F7F8FC] dark:bg-[#12141C] border border-[#E5E7F0] dark:border-[#222532]">
                        <span class="text-[#686B84] dark:text-[#8E93AA] block">Author</span>
                        <span class="font-semibold text-[#141522] dark:text-[#F4F5FA] mt-0.5 block truncate" x-text="selectedEvent.author"></span>
                    </div>
                    <div class="p-3 rounded-[9px] bg-[#F7F8FC] dark:bg-[#12141C] border border-[#E5E7F0] dark:border-[#222532]">
                        <span class="text-[#686B84] dark:text-[#8E93AA] block">Campaign</span>
                        <span class="font-semibold text-[#141522] dark:text-[#F4F5FA] mt-0.5 block truncate" x-text="selectedEvent.campaign || 'General'"></span>
                    </div>
                </div>

                <!-- Platform Chips -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <template x-for="pl in (selectedEvent.platforms || [])" :key="'drw-p-' + pl">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border border-[#E5E7F0] dark:border-[#242736] bg-white dark:bg-[#101219] text-[12px] font-medium text-[#1D1E2C] dark:text-[#EAEBF2]">
                            <span class="w-2 h-2 rounded-full" :style="{ backgroundColor: platformColor(pl) }"></span>
                            <span x-text="platformLabel(pl)"></span>
                        </span>
                    </template>
                </div>

                <!-- Inline AJAX Reschedule + Quick Presets -->
                <template x-if="selectedEvent.can_reschedule">
                    <form @submit.prevent="submitDrawerReschedule()"
                          class="space-y-3 pt-3 border-t border-[#ECEDF5] dark:border-[#1D202B]">
                        <div class="flex items-center justify-between gap-2">
                            <label for="calendar_reschedule_input" class="form-label !mb-0" x-text="selectedIsUnscheduled ? 'Schedule date & time' : 'Reschedule date & time'"></label>
                            <span class="text-[11px] text-[#7A7E96]" x-text="workspaceTz"></span>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click.prevent="applyQuickPreset('plus2h')" class="px-2.5 py-1 rounded-[7px] bg-[#F3F4FA] dark:bg-[#171923] hover:bg-primary-soft dark:hover:bg-primary/20 text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors cursor-pointer">In 2 hours</button>
                            <button type="button" @click.prevent="applyQuickPreset('tomorrow10')" class="px-2.5 py-1 rounded-[7px] bg-[#F3F4FA] dark:bg-[#171923] hover:bg-primary-soft dark:hover:bg-primary/20 text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors cursor-pointer">Tomorrow 10:00</button>
                            <button type="button" @click.prevent="applyQuickPreset('plus3d')" class="px-2.5 py-1 rounded-[7px] bg-[#F3F4FA] dark:bg-[#171923] hover:bg-primary-soft dark:hover:bg-primary/20 text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors cursor-pointer">+3 days</button>
                            <button type="button" @click.prevent="applyQuickPreset('plus1w')" class="px-2.5 py-1 rounded-[7px] bg-[#F3F4FA] dark:bg-[#171923] hover:bg-primary-soft dark:hover:bg-primary/20 text-[11.5px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors cursor-pointer">+1 week</button>
                        </div>

                        <input id="calendar_reschedule_input"
                               type="datetime-local"
                               x-model="newScheduleDate"
                               required
                               class="form-input">

                        <button type="submit"
                                :disabled="rescheduling"
                                class="btn-base btn-soft btn-sm btn-mobile-touch w-full">
                            <span x-text="rescheduling ? 'Saving slot...' : (selectedIsUnscheduled ? 'Assign schedule slot' : 'Update release slot')"></span>
                        </button>
                    </form>
                </template>
            </div>
        </template>

        <x-slot:footer>
            <button type="button" @click="selectedEvent = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Close</button>
            <a :href="selectedEvent ? selectedEvent.edit_url : '#'" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                Open in Studio
            </a>
        </x-slot:footer>
    </x-ui.drawer>
</div>
@endsection
