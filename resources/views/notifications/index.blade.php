@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications')

@section('content')
<div class="space-y-6 max-w-4xl">
    <x-ui.page-header
        title="Notifications & alerts"
        description="Updates on editorial submissions, review feedback, and publishing jobs">
        <x-slot:actions>
            <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                @csrf
                <button type="submit" class="btn-base btn-secondary btn-sm btn-mobile-touch w-full sm:w-auto">
                    <i data-lucide="check-check" class="w-4 h-4"></i>
                    <span>Mark all as read</span>
                </button>
            </form>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-3">
        @forelse($notifications as $n)
        <div class="hub-card p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3 transition-colors {{ $n->read_at ? 'bg-white' : 'bg-[#FFFBEB] border-[#FDE047]' }}">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-9 h-9 rounded-[10px] shrink-0 flex items-center justify-center mt-0.5 {{ $n->read_at ? 'bg-[#ECECEE] text-[#52525B]' : 'bg-[#111114] text-[#FFD426]' }}">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                </div>
                <div class="min-w-0">
                    <span class="font-semibold text-[14px] text-[#111114] block">{{ $n->data['title'] ?? 'Notification' }}</span>
                    <p class="text-[13px] text-[#52525B] mt-0.5">{{ $n->data['message'] ?? 'Notification received.' }}</p>
                    <span class="text-[12px] text-[#71717A] block mt-1 tabular-nums">{{ $n->created_at->diffForHumans() }}</span>
                </div>
            </div>

            @if(!$n->read_at)
            <form action="{{ route('notifications.read', $n->id) }}" method="POST" class="shrink-0 self-end sm:self-center">
                @csrf
                <button type="submit" class="btn-base btn-secondary btn-sm">
                    Mark read
                </button>
            </form>
            @endif
        </div>
        @empty
        <x-ui.empty-state
            icon="bell-off"
            title="All caught up"
            description="No unread notifications at this time." />
        @endforelse
    </div>

    @if($notifications->hasPages())
    <div>{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
