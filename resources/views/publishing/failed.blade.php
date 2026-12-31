@extends('layouts.app')

@section('title', 'Failed Publishing')
@section('page_title', 'Issue Resolution')

@section('content')
@php
    $tz = $workspaceTz ?? 'Asia/Kolkata';
    $pageFailedIds = $failedJobs->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values();
@endphp

<div class="space-y-6 pb-20 md:pb-8"
     x-data="{
        selectedIds: [],
        issueFilter: 'all',
        pageIds: @js($pageFailedIds),
        toggleSelect(id) {
            if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(x => x !== id);
            else this.selectedIds.push(id);
        },
        isAllSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        isIndeterminate() {
            return this.selectedIds.length > 0 && !this.isAllSelected();
        },
        toggleSelectAllPage() {
            this.selectedIds = this.isAllSelected() ? [] : [...this.pageIds];
        },
        submitBulk(actionName) {
            if (!this.selectedIds.length) return;
            this.$refs.failedBulkAction.value = actionName;
            this.$refs.failedBulkForm.submit();
        }
     }">
    <x-ui.page-header
        title="Publishing issues"
        description="Plain-language diagnostics and safe retry controls for blocked deliveries.">
        <x-slot:actions>
            <a href="{{ route('publishing.queue') }}" class="btn-base btn-secondary btn-sm">Back to queue</a>
            @if($failedJobs->isNotEmpty())
                <span class="px-3 py-1.5 rounded-[7px] bg-[#FEF2F2] dark:bg-rose-500/15 border border-[#D92D20]/25 text-[#D92D20] dark:text-rose-400 text-[12.5px] font-medium tabular-nums">
                    {{ $failedJobs->total() }} {{ Str::plural('issue', $failedJobs->total()) }}
                </span>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if($failedJobs->isEmpty())
        <x-ui.empty-state
            icon="check-circle-2"
            title="Zero failed jobs"
            description="Every recent social delivery completed cleanly with no unresolved failures."
            :actionHref="route('publishing.queue')"
            actionLabel="View publishing queue" />
    @else
        <div class="flex flex-wrap items-center justify-between gap-3 px-1">
            <x-ui.checkbox ::checked="isAllSelected()" ::indeterminate.prop="isIndeterminate()" @change="toggleSelectAllPage()" label="Select all failed jobs on page" />
            <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] gap-0.5">
                <button type="button" @click="issueFilter = 'all'" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="issueFilter === 'all' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">All</button>
                <button type="button" @click="issueFilter = 'auth'" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="issueFilter === 'auth' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Auth expired</button>
                <button type="button" @click="issueFilter = 'media'" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="issueFilter === 'media' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Media spec</button>
                <button type="button" @click="issueFilter = 'rate'" class="min-h-[26px] px-2.5 py-1 rounded-[6px] text-[12px] font-medium cursor-pointer" :class="issueFilter === 'rate' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Rate limit</button>
            </div>
        </div>

        <div class="space-y-3">
            @foreach($failedJobs as $job)
                @php
                    $firstMedia = $job->content?->media?->first();
                    $rawErr = (string) ($job->error_message ?? '');
                    $lowerErr = strtolower($rawErr);
                    $isAuthErr = str_contains($lowerErr, 'oauth') || str_contains($lowerErr, 'token') || str_contains($lowerErr, 're-authorize') || str_contains($lowerErr, 'placeholder');
                    $isMediaErr = str_contains($lowerErr, 'media') || str_contains($lowerErr, 'video') || str_contains($lowerErr, 'image');
                    $isRateErr = str_contains($lowerErr, 'rate') || str_contains($lowerErr, 'limit');
                    $errCategory = $isAuthErr ? 'auth' : ($isMediaErr ? 'media' : ($isRateErr ? 'rate' : 'other'));
                    $humanMessage = match (true) {
                        $isAuthErr => 'Channel authorization expired or needs reconnection before retrying.',
                        $isMediaErr => 'Destination rejected the attached media dimensions, codec, or format.',
                        $isRateErr => 'Network rate limit reached temporarily — safe to retry shortly.',
                        $rawErr !== '' => Str::limit($rawErr, 180),
                        default => 'Delivery did not complete cleanly. Review channel health and retry.',
                    };
                @endphp

                <article x-show="issueFilter === 'all' || issueFilter === '{{ $errCategory }}'"
                         class="hub-card p-4 sm:p-5 space-y-3.5 hover:border-primary-border dark:hover:border-primary/45 transition-colors"
                         :class="selectedIds.includes({{ $job->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                            <div class="pt-1 shrink-0">
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $job->id }})"
                                               @change="toggleSelect({{ $job->id }})"
                                               aria-label="Select failed job {{ $job->id }}" />
                            </div>
                            <div class="w-12 h-12 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] shrink-0 overflow-hidden">
                                @if($firstMedia)
                                    <x-ui.media-thumb :media="$firstMedia" class="w-full h-full" />
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-[#D92D20]/80">
                                        <x-ui.icon name="alert-octagon" class="w-5 h-5" />
                                    </div>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-[14.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate">
                                        {{ $job->content?->title ?: 'Untitled post #' . $job->id }}
                                    </h2>
                                    <x-ui.platform-badge :platform="$job->platform_slug" />
                                    <span class="px-2 py-0.5 rounded-[5px] bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400 text-[11px] font-medium">
                                        Attempt {{ $job->attempts }}/{{ max(1, $job->max_attempts) }}
                                    </span>
                                </div>

                                <p class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug">
                                    {{ $humanMessage }}
                                </p>

                                <div class="flex flex-wrap items-center gap-2 text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                                    <span>Channel: <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $job->socialAccount?->account_name ?? 'Account' }}</span></span>
                                    <span>&middot;</span>
                                    <span class="tabular-nums">{{ $job->updated_at?->copy()->timezone($tz)->format('M j, Y · H:i') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Recovery Actions -->
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($isAuthErr)
                                <a href="{{ route('social.connect', $job->platform_slug) }}" class="btn-base btn-soft btn-sm">
                                    <x-ui.icon name="link-2" class="w-3.5 h-3.5" />
                                    <span>Reconnect channel</span>
                                </a>
                            @endif

                            @if($job->content)
                                <a href="{{ route('content.edit', $job->content) }}" class="btn-base btn-secondary btn-sm">
                                    <x-ui.icon name="edit-2" class="w-3.5 h-3.5" />
                                    <span>Edit post</span>
                                </a>
                            @endif

                            <form action="{{ route('publishing.retry', $job) }}" method="POST" data-single-submit>
                                @csrf
                                <button type="submit" class="btn-base btn-primary btn-sm">
                                    <x-ui.icon name="rotate-cw" class="w-3.5 h-3.5" />
                                    <span>Retry job</span>
                                </button>
                            </form>

                            <form action="{{ route('publishing.cancel', $job) }}" method="POST">
                                @csrf
                                <x-ui.hold-button :submit="true"
                                                  variant="danger-outline"
                                                  icon="trash-2"
                                                  label="Hold to dismiss"
                                                  holding-label="Keep holding..."
                                                  done-label="Dismissed"
                                                  :duration="800" />
                            </form>
                        </div>
                    </div>

                    @if($rawErr !== '')
                        <details class="pt-2 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                            <summary class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] hover:text-primary dark:hover:text-primary-dark-text cursor-pointer select-none inline-flex items-center gap-1.5">
                                <x-ui.icon name="terminal" class="w-3.5 h-3.5" />
                                <span>Technical diagnostic response</span>
                            </summary>
                            <pre class="mt-2 p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] text-[11.5px] font-mono text-[#1D1E2C] dark:text-[#F4F4F6] overflow-x-auto whitespace-pre-wrap break-words">{{ $rawErr }}</pre>
                        </details>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="pt-2">{{ $failedJobs->links() }}</div>

        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <form x-ref="failedBulkForm" action="{{ route('publishing.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                @csrf
                <input type="hidden" name="action" x-ref="failedBulkAction" value="retry">
                <template x-for="id in selectedIds" :key="'fb-' + id">
                    <input type="hidden" name="job_ids[]" :value="id">
                </template>
                <button type="button" @click="submitBulk('retry')" class="px-3 py-1.5 rounded-[7px] bg-primary hover:opacity-90 text-[11.5px] font-medium inline-flex items-center gap-1.5 cursor-pointer">
                    <x-ui.icon name="rotate-cw" class="w-3.5 h-3.5" />
                    <span>Retry selected</span>
                </button>
                <x-ui.hold-button label="Hold to dismiss"
                                  holding-label="Keep holding..."
                                  done-label="Dismissing..."
                                  icon="trash-2"
                                  variant="danger"
                                  :duration="850"
                                  @hold-confirmed="submitBulk('cancel')" />
            </form>
        </x-ui.bulk-bar>
    @endif
</div>
@endsection
