@extends('layouts.app')

@section('title', 'Approvals Queue')
@section('page_title', 'Editorial Approvals')

@section('content')
@php
    $isSuperAdmin = auth()->user()->hasRole('Super Admin');
    $autoApproveEnabled = $autoApproveEnabled ?? \App\Models\SystemSetting::isAutoApproveEnabled();
    $submissionIds = $submissions->pluck('id')->values()->all();
@endphp
<div x-data="{
        selectedIds: [],
        allIds: @js($submissionIds),
        toggleAll(checked) {
            this.selectedIds = checked ? [...this.allIds] : [];
        },
        toggleId(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
        }
     }"
     class="space-y-6">

    <x-ui.page-header
        title="Pending submissions"
        description="Approve posts individually, batch-publish pending queues, or enable Auto-Approve so Creators publish directly">
        <x-slot:actions>
            <span class="text-[13px] font-medium text-[#52525B] tabular-nums">{{ $submissions->total() }} awaiting review</span>
            @if($submissions->total() > 0)
            <form action="{{ route('approvals.bulk-approve') }}" method="POST"
                  data-confirm="Approve and publish all {{ $submissions->total() }} pending post(s) now?"
                  data-confirm-title="Bulk approve all pending">
                @csrf
                <input type="hidden" name="approve_all" value="1">
                @if(request('creator_id'))<input type="hidden" name="creator_id" value="{{ request('creator_id') }}">@endif
                @if(request('campaign_id'))<input type="hidden" name="campaign_id" value="{{ request('campaign_id') }}">@endif
                <button type="submit" class="btn-base btn-primary btn-mobile-touch">
                    <i data-lucide="check-check" class="w-4 h-4"></i>
                    <span>Approve &amp; publish all ({{ $submissions->total() }})</span>
                </button>
            </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Super Admin Auto-Approve Publishing Policy Control -->
    <div class="hub-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 {{ $autoApproveEnabled ? 'border-[#86EFAC] bg-[#F0FDF4]' : 'border-[#FDE68A] bg-[#FFFBEB]' }}">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-[10px] flex items-center justify-center shrink-0 {{ $autoApproveEnabled ? 'bg-[#15803D] text-white' : 'bg-[#111114] text-[#FFD426]' }}">
                <i data-lucide="{{ $autoApproveEnabled ? 'zap' : 'shield-check' }}" class="w-5 h-5"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-[15px] font-semibold text-[#111114]">
                        Auto-approve publishing: {{ $autoApproveEnabled ? 'Enabled' : 'Manual review required' }}
                    </h2>
                    <span class="px-2 py-0.5 rounded-[6px] text-[11px] font-semibold {{ $autoApproveEnabled ? 'bg-[#DCFCE7] text-[#15803D]' : 'bg-[#FEF9C3] text-[#854D0E]' }}">
                        {{ $autoApproveEnabled ? 'No per-post approval needed' : 'Super Admin / Admin gate active' }}
                    </span>
                </div>
                <p class="text-[12.5px] text-[#52525B] mt-0.5">
                    @if($autoApproveEnabled)
                        Creators can publish and schedule social posts and blogs immediately without waiting in this queue.
                    @else
                        Enable Auto-Approve so Creator submissions automatically approve and dispatch without one-by-one manual review.
                    @endif
                </p>
            </div>
        </div>

        @if($isSuperAdmin)
        <form action="{{ route('approvals.toggle-auto-approve') }}" method="POST" class="flex flex-wrap items-center gap-3 shrink-0" data-single-submit>
            @csrf
            <input type="hidden" name="auto_approve_creator_content" value="{{ $autoApproveEnabled ? '0' : '1' }}">

            @if(!$autoApproveEnabled && $submissions->total() > 0)
            <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#111114] cursor-pointer">
                <input type="checkbox" name="approve_pending" value="1" checked class="w-4 h-4 accent-[#111114]">
                <span>Also approve all {{ $submissions->total() }} pending now</span>
            </label>
            @endif

            <button type="submit" class="btn-base {{ $autoApproveEnabled ? 'btn-secondary' : 'btn-dark' }} btn-sm btn-mobile-touch">
                <i data-lucide="{{ $autoApproveEnabled ? 'pause-circle' : 'zap' }}" class="w-4 h-4"></i>
                <span>{{ $autoApproveEnabled ? 'Disable auto-approve' : 'Enable auto-approve' }}</span>
            </button>
        </form>
        @else
        <span class="text-[12px] font-medium text-[#52525B] shrink-0">Managed by Super Admin</span>
        @endif
    </div>

    <!-- Filter & Multi-Select Bar -->
    <div class="hub-card p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form action="{{ route('approvals.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 flex-1">
            <select name="creator_id" onchange="this.form.submit()" aria-label="Filter by creator" class="form-input !min-h-[38px] w-full sm:w-auto">
                <option value="">All creators</option>
                @foreach($creators ?? [] as $cr)
                    <option value="{{ $cr->id }}" {{ (string) request('creator_id') === (string) $cr->id ? 'selected' : '' }}>{{ $cr->name }}</option>
                @endforeach
            </select>

            <select name="campaign_id" onchange="this.form.submit()" aria-label="Filter by campaign" class="form-input !min-h-[38px] w-full sm:w-auto">
                <option value="">All campaigns</option>
                @foreach($campaigns as $camp)
                    <option value="{{ $camp->id }}" {{ (string) request('campaign_id') === (string) $camp->id ? 'selected' : '' }}>{{ $camp->name }}</option>
                @endforeach
            </select>

            @if(request()->hasAny(['creator_id', 'campaign_id']))
                <a href="{{ route('approvals.index') }}" class="btn-base btn-ghost btn-sm">Reset filters</a>
            @endif
        </form>

        @if($submissions->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#111114] cursor-pointer px-2.5 py-1.5 rounded-[8px] border border-[#E4E4E7] bg-[#F4F4F5]">
                <input type="checkbox" :checked="allIds.length > 0 && selectedIds.length === allIds.length" @change="toggleAll($event.target.checked)" class="w-4 h-4 accent-[#111114]">
                <span>Select all on page</span>
            </label>

            <form action="{{ route('approvals.bulk-approve') }}" method="POST" x-show="selectedIds.length > 0" x-cloak>
                @csrf
                <template x-for="id in selectedIds" :key="id">
                    <input type="hidden" name="content_ids[]" :value="id">
                </template>
                <button type="submit" class="btn-base btn-primary btn-sm">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Approve selected (<span x-text="selectedIds.length"></span>)</span>
                </button>
            </form>
        </div>
        @endif
    </div>

    @if($submissions->isEmpty())
        <x-ui.empty-state
            icon="check-circle-2"
            title="All clear"
            description="There are no pending submissions waiting for editorial review right now." />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach($submissions as $item)
            <div class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-4 transition-colors"
                 :class="selectedIds.includes({{ $item->id }}) ? 'border-[#111114] ring-1 ring-[#111114]' : ''">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <input type="checkbox"
                                   :checked="selectedIds.includes({{ $item->id }})"
                                   @change="toggleId({{ $item->id }})"
                                   aria-label="Select {{ $item->title }}"
                                   class="w-4 h-4 accent-[#111114] rounded">
                            <x-ui.status-badge :status="$item->status" />
                        </div>
                        <span class="text-[12px] text-[#71717A] tabular-nums">{{ $item->created_at->diffForHumans() }}</span>
                    </div>

                    @if($item->media->first())
                    <x-ui.media-thumb :media="$item->media->first()" class="aspect-video rounded-[10px] mb-3 border border-[#E4E4E7] bg-[#F4F4F5]" />
                    @endif

                    <h3 class="text-[15px] font-semibold text-[#111114] line-clamp-1">{{ $item->title }}</h3>
                    <p class="text-[13px] text-[#52525B] line-clamp-2 mt-1">{{ $item->default_caption }}</p>

                    <div class="flex items-center gap-1.5 mt-3 flex-wrap">
                        @foreach($item->target_platforms ?? [] as $p)
                            <x-ui.platform-badge :platform="$p" />
                        @endforeach
                    </div>
                </div>

                <div class="pt-3.5 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <img src="{{ $item->author?->avatar_url }}" alt="" class="w-7 h-7 rounded-full object-cover shrink-0 border border-[#E4E4E7]">
                        <span class="text-[13px] font-medium text-[#111114] truncate">{{ $item->author?->name ?? 'Former Staff' }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <form action="{{ route('approvals.approve', $item) }}" method="POST" data-single-submit>
                            @csrf
                            <input type="hidden" name="schedule_type" value="{{ $item->scheduled_at && $item->scheduled_at->isFuture() ? 'scheduled' : 'now' }}">
                            @if($item->scheduled_at && $item->scheduled_at->isFuture())
                                <input type="hidden" name="scheduled_at" value="{{ $item->scheduled_at->toDateTimeString() }}">
                            @endif
                            <button type="submit" class="btn-base btn-secondary btn-sm">
                                Approve
                            </button>
                        </form>
                        <a href="{{ route('approvals.show', $item) }}" class="btn-base btn-primary btn-sm">
                            Review
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($submissions->hasPages())
        <div>{{ $submissions->links() }}</div>
        @endif
    @endif
</div>
@endsection
