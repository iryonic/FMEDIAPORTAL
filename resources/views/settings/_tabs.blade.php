@php
    $tabUser = auth()->user();
    $roleLabel = $tabUser->getRoleNames()->first() ?? 'Member';
    $isSuperAdmin = $tabUser->hasRole('Super Admin');
    $isAdminOrHigher = $tabUser->hasAnyRole(['Super Admin', 'Admin']);
@endphp

<div class="pb-3 border-b border-[#E4E4E7] mb-6">
    <nav class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0" aria-label="Settings navigation">
        <a href="{{ route('settings.profile') }}"
           class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.profile') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
            <i data-lucide="user-check" class="w-4 h-4"></i>
            <span>Account & security</span>
        </a>

        @if($isAdminOrHigher)
            <a href="{{ route('settings.content') }}"
               class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.content') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
                <i data-lucide="hash" class="w-4 h-4"></i>
                <span>Categories & templates</span>
            </a>

            <a href="{{ route('settings.notifications') }}"
               class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.notifications') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
                <i data-lucide="bell-ring" class="w-4 h-4"></i>
                <span>Workspace alerts</span>
            </a>
        @endif

        @if($isSuperAdmin)
            <a href="{{ route('settings.general') }}"
               class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.general') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
                <i data-lucide="sliders" class="w-4 h-4"></i>
                <span>General & policy</span>
            </a>

            <a href="{{ route('settings.integrations') }}"
               class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.integrations') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
                <i data-lucide="key-round" class="w-4 h-4"></i>
                <span>OAuth credentials</span>
            </a>

            <a href="{{ route('settings.storage') }}"
               class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.storage') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
                <i data-lucide="hard-drive" class="w-4 h-4"></i>
                <span>Cloud storage (R2)</span>
            </a>

            <a href="{{ route('settings.system') }}"
               class="min-h-[38px] px-3.5 inline-flex items-center gap-2 rounded-[10px] text-[13px] font-medium shrink-0 transition-colors {{ request()->routeIs('settings.system') ? 'bg-[#FFD426] text-[#111114] font-semibold' : 'text-[#52525B] hover:bg-[#ECECEE] hover:text-[#111114]' }}">
                <i data-lucide="activity" class="w-4 h-4"></i>
                <span>Diagnostics</span>
            </a>
        @endif
    </nav>
</div>
