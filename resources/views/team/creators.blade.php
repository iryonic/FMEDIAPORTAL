@extends('layouts.app')

@section('title', 'Creator Pipeline')
@section('page_title', 'Creator Pipeline')

@section('content')
<div class="space-y-6">

    <x-ui.page-header title="Creator output pipeline"
                      description="Track individual creator submission velocity, approval clearance, and pending queues.">
        <x-slot:actions>
            <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C]">
                <a href="{{ route('team.index') }}"
                   aria-current="false"
                   class="px-3 py-1.5 rounded-[6px] text-[#5D6078] dark:text-[#A1A1B5] hover:text-[#1D1E2C] dark:hover:text-[#F4F5FF] text-[12.5px] font-medium inline-flex items-center">
                    Staff directory
                </a>
                <a href="{{ route('team.creators') }}"
                   aria-current="page"
                   class="px-3 py-1.5 rounded-[6px] bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text text-[12.5px] font-medium inline-flex items-center">
                    Creator pipeline
                </a>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.filter-bar action="{{ route('team.creators') }}"
                     search-placeholder="Search creators by name or email..."
                     :clear-url="request('search') ? route('team.creators') : null" />

    @if($creators->isEmpty())
        <x-ui.empty-state
            icon="sparkles"
            title="No creators found"
            description="No team members with the Creator role matched your filter.">
            <x-slot:action>
                <a href="{{ route('team.index') }}" class="btn-base btn-secondary btn-sm">Open staff directory</a>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($creators as $creator)
                @php
                    $total = max(0, (int) $creator->total_posts);
                    $approved = max(0, (int) $creator->approved_posts);
                    $pending = max(0, (int) $creator->pending_posts);
                    $other = max(0, $total - $approved - $pending);

                    $approvedPct = $total > 0 ? round(($approved / $total) * 100) : 0;
                    $pendingPct = $total > 0 ? round(($pending / $total) * 100) : 0;
                    $otherPct = max(0, 100 - $approvedPct - $pendingPct);

                    $initials = collect(explode(' ', trim($creator->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                        ->join('') ?: 'C';
                    $hasAvatar = $creator->avatar && file_exists(public_path('storage/' . $creator->avatar));
                @endphp

                <article class="hub-card p-5 flex flex-col justify-between gap-4 hover:border-primary-border dark:hover:border-primary-border transition-colors">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-ui.avatar :user="$creator" size="xl" rounded="rounded-[8px]" :live-self="$creator->id === auth()->id()" />
                                <div class="min-w-0">
                                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $creator->name }}</h2>
                                    <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] truncate">{{ $creator->role_title ?: $creator->email }}</p>
                                </div>
                            </div>
                            <x-ui.status-badge :status="$creator->status ?? 'active'" />
                        </div>

                        <!-- Stacked Progress Meter -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-[12px]">
                                <span class="text-[#5D6078] dark:text-[#A1A1B5]">Pipeline ratio</span>
                                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF] tabular-nums">{{ $total > 0 ? "{$approvedPct}% cleared" : 'No submissions yet' }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-primary-soft dark:bg-[#18181F] overflow-hidden flex">
                                @if($total > 0)
                                    @if($approvedPct > 0)
                                        <div class="h-full bg-[#00865A]" style="width: {{ $approvedPct }}%" title="Cleared: {{ $approved }}"></div>
                                    @endif
                                    @if($pendingPct > 0)
                                        <div class="h-full bg-[#F59E0B]" style="width: {{ $pendingPct }}%" title="In review: {{ $pending }}"></div>
                                    @endif
                                    @if($otherPct > 0)
                                        <div class="h-full bg-primary-border" style="width: {{ $otherPct }}%" title="Drafts/other: {{ $other }}"></div>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1 text-[12px] tabular-nums">
                            <div class="text-[#5D6078] dark:text-[#A1A1B5]">
                                <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $total }}</span> total
                            </div>
                            <div class="text-[#5D6078] dark:text-[#A1A1B5]">
                                <span class="font-semibold text-[#00865A] dark:text-[#34D399]">{{ $approved }}</span> cleared
                            </div>
                            <div class="text-[#5D6078] dark:text-[#A1A1B5]">
                                <span class="font-semibold {{ $pending > 0 ? 'text-[#B45309] dark:text-[#FBBF24]' : 'text-[#5D6078] dark:text-[#A1A1B5]' }}">{{ $pending }}</span> pending
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                        <a href="{{ route('content.index', ['search' => $creator->name]) }}"
                           class="btn-base btn-secondary btn-sm flex-1">
                            <span>Content</span>
                        </a>
                        <a href="{{ route('approvals.index', ['creator_id' => $creator->id]) }}"
                           class="btn-base btn-soft btn-sm flex-1">
                            <span>Approvals ({{ $pending }})</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        @if($creators->hasPages())
            <div class="pt-1">{{ $creators->links() }}</div>
        @endif
    @endif
</div>
@endsection
