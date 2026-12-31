@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Command Center')

@section('content')
@php
    $firstName = Str::before(auth()->user()->name, ' ');
    $weekPublished = (int) $chartPublished->sum();
    $weekFailed = (int) $chartFailed->sum();
    $weekTotal = $weekPublished + $weekFailed;
    $successRate = $weekTotal > 0 ? round(($weekPublished / $weekTotal) * 100) : 100;
    $gateAuto = \App\Models\SystemSetting::isAutoApproveEnabled();
    $schedNetworks = $upcomingScheduled->flatMap(fn ($p) => (array) ($p->target_platforms ?? []))->unique()->values();
    $totalPlatCount = max(1, array_sum($platformDist));
@endphp

<div class="space-y-6">
    <!-- Modern Command Header -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-[24px] sm:text-[27px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] leading-tight">
                Welcome back, {{ $firstName }}
            </h1>
            <p class="text-[13px] text-[#5D6078] dark:text-[#9A9FB5] mt-1">
                Live publishing velocity, channel health, and system readiness at a glance.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($failedJobsCount > 0)
                <a href="{{ route('publishing.failed') }}" class="btn-base btn-sm bg-[#FEF3F2] dark:bg-[#2C0B0E] border border-[#FECACA] dark:border-[#4F1519] text-[#D92D20] dark:text-[#F87171]">
                    <x-ui.icon name="alert-octagon" class="w-4 h-4" />
                    <span class="tabular-nums">{{ $failedJobsCount }} failed</span>
                </a>
            @endif

            @if($pendingApprovalsCount > 0)
                <a href="{{ route('approvals.index') }}" class="btn-base btn-soft btn-sm">
                    <x-ui.icon name="check-circle-2" class="w-4 h-4" />
                    <span class="tabular-nums">{{ $pendingApprovalsCount }} to review</span>
                </a>
            @endif

            @can('content.create')
                <a href="{{ route('content.create') }}" class="btn-base btn-primary">
                    <x-ui.icon name="wand-2" class="w-4 h-4" />
                    <span>Create Content</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- Asymmetric Bento Hero Row -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch">
        <!-- Velocity Hero Card (8 cols) -->
        <section class="xl:col-span-8 hub-card p-5 sm:p-6 flex flex-col justify-between gap-4"
                 x-data="{
                     viewMode: 'area',
                     setMode(m) {
                         this.viewMode = m;
                         if (m !== 'table') {
                             this.$nextTick(() => window.dispatchEvent(new CustomEvent('sa-chart-mode', { detail: m })));
                         }
                     }
                 }">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-2.5">
                    <div>
                        <h2 class="text-[15.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Publishing velocity</h2>
                        <p class="text-[12.5px] text-[#5D6078] dark:text-[#9A9FB5]">Last 7 days across connected destinations</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-5 tabular-nums">
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] leading-none">{{ number_format($weekPublished) }}</span>
                            <span class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#9A9FB5] flex items-center gap-1.5 mt-1">
                                <span class="w-2 h-2 rounded-full bg-primary"></span>Published (7d)
                            </span>
                        </div>
                        <span class="w-px h-8 bg-[#E5E7F0] dark:bg-[#222430]" aria-hidden="true"></span>
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.02em] {{ $weekFailed > 0 ? 'text-[#D92D20] dark:text-[#F87171]' : 'text-[#141522] dark:text-[#F4F5FA]' }} leading-none">{{ number_format($weekFailed) }}</span>
                            <span class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#9A9FB5] flex items-center gap-1.5 mt-1">
                                <span class="w-2 h-2 rounded-full bg-[#D92D20]"></span>Failed (7d)
                            </span>
                        </div>
                        <span class="w-px h-8 bg-[#E5E7F0] dark:bg-[#222430]" aria-hidden="true"></span>
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.02em] {{ $successRate >= 90 ? 'text-[#00865A] dark:text-[#34D399]' : 'text-[#B45309] dark:text-[#FBBF24]' }} leading-none">{{ $successRate }}%</span>
                            <span class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#9A9FB5] block mt-1">Delivery rate</span>
                        </div>
                    </div>
                </div>

                <div class="inline-flex p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5" data-tab-glide="segmented" role="tablist">
                    <button type="button" @click="setMode('area')" :aria-selected="(viewMode === 'area').toString()"
                            class="min-h-[28px] px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                            :class="viewMode === 'area' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:text-[#141522] dark:hover:text-white'">Curve</button>
                    <button type="button" @click="setMode('bar')" :aria-selected="(viewMode === 'bar').toString()"
                            class="min-h-[28px] px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                            :class="viewMode === 'bar' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:text-[#141522] dark:hover:text-white'">Bars</button>
                    <button type="button" @click="setMode('table')" :aria-selected="(viewMode === 'table').toString()"
                            class="min-h-[28px] px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                            :class="viewMode === 'table' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5] hover:text-[#141522] dark:hover:text-white'">Table</button>
                </div>
            </div>

            <div x-show="viewMode !== 'table'" id="publishingActivityChart" class="w-full min-h-[250px]"></div>

            <div x-show="viewMode === 'table'" x-cloak class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th class="text-right">Published</th>
                            <th class="text-right">Failed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($chartDates as $idx => $lbl)
                            <tr>
                                <td class="font-medium">{{ $lbl }}</td>
                                <td class="text-right tabular-nums text-primary-ink dark:text-primary-dark-text font-semibold">{{ $chartPublished[$idx] ?? 0 }}</td>
                                <td class="text-right tabular-nums font-medium {{ ($chartFailed[$idx] ?? 0) > 0 ? 'text-[#D92D20] dark:text-[#F87171]' : 'text-[#5D6078] dark:text-[#9A9FB5]' }}">{{ $chartFailed[$idx] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Right 4 cols: Live Date/Time Card + 2x2 Command Bento + Infrastructure Readiness -->
        <div class="xl:col-span-4 flex flex-col gap-5">
            <x-ui.live-clock variant="card" />
            <div class="hub-card overflow-hidden">
                <div class="grid grid-cols-2 gap-px bg-[#E5E7F0] dark:bg-[#222430]">
                    <a href="{{ route('social.accounts') }}" class="bg-white dark:bg-[#0B0B0D] p-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex flex-col justify-between gap-3 group">
                        <div class="flex items-center justify-between">
                            <span class="w-8 h-8 rounded-[9px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center">
                                <x-ui.icon name="radio" class="w-4 h-4" />
                            </span>
                            <span class="w-2 h-2 rounded-full {{ $connectedAccountsCount > 0 ? 'bg-[#00865A]' : 'bg-[#D97706]' }}"></span>
                        </div>
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] tabular-nums leading-none">{{ $connectedAccountsCount }}</span>
                            <span class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5] block mt-1.5">Channels · {{ $activePlatformsCount }} nets</span>
                        </div>
                    </a>

                    <a href="{{ route('publishing.published') }}" class="bg-white dark:bg-[#0B0B0D] p-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex flex-col justify-between gap-3 group">
                        <span class="w-8 h-8 rounded-[9px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] inline-flex items-center justify-center">
                            <x-ui.icon name="send" class="w-4 h-4" />
                        </span>
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] tabular-nums leading-none">{{ number_format($totalPublishedPosts) }}</span>
                            <span class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5] block mt-1.5">Published total</span>
                        </div>
                    </a>

                    <a href="{{ route('publishing.queue') }}" class="bg-white dark:bg-[#0B0B0D] p-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex flex-col justify-between gap-3 group">
                        <span class="w-8 h-8 rounded-[9px] bg-[#EFF6FF] dark:bg-sky-500/15 text-[#1D4ED8] dark:text-sky-400 inline-flex items-center justify-center">
                            <x-ui.icon name="calendar-clock" class="w-4 h-4" />
                        </span>
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] tabular-nums leading-none">{{ $scheduledPostsCount }}</span>
                            <span class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5] block mt-1.5">Scheduled queue</span>
                        </div>
                    </a>

                    <a href="{{ route('team.index') }}" class="bg-white dark:bg-[#0B0B0D] p-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors flex flex-col justify-between gap-3 group">
                        <span class="w-8 h-8 rounded-[9px] bg-[#F4F5FA] dark:bg-[#181922] text-[#4C4F67] dark:text-[#B0B4C8] inline-flex items-center justify-center">
                            <x-ui.icon name="users" class="w-4 h-4" />
                        </span>
                        <div>
                            <span class="text-[24px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] tabular-nums leading-none">{{ $totalEmployees }}</span>
                            <span class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5] block mt-1.5">{{ $totalAdmins }}A · {{ $totalCreators }}C team</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Compact System Readiness Card -->
            <section class="hub-card p-4 space-y-2.5 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Platform readiness</h2>
                    <a href="{{ route('settings.system') }}" class="text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Diagnostics</a>
                </div>
                <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430] text-[12.5px]">
                    <a href="{{ route('settings.integrations') }}" class="py-2 flex items-center justify-between gap-2 hover:text-primary dark:hover:text-primary-dark-text transition-colors">
                        <span class="inline-flex items-center gap-2 text-[#5D6078] dark:text-[#9A9FB5]"><x-ui.icon name="key-round" class="w-3.5 h-3.5" />OAuth apps</span>
                        <span class="font-semibold text-[#141522] dark:text-[#F4F5FA] tabular-nums">{{ $oauthReadyCount ?? 0 }} / {{ $oauthTotalCount ?? 0 }}</span>
                    </a>
                    <a href="{{ route('settings.storage') }}" class="py-2 flex items-center justify-between gap-2 hover:text-primary dark:hover:text-primary-dark-text transition-colors">
                        <span class="inline-flex items-center gap-2 text-[#5D6078] dark:text-[#9A9FB5]"><x-ui.icon name="hard-drive" class="w-3.5 h-3.5" />Active storage</span>
                        <span class="px-2 py-0.5 rounded-[5px] text-[11px] font-semibold {{ ($r2Active ?? false) ? 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' : 'bg-[#F4F5FA] dark:bg-[#181922] text-[#4C4F67] dark:text-[#B0B4C8]' }}">{{ ($r2Active ?? false) ? 'Cloudflare R2' : 'Local Disk' }}</span>
                    </a>
                    <a href="{{ route('settings.general') }}" class="py-2 flex items-center justify-between gap-2 hover:text-primary dark:hover:text-primary-dark-text transition-colors">
                        <span class="inline-flex items-center gap-2 text-[#5D6078] dark:text-[#9A9FB5]"><x-ui.icon name="shield-check" class="w-3.5 h-3.5" />Approval gate</span>
                        <span class="px-2 py-0.5 rounded-[5px] text-[11px] font-semibold {{ $gateAuto ? 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' : 'bg-primary-soft text-primary-ink dark:text-primary-dark-text' }}">{{ $gateAuto ? 'Auto-Approve' : 'Manual Queue' }}</span>
                    </a>
                </div>
            </section>
        </div>
    </div>

    <!-- Secondary Row: Upcoming Schedule + Tabbed Insights Rail -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <section class="xl:col-span-7 hub-card overflow-hidden" x-data="{ schedFilter: 'all' }">
            <header class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <h2 class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Upcoming schedule</h2>
                    <p class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5]">Next queued broadcasts awaiting release</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[12px]">
                    @if($schedNetworks->count() > 1)
                        <div class="inline-flex p-0.5 rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5">
                            <button type="button" @click="schedFilter = 'all'" class="min-h-[26px] px-2 rounded-[6px] text-[11.5px] font-medium cursor-pointer" :class="schedFilter === 'all' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">All</button>
                            @foreach($schedNetworks as $net)
                                <button type="button" @click="schedFilter = '{{ $net }}'" class="min-h-[26px] px-2 rounded-[6px] text-[11.5px] font-medium capitalize cursor-pointer" :class="schedFilter === '{{ $net }}' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">{{ ucfirst($net) }}</button>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('calendar.index') }}" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Calendar</a>
                </div>
            </header>

            @if($upcomingScheduled->isEmpty())
                <div class="p-8 text-center space-y-2.5">
                    <span class="w-10 h-10 rounded-[10px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center mx-auto">
                        <x-ui.icon name="calendar-clock" class="w-5 h-5" />
                    </span>
                    <p class="text-[14px] font-medium text-[#141522] dark:text-[#F4F5FA]">No upcoming scheduled posts</p>
                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#9A9FB5]">Queue posts in Content Studio to populate your timeline.</p>
                    @can('content.create')
                        <a href="{{ route('content.create') }}" class="btn-base btn-soft btn-sm mt-1">Schedule a post</a>
                    @endcan
                </div>
            @else
                <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                    @foreach($upcomingScheduled as $post)
                        @php $plats = (array) ($post->target_platforms ?? []); @endphp
                        <a href="{{ route('content.edit', $post) }}"
                           data-plats="{{ json_encode($plats) }}"
                           x-show="schedFilter === 'all' || JSON.parse($el.dataset.plats).includes(schedFilter)"
                           class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] transition-colors group">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-11 h-11 rounded-[9px] border border-[#E5E7F0] dark:border-[#222430] bg-[#F4F5FA] dark:bg-[#14151D] shrink-0 overflow-hidden">
                                    @if($post->media->first())
                                        <x-ui.media-thumb :media="$post->media->first()" class="w-full h-full" />
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-primary-ink dark:text-primary-dark-text"><x-ui.icon name="file-text" class="w-4 h-4" /></div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[13.5px] font-medium text-[#141522] dark:text-[#F4F5FA] group-hover:text-primary dark:group-hover:text-primary-dark-text transition-colors block truncate">
                                        {{ $post->title ?: Str::limit($post->default_caption ?: 'Untitled post', 56) }}
                                    </span>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11.5px]">
                                        <span class="text-primary-ink dark:text-primary-dark-text font-medium tabular-nums">{{ optional($post->scheduled_at)->format('D, M j · h:i A') ?? 'Pending slot' }}</span>
                                        @if($post->scheduled_at && $post->scheduled_at->isFuture())
                                            <span class="px-1.5 py-0.5 rounded-[5px] bg-primary-soft text-primary-ink dark:text-primary-dark-text text-[10.5px] font-semibold tabular-nums">{{ $post->scheduled_at->diffForHumans() }}</span>
                                        @endif
                                        @foreach($plats as $p)
                                            <x-ui.platform-badge :platform="$p" />
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <x-ui.icon name="chevron-right" class="w-4 h-4 text-[#8E92A6] group-hover:text-primary dark:group-hover:text-primary-dark-text transition-colors shrink-0" />
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Tabbed Rail: Activity | Channels -->
        <section class="xl:col-span-5 hub-card overflow-hidden" x-data="{ tab: 'activity' }">
            <header class="px-4 py-3 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] flex items-center justify-between gap-2">
                <div class="inline-flex p-0.5 rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5" role="tablist">
                    <button type="button" @click="tab = 'activity'" :aria-selected="(tab === 'activity').toString()" class="min-h-[28px] px-3 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="tab === 'activity' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Activity</button>
                    <button type="button" @click="tab = 'channels'" :aria-selected="(tab === 'channels').toString()" class="min-h-[28px] px-3 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="tab === 'channels' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Channels</button>
                </div>
                <a x-show="tab === 'activity'" href="{{ route('activity.index') }}" class="text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Audit log</a>
                <a x-show="tab === 'channels'" x-cloak href="{{ route('social.accounts') }}" class="text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Manage</a>
            </header>

            <div x-show="tab === 'activity'" class="divide-y divide-[#E5E7F0] dark:divide-[#222430]">
                @forelse($recentActivities as $act)
                    <div class="px-5 py-3 flex items-start gap-3">
                        <x-ui.avatar :user="$act->user" :name="$act->user?->name ?? 'System'" size="sm" rounded="rounded-[7px]" class="mt-0.5" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA] truncate">{{ $act->user?->name ?? 'System' }}</span>
                                <span class="text-[11px] text-[#686B84] dark:text-[#8E93AA] shrink-0 tabular-nums">{{ $act->created_at->diffForHumans(short: true) }}</span>
                            </div>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5] leading-snug mt-0.5">{{ $act->description }}</p>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-[13px] text-[#5D6078] dark:text-[#9A9FB5]">No recent activity recorded yet.</div>
                @endforelse
            </div>

            <div x-show="tab === 'channels'" x-cloak class="p-5 space-y-3.5">
                @if(empty($platformDist))
                    <div class="py-4 text-center space-y-2">
                        <p class="text-[13px] font-medium text-[#5D6078] dark:text-[#9A9FB5]">No channels connected yet</p>
                        <a href="{{ route('social.accounts') }}" class="btn-base btn-soft btn-sm">Connect account</a>
                    </div>
                @else
                    @foreach($platformDist as $slug => $count)
                        @php $pct = round(($count / $totalPlatCount) * 100); @endphp
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-[12.5px]">
                                <x-ui.platform-badge :platform="$slug" />
                                <span class="font-medium text-[#141522] dark:text-[#F4F5FA] tabular-nums">{{ $count }} <span class="text-[#5D6078] dark:text-[#9A9FB5] font-normal">({{ $pct }}%)</span></span>
                            </div>
                            <div class="h-2 rounded-full bg-[#F4F5FA] dark:bg-[#14151D] overflow-hidden">
                                <div class="h-full rounded-full bg-primary transition-[width] duration-300" style="width: {{ max(8, $pct) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const el = document.querySelector('#publishingActivityChart');
    if (!el || typeof window.loadApexCharts !== 'function') return;
    const ApexCharts = await window.loadApexCharts();
    const isDark = document.documentElement.classList.contains('dark');
    const getPrimary = () => (getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim() || '#673DE6');

    const chart = new ApexCharts(el, {
        series: [
            { name: 'Published', data: @json($chartPublished->values()) },
            { name: 'Failed', data: @json($chartFailed->values()) }
        ],
        chart: {
            type: 'area',
            height: 250,
            fontFamily: '"Plus Jakarta Sans", Inter, sans-serif',
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { enabled: true, speed: 260 }
        },
        colors: [getPrimary(), '#D92D20'],
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: [0.18, 0.08], opacityTo: [0.01, 0.0], stops: [0, 95, 100] }
        },
        stroke: { curve: 'smooth', width: [2.5, 2], dashArray: [0, 4] },
        markers: { size: [3, 0], hover: { size: 5 } },
        grid: { borderColor: isDark ? '#222430' : '#E5E7F0', strokeDashArray: 4, xaxis: { lines: { show: false } } },
        dataLabels: { enabled: false },
        xaxis: {
            categories: @json($chartDates->values()),
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: isDark ? '#9A9FB5' : '#5D6078', fontSize: '11.5px', fontWeight: 500 } }
        },
        yaxis: {
            min: 0,
            forceNiceScale: true,
            labels: { formatter: (v) => Math.floor(v), style: { colors: isDark ? '#9A9FB5' : '#5D6078', fontSize: '11.5px', fontWeight: 500 } }
        },
        legend: { show: false },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    });

    chart.render();
    window.addEventListener('sa-chart-mode', (ev) => {
        const mode = ev.detail === 'bar' ? 'bar' : 'area';
        chart.updateOptions({
            chart: { type: mode },
            plotOptions: mode === 'bar' ? { bar: { borderRadius: 6, columnWidth: '46%' } } : {},
            stroke: mode === 'bar' ? { width: 0 } : { curve: 'smooth', width: [2.5, 2], dashArray: [0, 4] }
        }, false, true);
    });
    const syncTheme = (ev) => {
        const darkNow = !!(ev.detail?.dark ?? document.documentElement.classList.contains('dark'));
        const axisColor = darkNow ? '#9A9FB5' : '#5D6078';
        chart.updateOptions({
            colors: [getPrimary(), '#D92D20'],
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
