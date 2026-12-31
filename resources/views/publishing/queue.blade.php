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
        'manual_pending' => 0,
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
        title="Publishing queue"
        description="Chronological day-by-day dispatch timeline ({{ $tz }}).">
        <x-slot:actions>
            <a href="{{ route('calendar.index') }}" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                <x-ui.icon name="calendar" class="w-3.5 h-3.5 text-primary-ink dark:text-primary-dark-text" />
                <span>Calendar</span>
            </a>
            <a href="{{ route('publishing.published') }}" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                Published
            </a>
            @can('content.publish')
            <a href="{{ route('publishing.failed') }}" class="btn-base btn-danger-outline btn-sm btn-mobile-touch">
                Failed
            </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Unified Live Queue Readiness & Synchronized Runner Strip -->
    <div class="hub-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#1E1E24] flex flex-wrap items-center justify-between gap-4 text-[13px]">
            <div class="flex flex-wrap items-center gap-5 tabular-nums">
                <div><span class="font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="stats.queued ?? 0">{{ $statsPayload['queued'] }}</span> <span class="text-[#5D6078] dark:text-[#A1A1AA]">queued</span></div>
                <div><span class="font-semibold text-primary-ink dark:text-primary-dark-text" x-text="activeProcessingCount()">{{ $statsPayload['processing'] }}</span> <span class="text-[#5D6078] dark:text-[#A1A1AA]">sending</span></div>
                <div><span class="font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="stats.scheduled ?? 0">{{ $statsPayload['scheduled'] }}</span> <span class="text-[#5D6078] dark:text-[#A1A1AA]">scheduled</span></div>
                @if(($statsPayload['manual_pending'] ?? 0) > 0)
                    <div><span class="font-semibold text-[#B45309] dark:text-amber-300" x-text="manualPendingCount()">{{ $statsPayload['manual_pending'] }}</span> <span class="text-[#5D6078] dark:text-[#A1A1AA]">manual kits</span></div>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] gap-0.5">
                    <button type="button" @click="queueFilter = 'all'" :aria-selected="(queueFilter === 'all').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="queueFilter === 'all' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">All</button>
                    <button type="button" @click="queueFilter = 'due'" :aria-selected="(queueFilter === 'due').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="queueFilter === 'due' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Due now</button>
                    <button type="button" @click="queueFilter = 'scheduled'" :aria-selected="(queueFilter === 'scheduled').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="queueFilter === 'scheduled' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Scheduled</button>
                    <button type="button" @click="queueFilter = 'manual'" :aria-selected="(queueFilter === 'manual').toString()" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="queueFilter === 'manual' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Manual</button>
                </div>
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-show="lastSyncedAt" x-text="'Synced ' + lastSyncedAt"></span>
            </div>
        </div>

        <div class="px-5 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-[#F9F9FE] dark:bg-[#121215]">
            <div class="flex items-center gap-2.5 min-w-0 text-[13px]">
                <span class="w-2 h-2 rounded-full shrink-0"
                      :class="isDispatching || activeProcessingCount() > 0
                          ? 'bg-primary'
                          : (hasDueRunnableJobs() ? 'bg-[#D97706]' : 'bg-[#00865A]')"
                      aria-hidden="true"></span>
                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate" x-text="runnerBannerText()">
                    {{ ($statsPayload['due'] ?? 0) > 0 ? 'Ready to publish queued broadcasts...' : 'Queue synced — scheduled slots run automatically.' }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <span class="text-[12px] font-medium text-[#00865A] dark:text-emerald-400 tabular-nums" x-show="Number(publishedThisSession || 0) > 0" x-text="publishedThisSession + ' sent live'"></span>

                <x-ui.checkbox x-model="autoRunEnabled" label="Auto-publish due" />

                <template x-if="hasDueRunnableJobs()">
                    <button type="button"
                            @click="runAllDueJobs()"
                            :disabled="isDispatching"
                            class="btn-base btn-primary btn-sm">
                        <span x-show="isDispatching" class="w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin" aria-hidden="true"></span>
                        <span x-text="isDispatching ? 'Sending...' : 'Publish due now'">Publish due now</span>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- Day-Grouped Operations Timeline -->
    <template x-if="jobs.length === 0">
        <x-ui.empty-state
            icon="layers"
            title="Publishing queue is clear"
            description="No scheduled or pending broadcasts are waiting right now."
            :actionHref="route('content.create')"
            actionLabel="Schedule a post" />
    </template>

    <div x-show="jobs.length > 0 && groupedTimeline().length === 0" x-cloak class="hub-card p-8 text-center space-y-2.5">
        <p class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">No broadcasts match this filter</p>
        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Try switching back to see all queued and scheduled items.</p>
        <button type="button" @click="queueFilter = 'all'" class="btn-base btn-soft btn-sm">Show all slots</button>
    </div>

    <div x-show="jobs.length > 0 && groupedTimeline().length > 0" class="space-y-6">
        <template x-for="group in groupedTimeline()" :key="group.day">
            <section class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <div class="inline-flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-primary" aria-hidden="true"></span>
                        <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="group.day"></h2>
                        <span class="px-2 py-0.5 rounded-[5px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text text-[11px] font-medium tabular-nums" x-text="group.items.length + ' slot(s)'"></span>
                    </div>
                </div>

                <div class="space-y-2.5">
                    <template x-for="job in group.items" :key="'tl-job-' + job.id">
                        <div class="hub-card p-4 sm:p-5 hover:border-primary-border dark:hover:border-primary/45 transition-colors flex flex-col lg:flex-row lg:items-center justify-between gap-4"
                             :class="selectedIds.includes(job.id) ? 'ring-2 ring-primary border-primary' : ''">
                            <!-- Left Selection + Time Slot + Thumbnail + Identity -->
                            <div class="flex items-start sm:items-center gap-3.5 min-w-0 flex-1">
                                <x-ui.checkbox ::checked="selectedIds.includes(job.id)"
                                               @change="toggleSelect(job.id)"
                                               aria-label="Select publishing job"
                                               wrapperClass="shrink-0 mt-1 sm:mt-0" />
                                <div class="w-20 shrink-0 px-2.5 py-2 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] text-center">
                                    <span class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text tabular-nums block leading-tight" x-text="timePart(job.scheduled_label)"></span>
                                    <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block mt-0.5 truncate" x-text="job.platform_label"></span>
                                </div>

                                <button type="button"
                                        @click="detailJob = job"
                                        class="w-11 h-11 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] shrink-0 overflow-hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35 cursor-pointer">
                                    <template x-if="(job.media_items || []).length > 0 && !job.media_items[0].is_video">
                                        <img :src="job.media_items[0].thumbnail_url || job.media_items[0].url" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="(job.media_items || []).length > 0 && job.media_items[0].is_video">
                                        <div class="w-full h-full bg-[#1D1E2C] text-white flex items-center justify-center"><x-ui.icon name="video" class="w-4 h-4 text-primary-dark-text" /></div>
                                    </template>
                                    <template x-if="(job.media_items || []).length === 0">
                                        <div class="w-full h-full flex items-center justify-center text-[#5D6078] dark:text-[#A1A1AA]"><x-ui.icon name="file-text" class="w-4 h-4" /></div>
                                    </template>
                                </button>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" @click="detailJob = job" class="text-[14.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] hover:text-primary dark:hover:text-primary-dark-text transition-colors inline-flex items-center min-h-[24px] max-w-full text-left cursor-pointer">
                                            <span class="truncate" x-text="job.title"></span>
                                        </button>
                                        <span class="px-2 py-0.5 rounded-[5px] text-[11px] font-medium" :class="badgeClass(job)" x-text="displayStatusLabel(job)"></span>
                                    </div>

                                    <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5 truncate">
                                        <span x-text="job.account_name"></span>
                                        <span x-show="job.intended_format" x-text="' · ' + formatBadgeLabel(job.intended_format)"></span>
                                        <span x-text="' · Tries ' + job.attempts + '/' + job.max_attempts"></span>
                                    </p>

                                    <!-- Live Progress Strip -->
                                    <div class="mt-2.5 max-w-md space-y-1">
                                        <div class="flex items-center justify-between text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                                            <span class="truncate pr-2" x-text="effectiveStageLabel(job)"></span>
                                            <span class="tabular-nums text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="effectiveProgress(job) + '%'"></span>
                                        </div>
                                        <div class="w-full h-1.5 rounded-full bg-[#F4F5FF] dark:bg-[#141418] overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-300"
                                                 :class="progressBarClass(job)"
                                                 :style="'width: ' + effectiveProgress(job) + '%'"></div>
                                        </div>
                                    </div>

                                    <!-- Error Explanation if present -->
                                    <template x-if="job.error_message && job.status !== 'published'">
                                        <div class="mt-2.5 p-2.5 rounded-[8px] bg-[#FEF2F2] dark:bg-rose-500/15 border border-[#D92D20]/25 text-[12px] text-[#1D1E2C] dark:text-[#F4F4F6] flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-medium" x-text="job.error_message"></span>
                                            <template x-if="job.connect_url">
                                                <a :href="job.connect_url" class="px-2.5 py-1 rounded-[6px] bg-primary text-[var(--color-on-primary)] text-[11px] font-medium shrink-0" x-text="job.connect_label"></a>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Right Row Controls -->
                            <div class="flex flex-wrap items-center justify-end gap-2 shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-[#E5E7F0] dark:border-[#1E1E24]">
                                <button type="button" @click="detailJob = job" class="btn-base btn-secondary btn-sm">
                                    <span>Details</span>
                                </button>

                                <template x-if="job.status === 'published' && job.external_post_url">
                                    <a :href="job.external_post_url" target="_blank" rel="noopener noreferrer" class="btn-base btn-soft btn-sm">View live</a>
                                </template>

                                <template x-if="job.can_complete_manual && job.status !== 'published'">
                                    <button type="button" @click="openManualKit(job)" class="btn-base btn-primary btn-sm">Manual Kit</button>
                                </template>

                                <template x-if="job.can_run && job.status !== 'published' && !isJobActive(job.id)">
                                    <button type="button" @click="triggerSingleJob(job)" class="btn-base btn-primary btn-sm" x-text="runButtonLabel(job)"></button>
                                </template>

                                <template x-if="job.can_cancel && !isJobActive(job.id)">
                                    <form :action="job.cancel_url" method="POST"
                                          data-confirm="Cancel this scheduled broadcast?"
                                          data-confirm-title="Cancel publishing job">
                                        @csrf
                                        <button type="submit" class="btn-base btn-danger-outline btn-sm">Cancel</button>
                                    </form>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </template>
    </div>

    @if($jobs->hasPages())
        <div class="pt-2">{{ $jobs->links() }}</div>
    @endif

    <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
        <form x-ref="queueBulkForm" action="{{ route('publishing.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
            @csrf
            <input type="hidden" name="action" x-ref="queueBulkAction" value="process">
            <template x-for="id in selectedIds" :key="'qb-' + id">
                <input type="hidden" name="job_ids[]" :value="id">
            </template>
            @if(auth()->user()->can('content.publish'))
                <button type="button" @click="submitBulk('process')" class="px-3 py-1.5 rounded-[7px] bg-[#00865A] hover:opacity-90 text-[11.5px] font-medium cursor-pointer">
                    Run / Publish
                </button>
            @endif
            @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']))
                <x-ui.hold-button label="Hold to cancel"
                                  holding-label="Keep holding..."
                                  done-label="Cancelling..."
                                  icon="x-circle"
                                  variant="danger"
                                  :duration="850"
                                  @hold-confirmed="submitBulk('cancel')" />
            @endif
        </form>
    </x-ui.bulk-bar>

    <!-- PER-JOB INSPECTION DRAWER -->
    <x-ui.drawer show="detailJob !== null" title="Job inspection" subtitle="Destination payload, caption & delivery controls" size="md" close="detailJob = null">
        <template x-if="detailJob">
            <div class="space-y-4">
                <div class="p-4 rounded-[10px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-1.5">
                    <span class="text-[11px] font-medium uppercase tracking-wider text-primary-ink dark:text-primary-dark-text" x-text="detailJob.platform_label + ' · ' + detailJob.account_name"></span>
                    <h4 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="detailJob.title"></h4>
                    <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Scheduled: <span class="text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="detailJob.scheduled_label"></span></p>
                </div>

                <div>
                    <span class="form-label block">Destination caption</span>
                    <div class="p-3.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] text-[13px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6] whitespace-pre-line leading-relaxed" x-text="detailJob.caption_copy || 'No caption written.'"></div>
                </div>

                <div x-show="(detailJob.media_items || []).length > 0" class="space-y-2">
                    <span class="form-label block">Attached assets</span>
                    <div class="grid grid-cols-2 gap-2">
                        <template x-for="m in (detailJob.media_items || [])" :key="'det-' + m.id">
                            <a :href="m.url" target="_blank" class="rounded-[8px] overflow-hidden border border-[#E5E7F0] dark:border-[#1E1E24] aspect-video block bg-[#18181D]">
                                <img x-show="!m.is_video" :src="m.thumbnail_url || m.url" class="w-full h-full object-cover">
                                <video x-show="m.is_video" :src="m.url" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </template>
        <x-slot:footer>
            <button type="button" @click="detailJob = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Close</button>
            <template x-if="detailJob && detailJob.can_run && detailJob.status !== 'published'">
                <button type="button" @click="const j = detailJob; detailJob = null; triggerSingleJob(j)" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto" x-text="runButtonLabel(detailJob)"></button>
            </template>
        </x-slot:footer>
    </x-ui.drawer>

    <!-- GUIDED MANUAL PUBLISHING KIT MODAL -->
    <x-ui.modal show="manualKitJob !== null"
                title="Guided manual publishing kit"
                description="Download media below, post via the official app, and confirm publication."
                size="lg"
                close="manualKitJob = null">
        <template x-if="manualKitJob">
            <div class="space-y-4">
                <div class="p-3.5 rounded-[10px] bg-[#FEF4E6] dark:bg-amber-500/15 border border-[#B45309]/25 space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="manualKitJob.platform_label + ' · ' + manualKitJob.account_name"></span>
                        <span class="px-2.5 py-0.5 rounded-[5px] bg-primary text-[var(--color-on-primary)] text-[10.5px] font-medium" x-text="formatBadgeLabel(manualKitJob.intended_format)"></span>
                    </div>
                    <p class="text-[12.5px] font-medium text-[#B45309] dark:text-amber-300 leading-relaxed" x-text="manualKitJob.manual_instructions || 'Download the media asset(s) below, publish manually via the official platform app, then confirm completion below.'"></p>
                </div>

                <div class="space-y-2" x-show="(manualKitJob.media_items || []).length > 0">
                    <span class="form-label !mb-0 block">Ready-to-post files</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <template x-for="(mItem, mIdx) in (manualKitJob.media_items || [])" :key="'mk-' + mItem.id">
                            <div class="p-2.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <img x-show="!mItem.is_video" :src="mItem.thumbnail_url || mItem.url" class="w-11 h-11 rounded-[6px] object-cover border border-[#E5E7F0] dark:border-[#1E1E24] shrink-0">
                                    <div x-show="mItem.is_video" class="w-11 h-11 rounded-[6px] bg-[#1D1E2C] text-white flex items-center justify-center text-[10px] font-medium shrink-0">VID</div>
                                    <div class="min-w-0">
                                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block truncate" x-text="'#' + (mIdx + 1) + ' ' + mItem.name"></span>
                                        <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA]" x-text="mItem.is_video ? 'Video file' : 'Image file'"></span>
                                    </div>
                                </div>
                                <a :href="mItem.url" :download="mItem.name" target="_blank" class="btn-base btn-secondary btn-sm shrink-0">Download</a>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="form-label !mb-0">Prepared caption</span>
                        <button type="button" @click="copyManualCaption()" class="btn-base btn-soft btn-sm !text-[11px]">Copy caption</button>
                    </div>
                    <textarea readonly rows="4" class="form-input bg-[#F9F9FE] dark:bg-[#121215] text-[12.5px]" :value="manualKitJob.caption_copy || 'No caption attached.'"></textarea>
                </div>

                <div class="space-y-1.5 pt-2 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                    <label class="form-label">Live status / post URL (optional)</label>
                    <input type="url" x-model="manualExternalUrl" class="form-input" placeholder="https://...">
                </div>
            </div>
        </template>
        <x-slot:footer>
            <button type="button" @click="manualKitJob = null" class="btn-base btn-secondary btn-mobile-touch">Close</button>
            <button type="button" @click="confirmManualPublished()" :disabled="confirmingManual" class="btn-base btn-primary btn-mobile-touch">
                <span x-text="confirmingManual ? 'Confirming...' : 'Confirm published manually'"></span>
            </button>
        </x-slot:footer>
    </x-ui.modal>
</div>
@endsection

@push('scripts')
<script>
    function publishingQueueMonitor(config) {
        return {
            jobs: Array.isArray(config.initialJobs) ? config.initialJobs : [],
            stats: config.initialStats || { queued: 0, processing: 0, scheduled: 0, manual_pending: 0, due: 0 },
            statusUrl: config.statusUrl,
            processAllUrl: config.processAllUrl,
            csrfToken: config.csrfToken,
            canProcess: Boolean(config.canProcess),

            detailJob: null,
            manualKitJob: null,
            manualExternalUrl: '',
            confirmingManual: false,
            selectedIds: [],
            queueFilter: 'all',
            autoRunEnabled: (config.initialStats?.due || 0) > 0,
            isDispatching: false,
            activeJobId: null,
            simulatedProgress: {},
            progressTimer: null,
            pollTimer: null,
            attemptedThisVisit: new Set(),
            publishedThisSession: 0,
            lastSyncedAt: '',
            pollDelayMs: 4000,
            pollBound: false,

            init() {
                this.startStatusPolling();
                if (this.canProcess && this.autoRunEnabled && this.hasFreshDueQueuedJobs()) {
                    setTimeout(() => {
                        if (this.autoRunEnabled && !this.isDispatching) this.runAllDueJobs({ autoMode: true });
                    }, 350);
                }
            },

            destroy() {
                this.stopProgressTicker();
                if (this.pollTimer) {
                    clearTimeout(this.pollTimer);
                    this.pollTimer = null;
                }
            },

            dayPart(lbl) {
                if (!lbl || lbl === 'Immediate') return 'Immediate Queue';
                return String(lbl).split('•')[0].trim() || 'Upcoming';
            },
            toggleSelect(id) {
                if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(x => x !== id);
                else this.selectedIds.push(id);
            },
            isAllSelected() {
                const ids = this.jobs.map(j => j.id);
                return ids.length > 0 && ids.every(id => this.selectedIds.includes(id));
            },
            toggleSelectAllPage() {
                this.selectedIds = this.isAllSelected() ? [] : this.jobs.map(j => j.id);
            },
            submitBulk(actionName) {
                if (!this.selectedIds.length) return;
                this.$refs.queueBulkAction.value = actionName;
                this.$refs.queueBulkForm.submit();
            },
            timePart(lbl) {
                if (!lbl || lbl === 'Immediate') return 'Now';
                return (String(lbl).split('•')[1] || '').trim() || 'Anytime';
            },
            groupedTimeline() {
                const groups = [];
                const map = new Map();
                const filtered = this.jobs.filter((j) => {
                    if (this.queueFilter === 'due') return Boolean(j.is_due || j.status === 'queued' || j.status === 'processing');
                    if (this.queueFilter === 'scheduled') return j.status === 'scheduled' && !j.is_due;
                    if (this.queueFilter === 'manual') return j.status === 'manual_action_required';
                    return true;
                });
                for (const j of filtered) {
                    const day = this.dayPart(j.scheduled_label);
                    if (!map.has(day)) {
                        const g = { day, items: [] };
                        map.set(day, g);
                        groups.push(g);
                    }
                    map.get(day).items.push(j);
                }
                return groups;
            },

            hasFreshDueQueuedJobs() {
                return this.jobs.some(j => j.can_run && j.status === 'queued' && j.attempts === 0 && j.is_due && !this.attemptedThisVisit.has(j.id));
            },
            hasDueRunnableJobs() {
                return this.jobs.some(j => j.can_run && j.status !== 'published' && j.status !== 'cancelled' && (j.is_due || j.status === 'queued' || j.status === 'failed'));
            },
            manualPendingCount() {
                if (typeof this.stats?.manual_pending === 'number') return this.stats.manual_pending;
                return this.jobs.filter(j => j.status === 'manual_action_required').length;
            },
            activeProcessingCount() {
                let count = this.jobs.filter(j => j.status === 'processing').length;
                if (this.activeJobId && !this.jobs.some(j => j.id === this.activeJobId && j.status === 'processing')) count++;
                return count;
            },
            isJobActive(jobId) {
                return this.activeJobId === jobId || this.jobs.some(j => j.id === jobId && j.status === 'processing');
            },
            effectiveProgress(job) {
                if (this.activeJobId === job.id && this.simulatedProgress[job.id] !== undefined) return this.simulatedProgress[job.id];
                return job.progress_percent ?? 20;
            },
            effectiveStageLabel(job) {
                if (this.activeJobId === job.id) return job.has_media ? `Uploading media to ${job.platform_label}...` : `Sending post to ${job.platform_label}...`;
                return job.stage_label;
            },
            displayStatusLabel(job) {
                if (this.activeJobId === job.id) return 'Sending...';
                switch (job.status) {
                    case 'processing': return 'Sending';
                    case 'published': return 'Published';
                    case 'manual_action_required': return 'Manual kit';
                    case 'failed': return 'Failed';
                    case 'scheduled': return job.is_due ? 'Due now' : 'Scheduled';
                    default: return 'Queued';
                }
            },
            formatBadgeLabel(fmt) {
                const map = {
                    whatsapp_status: 'WhatsApp Status',
                    youtube_community: 'YT Community',
                    youtube_shorts: 'YouTube Shorts',
                    youtube_video: 'YouTube Video',
                    instagram_story: 'IG Story',
                    instagram_reel: 'IG Reels',
                    instagram_carousel: 'IG Carousel',
                    facebook_story: 'FB Story',
                    facebook_reel: 'FB Reels',
                };
                return map[fmt] || String(fmt || 'Post').replace(/_/g, ' ');
            },
            runButtonLabel(job) {
                if (!job) return 'Publish now';
                if (job.status === 'failed') return 'Retry now';
                if (job.status === 'scheduled' && !job.is_due) return 'Publish early';
                return 'Publish now';
            },
            openManualKit(job) {
                this.manualKitJob = job;
                this.manualExternalUrl = job.external_post_url || '';
                this.$nextTick(() => { if (window.initLucide) window.initLucide(); });
            },
            copyManualCaption() {
                if (!this.manualKitJob?.caption_copy || !navigator.clipboard) return;
                navigator.clipboard.writeText(this.manualKitJob.caption_copy);
                window.AppToast?.success('Caption & hashtags copied.');
            },
            async confirmManualPublished() {
                if (!this.manualKitJob || this.confirmingManual) return;
                this.confirmingManual = true;
                try {
                    const res = await fetch(this.manualKitJob.complete_manual_url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                        body: JSON.stringify({ external_post_url: this.manualExternalUrl || null }),
                    });
                    const payload = await res.json().catch(() => null);
                    if (payload?.job) this.mergeUpdatedJob(payload.job);
                    if (payload?.stats) this.stats = payload.stats;
                    if (payload?.success) {
                        this.publishedThisSession++;
                        this.manualKitJob = null;
                        window.StudioCelebration?.pop(null, { count: 10 });
                        window.AppToast?.success(payload.message || 'Marked as published.');
                    } else {
                        window.AppToast?.error(payload?.message || 'Unable to confirm.');
                    }
                } finally {
                    this.confirmingManual = false;
                }
            },
            badgeClass(job) {
                if (this.activeJobId === job.id || job.status === 'processing') return 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text';
                if (job.status === 'published') return 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400';
                if (job.status === 'manual_action_required') return 'bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300';
                if (job.status === 'failed') return 'bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400';
                return 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]';
            },
            progressBarClass(job) {
                if (this.activeJobId === job.id || job.status === 'processing') return 'bg-primary progress-bar-striped';
                if (job.status === 'published') return 'bg-[#00865A]';
                if (job.status === 'manual_action_required') return 'bg-[#D97706]';
                if (job.status === 'failed') return 'bg-[#D92D20]';
                if (job.status === 'scheduled' && !job.is_due) return 'bg-[#D4D7E5] dark:bg-[#2E2E38]';
                return 'bg-[#D97706]';
            },
            runnerBannerText() {
                if (this.activeJobId) {
                    const current = this.jobs.find(j => j.id === this.activeJobId);
                    if (current) return `Sending "${current.title}" to ${current.platform_label}...`;
                }
                if (this.isDispatching) return 'Dispatching queued broadcasts...';
                const manualCount = this.jobs.filter(j => j.status === 'manual_action_required').length;
                if (manualCount > 0 && !this.hasFreshDueQueuedJobs()) return `${manualCount} destination(s) have a Guided Manual Kit ready.`;
                const errored = this.jobs.filter(j => j.error_message && j.status !== 'published').length;
                if (errored > 0 && !this.hasFreshDueQueuedJobs()) return `${errored} slot(s) need review before retry.`;
                if (this.hasDueRunnableJobs()) return `${this.stats.queued} due job(s) ready for dispatch.`;
                return 'Queue synced — scheduled slots dispatch automatically.';
            },
            startProgressTicker(jobId, startPct = 36) {
                this.stopProgressTicker();
                this.activeJobId = jobId;
                this.simulatedProgress[jobId] = startPct;
                this.progressTimer = setInterval(() => {
                    const current = this.simulatedProgress[jobId] ?? startPct;
                    if (current < 88) this.simulatedProgress[jobId] = Math.min(88, current + Math.max(2, Math.round((90 - current) / 6)));
                }, 260);
            },
            stopProgressTicker() {
                if (this.progressTimer) { clearInterval(this.progressTimer); this.progressTimer = null; }
            },
            async triggerSingleJob(job) {
                if (this.isDispatching || this.isJobActive(job.id)) return;
                const forceEarly = job.status === 'scheduled' && !job.is_due;
                if (forceEarly) {
                    const confirmed = await window.AppDialog.confirm({
                        title: 'Publish ahead of schedule?',
                        message: `"${job.title}" is scheduled for ${job.scheduled_label}. Publish immediately?`,
                        confirmText: 'Publish now',
                        type: 'warning'
                    });
                    if (!confirmed) return;
                }
                this.isDispatching = true;
                try { await this.executeOneJob(job, forceEarly); } finally { this.isDispatching = false; this.resetPollBackoff(); }
            },
            async runAllDueJobs(options = {}) {
                if (this.isDispatching || !this.canProcess) return;
                const autoMode = Boolean(options.autoMode);
                const queue = this.jobs.filter(j => {
                    if (!j.can_run || j.status === 'published' || j.status === 'cancelled') return false;
                    if (autoMode) return j.status === 'queued' && j.is_due && j.attempts === 0 && !this.attemptedThisVisit.has(j.id);
                    return j.is_due || j.status === 'queued' || j.status === 'failed';
                });
                if (queue.length === 0) return;
                this.isDispatching = true;
                try { for (const job of queue) await this.executeOneJob(job, false); } finally { this.isDispatching = false; this.resetPollBackoff(); }
            },
            async executeOneJob(job, force = false) {
                this.attemptedThisVisit.add(job.id);
                this.startProgressTicker(job.id, Math.max(35, job.progress_percent || 30));
                try {
                    const res = await fetch(job.process_url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                        body: JSON.stringify({ force }),
                    });
                    const payload = await res.json().catch(() => null);
                    this.stopProgressTicker();
                    this.activeJobId = null;
                    if (payload?.job) this.mergeUpdatedJob(payload.job);
                    if (payload?.stats) this.stats = payload.stats;
                    if (payload?.success) {
                        this.publishedThisSession++;
                        window.StudioCelebration?.pop(null, { count: 10 });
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
                if (idx >= 0) this.jobs.splice(idx, 1, updated);
                else this.jobs.unshift(updated);
            },
            hasActivePendingWork() {
                return this.jobs.some(j => j.status === 'queued' || j.status === 'processing' || (j.status === 'scheduled' && j.is_due));
            },
            resetPollBackoff() {
                this.pollDelayMs = 4000;
                this.scheduleNextPoll();
            },
            startStatusPolling() {
                if (!this.pollBound) {
                    this.pollBound = true;
                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) {
                            if (this.pollTimer) {
                                clearTimeout(this.pollTimer);
                                this.pollTimer = null;
                            }
                        } else {
                            this.pollDelayMs = 4000;
                            if (!this.isDispatching && this.hasActivePendingWork()) {
                                this.fetchQueueStatus();
                            }
                            this.scheduleNextPoll();
                        }
                    });
                }
                this.scheduleNextPoll();
            },
            scheduleNextPoll() {
                if (this.pollTimer) {
                    clearTimeout(this.pollTimer);
                    this.pollTimer = null;
                }
                if (document.hidden) return;
                this.pollTimer = setTimeout(async () => {
                    if (document.hidden) return;
                    if (!this.isDispatching && this.hasActivePendingWork()) {
                        const prevSig = this.jobs.map(j => `${j.id}:${j.status}:${j.attempts}`).join('|');
                        await this.fetchQueueStatus();
                        const nextSig = this.jobs.map(j => `${j.id}:${j.status}:${j.attempts}`).join('|');
                        this.pollDelayMs = prevSig !== nextSig
                            ? 4000
                            : Math.min(30000, this.pollDelayMs === 4000 ? 8000 : (this.pollDelayMs === 8000 ? 15000 : 30000));
                    } else {
                        this.pollDelayMs = Math.min(30000, Math.round(this.pollDelayMs * 1.5));
                    }
                    this.scheduleNextPoll();
                }, this.pollDelayMs);
            },
            async fetchQueueStatus() {
                try {
                    const tracked = this.jobs.map(j => j.id).join(',');
                    const sep = this.statusUrl.includes('?') ? '&' : '?';
                    const res = await fetch(this.statusUrl + (tracked ? `${sep}tracked_ids=${encodeURIComponent(tracked)}` : ''), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (Array.isArray(data.jobs)) this.jobs = data.jobs;
                    if (data.stats) this.stats = data.stats;
                    if (data.server_time) this.lastSyncedAt = data.server_time;
                } catch (e) {}
            }
        };
    }
</script>
@endpush
