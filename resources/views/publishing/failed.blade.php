@extends('layouts.app')

@section('title', 'Failed Posts')
@section('page_title', 'Failed Posts')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Failed publishing attempts"
        description="Review failed dispatches, inspect API diagnostics, and trigger manual retries">
        <x-slot:actions>
            <a href="{{ route('publishing.queue') }}" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Back to queue</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($failedJobs->isEmpty())
        <x-ui.empty-state
            icon="shield-check"
            title="No failed jobs"
            description="All scheduled broadcasts processed cleanly without errors." />
    @else
        <div class="space-y-4">
            @foreach($failedJobs as $job)
            <div class="hub-card p-4 sm:p-5 border-[#FECACA] bg-[#FEF2F2]/35 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2.5 flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.platform-badge :platform="$job->platform_slug" />
                        <span class="text-[13px] font-semibold text-[#111114]">{{ $job->socialAccount->account_name ?? 'Channel' }}</span>
                        <span class="text-[12px] text-[#71717A] tabular-nums">&bull; {{ $job->updated_at->copy()->timezone($workspaceTz ?? 'Asia/Kolkata')->format('M d, Y h:i A') }} ({{ $job->updated_at->diffForHumans() }})</span>
                    </div>

                    <h3 class="text-[15px] font-semibold text-[#111114]">{{ $job->content->title ?? 'Untitled post' }}</h3>

                    <p class="text-[13px] text-[#DC2626]">
                        Delivery failed after {{ $job->attempts }}/{{ $job->max_attempts }} attempt(s). Verify channel token validity before retrying.
                    </p>

                    <details class="rounded-[10px] bg-white border border-[#FECACA] p-3 text-[12px]">
                        <summary class="cursor-pointer font-medium text-[#111114] select-none">
                            Technical diagnostics
                        </summary>
                        <pre class="mt-2 font-mono text-[11px] text-[#DC2626] whitespace-pre-wrap break-all">{{ $job->error_message ?: 'Unknown network timeout or unhandled platform response.' }}</pre>
                    </details>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                    @if(auth()->user()->hasRole('Super Admin') && ($job->socialAccount?->isDemoPlaceholder() || str_contains(strtolower((string) $job->error_message), 'oauth') || str_contains(strtolower((string) $job->error_message), 'placeholder')))
                        <a href="{{ route('social.connect', $job->platform_slug) }}" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">
                            <i data-lucide="link-2" class="w-4 h-4"></i>
                            <span>Authorize {{ ucfirst($job->platform_slug) }}</span>
                        </a>
                    @endif

                    <form action="{{ route('publishing.retry', $job) }}" method="POST" data-single-submit>
                        @csrf
                        <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                            <span>Retry</span>
                        </button>
                    </form>

                    <form action="{{ route('publishing.cancel', $job) }}" method="POST"
                          data-confirm="Cancel this failed job and remove it from retry attempts?"
                          data-confirm-title="Dismiss failed job">
                        @csrf
                        <button type="submit" class="btn-base btn-danger-outline btn-mobile-touch w-full sm:w-auto">
                            Dismiss
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>

        @if($failedJobs->hasPages())
        <div>{{ $failedJobs->links() }}</div>
        @endif
    @endif
</div>
@endsection
