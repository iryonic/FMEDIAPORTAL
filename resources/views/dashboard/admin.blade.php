@extends('layouts.app')

@section('title', 'Editorial Desk')
@section('page_title', 'Editorial Review Desk')

@section('content')
@php
    $firstName = Str::before(auth()->user()->name, ' ');
    $weekPublished = (int) $chartPublished->sum();
@endphp

<div class="space-y-6">
    <!-- Top Desk Bar -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-[24px] sm:text-[27px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] leading-tight">
                Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ $firstName }}
            </h1>
            <p class="text-[13px] text-[#5D6078] dark:text-[#9A9FB5] mt-1">
                @if($totalSubmissions > 0)
                    {{ $totalSubmissions }} creator {{ Str::plural('submission', $totalSubmissions) }} waiting in your review desk.
                @else
                    Review desk is clear — keep scheduled slots moving smoothly.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('approvals.index') }}" class="btn-base btn-soft btn-sm">
                <x-ui.icon name="inbox" class="w-4 h-4" />
                <span class="tabular-nums">Approval Desk ({{ $totalSubmissions }})</span>
            </a>
            @can('content.create')
                <a href="{{ route('content.create') }}" class="btn-base btn-primary">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    <span>Create Content</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Modern Editorial Metric Bento Strip -->
    <div class="hub-card overflow-hidden">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-[#E5E7F0] dark:bg-[#222430]">
            <a href="{{ route('approvals.index') }}" class="bg-white dark:bg-[#0B0B0D] px-5 py-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex items-center justify-between gap-3">
                <div>
                    <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5] block">Awaiting review</span>
                    <span class="text-[24px] font-semibold tracking-[-0.025em] {{ $totalSubmissions > 0 ? 'text-[#B45309] dark:text-[#FBBF24]' : 'text-[#141522] dark:text-[#F4F5FA]' }} tabular-nums block mt-0.5">{{ $totalSubmissions }}</span>
                </div>
                <span class="w-9 h-9 rounded-[10px] {{ $totalSubmissions > 0 ? 'bg-[#FFFBEB] dark:bg-[#291E05] text-[#B45309] dark:text-[#FBBF24]' : 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' }} inline-flex items-center justify-center shrink-0">
                    <x-ui.icon name="inbox" class="w-4 h-4" />
                </span>
            </a>

            <a href="{{ route('publishing.queue') }}" class="bg-white dark:bg-[#0B0B0D] px-5 py-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex items-center justify-between gap-3">
                <div>
                    <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5] block">Scheduled &amp; approved</span>
                    <span class="text-[24px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] tabular-nums block mt-0.5">{{ $scheduledCount }} <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#9A9FB5]">· {{ $approvedCount }} ready</span></span>
                </div>
                <span class="w-9 h-9 rounded-[10px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center shrink-0">
                    <x-ui.icon name="calendar-check" class="w-4 h-4" />
                </span>
            </a>

            <a href="{{ route('publishing.published') }}" class="bg-white dark:bg-[#0B0B0D] px-5 py-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex items-center justify-between gap-3">
                <div>
                    <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5] block">Published total</span>
                    <span class="text-[24px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] tabular-nums block mt-0.5">{{ number_format($publishedCount) }}</span>
                </div>
                <span class="w-9 h-9 rounded-[10px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] inline-flex items-center justify-center shrink-0">
                    <x-ui.icon name="send" class="w-4 h-4" />
                </span>
            </a>

            <a href="{{ $failedCount > 0 ? route('publishing.failed') : route('social.accounts') }}" class="bg-white dark:bg-[#0B0B0D] px-5 py-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex items-center justify-between gap-3">
                <div>
                    <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5] block">{{ $failedCount > 0 ? 'Failed jobs' : 'Connected channels' }}</span>
                    <span class="text-[24px] font-semibold tracking-[-0.025em] {{ $failedCount > 0 ? 'text-[#D92D20] dark:text-[#F87171]' : 'text-[#141522] dark:text-[#F4F5FA]' }} tabular-nums block mt-0.5">{{ $failedCount > 0 ? $failedCount : $connectedAccounts->count() }}</span>
                </div>
                <span class="w-9 h-9 rounded-[10px] {{ $failedCount > 0 ? 'bg-[#FEF3F2] dark:bg-[#2C0B0E] text-[#D92D20] dark:text-[#F87171]' : 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' }} inline-flex items-center justify-center shrink-0">
                    <x-ui.icon :name="$failedCount > 0 ? 'alert-octagon' : 'wifi'" class="w-4 h-4" />
                </span>
            </a>
        </div>
    </div>

    <!-- Primary Editorial Column (8 cols) + Right Insights Rail (4 cols) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <div class="xl:col-span-8 space-y-5">
            <!-- Keyboard-Ready Editorial Triage Queue -->
            <section class="hub-card overflow-hidden"
                     x-data="{
                         deskFilter: 'all',
                         triageIdx: 0,
                         visibleReviewLinks() {
                             return Array.from(this.$el.querySelectorAll('[data-triage-row]')).filter((el) => el.offsetParent !== null);
                         },
                         stepTriage(delta) {
                             const rows = this.visibleReviewLinks();
                             if (!rows.length) return;
                             this.triageIdx = (this.triageIdx + delta + rows.length) % rows.length;
                         },
                         openTriage() {
                             const rows = this.visibleReviewLinks();
                             const target = rows[this.triageIdx] || rows[0];
                             if (target?.href) window.location.href = target.href;
                         }
                     }"
                     @keydown.window="
                         if ($event.target && ['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName) || $event.target?.isContentEditable) return;
                         if ($event.key === 'j') { $event.preventDefault(); stepTriage(1); }
                         else if ($event.key === 'k') { $event.preventDefault(); stepTriage(-1); }
                         else if ($event.key === 'Enter' && visibleReviewLinks().length && !$event.target.closest('a,button')) { openTriage(); }
                     ">
                <header class="px-5 py-4 border-b border-[#E5E7F0] dark:border-[#222430] flex flex-wrap items-center justify-between gap-2.5 bg-[#F7F8FC] dark:bg-[#11131B]">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-[15.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Awaiting review</h2>
                            @if($totalSubmissions > 0)
                                <kbd class="hidden xl:inline-flex studio-kbd !text-[10.5px] !py-0 !px-1.5">J/K &middot; Enter</kbd>
                            @endif
                        </div>
                        <p class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5]">Team submissions ready for sign-off</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($pendingApprovals->isNotEmpty())
                            <div class="inline-flex p-0.5 rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5">
                                <button type="button" @click="deskFilter = 'all'; triageIdx = 0" class="min-h-[26px] px-2.5 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="deskFilter === 'all' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">All</button>
                                <button type="button" @click="deskFilter = 'media'; triageIdx = 0" class="min-h-[26px] px-2.5 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="deskFilter === 'media' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">With media</button>
                                <button type="button" @click="deskFilter = 'text'; triageIdx = 0" class="min-h-[26px] px-2.5 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="deskFilter === 'text' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Text only</button>
                            </div>
                        @endif
                        <a href="{{ route('approvals.index') }}" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Open all</a>
                    </div>
                </header>

                @if($pendingApprovals->isEmpty())
                    <div class="p-10 text-center space-y-2.5">
                        <span class="w-10 h-10 rounded-[10px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] inline-flex items-center justify-center mx-auto">
                            <x-ui.icon name="check-circle-2" class="w-5 h-5" />
                        </span>
                        <h3 class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Review desk is clear</h3>
                        <p class="text-[13px] text-[#5D6078] dark:text-[#9A9FB5]">No pending posts waiting for approval right now.</p>
                        <div class="pt-1 flex flex-wrap justify-center gap-2">
                            <a href="{{ route('publishing.queue') }}" class="btn-base btn-secondary btn-sm">Check publishing queue</a>
                            @can('content.create')
                                <a href="{{ route('content.create') }}" class="btn-base btn-soft btn-sm">Create post</a>
                            @endcan
                        </div>
                    </div>
                @else
                    <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                        @foreach($pendingApprovals as $idx => $item)
                            @php $hasMedia = $item->media->isNotEmpty(); @endphp
                            <div x-show="deskFilter === 'all' || (deskFilter === 'media' && {{ $hasMedia ? 'true' : 'false' }}) || (deskFilter === 'text' && {{ !$hasMedia ? 'true' : 'false' }})"
                                 :class="triageIdx === {{ $idx }} ? 'xl:bg-primary-soft/55' : ''"
                                 class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors group">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-11 h-11 rounded-[9px] border border-[#E5E7F0] dark:border-[#222430] bg-[#F4F5FA] dark:bg-[#14151D] shrink-0 overflow-hidden">
                                        @if($item->media->first())
                                            <x-ui.media-thumb :media="$item->media->first()" class="w-full h-full" />
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-primary-ink dark:text-primary-dark-text"><x-ui.icon name="file-text" class="w-4 h-4" /></div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <span class="text-[14px] font-medium text-[#141522] dark:text-[#F4F5FA] group-hover:text-primary dark:group-hover:text-primary-dark-text transition-colors block truncate">{{ $item->title ?: Str::limit($item->default_caption ?: 'Untitled', 56) }}</span>
                                        <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[12px] text-[#5D6078] dark:text-[#9A9FB5]">
                                            <span>by <span class="font-medium text-[#141522] dark:text-[#F4F5FA]">{{ $item->author?->name ?? 'Creator' }}</span></span>
                                            <span>&middot;</span>
                                            <span>{{ $item->created_at->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <a data-triage-row href="{{ route('approvals.show', $item) }}" class="btn-base btn-soft btn-sm shrink-0">Review</a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Upcoming Scheduled Slots -->
            <section class="hub-card overflow-hidden">
                <header class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] flex items-center justify-between gap-2">
                    <h2 class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Upcoming scheduled slots</h2>
                    <a href="{{ route('calendar.index') }}" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Open calendar</a>
                </header>
                @if($upcomingPosts->isEmpty())
                    <div class="p-6 text-center text-[13px] text-[#5D6078] dark:text-[#9A9FB5]">No upcoming scheduled posts queued right now.</div>
                @else
                    <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                        @foreach($upcomingPosts as $up)
                            <a href="{{ route('content.edit', $up) }}" class="px-5 py-3 flex items-center justify-between gap-3 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors group">
                                <div class="min-w-0">
                                    <span class="text-[13.5px] font-medium text-[#141522] dark:text-[#F4F5FA] group-hover:text-primary dark:group-hover:text-primary-dark-text truncate block">{{ $up->title ?: Str::limit($up->default_caption ?: 'Untitled', 52) }}</span>
                                    <span class="text-[11.5px] text-primary-ink dark:text-primary-dark-text font-medium tabular-nums">{{ optional($up->scheduled_at)->format('D, M j · h:i A') ?? 'Pending slot' }}</span>
                                </div>
                                <x-ui.icon name="chevron-right" class="w-4 h-4 text-[#8E92A6] shrink-0" />
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <!-- Right Rail -->
        <div class="xl:col-span-4 space-y-5">
            <x-ui.live-clock variant="card" />
            <section class="hub-card p-5">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h2 class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">7-day dispatch volume</h2>
                        <p class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5]">Completed posts by day</p>
                    </div>
                    <span class="text-[12px] font-semibold text-primary-ink dark:text-primary-dark-text tabular-nums">{{ $weekPublished }} sent</span>
                </div>
                <div id="adminWeeklyChart" class="w-full min-h-[195px]"></div>
            </section>

            <section class="hub-card overflow-hidden">
                <header class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] flex items-center justify-between">
                    <h2 class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Creator pipeline</h2>
                    <a href="{{ route('team.creators') }}" class="text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">View all</a>
                </header>
                <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                    @forelse($creatorsActivity as $creator)
                        @php $rate = $creator->total_posts > 0 ? round(($creator->approved_posts / $creator->total_posts) * 100) : 0; @endphp
                        <div class="px-5 py-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <x-ui.avatar :user="$creator" size="md" rounded="rounded-[8px]" />
                                    <div class="min-w-0">
                                        <span class="text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA] block truncate">{{ $creator->name }}</span>
                                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5] tabular-nums">{{ $creator->total_posts }} total · {{ $creator->pending_posts }} pending</span>
                                    </div>
                                </div>
                                <span class="text-[12px] font-semibold text-[#00865A] dark:text-[#34D399] tabular-nums shrink-0">{{ $creator->approved_posts }} cleared</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-[#F4F5FA] dark:bg-[#14151D] overflow-hidden">
                                <div class="h-full rounded-full bg-[#00865A] transition-[width] duration-300" style="width: {{ max($creator->approved_posts > 0 ? 6 : 0, $rate) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="p-5 text-center text-[12.5px] text-[#5D6078] dark:text-[#9A9FB5]">No creator activity recorded yet.</div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const el = document.querySelector('#adminWeeklyChart');
    if (!el || typeof window.loadApexCharts !== 'function') return;
    const ApexCharts = await window.loadApexCharts();
    const isDark = document.documentElement.classList.contains('dark');
    const getPrimary = () => (getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim() || '#673DE6');

    const chart = new ApexCharts(el, {
        series: [{ name: 'Published', data: @json($chartPublished->values()) }],
        chart: { type: 'bar', height: 195, fontFamily: '"Plus Jakarta Sans", Inter, sans-serif', toolbar: { show: false } },
        colors: [getPrimary()],
        plotOptions: { bar: { borderRadius: 6, columnWidth: '46%' } },
        dataLabels: { enabled: false },
        grid: { borderColor: isDark ? '#222430' : '#E5E7F0', strokeDashArray: 4, xaxis: { lines: { show: false } } },
        xaxis: {
            categories: @json($chartDates->values()),
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: isDark ? '#9A9FB5' : '#5D6078', fontSize: '11px', fontWeight: 500 } }
        },
        yaxis: {
            min: 0,
            forceNiceScale: true,
            labels: { formatter: (v) => Math.floor(v), style: { colors: isDark ? '#9A9FB5' : '#5D6078', fontSize: '11px', fontWeight: 500 } }
        },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    });
    chart.render();
    const syncTheme = (ev) => {
        const darkNow = !!(ev.detail?.dark ?? document.documentElement.classList.contains('dark'));
        const axisColor = darkNow ? '#9A9FB5' : '#5D6078';
        chart.updateOptions({
            colors: [getPrimary()],
            grid: { borderColor: darkNow ? '#222430' : '#E5E7F0' },
            xaxis: { labels: { style: { colors: axisColor } } },
            yaxis: { labels: { style: { colors: axisColor } } },
            tooltip: { theme: darkNow ? 'dark' : 'light' }
        }, false, true);
    };
    window.addEventListener('theme-changed', syncTheme);
    window.addEventListener('app-theme-changed', syncTheme);
    window.addEventListener('brand-theme-changed', syncTheme);
});
</script>
@endpush
