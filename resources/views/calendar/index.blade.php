@extends('layouts.app')

@section('title', 'Publishing Calendar')
@section('page_title', 'Publishing Calendar')

@section('content')
<div x-data="{
        viewMode: window.innerWidth < 1024 ? 'list' : 'month',
        selectedEvent: null,
        selectedDay: '',
        newScheduleDate: '',
        openEvent(ev) {
            this.selectedEvent = ev;
            this.newScheduleDate = ev.scheduled_input || '';
        }
     }"
     class="space-y-5 sm:space-y-6">

    <!-- Calendar Controls Toolbar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#E4E4E7]">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-[20px] sm:text-[24px] font-semibold text-[#111114] tracking-tight">
                {{ $date->format('F Y') }}
            </h2>

            <div class="flex items-center gap-1.5">
                <a href="{{ route('calendar.index', ['month' => $date->copy()->subMonth()->format('Y-m')]) }}"
                   class="btn-icon !w-9 !h-9"
                   aria-label="Previous month"
                   title="Previous month">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <a href="{{ route('calendar.index', ['month' => now()->format('Y-m')]) }}"
                   class="btn-base btn-secondary btn-sm">
                    Today
                </a>
                <a href="{{ route('calendar.index', ['month' => $date->copy()->addMonth()->format('Y-m')]) }}"
                   class="btn-icon !w-9 !h-9"
                   aria-label="Next month"
                   title="Next month">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>

            <span class="text-[12px] text-[#71717A] font-mono hidden sm:inline">
                ({{ config('app.timezone', 'UTC') }})
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <!-- View Segmented Control (hidden on mobile where Agenda is enforced) -->
            <div class="hidden md:inline-flex p-1 rounded-[10px] bg-[#ECECEE] border border-[#E4E4E7]" role="group" aria-label="Calendar view">
                <button type="button"
                        @click="viewMode = 'month'"
                        class="min-h-[32px] px-3 rounded-[8px] text-[12px] font-medium transition-colors"
                        :class="viewMode === 'month' ? 'bg-white text-[#111114] shadow-xs font-semibold' : 'text-[#52525B] hover:text-[#111114]'">
                    Month
                </button>
                <button type="button"
                        @click="viewMode = 'list'"
                        class="min-h-[32px] px-3 rounded-[8px] text-[12px] font-medium transition-colors"
                        :class="viewMode === 'list' ? 'bg-white text-[#111114] shadow-xs font-semibold' : 'text-[#52525B] hover:text-[#111114]'">
                    List
                </button>
            </div>

            <form action="{{ route('calendar.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1 sm:flex-initial">
                <input type="hidden" name="month" value="{{ $date->format('Y-m') }}">
                <select name="platform" onchange="this.form.submit()" aria-label="Filter platform" class="form-input !min-h-[38px] !py-1.5 text-[13px] w-auto flex-1 sm:flex-initial">
                    <option value="">All platforms</option>
                    <option value="instagram" {{ request('platform') === 'instagram' ? 'selected' : '' }}>Instagram</option>
                    <option value="facebook" {{ request('platform') === 'facebook' ? 'selected' : '' }}>Facebook</option>
                    <option value="linkedin" {{ request('platform') === 'linkedin' ? 'selected' : '' }}>LinkedIn</option>
                    <option value="youtube" {{ request('platform') === 'youtube' ? 'selected' : '' }}>YouTube</option>
                    <option value="tiktok" {{ request('platform') === 'tiktok' ? 'selected' : '' }}>TikTok</option>
                    <option value="twitter" {{ request('platform') === 'twitter' ? 'selected' : '' }}>X</option>
                    <option value="threads" {{ request('platform') === 'threads' ? 'selected' : '' }}>Threads</option>
                    <option value="whatsapp" {{ request('platform') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                </select>

                <select name="status" onchange="this.form.submit()" aria-label="Filter status" class="form-input !min-h-[38px] !py-1.5 text-[13px] w-auto flex-1 sm:flex-initial">
                    <option value="">All statuses</option>
                    <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                </select>
            </form>

            @can('content.create')
            <a href="{{ route('content.create') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>New post</span>
            </a>
            @endcan
        </div>
    </div>

    <!-- DESKTOP & TABLET MONTH GRID -->
    <div x-show="viewMode === 'month'" class="hidden md:block hub-card overflow-hidden">
        <div class="grid grid-cols-7 border-b border-[#E4E4E7] bg-[#F4F4F5] text-center text-[12px] font-semibold text-[#52525B] py-2.5">
            <div>Sun</div>
            <div>Mon</div>
            <div>Tue</div>
            <div>Wed</div>
            <div>Thu</div>
            <div>Fri</div>
            <div>Sat</div>
        </div>

        @php
            $startOfMonth = $date->copy()->startOfMonth();
            $firstDayOfWeek = $startOfMonth->dayOfWeek;
            $daysInMonth = $date->daysInMonth;
            $prevMonthDays = $startOfMonth->copy()->subMonth()->daysInMonth;
        @endphp

        <div class="grid grid-cols-7 auto-rows-fr divide-x divide-y divide-[#E4E4E7]">
            @for($i = $firstDayOfWeek - 1; $i >= 0; $i--)
                <div class="min-h-[118px] p-2 bg-[#F4F4F5]/70 text-[#71717A] text-[12px] tabular-nums">
                    <span>{{ $prevMonthDays - $i }}</span>
                </div>
            @endfor

            @for($d = 1; $d <= $daysInMonth; $d++)
                @php
                    $currentDayDate = $date->copy()->day($d);
                    $dateStr = $currentDayDate->toDateString();
                    $dayEvents = $events->filter(function($e) use ($dateStr) {
                        $eDate = $e->scheduled_at ?? $e->published_at;
                        return $eDate && $eDate->toDateString() === $dateStr;
                    });
                    $isToday = $dateStr === now()->toDateString();
                @endphp

                <div class="min-h-[118px] p-2 bg-white hover:bg-[#F4F4F5]/80 transition-colors flex flex-col justify-between gap-2">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-[12px] font-semibold tabular-nums {{ $isToday ? 'w-6 h-6 rounded-full bg-[#FFD426] text-[#111114] font-bold flex items-center justify-center' : 'text-[#111114]' }}">
                                {{ $d }}
                            </span>
                            @if($dayEvents->count() > 0)
                                <span class="text-[11px] font-medium text-[#71717A] tabular-nums">{{ $dayEvents->count() }}</span>
                            @endif
                        </div>

                        <div class="space-y-1">
                            @foreach($dayEvents as $post)
                            @php
                                $evTime = ($post->scheduled_at ?? $post->published_at);
                                $payload = [
                                    'id' => $post->id,
                                    'title' => $post->title,
                                    'caption' => $post->default_caption,
                                    'status' => $post->status,
                                    'platforms' => $post->target_platforms,
                                    'author' => $post->author->name ?? 'Staff',
                                    'time_label' => $evTime?->format('M d, Y · h:i A'),
                                    'scheduled_input' => $post->scheduled_at?->format('Y-m-d\TH:i'),
                                    'edit_url' => route('content.edit', $post),
                                    'reschedule_url' => route('calendar.reschedule', $post),
                                ];
                            @endphp
                            <button type="button"
                                    @click="openEvent({{ json_encode($payload) }})"
                                    class="w-full p-1.5 rounded-[8px] border text-left transition-colors {{ $post->status === 'published' ? 'border-[#BBF7D0] bg-[#ECFDF5] text-[#15803D] hover:bg-[#DCFCE7]' : 'border-[#FDE047] bg-[#FFFBEB] text-[#111114] hover:bg-[#FFF3B8]' }}">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] font-semibold capitalize truncate">{{ $post->target_platforms[0] ?? 'Post' }}</span>
                                    <span class="text-[10px] tabular-nums shrink-0">{{ $evTime ? $evTime->format('h:i A') : '' }}</span>
                                </div>
                                <span class="text-[11px] font-semibold text-[#111114] block truncate mt-0.5">{{ $post->title }}</span>
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    <!-- AGENDA LIST VIEW (Mobile Default + Tablet/Desktop List Toggle) -->
    <div :class="viewMode === 'list' ? 'block' : 'block md:hidden'" class="space-y-4">
        <!-- Mobile Horizontal Date Strip for Days With Activity -->
        @php
            $groupedDays = $events->sortBy(fn($e) => $e->scheduled_at ?? $e->published_at)
                ->groupBy(fn($e) => ($e->scheduled_at ?? $e->published_at)?->toDateString());
        @endphp

        @if($groupedDays->isNotEmpty())
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <button type="button"
                    @click="selectedDay = ''"
                    class="min-h-[38px] px-3.5 rounded-[10px] text-[12px] font-medium border shrink-0 transition-colors"
                    :class="selectedDay === '' ? 'bg-[#111114] text-[#FFD426] border-[#111114]' : 'bg-white text-[#52525B] border-[#E4E4E7]'">
                All dates ({{ $events->count() }})
            </button>
            @foreach($groupedDays as $dayKey => $dayItems)
                @php $dayCarbon = \Carbon\Carbon::parse($dayKey); @endphp
                <button type="button"
                        @click="selectedDay = '{{ $dayKey }}'"
                        class="min-h-[38px] px-3 rounded-[10px] text-[12px] font-medium border shrink-0 transition-colors tabular-nums"
                        :class="selectedDay === '{{ $dayKey }}' ? 'bg-[#FFD426] text-[#111114] border-[#EAB308] font-semibold' : 'bg-white text-[#52525B] border-[#E4E4E7]'">
                    {{ $dayCarbon->format('M d') }} ({{ $dayItems->count() }})
                </button>
            @endforeach
        </div>
        @endif

        @if($events->isEmpty())
            <x-ui.empty-state
                icon="calendar"
                title="No scheduled posts this month"
                description="Create or schedule a broadcast in Content Studio to populate your editorial calendar."
                :actionHref="route('content.create')"
                actionLabel="Schedule post" />
        @else
            <div class="space-y-3">
                @foreach($events->sortBy(fn($e) => $e->scheduled_at ?? $e->published_at) as $event)
                @php
                    $evTime = $event->scheduled_at ?? $event->published_at;
                    $dayKey = $evTime?->toDateString() ?? '';
                    $payload = [
                        'id' => $event->id,
                        'title' => $event->title,
                        'caption' => $event->default_caption,
                        'status' => $event->status,
                        'platforms' => $event->target_platforms,
                        'author' => $event->author->name ?? 'Staff',
                        'time_label' => $evTime?->format('M d, Y · h:i A'),
                        'scheduled_input' => $event->scheduled_at?->format('Y-m-d\TH:i'),
                        'edit_url' => route('content.edit', $event),
                        'reschedule_url' => route('calendar.reschedule', $event),
                    ];
                @endphp
                <div x-show="selectedDay === '' || selectedDay === '{{ $dayKey }}'"
                     class="hub-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                        <div class="w-11 h-11 rounded-[10px] bg-[#111114] text-[#FFD426] flex flex-col items-center justify-center shrink-0 tabular-nums">
                            <span class="text-[14px] font-semibold leading-none">{{ $evTime->format('d') }}</span>
                            <span class="text-[10px] font-medium uppercase mt-0.5">{{ $evTime->format('M') }}</span>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-0.5">
                                <h3 class="font-semibold text-[14px] text-[#111114] truncate">{{ $event->title }}</h3>
                                <x-ui.status-badge :status="$event->status" />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[12px] text-[#52525B] tabular-nums">
                                <span>{{ $evTime->format('h:i A') }}</span>
                                <span aria-hidden="true">&bull;</span>
                                <span>{{ $event->author->name ?? 'Staff' }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                @foreach($event->target_platforms ?? [] as $p)
                                    <x-ui.platform-badge :platform="$p" />
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#E4E4E7]">
                        <button type="button"
                                @click="openEvent({{ json_encode($payload) }})"
                                class="btn-base btn-secondary btn-sm btn-mobile-touch w-full sm:w-auto">
                            Details
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- EVENT DETAIL / RESCHEDULE DIALOG & MOBILE SHEET -->
    <x-ui.modal show="selectedEvent !== null" title="Broadcast details" size="sm" close="selectedEvent = null">
        <template x-if="selectedEvent">
            <div class="space-y-4">
                <div>
                    <span class="text-[12px] font-medium text-[#A16207] tabular-nums" x-text="selectedEvent.time_label"></span>
                    <h4 class="text-[16px] font-semibold text-[#111114] mt-1" x-text="selectedEvent.title"></h4>
                    <p class="text-[13px] text-[#52525B] mt-1.5 leading-relaxed" x-text="selectedEvent.caption || 'No caption written.'"></p>
                </div>

                <div class="p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px] space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-[#52525B]">Author</span>
                        <span class="font-medium text-[#111114]" x-text="selectedEvent.author"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#52525B]">Status</span>
                        <span class="font-medium text-[#111114] capitalize" x-text="selectedEvent.status"></span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-[#52525B]">Platforms</span>
                        <span class="font-medium text-[#111114] capitalize text-right" x-text="(selectedEvent.platforms || []).join(', ')"></span>
                    </div>
                </div>

                @if(!auth()->user()->hasRole('Creator'))
                <template x-if="selectedEvent.status === 'scheduled'">
                    <form :action="selectedEvent.reschedule_url" method="POST" class="space-y-3 pt-2 border-t border-[#E4E4E7]">
                        @csrf
                        <div>
                            <label for="calendar_reschedule_input" class="form-label">Reschedule date & time</label>
                            <input id="calendar_reschedule_input" type="datetime-local" name="scheduled_at" x-model="newScheduleDate" required class="form-input">
                        </div>
                        <button type="submit" class="btn-base btn-dark btn-sm btn-mobile-touch w-full">
                            Update schedule
                        </button>
                    </form>
                </template>
                @endif
            </div>
        </template>

        <x-slot:footer>
            <button type="button" @click="selectedEvent = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Close</button>
            <a :href="selectedEvent ? selectedEvent.edit_url : '#'" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                Open in editor
            </a>
        </x-slot:footer>
    </x-ui.modal>

</div>
@endsection
