@extends('layouts.app')

@section('title', 'Publishing Queue')
@section('page_title', 'Publishing Queue')

@php
    $tz = $workspaceTz ?? 'Asia/Kolkata';
    $queuePayload = $initialJobsPayload ?? [];
    $statsPayload = $queueStats ?? [
        'queued' => 0,
        'processing' => 0,
        'scheduled' => 0,
        'due' => 0,
    ];
    $canAutoProcess = auth()->user()->hasAnyRole(['Super Admin', 'Admin']) || collect($queuePayload)->contains(fn ($j) => !empty($j['can_run']) && !empty($j['is_due']));
@endphp

@section('content')
<div class="space-y-6"
     x-data="publishingQueueMonitor({
         initialJobs: @js($queuePayload),
         initialStats: @js($statsPayload),
         statusUrl: @js(route('publishing.queue.status', ['platform' => request('platform')])),
         processAllUrl: @js(route('publishing.process-queued')),
         csrfToken: @js(csrf_token()),
         canProcess: @js($canAutoProcess)
     })"
     x-init="init()">

    <x-ui.page-header
        title="Scheduled & queued broadcasts"
        description="Live destination delivery progress, upload execution, and scheduled broadcast timeline ({{ $tz }})">
        <x-slot:actions>
            <a href="{{ route('publishing.published') }}" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                Published posts
            </a>
            @can('content.publish')
            <a href="{{ route('publishing.failed') }}" class="btn-base btn-danger-outline btn-sm btn-mobile-touch">
                Failed posts
            </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Live Queue Runner & Summary Bar -->
    <div class="hub-card p-4 sm:p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 flex-1">
                <div class="px-3.5 py-2.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[11px] font-medium text-[#71717A] block">Due / Queued</span>
                    <span class="text-[18px] font-semibold text-[#111114] tabular-nums" x-text="stats.queued">{{ $statsPayload['queued'] }}</span>
                </div>
                <div class="px-3.5 py-2.5 rounded-[10px] bg-[#FFFBEB] border border-[#FDE68A]">
                    <span class="text-[11px] font-medium text-[#A16207] block">Uploading now</span>
                    <span class="text-[18px] font-semibold text-[#111114] tabular-nums" x-text="activeProcessingCount()">{{ $statsPayload['processing'] }}</span>
                </div>
                <div class="px-3.5 py-2.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7]">
                    <span class="text-[11px] font-medium text-[#71717A] block">Scheduled ahead</span>
                    <span class="text-[18px] font-semibold text-[#111114] tabular-nums" x-text="stats.scheduled">{{ $statsPayload['scheduled'] }}</span>
                </div>
                <div class="px-3.5 py-2.5 rounded-[10px] bg-[#ECFDF5] border border-[#BBF7D0]">
                    <span class="text-[11px] font-medium text-[#15803D] block">Published (live)</span>
                    <span class="text-[18px] font-semibold text-[#15803D] tabular-nums" x-text="publishedThisSession">0</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#52525B] cursor-pointer select-none">
                    <input type="checkbox" x-model="autoRunEnabled" class="rounded border-[#D4D4D8] text-[#111114] focus:ring-[#FFD426]">
                    <span>Auto-publish queued</span>
                </label>

                <template x-if="hasDueRunnableJobs()">
                    <button type="button"
                            @click="runAllDueJobs()"
                            :disabled="isDispatching"
                            class="btn-base btn-primary btn-sm">
                        <svg x-show="isDispatching" class="w-3.5 h-3.5 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-text="isDispatching ? 'Publishing...' : 'Publish due now'">Publish due now</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Live Execution Activity Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-3 border-t border-[#E4E4E7] text-[12px]">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full shrink-0"
                      :class="isDispatching || activeProcessingCount() > 0
                          ? 'bg-[#EAB308] animate-pulse'
                          : (hasDueRunnableJobs() ? 'bg-[#D97706]' : 'bg-[#16A34A]')"></span>
                <span class="font-medium text-[#111114] truncate" x-text="runnerBannerText()">
                    {{ ($statsPayload['due'] ?? 0) > 0 ? 'Ready to publish queued broadcasts...' : 'Queue synced — awaiting scheduled slots or new posts.' }}
                </span>
            </div>
            <span class="text-[#71717A] tabular-nums shrink-0" x-show="lastSyncedAt" x-text="'Updated ' + lastSyncedAt"></span>
        </div>
    </div>

    @if($jobs->isEmpty())
        <div x-show="jobs.length === 0">
            <x-ui.empty-state
                icon="layers"
                title="Publishing queue is empty"
                description="No scheduled or queued broadcasts are waiting for dispatch."
                :actionHref="route('content.create')"
                actionLabel="Create post" />
        </div>
    @else
        <!-- Desktop Table -->
        <div class="hidden md:block hub-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] bg-[#F4F4F5] text-[#52525B] text-[12px] font-medium">
                            <th class="py-3 px-4">Post</th>
                            <th class="py-3 px-4">Channel &amp; Platform</th>
                            <th class="py-3 px-4">Schedule</th>
                            <th class="py-3 px-4 min-w-[270px]">Delivery progress</th>
                            <th class="py-3 px-4">Attempts</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-[13px]">
                        <template x-for="job in jobs" :key="job.id">
                            <tr class="hover:bg-[#FFFBEB]/60 transition-colors">
                                <td class="py-3.5 px-4 align-top">
                                    <span class="font-semibold text-[#111114] block truncate max-w-xs" x-text="job.title"></span>
                                    <span class="text-[12px] text-[#52525B]" x-text="'By ' + job.author"></span>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <span class="font-medium text-[#111114] block" x-text="job.account_name"></span>
                                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#52525B] mt-0.5">
                                        <span class="w-1.5 h-1.5 rounded-full"
                                              :class="job.status === 'published' ? 'bg-[#16A34A]' : (job.status === 'failed' ? 'bg-[#DC2626]' : 'bg-[#2563EB]')"></span>
                                        <span x-text="job.platform_label"></span>
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 align-top text-[#A16207] font-medium tabular-nums whitespace-nowrap" x-text="job.scheduled_label"></td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 text-[12px]">
                                            <span class="inline-flex items-center gap-1.5 font-semibold"
                                                  :class="statusTextClass(job)">
                                                <span class="w-1.5 h-1.5 rounded-full"
                                                      :class="statusDotClass(job)"></span>
                                                <span x-text="displayStatusLabel(job)"></span>
                                            </span>
                                            <span class="tabular-nums font-medium text-[#52525B]" x-text="effectiveProgress(job) + '%'"></span>
                                        </div>

                                        <div class="w-full h-2 rounded-full bg-[#ECECEE] overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-500 ease-out"
                                                 :class="progressBarClass(job)"
                                                 :style="'width: ' + effectiveProgress(job) + '%'"></div>
                                        </div>

                                        <p class="text-[11.5px] text-[#52525B] leading-snug" x-text="effectiveStageLabel(job)"></p>

                                        <template x-if="job.error_message && job.status !== 'published'">
                                            <div class="mt-1 p-2 rounded-[8px] bg-[#FEF2F2] border border-[#FECACA] text-[11px] text-[#B91C1C] break-words space-y-1.5">
                                                <div>
                                                    <span class="font-semibold">Diagnostic:</span>
                                                    <span x-text="job.error_message"></span>
                                                </div>
                                                <template x-if="job.connect_url">
                                                    <div>
                                                        <a :href="job.connect_url" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] bg-[#111114] text-[#FFD426] font-semibold hover:opacity-90 transition-opacity">
                                                            <span x-text="job.connect_label"></span>
                                                            <span>&rarr;</span>
                                                        </a>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top text-[#52525B] tabular-nums whitespace-nowrap">
                                    <span x-text="job.attempts + '/' + job.max_attempts"></span>
                                </td>

                                <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2 justify-end">
                                        <template x-if="job.status === 'published' && job.external_post_url">
                                            <a :href="job.external_post_url" target="_blank" rel="noopener noreferrer"
                                               class="btn-base btn-secondary btn-sm">
                                                View live
                                            </a>
                                        </template>

                                        <template x-if="job.can_run && job.status !== 'published' && !isJobActive(job.id)">
                                            <button type="button"
                                                    @click="triggerSingleJob(job)"
                                                    class="btn-base btn-primary btn-sm"
                                                    x-text="runButtonLabel(job)"></button>
                                        </template>

                                        <template x-if="isJobActive(job.id)">
                                            <span class="text-[12px] font-medium text-[#A16207]">Uploading...</span>
                                        </template>

                                        <template x-if="job.can_cancel && !isJobActive(job.id)">
                                            <form :action="job.cancel_url" method="POST" class="inline"
                                                  data-confirm="Cancel this scheduled broadcast?"
                                                  data-confirm-title="Cancel publishing job">
                                                @csrf
                                                <button type="submit" class="btn-base btn-danger-outline btn-sm">
                                                    Cancel
                                                </button>
                                            </form>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Server-rendered SEO / initial-load fallback summary when JS is initializing -->
            <noscript>
                <div class="p-4 text-[12px] text-[#52525B] border-t border-[#E4E4E7]">
                    @foreach($jobs as $job)
                        <div>{{ $job->content->title ?? 'Untitled post' }} — {{ $job->socialAccount->account_name ?? 'Official channel' }} ({{ ucfirst($job->status) }}, {{ $job->attempts }}/{{ $job->max_attempts }})</div>
                    @endforeach
                </div>
            </noscript>

            @if($jobs->hasPages())
            <div class="p-4 border-t border-[#E4E4E7] bg-[#F4F4F5]">{{ $jobs->links() }}</div>
            @endif
        </div>

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3">
            <template x-for="job in jobs" :key="'mob-' + job.id">
                <div class="hub-card p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-[14px] font-semibold text-[#111114] line-clamp-1" x-text="job.title"></h3>
                            <p class="text-[12px] text-[#52525B] mt-0.5" x-text="job.account_name + ' • ' + job.platform_label"></p>
                        </div>
                        <span class="px-2 py-0.5 rounded-[8px] text-[11px] font-semibold shrink-0"
                              :class="mobileBadgeClass(job)"
                              x-text="displayStatusLabel(job)"></span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] text-[#52525B]">
                            <span x-text="effectiveStageLabel(job)"></span>
                            <span class="tabular-nums font-semibold" x-text="effectiveProgress(job) + '%'"></span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-[#ECECEE] overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 ease-out"
                                 :class="progressBarClass(job)"
                                 :style="'width: ' + effectiveProgress(job) + '%'"></div>
                        </div>
                        <template x-if="job.error_message && job.status !== 'published'">
                            <div class="text-[11px] text-[#B91C1C] bg-[#FEF2F2] border border-[#FECACA] rounded-[8px] p-2 space-y-1.5">
                                <p x-text="job.error_message"></p>
                                <template x-if="job.connect_url">
                                    <a :href="job.connect_url" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] bg-[#111114] text-[#FFD426] font-semibold">
                                        <span x-text="job.connect_label"></span>
                                        <span>&rarr;</span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#52525B]">
                        <span class="tabular-nums font-medium text-[#A16207]" x-text="job.scheduled_label"></span>
                        <span class="tabular-nums" x-text="'Attempts: ' + job.attempts + '/' + job.max_attempts"></span>
                    </div>

                    <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-end gap-2">
                        <template x-if="job.status === 'published' && job.external_post_url">
                            <a :href="job.external_post_url" target="_blank" rel="noopener noreferrer"
                               class="btn-base btn-secondary btn-sm">View live</a>
                        </template>
                        <template x-if="job.can_run && job.status !== 'published' && !isJobActive(job.id)">
                            <button type="button"
                                    @click="triggerSingleJob(job)"
                                    class="btn-base btn-primary btn-sm"
                                    x-text="runButtonLabel(job)"></button>
                        </template>
                        <template x-if="job.can_cancel && !isJobActive(job.id)">
                            <form :action="job.cancel_url" method="POST"
                                  data-confirm="Cancel this scheduled broadcast?"
                                  data-confirm-title="Cancel publishing job">
                                @csrf
                                <button type="submit" class="btn-base btn-danger-outline btn-sm">Cancel job</button>
                            </form>
                        </template>
                    </div>
                </div>
            </template>

            @if($jobs->hasPages())
            <div>{{ $jobs->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    function publishingQueueMonitor(config) {
        return {
            jobs: Array.isArray(config.initialJobs) ? config.initialJobs : [],
            stats: config.initialStats || { queued: 0, processing: 0, scheduled: 0, due: 0 },
            statusUrl: config.statusUrl,
            processAllUrl: config.processAllUrl,
            csrfToken: config.csrfToken,
            canProcess: Boolean(config.canProcess),

            autoRunEnabled: (config.initialStats?.due || 0) > 0,
            isDispatching: false,
            activeJobId: null,
            simulatedProgress: {},
            progressTimer: null,
            pollTimer: null,
            attemptedThisVisit: new Set(),
            publishedThisSession: 0,
            lastSyncedAt: '',

            init() {
                this.startStatusPolling();

                if (this.canProcess && this.autoRunEnabled && this.hasFreshDueQueuedJobs()) {
                    // Kick off live sequential execution immediately after redirect from Composer/Approval.
                    setTimeout(() => {
                        if (this.autoRunEnabled && !this.isDispatching) {
                            this.runAllDueJobs({ autoMode: true });
                        }
                    }, 350);
                }
            },

            hasFreshDueQueuedJobs() {
                return this.jobs.some(j =>
                    j.can_run &&
                    j.status === 'queued' &&
                    j.attempts === 0 &&
                    j.is_due &&
                    !this.attemptedThisVisit.has(j.id)
                );
            },

            hasDueRunnableJobs() {
                return this.jobs.some(j =>
                    j.can_run &&
                    j.status !== 'published' &&
                    j.status !== 'cancelled' &&
                    (j.is_due || j.status === 'queued' || j.status === 'failed')
                );
            },

            activeProcessingCount() {
                let count = this.jobs.filter(j => j.status === 'processing').length;
                if (this.activeJobId && !this.jobs.some(j => j.id === this.activeJobId && j.status === 'processing')) {
                    count++;
                }
                return count;
            },

            isJobActive(jobId) {
                return this.activeJobId === jobId || this.jobs.some(j => j.id === jobId && j.status === 'processing');
            },

            effectiveProgress(job) {
                if (this.activeJobId === job.id && this.simulatedProgress[job.id] !== undefined) {
                    return this.simulatedProgress[job.id];
                }
                return job.progress_percent ?? 20;
            },

            effectiveStageLabel(job) {
                if (this.activeJobId === job.id) {
                    return job.has_media
                        ? `Uploading media & publishing to ${job.platform_label}...`
                        : `Sending payload to ${job.platform_label}...`;
                }
                return job.stage_label;
            },

            displayStatusLabel(job) {
                if (this.activeJobId === job.id) return 'Uploading...';
                switch (job.status) {
                    case 'processing': return 'Uploading';
                    case 'published': return 'Published';
                    case 'failed': return 'Failed';
                    case 'scheduled': return 'Scheduled';
                    case 'cancelled': return 'Cancelled';
                    default: return job.attempts > 0 ? 'Retry Queued' : 'Queued';
                }
            },

            runButtonLabel(job) {
                if (job.status === 'failed' || (job.status === 'queued' && job.attempts > 0)) {
                    return 'Retry now';
                }
                if (job.status === 'scheduled' && !job.is_due) {
                    return 'Publish early';
                }
                return 'Publish now';
            },

            statusTextClass(job) {
                if (this.activeJobId === job.id || job.status === 'processing') return 'text-[#A16207]';
                if (job.status === 'published') return 'text-[#15803D]';
                if (job.status === 'failed') return 'text-[#DC2626]';
                if (job.status === 'scheduled' && !job.is_due) return 'text-[#52525B]';
                return 'text-[#B45309]';
            },

            statusDotClass(job) {
                if (this.activeJobId === job.id || job.status === 'processing') return 'bg-[#EAB308] animate-pulse';
                if (job.status === 'published') return 'bg-[#16A34A]';
                if (job.status === 'failed') return 'bg-[#DC2626]';
                if (job.status === 'scheduled' && !job.is_due) return 'bg-[#71717A]';
                return 'bg-[#D97706]';
            },

            mobileBadgeClass(job) {
                if (this.activeJobId === job.id || job.status === 'processing') return 'bg-[#FEF9C3] text-[#854D0E]';
                if (job.status === 'published') return 'bg-[#ECFDF5] text-[#15803D]';
                if (job.status === 'failed') return 'bg-[#FEF2F2] text-[#DC2626]';
                return 'bg-[#F4F4F5] text-[#52525B]';
            },

            progressBarClass(job) {
                if (this.activeJobId === job.id || job.status === 'processing') {
                    return 'bg-[#FFD426] progress-bar-striped';
                }
                if (job.status === 'published') return 'bg-[#16A34A]';
                if (job.status === 'failed') return 'bg-[#DC2626]';
                if (job.status === 'scheduled' && !job.is_due) return 'bg-[#9CA3AF]';
                return 'bg-[#F59E0B]';
            },

            runnerBannerText() {
                if (this.activeJobId) {
                    const current = this.jobs.find(j => j.id === this.activeJobId);
                    if (current) {
                        return `Actively uploading & sending "${current.title}" to ${current.platform_label}...`;
                    }
                }
                if (this.isDispatching) {
                    return 'Dispatching queued broadcasts...';
                }
                const errored = this.jobs.filter(j => j.error_message && j.status !== 'published').length;
                if (errored > 0 && !this.hasFreshDueQueuedJobs()) {
                    return `${errored} broadcast(s) need attention — inspect diagnostic details below.`;
                }
                if (this.hasDueRunnableJobs()) {
                    return `${this.stats.queued} due job(s) waiting — click "Publish due now" to dispatch immediately.`;
                }
                if (this.publishedThisSession > 0 && this.jobs.every(j => j.status === 'published' || j.status === 'cancelled')) {
                    return `Completed! ${this.publishedThisSession} broadcast(s) published live.`;
                }
                return 'Queue synced — scheduled posts dispatch automatically at their target time.';
            },

            startProgressTicker(jobId, startPct = 36) {
                this.stopProgressTicker();
                this.activeJobId = jobId;
                this.simulatedProgress[jobId] = startPct;

                this.progressTimer = setInterval(() => {
                    const current = this.simulatedProgress[jobId] ?? startPct;
                    if (current < 88) {
                        this.simulatedProgress[jobId] = Math.min(88, current + Math.max(2, Math.round((90 - current) / 6)));
                    }
                }, 260);
            },

            stopProgressTicker() {
                if (this.progressTimer) {
                    clearInterval(this.progressTimer);
                    this.progressTimer = null;
                }
            },

            async triggerSingleJob(job) {
                if (this.isDispatching || this.isJobActive(job.id)) {
                    return;
                }

                const forceEarly = job.status === 'scheduled' && !job.is_due;
                if (forceEarly) {
                    const confirmed = await window.AppDialog.confirm({
                        title: 'Publish ahead of schedule?',
                        message: `"${job.title}" is scheduled for ${job.scheduled_label}. Publish it to ${job.platform_label} immediately?`,
                        confirmText: 'Publish now',
                        type: 'warning'
                    });
                    if (!confirmed) return;
                }

                this.isDispatching = true;
                try {
                    await this.executeOneJob(job, forceEarly);
                } finally {
                    this.isDispatching = false;
                }
            },

            async runAllDueJobs(options = {}) {
                if (this.isDispatching || !this.canProcess) {
                    return;
                }

                const autoMode = Boolean(options.autoMode);
                const queue = this.jobs.filter(j => {
                    if (!j.can_run || j.status === 'published' || j.status === 'cancelled') return false;
                    if (autoMode) {
                        return j.status === 'queued' && j.is_due && j.attempts === 0 && !this.attemptedThisVisit.has(j.id);
                    }
                    return j.is_due || j.status === 'queued' || j.status === 'failed';
                });

                if (queue.length === 0) {
                    return;
                }

                this.isDispatching = true;
                try {
                    for (const job of queue) {
                        await this.executeOneJob(job, false);
                    }
                } finally {
                    this.isDispatching = false;
                }
            },

            async executeOneJob(job, force = false) {
                this.attemptedThisVisit.add(job.id);
                this.startProgressTicker(job.id, Math.max(35, job.progress_percent || 30));

                try {
                    const res = await fetch(job.process_url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ force }),
                    });

                    const payload = await res.json().catch(() => null);
                    this.stopProgressTicker();
                    this.activeJobId = null;

                    if (payload?.job) {
                        this.mergeUpdatedJob(payload.job);
                    }
                    if (payload?.stats) {
                        this.stats = payload.stats;
                    }

                    if (payload?.success) {
                        this.publishedThisSession++;
                        window.AppToast?.success(payload.message || `Published to ${job.platform_label}.`);
                    } else if (!payload?.skipped) {
                        window.AppToast?.error(payload?.message || `Failed to publish to ${job.platform_label}.`);
                    }
                } catch (err) {
                    this.stopProgressTicker();
                    this.activeJobId = null;
                    window.AppToast?.error('Network error while publishing to ' + job.platform_label + '.');
                }
            },

            mergeUpdatedJob(updated) {
                const idx = this.jobs.findIndex(j => j.id === updated.id);
                if (idx >= 0) {
                    this.jobs.splice(idx, 1, updated);
                } else {
                    this.jobs.unshift(updated);
                }
            },

            startStatusPolling() {
                this.pollTimer = setInterval(() => {
                    if (document.hidden || this.isDispatching) return;
                    const shouldPoll = this.jobs.some(j => j.status === 'queued' || j.status === 'processing' || (j.status === 'scheduled' && j.is_due));
                    if (shouldPoll) {
                        this.fetchQueueStatus();
                    }
                }, 3500);
            },

            async fetchQueueStatus() {
                try {
                    const tracked = this.jobs.map(j => j.id).join(',');
                    const sep = this.statusUrl.includes('?') ? '&' : '?';
                    const res = await fetch(this.statusUrl + (tracked ? `${sep}tracked_ids=${encodeURIComponent(tracked)}` : ''), {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (Array.isArray(data.jobs)) {
                        const prevMap = new Map(this.jobs.map(j => [j.id, j.status]));
                        for (const j of data.jobs) {
                            if (prevMap.get(j.id) !== 'published' && j.status === 'published') {
                                this.publishedThisSession++;
                            }
                        }
                        this.jobs = data.jobs;
                    }
                    if (data.stats) {
                        this.stats = data.stats;
                    }
                    if (data.server_time) {
                        this.lastSyncedAt = data.server_time;
                    }
                } catch (e) {
                }
            }
        };
    }
</script>
@endpush
