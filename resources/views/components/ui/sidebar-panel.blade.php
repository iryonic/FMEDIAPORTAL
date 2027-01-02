@props([
    'siteName' => config('app.name', 'SocialHub'),
    'roleLabel' => 'Member',
    'navSections' => [],
    'navVisibility' => [],
    'hasAnyNav' => null,
    'connectedChannelCount' => 0,
    'totalChannelCount' => 0,
    'user' => null,
])

@php
    $channelPct = $totalChannelCount > 0
        ? min(100, max(0, (int) round(($connectedChannelCount / $totalChannelCount) * 100)))
        : 0;

    $resolvedNavVis = ! empty($navVisibility)
        ? $navVisibility
        : ($user ? \App\Support\AccessControl::effectiveNav($user) : []);

    $canSeeDashboard = ! empty($resolvedNavVis['dashboard']);
    $canSeeSocialAccounts = ! empty($resolvedNavVis['social.accounts']);
    $canSeeProfile = ! empty($resolvedNavVis['settings.profile']);

    $visibleSections = array_values(array_filter(
        $navSections,
        static fn (array $sec): bool => ! empty($sec['items'])
    ));
    $shouldRenderNav = $hasAnyNav !== null
        ? (bool) $hasAnyNav
        : (! empty($visibleSections) || $canSeeSocialAccounts);

    $sectionIcons = [
        'publishing' => 'layers',
        'channels_team' => 'users',
        'website' => 'globe',
        'admin' => 'sliders',
    ];

    // Prepare flyout payload map for the collapsed desktop rail (single source of truth from AdminNav)
    $flyoutMap = [];
    foreach ($visibleSections as $sec) {
        if (empty($sec['label']) || empty($sec['items'])) {
            continue;
        }
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) ($sec['key'] ?? 'workspace'));
        $flyoutMap[$safeKey] = [
            'key' => $safeKey,
            'label' => $sec['label'],
            'items' => collect($sec['items'])->map(function ($it) {
                $href = $it['href'] ?? (isset($it['route']) && \Illuminate\Support\Facades\Route::has($it['route']) ? route($it['route']) : ($it['route'] ?? '#'));

                return [
                    'label' => $it['label'] ?? '',
                    'href' => $href,
                    'icon' => $it['icon'] ?? 'circle',
                    'active' => (bool) ($it['active'] ?? false),
                    'badge' => $it['badge'] ?? null,
                    'badgeTone' => $it['badge_tone'] ?? $it['badgeTone'] ?? 'primary',
                    'tone' => $it['tone'] ?? '',
                ];
            })->values()->all(),
        ];
    }
@endphp

@if($shouldRenderNav)
<!-- DESKTOP ARCHITECTURAL SIDEBAR RAIL (264px <-> 80px, Locked x=40px Icon Spine) -->
<aside class="app-sidebar hidden lg:flex flex-col shrink-0 sticky top-0 h-screen z-30"
       x-data="sidebarRail(@js($flyoutMap))"
       @keydown.escape.window="closeAll()"
       aria-label="Primary navigation">

    <!-- Floating Border-Seam Collapse / Expand Handle -->
    <button type="button"
            @click.prevent="toggleSidebar(); closeAll()"
            @mouseenter="showTip($el, sidebarCollapsed ? 'Expand sidebar (Ctrl+B)' : 'Collapse sidebar (Ctrl+B)')"
            @mouseleave="hideTip()"
            :aria-label="sidebarCollapsed ? 'Expand navigation sidebar' : 'Collapse navigation sidebar'"
            :aria-expanded="(!sidebarCollapsed).toString()"
            :title="sidebarCollapsed ? 'Expand sidebar (Ctrl+B)' : 'Collapse sidebar (Ctrl+B)'"
            class="app-sidebar-collapse-btn cursor-pointer"
            aria-controls="app-sidebar-nav">
        <x-ui.icon name="chevron-left" size="xs" class="app-sidebar-collapse-chevron" stroke-width="2.2" />
    </button>

    <!-- Inner Fixed-260px Compositor Stage (zero internal reflow during collapse/expand!) -->
    <div class="sh-sidebar-clip flex flex-col flex-1 min-h-0 overflow-hidden">
        <div class="sh-sidebar-inner flex flex-col flex-1 min-h-0">

            <!-- Brand Anchor Header (Logo stays dead-locked on x=40px axis in both states) -->
            <div class="sh-brand-row h-[64px] shrink-0 flex items-center border-b border-[#ECEDF5] dark:border-[#1B1D26]">
                @if($canSeeDashboard)
                    <a href="{{ route('dashboard') }}"
                       @mouseenter="showTip($el, @js($siteName . ' · ' . $roleLabel))"
                       @mouseleave="hideTip()"
                       class="sh-brand-link flex items-center w-full h-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/40">
                        <span class="sh-brand-slot" aria-hidden="true">
                            <span class="sh-brand-mark w-10 h-10 rounded-[11px] bg-primary text-[var(--color-on-primary)] inline-flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2.75 4 7.25v9.5l8 4.5 8-4.5v-9.5l-8-4.5Z" />
                                    <path d="M12 21.25v-9.5" />
                                    <path d="m20 7.25-8 4.5-8-4.5" />
                                </svg>
                            </span>
                        </span>
                        <span class="sh-brand-meta sidebar-label min-w-0 flex-1 pr-4">
                            <span class="block text-[15px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] leading-tight truncate">{{ $siteName }}</span>
                            <span class="block text-[11.5px] font-normal text-[#63667D] dark:text-[#8E92A8] leading-tight truncate mt-0.5">{{ $roleLabel }}</span>
                        </span>
                    </a>
                @else
                    <div class="sh-brand-link flex items-center w-full h-full">
                        <span class="sh-brand-slot" aria-hidden="true">
                            <span class="sh-brand-mark w-10 h-10 rounded-[11px] bg-primary text-[var(--color-on-primary)] inline-flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2.75 4 7.25v9.5l8 4.5 8-4.5v-9.5l-8-4.5Z" />
                                    <path d="M12 21.25v-9.5" />
                                    <path d="m20 7.25-8 4.5-8-4.5" />
                                </svg>
                            </span>
                        </span>
                        <span class="sh-brand-meta sidebar-label min-w-0 flex-1 pr-4">
                            <span class="block text-[15px] font-semibold tracking-[-0.025em] text-[#141522] dark:text-[#F4F5FA] leading-tight truncate">{{ $siteName }}</span>
                            <span class="block text-[11.5px] font-normal text-[#63667D] dark:text-[#8E92A8] leading-tight truncate mt-0.5">{{ $roleLabel }}</span>
                        </span>
                    </div>
                @endif
            </div>

            <!-- Scrollable Primary Navigation (Static coordinates — pure GPU transform/opacity animation!) -->
            <nav id="app-sidebar-nav"
                 @scroll.passive="persistNavScroll($el); closeAll()"
                 class="sh-sidebar-nav flex-1 overflow-y-auto overflow-x-hidden thin-scrollbar py-3"
                 aria-label="Workspace sections">

                @foreach($visibleSections as $section)
                    @php
                        $hasGroupHeader = !empty($section['label']);
                        $secKey = (string) ($section['key'] ?? 'workspace');
                        $safeSecKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $secKey);
                        $items = $section['items'] ?? [];
                        $groupIcon = $sectionIcons[$secKey] ?? 'folder';
                        $groupIsCurrent = (bool) ($section['is_current'] ?? false);
                        $collapsedBadge = $section['collapsed_badge'] ?? null;
                    @endphp

                    @if(!empty($items))
                        @if(!$hasGroupHeader)
                            <!-- Core Workspace Links -->
                            <div class="sh-nav-group">
                                @foreach($items as $item)
                                    @php
                                        $isActive = (bool) ($item['active'] ?? false);
                                        $itemHref = $item['href'] ?? (isset($item['route']) && \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : ($item['route'] ?? '#'));
                                    @endphp
                                    <a href="{{ $itemHref }}"
                                       @if($isActive) aria-current="page" @endif
                                       @mouseenter="showTip($el, @js($item['label']))"
                                       @mouseleave="hideTip()"
                                       @focus="showTip($el, @js($item['label']))"
                                       @blur="hideTip()"
                                       class="app-sidebar-link sh-rail-item {{ $isActive ? 'is-active' : '' }}">
                                        <span class="sh-icon-slot" aria-hidden="true">
                                            <x-ui.icon :name="$item['icon']" class="sh-nav-icon" stroke-width="1.65" />
                                        </span>
                                        <span class="sh-text-slot sidebar-label truncate flex-1">{{ $item['label'] }}</span>
                                        @if($isActive)
                                            <span class="sh-active-dot sidebar-label" aria-hidden="true"></span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <!-- Collapsible Section (Inline Accordion when Expanded / Hover+Click Flyout when Collapsed) -->
                            <div class="sh-nav-section" data-section-current="{{ $groupIsCurrent ? 'true' : 'false' }}">
                                <div class="sh-section-divider" aria-hidden="true"></div>

                                <button type="button"
                                        @click.prevent="sidebarCollapsed ? toggleFlyout($el, '{{ $safeSecKey }}') : toggleSection('{{ $safeSecKey }}')"
                                        @mouseenter="sidebarCollapsed ? openFlyout($el, '{{ $safeSecKey }}', false) : null"
                                        @mouseleave="sidebarCollapsed ? scheduleCloseFlyout() : null"
                                        @focus="sidebarCollapsed ? openFlyout($el, '{{ $safeSecKey }}', false) : null"
                                        :aria-expanded="sidebarCollapsed ? (activeFlyoutKey === '{{ $safeSecKey }}').toString() : (sectionsOpen['{{ $safeSecKey }}'] !== false).toString()"
                                        :aria-haspopup="sidebarCollapsed ? 'menu' : null"
                                        aria-controls="sh-acc-{{ $safeSecKey }}"
                                        class="sidebar-section-btn sh-rail-item cursor-pointer {{ $groupIsCurrent ? 'is-section-active' : '' }}"
                                        :class="sidebarCollapsed && activeFlyoutKey === '{{ $safeSecKey }}' ? 'is-flyout-open' : ''">
                                    <span class="sh-icon-slot relative" aria-hidden="true">
                                        <x-ui.icon :name="$groupIcon" class="sh-nav-icon sh-section-icon" stroke-width="1.65" />
                                        @if(!empty($collapsedBadge))
                                            <span class="sh-rail-alert-dot {{ ($collapsedBadge['tone'] ?? '') === 'danger' ? 'is-danger' : 'is-primary' }}"></span>
                                        @endif
                                    </span>
                                    <span class="sh-text-slot sidebar-label truncate flex-1 text-left">{{ $section['label'] }}</span>
                                    <span class="sh-section-tail sidebar-label flex items-center gap-1.5 shrink-0">
                                        @if(!empty($collapsedBadge))
                                            <span x-show="sectionsOpen['{{ $safeSecKey }}'] === false"
                                                  x-cloak
                                                  class="px-1.5 py-0.5 rounded-full text-[10.5px] font-semibold tabular-nums leading-none {{ ($collapsedBadge['tone'] ?? '') === 'danger' ? 'bg-[#FDECEF] text-[#C82848] dark:bg-rose-500/20 dark:text-rose-300' : 'bg-primary-soft text-primary-ink dark:bg-primary/25 dark:text-primary-dark-text' }}">
                                                {{ $collapsedBadge['count'] }}
                                            </span>
                                        @endif
                                        <x-ui.icon name="chevron-down"
                                                   size="xs"
                                                   class="sidebar-chevron text-[#7A7E96] dark:text-[#6D7188] transition-transform duration-150"
                                                   x-bind:class="sectionsOpen['{{ $safeSecKey }}'] === false ? '-rotate-90' : 'rotate-0'" />
                                    </span>
                                </button>

                                <div id="sh-acc-{{ $safeSecKey }}"
                                     class="sidebar-accordion"
                                     :data-open="(!sidebarCollapsed && sectionsOpen['{{ $safeSecKey }}'] !== false) ? 'true' : 'false'">
                                    <div class="sidebar-accordion-inner">
                                        <div class="sh-sublist space-y-0.5">
                                            @foreach($items as $item)
                                                @php
                                                    $isActive = (bool) ($item['active'] ?? false);
                                                    $itemHref = $item['href'] ?? (isset($item['route']) && \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : ($item['route'] ?? '#'));
                                                    $badgeTone = $item['badge_tone'] ?? $item['badgeTone'] ?? '';
                                                @endphp
                                                <a href="{{ $itemHref }}"
                                                   @if($isActive) aria-current="page" @endif
                                                   @if(($item['tone'] ?? '') === 'danger') data-tone="danger" @endif
                                                   class="app-sidebar-link app-sidebar-sublink {{ $isActive ? 'is-active' : '' }}">
                                                    <span class="flex items-center gap-2.5 min-w-0 flex-1">
                                                        <x-ui.icon :name="$item['icon']" class="sh-sub-icon shrink-0" stroke-width="1.7" />
                                                        <span class="truncate">{{ $item['label'] }}</span>
                                                    </span>
                                                    @if(!empty($item['badge']))
                                                        <span class="sidebar-badge px-1.5 py-0.5 rounded-full text-[10.5px] font-semibold tabular-nums shrink-0 leading-none {{ $badgeTone === 'danger' ? 'bg-[#FDECEF] dark:bg-rose-500/20 text-[#C82848] dark:text-rose-300' : ($badgeTone === 'amber' ? 'bg-[#FEF5E7] dark:bg-amber-500/20 text-[#9A4707] dark:text-amber-300' : 'bg-primary-soft dark:bg-primary/25 text-primary-ink dark:text-primary-dark-text') }}">
                                                            {{ $item['badge'] }}
                                                        </span>
                                                    @endif
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif
                @endforeach
            </nav>

            <!-- Minimal Static-Row Footer (Zero vertical jump when toggling rail!) -->
            <div class="sh-sidebar-footer shrink-0 border-t border-[#ECEDF5] dark:border-[#1B1D26] py-2.5">
                @if($canSeeSocialAccounts)
                    <a href="{{ route('social.accounts') }}"
                       @mouseenter="showTip($el, 'Channels · {{ $connectedChannelCount }}/{{ $totalChannelCount }} connected')"
                       @mouseleave="hideTip()"
                       @focus="showTip($el, 'Channels · {{ $connectedChannelCount }}/{{ $totalChannelCount }} connected')"
                       @blur="hideTip()"
                       class="sh-channel-status sh-rail-item group">
                        <span class="sh-icon-slot relative" aria-hidden="true">
                            <x-ui.icon name="radio" class="sh-nav-icon {{ $connectedChannelCount > 0 ? 'text-[#00865A] dark:text-emerald-400' : 'text-[#B45309] dark:text-amber-400' }}" stroke-width="1.65" />
                            <span class="sh-status-corner-dot {{ $connectedChannelCount > 0 ? 'bg-[#00865A]' : 'bg-[#D97706]' }}"></span>
                        </span>
                        <span class="sh-text-slot sidebar-label flex-1 min-w-0 pr-1">
                            <span class="flex items-center justify-between gap-2 text-[12px] leading-tight">
                                <span class="font-medium text-[#1D1E2C] dark:text-[#EAEBF2] truncate">Channels</span>
                                <span class="font-semibold tabular-nums text-primary-ink dark:text-primary-dark-text shrink-0">{{ $connectedChannelCount }}/{{ $totalChannelCount }}</span>
                            </span>
                            <span class="mt-1.5 block w-full h-[3px] rounded-full bg-[#E8EAF4] dark:bg-[#1E202B] overflow-hidden">
                                <span class="block h-full rounded-full {{ $connectedChannelCount > 0 ? 'bg-[#00865A]' : 'bg-[#D97706]' }}" style="width: {{ $channelPct }}%"></span>
                            </span>
                        </span>
                    </a>
                @endif

                <a href="{{ route('public.home') }}"
                   @mouseenter="showTip($el, 'Open public site')"
                   @mouseleave="hideTip()"
                   @focus="showTip($el, 'Open public site')"
                   @blur="hideTip()"
                   class="sh-utility-link sh-rail-item group">
                    <span class="sh-icon-slot" aria-hidden="true">
                        <x-ui.icon name="globe" class="sh-nav-icon" stroke-width="1.65" />
                    </span>
                    <span class="sh-text-slot sidebar-label flex items-center justify-between flex-1 min-w-0 pr-1 text-[13px] font-medium">
                        <span class="truncate">Public site</span>
                        <x-ui.icon name="arrow-up-right" size="xs" class="opacity-50 group-hover:opacity-100 transition-opacity shrink-0" />
                    </span>
                </a>

                <button type="button"
                        @click.prevent="helpOpen = true; closeAll()"
                        @mouseenter="showTip($el, 'Shortcuts (Ctrl+K)')"
                        @mouseleave="hideTip()"
                        @focus="showTip($el, 'Shortcuts (Ctrl+K)')"
                        @blur="hideTip()"
                        aria-label="Keyboard shortcuts"
                        class="sh-utility-link sh-rail-item cursor-pointer group">
                    <span class="sh-icon-slot" aria-hidden="true">
                        <x-ui.icon name="help-circle" class="sh-nav-icon" stroke-width="1.65" />
                    </span>
                    <span class="sh-text-slot sidebar-label flex items-center justify-between flex-1 min-w-0 pr-1 text-[13px] font-medium">
                        <span class="truncate">Shortcuts</span>
                        <kbd class="studio-kbd !text-[10px] !h-[18px]">Ctrl K</kbd>
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Collapsed Rail Hover Tooltip Portal (Escapes overflow cleanly) -->
    <template x-teleport="body">
        <div x-show="railTip && sidebarCollapsed && !activeFlyout"
             x-cloak
             x-transition:enter="ease-out duration-[120ms]"
             x-transition:enter-start="opacity-0 -translate-x-1"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="ease-in duration-[80ms]"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="hidden lg:flex fixed left-[92px] -translate-y-1/2 z-[60] items-center px-3 py-1.5 rounded-[8px] bg-[#141522] dark:bg-[#1E202C] text-white text-[12px] font-medium tracking-[-0.005em] whitespace-nowrap pointer-events-none border border-white/10"
             style="box-shadow: 0 10px 24px rgba(15, 16, 28, 0.24);"
             :style="{ top: railTipY + 'px' }"
             x-text="railTip"></div>
    </template>

    <!-- Collapsed Rail Section Flyout Popover Portal -->
    <template x-teleport="body">
        <div x-show="activeFlyout && sidebarCollapsed"
             x-cloak
             @mouseenter="cancelCloseFlyout()"
             @mouseleave="scheduleCloseFlyout()"
             @click.outside="closeFlyout()"
             x-transition:enter="ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-x-1.5 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-x-0 scale-100"
             x-transition:leave="ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-x-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-x-1 scale-[0.98]"
             role="menu"
             :aria-label="activeFlyout ? activeFlyout.label : 'Section menu'"
             class="sh-flyout-panel hidden lg:block fixed left-[88px] z-[60] w-[240px] rounded-[14px] bg-white dark:bg-[#0E0F15] border border-[#E2E4F0] dark:border-[#262938] p-2 origin-left"
             style="box-shadow: var(--shadow-dialog);"
             :style="{ top: flyoutTop + 'px' }">
            <div class="px-2.5 pt-1.5 pb-2 mb-1 border-b border-[#ECEDF5] dark:border-[#1E202B] flex items-center justify-between gap-2">
                <span class="text-[12.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] tracking-[-0.01em]" x-text="activeFlyout?.label"></span>
                <button type="button"
                        x-show="flyoutPinned"
                        @click.prevent="closeFlyout()"
                        aria-label="Close section menu"
                        class="w-6 h-6 rounded-[6px] text-[#6C7086] hover:text-[#141522] dark:hover:text-white hover:bg-[#F3F4FA] dark:hover:bg-[#1B1D28] inline-flex items-center justify-center cursor-pointer">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <div class="space-y-0.5 max-h-[340px] overflow-y-auto thin-scrollbar">
                <template x-for="item in (activeFlyout?.items || [])" :key="item.href + item.label">
                    <a :href="item.href"
                       role="menuitem"
                       :aria-current="item.active ? 'page' : null"
                       :class="item.active
                           ? (item.tone === 'danger'
                               ? 'bg-[#FDECEF] dark:bg-rose-500/18 text-[#C82848] dark:text-rose-300 font-semibold'
                               : 'bg-primary-soft dark:bg-primary/22 text-primary-ink dark:text-primary-dark-text font-semibold')
                           : 'text-[#4F526A] dark:text-[#B0B4C8] hover:bg-[#F4F5FB] dark:hover:bg-[#171923] hover:text-[#141522] dark:hover:text-white font-medium'"
                       class="flex items-center justify-between gap-2.5 px-2.5 py-2 rounded-[9px] text-[13px] transition-colors">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <use :href="'#sh-ico-' + item.icon"></use>
                            </svg>
                            <span class="truncate" x-text="item.label"></span>
                        </span>
                        <template x-if="item.badge">
                            <span class="px-1.5 py-0.5 rounded-full text-[10.5px] font-semibold tabular-nums leading-none shrink-0"
                                  :class="item.badgeTone === 'danger'
                                      ? 'bg-[#FDECEF] dark:bg-rose-500/20 text-[#C82848] dark:text-rose-300'
                                      : (item.badgeTone === 'amber'
                                          ? 'bg-[#FEF5E7] dark:bg-amber-500/20 text-[#9A4707] dark:text-amber-300'
                                          : 'bg-primary-soft dark:bg-primary/25 text-primary-ink dark:text-primary-dark-text')"
                                  x-text="item.badge"></span>
                        </template>
                    </a>
                </template>
            </div>
        </div>
    </template>
</aside>

<!-- MOBILE FROSTED SLIDE-OVER DRAWER (Single Source of Truth from AdminNav) -->
<template x-teleport="body">
    <div x-show="mobileNavOpen"
         x-cloak
         @keydown.escape.window="if (mobileNavOpen) mobileNavOpen = false"
         class="fixed inset-0 z-50 lg:hidden flex"
         role="dialog"
         aria-modal="true"
         aria-label="Mobile navigation drawer">
        <div class="fixed inset-0 bg-[#10111A]/50 dark:bg-black/80 backdrop-blur-[2px]"
             x-show="mobileNavOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileNavOpen = false"></div>

        <div class="relative z-10 w-[86vw] max-w-[316px] bg-white/98 dark:bg-[#090A0E]/98 backdrop-blur-xl border-r border-[#E4E6F0] dark:border-[#1E202B] h-full flex flex-col safe-bottom rounded-r-[18px] overflow-hidden"
             style="box-shadow: var(--shadow-dialog);"
             x-show="mobileNavOpen"
             x-transition:enter="ease-out duration-[220ms]"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="ease-in duration-[160ms]"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full">

            <div class="h-[64px] px-4 border-b border-[#ECEDF5] dark:border-[#1B1D26] flex items-center justify-between gap-2 shrink-0">
                @if($canSeeDashboard)
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-[11px] bg-primary text-[var(--color-on-primary)] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2.75 4 7.25v9.5l8 4.5 8-4.5v-9.5l-8-4.5Z" />
                                <path d="M12 21.25v-9.5" />
                                <path d="m20 7.25-8 4.5-8-4.5" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[15px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] block leading-tight truncate">{{ $siteName }}</span>
                            <span class="text-[11.5px] font-normal text-[#63667D] dark:text-[#8E92A8] block truncate mt-0.5">{{ $roleLabel }}</span>
                        </div>
                    </a>
                @else
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-[11px] bg-primary text-[var(--color-on-primary)] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 2.75 4 7.25v9.5l8 4.5 8-4.5v-9.5l-8-4.5Z" />
                                <path d="M12 21.25v-9.5" />
                                <path d="m20 7.25-8 4.5-8-4.5" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <span class="text-[15px] font-semibold tracking-[-0.02em] text-[#141522] dark:text-[#F4F5FA] block leading-tight truncate">{{ $siteName }}</span>
                            <span class="text-[11.5px] font-normal text-[#63667D] dark:text-[#8E92A8] block truncate mt-0.5">{{ $roleLabel }}</span>
                        </div>
                    </div>
                @endif
                <button type="button"
                        @click.prevent="mobileNavOpen = false"
                        class="w-9 h-9 rounded-[10px] bg-[#F4F5FA] dark:bg-[#4a4b4e] text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#141522] dark:hover:text-white inline-flex items-center justify-center cursor-pointer"
                        aria-label="Close navigation menu">
                    <x-ui.icon name="x" size="md" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto thin-scrollbar px-3 py-4 space-y-5">
                @foreach($visibleSections as $section)
                    @if(!empty($section['items']))
                        <div class="space-y-1">
                            @if(!empty($section['label']))
                                <p class="px-3 pb-1 text-[11.5px] font-medium text-[#70748B] dark:text-[#7D8198]">
                                    {{ $section['label'] }}
                                </p>
                            @endif
                            @foreach($section['items'] as $item)
                                @php
                                    $isActive = (bool) ($item['active'] ?? false);
                                    $itemHref = $item['href'] ?? (isset($item['route']) && \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : ($item['route'] ?? '#'));
                                    $badgeTone = $item['badge_tone'] ?? $item['badgeTone'] ?? '';
                                @endphp
                                <a href="{{ $itemHref }}"
                                   @if($isActive) aria-current="page" @endif
                                   class="flex items-center justify-between px-3 py-2.5 min-h-[44px] rounded-[11px] text-[16px] transition-colors {{ $isActive ? (($item['tone'] ?? '') === 'danger' ? 'bg-[#FDECEF] dark:bg-rose-500/18 text-[#C82848] dark:text-rose-300 font-semibold' : 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text font-semibold') : 'text-[#4F526A] dark:text-[#A7ABC0] hover:bg-[#F4F5FB] dark:hover:bg-[#151720] hover:text-[#141522] dark:hover:text-white font-medium' }}">
                                    <span class="flex items-center gap-3 min-w-0">
                                        <x-ui.icon :name="$item['icon']" size="lg" />
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if(!empty($item['badge']))
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold tabular-nums {{ $badgeTone === 'danger' ? 'bg-[#FDECEF] text-[#C82848] dark:bg-rose-500/20 dark:text-rose-300' : ($badgeTone === 'amber' ? 'bg-[#FEF5E7] text-[#9A4707] dark:bg-amber-500/20 dark:text-amber-300' : 'bg-primary-soft text-primary-ink dark:bg-primary/25 dark:text-primary-dark-text') }}">
                                            {{ $item['badge'] }}
                                        </span>
                                    @elseif($isActive)
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ ($item['tone'] ?? '') === 'danger' ? 'bg-[#C82848]' : 'bg-primary dark:bg-primary-dark-text' }}" aria-hidden="true"></span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>

            @if($canSeeSocialAccounts)
                <div class="px-3 pb-2 shrink-0">
                    <a href="{{ route('social.accounts') }}"
                       class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-[11px] bg-[#F5F6FC] dark:bg-[#12141C] text-[12.5px]">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $connectedChannelCount > 0 ? 'bg-[#00865A]' : 'bg-[#D97706]' }}"></span>
                            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA] truncate">Connected channels</span>
                        </span>
                        <span class="font-semibold tabular-nums text-primary-ink dark:text-primary-dark-text">{{ $connectedChannelCount }}/{{ $totalChannelCount }}</span>
                    </a>
                </div>
            @endif

            @if($user)
                <div class="p-3 border-t border-[#ECEDF5] dark:border-[#1B1D26] bg-[#FAFBFD] dark:bg-[#07080B] flex items-center justify-between gap-2 shrink-0">
                    @if($canSeeProfile)
                        <a href="{{ route('settings.profile') }}" class="flex items-center gap-2.5 min-w-0">
                            <x-ui.avatar :user="$user" size="lg" rounded="rounded-[10px]" tone="ink" :live-self="true" :single-initial="true" />
                            <div class="min-w-0">
                                <span class="text-[13px] font-semibold text-[#141522] dark:text-[#F4F5FA] block truncate">{{ $user->name }}</span>
                                <span class="text-[11.5px] font-normal text-[#63667D] dark:text-[#8E92A8] block truncate">Account settings</span>
                            </div>
                        </a>
                    @else
                        <div class="flex items-center gap-2.5 min-w-0">
                            <x-ui.avatar :user="$user" size="lg" rounded="rounded-[10px]" tone="ink" :live-self="true" :single-initial="true" />
                            <div class="min-w-0">
                                <span class="text-[13px] font-semibold text-[#141522] dark:text-[#F4F5FA] block truncate">{{ $user->name }}</span>
                                <span class="text-[11.5px] font-normal text-[#63667D] dark:text-[#8E92A8] block truncate">{{ $roleLabel }}</span>
                            </div>
                        </div>
                    @endif
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-10 h-10 rounded-[10px] bg-white dark:bg-[#14151E] border border-[#E4E6F0] dark:border-[#242736] text-[#C82848] dark:text-rose-400 inline-flex items-center justify-center cursor-pointer"
                                title="Sign out"
                                aria-label="Sign out">
                            <x-ui.icon name="log-out" size="md" />
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</template>
@endif
