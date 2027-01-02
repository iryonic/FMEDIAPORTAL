@props([
    'siteName' => config('app.name', 'SocialHub'),
    'roleLabel' => 'Member',
    'pageTitle' => 'Dashboard',
    'sectionLabel' => null,
    'sectionItems' => [],
    'navVisibility' => [],
    'hasAnyNav' => true,
    'failedCount' => 0,
    'unreadCount' => 0,
    'isAdminOrSuper' => false,
    'isSuperAdmin' => false,
    'user' => null,
])

@php
    $navVis = ! empty($navVisibility)
        ? $navVisibility
        : ($user ? \App\Support\AccessControl::effectiveNav($user) : []);
    $canSeeDashboard = ! empty($navVis['dashboard']);
    $canSeeCreate = ! empty($navVis['content.create']);
    $canSeeMedia = ! empty($navVis['media.index']);
    $canSeeCalendar = ! empty($navVis['calendar.index']);
    $canSeeBlogs = ! empty($navVis['manage.blogs.index']);
    $canSeeTeam = ! empty($navVis['team.index']);
    $canSeeFailed = ! empty($navVis['publishing.failed']);
    $canSeeNotifications = ! empty($navVis['notifications.index']);
    $canSeeProfile = ! empty($navVis['settings.profile']);
    $canSeeGeneralSettings = ! empty($navVis['settings.general']);
    $hasQuickJump = $canSeeCreate || $canSeeMedia || $canSeeCalendar || $canSeeBlogs || $canSeeTeam;
@endphp

<!-- STICKY MODERN CLEAN COMMAND TOPBAR (64px) -->
<header class="app-topbar sticky top-0 z-20 shrink-0"
        :class="topbarScrolled ? 'is-scrolled' : ''"
        role="banner">
    <div class="relative w-full px-3.5 sm:px-6 lg:px-7 h-[64px] flex items-center justify-between gap-3">

        <!-- ZONE 1: Left — Mobile Drawer Trigger + Interactive Section Quick-Jump Breadcrumb -->
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
            @if($hasAnyNav)
                <button type="button"
                        @click.prevent="mobileNavOpen = true"
                        class="app-topbar-btn lg:hidden w-9 h-9 rounded-[10px] bg-[#F3F4FA] dark:bg-[#14151E] hover:bg-[#E9EBF5] dark:hover:bg-[#1C1F2B] text-[#1D1E2C] dark:text-[#F4F5FA] inline-flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                        aria-label="Open navigation menu">
                    <x-ui.icon name="menu" size="lg" />
                </button>
            @endif

            @if($canSeeDashboard)
                <a href="{{ route('dashboard') }}"
                   class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-[10px] bg-primary text-[var(--color-on-primary)] shrink-0"
                   aria-label="{{ $siteName }} home">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2.75 4 7.25v9.5l8 4.5 8-4.5v-9.5l-8-4.5Z" />
                        <path d="M12 21.25v-9.5" />
                        <path d="m20 7.25-8 4.5-8-4.5" />
                    </svg>
                </a>
            @else
                <span class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-[10px] bg-primary text-[var(--color-on-primary)] shrink-0"
                      aria-hidden="true">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2.75 4 7.25v9.5l8 4.5 8-4.5v-9.5l-8-4.5Z" />
                        <path d="M12 21.25v-9.5" />
                        <path d="m20 7.25-8 4.5-8-4.5" />
                    </svg>
                </span>
            @endif

            <!-- Interactive Breadcrumb (Click parent section to jump across sibling views!) -->
            <nav aria-label="Current workspace location" class="flex items-center gap-1.5 min-w-0">
                @if(!empty($sectionLabel) && !empty($sectionItems))
                    <div class="hidden md:block relative shrink-0" x-data="{ secMenu: false }" @keydown.escape.window="secMenu = false">
                        <button type="button"
                                @click.prevent="secMenu = !secMenu"
                                :aria-expanded="secMenu.toString()"
                                class="inline-flex items-center gap-1 px-2 py-1 -ml-2 rounded-[7px] text-[13px] font-medium text-[#666A82] dark:text-[#8E93AA] hover:text-[#141522] dark:hover:text-white hover:bg-[#F2F3F9] dark:hover:bg-[#151722] transition-colors cursor-pointer">
                            <span>{{ $sectionLabel }}</span>
                            <x-ui.icon name="chevron-down" size="xs" class="opacity-70 transition-transform duration-150" x-bind:class="secMenu ? 'rotate-180' : ''" />
                        </button>

                        <div x-show="secMenu"
                             x-cloak
                             @click.outside="secMenu = false"
                             x-transition:enter="ease-out duration-[140ms]"
                             x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
                             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                             x-transition:leave="ease-in duration-[90ms]"
                             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                             x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                             role="menu"
                             class="absolute left-0 top-[calc(100%+8px)] w-[224px] rounded-[13px] bg-white dark:bg-[#0D0E14] border border-[#E2E4F0] dark:border-[#242736] p-1.5 z-40 origin-top-left"
                             style="box-shadow: var(--shadow-dialog);">
                            <p class="px-2.5 pt-1 pb-1.5 text-[11px] font-medium text-[#70748B] dark:text-[#7C8098]">Jump inside {{ $sectionLabel }}</p>
                            @foreach($sectionItems as $sib)
                                @php
                                    $sibActive = (bool) ($sib['active'] ?? false);
                                    $sibHref = $sib['href'] ?? (isset($sib['route']) && \Illuminate\Support\Facades\Route::has($sib['route']) ? route($sib['route']) : ($sib['route'] ?? '#'));
                                    $sibTone = $sib['badge_tone'] ?? $sib['badgeTone'] ?? '';
                                @endphp
                                <a href="{{ $sibHref }}"
                                   role="menuitem"
                                   @if($sibActive) aria-current="page" @endif
                                   class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[8px] text-[13px] transition-colors {{ $sibActive ? 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#4C4F67] dark:text-[#AEB2C6] hover:bg-[#F4F5FB] dark:hover:bg-[#161822] hover:text-[#141522] dark:hover:text-white font-medium' }}">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <x-ui.icon :name="$sib['icon']" size="sm" class="shrink-0 opacity-85" />
                                        <span class="truncate">{{ $sib['label'] }}</span>
                                    </span>
                                    @if(!empty($sib['badge']))
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold tabular-nums leading-none {{ $sibTone === 'danger' ? 'bg-[#FDECEF] text-[#C82848] dark:bg-rose-500/20 dark:text-rose-300' : 'bg-primary-soft text-primary-ink dark:bg-primary/25 dark:text-primary-dark-text' }}">{{ $sib['badge'] }}</span>
                                    @elseif($sibActive)
                                        <x-ui.icon name="check" size="xs" class="shrink-0" />
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <span class="hidden md:inline-flex text-[#C8CBD9] dark:text-[#323546] shrink-0 text-[13px] select-none" aria-hidden="true">/</span>
                @elseif(!request()->routeIs('dashboard') && $canSeeDashboard)
                    <a href="{{ route('dashboard') }}"
                       class="hidden md:inline-flex items-center gap-1.5 text-[13px] font-medium text-[#666A82] dark:text-[#8E93AA] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors shrink-0">
                        <span>Workspace</span>
                    </a>
                    <span class="hidden md:inline-flex text-[#C8CBD9] dark:text-[#323546] shrink-0 text-[13px] select-none" aria-hidden="true">/</span>
                @endif

                <span class="text-[15px] font-semibold text-[#141522] dark:text-[#F4F5FA] tracking-[-0.02em] truncate">
                    {{ $pageTitle ?: 'Dashboard' }}
                </span>
            </nav>
        </div>

        <!-- ZONE 2: Right — Morphing Inline Search Icon + Signal Pill + Notifications + Theme + Create + Account -->
        <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">

            <!-- Morphing Search Icon -> Smooth Expanding Search Bar with Typing Placeholder -->
            <div class="sh-inline-search-wrap"
                 x-data="inlineSearch({ searchUrl: @js(route('admin.search')) })"
                 @click.outside="if (expanded) close()">

                <!-- Mobile Dimmer Backdrop (teleported to body so topbar backdrop-filter never clips it) -->
                <template x-teleport="body">
                    <div x-show="expanded"
                         x-cloak
                         x-transition:enter="ease-out duration-[160ms]"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="ease-in duration-[120ms]"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         @click="close()"
                         class="sm:hidden fixed inset-0 bg-[#10111A]/35 dark:bg-black/65 backdrop-blur-[1px] z-[19]"></div>
                </template>

                <!-- Expanding Pill Container (anchors right -> smoothly glides left with zero sibling shift!) -->
                <div class="sh-inline-search-shell"
                     :class="expanded ? 'is-expanded' : ''">

                    <button type="button"
                            @click.prevent="expanded ? $refs.inlineSearchInput?.focus() : open()"
                            :aria-label="expanded ? 'Search workspace' : 'Open search (Ctrl+K)'"
                            :aria-expanded="expanded.toString()"
                            title="Search (Ctrl+K)"
                            class="sh-inline-search-trigger app-topbar-btn cursor-pointer">
                        <x-ui.icon name="search" size="md" class="shrink-0" />
                    </button>

                    <div class="sh-inline-search-field" :aria-hidden="(!expanded).toString()">
                        <!-- Animated Typewriter Placeholder Overlay -->
                        <span x-show="!query"
                              class="sh-typing-placeholder pointer-events-none select-none truncate"
                              aria-hidden="true">
                            <span x-text="typedPlaceholder"></span><span class="sh-typing-caret"></span>
                        </span>

                        <input type="text"
                               x-ref="inlineSearchInput"
                               :value="query"
                               @input="onInput($event.target.value)"
                               @keydown.enter.prevent="const first = $el.closest('.sh-inline-search-wrap')?.querySelector('[data-search-result-link]'); if (first?.href) window.location.href = first.href;"
                               :tabindex="expanded ? 0 : -1"
                               aria-label="Search posts, media, accounts, team"
                               autocomplete="off"
                               spellcheck="false"
                               class="sh-inline-search-input">

                        <button type="button"
                                @click.prevent="clearOrClose()"
                                :tabindex="expanded ? 0 : -1"
                                :aria-label="query.length > 0 ? 'Clear search' : 'Close search'"
                                class="sh-inline-search-clear cursor-pointer">
                            <x-ui.icon name="x" size="xs" />
                        </button>
                    </div>
                </div>

                <!-- Live Results & Quick-Jump Dropdown -->
                <div x-show="expanded"
                     x-cloak
                     x-transition:enter="ease-out duration-[160ms] delay-[50ms]"
                     x-transition:enter-start="opacity-0 translate-y-1.5 scale-[0.98]"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="ease-in duration-[90ms]"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                     role="region"
                     aria-label="Search results"
                     class="sh-inline-search-dropdown origin-top-right"
                     style="box-shadow: var(--shadow-dialog);">
                    <div class="max-h-[360px] overflow-y-auto thin-scrollbar p-2 space-y-2.5">
                        <!-- Quick Jump Links when empty -->
                        <template x-if="!query.trim()">
                            <div class="space-y-0.5">
                                @if($hasQuickJump)
                                    <p class="px-2.5 pt-1 pb-1 text-[11px] font-medium text-[#70748B] dark:text-[#7D8198]">Quick jump</p>
                                    @if($canSeeCreate)
                                        <a href="{{ route('content.create') }}" data-search-result-link class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-primary-soft dark:hover:bg-[#191B26] hover:text-primary-ink dark:hover:text-primary-dark-text transition-colors">
                                            <span class="flex items-center gap-2.5"><x-ui.icon name="plus" size="sm" class="text-primary-ink dark:text-primary-dark-text" />Content Studio</span>
                                            <span class="text-[11px] text-[#7A7E96]">Create</span>
                                        </a>
                                    @endif
                                    @if($canSeeMedia)
                                        <a href="{{ route('media.index') }}" data-search-result-link class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FB] dark:hover:bg-[#191B26] transition-colors">
                                            <span class="flex items-center gap-2.5"><x-ui.icon name="images" size="sm" class="text-[#686B84] dark:text-[#8E93AA]" />Media Library</span>
                                            <span class="text-[11px] text-[#7A7E96]">Assets</span>
                                        </a>
                                    @endif
                                    @if($canSeeCalendar)
                                        <a href="{{ route('calendar.index') }}" data-search-result-link class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FB] dark:hover:bg-[#191B26] transition-colors">
                                            <span class="flex items-center gap-2.5"><x-ui.icon name="calendar" size="sm" class="text-[#686B84] dark:text-[#8E93AA]" />Calendar</span>
                                            <span class="text-[11px] text-[#7A7E96]">Schedule</span>
                                        </a>
                                    @endif
                                    @if($canSeeBlogs)
                                        <a href="{{ route('manage.blogs.create') }}" data-search-result-link class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FB] dark:hover:bg-[#191B26] transition-colors">
                                            <span class="flex items-center gap-2.5"><x-ui.icon name="book-open" size="sm" class="text-[#686B84] dark:text-[#8E93AA]" />Write Blog Article</span>
                                            <span class="text-[11px] text-[#7A7E96]">Website</span>
                                        </a>
                                    @endif
                                    @if($canSeeTeam)
                                        <a href="{{ route('team.index') }}" data-search-result-link class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-[#F4F5FB] dark:hover:bg-[#191B26] transition-colors">
                                            <span class="flex items-center gap-2.5"><x-ui.icon name="users" size="sm" class="text-[#686B84] dark:text-[#8E93AA]" />Team Directory</span>
                                            <span class="text-[11px] text-[#7A7E96]">Access</span>
                                        </a>
                                    @endif
                                @else
                                    <p class="px-2.5 py-4 text-center text-[12.5px] text-[#686B84] dark:text-[#8E93AA]">No quick shortcuts available for your account.</p>
                                @endif
                            </div>
                        </template>

                        <!-- Loading State -->
                        <template x-if="query.trim() && loading">
                            <div class="py-7 text-center text-[13px] text-[#686B84] dark:text-[#8E93AA]">Searching workspace...</div>
                        </template>

                        <!-- Empty Result State -->
                        <template x-if="query.trim() && !loading && results.length === 0">
                            <div class="py-7 px-3 text-center text-[13px] text-[#686B84] dark:text-[#8E93AA]">
                                No matches for "<span class="font-medium text-[#141522] dark:text-white" x-text="query"></span>"
                            </div>
                        </template>

                        <!-- Grouped Matches -->
                        <template x-for="group in results" :key="group.label">
                            <div class="space-y-0.5">
                                <p class="px-2.5 pt-1 pb-0.5 text-[11px] font-medium text-[#70748B] dark:text-[#7D8198]" x-text="group.label"></p>
                                <template x-for="item in group.items" :key="item.href + item.title">
                                    <a :href="item.href"
                                       data-search-result-link
                                       class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-[9px] text-[13px] hover:bg-primary-soft dark:hover:bg-[#191B26] transition-colors">
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            <svg class="w-4 h-4 shrink-0 text-[#686B84] dark:text-[#8E93AA]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <use :href="'#sh-ico-' + (item.icon || 'search')"></use>
                                            </svg>
                                            <span class="font-medium text-[#141522] dark:text-[#F4F5FA] truncate" x-text="item.title"></span>
                                        </span>
                                        <span class="text-[11px] text-[#6C7088] dark:text-[#8A8FA6] shrink-0" x-text="item.meta"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="px-3 py-2 border-t border-[#ECEDF5] dark:border-[#1D202C] bg-[#FAFBFD] dark:bg-[#090A0F] flex items-center justify-between text-[11px] text-[#7A7E96] dark:text-[#7C8098]">
                        <span>Press <kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">Enter</kbd> for first result</span>
                        <span><kbd class="sh-cmd-key !h-[18px] !min-w-[18px] !text-[10px]">Esc</kbd> to close</span>
                    </div>
                </div>
            </div>

            <!-- Conditional Actionable Failed-Jobs Signal (only shown when permitted and > 0) -->
            @if($canSeeFailed && $failedCount > 0)
                <a href="{{ route('publishing.failed') }}"
                   class="hidden xl:inline-flex items-center gap-1.5 h-8 px-2.5 rounded-full bg-[#FDECEF] dark:bg-rose-500/15 border border-[#F5C2CC] dark:border-rose-500/30 text-[#C82848] dark:text-rose-300 text-[12px] font-medium hover:bg-[#FADBE1] dark:hover:bg-rose-500/25 transition-colors shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#D63151] dark:bg-rose-400" aria-hidden="true"></span>
                    <span class="tabular-nums">{{ $failedCount }} failed</span>
                </a>
            @endif

            <!-- Theme Toggle (Morphing Sun/Moon + Radial View Transition) -->
            <button type="button"
                    @click.prevent="toggleTheme($event)"
                    :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                    :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
                    class="app-theme-toggle-btn app-topbar-btn sh-topbar-ghost-btn relative w-9 h-9 rounded-full inline-flex items-center justify-center cursor-pointer active:scale-95 overflow-hidden">
                <span class="sh-theme-icon" :class="isDark ? 'is-hidden' : 'is-visible'">
                    <x-ui.icon name="moon" size="md" />
                </span>
                <span class="sh-theme-icon" :class="isDark ? 'is-visible' : 'is-hidden'">
                    <x-ui.icon name="sun" size="md" />
                </span>
            </button>

            @if($canSeeNotifications)
                <!-- Live Notification Center Popover -->
                <div class="relative"
                     x-data="notifCenter({
                         initialUnread: {{ (int) $unreadCount }},
                         previewUrl: @js(route('notifications.index', ['preview' => 1])),
                         markAllUrl: @js(route('notifications.mark-all-read'))
                     })"
                     @keydown.escape.window="open = false">
                    <button type="button"
                            @click.prevent="toggle()"
                            :aria-expanded="open.toString()"
                            :aria-label="'Notifications (' + unreadCount + ' unread)'"
                            title="Notifications"
                            class="app-topbar-btn sh-topbar-ghost-btn relative w-9 h-9 rounded-full inline-flex items-center justify-center cursor-pointer">
                        <x-ui.icon name="bell" size="md" />
                        <span x-show="unreadCount > 0"
                              x-cloak
                              class="absolute top-[5px] right-[5px] min-w-[16px] h-[16px] px-1 rounded-full bg-primary text-[var(--color-on-primary)] text-[9.5px] font-semibold tabular-nums leading-none inline-flex items-center justify-center ring-2 ring-white dark:ring-[#08090C]"
                              x-text="unreadCount > 99 ? '99+' : unreadCount">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    </button>

                    <div x-show="open"
                         x-cloak
                         @click.outside="open = false"
                         x-transition:enter="ease-out duration-[150ms]"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-[0.98]"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="ease-in duration-[100ms]"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                         role="dialog"
                         aria-label="Recent notifications"
                         class="fixed sm:absolute right-3 sm:right-0 top-[68px] sm:top-[calc(100%+10px)] w-[calc(100vw-24px)] sm:w-[348px] max-w-[360px] rounded-[16px] bg-white dark:bg-[#0D0E14] border border-[#E2E4F0] dark:border-[#252838] overflow-hidden z-40 origin-top-right"
                         style="box-shadow: var(--shadow-dialog);">
                        <div class="px-4 py-3 border-b border-[#ECEDF5] dark:border-[#1D202C] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA]">Notifications</span>
                                <span x-show="unreadCount > 0"
                                      x-cloak
                                      class="px-1.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary/25 text-primary-ink dark:text-primary-dark-text text-[10.5px] font-semibold tabular-nums leading-none"
                                      x-text="unreadCount"></span>
                            </div>
                            <button type="button"
                                    x-show="unreadCount > 0"
                                    x-cloak
                                    @click.prevent="markAllRead()"
                                    :disabled="markingAll"
                                    class="text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline disabled:opacity-50 cursor-pointer">
                                <span x-text="markingAll ? 'Updating...' : 'Mark all read'"></span>
                            </button>
                        </div>

                        <div class="max-h-[340px] overflow-y-auto thin-scrollbar">
                            <!-- Loading Skeletons -->
                            <template x-if="loading && !loaded">
                                <div class="p-3 space-y-2.5">
                                    <div class="flex gap-3 items-start p-2">
                                        <div class="w-8 h-8 rounded-[9px] bg-[#F1F2F9] dark:bg-[#171923] shrink-0"></div>
                                        <div class="flex-1 space-y-2">
                                            <div class="h-3 w-3/4 rounded bg-[#F1F2F9] dark:bg-[#171923]"></div>
                                            <div class="h-2.5 w-1/2 rounded bg-[#F5F6FB] dark:bg-[#14161F]"></div>
                                        </div>
                                    </div>
                                    <div class="flex gap-3 items-start p-2">
                                        <div class="w-8 h-8 rounded-[9px] bg-[#F1F2F9] dark:bg-[#171923] shrink-0"></div>
                                        <div class="flex-1 space-y-2">
                                            <div class="h-3 w-2/3 rounded bg-[#F1F2F9] dark:bg-[#171923]"></div>
                                            <div class="h-2.5 w-2/5 rounded bg-[#F5F6FB] dark:bg-[#14161F]"></div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <!-- Empty State -->
                            <template x-if="loaded && items.length === 0">
                                <div class="py-10 px-6 text-center">
                                    <span class="w-10 h-10 rounded-[12px] bg-[#F4F5FB] dark:bg-[#151722] text-[#70748B] dark:text-[#8E93AA] inline-flex items-center justify-center mx-auto">
                                        <x-ui.icon name="bell" size="md" />
                                    </span>
                                    <p class="text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA] mt-3">You are all caught up</p>
                                    <p class="text-[12px] text-[#6C7088] dark:text-[#868AA0] mt-0.5">New reviews, alerts, and publishing updates appear here.</p>
                                </div>
                            </template>

                            <!-- Real Notification Rows -->
                            <template x-if="loaded && items.length > 0">
                                <div class="divide-y divide-[#F0F1F7] dark:divide-[#1A1D28]">
                                    <template x-for="item in items" :key="item.id">
                                        <a :href="item.href"
                                           class="flex items-start gap-3 px-4 py-3 hover:bg-[#F7F8FC] dark:hover:bg-[#141620] transition-colors">
                                            <span class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                                                  :class="item.unread ? 'bg-primary dark:bg-primary-dark-text' : 'bg-transparent'"></span>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-baseline justify-between gap-2">
                                                    <p class="text-[13px] truncate"
                                                       :class="item.unread ? 'font-semibold text-[#141522] dark:text-[#F4F5FA]' : 'font-medium text-[#4C4F67] dark:text-[#B0B4C8]'"
                                                       x-text="item.title"></p>
                                                    <span class="text-[11px] text-[#7A7E96] dark:text-[#7C8098] tabular-nums shrink-0" x-text="item.time"></span>
                                                </div>
                                                <p x-show="item.message" class="text-[12px] text-[#686B84] dark:text-[#8A8FA6] line-clamp-2 mt-0.5 leading-snug" x-text="item.message"></p>
                                            </div>
                                        </a>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div class="px-4 py-2.5 border-t border-[#ECEDF5] dark:border-[#1D202C] bg-[#FAFBFD] dark:bg-[#090A0F]">
                            <a href="{{ route('notifications.index') }}"
                               class="w-full inline-flex items-center justify-center gap-1.5 text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">
                                <span>View all notifications</span>
                                <x-ui.icon name="arrow-right" size="xs" />
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            @if($canSeeCreate)
                <span class="hidden sm:block w-px h-5 bg-[#E6E8F2] dark:bg-[#222430] mx-0.5" aria-hidden="true"></span>

                <!-- Primary Split Create Action -->
                <div class="hidden sm:inline-flex relative" x-data="{ newMenu: false }" @keydown.escape.window="newMenu = false">
                    <div class="sh-create-split inline-flex items-center rounded-[10px] overflow-hidden">
                        <a href="{{ route('content.create') }}"
                           class="h-9 pl-3 pr-2.5 bg-primary hover:tracking-[3%] active:bg-primary-pressed text-[var(--color-on-primary)] text-[13px] font-medium inline-flex items-center gap-1.5 transition-colors">
                            <x-ui.icon name="plus" size="sm" stroke-width="2.2" />
                            <span>Create</span>
                        </a>
                        <button type="button"
                                @click.prevent="newMenu = !newMenu"
                                :aria-expanded="newMenu.toString()"
                                aria-label="Quick create options"
                                class="h-9 px-2 bg-primary  text-[var(--color-on-primary)] border-l border-current/20 inline-flex items-center justify-center transition-colors cursor-pointer">
                            <x-ui.icon name="chevron-down" size="xs" class="transition-transform duration-150" x-bind:class="newMenu ? 'rotate-180' : ''" />
                        </button>
                    </div>

                    <div x-show="newMenu"
                         x-cloak
                         @click.outside="newMenu = false"
                         x-transition:enter="ease-out duration-[140ms]"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-[0.98]"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="ease-in duration-[90ms]"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                         role="menu"
                         aria-label="Quick create"
                         class="absolute right-0 top-[calc(100%+10px)] w-[276px] rounded-[16px] bg-white dark:bg-[#0D0E14] border border-[#E2E4F0] dark:border-[#252838] p-2 z-40 origin-top-right"
                         style="box-shadow: var(--shadow-dialog);">
                        <p class="px-2.5 pt-1 pb-1.5 text-[11px] font-medium text-[#70748B] dark:text-[#7D8198]">Create new</p>
                        <a href="{{ route('content.create', ['type' => 'image_post']) }}" role="menuitem" class="sh-menu-row group">
                            <span class="sh-menu-tile bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text"><x-ui.icon name="image" size="sm" /></span>
                            <span class="min-w-0">
                                <span class="block text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA]">Image post</span>
                                <span class="block text-[11.5px] text-[#6D7188] dark:text-[#868AA0]">Photo or graphic card</span>
                            </span>
                        </a>
                        <a href="{{ route('content.create', ['type' => 'video_post']) }}" role="menuitem" class="sh-menu-row group">
                            <span class="sh-menu-tile bg-[#EEF4FF] dark:bg-sky-500/18 text-[#1D4ED8] dark:text-sky-300"><x-ui.icon name="video" size="sm" /></span>
                            <span class="min-w-0">
                                <span class="block text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA]">Video / Reel / Short</span>
                                <span class="block text-[11.5px] text-[#6D7188] dark:text-[#868AA0]">Feed clip or vertical video</span>
                            </span>
                        </a>
                        <a href="{{ route('content.create', ['type' => 'story_status']) }}" role="menuitem" class="sh-menu-row group">
                            <span class="sh-menu-tile bg-[#FEF5E7] dark:bg-amber-500/18 text-[#9A4707] dark:text-amber-300"><x-ui.icon name="smartphone" size="sm" /></span>
                            <span class="min-w-0">
                                <span class="block text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA]">Story / WA Status</span>
                                <span class="block text-[11.5px] text-[#6D7188] dark:text-[#868AA0]">24-hour vertical update</span>
                            </span>
                        </a>
                        <a href="{{ route('content.create', ['type' => 'carousel']) }}" role="menuitem" class="sh-menu-row group">
                            <span class="sh-menu-tile bg-[#E7F6EF] dark:bg-emerald-500/18 text-[#00865A] dark:text-emerald-300"><x-ui.icon name="layers" size="sm" /></span>
                            <span class="min-w-0">
                                <span class="block text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA]">Carousel deck</span>
                                <span class="block text-[11.5px] text-[#6D7188] dark:text-[#868AA0]">Multi-slide swipe story</span>
                            </span>
                        </a>
                        @if(($canSeeMedia && $user?->can('media.upload')) || $canSeeBlogs)
                            <div class="my-1.5 border-t border-[#ECEDF5] dark:border-[#1E202B]"></div>
                            @if($canSeeMedia && $user?->can('media.upload'))
                                <a href="{{ route('media.index') }}" role="menuitem" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#4F526A] dark:text-[#B0B4C8] hover:bg-[#F4F5FB] dark:hover:bg-[#171923] hover:text-[#141522] dark:hover:text-white transition-colors">
                                    <x-ui.icon name="upload" size="sm" />
                                    <span>Upload media</span>
                                </a>
                            @endif
                            @if($canSeeBlogs)
                                <a href="{{ route('manage.blogs.create') }}" role="menuitem" class="flex items-center gap-2.5 px-2.5 py-2 rounded-[9px] text-[13px] font-medium text-[#4F526A] dark:text-[#B0B4C8] hover:bg-[#F4F5FB] dark:hover:bg-[#171923] hover:text-[#141522] dark:hover:text-white transition-colors">
                                    <x-ui.icon name="book-open" size="sm" />
                                    <span>Write blog article</span>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            @endif

            @if(!$hasAnyNav && $user)
                <form action="{{ route('logout') }}" method="POST" class="md:hidden">
                    @csrf
                    <button type="submit"
                            class="w-9 h-9 rounded-full bg-[#FDECEF] dark:bg-rose-500/15 text-[#C82848] dark:text-rose-400 inline-flex items-center justify-center cursor-pointer"
                            title="Sign out"
                            aria-label="Sign out">
                        <x-ui.icon name="log-out" size="sm" />
                    </button>
                </form>
            @endif

            @if($user)
                <!-- Minimal Avatar Profile Trigger + Rich Account Popover -->
                <div class="hidden md:block relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button"
                            @click.prevent="open = !open"
                            :aria-expanded="open.toString()"
                            class="sh-account-trigger h-9 p-0.5 xl:pr-2.5 rounded-full xl:rounded-[11px] flex items-center gap-2 transition-colors cursor-pointer"
                            aria-label="Account menu">
                        <x-ui.avatar :user="$user" size="md" rounded="rounded-full xl:rounded-[9px]" tone="ink" :live-self="true" :single-initial="true" />
                        <span class="hidden xl:inline text-[13px] font-medium text-[#141522] dark:text-[#F4F5FA] max-w-[104px] truncate">{{ \Illuminate\Support\Str::before($user->name, ' ') }}</span>
                        <x-ui.icon name="chevron-down" size="xs" class="hidden xl:inline text-[#7A7E96] dark:text-[#7D8198] transition-transform duration-150 shrink-0" x-bind:class="open ? 'rotate-180' : ''" />
                    </button>

                    <div x-show="open"
                         x-cloak
                         @click.outside="open = false"
                         x-transition:enter="ease-out duration-[140ms]"
                         x-transition:enter-start="opacity-0 translate-y-1.5 scale-[0.98]"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="ease-in duration-[90ms]"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
                         role="menu"
                         class="absolute right-0 top-[calc(100%+10px)] w-[268px] rounded-[16px] bg-white dark:bg-[#0D0E14] border border-[#E2E4F0] dark:border-[#252838] p-1.5 z-40 origin-top-right"
                         style="box-shadow: var(--shadow-dialog);">
                        <div class="px-3 py-2.5 border-b border-[#ECEDF5] dark:border-[#1E202B] mb-1 flex items-center gap-2.5">
                            <x-ui.avatar :user="$user" size="lg" rounded="rounded-[10px]" tone="ink" :live-self="true" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[13.5px] font-semibold text-[#141522] dark:text-[#F4F5FA] truncate">{{ $user->name }}</p>
                                    <span class="px-1.5 py-0.5 rounded-[5px] bg-primary-soft dark:bg-primary/22 text-primary-ink dark:text-primary-dark-text text-[10.5px] font-medium shrink-0">{{ $roleLabel }}</span>
                                </div>
                                <p class="text-[12px] font-normal text-[#686B84] dark:text-[#8E92A8] truncate mt-0.5">{{ $user->email }}</p>
                            </div>
                        </div>

                        <!-- Inline Appearance Switcher -->
                        <div class="px-2 py-1.5 mb-1">
                            <div class="grid grid-cols-2 p-1 rounded-[10px] bg-[#F3F4FA] dark:bg-[#141620] gap-1" role="group" aria-label="Appearance mode">
                                <button type="button"
                                        @click.prevent="if (isDark) toggleTheme($event)"
                                        class="h-7 rounded-[7px] text-[12px] font-medium inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                        :class="!isDark ? 'bg-white text-[#141522] shadow-xs' : 'text-[#8E92A8] hover:text-white'">
                                    <x-ui.icon name="sun" size="xs" />
                                    <span>Light</span>
                                </button>
                                <button type="button"
                                        @click.prevent="if (!isDark) toggleTheme($event)"
                                        class="h-7 rounded-[7px] text-[12px] font-medium inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                        :class="isDark ? 'bg-[#222534] text-white' : 'text-[#63667D] hover:text-[#141522]'">
                                    <x-ui.icon name="moon" size="xs" />
                                    <span>Dark</span>
                                </button>
                            </div>
                        </div>

                        @if($canSeeNotifications)
                            <a href="{{ route('notifications.index') }}" role="menuitem" class="sh-account-item">
                                <span class="flex items-center gap-2.5"><x-ui.icon name="bell" size="sm" class="opacity-75" />Notifications</span>
                                @if($unreadCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary/25 text-[11px] font-semibold tabular-nums text-primary-ink dark:text-primary-dark-text">{{ $unreadCount }}</span>
                                @endif
                            </a>
                        @endif
                        @if($canSeeProfile)
                            <a href="{{ route('settings.profile') }}" role="menuitem" class="sh-account-item">
                                <span class="flex items-center gap-2.5"><x-ui.icon name="user" size="sm" class="opacity-75" />Account &amp; security</span>
                            </a>
                        @endif
                        @if($canSeeGeneralSettings)
                            <a href="{{ route('settings.general') }}" role="menuitem" class="sh-account-item">
                                <span class="flex items-center gap-2.5"><x-ui.icon name="settings-2" size="sm" class="opacity-75" />Workspace settings</span>
                            </a>
                        @endif
                        <button type="button" @click.prevent="open = false; helpOpen = true" role="menuitem" class="sh-account-item w-full text-left cursor-pointer">
                            <span class="flex items-center gap-2.5"><x-ui.icon name="keyboard" size="sm" class="opacity-75" />Shortcuts</span>
                            <kbd class="studio-kbd !text-[10px]">Ctrl K</kbd>
                        </button>
                        <div class="my-1 border-t border-[#ECEDF5] dark:border-[#1E202B]"></div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" role="menuitem" class="w-full flex items-center gap-2.5 min-h-[38px] px-3 rounded-[9px] text-[13px] font-medium text-[#C82848] dark:text-rose-400 hover:bg-[#FDECEF] dark:hover:bg-rose-500/15 text-left transition-colors cursor-pointer">
                                <x-ui.icon name="log-out" size="sm" />Sign out
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</header>
