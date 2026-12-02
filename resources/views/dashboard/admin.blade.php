@extends('layouts.app')

@section('title', 'Editorial Operations')
@section('page_title', 'Editorial Operations')

@section('content')
<div class="space-y-7 sm:space-y-8">
    <x-ui.page-header
        title="Editorial operations"
        description="Review creator submissions, manage publishing queues, and oversee schedules">
        <x-slot:actions>
            <a href="{{ route('content.create') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Compose post</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 min-[440px]:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        <x-ui.stat-card
            label="Pending review"
            :value="$totalSubmissions"
            context="Awaiting editorial decision"
            icon="inbox"
            :tone="$totalSubmissions > 0 ? 'warning' : 'neutral'"
            :href="route('approvals.index')" />

        <x-ui.stat-card
            label="Approved content"
            :value="$approvedCount"
            context="Ready for publishing"
            icon="check-circle-2"
            tone="primary" />

        <x-ui.stat-card
            label="Scheduled posts"
            :value="$scheduledCount"
            context="Queued in pipeline"
            icon="calendar"
            tone="dark"
            :href="route('publishing.queue')" />

        <x-ui.stat-card
            label="Published"
            :value="$publishedCount"
            :context="$failedCount . ' failed in queue'"
            icon="send"
            :tone="$failedCount > 0 ? 'danger' : 'success'"
            :href="route('publishing.published')" />
    </div>

    <!-- Pending Approvals Queue -->
    <div class="hub-card p-4 sm:p-6">
        <div class="flex items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-[18px] font-semibold text-[#111114]">Submissions awaiting review</h3>
                <p class="text-[13px] text-[#52525B]">Inspect copy, attached media, and channel variations</p>
            </div>
            <a href="{{ route('approvals.index') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B] whitespace-nowrap tabular-nums">
                View all ({{ $totalSubmissions }})
            </a>
        </div>

        @if($pendingApprovals->isEmpty())
            <x-ui.empty-state
                class="!border-0 !shadow-none !py-8"
                icon="check-circle-2"
                title="All caught up"
                description="No creator submissions are currently waiting for editorial review." />
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($pendingApprovals as $sub)
                <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F4F4F5] flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <x-ui.status-badge status="submitted" />
                            <span class="text-[11px] text-[#71717A] tabular-nums">{{ $sub->created_at->diffForHumans() }}</span>
                        </div>
                        <h4 class="text-[15px] font-semibold text-[#111114] line-clamp-1">{{ $sub->title }}</h4>
                        <p class="text-[13px] text-[#52525B] line-clamp-2 mt-1">{{ $sub->default_caption }}</p>
                    </div>

                    <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <img src="{{ $sub->author->avatar_url }}" alt="" class="w-6 h-6 rounded-full object-cover shrink-0">
                            <span class="text-[12px] text-[#111114] font-medium truncate">{{ $sub->author->name }}</span>
                        </div>
                        <a href="{{ route('approvals.show', $sub) }}" class="btn-base btn-primary btn-sm shrink-0">
                            Review
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Upcoming Schedule & Creator Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6">
        <div class="hub-card p-4 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-[18px] font-semibold text-[#111114]">Upcoming schedule</h3>
                    <p class="text-[13px] text-[#52525B]">Posts queued for automated publishing</p>
                </div>
                <a href="{{ route('calendar.index') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B]">Calendar</a>
            </div>

            <div class="space-y-2.5">
                @forelse($upcomingPosts as $post)
                <a href="{{ route('content.edit', $post) }}" class="p-3 rounded-[10px] border border-[#E4E4E7] hover:border-[#111114]/30 hover:bg-[#FFFBEB] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-[8px] bg-[#111114] text-[#FFD426] flex items-center justify-center shrink-0">
                            <i data-lucide="clock" class="w-4 h-4"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[14px] font-medium text-[#111114] block truncate">{{ $post->title }}</span>
                            <span class="text-[12px] text-[#52525B] block tabular-nums">{{ $post->scheduled_at ? ($post->scheduled_at->format('D, M d') . ' · ' . $post->scheduled_at->format('h:i A')) : 'Scheduled' }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 flex-wrap shrink-0">
                        @foreach($post->target_platforms ?? [] as $p)
                            <x-ui.platform-badge :platform="$p" />
                        @endforeach
                    </div>
                </a>
                @empty
                <p class="text-[13px] text-[#52525B] text-center py-6">No scheduled broadcasts in queue.</p>
                @endforelse
            </div>
        </div>

        <div class="hub-card p-4 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-[18px] font-semibold text-[#111114]">Creator activity</h3>
                    <p class="text-[13px] text-[#52525B]">Content pipeline output by creator</p>
                </div>
                <a href="{{ route('team.creators') }}" class="text-[13px] font-semibold text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B]">Creators</a>
            </div>

            <div class="space-y-2.5">
                @foreach($creatorsActivity as $creator)
                <div class="p-3 rounded-[10px] border border-[#E4E4E7] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $creator->avatar_url }}" alt="" class="w-9 h-9 rounded-full object-cover shrink-0 border border-[#E4E4E7]">
                        <div class="min-w-0">
                            <span class="text-[14px] font-medium text-[#111114] block truncate">{{ $creator->name }}</span>
                            <span class="text-[12px] text-[#52525B] block truncate">{{ $creator->role_title }}</span>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-[13px] font-semibold text-[#111114] block tabular-nums">{{ $creator->total_posts }} posts</span>
                        <span class="text-[12px] text-[#15803D] font-medium tabular-nums">{{ $creator->approved_posts }} approved</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
