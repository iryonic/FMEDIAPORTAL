@props([
    'action',
    'searchName' => 'search',
    'searchValue' => null,
    'searchPlaceholder' => 'Search...',
    'resetHref' => null,
    'clearUrl' => null,
    'hasActiveFilter' => false,
])

@php
    $resolvedVal = $searchValue ?? request($searchName);
    $effectiveResetHref = $resetHref ?? $clearUrl;
@endphp

<form action="{{ $action }}" method="GET" {{ $attributes->merge(['class' => 'hub-card p-2.5 sm:p-3 flex flex-col lg:flex-row lg:items-center gap-2.5']) }}>
    {{ $hidden ?? '' }}

    <div class="relative flex-1 min-w-0 lg:min-w-[240px]" x-data="{ val: {{ json_encode((string) $resolvedVal) }} }">
        <x-ui.icon name="search" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input type="text"
               name="{{ $searchName }}"
               x-model="val"
               aria-label="{{ $searchPlaceholder }}"
               class="form-input min-h-[38px] pl-9 pr-8 bg-[#F9F9FE] dark:bg-[#121215] focus:bg-white dark:focus:bg-[#16161C]"
               placeholder="{{ $searchPlaceholder }}">
        <button type="button"
                x-show="val && val.length > 0"
                x-cloak
                @click="val = ''; $nextTick(() => $el.closest('form').submit())"
                aria-label="Clear search"
                class="absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-[6px] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white hover:bg-[#F4F5FF] dark:hover:bg-[#1B1B22] inline-flex items-center justify-center">
            <x-ui.icon name="x" class="w-3.5 h-3.5" />
        </button>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        {{ $slot }}

        <button type="submit" class="btn-base btn-secondary btn-sm shrink-0">
            <x-ui.icon name="sliders-horizontal" class="w-3.5 h-3.5 text-primary-ink dark:text-primary-dark-text" />
            <span>Apply</span>
        </button>

        @if($effectiveResetHref && ($hasActiveFilter || request()->filled($searchName) || $clearUrl))
            <a href="{{ $effectiveResetHref }}" class="btn-base btn-ghost btn-sm shrink-0 !text-primary dark:!text-primary-dark-text">
                <x-ui.icon name="rotate-ccw" class="w-3.5 h-3.5" />
                <span>Reset</span>
            </a>
        @endif
    </div>
</form>
