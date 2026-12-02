@extends('layouts.app')

@section('title', 'System Diagnostics')
@section('page_title', 'Settings')

@section('content')
<div class="space-y-6">
    @include('settings._tabs')

    <x-ui.page-header
        title="Infrastructure, security & diagnostics"
        description="Monitor queue workers, security protections, runtime drivers, and perform administrative maintenance." />

    <!-- Health Stat Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <x-ui.stat-card
            label="Queue workers"
            :value="$queuedJobsCount . ' / ' . $scheduledJobsCount"
            context="Queued &bull; Scheduled jobs"
            icon="layers"
            tone="primary" />

        <x-ui.stat-card
            label="Failed jobs"
            :value="$failedJobsCount"
            context="Automatic retry & backoff active"
            icon="alert-octagon"
            :tone="$failedJobsCount > 0 ? 'danger' : 'success'" />

        <x-ui.stat-card
            label="Published broadcasts"
            :value="number_format($publishedJobsCount)"
            context="Verified completed deliveries"
            icon="send"
            tone="neutral" />

        <x-ui.stat-card
            label="Database engine"
            :value="strtoupper($dbDriver)"
            context="Connection healthy"
            icon="database"
            tone="dark" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Runtime Environment -->
        <div class="xl:col-span-7 hub-card p-5 sm:p-6 space-y-4">
            <h3 class="text-[16px] font-semibold text-[#111114]">Environment & drivers</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-[13px]">
                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[12px] text-[#52525B] block">PHP runtime</span>
                    <span class="font-semibold text-[#111114] mt-1 block font-mono tabular-nums">{{ $phpVersion }}</span>
                </div>
                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[12px] text-[#52525B] block">Laravel framework</span>
                    <span class="font-semibold text-[#111114] mt-1 block font-mono tabular-nums">{{ $laravelVersion }}</span>
                </div>
                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[12px] text-[#52525B] block">Environment</span>
                    <span class="font-semibold text-[#111114] mt-1 block font-mono">{{ app()->environment() }}</span>
                </div>
                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[12px] text-[#52525B] block">Session driver</span>
                    <span class="font-semibold text-[#111114] mt-1 block font-mono">{{ strtoupper($sessionDriver) }}</span>
                </div>
                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[12px] text-[#52525B] block">Queue driver</span>
                    <span class="font-semibold text-[#111114] mt-1 block font-mono">{{ strtoupper($queueDriver) }}</span>
                </div>
                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[12px] text-[#52525B] block">Frontend stack</span>
                    <span class="font-semibold text-[#111114] mt-1 block font-mono">Tailwind v4 + Vite</span>
                </div>
            </div>
        </div>

        <!-- Security Posture Verification -->
        <div class="xl:col-span-5 hub-card p-5 sm:p-6 space-y-4">
            <h3 class="text-[16px] font-semibold text-[#111114]">Active security controls</h3>
            <div class="space-y-2.5 text-[13px]">
                <div class="flex items-center justify-between p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="font-medium text-[#111114]">Brute-force rate limiting</span>
                    <span class="text-[12px] font-semibold text-[#15803D]">Active</span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="font-medium text-[#111114]">Security response headers</span>
                    <span class="text-[12px] font-semibold text-[#15803D]">Active</span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="font-medium text-[#111114]">OAuth credential encryption</span>
                    <span class="text-[12px] font-semibold text-[#15803D]">AES-256</span>
                </div>
                <div class="flex items-center justify-between p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="font-medium text-[#111114]">Role-based route enforcement</span>
                    <span class="text-[12px] font-semibold text-[#15803D]">Strict RBAC</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Operations & Maintenance -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="hub-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-[16px] font-semibold text-[#111114]">Application cache</h3>
                <p class="text-[13px] text-[#52525B] mt-0.5">Clear compiled Blade views, route caches, and configuration caches.</p>
            </div>
            <form action="{{ route('settings.system.clear-cache') }}" method="POST" data-single-submit>
                @csrf
                <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto shrink-0">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Flush cache</span>
                </button>
            </form>
        </div>

        <div class="hub-card p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-[16px] font-semibold text-[#111114]">Failed publishing queue</h3>
                <p class="text-[13px] text-[#52525B] mt-0.5">Re-queue all failed broadcasts for immediate worker reprocessing.</p>
            </div>
            <form action="{{ route('settings.system.retry-failed') }}" method="POST" data-single-submit>
                @csrf
                <button type="submit" @if($failedJobsCount === 0) disabled @endif class="btn-base btn-dark btn-mobile-touch w-full sm:w-auto shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    <span>Retry failed ({{ $failedJobsCount }})</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
