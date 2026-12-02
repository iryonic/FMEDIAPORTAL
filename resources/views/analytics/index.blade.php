@extends('layouts.app')

@section('title', 'Analytics')
@section('page_title', 'Analytics')

@section('content')
<div class="space-y-6">
    <!-- Top Header & Filter Controls -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#E4E4E7]">
        <div>
            <h2 class="text-[20px] sm:text-[24px] font-semibold text-[#111114] tracking-tight">Performance & reach</h2>
            <p class="text-[13px] text-[#52525B] mt-0.5">Aggregated engagement metrics synced across connected channels.</p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <form action="{{ route('analytics.index') }}" method="GET" class="grid grid-cols-2 sm:flex items-center gap-2">
                <select name="platform" onchange="this.form.submit()" aria-label="Filter by network" class="form-input !min-h-[40px] sm:w-auto">
                    <option value="">All networks</option>
                    <option value="instagram" {{ request('platform') === 'instagram' ? 'selected' : '' }}>Instagram</option>
                    <option value="facebook" {{ request('platform') === 'facebook' ? 'selected' : '' }}>Facebook</option>
                    <option value="linkedin" {{ request('platform') === 'linkedin' ? 'selected' : '' }}>LinkedIn</option>
                    <option value="youtube" {{ request('platform') === 'youtube' ? 'selected' : '' }}>YouTube</option>
                    <option value="tiktok" {{ request('platform') === 'tiktok' ? 'selected' : '' }}>TikTok</option>
                    <option value="twitter" {{ request('platform') === 'twitter' ? 'selected' : '' }}>X</option>
                    <option value="threads" {{ request('platform') === 'threads' ? 'selected' : '' }}>Threads</option>
                    <option value="whatsapp" {{ request('platform') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                </select>

                <select name="range" onchange="this.form.submit()" aria-label="Select date range" class="form-input !min-h-[40px] sm:w-auto">
                    <option value="7" {{ request('range') == 7 ? 'selected' : '' }}>Last 7 days</option>
                    <option value="14" {{ request('range', 14) == 14 ? 'selected' : '' }}>Last 14 days</option>
                    <option value="30" {{ request('range') == 30 ? 'selected' : '' }}>Last 30 days</option>
                </select>
            </form>

            <a href="{{ route('analytics.reports', ['range' => request('range', 30)]) }}" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 min-[440px]:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <x-ui.stat-card
            label="Total impressions"
            :value="number_format($totalImpressions)"
            context="Views across active period"
            icon="eye"
            tone="primary" />

        <x-ui.stat-card
            label="Audience reach"
            :value="number_format($totalReach)"
            context="Unique viewers reached"
            icon="users"
            tone="dark" />

        <x-ui.stat-card
            label="Total engagements"
            :value="number_format($totalEngagement)"
            :context="number_format($totalLikes) . ' likes &bull; ' . number_format($totalComments) . ' comments'"
            icon="heart"
            tone="neutral" />

        <x-ui.stat-card
            label="Engagement rate"
            :value="$engagementRate . '%'"
            context="{{ $totalImpressions > 0 ? 'Interactions per impression' : 'No impression data yet' }}"
            icon="trending-up"
            tone="success" />
    </div>

    <!-- Prominent Chart Card -->
    <div class="hub-card p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-[18px] font-semibold text-[#111114]">Daily impressions & reach trend</h3>
                <p class="text-[13px] text-[#52525B]">Cross-network growth over the selected date range</p>
            </div>
            <span class="text-[12px] text-[#52525B] font-mono tabular-nums">
                {{ $chartLabels->first() }} &mdash; {{ $chartLabels->last() }}
            </span>
        </div>

        <div id="analytics-growth-chart" class="w-full min-h-[260px]" aria-label="Impressions, reach, and engagement chart"></div>
        <p class="sr-only">
            Total impressions: {{ number_format($totalImpressions) }}. Total reach: {{ number_format($totalReach) }}. Total engagements: {{ number_format($totalEngagement) }}. Engagement rate: {{ $engagementRate }}%.
        </p>
    </div>

    <!-- Network Breakdown & Top Performing Posts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
        <div class="hub-card p-4 sm:p-6">
            <h3 class="text-[18px] font-semibold text-[#111114] mb-4">Network breakdown</h3>
            <div class="space-y-2.5">
                @forelse($platformBreakdown as $row)
                <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] hover:bg-[#F4F4F5] transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <x-ui.platform-badge :platform="$row->platform_slug" />
                        <span class="text-[13px] text-[#52525B] tabular-nums">{{ number_format($row->impressions) }} impressions</span>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-[14px] font-semibold text-[#111114] block tabular-nums">{{ number_format($row->engagement) }}</span>
                        <span class="text-[11px] text-[#71717A]">Interactions</span>
                    </div>
                </div>
                @empty
                <p class="text-[13px] text-[#52525B] text-center py-8">No network breakdown data available for this range.</p>
                @endforelse
            </div>
        </div>

        <div class="hub-card p-4 sm:p-6">
            <h3 class="text-[18px] font-semibold text-[#111114] mb-4">Top performing posts</h3>
            <div class="space-y-2.5">
                @forelse($topPosts as $p)
                <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] hover:bg-[#F4F4F5] transition-colors flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="text-[14px] font-medium text-[#111114] block truncate">{{ $p->content->title ?? 'Post' }}</span>
                        <div class="flex flex-wrap items-center gap-2 text-[12px] text-[#52525B] mt-1">
                            <x-ui.platform-badge :platform="$p->platform_slug" />
                            <span class="tabular-nums">{{ number_format($p->metrics->impressions) }} views</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="text-[13px] font-semibold text-[#15803D] tabular-nums">{{ number_format($p->metrics->likes) }} likes</span>
                        @if($p->external_post_url)
                        <a href="{{ $p->external_post_url }}" target="_blank" rel="noopener noreferrer" class="btn-icon !w-8 !h-8" aria-label="Open live post" title="Open post">
                            <i data-lucide="external-link" class="w-4 h-4"></i>
                        </a>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-[13px] text-[#52525B] text-center py-8">No published post metrics available yet.</p>
                @endforelse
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
                height: isMobile ? 230 : 290,
                toolbar: { show: false },
                fontFamily: 'Inter, sans-serif',
                animations: { enabled: !reducedMotion, speed: 350 }
            },
            colors: ['#111114', '#EAB308', '#15803D'],
            series: [
                { name: 'Impressions', data: @json($chartImpressions) },
                { name: 'Reach', data: @json($chartReach) },
                { name: 'Engagement', data: @json($chartEngagement) }
            ],
            grid: {
                borderColor: '#E4E4E7',
                strokeDashArray: 3
            },
            xaxis: {
                categories: @json($chartLabels),
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: { style: { colors: '#52525B', fontSize: '11px' } }
            },
            yaxis: {
                labels: { style: { colors: '#52525B', fontSize: '11px' } }
            },
            stroke: { curve: 'smooth', width: 2 },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.2,
                    opacityTo: 0.02,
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

        const el = document.querySelector('#analytics-growth-chart');
        if (el) {
            const chart = new ApexCharts(el, options);
            chart.render();
        }
    });
</script>
@endpush
