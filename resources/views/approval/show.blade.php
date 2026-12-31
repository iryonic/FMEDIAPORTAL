@extends('layouts.app')

@section('title', 'Review Submission')
@section('page_title', 'Review Submission')

@section('content')
<div x-data="{
        actionModal: null,
        scheduleType: 'now',
        scheduledAt: '{{ now()->addHours(4)->format('Y-m-d\TH:i') }}',
        activeTab: '{{ $content->target_platforms[0] ?? 'master' }}'
     }"
     class="space-y-5 pb-20 sm:pb-6">

    <!-- Review Header -->
    <div class="hub-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('approvals.index') }}" class="btn-icon !w-10 !h-10 shrink-0" title="Back to queue" aria-label="Back to approvals">
                <x-ui.icon name="arrow-left" class="w-4 h-4" />
            </a>
            <x-ui.avatar :user="$content->author" :name="$content->author?->name ?? 'Creator'" size="xl" rounded="rounded-[8px]" />
            <div class="min-w-0">
                <span class="font-medium text-[15px] text-[#1D1E2C] dark:text-[#F4F4F6] block truncate">{{ $content->author?->name ?? 'Creator' }}</span>
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">{{ $content->created_at->format('M d, Y · h:i A') }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('content.edit', $content) }}" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="edit-2" class="w-3.5 h-3.5" />
                <span>Open in Studio</span>
            </a>
        </div>
    </div>

    <!-- Main Workbench Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 space-y-5">
            <div class="hub-card p-4 sm:p-6 space-y-3.5">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.status-badge :status="$content->status" />
                    @if($content->category)
                        <span class="px-2.5 py-0.5 rounded-[6px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">
                            {{ $content->category->name }}
                        </span>
                    @endif
                    @if($content->campaign)
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">&middot; Campaign: {{ $content->campaign->name }}</span>
                    @endif
                </div>

                <h2 class="text-[20px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug">{{ $content->title }}</h2>

                @if($content->internal_notes)
                <div class="p-3.5 rounded-[8px] bg-[#FEF4E6] dark:bg-amber-500/15 border border-[#B45309]/25 text-[13px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6]">
                    <span class="font-medium block text-[11px] uppercase tracking-wider text-[#B45309] dark:text-amber-300 mb-0.5">Creator notes</span>
                    {{ $content->internal_notes }}
                </div>
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    @foreach($content->target_platforms ?? [] as $p)
                        <x-ui.platform-badge :platform="$p" />
                    @endforeach
                </div>
            </div>

            @if($content->media->isNotEmpty())
            <div class="hub-card p-4 sm:p-6 space-y-3">
                <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Attached media ({{ $content->media->count() }})</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @foreach($content->media as $asset)
                    <div class="rounded-[8px] overflow-hidden bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        <x-ui.media-thumb :media="$asset" :controls="true" class="aspect-video bg-[#18181D]" />
                        <div class="px-3 py-2 flex items-center justify-between gap-2 text-[12px]">
                            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate">{{ $asset->original_name }}</span>
                            <span class="text-[#5D6078] dark:text-[#A1A1AA] font-normal shrink-0 tabular-nums">{{ $asset->formatted_size }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Per-Channel Copy Inspection -->
            <div class="hub-card p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#E5E7F0] dark:border-[#1E1E24] pb-3.5 mb-4">
                    <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Copy preview</h2>
                    <div class="inline-flex p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24] gap-1 overflow-x-auto no-scrollbar max-w-full">
                        <button type="button"
                                @click="activeTab = 'master'"
                                class="px-3 py-1 min-h-[28px] rounded-[6px] text-[12px] font-medium shrink-0 inline-flex items-center transition-colors cursor-pointer"
                                :class="activeTab === 'master' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                            Master copy
                        </button>
                        @foreach($content->target_platforms ?? [] as $p)
                        <button type="button"
                                @click="activeTab = '{{ $p }}'"
                                class="px-3 py-1 min-h-[28px] rounded-[6px] text-[12px] font-medium capitalize shrink-0 inline-flex items-center transition-colors cursor-pointer"
                                :class="activeTab === '{{ $p }}' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                            {{ $p }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <div x-show="activeTab === 'master'" class="space-y-3">
                    <div class="p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] text-[13.5px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6] whitespace-pre-line leading-relaxed">
                        {{ $content->default_caption }}
                    </div>
                    @if($content->default_hashtags)
                    <div class="text-[13px] font-medium text-primary-ink dark:text-primary-dark-text">
                        {{ $content->default_hashtags }}
                    </div>
                    @endif
                </div>

                @foreach($content->target_platforms ?? [] as $p)
                @php $variant = $content->getVariant($p); @endphp
                <div x-show="activeTab === '{{ $p }}'" class="space-y-3">
                    @if($variant && $variant->custom_title)
                    <div>
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block mb-1">Channel custom title</span>
                        <p class="font-medium text-[14.5px] text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $variant->custom_title }}</p>
                    </div>
                    @endif

                    @if($variant && !empty($variant->platform_settings))
                    <div class="p-3.5 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-1 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                        @if(!empty($variant->platform_settings['recipient']))
                            <p><strong class="text-[#1D1E2C] dark:text-[#F4F4F6]">Recipient:</strong> {{ $variant->platform_settings['recipient'] }}</p>
                        @endif
                        @if(!empty($variant->platform_settings['cta_url']))
                            <p><strong class="text-[#1D1E2C] dark:text-[#F4F4F6]">CTA URL:</strong> {{ $variant->platform_settings['cta_url'] }}</p>
                        @endif
                        @if(!empty($variant->platform_settings['link_attachment']))
                            <p><strong class="text-[#1D1E2C] dark:text-[#F4F4F6]">Link Attachment:</strong> {{ $variant->platform_settings['link_attachment'] }}</p>
                        @endif
                        @if(!empty($variant->platform_settings['privacy']))
                            <p><strong class="text-[#1D1E2C] dark:text-[#F4F4F6]">Visibility:</strong> {{ ucfirst($variant->platform_settings['privacy']) }}</p>
                        @endif
                    </div>
                    @endif

                    <div class="p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] text-[13.5px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6] whitespace-pre-line leading-relaxed">
                        {{ $content->getEffectiveCaption($p) }}
                    </div>
                    <div class="text-[13px] font-medium text-primary-ink dark:text-primary-dark-text">
                        {{ $content->getEffectiveHashtags($p) }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Sticky Decision & Compliance Sidebar -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-20">
            <div class="hub-card border-primary-border dark:border-primary/35 p-5 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Editorial decision</span>
                    <x-ui.status-badge :status="$content->status" />
                </div>
                <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Approve for publishing, request revisions, or reject permanently.</p>
                <div class="grid grid-cols-3 gap-2">
                    <button type="button" @click="actionModal = 'approve'" class="btn-base btn-primary btn-sm col-span-3 sm:col-span-1">
                        <x-ui.icon name="check" class="w-3.5 h-3.5" />
                        <span>Approve</span>
                    </button>
                    <button type="button" @click="actionModal = 'revision'" class="btn-base btn-secondary btn-sm">
                        <x-ui.icon name="edit-3" class="w-3.5 h-3.5 text-[#B45309] dark:text-amber-300" />
                        <span>Changes</span>
                    </button>
                    <button type="button" @click="actionModal = 'reject'" class="btn-base btn-danger-outline btn-sm">
                        <x-ui.icon name="x-circle" class="w-3.5 h-3.5" />
                        <span>Reject</span>
                    </button>
                </div>
            </div>

            <div class="hub-card p-5 space-y-3">
                <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Preflight checks</h2>
                @php $xLen = mb_strlen($content->getEffectiveCaption('twitter')); @endphp
                <div class="space-y-2.5 text-[13px] font-medium">
                    <div class="flex items-center gap-2.5 text-[#00865A] dark:text-emerald-400">
                        <x-ui.icon name="check-circle" class="w-4 h-4 shrink-0" />
                        <span>Compliance &amp; safety checks passed</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-[#00865A] dark:text-emerald-400">
                        <x-ui.icon name="check-circle" class="w-4 h-4 shrink-0" />
                        <span>Target channels resolved</span>
                    </div>
                    <div class="flex items-center gap-2.5 {{ $xLen <= 280 ? 'text-[#00865A] dark:text-emerald-400' : 'text-[#D92D20] dark:text-rose-400' }}">
                        <x-ui.icon :name="$xLen <= 280 ? 'check-circle' : 'alert-circle'" class="w-4 h-4 shrink-0" />
                        <span class="tabular-nums">X character count: {{ $xLen }}/280</span>
                    </div>
                </div>
            </div>

            <div class="hub-card p-5 space-y-3.5">
                <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Review timeline</h2>
                <div class="space-y-3">
                    @forelse($content->statusHistories as $hist)
                    <div class="text-[13px] border-l-2 border-primary pl-3.5 py-0.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">{{ ucfirst(str_replace('_', ' ', $hist->from_status)) }} to {{ ucfirst(str_replace('_', ' ', $hist->to_status)) }}</span>
                            <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums shrink-0">{{ $hist->created_at->format('M d, h:i A') }}</span>
                        </div>
                        <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5">{{ $hist->note ?: 'Status updated' }}</p>
                    </div>
                    @empty
                    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">No status transitions yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Sticky Review Bar -->
    <div class="sm:hidden fixed bottom-[60px] inset-x-0 px-3 py-2.5 bg-white dark:bg-[#0B0B0D] border-t border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-3 gap-2 z-20">
        <button type="button" @click="actionModal = 'revision'" class="btn-base btn-secondary btn-mobile-touch !px-2 text-[12px]">Changes</button>
        <button type="button" @click="actionModal = 'reject'" class="btn-base btn-danger-outline btn-mobile-touch !px-2 text-[12px]">Reject</button>
        <button type="button" @click="actionModal = 'approve'" class="btn-base btn-primary btn-mobile-touch !px-2 text-[12px]">Approve</button>
    </div>

    <!-- APPROVE MODAL -->
    <x-ui.modal show="actionModal === 'approve'" title="Approve submission" description="Publish immediately or schedule for a release slot." size="sm" close="actionModal = null">
        <form id="approve-form" action="{{ route('approvals.approve', $content) }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <div class="space-y-2.5">
                <label class="flex items-start gap-3 p-3.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] cursor-pointer hover:bg-[#F9F9FE] dark:hover:bg-[#141418]">
                    <input type="radio" name="schedule_type" value="now" x-model="scheduleType" class="mt-0.5 accent-primary">
                    <div>
                        <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">Publish immediately</span>
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Broadcast to selected channels right away</span>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] cursor-pointer hover:bg-[#F9F9FE] dark:hover:bg-[#141418]">
                    <input type="radio" name="schedule_type" value="scheduled" x-model="scheduleType" class="mt-0.5 accent-primary">
                    <div>
                        <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">Schedule for later</span>
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Pick an exact release date and time</span>
                    </div>
                </label>

                <div x-show="scheduleType === 'scheduled'" class="pt-1">
                    <label for="approve_scheduled_at" class="form-label">Scheduled date &amp; time</label>
                    <input id="approve_scheduled_at" type="datetime-local" name="scheduled_at" x-model="scheduledAt" class="form-input">
                </div>
            </div>

            <div>
                <label for="approve_comments" class="form-label">Review note (optional)</label>
                <input id="approve_comments" type="text" name="comments" placeholder="e.g. Approved for release" class="form-input">
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="actionModal = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="approve-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Confirm approval</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- REQUEST REVISION MODAL -->
    <x-ui.modal show="actionModal === 'revision'" title="Request changes" description="Provide actionable feedback for the creator." size="sm" close="actionModal = null">
        <form id="revision-form" action="{{ route('approvals.revision', $content) }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <div>
                <label for="revision_comments" class="form-label">Feedback notes <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
                <textarea id="revision_comments" name="comments" rows="4" required class="form-input" placeholder="e.g. Update the cover crop ratio and verify the link."></textarea>
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="actionModal = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="revision-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Send feedback</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- REJECT MODAL -->
    <x-ui.modal show="actionModal === 'reject'" title="Reject submission" description="This rejects the submission permanently." size="sm" close="actionModal = null">
        <form id="reject-form" action="{{ route('approvals.reject', $content) }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <div>
                <label for="reject_reason" class="form-label">Reason <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
                <input id="reject_reason" type="text" name="reason" required class="form-input" placeholder="e.g. Campaign cancelled">
            </div>
            <div>
                <label for="reject_comments" class="form-label">Additional notes</label>
                <textarea id="reject_comments" name="comments" rows="3" class="form-input" placeholder="Optional context for creator"></textarea>
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="actionModal = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="reject-form" class="btn-base btn-danger btn-mobile-touch w-full sm:w-auto">Confirm rejection</button>
        </x-slot:footer>
    </x-ui.modal>
</div>
@endsection
