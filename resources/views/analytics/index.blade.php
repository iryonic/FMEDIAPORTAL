@extends('layouts.app')

@section('title', 'Analytics')
@section('page_title', 'Analytics')

@section('content')
<div class="space-y-6" x-data="{ chartView: 'chart', chartMode: 'area', setChartView(v) { this.chartView = v; }, setChartMode(m) { this.chartMode = m; window.dispatchEvent(new CustomEvent('analytics-chart-mode', { detail: m })); } }">
    <x-ui.page-header
        title="Performance insights"
        description="Live verified delivery telemetry across the last {{ $days }} days.">
        <x-slot:actions>
            <!-- Period Segmented Selector -->
            <div data-tab-glide="segmented" class="inline-flex items-center gap-0.5 p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24]">
                @foreach([7 => '7D', 14 => '14D', 30 => '30D', 90 => '90D'] as $dVal => $dLbl)
                    <a href="{{ route('analytics.index', array_filter(['days' => $dVal, 'platform' => $platform])) }}"
                       aria-current="{{ (int) $days === $dVal ? 'page' : 'false' }}"
                       class="min-h-[32px] px-3 rounded-[6px] text-[12px] font-medium inline-flex items-center transition-colors {{ (int) $days === $dVal ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white' }}">
                        {{ $dLbl }}
                    </a>
                @endforeach
            </div>

            <form action="{{ route('analytics.index') }}" method="GET" class="w-40">
                <input type="hidden" name="days" value="{{ $days }}">
                <x-ui.select
                    name="platform"
                    size="sm"
                    placeholder="All networks"
                    :value="$platform ?? ''"
                    :submitOnChange="true"
                    :options="[
                        '' => 'All networks',
                        'instagram' => 'Instagram',
                        'facebook' => 'Facebook',
                        'linkedin' => 'LinkedIn',
                        'youtube' => 'YouTube',
                        'tiktok' => 'TikTok',
                        'twitter' => 'X (Twitter)',
                    ]" />
            </form>

            <a href="{{ route('analytics.reports', array_filter(['days' => $days, 'platform' => $platform])) }}"
               class="btn-base btn-soft btn-sm">
                <x-ui.icon name="download" class="w-3.5 h-3.5" />
                <span>Export CSV</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- PRIMARY HERO PANEL: Summary Strip + Performance Trajectory Chart Unified -->
    <section class="hub-card overflow-hidden">
        <!-- Integrated Metrics Header (Replaces 3 Heavy Competing Boxes) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-[#E5E7F0] dark:bg-[#1E1E24] border-b border-[#E5E7F0] dark:border-[#1E1E24]">
            <div class="bg-white dark:bg-[#0B0B0D] px-5 py-4">
                <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] block">Impressions</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums">{{ number_format($totalImpressions) }}</span>
                    <span class="text-[11.5px] font-medium text-primary-ink dark:text-primary-dark-text tabular-nums">{{ $engagementRate }}% eng.</span>
                </div>
            </div>
            <div class="bg-white dark:bg-[#0B0B0D] px-5 py-4">
                <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] block">Unique reach</span>
                <span class="text-[22px] font-semibold tracking-[-0.02em] text-[#00865A] dark:text-emerald-400 tabular-nums block mt-1">{{ number_format($totalReach) }}</span>
            </div>
            <div class="bg-white dark:bg-[#0B0B0D] px-5 py-4">
                <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] block">Interactions</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums">{{ number_format($totalEngagement) }}</span>
                    <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums hidden sm:inline">{{ number_format($totalLikes) }}L · {{ number_format($totalComments) }}C · {{ number_format($totalShares) }}S</span>
                </div>
            </div>
            <div class="bg-white dark:bg-[#0B0B0D] px-5 py-4">
                <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] block">Connected sources</span>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] tabular-nums">{{ $connectedAccounts->count() }}</span>
                    <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">confirmed figures</span>
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Performance trajectory</h2>
                    <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Daily confirmed impressions, reach &amp; interactions</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="hidden sm:flex items-center gap-3 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-primary"></span>Impressions</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#00865A]"></span>Reach</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-[#D97706]"></span>Engagement</span>
                    </div>
                    <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] gap-0.5">
                        <button type="button" @click="setChartView('chart'); setChartMode('area')" :aria-selected="(chartView === 'chart' && chartMode === 'area').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="chartView === 'chart' && chartMode === 'area' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Area</button>
                        <button type="button" @click="setChartView('chart'); setChartMode('bar')" :aria-selected="(chartView === 'chart' && chartMode === 'bar').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="chartView === 'chart' && chartMode === 'bar' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Bars</button>
                        <button type="button" @click="setChartView('table')" :aria-selected="(chartView === 'table').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="chartView === 'table' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Table</button>
                    </div>
                </div>
            </div>

            <div x-show="chartView === 'chart'" class="relative">
                <div id="analytics-growth-chart" class="w-full min-h-[290px]" aria-label="Impressions, reach, and engagement chart"></div>
                @if($totalImpressions === 0 && $totalReach === 0 && $totalEngagement === 0)
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center pb-6">
                        <div class="px-4 py-2 rounded-[8px] bg-white/95 dark:bg-[#0B0B0D]/95 border border-[#E5E7F0] dark:border-[#1E1E24] text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] flex items-center gap-2">
                            <x-ui.icon name="bar-chart-2" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text" />
                            <span>No synced channel metrics in this window</span>
                        </div>
                    </div>
                @endif
            </div>

            <div x-show="chartView === 'table'" x-cloak class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th class="text-right">Impressions</th>
                            <th class="text-right">Reach</th>
                            <th class="text-right">Engagement</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($chartLabels as $idx => $lbl)
                            <tr>
                                <td class="font-medium">{{ $lbl }}</td>
                                <td class="text-right tabular-nums text-primary-ink dark:text-primary-dark-text font-medium">{{ number_format($chartImpressions[$idx] ?? 0) }}</td>
                                <td class="text-right tabular-nums text-[#00865A] dark:text-emerald-400 font-medium">{{ number_format($chartReach[$idx] ?? 0) }}</td>
                                <td class="text-right tabular-nums text-[#B45309] dark:text-amber-300 font-medium">{{ number_format($chartEngagement[$idx] ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Bottom 12-Col Channel Breakdown + Leaderboard -->
    @php $maxPlatformImp = max(1, (int) ($platformBreakdown->max('impressions') ?? 0)); @endphp
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <section class="lg:col-span-5 hub-card p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Platform comparison</h2>
                @if($platformBreakdown->isNotEmpty())
                    <span class="px-2 py-0.5 rounded-[5px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text text-[11px] font-medium capitalize">
                        Top: {{ $platformBreakdown->first()->platform_slug }}
                    </span>
                @endif
            </div>

            <div class="space-y-3.5">
                @forelse($platformBreakdown as $row)
                @php $barPct = min(100, max(6, round(($row->impressions / $maxPlatformImp) * 100))); @endphp
                <div class="space-y-1.5 group">
                    <div class="flex items-center justify-between gap-2 text-[12.5px]">
                        <x-ui.platform-badge :platform="$row->platform_slug" />
                        <span class="font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">
                            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">{{ number_format($row->impressions) }}</span> views &middot; {{ number_format($row->engagement) }} eng
                        </span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] overflow-hidden">
                        <div class="h-full rounded-full bg-primary transition-all duration-200" style="width: {{ $barPct }}%;"></div>
                    </div>
                </div>
                @empty
                <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] text-center py-8">No synced platform metrics in this window.</p>
                @endforelse
            </div>
        </section>

        <section class="lg:col-span-7 hub-card overflow-hidden">
            <header class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] flex items-center justify-between">
                <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Top-performing broadcasts</h2>
            </header>

            <div class="divide-y divide-[#E5E7F0] dark:divide-[#1E1E24]">
                @forelse($topPosts as $rank => $p)
                <div class="px-5 py-3.5 hover:bg-[#F9F9FE] dark:hover:bg-[#141418] transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-7 h-7 rounded-[6px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text text-[12px] font-medium flex items-center justify-center shrink-0 tabular-nums">{{ $rank + 1 }}</span>
                        <div class="min-w-0">
                            <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block truncate">{{ $p->content->title ?? 'Broadcast' }}</span>
                            <div class="flex items-center gap-2 text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">
                                <x-ui.platform-badge :platform="$p->platform_slug" />
                                <span class="tabular-nums">{{ number_format($p->metrics->impressions) }} views</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="text-[12.5px] font-medium text-[#00865A] dark:text-emerald-400 tabular-nums">{{ number_format($p->metrics->likes) }} likes</span>
                        @if($p->external_post_url)
                        <a href="{{ $p->external_post_url }}" target="_blank" rel="noopener noreferrer" class="btn-icon !w-8 !h-8" aria-label="Open live post" title="Open live post">
                            <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                        </a>
                        @endif
                    </div>
                </div>
                @empty
                <div class="p-8 text-center text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">No synced post metrics recorded yet.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const el = document.querySelector('#analytics-growth-chart');
    if (!el || typeof window.loadApexCharts !== 'function') return;
    const ApexCharts = await window.loadApexCharts();
    const isDark = document.documentElement.classList.contains('dark');
    const isMobile = window.innerWidth < 640;

    const chart = new ApexCharts(el, {
        chart: {
            type: 'area',
            height: isMobile ? 225 : 290,
            toolbar: { show: false },
            fontFamily: '"Plus Jakarta Sans", Inter, sans-serif'
        },
        colors: [(getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim() || '#673DE6'), '#00865A', '#D97706'],
        series: [
            { name: 'Impressions', data: @json($chartImpressions) },
            { name: 'Reach', data: @json($chartReach) },
            { name: 'Engagement', data: @json($chartEngagement) }
        ],
        grid: { borderColor: isDark ? '#202024' : '#EFEBF7', strokeDashArray: 4, xaxis: { lines: { show: false } } },
        xaxis: {
            categories: @json($chartLabels),
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { style: { colors: isDark ? '#A1A1AA' : '#5D6078', fontSize: '11.5px', fontWeight: 500 } }
        },
        yaxis: {
            min: 0,
            forceNiceScale: true,
            labels: { style: { colors: isDark ? '#A1A1AA' : '#5D6078', fontSize: '11.5px', fontWeight: 500 } }
        },
        stroke: { curve: 'smooth', width: 2.5 },
        fill: {
            type: 'gradient',
            gradient: { shadeIntensity: 1, opacityFrom: 0.2, opacityTo: 0.01, stops: [0, 95, 100] }
        },
        dataLabels: { enabled: false },
        legend: { show: false },
        tooltip: { theme: isDark ? 'dark' : 'light' }
    });
    chart.render();
    window.addEventListener('analytics-chart-mode', (ev) => {
        const mode = ev.detail === 'bar' ? 'bar' : 'area';
        chart.updateOptions({
            chart: { type: mode },
            plotOptions: mode === 'bar' ? { bar: { borderRadius: 6, columnWidth: '52%' } } : {},
            stroke: mode === 'bar' ? { width: 0 } : { curve: 'smooth', width: 2.5 }
        }, false, true);
    });
    const syncTheme = (ev) => {
        const darkNow = !!(ev.detail?.dark ?? document.documentElement.classList.contains('dark'));
        const axisColor = darkNow ? '#A1A1AA' : '#5D6078';
        chart.updateOptions({
            grid: { borderColor: darkNow ? '#1E1E24' : '#E5E7F0' },
            xaxis: { labels: { style: { colors: axisColor } } },
            yaxis: { labels: { style: { colors: axisColor } } },
            tooltip: { theme: darkNow ? 'dark' : 'light' }
        }, false, true);
    };
    window.addEventListener('theme-changed', syncTheme);
    window.addEventListener('app-theme-changed', syncTheme);
});
</script>
@endpush
