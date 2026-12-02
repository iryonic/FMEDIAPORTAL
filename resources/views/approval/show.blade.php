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
     class="space-y-6">

    <!-- Review Header & Desktop Action Group -->
    <div class="hub-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ $content->author?->avatar_url }}" alt="" class="w-10 h-10 rounded-full object-cover border border-[#E4E4E7] shrink-0">
            <div class="min-w-0">
                <span class="font-semibold text-[15px] text-[#111114] block truncate">{{ $content->author?->name ?? 'Former Staff' }}</span>
                <span class="text-[12px] text-[#52525B] tabular-nums">Submitted {{ $content->created_at->format('M d, Y') }} &bull; {{ $content->created_at->format('h:i A') }}</span>
            </div>
        </div>

        <div class="hidden sm:flex items-center gap-2.5 flex-wrap shrink-0">
            <button type="button" @click="actionModal = 'revision'" class="btn-base btn-secondary">
                <i data-lucide="edit-3" class="w-4 h-4 text-[#A16207]"></i>
                <span>Request changes</span>
            </button>

            <button type="button" @click="actionModal = 'reject'" class="btn-base btn-danger-outline">
                <i data-lucide="x-circle" class="w-4 h-4"></i>
                <span>Reject</span>
            </button>

            <button type="button" @click="actionModal = 'approve'" class="btn-base btn-primary">
                <i data-lucide="check" class="w-4 h-4"></i>
                <span>Approve post</span>
            </button>
        </div>
    </div>

    <!-- Main Review Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7">
        <!-- Left 7 Cols: Submission Content & Copy -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Header Details -->
            <div class="hub-card p-4 sm:p-6 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.status-badge :status="$content->status" />
                    @if($content->category)
                        <span class="px-2.5 py-0.5 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5] text-[12px] font-medium text-[#111114]">
                            {{ $content->category->name }}
                        </span>
                    @endif
                    @if($content->campaign)
                        <span class="text-[12px] text-[#52525B]">&bull; Campaign: {{ $content->campaign->name }}</span>
                    @endif
                </div>

                <h2 class="text-[20px] font-semibold text-[#111114]">{{ $content->title }}</h2>

                @if($content->internal_notes)
                <div class="p-3.5 rounded-[10px] bg-[#FFFBEB] border border-[#FDE047] text-[13px] text-[#111114]">
                    <span class="font-semibold block text-[12px] text-[#A16207] mb-0.5">Creator notes</span>
                    {{ $content->internal_notes }}
                </div>
                @endif

                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    @foreach($content->target_platforms ?? [] as $p)
                        <x-ui.platform-badge :platform="$p" />
                    @endforeach
                </div>
            </div>

            <!-- Media Attachments -->
            @if($content->media->isNotEmpty())
            <div class="hub-card p-4 sm:p-6 space-y-3">
                <h3 class="text-[15px] font-semibold text-[#111114]">Attached media ({{ $content->media->count() }})</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @foreach($content->media as $asset)
                    <div class="rounded-[12px] overflow-hidden border border-[#E4E4E7] bg-[#F4F4F5]">
                        <x-ui.media-thumb :media="$asset" :controls="true" class="aspect-video bg-[#ECECEE]" />
                        <div class="px-3 py-2 flex items-center justify-between gap-2 text-[12px]">
                            <span class="font-medium text-[#111114] truncate">{{ $asset->original_name }}</span>
                            <span class="text-[#52525B] shrink-0 tabular-nums">{{ $asset->formatted_size }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Copy by Network -->
            <div class="hub-card p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#E4E4E7] pb-3.5 mb-4">
                    <h3 class="text-[15px] font-semibold text-[#111114]">Copy by network</h3>
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0">
                        <button type="button" @click="activeTab = 'master'"
                                class="min-h-[34px] px-3 rounded-[8px] text-[12px] font-medium shrink-0 transition-colors"
                                :class="activeTab === 'master' ? 'bg-[#111114] text-[#FFD426]' : 'text-[#52525B] hover:bg-[#ECECEE]'">
                            Master copy
                        </button>
                        @foreach($content->target_platforms ?? [] as $p)
                        <button type="button" @click="activeTab = '{{ $p }}'"
                                class="min-h-[34px] px-3 rounded-[8px] text-[12px] font-medium capitalize shrink-0 transition-colors"
                                :class="activeTab === '{{ $p }}' ? 'bg-[#111114] text-[#FFD426]' : 'text-[#52525B] hover:bg-[#ECECEE]'">
                            {{ $p === 'twitter' ? 'X' : $p }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <div x-show="activeTab === 'master'" class="space-y-3">
                    <div class="p-4 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[14px] text-[#111114] whitespace-pre-line leading-relaxed">
                        {{ $content->default_caption }}
                    </div>
                    @if($content->default_hashtags)
                    <div class="text-[13px] text-[#A16207] font-mono">
                        {{ $content->default_hashtags }}
                    </div>
                    @endif
                </div>

                @foreach($content->target_platforms ?? [] as $p)
                @php $variant = $content->getVariant($p); @endphp
                <div x-show="activeTab === '{{ $p }}'" class="space-y-3">
                    @if($variant && $variant->custom_title)
                    <div>
                        <span class="text-[12px] font-medium text-[#52525B] block mb-1">Platform custom title</span>
                        <p class="font-semibold text-[15px] text-[#111114]">{{ $variant->custom_title }}</p>
                    </div>
                    @endif

                    @if($variant && !empty($variant->platform_settings))
                    <div class="p-3 rounded-[8px] bg-[#FAFAFA] border border-[#E4E4E7] space-y-1 text-[12px] text-[#52525B]">
                        @if(!empty($variant->platform_settings['recipient']))
                            <p><strong class="text-[#111114]">Recipient:</strong> {{ $variant->platform_settings['recipient'] }}</p>
                        @endif
                        @if(!empty($variant->platform_settings['cta_url']))
                            <p><strong class="text-[#111114]">Link / CTA URL:</strong> {{ $variant->platform_settings['cta_url'] }}</p>
                        @endif
                        @if(!empty($variant->platform_settings['link_attachment']))
                            <p><strong class="text-[#111114]">Link Attachment:</strong> {{ $variant->platform_settings['link_attachment'] }}</p>
                        @endif
                        @if(!empty($variant->platform_settings['privacy']))
                            <p><strong class="text-[#111114]">Visibility:</strong> {{ ucfirst($variant->platform_settings['privacy']) }}</p>
                        @endif
                    </div>
                    @endif

                    <div class="p-4 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[14px] text-[#111114] whitespace-pre-line leading-relaxed">
                        {{ $content->getEffectiveCaption($p) }}
                    </div>
                    <div class="text-[13px] text-[#A16207] font-mono">
                        {{ $content->getEffectiveHashtags($p) }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Right 5 Cols: Compliance & Audit History -->
        <div class="lg:col-span-5 space-y-5">
            <div class="hub-card p-4 sm:p-6 space-y-3.5">
                <h3 class="text-[15px] font-semibold text-[#111114]">Compliance checks</h3>
                @php $xLen = mb_strlen($content->getEffectiveCaption('twitter')); @endphp
                <div class="space-y-2.5 text-[13px]">
                    <div class="flex items-center gap-2.5 text-[#15803D]">
                        <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i>
                        <span>No prohibited terms detected</span>
                    </div>
                    <div class="flex items-center gap-2.5 text-[#15803D]">
                        <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i>
                        <span>Target accounts verified and connected</span>
                    </div>
                    <div class="flex items-center gap-2.5 {{ $xLen <= 280 ? 'text-[#15803D]' : 'text-[#DC2626]' }}">
                        <i data-lucide="{{ $xLen <= 280 ? 'check-circle' : 'alert-circle' }}" class="w-4 h-4 shrink-0"></i>
                        <span class="tabular-nums">X character count: {{ $xLen }}/280 characters</span>
                    </div>
                </div>
            </div>

            <div class="hub-card p-4 sm:p-6 space-y-3.5">
                <h3 class="text-[15px] font-semibold text-[#111114]">Audit history</h3>
                <div class="space-y-3">
                    @forelse($content->statusHistories as $hist)
                    <div class="text-[13px] border-l-2 border-[#FFD426] pl-3.5 py-0.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-[#111114]">{{ ucfirst(str_replace('_', ' ', $hist->from_status)) }} &rarr; {{ ucfirst(str_replace('_', ' ', $hist->to_status)) }}</span>
                            <span class="text-[11px] text-[#71717A] tabular-nums shrink-0">{{ $hist->created_at->format('M d, h:i A') }}</span>
                        </div>
                        <p class="text-[12px] text-[#52525B] mt-0.5">{{ $hist->note ?: 'Status updated' }}</p>
                    </div>
                    @empty
                    <p class="text-[13px] text-[#52525B]">No status transitions recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Sticky Review Action Footer (< sm) -->
    <div class="sm:hidden sticky bottom-[64px] -mx-4 px-4 py-2.5 bg-white border-t border-[#E4E4E7] grid grid-cols-3 gap-2 z-20">
        <button type="button" @click="actionModal = 'revision'" class="btn-base btn-secondary btn-mobile-touch !px-2 text-[12px]">
            Changes
        </button>
        <button type="button" @click="actionModal = 'reject'" class="btn-base btn-danger-outline btn-mobile-touch !px-2 text-[12px]">
            Reject
        </button>
        <button type="button" @click="actionModal = 'approve'" class="btn-base btn-primary btn-mobile-touch !px-2 text-[12px]">
            Approve
        </button>
    </div>

    <!-- APPROVE MODAL -->
    <x-ui.modal show="actionModal === 'approve'" title="Approve submission" description="Choose whether to publish immediately or schedule for later." size="sm" close="actionModal = null">
        <form id="approve-form" action="{{ route('approvals.approve', $content) }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <div class="space-y-2.5">
                <label class="flex items-start gap-3 p-3.5 rounded-[10px] border border-[#E4E4E7] cursor-pointer hover:bg-[#F4F4F5]">
                    <input type="radio" name="schedule_type" value="now" x-model="scheduleType" class="mt-0.5 accent-[#111114]">
                    <div>
                        <span class="text-[13px] font-semibold text-[#111114] block">Publish immediately</span>
                        <span class="text-[12px] text-[#52525B]">Broadcast to selected channels right away</span>
                    </div>
                </label>

                <label class="flex items-start gap-3 p-3.5 rounded-[10px] border border-[#E4E4E7] cursor-pointer hover:bg-[#F4F4F5]">
                    <input type="radio" name="schedule_type" value="scheduled" x-model="scheduleType" class="mt-0.5 accent-[#111114]">
                    <div>
                        <span class="text-[13px] font-semibold text-[#111114] block">Schedule for later</span>
                        <span class="text-[12px] text-[#52525B]">Choose a specific date and time</span>
                    </div>
                </label>

                <div x-show="scheduleType === 'scheduled'" class="pt-1">
                    <label for="approve_scheduled_at" class="form-label">Scheduled date & time</label>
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
                <label for="revision_comments" class="form-label">Feedback notes <span class="text-[#DC2626]">*</span></label>
                <textarea id="revision_comments" name="comments" rows="4" required class="form-input" placeholder="e.g. Update the cover image aspect ratio and verify the link."></textarea>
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
                <label for="reject_reason" class="form-label">Reason <span class="text-[#DC2626]">*</span></label>
                <input id="reject_reason" type="text" name="reason" required class="form-input" placeholder="e.g. Campaign cancelled or off-brand">
            </div>
            <div>
                <label for="reject_comments" class="form-label">Additional notes</label>
                <textarea id="reject_comments" name="comments" rows="3" class="form-input" placeholder="Optional context for the creator"></textarea>
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="actionModal = null" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="reject-form" class="btn-base btn-danger btn-mobile-touch w-full sm:w-auto">Confirm rejection</button>
        </x-slot:footer>
    </x-ui.modal>
</div>
@endsection
