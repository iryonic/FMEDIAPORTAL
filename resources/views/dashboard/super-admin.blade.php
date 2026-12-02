@extends('layouts.app')

@section('title', 'Executive Overview')
@section('page_title', 'Overview')

@section('content')
<div class="space-y-7 sm:space-y-8">
    <x-ui.page-header
        title="Executive overview"
        description="{{ now()->format('l, F j, Y') }} &bull; Platform health, scheduled broadcasts, and team operations">
        <x-slot:actions>
            @if($failedJobsCount > 0)
                <a href="{{ route('publishing.failed') }}" class="btn-base btn-sm btn-danger-outline">
                    <i data-lucide="alert-octagon" class="w-3.5 h-3.5"></i>
                    <span class="tabular-nums">{{ $failedJobsCount }} failed {{ $failedJobsCount === 1 ? 'job' : 'jobs' }}</span>
                </a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- KPI Stat Row -->
    <div class="grid grid-cols-1 min-[440px]:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <x-ui.stat-card
            label="Connected accounts"
            :value="$connectedAccountsCount"
            :context="$activePlatformsCount . ' active platforms'"
            icon="share-2"
            tone="primary"
            :href="route('social.accounts')" />

        <x-ui.stat-card
            label="Total published"
            :value="$totalPublishedPosts"
            context="Live across connected channels"
            icon="send"
            tone="dark"
            :href="route('publishing.published')" />

        <x-ui.stat-card
            label="Pending review"
            :value="$pendingApprovalsCount"
            :context="$scheduledPostsCount . ' scheduled in queue'"
            icon="clock"
            :tone="$pendingApprovalsCount > 0 ? 'warning' : 'neutral'"
            :href="route('approvals.index')" />

        <x-ui.stat-card
            label="Team members"
            :value="$totalEmployees"
            :context="$totalAdmins . ' admins &bull; ' . $totalCreators . ' creators'"
            icon="users"
            tone="neutral"
            :href="route('team.index')" />
    </div>

    <!-- Activity Chart & Channel Health -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
        <div class="lg:col-span-2 hub-card p-4 sm:p-6 flex flex-col justify-between">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-[18px] font-semibold text-[#111114]">Publishing activity</h3>
                    <p class="text-[13px] text-[#52525B]">Daily broadcasts across the last 7 days</p>
                </div>
                <span class="text-[12px] font-medium text-[#71717A] self-start sm:self-auto">
                    Last 7 days
                </span>
            </div>

            <div id="superadmin-activity-chart" class="w-full min-h-[260px]" aria-label="7-day publishing activity chart"></div>
            <p class="sr-only">
                Published count over 7 days: {{ implode(', ', $chartPublished->toArray()) }}. Failed count: {{ implode(', ', $chartFailed->toArray()) }}.
            </p>
        </div>

        <!-- Channel Health -->
        <div class="hub-card p-4 sm:p-6 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-[18px] font-semibold text-[#111114]">Channel health</h3>
                    <p class="text-[13px] text-[#52525B]">Connection and token status</p>
                </div>
                <a href="{{ route('social.accounts') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B] whitespace-nowrap">
                    Manage
                </a>
            </div>

            <div class="space-y-2.5 flex-1 overflow-y-auto max-h-[290px] pr-0.5">
                @forelse($connectedAccounts as $acc)
                @php
                    $pColor = match($acc->platform_slug) {
                        'instagram' => '#C13584',
                        'facebook' => '#1877F2',
                        'linkedin' => '#0A66C2',
                        'youtube' => '#E62117',
                        'pinterest' => '#BD081C',
                        default => '#111114',
                    };
                @endphp
                <div class="p-3 rounded-[10px] border border-[#E4E4E7] bg-[#F4F4F5] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-[8px] flex items-center justify-center shrink-0 text-white" style="background-color: {{ $pColor }};">
                            <i data-lucide="{{ $acc->platform_slug === 'twitter' ? 'twitter' : ($acc->platform_slug === 'youtube' ? 'youtube' : ($acc->platform_slug === 'instagram' ? 'instagram' : 'share-2')) }}" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[13px] font-semibold text-[#111114] block truncate">{{ $acc->account_name }}</span>
                            <span class="text-[12px] text-[#52525B] block truncate">{{ $acc->account_username }}</span>
                        </div>
                    </div>
                    <div class="shrink-0">
                        <x-ui.status-badge :status="$acc->connection_status" />
                    </div>
                </div>
                @empty
                <p class="text-[13px] text-[#52525B] py-8 text-center">No social accounts connected.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Bottom Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
        <div class="hub-card p-4 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-[18px] font-semibold text-[#111114]">Upcoming broadcasts</h3>
                    <p class="text-[13px] text-[#52525B]">Approved content queued for publication</p>
                </div>
                <a href="{{ route('calendar.index') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B] whitespace-nowrap">
                    Calendar
                </a>
            </div>

            @if($upcomingScheduled->isEmpty())
                <x-ui.empty-state
                    class="!border-0 !shadow-none !py-8"
                    icon="calendar"
                    title="No upcoming scheduled posts"
                    description="Approved broadcasts scheduled for release will appear here."
                    :actionHref="route('content.create')"
                    actionLabel="Schedule post" />
            @else
                <div class="space-y-2.5">
                    @foreach($upcomingScheduled as $post)
                    <a href="{{ route('content.edit', $post) }}" class="p-3 rounded-[10px] border border-[#E4E4E7] hover:border-[#111114]/30 hover:bg-[#FFFBEB] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($post->media->first())
                                <x-ui.media-thumb :media="$post->media->first()" class="w-11 h-11 rounded-[8px] shrink-0 border border-[#E4E4E7]" />
                            @else
                                <div class="w-11 h-11 rounded-[8px] bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] flex items-center justify-center shrink-0">
                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <span class="text-[14px] font-medium text-[#111114] block truncate">{{ $post->title }}</span>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5 text-[12px] text-[#52525B]">
                                    <span>{{ $post->author?->name ?? 'Former Staff' }}</span>
                                    <span aria-hidden="true">&bull;</span>
                                    <span class="text-[#A16207] font-semibold tabular-nums">{{ $post->scheduled_at ? $post->scheduled_at->format('M d, h:i A') : 'Pending' }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                            @foreach($post->target_platforms ?? [] as $target)
                                <x-ui.platform-badge :platform="$target" />
                            @endforeach
                        </div>
                    </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="hub-card p-4 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-[18px] font-semibold text-[#111114]">Recent activity</h3>
                    <p class="text-[13px] text-[#52525B]">Security and operations audit trail</p>
                </div>
                <a href="{{ route('activity.index') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B] whitespace-nowrap">
                    Full log
                </a>
            </div>

            <div class="divide-y divide-[#E4E4E7]">
                @foreach($recentActivities as $log)
                <div class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="w-8 h-8 rounded-full bg-[#111114] text-[#FFD426] font-semibold text-[12px] flex items-center justify-center shrink-0 mt-0.5">
                        {{ strtoupper(substr($log->user->name ?? 'S', 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold text-[#111114] truncate">{{ $log->user->name ?? 'System' }}</span>
                            <span class="text-[11px] text-[#71717A] shrink-0 tabular-nums">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-[12px] text-[#52525B] mt-0.5 line-clamp-2">{{ $log->description }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const isMobile = window.innerWidth < 640;

        const options = {
            chart: {
                type: 'area',
                height: isMobile ? 220 : 270,
                toolbar: { show: false },
                fontFamily: 'Inter, sans-serif',
                animations: { enabled: !reducedMotion, speed: 350 }
            },
            colors: ['#EAB308', '#DC2626'],
            series: [
                { name: 'Published posts', data: @json($chartPublished) },
                { name: 'Failed attempts', data: @json($chartFailed) }
            ],
            grid: {
                borderColor: '#E4E4E7',
                strokeDashArray: 3
            },
            xaxis: {
                categories: @json($chartDates),
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: '#52525B', fontSize: '11px' } }
            },
            yaxis: {
                labels: { style: { colors: '#52525B', fontSize: '11px' } }
            },
            stroke: { curve: 'smooth', width: 2.5 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.28,
                    opacityTo: 0.03,
                    stops: [0, 90, 100]
                }
            },
            dataLabels: { enabled: false },
            legend: {
                position: isMobile ? 'bottom' : 'top',
                horizontalAlign: isMobile ? 'center' : 'right',
                fontSize: '12px',
                labels: { colors: '#52525B' }
            }
        };

        const el = document.querySelector('#superadmin-activity-chart');
        if (el) {
            const chart = new ApexCharts(el, options);
            chart.render();
        }
    });
</script>
@endpush
