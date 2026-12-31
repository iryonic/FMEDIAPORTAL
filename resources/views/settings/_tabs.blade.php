@php
    $tabUser = auth()->user();
    $isSuperAdmin = $tabUser->hasRole('Super Admin');
    $isAdminOrHigher = $tabUser->hasAnyRole(['Super Admin', 'Admin']);

    $failedNavCount = 0;
    $oauthReadyLabel = null;
    $r2EnabledNav = false;
    if ($isSuperAdmin) {
        $failedNavCount = \App\Models\PublishingJob::where('status', 'failed')->count();
        $r2EnabledNav = (bool) app(\App\Services\Social\R2StorageManager::class)->isActive();
        $allSlugs = \App\Models\SocialPlatform::pluck('slug');
        $readySlugs = 0;
        foreach ($allSlugs as $sl) {
            $c = \App\Models\SystemSetting::get('oauth_' . $sl, []);
            if (is_array($c) && !empty($c['client_id']) && !empty($c['client_secret'])) {
                $readySlugs++;
            }
        }
        $oauthReadyLabel = $allSlugs->count() > 0 ? "{$readySlugs}/{$allSlugs->count()}" : null;
    }

    $settingsLinks = [
        [
            'group' => 'Personal',
            'route' => 'settings.profile',
            'icon' => 'user-check',
            'label' => 'Account & security',
            'keywords' => 'profile avatar photo password sessions export appearance dark theme motion sidebar timezone',
            'badge' => null,
            'badgeTone' => 'neutral',
            'show' => true,
        ],
        [
            'group' => 'Editorial & Alerts',
            'route' => 'settings.content',
            'icon' => 'hash',
            'label' => 'Categories & templates',
            'keywords' => 'tags hashtags captions templates upload policy carousel alt text default format',
            'badge' => null,
            'badgeTone' => 'neutral',
            'show' => $isAdminOrHigher,
        ],
        [
            'group' => 'Editorial & Alerts',
            'route' => 'settings.notifications',
            'icon' => 'bell-ring',
            'label' => 'Workspace alerts',
            'keywords' => 'notifications email digest quiet hours webhook slack discord test escalation',
            'badge' => null,
            'badgeTone' => 'neutral',
            'show' => $isAdminOrHigher,
        ],
        [
            'group' => 'Administration',
            'route' => 'settings.general',
            'icon' => 'sliders',
            'label' => 'General & policy',
            'keywords' => 'brand color theme company timezone date clock login lockout approval banner landing',
            'badge' => null,
            'badgeTone' => 'neutral',
            'show' => $isSuperAdmin,
        ],
        [
            'group' => 'Administration',
            'route' => 'settings.integrations',
            'icon' => 'key-round',
            'label' => 'OAuth credentials',
            'keywords' => 'api keys secret instagram facebook youtube linkedin twitter tiktok whatsapp threads callback',
            'badge' => $oauthReadyLabel,
            'badgeTone' => 'neutral',
            'show' => $isSuperAdmin,
        ],
        [
            'group' => 'Administration',
            'route' => 'settings.storage',
            'icon' => 'hard-drive',
            'label' => 'Cloud storage (R2)',
            'keywords' => 'cloudflare bucket s3 cdn quota purge migrate cors',
            'badge' => $isSuperAdmin ? ($r2EnabledNav ? 'R2' : 'Local') : null,
            'badgeTone' => $r2EnabledNav ? 'success' : 'neutral',
            'show' => $isSuperAdmin,
        ],
        [
            'group' => 'Administration',
            'route' => 'settings.system',
            'icon' => 'activity',
            'label' => 'Diagnostics',
            'keywords' => 'health php extensions disk cache queue failed jobs ffmpeg logs',
            'badge' => $failedNavCount > 0 ? (string) $failedNavCount : null,
            'badgeTone' => 'danger',
            'show' => $isSuperAdmin,
        ],
    ];
    $visibleLinks = array_values(array_filter($settingsLinks, fn ($i) => $i['show']));
    $activeLink = collect($visibleLinks)->first(fn ($i) => request()->routeIs($i['route'])) ?? $visibleLinks[0];
    $groupedLinks = collect($visibleLinks)->groupBy('group');
@endphp

<!-- Settings Sub-Navigation (mobile selector / tablet pill strip / desktop sticky searchable rail) -->
<aside class="w-full xl:w-64 shrink-0 xl:sticky xl:top-20"
       aria-label="Settings navigation"
       x-data="settingsNav"
       @keydown.escape.window="navMenuOpen = false">

    <!-- Mobile (< md) Dropdown Selector -->
    <div class="md:hidden relative">
        <button type="button"
                @click="navMenuOpen = !navMenuOpen"
                :aria-expanded="navMenuOpen.toString()"
                class="w-full min-h-[48px] px-3.5 py-2 rounded-[10px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] flex items-center justify-between gap-3 text-left transition-colors"
                :class="navMenuOpen ? 'border-primary ring-2 ring-primary-border/40' : ''">
            <span class="flex items-center gap-3 min-w-0">
                <span class="w-8 h-8 rounded-[8px] bg-primary-soft text-primary-ink dark:text-primary-dark-text border border-primary-border/70 flex items-center justify-center shrink-0">
                    <x-ui.icon :name="$activeLink['icon']" class="w-4 h-4" />
                </span>
                <span class="min-w-0">
                    <span class="text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA] block leading-none">{{ $activeLink['group'] }}</span>
                    <span class="text-[13.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate block mt-1">{{ $activeLink['label'] }}</span>
                </span>
            </span>
            <x-ui.icon name="chevrons-up-down" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1B5] shrink-0" />
        </button>

        <div x-show="navMenuOpen"
             x-cloak
             @click.outside="navMenuOpen = false"
             x-transition:enter="ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="absolute left-0 right-0 mt-1.5 z-30 bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] rounded-[10px] p-2 space-y-2"
             style="box-shadow: var(--shadow-dropdown);">
            @foreach($groupedLinks as $grp => $items)
                <div class="space-y-0.5">
                    <span class="block px-2.5 pt-1 text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA]">{{ $grp }}</span>
                    @foreach($items as $item)
                        @php $isCur = request()->routeIs($item['route']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="min-h-[40px] px-3 rounded-[8px] flex items-center justify-between gap-2 text-[13px] transition-colors {{ $isCur ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#1D1E2C] dark:text-[#F4F5FF] hover:bg-[#F9F9FE] dark:hover:bg-[#14151C]' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <x-ui.icon :name="$item['icon']" class="w-4 h-4 shrink-0 {{ $isCur ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]' }}" />
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                            @if($isCur)
                                <x-ui.icon name="check" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text shrink-0" />
                            @elseif($item['badge'])
                                <span class="px-1.5 py-0.5 rounded-[5px] text-[10.5px] font-semibold tabular-nums {{ $item['badgeTone'] === 'danger' ? 'bg-[#FEF3F2] dark:bg-[#2C0B0E] text-[#D92D20] dark:text-[#F87171]' : ($item['badgeTone'] === 'success' ? 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' : 'bg-[#F4F5FA] dark:bg-[#181922] text-[#5D6078] dark:text-[#A1A1B5]') }}">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    <!-- Tablet (md to < xl) Horizontal Scrollable Pill Strip -->
    <nav class="hidden md:flex xl:hidden items-center gap-1.5 overflow-x-auto no-scrollbar p-1.5 hub-card">
        @foreach($visibleLinks as $item)
            @php $isCur = request()->routeIs($item['route']); @endphp
            <a href="{{ route($item['route']) }}"
               class="min-h-[36px] px-3 rounded-[8px] inline-flex items-center gap-2 text-[12.5px] whitespace-nowrap shrink-0 transition-colors border {{ $isCur ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text border-primary-border font-semibold' : 'border-transparent text-[#5D6078] dark:text-[#A1A1B5] hover:text-[#1D1E2C] dark:hover:text-[#F4F5FF] hover:bg-[#F7F8FC] dark:hover:bg-[#14151C] font-medium' }}">
                <x-ui.icon :name="$item['icon']" class="w-3.5 h-3.5 shrink-0 {{ $isCur ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#8E92A6]' }}" />
                <span>{{ $item['label'] }}</span>
                @if($item['badge'])
                    <span class="px-1.5 py-0.5 rounded-[5px] text-[10px] font-semibold tabular-nums leading-none {{ $item['badgeTone'] === 'danger' ? 'bg-[#FEF3F2] dark:bg-[#2C0B0E] text-[#D92D20] dark:text-[#F87171]' : ($item['badgeTone'] === 'success' ? 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' : 'bg-white dark:bg-[#181922] text-[#5D6078] dark:text-[#A1A1B5] border border-[#E5E7F0] dark:border-[#26262C]') }}">{{ $item['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <!-- Desktop (xl+) Sticky Searchable Preferences Rail -->
    <nav class="hidden xl:flex flex-col gap-1 p-2.5 hub-card">
        <div class="relative mb-1.5">
            <x-ui.icon name="search" class="w-3.5 h-3.5 text-[#8E92A6] pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2" />
            <input type="text"
                   x-model="q"
                   placeholder="Filter settings..."
                   aria-label="Filter settings sections"
                   class="w-full h-8 pl-8 pr-7 rounded-[7px] bg-[#F7F8FC] dark:bg-[#12131A] border border-[#E5E7F0] dark:border-[#242632] text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] placeholder:text-[#8E92A6] focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
            <button type="button"
                    x-show="q.length > 0"
                    x-cloak
                    @click="q = ''"
                    aria-label="Clear filter"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-[#8E92A6] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer">
                <x-ui.icon name="x" class="w-3.5 h-3.5" />
            </button>
        </div>

        @foreach($groupedLinks as $grp => $items)
            <div class="flex flex-col gap-0.5">
                <span class="px-2.5 {{ $loop->first ? 'pt-0.5 pb-1' : 'pt-3 pb-1' }} text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA]">{{ $grp }}</span>
                @foreach($items as $item)
                    @php
                        $isCur = request()->routeIs($item['route']);
                        $matchHay = strtolower($item['label'] . ' ' . $item['group'] . ' ' . $item['keywords']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       data-setting-link
                       data-hay="{{ $matchHay }}"
                       x-show="matches('{{ $matchHay }}')"
                       class="min-h-[38px] px-2.5 flex items-center justify-between gap-2 rounded-[8px] text-[13px] transition-colors border {{ $isCur ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold border-primary-border' : 'text-[#4C4F67] dark:text-[#B0B4C8] font-medium hover:text-[#1D1E2C] dark:hover:text-[#F4F5FF] hover:bg-[#F7F8FC] dark:hover:bg-[#14151C] border-transparent' }}">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <x-ui.icon :name="$item['icon']" class="w-4 h-4 shrink-0 {{ $isCur ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#8E92A6]' }}" />
                            <span class="truncate">{{ $item['label'] }}</span>
                        </span>
                        @if($item['badge'])
                            <span class="px-1.5 py-0.5 rounded-[5px] text-[10.5px] font-semibold tabular-nums leading-none shrink-0 {{ $item['badgeTone'] === 'danger' ? 'bg-[#FEF3F2] dark:bg-[#2C0B0E] text-[#D92D20] dark:text-[#F87171]' : ($item['badgeTone'] === 'success' ? 'bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399]' : 'bg-[#F4F5FA] dark:bg-[#181922] text-[#5D6078] dark:text-[#A1A1B5]') }}">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach

        <p x-show="q.trim().length > 0 && Array.from($el.parentElement.querySelectorAll('a[data-setting-link]')).every(a => !matches(a.dataset.hay))"
           x-cloak
           class="px-2.5 py-3 text-[12px] text-[#686B84] dark:text-[#8E93AA] text-center">No matching settings.</p>
    </nav>
</aside>
