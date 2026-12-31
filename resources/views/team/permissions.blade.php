@extends('layouts.app')

@section('title', 'Permission Sets')
@section('page_title', 'Permission Sets')

@section('content')
@php
    $studioBoot = [
        'users' => $usersPayload,
        'presets' => $rolePresets,
        'allPermKeys' => \App\Support\AccessControl::allPermissionKeys(),
        'allNavKeys' => \App\Support\AccessControl::allNavKeys(),
        'selectedUserId' => $selectedUserId,
    ];
@endphp

<script>window.__fmPermSetsBoot = @json($studioBoot, JSON_HEX_TAG | JSON_HEX_AMP);</script>

<div class="space-y-6 pb-24" x-data="permissionSetsStudio(window.__fmPermSetsBoot)">
    <x-ui.page-header title="Permission sets"
                      description="Assign precise functional capabilities and sidebar menu visibility per user, or quick-fill with role presets.">
        <x-slot:actions>
            <a href="{{ route('team.index') }}" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="arrow-left" class="w-4 h-4" />
                <span>Team Directory</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <!-- Left Pane: Searchable User Roster -->
        <aside class="xl:col-span-4 xl:sticky xl:top-20 hub-card overflow-hidden flex flex-col">
            <div class="p-4 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[14px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Select team member</h2>
                    <span class="px-2 py-0.5 rounded-[5px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] text-[11px] font-semibold tabular-nums text-[#5D6078] dark:text-[#9A9FB5]" x-text="filteredUsers.length + ' users'"></span>
                </div>

                <div class="relative">
                    <x-ui.icon name="search" class="w-3.5 h-3.5 text-[#8E92A6] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text"
                           x-model="userSearch"
                           placeholder="Search name, email, or role..."
                           aria-label="Search users"
                           class="form-input !min-h-[36px] !h-9 !pl-8 !pr-7 !text-[12.5px]">
                    <button type="button" x-show="userSearch.length > 0" x-cloak @click="userSearch = ''" aria-label="Clear user search" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#8E92A6] hover:text-[#141522] dark:hover:text-white cursor-pointer">
                        <x-ui.icon name="x" class="w-3.5 h-3.5" />
                    </button>
                </div>

                <div class="flex flex-wrap gap-1">
                    @foreach(['all' => 'All', 'Super Admin' => 'Super', 'Admin' => 'Admin', 'Creator' => 'Creator', 'custom' => 'Custom'] as $rk => $rl)
                        <button type="button"
                                @click="roleFilter = '{{ $rk }}'"
                                class="h-7 px-2.5 rounded-[6px] text-[11.5px] font-medium transition-colors border cursor-pointer"
                                :class="roleFilter === '{{ $rk }}' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text border-primary-border font-semibold' : 'bg-white dark:bg-[#0D0E12] text-[#5D6078] dark:text-[#9A9FB5] border-[#E5E7F0] dark:border-[#222430]'">
                            {{ $rl }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="divide-y divide-[#E5E7F0] dark:divide-[#222430] max-h-[60vh] overflow-y-auto thin-scrollbar">
                <template x-for="u in filteredUsers" :key="'ps-user-' + u.id">
                    <button type="button"
                            @click="selectUser(u)"
                            class="w-full px-4 py-3 flex items-center justify-between gap-3 text-left transition-colors cursor-pointer"
                            :class="selectedId === u.id ? 'bg-primary-soft/75 dark:bg-primary/15' : 'hover:bg-[#F7F8FC] dark:hover:bg-[#14151D]'">
                        <div class="flex items-center gap-3 min-w-0">
                            <template x-if="u.avatar_url">
                                <img :src="u.avatar_url" :alt="u.name" class="w-9 h-9 rounded-[9px] object-cover border border-[#E5E7F0] dark:border-[#26262C] shrink-0">
                            </template>
                            <template x-if="!u.avatar_url">
                                <span class="w-9 h-9 rounded-[9px] font-semibold text-[12px] inline-flex items-center justify-center shrink-0 border"
                                      :class="selectedId === u.id ? 'bg-primary text-[var(--color-on-primary)] border-primary' : 'bg-primary-soft text-primary-ink dark:text-primary-dark-text border-primary-border/60'"
                                      x-text="u.initials"></span>
                            </template>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[13px] font-semibold text-[#141522] dark:text-[#F4F5FA] truncate" x-text="u.name"></span>
                                    <span x-show="u.has_overrides" x-cloak class="px-1.5 py-0.5 rounded-[4px] bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-[#FBBF24] text-[9.5px] font-semibold leading-none shrink-0">Custom</span>
                                </div>
                                <span class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5] block truncate" x-text="u.role + ' · ' + u.email"></span>
                            </div>
                        </div>
                        <span class="text-[11px] font-mono tabular-nums text-[#686B84] dark:text-[#8E93AA] shrink-0" x-text="userPermCount(u) + '/{{ $totalPerms }}'"></span>
                    </button>
                </template>
                <div x-show="filteredUsers.length === 0" x-cloak class="p-6 text-center text-[12.5px] text-[#5D6078] dark:text-[#9A9FB5]">
                    No matching team members found.
                </div>
            </div>
        </aside>

        <!-- Right Pane: Permission & Nav Toggle Studio -->
        <div class="xl:col-span-8 space-y-5 min-w-0">
            <template x-if="currentUser">
                <div class="space-y-5">
                    <!-- Selected User Header & Quick-Fill Presets -->
                    <section class="hub-card p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E5E7F0] dark:border-[#222430]">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <template x-if="currentUser.avatar_url">
                                    <img :src="currentUser.avatar_url" :alt="currentUser.name" class="w-12 h-12 rounded-[12px] object-cover border border-primary-border shrink-0">
                                </template>
                                <template x-if="!currentUser.avatar_url">
                                    <span class="w-12 h-12 rounded-[12px] bg-primary text-[var(--color-on-primary)] font-semibold text-[15px] inline-flex items-center justify-center shrink-0" x-text="currentUser.initials"></span>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-[17px] font-semibold text-[#141522] dark:text-[#F4F5FA] truncate" x-text="currentUser.name"></h2>
                                        <span class="px-2 py-0.5 rounded-[5px] bg-primary-soft text-primary-ink dark:text-primary-dark-text border border-primary-border text-[11px] font-semibold" x-text="currentUser.role"></span>
                                        <span x-show="currentUser.has_overrides" x-cloak class="px-2 py-0.5 rounded-[5px] bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-[#FBBF24] text-[11px] font-semibold">Custom override</span>
                                        <span x-show="!currentUser.has_overrides && !isLocked" x-cloak class="px-2 py-0.5 rounded-[5px] bg-[#F4F5FA] dark:bg-[#181922] text-[#5D6078] dark:text-[#9A9FB5] text-[11px] font-medium">Inheriting role default</span>
                                    </div>
                                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#9A9FB5] truncate mt-0.5" x-text="currentUser.email + ' · ' + enabledPermCount + '/{{ $totalPerms }} permissions · ' + enabledNavCount + '/{{ $totalNav }} menus'"></p>
                                </div>
                            </div>

                            <button type="button"
                                    x-show="currentUser.has_overrides && !isLocked"
                                    x-cloak
                                    @click="resetToRole()"
                                    :disabled="resetting"
                                    class="btn-base btn-secondary btn-sm shrink-0">
                                <x-ui.icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                <span x-text="resetting ? 'Resetting...' : 'Reset to role default'"></span>
                            </button>
                        </div>

                        <!-- Super Admin Governance Lock Notice -->
                        <div x-show="isLocked" x-cloak class="p-3.5 rounded-[10px] bg-primary-soft border border-primary-border text-[12.5px] text-[#141522] dark:text-[#F4F5FA] flex items-center gap-2.5">
                            <x-ui.icon name="shield-check" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text shrink-0" />
                            <span>Super Admin accounts always retain full workspace permissions and menu access to prevent lockouts. Change the member's role in Team Directory to customize access.</span>
                        </div>

                        <!-- Quick-Fill Role Default Presets -->
                        <div x-show="!isLocked" class="space-y-2.5">
                            <span class="text-[12px] font-semibold text-[#4C4F67] dark:text-[#B0B4C8] block">Quick-fill role preset</span>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                @foreach($rolePresets as $pKey => $pMeta)
                                    <button type="button"
                                            @click="applyPreset('{{ $pKey }}')"
                                            class="p-3 rounded-[10px] border border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] hover:border-primary hover:bg-primary-soft/50 text-left transition-colors cursor-pointer group">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[13px] font-semibold text-[#141522] dark:text-[#F4F5FA] group-hover:text-primary-ink dark:group-hover:text-primary-dark-text">{{ $pMeta['label'] }}</span>
                                            <span class="text-[10.5px] font-mono tabular-nums text-[#686B84] dark:text-[#8E93AA]">{{ count($pMeta['permissions']) }}p · {{ count($pMeta['nav']) }}m</span>
                                        </div>
                                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5] block mt-0.5">{{ $pMeta['summary'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Tab Switcher & Search -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                            <div class="inline-flex p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5 self-start" role="tablist">
                                <button type="button" @click="activeTab = 'both'" class="h-8 px-3 rounded-[6px] text-[12px] font-medium cursor-pointer transition-colors" :class="activeTab === 'both' ? 'bg-white dark:bg-[#0D0E12] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">All</button>
                                <button type="button" @click="activeTab = 'permissions'" class="h-8 px-3 rounded-[6px] text-[12px] font-medium cursor-pointer transition-colors" :class="activeTab === 'permissions' ? 'bg-white dark:bg-[#0D0E12] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Permissions ({{ $totalPerms }})</button>
                                <button type="button" @click="activeTab = 'nav'" class="h-8 px-3 rounded-[6px] text-[12px] font-medium cursor-pointer transition-colors" :class="activeTab === 'nav' ? 'bg-white dark:bg-[#0D0E12] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Navigation ({{ $totalNav }})</button>
                            </div>

                            <div class="relative w-full sm:w-56">
                                <x-ui.icon name="search" class="w-3.5 h-3.5 text-[#8E92A6] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                                <input type="text" x-model="permSearch" placeholder="Filter toggles..." aria-label="Filter permissions or menus" class="form-input !min-h-[36px] !h-9 !pl-8 !pr-7 !text-[12.5px]">
                                <button type="button" x-show="permSearch.length > 0" x-cloak @click="permSearch = ''" aria-label="Clear filter" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#8E92A6] hover:text-[#141522] dark:hover:text-white cursor-pointer">
                                    <x-ui.icon name="x" class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- Functional Permissions Section -->
                    <div x-show="activeTab === 'both' || activeTab === 'permissions'" class="space-y-4">
                        <div class="flex items-center justify-between px-1">
                            <h3 class="text-[14.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Functional permissions</h3>
                            <span class="text-[12px] font-mono tabular-nums text-[#5D6078] dark:text-[#9A9FB5]" x-text="enabledPermCount + ' of {{ $totalPerms }} enabled'"></span>
                        </div>

                        @foreach($permissionGroups as $group)
                            @php $groupKeys = collect($group['items'])->pluck('key')->values()->all(); @endphp
                            <section class="hub-card overflow-hidden">
                                <header class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h4 class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">{{ $group['label'] }}</h4>
                                        <p class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5]">{{ $group['description'] }}</p>
                                    </div>
                                    <div x-show="!isLocked" class="flex items-center gap-1.5 text-[11.5px]">
                                        <button type="button" @click="setGroupPerms({{ json_encode($groupKeys) }}, true)" class="px-2 py-1 rounded-[6px] border border-[#E5E7F0] dark:border-[#222430] bg-white dark:bg-[#0D0E12] text-primary-ink dark:text-primary-dark-text hover:border-primary font-medium cursor-pointer">All on</button>
                                        <button type="button" @click="setGroupPerms({{ json_encode($groupKeys) }}, false)" class="px-2 py-1 rounded-[6px] border border-[#E5E7F0] dark:border-[#222430] bg-white dark:bg-[#0D0E12] text-[#5D6078] dark:text-[#9A9FB5] hover:border-[#D92D20]/40 hover:text-[#D92D20] font-medium cursor-pointer">All off</button>
                                    </div>
                                </header>
                                <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3" :class="isLocked ? 'pointer-events-none opacity-80' : ''">
                                    @foreach($group['items'] as $perm)
                                        <div x-show="matchesSearch({{ json_encode($group['label'] . ' ' . $perm['label'] . ' ' . $perm['description'] . ' ' . $perm['key']) }})">
                                            <x-ui.toggle :name="'perm_' . $perm['key']"
                                                         :label="$perm['label']"
                                                         :description="$perm['description']"
                                                         ::checked="Boolean(draftPerms['{{ $perm['key'] }}'])"
                                                         ::disabled="isLocked"
                                                         @change="setPerm('{{ $perm['key'] }}', $event.target.checked)" />
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>

                    <!-- Navigation Menu Visibility Section -->
                    <div x-show="activeTab === 'both' || activeTab === 'nav'" class="space-y-4">
                        <div class="flex items-center justify-between px-1">
                            <h3 class="text-[14.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Navigation menu visibility</h3>
                            <span class="text-[12px] font-mono tabular-nums text-[#5D6078] dark:text-[#9A9FB5]" x-text="enabledNavCount + ' of {{ $totalNav }} visible'"></span>
                        </div>

                        @foreach($navGroups as $nGroup)
                            @php $nKeys = collect($nGroup['items'])->pluck('key')->values()->all(); @endphp
                            <section class="hub-card overflow-hidden">
                                <header class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#222430] bg-[#F7F8FC] dark:bg-[#11131B] flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h4 class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">{{ $nGroup['label'] }}</h4>
                                        <p class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5]">{{ $nGroup['description'] }}</p>
                                    </div>
                                    <div x-show="!isLocked" class="flex items-center gap-1.5 text-[11.5px]">
                                        <button type="button" @click="setGroupNav({{ json_encode($nKeys) }}, true)" class="px-2 py-1 rounded-[6px] border border-[#E5E7F0] dark:border-[#222430] bg-white dark:bg-[#0D0E12] text-primary-ink dark:text-primary-dark-text hover:border-primary font-medium cursor-pointer">Show all</button>
                                        <button type="button" @click="setGroupNav({{ json_encode($nKeys) }}, false)" class="px-2 py-1 rounded-[6px] border border-[#E5E7F0] dark:border-[#222430] bg-white dark:bg-[#0D0E12] text-[#5D6078] dark:text-[#9A9FB5] hover:border-[#D92D20]/40 hover:text-[#D92D20] font-medium cursor-pointer">Hide all</button>
                                    </div>
                                </header>
                                <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3" :class="isLocked ? 'pointer-events-none opacity-80' : ''">
                                    @foreach($nGroup['items'] as $nItem)
                                        <div x-show="matchesSearch({{ json_encode($nGroup['label'] . ' ' . $nItem['label'] . ' ' . $nItem['description'] . ' ' . $nItem['key']) }})">
                                            <x-ui.toggle :name="'nav_' . $nItem['key']"
                                                         :label="$nItem['label']"
                                                         :description="$nItem['description']"
                                                         ::checked="Boolean(draftNav['{{ $nItem['key'] }}'])"
                                                         ::disabled="isLocked"
                                                         @change="setNav('{{ $nItem['key'] }}', $event.target.checked)" />
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endforeach
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Sticky Bottom Action Bar -->
    <div x-show="currentUser && !isLocked"
         x-cloak
         class="sticky bottom-3 z-20 p-3.5 rounded-[12px] bg-white/95 dark:bg-[#0D0E12]/95 backdrop-blur-md border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
         :class="dirty ? 'border-primary ring-1 ring-primary/25' : 'border-[#E5E7F0] dark:border-[#222430]'"
         style="box-shadow: var(--shadow-dropdown);">
        <div class="flex flex-wrap items-center gap-2.5 text-[12.5px]">
            <span class="font-semibold text-[#141522] dark:text-[#F4F5FA]" x-text="currentUser ? currentUser.name : ''"></span>
            <span class="text-[#5D6078] dark:text-[#9A9FB5] tabular-nums" x-text="enabledPermCount + ' permissions · ' + enabledNavCount + ' menu links'"></span>
            <span x-show="dirty" x-cloak class="px-2 py-0.5 rounded-full bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-[#FBBF24] text-[11px] font-semibold">Unsaved changes</span>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button type="button" x-show="dirty" x-cloak @click="discard()" class="btn-base btn-secondary btn-sm">Discard</button>
            <button type="button"
                    @click="save()"
                    :disabled="saving"
                    class="btn-base btn-primary btn-sm ui-morph-btn min-w-[140px]"
                    :class="saveState === 'saving' ? 'is-morphing' : (saveState === 'done' ? 'is-done' : (saveState === 'error' ? 'is-error' : ''))"
                    data-morph-indeterminate="1">
                <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                <span class="relative z-10 inline-flex items-center justify-center gap-1.5">
                    <span class="ui-morph-idle-icon inline-flex items-center justify-center shrink-0">
                        <x-ui.icon name="save" class="w-4 h-4 shrink-0" />
                    </span>
                    <span class="ui-morph-done-icon items-center justify-center shrink-0" aria-hidden="true">
                        <x-ui.icon name="check" class="w-4 h-4 shrink-0" />
                    </span>
                    <span class="ui-morph-text" x-text="saveState === 'saving' ? 'Saving...' : (saveState === 'done' ? 'Saved' : 'Save permissions')"></span>
                </span>
            </button>
        </div>
    </div>
</div>
@endsection
