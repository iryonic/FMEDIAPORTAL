@extends('layouts.app')

@section('title', 'Activity Audit Logs')
@section('page_title', 'Activity Logs')

@section('content')
@php
    $eventOptions = ['' => 'All system events'];
    foreach ($distinctEvents as $ev) {
        $eventOptions[$ev] = ucwords(str_replace('_', ' ', $ev));
    }

    $groupedLogs = $logs->getCollection()->groupBy(function ($log) {
        if (!$log->created_at) return 'Unknown date';
        if ($log->created_at->isToday()) return 'Today — ' . $log->created_at->format('M j, Y');
        if ($log->created_at->isYesterday()) return 'Yesterday — ' . $log->created_at->format('M j, Y');
        return $log->created_at->format('l, M j, Y');
    });
@endphp

<div class="space-y-6" x-data="{ clearLogsOpen: false, clearScope: 'older_30', streamCat: 'all' }">

    <x-ui.page-header title="Activity audit trail"
                      description="Immutable chronological record of authentication, editorial, social, and system changes.">
        <x-slot:actions>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] text-[12px] font-medium border border-[#A7F3D0] dark:border-[#0E4A35]">
                <x-ui.icon name="lock" class="w-3.5 h-3.5" />
                <span>Immutable stream</span>
            </span>
            @if(auth()->user()->hasRole('Super Admin') && ($totalLogCount ?? 0) > 0)
                <button type="button"
                        @click="clearLogsOpen = true"
                        class="btn-base btn-danger-outline btn-sm">
                    <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                    <span>Clear logs</span>
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if(auth()->user()->hasRole('Super Admin'))
        <x-ui.modal show="clearLogsOpen"
                    title="Clear audit logs"
                    description="Choose a retention cutoff below. Purging logs cannot be undone and is recorded as a governance event."
                    size="md">
            <form action="{{ route('activity.clear') }}" method="POST" class="space-y-4">
                @csrf

                <div class="space-y-2">
                    @foreach([
                        'older_30' => ['title' => 'Older than 30 days', 'desc' => 'Recommended — retains recent audit history while trimming archived records.'],
                        'older_7' => ['title' => 'Older than 7 days', 'desc' => 'Keeps only the past week of workspace events.'],
                        'all' => ['title' => 'Clear all entries (' . number_format($totalLogCount ?? 0) . ')', 'desc' => ($nonPurgeLogCount ?? 0) === 0 ? 'Removes the remaining purge record(s) so the audit trail becomes completely empty.' : 'Wipes the entire historical audit trail. Check below if you also want 0 records left.'],
                    ] as $scopeKey => $scopeMeta)
                        <div class="p-3.5 rounded-[8px] border transition-colors space-y-2.5"
                             :class="clearScope === '{{ $scopeKey }}' ? 'border-primary bg-primary-soft ring-1 ring-primary' : 'border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] hover:border-primary-border'">
                            <x-ui.radio name="scope"
                                        value="{{ $scopeKey }}"
                                        x-model="clearScope"
                                        :label="$scopeMeta['title']"
                                        :description="$scopeMeta['desc']"
                                        wrapper-class="w-full" />
                            @if($scopeKey === 'all' && ($nonPurgeLogCount ?? 0) > 0)
                                <div x-show="clearScope === 'all'" x-cloak class="pl-7 pt-1 border-t border-primary-border/40">
                                    <x-ui.checkbox name="wipe_purge_record" value="1" label="Also remove the purge entry (leave 0 logs)" />
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <button type="button" @click="clearLogsOpen = false" class="btn-base btn-secondary btn-md">Cancel</button>
                    <x-ui.hold-button :submit="true"
                                      variant="danger"
                                      icon="trash-2"
                                      label="Hold to clear logs"
                                      holding-label="Keep holding..."
                                      done-label="Cleared"
                                      :duration="950" />
                </div>
            </form>
        </x-ui.modal>
    @endif

    <x-ui.filter-bar action="{{ route('activity.index') }}"
                     search-placeholder="Search descriptions or IP addresses..."
                     :clear-url="request()->hasAny(['search', 'event', 'user_id']) ? route('activity.index') : null">
        <div class="w-full sm:w-56">
            <x-ui.select name="event"
                         :value="request('event', '')"
                         :options="$eventOptions"
                         placeholder="All system events"
                         :searchable="true"
                         :submit-on-change="true" />
        </div>
        <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C] gap-0.5 shrink-0">
            <button type="button" @click="streamCat = 'all'" class="px-2.5 py-1 rounded-[6px] text-[12px] font-medium" :class="streamCat === 'all' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">All</button>
            <button type="button" @click="streamCat = 'auth'" class="px-2.5 py-1 rounded-[6px] text-[12px] font-medium" :class="streamCat === 'auth' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">Auth</button>
            <button type="button" @click="streamCat = 'publish'" class="px-2.5 py-1 rounded-[6px] text-[12px] font-medium" :class="streamCat === 'publish' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">Publish</button>
            <button type="button" @click="streamCat = 'system'" class="px-2.5 py-1 rounded-[6px] text-[12px] font-medium" :class="streamCat === 'system' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">System</button>
        </div>
    </x-ui.filter-bar>

    @if($logs->isEmpty())
        <x-ui.empty-state
            icon="activity"
            title="No audit events match this filter"
            description="Adjust your event category or search keywords to inspect historical workspace activity." />
    @else
        <div class="space-y-6 max-w-[1040px]">
            @foreach($groupedLogs as $dayLabel => $dayLogs)
                @php
                    $dayGroups = $dayLogs->map(function ($l) {
                        $e = strtolower((string) $l->event);
                        if (str_contains($e, 'user') || str_contains($e, 'login') || str_contains($e, 'password')) return 'auth';
                        if (str_contains($e, 'social') || str_contains($e, 'publish') || str_contains($e, 'content')) return 'publish';
                        return 'system';
                    })->unique()->values()->all();
                @endphp
                <section x-show="streamCat === 'all' || @js($dayGroups).includes(streamCat)" class="space-y-3">
                    <div class="flex items-center gap-3">
                        <span class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">
                            {{ $dayLabel }}
                        </span>
                        <div class="h-px flex-1 bg-[#E5E7F0] dark:bg-[#26262C]"></div>
                        <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] tabular-nums">{{ $dayLogs->count() }} {{ Str::plural('event', $dayLogs->count()) }}</span>
                    </div>

                    <div class="hub-card divide-y divide-[#E5E7F0] dark:divide-[#26262C] overflow-hidden">
                        @foreach($dayLogs as $log)
                            @php
                                $eventStr = strtolower((string) $log->event);
                                $icon = 'activity';
                                $streamGroup = 'system';
                                $badgeClass = 'bg-primary-soft text-primary border-primary-border dark:bg-primary-soft dark:text-primary-dark-text dark:border-primary-border';
                                if (str_contains($eventStr, 'delete') || str_contains($eventStr, 'fail') || str_contains($eventStr, 'reject')) {
                                    $icon = 'alert-octagon';
                                    $badgeClass = 'bg-[#FEF3F2] text-[#D92D20] border-[#FECACA] dark:bg-[#2C0B0E] dark:text-[#F87171] dark:border-[#4F1519]';
                                } elseif (str_contains($eventStr, 'user') || str_contains($eventStr, 'login') || str_contains($eventStr, 'password')) {
                                    $icon = 'shield-check';
                                    $streamGroup = 'auth';
                                    $badgeClass = 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE] dark:bg-[#0C1E3A] dark:text-[#60A5FA] dark:border-[#1E3A68]';
                                } elseif (str_contains($eventStr, 'social') || str_contains($eventStr, 'publish') || str_contains($eventStr, 'content')) {
                                    $icon = 'share-2';
                                    $streamGroup = 'publish';
                                    $badgeClass = 'bg-[#ECFDF5] text-[#00865A] border-[#A7F3D0] dark:bg-[#06281D] dark:text-[#34D399] dark:border-[#0E4A35]';
                                } elseif (str_contains($eventStr, 'setting') || str_contains($eventStr, 'policy') || str_contains($eventStr, 'backup')) {
                                    $icon = 'sliders';
                                    $streamGroup = 'system';
                                    $badgeClass = 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A] dark:bg-[#291E05] dark:text-[#FBBF24] dark:border-[#4A360B]';
                                }

                                $hasMeta = !empty($log->properties) || !empty($log->subject_type) || !empty($log->user_agent);
                            @endphp

                            <div x-show="streamCat === 'all' || streamCat === '{{ $streamGroup }}'"
                                 class="p-4 sm:px-5 transition-colors hover:bg-[#F9F9FE] dark:hover:bg-[#121216]" x-data="{ openMeta: false }">
                                <div class="flex flex-col sm:flex-row sm:items-start gap-3.5">
                                    <span class="w-9 h-9 rounded-[8px] border flex items-center justify-center shrink-0 {{ $badgeClass }}">
                                        <x-ui.icon :name="$icon" class="w-4 h-4" />
                                    </span>

                                    <div class="flex-1 min-w-0 space-y-1.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <x-ui.avatar :user="$log->user" :name="$log->user?->name ?? 'System'" size="xs" rounded="rounded-full" />
                                                <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">
                                                    {{ $log->user?->name ?? 'System Automation' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded-[6px] border text-[11px] font-medium {{ $badgeClass }}">
                                                    {{ ucwords(str_replace('_', ' ', $log->event)) }}
                                                </span>
                                            </div>
                                            <time class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] tabular-nums">
                                                {{ $log->created_at?->format('h:i:s A') ?? '—' }}
                                            </time>
                                        </div>

                                        <p class="text-[13px] text-[#1D1E2C] dark:text-[#E5E7F0] leading-relaxed">
                                            {{ $log->description }}
                                        </p>

                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                                            <div class="flex flex-wrap items-center gap-2 text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5]">
                                                @if($log->ip_address)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[6px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] font-mono">
                                                        <x-ui.icon name="globe" class="w-3 h-3" />
                                                        {{ $log->ip_address }}
                                                    </span>
                                                @endif
                                                @if($log->subject_type)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[6px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C]">
                                                        {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if($hasMeta)
                                                <button type="button"
                                                        @click="openMeta = !openMeta"
                                                        class="text-[12px] font-medium text-primary dark:text-primary-dark-text hover:underline inline-flex items-center gap-1">
                                                    <span x-text="openMeta ? 'Hide details' : 'Inspect metadata'"></span>
                                                    <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 transition-transform" ::class="openMeta ? 'rotate-180' : ''" />
                                                </button>
                                            @endif
                                        </div>

                                        @if($hasMeta)
                                            <div x-show="openMeta" x-cloak class="mt-2 p-3 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] space-y-2 text-[11.5px]">
                                                @if($log->user_agent)
                                                    <div class="text-[#5D6078] dark:text-[#A1A1B5] break-all"><span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">User-Agent:</span> {{ $log->user_agent }}</div>
                                                @endif
                                                @if(!empty($log->properties))
                                                    <pre class="font-mono text-[11px] text-[#1D1E2C] dark:text-[#E5E7F0] overflow-x-auto leading-relaxed">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        @if($logs->hasPages())
            <div class="pt-1 max-w-[1040px]">{{ $logs->links() }}</div>
        @endif
    @endif
</div>
@endsection
