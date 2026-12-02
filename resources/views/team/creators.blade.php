@extends('layouts.app')

@section('title', 'Creators')
@section('page_title', 'Creators')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Content creators roster"
        description="Contributors who draft posts and prepare media assets for editorial review">
        <x-slot:actions>
            <a href="{{ route('team.index') }}" class="btn-base btn-secondary btn-sm btn-mobile-touch">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>All team members</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        @foreach($creators as $creator)
        <div class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3.5">
                    <span class="text-[12px] font-medium text-[#71717A]">Creator</span>
                    <x-ui.status-badge :status="$creator->status" />
                </div>

                <div class="flex items-center gap-3 mb-4">
                    <img src="{{ $creator->avatar_url }}" alt="" class="w-12 h-12 rounded-full object-cover border border-[#E4E4E7] shrink-0">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-[15px] text-[#111114] truncate">{{ $creator->name }}</h3>
                        <span class="text-[13px] text-[#52525B] block truncate">{{ $creator->role_title }}</span>
                        <span class="text-[12px] text-[#71717A] block truncate">{{ $creator->email }}</span>
                    </div>
                </div>

                <div class="p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] grid grid-cols-3 gap-2 text-center">
                    <div>
                        <span class="font-semibold text-[15px] text-[#111114] block tabular-nums">{{ $creator->total_posts }}</span>
                        <span class="text-[11px] text-[#52525B]">Created</span>
                    </div>
                    <div>
                        <span class="font-semibold text-[15px] text-[#A16207] block tabular-nums">{{ $creator->pending_posts }}</span>
                        <span class="text-[11px] text-[#52525B]">In review</span>
                    </div>
                    <div>
                        <span class="font-semibold text-[15px] text-[#15803D] block tabular-nums">{{ $creator->approved_posts }}</span>
                        <span class="text-[11px] text-[#52525B]">Approved</span>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                <span class="text-[12px] text-[#52525B] tabular-nums">Active {{ $creator->last_login_at ? $creator->last_login_at->diffForHumans() : 'Never' }}</span>
                <form action="{{ route('team.toggle-status', $creator) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-base btn-secondary btn-sm">
                        {{ $creator->status === 'active' ? 'Deactivate' : 'Activate' }}
                    </button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
