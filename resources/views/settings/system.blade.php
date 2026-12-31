@extends('layouts.app')

@section('title', 'System Diagnostics')
@section('page_title', 'Settings')

@section('content')
@php
    $reportJson = json_encode($diagnosticsReport ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
@endphp

<div class="flex flex-col xl:flex-row gap-6 items-start">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="System diagnostics"
                          description="Inspect live queue health, PHP extensions, runtime limits, storage status, recent activity, and maintenance actions.">
            <x-slot:actions>
                <div x-data="copyTextBtn({ message: 'Diagnostics JSON copied.' })">
                    <button type="button"
                            data-report="{{ $reportJson }}"
                            @click="copy($el.dataset.report)"
                            class="btn-base btn-secondary btn-sm">
                        <x-ui.icon name="check" class="w-4 h-4 text-[#00865A]" x-show="copied" x-cloak />
                        <x-ui.icon name="copy" class="w-4 h-4" x-show="!copied" />
                        <span x-text="copied ? 'Copied report' : 'Copy diagnostics JSON'"></span>
                    </button>
                </div>
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Pipeline Summary Pills -->
        <div class="flex flex-wrap items-center gap-2.5 text-[12.5px] tabular-nums">
            <a href="{{ route('publishing.queue') }}"
               class="inline-flex items-center gap-2 min-h-[34px] px-3 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5] hover:border-primary-border hover:text-primary dark:hover:text-primary-dark-text transition-colors">
                <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $queuedJobsCount }} / {{ $scheduledJobsCount }}</span>
                <span>queued / scheduled</span>
            </a>

            <a href="{{ route('publishing.failed') }}"
               class="inline-flex items-center gap-2 min-h-[34px] px-3 rounded-[7px] bg-white dark:bg-[#0B0B0D] border {{ $failedJobsCount > 0 ? 'border-[#FECACA] dark:border-[#4F1519] text-[#D92D20] dark:text-[#F87171]' : 'border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5] hover:border-primary-border hover:text-primary' }} transition-colors">
                <span class="font-semibold">{{ $failedJobsCount }}</span>
                <span>failed jobs</span>
            </a>

            <a href="{{ route('publishing.published') }}"
               class="inline-flex items-center gap-2 min-h-[34px] px-3 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5] hover:border-primary-border hover:text-primary dark:hover:text-primary-dark-text transition-colors">
                <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">{{ number_format($publishedJobsCount) }}</span>
                <span>published</span>
            </a>

            <span class="inline-flex items-center gap-2 min-h-[34px] px-3 rounded-[7px] bg-[#ECFDF5] dark:bg-[#06281D] border border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399] font-medium">
                <x-ui.icon name="database" class="w-3.5 h-3.5" />
                <span>{{ strtoupper($dbDriver) }} connected</span>
            </span>

            @if($diskFreeGb !== null && $diskTotalGb !== null)
                <span class="inline-flex items-center gap-2 min-h-[34px] px-3 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5]">
                    <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $diskFreeGb }} GB</span>
                    <span>free of {{ $diskTotalGb }} GB</span>
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <x-ui.section-card class="xl:col-span-7" title="Runtime environment & drivers" icon="cpu" :flush="true">
                <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 divide-[#E5E7F0] dark:divide-[#26262C] text-[13px]">
                    <div class="p-4 border-b border-r border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">PHP</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono tabular-nums">{{ $phpVersion }}</span>
                    </div>
                    <div class="p-4 border-b sm:border-r border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">Laravel</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono tabular-nums">{{ $laravelVersion }}</span>
                    </div>
                    <div class="p-4 border-b border-r border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">Environment</span>
                        <span class="font-semibold text-primary-ink dark:text-primary-dark-text mt-1 block font-mono">{{ app()->environment() }}</span>
                    </div>
                    <div class="p-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">Cache</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono">{{ strtoupper($cacheDriver ?? 'file') }}</span>
                    </div>
                    <div class="p-4 border-r border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">Session</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono">{{ strtoupper($sessionDriver) }}</span>
                    </div>
                    <div class="p-4 sm:border-r border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">Queue</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono">{{ strtoupper($queueDriver) }}</span>
                    </div>
                    <div class="p-4 border-r border-[#E5E7F0] dark:border-[#26262C]">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">Mailer</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono">{{ strtoupper($mailDriver ?? 'log') }}</span>
                    </div>
                    <div class="p-4">
                        <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block">UI Engine</span>
                        <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] mt-1 block font-mono">Tailwind v4</span>
                    </div>
                </div>
            </x-ui.section-card>

            <x-ui.section-card class="xl:col-span-5" title="Security & media readiness" icon="shield-check" :flush="true">
                <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C] text-[13px]">
                    <div class="px-5 py-3 flex items-center justify-between">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">Storage symlink</span>
                        <x-ui.status-badge :status="$storageLinkOk ? 'active' : 'warning'" :label="$storageLinkOk ? 'Linked' : 'Missing'" />
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">FFmpeg video trim</span>
                        <x-ui.status-badge :status="$ffmpegAvailable ? 'active' : 'warning'" :label="$ffmpegAvailable ? 'Available' : 'Not installed'" />
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">HTTP security headers</span>
                        <x-ui.status-badge status="active" label="Enforced" />
                    </div>
                    <div class="px-5 py-3 flex items-center justify-between">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">OAuth token encryption</span>
                        <x-ui.status-badge status="active" label="AES-256" />
                    </div>
                </div>
            </x-ui.section-card>
        </div>

        <!-- PHP Limits, DB Records & Extension Health -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <x-ui.section-card class="xl:col-span-7" title="PHP extensions" icon="puzzle" bodyClass="p-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach($phpExtensions ?? [] as $extName => $loaded)
                        <div class="px-3 py-2 rounded-[8px] border text-[12px] flex items-center justify-between gap-2 {{ $loaded ? 'bg-[#ECFDF5]/60 dark:bg-[#06281D]/60 border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399]' : 'bg-[#FFFBEB] dark:bg-[#291E05] border-[#FDE68A] dark:border-[#4A360B] text-[#B45309] dark:text-[#FBBF24]' }}">
                            <span class="font-mono font-medium truncate">{{ $extName }}</span>
                            <x-ui.icon :name="$loaded ? 'check' : 'alert-triangle'" class="w-3.5 h-3.5 shrink-0" />
                        </div>
                    @endforeach
                </div>
            </x-ui.section-card>

            <x-ui.section-card class="xl:col-span-5" title="Limits & database totals" icon="bar-chart-2" :flush="true">
                <div class="grid grid-cols-2 divide-x divide-[#E5E7F0] dark:divide-[#26262C] text-[12px]">
                    <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                        @foreach($phpLimits ?? [] as $lk => $lv)
                            <div class="px-4 py-2.5 flex items-center justify-between gap-2">
                                <span class="text-[#5D6078] dark:text-[#A1A1B5] truncate font-mono">{{ $lk }}</span>
                                <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] font-mono tabular-nums">{{ $lv }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                        <div class="px-4 py-2.5 flex items-center justify-between"><span class="text-[#5D6078] dark:text-[#A1A1B5]">Users</span><span class="font-semibold font-mono tabular-nums text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $dbStats['users'] ?? 0 }}</span></div>
                        <div class="px-4 py-2.5 flex items-center justify-between"><span class="text-[#5D6078] dark:text-[#A1A1B5]">Posts</span><span class="font-semibold font-mono tabular-nums text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $dbStats['contents'] ?? 0 }}</span></div>
                        <div class="px-4 py-2.5 flex items-center justify-between"><span class="text-[#5D6078] dark:text-[#A1A1B5]">Media</span><span class="font-semibold font-mono tabular-nums text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $dbStats['media_assets'] ?? 0 }}</span></div>
                        <div class="px-4 py-2.5 flex items-center justify-between"><span class="text-[#5D6078] dark:text-[#A1A1B5]">Queue fails</span><span class="font-semibold font-mono tabular-nums {{ ($dbStats['queue_failed'] ?? 0) > 0 ? 'text-[#D92D20] dark:text-[#F87171]' : 'text-[#1D1E2C] dark:text-[#F4F5FF]' }}">{{ $dbStats['queue_failed'] ?? 0 }}</span></div>
                    </div>
                </div>
            </x-ui.section-card>
        </div>

        <!-- Guarded Operations Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="hub-card p-5 border-primary-border bg-[#F7F8FC] dark:bg-[#0B0B0D] flex flex-col justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Flush application cache</h2>
                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5]">Clears compiled Blade views, routes, config &amp; optimization caches.</p>
                </div>
                <form action="{{ route('settings.system.clear-cache') }}" method="POST">
                    @csrf
                    <x-ui.hold-button :submit="true"
                                      variant="soft"
                                      icon="refresh-cw"
                                      label="Hold to flush cache"
                                      holding-label="Flushing..."
                                      done-label="Flushed"
                                      :duration="850"
                                      class="w-full" />
                </form>
            </div>

            <div class="hub-card p-5 border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] flex flex-col justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Pre-compile views</h2>
                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5]">Warms Blade templates to eliminate first-request compilation overhead.</p>
                </div>
                <form action="{{ route('settings.system.warm-cache') }}" method="POST" data-single-submit>
                    @csrf
                    <button type="submit" class="btn-base btn-secondary btn-sm w-full">
                        <x-ui.icon name="zap" class="w-4 h-4" />
                        <span>Warm view cache</span>
                    </button>
                </form>
            </div>

            <div class="hub-card p-5 border-[#FDE68A] dark:border-[#4A360B] bg-[#FFFBEB]/60 dark:bg-[#291E05]/40 flex flex-col justify-between gap-4">
                <div class="space-y-1">
                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Retry failed broadcasts</h2>
                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5]">Returns {{ $failedJobsCount }} failed publishing job(s) to the active dispatch queue.</p>
                </div>
                <form action="{{ route('settings.system.retry-failed') }}" method="POST">
                    @csrf
                    <x-ui.hold-button :submit="true"
                                      variant="primary"
                                      icon="rotate-ccw"
                                      :label="'Hold to retry all (' . $failedJobsCount . ')'"
                                      holding-label="Queuing..."
                                      done-label="Queued"
                                      :duration="900"
                                      :disabled="$failedJobsCount === 0"
                                      class="w-full" />
                </form>
            </div>
        </div>

        <!-- Recent Audit Activity Tail -->
        @if(($recentSystemLogs ?? collect())->isNotEmpty())
            <x-ui.section-card title="Recent system activity" icon="history" :flush="true">
                <x-slot:actions>
                    <a href="{{ route('activity.index') }}" class="btn-base btn-secondary btn-sm">Full audit log</a>
                </x-slot:actions>
                <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                    @foreach($recentSystemLogs as $log)
                        <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[12.5px]">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded-[5px] bg-primary-soft text-primary-ink dark:text-primary-dark-text font-mono text-[11px] font-medium shrink-0">{{ $log->event }}</span>
                                <span class="text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $log->description }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-[11.5px] text-[#686B84] dark:text-[#8E93AA] shrink-0 tabular-nums">
                                <span>{{ $log->user?->name ?? 'System' }}</span>
                                <span class="font-mono">{{ $log->ip_address }}</span>
                                <span>{{ $log->created_at?->diffForHumans(short: true) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.section-card>
        @endif
    </div>
</div>
@endsection
