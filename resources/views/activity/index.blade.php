@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page_title', 'Audit Logs')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Security & activity audit trail"
        description="Chronological audit log of sign-in events, role changes, approvals, and broadcasts" />

    <!-- Filters Toolbar -->
    <form action="{{ route('activity.index') }}" method="GET" class="hub-card p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   aria-label="Search audit logs"
                   class="form-input pl-9"
                   placeholder="Filter by description or IP address">
        </div>

        <select name="event" onchange="this.form.submit()" aria-label="Filter by event type" class="form-input sm:w-auto">
            <option value="">All events</option>
            @foreach($distinctEvents as $ev)
                <option value="{{ $ev }}" {{ request('event') === $ev ? 'selected' : '' }}>{{ $ev }}</option>
            @endforeach
        </select>
    </form>

    @if($logs->isEmpty())
        <x-ui.empty-state
            icon="shield-check"
            title="No activity records found"
            description="Adjust your search filter or clear the event selection." />
    @else
        <!-- Desktop Table -->
        <div class="hidden md:block hub-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] bg-[#F4F4F5] text-[#52525B] text-[12px] font-medium">
                            <th class="py-3 px-4">Timestamp</th>
                            <th class="py-3 px-4">User</th>
                            <th class="py-3 px-4">Event</th>
                            <th class="py-3 px-4">Description</th>
                            <th class="py-3 px-4">IP address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-[13px]">
                        @foreach($logs as $log)
                        <tr class="hover:bg-[#FFFBEB] transition-colors">
                            <td class="py-3.5 px-4 text-[#52525B] font-mono whitespace-nowrap tabular-nums text-[12px]">
                                {{ $log->created_at->format('M d, Y H:i:s') }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($log->user)
                                <div class="flex items-center gap-2">
                                    <img src="{{ $log->user->avatar_url }}" alt="" class="w-6 h-6 rounded-full object-cover">
                                    <span class="font-medium text-[#111114]">{{ $log->user->name }}</span>
                                </div>
                                @else
                                    <span class="text-[#71717A] font-mono">System</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="text-[12px] font-mono text-[#111114]">
                                    {{ $log->event }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#111114] max-w-md">
                                {{ $log->description }}
                            </td>
                            <td class="py-3.5 px-4 text-[#52525B] font-mono text-[12px] tabular-nums">
                                {{ $log->ip_address ?: '127.0.0.1' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
            <div class="p-4 border-t border-[#E4E4E7] bg-[#F4F4F5]">{{ $logs->links() }}</div>
            @endif
        </div>

        <!-- Mobile Stacked Cards (< md) -->
        <div class="md:hidden space-y-3">
            @foreach($logs as $log)
            <div class="hub-card p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-mono font-medium text-[#111114]">{{ $log->event }}</span>
                    <span class="text-[11px] text-[#71717A] font-mono tabular-nums">{{ $log->created_at->format('M d, H:i') }}</span>
                </div>
                <p class="text-[13px] text-[#111114]">{{ $log->description }}</p>
                <div class="pt-2 border-t border-[#E4E4E7] flex items-center justify-between text-[12px] text-[#52525B]">
                    <span>{{ $log->user->name ?? 'System' }}</span>
                    <span class="font-mono text-[11px]">{{ $log->ip_address ?: '127.0.0.1' }}</span>
                </div>
            </div>
            @endforeach

            @if($logs->hasPages())
            <div>{{ $logs->links() }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
