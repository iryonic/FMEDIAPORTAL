@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications')

@section('content')
@php
    $unreadTotal = auth()->user()->unreadNotifications()->count();
    $pageNotifIds = $notifications->getCollection()->pluck('id')->map(fn ($id) => (string) $id)->values();
@endphp

<div class="max-w-[920px] space-y-6 pb-20 md:pb-8"
     x-data="{
        tab: 'all',
        selectedIds: [],
        pageIds: @js($pageNotifIds),
        matches(isUnread, category) {
            if (this.tab === 'unread') return isUnread;
            if (this.tab === 'all') return true;
            return category === this.tab;
        },
        toggleSelect(id) {
            const key = String(id);
            if (this.selectedIds.includes(key)) this.selectedIds = this.selectedIds.filter(x => x !== key);
            else this.selectedIds.push(key);
        },
        isAllSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        isIndeterminate() {
            return this.selectedIds.length > 0 && !this.isAllSelected();
        },
        toggleSelectAllPage() {
            this.selectedIds = this.isAllSelected() ? [] : [...this.pageIds];
        }
     }">

    <x-ui.page-header title="Notification inbox"
                      description="Updates across approval reviews, publishing jobs, and workspace governance.">
        <x-slot:actions>
            @if($unreadTotal > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST" data-single-submit>
                    @csrf
                    <button type="submit" class="btn-base btn-soft btn-sm">
                        <x-ui.icon name="check-check" class="w-4 h-4" />
                        <span>Mark all read ({{ $unreadTotal }})</span>
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Category Filter Bar -->
    <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C] gap-1 overflow-x-auto no-scrollbar max-w-full">
        @foreach([
            'all' => 'All updates',
            'unread' => 'Unread',
            'approvals' => 'Approvals',
            'publishing' => 'Publishing',
            'system' => 'Team & system',
        ] as $key => $label)
            <button type="button"
                    @click="tab = '{{ $key }}'"
                    class="px-3 py-1.5 rounded-[6px] text-[12.5px] font-medium shrink-0 transition-colors"
                    :class="tab === '{{ $key }}' ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5] hover:text-[#1D1E2C] dark:hover:text-[#F4F5FF]'">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if($notifications->isEmpty())
        <x-ui.empty-state
            icon="bell"
            title="You're all caught up"
            description="No workspace notifications in your inbox yet. Approvals, delivery alerts, and account events appear here." />
    @else
        <div class="hub-card divide-y divide-[#E5E7F0] dark:divide-[#26262C] overflow-hidden">
            <div class="px-4 py-2.5 bg-[#F9F9FE] dark:bg-[#121216] flex items-center justify-between gap-2 text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1B5]">
                <x-ui.checkbox ::checked="isAllSelected()"
                               ::indeterminate.prop="isIndeterminate()"
                               @change="toggleSelectAllPage()"
                               label="Select page ({{ count($pageNotifIds) }})" />
                <span x-show="selectedIds.length > 0" x-cloak class="text-primary dark:text-primary-dark-text tabular-nums" x-text="selectedIds.length + ' selected'"></span>
            </div>
            @foreach($notifications as $notification)
                @php
                    $data = (array) $notification->data;
                    $isUnread = is_null($notification->read_at);
                    $rawType = strtolower((string) ($data['category'] ?? $data['type'] ?? $notification->type ?? 'system'));

                    $category = 'system';
                    $icon = 'bell';
                    $toneClass = 'bg-primary-soft text-primary dark:bg-primary-soft dark:text-primary-dark-text';
                    if (str_contains($rawType, 'approv') || str_contains($rawType, 'review')) {
                        $category = 'approvals';
                        $icon = 'check-circle-2';
                        $toneClass = 'bg-primary-soft text-primary dark:bg-primary-soft dark:text-primary-dark-text';
                    } elseif (str_contains($rawType, 'publish') || str_contains($rawType, 'fail') || str_contains($rawType, 'social')) {
                        $category = 'publishing';
                        $icon = str_contains($rawType, 'fail') ? 'alert-triangle' : 'send';
                        $toneClass = str_contains($rawType, 'fail')
                            ? 'bg-[#FEF3F2] text-[#D92D20] dark:bg-[#2C0B0E] dark:text-[#F87171]'
                            : 'bg-[#ECFDF5] text-[#00865A] dark:bg-[#06281D] dark:text-[#34D399]';
                    }

                    $title = $data['title'] ?? $data['subject'] ?? class_basename($notification->type ?? 'Notification');
                    $message = $data['message'] ?? $data['body'] ?? $data['description'] ?? 'Workspace event recorded.';
                    $actionUrl = $data['action_url'] ?? $data['url'] ?? null;
                @endphp

                <div class="p-4 sm:p-5 flex items-start gap-3.5 transition-colors {{ $isUnread ? 'bg-[#F9F9FE] dark:bg-[#121216]' : 'bg-white dark:bg-[#0B0B0D]' }}"
                     :class="selectedIds.includes('{{ $notification->id }}') ? '!bg-primary-soft/45 dark:!bg-primary-soft' : ''"
                     x-show="matches({{ $isUnread ? 'true' : 'false' }}, '{{ $category }}')">
                    <div class="pt-1.5 shrink-0">
                        <x-ui.checkbox ::checked="selectedIds.includes('{{ $notification->id }}')"
                                       @change="toggleSelect('{{ $notification->id }}')"
                                       aria-label="Select notification" />
                    </div>
                    <span class="w-9 h-9 rounded-[8px] flex items-center justify-center shrink-0 {{ $toneClass }}">
                        <x-ui.icon :name="$icon" class="w-4 h-4" />
                    </span>

                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-primary shrink-0" title="Unread"></span>
                                @endif
                                <h2 class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $title }}</h2>
                            </div>
                            <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] tabular-nums shrink-0">
                                {{ $notification->created_at?->diffForHumans() ?? 'Just now' }}
                            </span>
                        </div>

                        <p class="text-[13px] text-[#5D6078] dark:text-[#A1A1B5] leading-relaxed">
                            {{ $message }}
                        </p>

                        <div class="flex flex-wrap items-center gap-2 pt-1.5">
                            @if($actionUrl)
                                <a href="{{ $actionUrl }}" class="btn-base btn-secondary btn-sm">
                                    <span>View details</span>
                                </a>
                            @endif

                            @if($isUnread)
                                <form action="{{ route('notifications.read', $notification->id) }}" method="POST" data-single-submit>
                                    @csrf
                                    <button type="submit" class="btn-base btn-ghost btn-sm">
                                        <x-ui.icon name="check" class="w-3.5 h-3.5" />
                                        <span>Mark read</span>
                                    </button>
                                </form>
                            @else
                                <span class="text-[12px] text-[#8E92A6]">Read</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($notifications->hasPages())
            <div class="pt-1">{{ $notifications->links() }}</div>
        @endif

        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <form action="{{ route('notifications.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                @csrf
                <template x-for="id in selectedIds" :key="'nb-' + id">
                    <input type="hidden" name="notification_ids[]" :value="id">
                </template>
                <button type="submit" name="action" value="mark_read" class="px-3 py-1.5 rounded-[6px] bg-primary hover:bg-primary-hover text-[var(--color-on-primary)] hover:text-[var(--color-on-primary-hover)] text-[12px] font-medium inline-flex items-center gap-1.5">
                    <x-ui.icon name="check" class="w-3.5 h-3.5" />
                    <span>Mark read</span>
                </button>
                <button type="submit" name="action" value="delete" class="px-3 py-1.5 rounded-[6px] bg-[#D92D20] hover:opacity-90 text-white text-[12px] font-medium inline-flex items-center gap-1.5">
                    <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                    <span>Dismiss</span>
                </button>
            </form>
        </x-ui.bulk-bar>
    @endif
</div>
@endsection
