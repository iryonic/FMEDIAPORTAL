@props([
    'label',
    'value',
    'context' => null,
    'icon' => 'bar-chart-2',
    'tone' => 'primary', // primary | dark | neutral | success | warning | danger | info
    'href' => null,
])

@php
    $iconTone = match ($tone) {
        'dark' => 'bg-[#1D1E2C] dark:bg-[#1B1B22] text-white border-[#1D1E2C] dark:border-[#2C2C35]',
        'success' => 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400 border-[#00865A]/20 dark:border-emerald-500/30',
        'warning' => 'bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300 border-[#B45309]/20 dark:border-amber-500/30',
        'danger' => 'bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400 border-[#D92D20]/20 dark:border-rose-500/30',
        'info' => 'bg-[#EFF6FF] dark:bg-sky-500/15 text-[#1D4ED8] dark:text-sky-400 border-[#1D4ED8]/20 dark:border-sky-500/30',
        'primary' => 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text border-primary-border dark:border-primary/35',
        default => 'bg-[#F9F9FE] dark:bg-[#141418] text-[#1D1E2C] dark:text-[#F4F4F6] border-[#E5E7F0] dark:border-[#22222A]',
    };

    $contextTone = match ($tone) {
        'success' => 'text-[#00865A] dark:text-emerald-400',
        'warning' => 'text-[#B45309] dark:text-amber-300',
        'danger' => 'text-[#D92D20] dark:text-rose-400',
        'primary' => 'text-primary-ink dark:text-primary-dark-text',
        default => 'text-[#5D6078] dark:text-[#A1A1AA]',
    };
@endphp

@if($href)
<a href="{{ $href }}" class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-3 block group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35">
@else
<div class="hub-card p-4 sm:p-5 flex flex-col justify-between gap-3">
@endif
    <div class="flex items-center justify-between gap-3">
        <span class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] leading-snug">
            {{ $label }}
        </span>
        <div class="w-8 h-8 rounded-[8px] border shrink-0 flex items-center justify-center {{ $iconTone }}">
            <x-ui.icon :name="$icon" class="w-4 h-4" />
        </div>
    </div>

    <div>
        <div class="text-[24px] sm:text-[26px] font-semibold tracking-[-0.025em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-none tabular-nums">
            {{ $value }}
        </div>
        @if($context)
            <div class="text-[12px] font-medium mt-2 {{ $contextTone }}">
                {{ $context }}
            </div>
        @elseif($slot->isNotEmpty())
            <div class="text-[12px] font-medium mt-2 {{ $contextTone }}">
                {{ $slot }}
            </div>
        @endif
    </div>
@if($href)
</a>
@else
</div>
@endif
