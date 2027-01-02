@php
    $ssrDark = ($_COOKIE['sh_theme'] ?? null) === 'dark';
    $ssrSidebarCollapsed = ($_COOKIE['sh_sidebar'] ?? null) === '1';

    $activeSectionLabel = null;
    $activeSectionItems = [];
    foreach ($navSections ?? [] as $sec) {
        if (! empty($sec['label']) && ! empty($sec['is_current'])) {
            $activeSectionLabel = $sec['label'];
            $activeSectionItems = $sec['items'] ?? [];
            break;
        }
    }

    $navVis = $navVisibility ?? (auth()->check() ? \App\Support\AccessControl::effectiveNav(auth()->user()) : []);
    $resolvedHasAnyNav = $hasAnyNav ?? (! empty($navSections) || ! empty($navVis['social.accounts']));
    $resolvedMobileNav = $mobileBottomNav ?? (auth()->check()
        ? \App\Support\AdminNav::mobileBottomItems(auth()->user(), (int) ($pendingCount ?? 0), (int) ($failedCount ?? 0), (int) ($unreadCount ?? 0), $navSections ?? null, $navVis)
        : ['visible' => false, 'items' => [], 'show_more' => false, 'cols' => 0]);

    $mobileColsMap = [
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-3',
        4 => 'grid-cols-4',
        5 => 'grid-cols-5',
    ];
    $mobileGridColsClass = $mobileColsMap[$resolvedMobileNav['cols'] ?? 0] ?? 'grid-cols-5';
    $hasCmdQuickJump = ! empty($navVis['content.create']) || ! empty($navVis['media.index']) || ! empty($navVis['calendar.index']) || ! empty($navVis['manage.blogs.index']) || ! empty($navVis['team.index']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      class="h-full shell-booting{{ $ssrDark ? ' dark' : '' }}{{ $ssrSidebarCollapsed ? ' sidebar-collapsed' : '' }}"
      data-theme="{{ $ssrDark ? 'dark' : 'light' }}"
      data-sidebar="{{ $ssrSidebarCollapsed ? 'collapsed' : 'expanded' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $siteName }} &mdash; @yield('title', 'Workspace')</title>

    <script>
        (function () {
            try {
                var root = document.documentElement;
                root.classList.add('shell-booting');

                var readCk = function (n) {
                    var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + n + '=([^;]*)'));
                    return m ? decodeURIComponent(m[1]) : null;
                };
                var writeCk = function (n, v) {
                    document.cookie = n + '=' + encodeURIComponent(v) + '; path=/; max-age=31536000; SameSite=Lax';
                };

                var storedTheme = localStorage.getItem('socialhub_theme');
                var dark = storedTheme ? storedTheme === 'dark' : (readCk('sh_theme') === 'dark');
                root.classList.toggle('dark', dark);
                root.setAttribute('data-theme', dark ? 'dark' : 'light');
                if (!storedTheme) localStorage.setItem('socialhub_theme', dark ? 'dark' : 'light');
                writeCk('sh_theme', dark ? 'dark' : 'light');

                var storedSidebar = localStorage.getItem('socialhub_sidebar_collapsed');
                var collapsed = storedSidebar !== null ? storedSidebar === '1' : (readCk('sh_sidebar') === '1');
                root.classList.toggle('sidebar-collapsed', collapsed);
                root.setAttribute('data-sidebar', collapsed ? 'collapsed' : 'expanded');
                if (storedSidebar === null) localStorage.setItem('socialhub_sidebar_collapsed', collapsed ? '1' : '0');
                writeCk('sh_sidebar', collapsed ? '1' : '0');

                setTimeout(function () { root.classList.remove('shell-booting'); }, 300);
            } catch (e) {}
        })();
    </script>

    @stack('head_scripts')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta name="brand-primary" content="{{ \App\Support\BrandTheme::currentHex() }}">
    <meta name="admin-font" content="{{ \App\Support\BrandTheme::currentFont() }}">
    {!! \App\Support\BrandTheme::fontLinkTag() !!}
    {!! \App\Support\BrandTheme::styleTag() !!}
    @stack('styles')
</head>
<body class="h-full bg-[#F4F5FF] dark:bg-black text-[#1D1E2C] dark:text-[#F4F4F6] antialiased selection:bg-primary/15 selection:text-primary-ink dark:selection:text-primary-dark-text"
      x-data="appShell({ searchUrl: @js(route('admin.search')) })"
      @keydown.window.ctrl.k.prevent="openSearch()"
      @keydown.window.meta.k.prevent="openSearch()"
      @keydown.window.ctrl.b.prevent="toggleSidebar($event)"
      @keydown.window.meta.b.prevent="toggleSidebar($event)"
      @open-command-search.window="openSearch()">

    @include('partials.icon-sprite')
    @include('partials.page-transition', ['transitionContext' => 'admin', 'forcePreviewHost' => request()->routeIs('settings.general')])

    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2 focus:bg-primary focus:text-[var(--color-on-primary)] focus:rounded-[8px] focus:font-medium">
        Skip to content
    </a>

    <div class="min-h-screen flex flex-col lg:flex-row">

        <x-ui.sidebar-panel
            :site-name="$siteName"
            :role-label="$roleLabel"
            :nav-sections="$navSections"
            :nav-visibility="$navVis"
            :has-any-nav="$resolvedHasAnyNav"
            :connected-channel-count="$connectedChannelCount"
            :total-channel-count="$totalChannelCount"
            :user="auth()->user()" />

        <!-- MAIN WORKSPACE COLUMN -->
        <div class="flex-1 min-w-0 flex flex-col">

            <x-ui.topbar-panel
                :site-name="$siteName"
                :role-label="$roleLabel"
                :page-title="trim($__env->yieldContent('page_title', 'Dashboard'))"
                :section-label="$activeSectionLabel"
                :section-items="$activeSectionItems"
                :nav-visibility="$navVis"
                :has-any-nav="$resolvedHasAnyNav"
                :failed-count="$failedCount"
                :unread-count="$unreadCount"
                :is-admin-or-super="$isAdminOrSuper"
                :is-super-admin="$isSuperAdmin"
                :user="auth()->user()" />

            <!-- SESSION FLASH ALERTS -->
            @if(session('success') || session('error') || session('warning') || session('status'))
                <div class="w-full px-4 sm:px-6 lg:px-8 pt-4 space-y-2.5">
                    @if(session('success'))
                        <div class="p-3 rounded-[8px] bg-[#E8F7F0] dark:bg-[#052E1D] border border-[#00865A]/25 dark:border-[#34D399]/30 text-[#1D1E2C] dark:text-[#F4F4F6] text-[13px] flex items-center justify-between gap-3"
                             role="status" x-data="{ show: true }" x-show="show">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="check-circle-2" size="sm" class="text-[#00865A] dark:text-[#34D399]" />
                                <span class="font-medium">{{ session('success') }}</span>
                            </span>
                            <button type="button" @click="show = false" aria-label="Dismiss" class="text-[#5D6078] hover:text-[#1D1E2C] dark:hover:text-white p-1 rounded-[6px]">
                                <x-ui.icon name="x" size="xs" />
                            </button>
                        </div>
                    @endif

                    @if(session('status'))
                        <div class="p-3 rounded-[8px] bg-primary-soft dark:bg-primary/15 border border-primary-border dark:border-primary/35 text-[#1D1E2C] dark:text-[#F4F4F6] text-[13px] flex items-center justify-between gap-3"
                             role="status" x-data="{ show: true }" x-show="show">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="info" size="sm" class="text-primary-ink dark:text-primary-dark-text" />
                                <span class="font-medium">{{ session('status') }}</span>
                            </span>
                            <button type="button" @click="show = false" aria-label="Dismiss" class="text-[#5D6078] hover:text-[#1D1E2C] dark:hover:text-white p-1 rounded-[6px]">
                                <x-ui.icon name="x" size="xs" />
                            </button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="p-3 rounded-[8px] bg-[#FEF4E6] dark:bg-amber-500/15 border border-[#B45309]/25 dark:border-amber-500/30 text-[#1D1E2C] dark:text-[#F4F4F6] text-[13px] flex items-center justify-between gap-3"
                             role="status" x-data="{ show: true }" x-show="show">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="alert-triangle" size="sm" class="text-[#B45309] dark:text-amber-300" />
                                <span class="font-medium">{{ session('warning') }}</span>
                            </span>
                            <button type="button" @click="show = false" aria-label="Dismiss" class="text-[#5D6078] hover:text-[#1D1E2C] dark:hover:text-white p-1 rounded-[6px]">
                                <x-ui.icon name="x" size="xs" />
                            </button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="p-3 rounded-[8px] bg-[#FEF2F2] dark:bg-[#2A1014] border border-[#D92D20]/30 dark:border-rose-500/35 text-[#1D1E2C] dark:text-[#F4F4F6] text-[13px] flex items-center justify-between gap-3"
                             role="alert" x-data="{ show: true }" x-show="show">
                            <span class="flex items-center gap-2.5">
                                <x-ui.icon name="alert-circle" size="sm" class="text-[#D92D20] dark:text-rose-400" />
                                <span class="font-medium">{{ session('error') }}</span>
                            </span>
                            <button type="button" @click="show = false" aria-label="Dismiss" class="text-[#5D6078] hover:text-[#1D1E2C] dark:hover:text-white p-1 rounded-[6px]">
                                <x-ui.icon name="x" size="xs" />
                            </button>
                        </div>
                    @endif
                </div>
            @endif

            <!-- PAGE WORKSPACE BODY -->
            <main id="main-content" class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 {{ !empty($resolvedMobileNav['visible']) ? 'pb-mobile-nav' : '' }} sh-page-enter">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- MOBILE FIXED BOTTOM NAVIGATION BAR (Permission-Synchronized) -->
    @if(!empty($resolvedMobileNav['visible']))
        <nav class="lg:hidden fixed inset-x-0 bottom-0 z-30 sh-mobile-bottom-nav safe-bottom" aria-label="Mobile quick navigation">
            <div class="grid {{ $mobileGridColsClass }} h-[64px] px-1.5 items-center">
                @foreach($resolvedMobileNav['items'] as $mobItem)
                    @if(!empty($mobItem['is_cta']))
                        <a href="{{ $mobItem['href'] }}"
                           aria-label="Create content"
                           class="flex flex-col items-center justify-center">
                            <span class="w-11 h-11 rounded-[13px] bg-primary hover:bg-primary-hover active:scale-95 text-[var(--color-on-primary)] inline-flex items-center justify-center transition-all">
                                <x-ui.icon name="plus" size="xl" stroke-width="2.2" />
                            </span>
                        </a>
                    @else
                        @php $mobActive = (bool) ($mobItem['active'] ?? false); @endphp
                        <a href="{{ $mobItem['href'] }}"
                           @if($mobActive) aria-current="page" @endif
                           class="flex flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium transition-colors {{ $mobActive ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#656982] dark:text-[#8E92A8]' }}">
                            <span class="relative w-10 h-7 rounded-full inline-flex items-center justify-center transition-colors {{ $mobActive ? 'bg-primary-soft dark:bg-primary/22' : '' }}">
                                <x-ui.icon :name="$mobItem['icon']" size="md" />
                                @if(!empty($mobItem['badge']))
                                    <span class="absolute -top-0.5 right-0.5 min-w-[15px] h-[15px] px-1 rounded-full text-[9px] font-semibold tabular-nums leading-none inline-flex items-center justify-center {{ ($mobItem['badge_tone'] ?? '') === 'danger' ? 'bg-[#D63151] text-white' : 'bg-primary text-[var(--color-on-primary)]' }}">
                                        {{ $mobItem['badge'] > 99 ? '99+' : $mobItem['badge'] }}
                                    </span>
                                @endif
                            </span>
                            <span class="truncate max-w-[68px]">{{ $mobItem['label'] }}</span>
                        </a>
                    @endif
                @endforeach

                @if(!empty($resolvedMobileNav['show_more']))
                    <button type="button"
                            @click.prevent="mobileNavOpen = true"
                            class="flex flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium text-[#656982] dark:text-[#8E92A8] cursor-pointer">
                        <span class="w-10 h-7 rounded-full inline-flex items-center justify-center">
                            <x-ui.icon name="menu" size="md" />
                        </span>
                        <span>More</span>
                    </button>
                @endif
            </div>
        </nav>
    @endif

    <!-- COMMAND SEARCH PALETTE (Ctrl+K) -->
    <template x-teleport="body">
        <div x-show="searchOpen"
             x-cloak
             @keydown.escape.window="if (searchOpen) closeSearch()"
             role="dialog"
             aria-modal="true"
             aria-label="Workspace search"
             class="fixed inset-0 z-50 flex items-start justify-center pt-[10vh] px-4 pb-6">
            <div class="fixed inset-0 bg-[#10111A]/50 dark:bg-black/80 backdrop-blur-[2px]" @click="closeSearch()"></div>

            <div class="relative z-10 w-full max-w-[560px] bg-white dark:bg-[#0E0F15] border border-[#E2E4F0] dark:border-[#262938] rounded-[16px] overflow-hidden"
                 style="box-shadow: var(--shadow-dialog);">
                <div class="flex items-center gap-3 px-4 h-[54px] border-b border-[#ECEDF5] dark:border-[#1E202B]">
                    <x-ui.icon name="search" size="md" class="text-[#686B84] dark:text-[#8E92A8]" />
                    <input type="text"
                           x-ref="cmdSearchInput"
                           x-model="searchQuery"
                           @input="runSearch($event.target.value)"
                           placeholder="Search posts, media, accounts, team or jump to..."
                           class="w-full bg-transparent text-[14px] text-[#141522] dark:text-[#F4F5FA] placeholder-[#70748B] focus:outline-none">
                    <button type="button"
                            @click.prevent="closeSearch()"
                            class="studio-kbd !text-[10.5px] cursor-pointer">
                        Esc
                    </button>
                </div>

                <div class="max-h-[380px] overflow-y-auto thin-scrollbar p-2.5 space-y-3">
                    <template x-if="!searchQuery.trim()">
                        <div class="space-y-1">
                            @if($hasCmdQuickJump)
                                <p class="px-2.5 py-1 text-[11px] font-medium uppercase tracking-[0.06em] text-[#6C7086] dark:text-[#7C8094]">Quick jump</p>
                                @if(!empty($navVis['content.create']))
                                    <a href="{{ route('content.create') }}" class="flex items-center justify-between px-3 py-2 rounded-[8px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-primary-soft dark:hover:bg-[#1B1C25] hover:text-primary dark:hover:text-primary-dark-text">
                                        <span class="flex items-center gap-2.5"><x-ui.icon name="plus" size="sm" class="text-primary-ink dark:text-primary-dark-text" />Create post in Content Studio</span>
                                        <span class="text-[11.5px] text-[#6C7086]">Create</span>
                                    </a>
                                @endif
                                @if(!empty($navVis['media.index']))
                                    <a href="{{ route('media.index') }}" class="flex items-center justify-between px-3 py-2 rounded-[8px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-primary-soft dark:hover:bg-[#1B1C25] hover:text-primary dark:hover:text-primary-dark-text">
                                        <span class="flex items-center gap-2.5"><x-ui.icon name="images" size="sm" class="text-[#5D6078] dark:text-[#A3A6B8]" />Open Media Library</span>
                                        <span class="text-[11.5px] text-[#6C7086]">Media</span>
                                    </a>
                                @endif
                                @if(!empty($navVis['calendar.index']))
                                    <a href="{{ route('calendar.index') }}" class="flex items-center justify-between px-3 py-2 rounded-[8px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-primary-soft dark:hover:bg-[#1B1C25] hover:text-primary dark:hover:text-primary-dark-text">
                                        <span class="flex items-center gap-2.5"><x-ui.icon name="calendar" size="sm" class="text-[#5D6078] dark:text-[#A3A6B8]" />Content Calendar</span>
                                        <span class="text-[11.5px] text-[#6C7086]">Schedule</span>
                                    </a>
                                @endif
                                @if(!empty($navVis['manage.blogs.index']))
                                    <a href="{{ route('manage.blogs.create') }}" class="flex items-center justify-between px-3 py-2 rounded-[8px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-primary-soft dark:hover:bg-[#1B1C25] hover:text-primary dark:hover:text-primary-dark-text">
                                        <span class="flex items-center gap-2.5"><x-ui.icon name="book-open" size="sm" class="text-[#5D6078] dark:text-[#A3A6B8]" />Write Blog Article</span>
                                        <span class="text-[11.5px] text-[#6C7086]">Website</span>
                                    </a>
                                @endif
                                @if(!empty($navVis['team.index']))
                                    <a href="{{ route('team.index') }}" class="flex items-center justify-between px-3 py-2 rounded-[8px] text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] hover:bg-primary-soft dark:hover:bg-[#1B1C25] hover:text-primary dark:hover:text-primary-dark-text">
                                        <span class="flex items-center gap-2.5"><x-ui.icon name="users" size="sm" class="text-[#5D6078] dark:text-[#A3A6B8]" />Team &amp; Roles</span>
                                        <span class="text-[11.5px] text-[#6C7086]">Access</span>
                                    </a>
                                @endif
                            @else
                                <p class="px-2.5 py-4 text-center text-[13px] text-[#5D6078] dark:text-[#A3A6B8]">No quick jumps available for your account.</p>
                            @endif
                        </div>
                    </template>

                    <template x-if="searchQuery.trim() && searchLoading">
                        <div class="py-8 text-center text-[13px] text-[#5D6078] dark:text-[#A3A6B8]">Searching workspace...</div>
                    </template>

                    <template x-if="searchQuery.trim() && !searchLoading && searchResults.length === 0">
                        <div class="py-8 text-center text-[13px] text-[#5D6078] dark:text-[#A3A6B8]">
                            No matches found for "<span class="font-medium text-[#1D1E2C] dark:text-white" x-text="searchQuery"></span>".
                        </div>
                    </template>

                    <template x-for="group in searchResults" :key="group.label">
                        <div class="space-y-1">
                            <p class="px-2.5 py-0.5 text-[11px] font-medium uppercase tracking-[0.06em] text-[#6C7086] dark:text-[#7C8094]" x-text="group.label"></p>
                            <template x-for="item in group.items" :key="item.href + item.title">
                                <a :href="item.href" class="flex items-center justify-between gap-2 px-3 py-2 rounded-[8px] text-[13px] hover:bg-primary-soft dark:hover:bg-[#1B1C25] transition-colors">
                                    <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA] truncate" x-text="item.title"></span>
                                    <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A3A6B8] shrink-0" x-text="item.meta"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <!-- HELP & SHORTCUTS MODAL -->
    <template x-teleport="body">
        <div x-show="helpOpen"
             x-cloak
             @keydown.escape.window="if (helpOpen) helpOpen = false"
             role="dialog"
             aria-modal="true"
             aria-label="Help and keyboard shortcuts"
             class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-[#1D1E2C]/45 dark:bg-black/75" @click="helpOpen = false"></div>
            <div class="relative z-10 w-full max-w-[420px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#22242E] rounded-[12px] p-5 space-y-4" style="box-shadow: var(--shadow-dialog);">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-[8px] bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center">
                            <x-ui.icon name="keyboard" size="sm" />
                        </span>
                        <div>
                            <h3 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]">Workspace shortcuts</h3>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">Navigate faster across your studio</p>
                        </div>
                    </div>
                    <button type="button" @click="helpOpen = false" class="btn-icon !w-8 !h-8" aria-label="Close help">
                        <x-ui.icon name="x" size="sm" />
                    </button>
                </div>
                <div class="space-y-1 text-[13px]">
                    <div class="flex items-center justify-between py-2.5 border-b border-[#ECEDF5] dark:border-[#1E202B]">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA]">Command search</span>
                        <kbd class="studio-kbd">Ctrl K</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2.5 border-b border-[#ECEDF5] dark:border-[#1E202B]">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA]">Toggle sidebar rail</span>
                        <kbd class="studio-kbd">Ctrl B</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2.5 border-b border-[#ECEDF5] dark:border-[#1E202B]">
                        <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA]">Close dialogs &amp; menus</span>
                        <kbd class="studio-kbd">Esc</kbd>
                    </div>
                    @if(!empty($navVis['settings.profile']))
                        <div class="flex items-center justify-between py-2.5">
                            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FA]">Account &amp; security</span>
                            <a href="{{ route('settings.profile') }}" class="text-primary-ink dark:text-primary-dark-text font-medium hover:underline">Open settings</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </template>

    <!-- GLOBAL ACCESSIBLE DIALOG (AppDialog) -->
    <template x-teleport="body">
        <div x-data="{
                open: false,
                title: '',
                message: '',
                type: 'info',
                confirmText: 'OK',
                cancelText: null,
                isConfirm: false,
                previousFocus: null,
                onConfirm: null,
                onCancel: null,
                close(confirmed) {
                    this.open = false;
                    const fn = confirmed ? this.onConfirm : this.onCancel;
                    if (fn) fn();
                    if (this.previousFocus && typeof this.previousFocus.focus === 'function') {
                        this.$nextTick(() => this.previousFocus.focus());
                    }
                }
             }"
             @app-dialog-open.window="
                open = true;
                title = $event.detail.title;
                message = $event.detail.message;
                type = $event.detail.type || 'info';
                confirmText = $event.detail.confirmText || 'OK';
                cancelText = $event.detail.cancelText;
                isConfirm = $event.detail.isConfirm;
                previousFocus = $event.detail.previousFocus;
                onConfirm = $event.detail.onConfirm;
                onCancel = $event.detail.onCancel;
                $nextTick(() => {
                    if ($refs.primaryBtn) $refs.primaryBtn.focus();
                });
             "
             @keydown.escape.window="if (open) { close(false); }"
             @keydown.tab="if (open && window.FocusTrap) { window.FocusTrap.trap($refs.appDialogPanel, $event); }"
             x-show="open"
             x-cloak
             role="dialog"
             aria-modal="true"
             class="fixed inset-0 w-screen h-[100dvh] z-50 flex items-center justify-center p-4 overflow-y-auto">

            <div class="fixed inset-0 bg-[#1D1E2C]/45 dark:bg-black/75 backdrop-blur-[1px]"
                 x-show="open"
                 x-transition:enter="ease-out duration-[160ms]"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-[120ms]"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="close(false)"></div>

            <div x-ref="appDialogPanel"
                 class="relative z-10 w-full sm:max-w-[430px] my-auto bg-white dark:bg-[#0D0E12] rounded-[12px] border border-[#E5E7F0] dark:border-[#22242E] p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto safe-bottom"
                 style="box-shadow: var(--shadow-dialog);"
                 x-show="open"
                 x-transition:enter="ease-out duration-[180ms]"
                 x-transition:enter-start="opacity-0 translate-y-2 sm:scale-[0.98]"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-[120ms]"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-2 sm:scale-[0.98]">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-[10px] shrink-0 flex items-center justify-center"
                         :class="{
                            'bg-[#FDECEF] dark:bg-rose-500/20 text-[#D63151] dark:text-rose-400': type === 'danger' || type === 'error',
                            'bg-[#E6F6EF] dark:bg-emerald-500/20 text-[#00865A] dark:text-emerald-400': type === 'success',
                            'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text': type === 'info',
                            'bg-[#FEF5E7] dark:bg-amber-500/20 text-[#B45309] dark:text-amber-300': type === 'warning'
                         }">
                        <template x-if="type === 'danger' || type === 'error'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></template>
                        <template x-if="type === 'success'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg></template>
                        <template x-if="type === 'warning'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></template>
                        <template x-if="type === 'info'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></template>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]" x-text="title"></h3>
                        <p class="text-[13.5px] text-[#5D6078] dark:text-[#A3A6B8] mt-1 leading-relaxed" x-text="message"></p>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
                    <template x-if="isConfirm && cancelText">
                        <button type="button" @click="close(false)" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto" x-text="cancelText"></button>
                    </template>
                    <template x-if="isConfirm && type === 'danger'">
                        <button x-ref="primaryBtn"
                                type="button"
                                data-hold-confirm
                                data-hold-duration="800"
                                data-hold-active="Keep holding..."
                                data-hold-done="Confirmed"
                                @hold-confirmed="close(true)"
                                class="btn-base ui-hold-btn btn-danger btn-mobile-touch w-full sm:w-auto">
                            <span class="ui-hold-fill" aria-hidden="true"></span>
                            <span class="relative z-10 inline-flex items-center gap-1.5 pointer-events-none">
                                <span class="ui-hold-label" x-text="'Hold to ' + (confirmText || 'confirm').toLowerCase()"></span>
                                <span class="ui-hold-timer text-[11px] font-mono tabular-nums opacity-85 empty:hidden"></span>
                            </span>
                        </button>
                    </template>
                    <template x-if="!isConfirm || type !== 'danger'">
                        <button x-ref="primaryBtn" type="button" @click="close(true)" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto" x-text="confirmText"></button>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <!-- GLOBAL TOAST CONTAINER -->
    <div x-data="{ toasts: [] }"
         @app-toast.window="
            const toast = $event.detail;
            toasts.push(toast);
            const timeout = toast.type === 'error' ? 7000 : 4200;
            setTimeout(() => { toasts = toasts.filter(t => t.id !== toast.id) }, timeout);
         "
         aria-live="polite"
         aria-atomic="true"
         class="fixed bottom-20 inset-x-4 md:bottom-auto md:left-auto md:top-5 md:right-5 z-50 space-y-2 pointer-events-none md:w-[360px]">
        <template x-for="t in toasts" :key="t.id">
            <div class="pointer-events-auto p-3.5 rounded-[10px] border flex items-start justify-between gap-3 text-[13px] bg-white dark:bg-[#0D0E12]"
                 style="box-shadow: var(--shadow-dropdown);"
                 x-transition:enter="transition ease-out duration-[180ms]"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-[140ms]"
                 x-transition:leave-start="opacity-100 translate-y-0"
                 x-transition:leave-end="opacity-0 -translate-y-1"
                 :class="{
                    'border-primary-border dark:border-primary/40 text-[#1D1E2C] dark:text-[#F4F5FA]': t.type === 'info',
                    'border-[#00865A]/30 dark:border-emerald-500/35 text-[#1D1E2C] dark:text-[#F4F5FA]': t.type === 'success',
                    'border-[#D63151]/35 dark:border-rose-500/35 text-[#1D1E2C] dark:text-[#F4F5FA]': t.type === 'error',
                    'border-[#B45309]/35 dark:border-amber-500/35 text-[#1D1E2C] dark:text-[#F4F5FA]': t.type === 'warning'
                 }">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span class="w-6 h-6 rounded-[6px] flex items-center justify-center shrink-0 mt-0.5"
                          :class="{
                             'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text': t.type === 'info',
                             'bg-[#E6F6EF] dark:bg-emerald-500/20 text-[#00865A] dark:text-emerald-400': t.type === 'success',
                             'bg-[#FDECEF] dark:bg-rose-500/20 text-[#D63151] dark:text-rose-400': t.type === 'error',
                             'bg-[#FEF5E7] dark:bg-amber-500/20 text-[#B45309] dark:text-amber-300': t.type === 'warning'
                          }">
                        <template x-if="t.type === 'success'"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></template>
                        <template x-if="t.type === 'error'"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></template>
                        <template x-if="t.type === 'warning'"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></template>
                        <template x-if="t.type === 'info'"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg></template>
                    </span>
                    <div class="min-w-0">
                        <span x-show="t.title" x-text="t.title" class="font-medium block text-[#1D1E2C] dark:text-[#F4F5FA]"></span>
                        <span x-text="t.message" class="text-[#5D6078] dark:text-[#A3A6B8] font-normal block leading-snug"></span>
                    </div>
                </div>
                <button type="button" @click="toasts = toasts.filter(item => item.id !== t.id)" aria-label="Dismiss notification" class="text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#1D1E2C] dark:hover:text-white p-1 rounded-[6px] hover:bg-[#F9FAFD] dark:hover:bg-[#1B1C25] shrink-0">
                    <x-ui.icon name="x" size="sm" />
                </button>
            </div>
        </template>
    </div>

    @stack('scripts')
</body>
</html>
