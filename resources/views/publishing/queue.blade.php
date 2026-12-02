@extends('layouts.app')

@section('title', 'Publishing Queue')
@section('page_title', 'Publishing Queue')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Scheduled & queued broadcasts"
        description="Destination-level publishing jobs awaiting automated dispatch across connected accounts">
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

    @if($jobs->isEmpty())
        <x-ui.empty-state
            icon="layers"
            title="Publishing queue is empty"
            description="No scheduled or queued broadcasts are waiting for dispatch."
            :actionHref="route('content.create')"
            actionLabel="Create post" />
    @else
        <!-- Desktop Table -->
        <div class="hidden md:block hub-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] bg-[#F4F4F5] text-[#52525B] text-[12px] font-medium">
                            <th class="py-3 px-4">Post</th>
                            <th class="py-3 px-4">Account</th>
                            <th class="py-3 px-4">Platform</th>
                            <th class="py-3 px-4">Scheduled for</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Attempts</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-[13px]">
                        @foreach($jobs as $job)
                        <tr class="hover:bg-[#FFFBEB] transition-colors">
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-[#111114] block truncate max-w-xs">{{ $job->content->title ?? 'Untitled post' }}</span>
                                <span class="text-[12px] text-[#52525B]">By {{ $job->content->author->name ?? 'Staff' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-[#111114]">
                                {{ $job->socialAccount->account_name ?? 'Official channel' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <x-ui.platform-badge :platform="$job->platform_slug" />
                            </td>
                            <td class="py-3.5 px-4 text-[#A16207] font-medium tabular-nums whitespace-nowrap">
                                @if($job->scheduled_at)
                                    {{ $job->scheduled_at->format('M d, Y') }} &bull; {{ $job->scheduled_at->format('h:i A') }}
                                @else
                                    Immediate
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <x-ui.status-badge :status="$job->status" />
                            </td>
                            <td class="py-3.5 px-4 text-[#52525B] tabular-nums">
                                {{ $job->attempts }}/{{ $job->max_attempts }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if(in_array($job->status, ['scheduled', 'queued']))
                                <form action="{{ route('publishing.cancel', $job) }}" method="POST" class="inline"
                                      data-confirm="Cancel this scheduled broadcast?"
                                      data-confirm-title="Cancel publishing job">
                                    @csrf
                                    <button type="submit" class="btn-base btn-danger-outline btn-sm">
                                        Cancel
                                    </button>
                                </form>
                                @else
                                    <span class="text-[#71717A]">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($jobs->hasPages())
            <div class="p-4 border-t border-[#E4E4E7] bg-[#F4F4F5]">{{ $jobs->links() }}</div>
            @endif
        </div>

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3">
            @foreach($jobs as $job)
            <div class="hub-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-[14px] font-semibold text-[#111114] line-clamp-1">{{ $job->content->title ?? 'Untitled post' }}</h3>
                        <p class="text-[12px] text-[#52525B] mt-0.5">{{ $job->socialAccount->account_name ?? 'Official channel' }}</p>
                    </div>
                    <x-ui.status-badge :status="$job->status" />
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-[12px] text-[#52525B]">
                    <x-ui.platform-badge :platform="$job->platform_slug" />
                    <span class="tabular-nums font-medium text-[#A16207]">
                        {{ $job->scheduled_at ? $job->scheduled_at->format('M d, h:i A') : 'Immediate' }}
                    </span>
                </div>

                <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2 text-[12px] text-[#52525B]">
                    <span class="tabular-nums">Attempts: {{ $job->attempts }}/{{ $job->max_attempts }}</span>
                    @if(in_array($job->status, ['scheduled', 'queued']))
                    <form action="{{ route('publishing.cancel', $job) }}" method="POST"
                          data-confirm="Cancel this scheduled broadcast?"
                          data-confirm-title="Cancel publishing job">
                        @csrf
                        <button type="submit" class="btn-base btn-danger-outline btn-sm">Cancel job</button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach

            @if($jobs->hasPages())
            <div>{{ $jobs->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
