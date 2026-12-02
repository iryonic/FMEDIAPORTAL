@extends('layouts.app')

@section('title', 'Published Posts')
@section('page_title', 'Published Posts')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Published history"
        description="Archive of live broadcasts across official company channels with performance metrics">
        <x-slot:actions>
            <a href="{{ route('publishing.queue') }}" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Active queue</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($publishedJobs->isEmpty())
        <x-ui.empty-state
            icon="send"
            title="No published posts yet"
            description="Completed broadcasts will appear here with live post URLs and metrics." />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach($publishedJobs as $job)
            <div class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <div class="flex items-center gap-2 min-w-0">
                            <x-ui.platform-badge :platform="$job->platform_slug" />
                            <span class="text-[13px] font-medium text-[#111114] truncate">&bull; {{ $job->socialAccount->account_name ?? 'Official channel' }}</span>
                        </div>
                        <span class="text-[11px] text-[#71717A] tabular-nums shrink-0">{{ $job->published_at ? $job->published_at->copy()->timezone($workspaceTz ?? 'Asia/Kolkata')->format('M d, Y • h:i A') : 'Recently' }}</span>
                    </div>

                    <h3 class="text-[15px] font-semibold text-[#111114] line-clamp-1">{{ $job->content->title ?? 'Post' }}</h3>
                    <p class="text-[13px] text-[#52525B] line-clamp-2 mt-1">{{ $job->content->default_caption ?? '' }}</p>
                </div>

                @if($job->metrics)
                <div class="p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] grid grid-cols-3 gap-2 text-center">
                    <div>
                        <span class="font-semibold text-[14px] text-[#111114] block tabular-nums">{{ number_format($job->metrics->likes) }}</span>
                        <span class="text-[11px] text-[#52525B]">Likes</span>
                    </div>
                    <div>
                        <span class="font-semibold text-[14px] text-[#111114] block tabular-nums">{{ number_format($job->metrics->comments) }}</span>
                        <span class="text-[11px] text-[#52525B]">Comments</span>
                    </div>
                    <div>
                        <span class="font-semibold text-[14px] text-[#111114] block tabular-nums">{{ number_format($job->metrics->impressions) }}</span>
                        <span class="text-[11px] text-[#52525B]">Impressions</span>
                    </div>
                </div>
                @endif

                <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    <span class="text-[11px] text-[#71717A] font-mono truncate">ID: {{ substr($job->external_post_id ?? 'N/A', 0, 16) }}</span>
                    @if($job->external_post_url)
                    <a href="{{ $job->external_post_url }}" target="_blank" rel="noopener noreferrer"
                       class="btn-base btn-secondary btn-sm shrink-0">
                        <span>View post</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    </a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        @if($publishedJobs->hasPages())
        <div>{{ $publishedJobs->links() }}</div>
        @endif
    @endif
</div>
@endsection
