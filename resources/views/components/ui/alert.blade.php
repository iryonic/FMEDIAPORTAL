@props([
    'type' => 'info', // info | success | warning | danger
    'title' => null,
    'dismissible' => false,
])

@php
    [$wrapClass, $iconName, $iconClass] = match ($type) {
        'success' => ['bg-[#E8F7F0] dark:bg-emerald-500/15 border-[#00865A]/25 dark:border-emerald-500/30 text-[#1D1E2C] dark:text-[#F4F4F6]', 'check-circle-2', 'text-[#00865A] dark:text-emerald-400'],
        'warning' => ['bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 dark:border-amber-500/30 text-[#1D1E2C] dark:text-[#F4F4F6]', 'alert-triangle', 'text-[#B45309] dark:text-amber-300'],
        'danger' => ['bg-[#FEF2F2] dark:bg-rose-500/15 border-[#D92D20]/25 dark:border-rose-500/30 text-[#1D1E2C] dark:text-[#F4F4F6]', 'alert-circle', 'text-[#D92D20] dark:text-rose-400'],
        default => ['bg-primary-soft dark:bg-primary/15 border-primary-border dark:border-primary/35 text-[#1D1E2C] dark:text-[#F4F4F6]', 'info', 'text-primary-ink dark:text-primary-dark-text'],
    };
@endphp

<div x-data="{ open: true }"
     x-show="open"
     role="status"
     {{ $attributes->merge(['class' => "p-3.5 rounded-[8px] border flex items-start justify-between gap-3 text-[13px] {$wrapClass}"]) }}>
    <div class="flex items-start gap-2.5 min-w-0">
        <x-ui.icon :name="$iconName" class="w-4 h-4 shrink-0 mt-0.5 {{ $iconClass }}" />
        <div class="min-w-0">
            @if($title)
                <span class="font-medium block text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $title }}</span>
            @endif
            <div class="leading-snug text-[#5D6078] dark:text-[#A1A1AA] font-normal">{{ $slot }}</div>
        </div>
    </div>

    @if($dismissible)
        <button type="button" @click="open = false" class="p-1.5 rounded-[6px] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white hover:bg-black/5 dark:hover:bg-white/10 shrink-0" aria-label="Dismiss">
            <x-ui.icon name="x" class="w-3.5 h-3.5" />
        </button>
    @endif
</div>
