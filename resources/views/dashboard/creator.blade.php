@extends('layouts.app')

@section('title', 'Creator Studio')
@section('page_title', 'Creator Studio')

@section('content')
<div class="space-y-7 sm:space-y-8">
    <x-ui.page-header
        title="Creator workspace"
        description="Draft posts, organize brand media, and submit content for editorial review">
        <x-slot:actions>
            <a href="{{ route('content.create') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Draft new post</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Creator Stat Row -->
    <div class="grid grid-cols-1 min-[440px]:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <x-ui.stat-card
            label="My drafts"
            :value="$myDraftsCount"
            context="In preparation"
            icon="edit-3"
            tone="neutral"
            :href="route('content.drafts')" />

        <x-ui.stat-card
            label="Under review"
            :value="$submittedCount"
            context="Submitted to editors"
            icon="clock"
            tone="dark" />

        <x-ui.stat-card
            label="Revisions needed"
            :value="$revisionCount"
            context="Editor feedback provided"
            icon="alert-circle"
            :tone="$revisionCount > 0 ? 'warning' : 'neutral'" />

        <x-ui.stat-card
            label="Approved & live"
            :value="$approvedCount + $publishedCount"
            :context="$publishedCount . ' published'"
            icon="check-circle-2"
            tone="primary" />
    </div>

    <!-- Editorial Feedback Alerts -->
    @if($recentFeedback->isNotEmpty())
    <div class="hub-card p-4 sm:p-6 border-[#FDE047] bg-[#FFFBEB]">
        <div class="flex items-center gap-2 mb-3.5">
            <i data-lucide="message-square" class="w-4 h-4 text-[#A16207]"></i>
            <h3 class="text-[15px] font-semibold text-[#111114]">Reviewer feedback on your posts</h3>
        </div>

        <div class="space-y-3">
            @foreach($recentFeedback as $fb)
                @php $latestApproval = $fb->approvals->first(); @endphp
                @if($latestApproval)
                <div class="p-3.5 sm:p-4 rounded-[12px] bg-white border border-[#E4E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="font-semibold text-[14px] text-[#111114]">{{ $fb->title }}</span>
                            <x-ui.status-badge :status="$fb->status" />
                        </div>
                        <p class="text-[13px] text-[#52525B]">"{{ $latestApproval->comments ?: $latestApproval->reason }}"</p>
                        <span class="text-[11px] text-[#71717A] block mt-1 tabular-nums">
                            Reviewer: {{ $latestApproval->reviewer->name ?? 'Editorial Admin' }} &bull; {{ $latestApproval->created_at->diffForHumans() }}
                        </span>
                    </div>
                    <a href="{{ route('content.edit', $fb) }}" class="btn-base btn-primary btn-sm btn-mobile-touch shrink-0">
                        Edit & resubmit
                    </a>
                </div>
                @endif
            @endforeach
        </div>
    </div>
    @endif

    <!-- Recent Submissions -->
    <div class="hub-card p-4 sm:p-6">
        <div class="flex items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-[18px] font-semibold text-[#111114]">My recent submissions</h3>
                <p class="text-[13px] text-[#52525B]">Track draft progress and review statuses</p>
            </div>
            <a href="{{ route('content.index') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B]">All posts</a>
        </div>

        @if($recentSubmissions->isEmpty())
            <x-ui.empty-state
                class="!border-0 !shadow-none !py-8"
                icon="feather"
                title="No content created yet"
                description="Start crafting your first post using the Content Studio."
                :actionHref="route('content.create')"
                actionLabel="Create post" />
        @else
            <div class="space-y-2.5">
                @foreach($recentSubmissions as $post)
                <div class="p-3.5 rounded-[12px] border border-[#E4E4E7] hover:border-[#D4D4D8] hover:bg-[#FFFBEB] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start sm:items-center gap-3 min-w-0">
                        @if($post->media->first())
                            <x-ui.media-thumb :media="$post->media->first()" class="w-12 h-12 rounded-[10px] shrink-0 border border-[#E4E4E7]" />
                        @else
                            <div class="w-12 h-12 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] flex items-center justify-center shrink-0">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <span class="text-[14px] font-semibold text-[#111114] block truncate">{{ $post->title }}</span>
                            <span class="text-[12px] text-[#52525B] block truncate mt-0.5">{{ $post->default_caption }}</span>
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                <span class="text-[11px] text-[#71717A] tabular-nums mr-1">{{ $post->updated_at->diffForHumans() }}</span>
                                @foreach($post->target_platforms ?? [] as $p)
                                    <x-ui.platform-badge :platform="$p" />
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-[#E4E4E7]">
                        <x-ui.status-badge :status="$post->status" />
                        <a href="{{ route('content.edit', $post) }}"
                           class="btn-base btn-secondary btn-sm"
                           aria-label="Edit {{ $post->title }}">
                            <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                            <span>Edit</span>
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
