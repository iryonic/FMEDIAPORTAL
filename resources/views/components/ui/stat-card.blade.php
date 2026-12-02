@props([
    'label',
    'value',
    'context' => null,
    'icon' => 'bar-chart-2',
    'tone' => 'primary', // primary (yellow) | dark (black) | neutral | success | warning | danger
    'href' => null,
])

@php
    $iconToneClasses = match ($tone) {
        'dark' => 'bg-[#111114] text-[#FFD426]',
        'success' => 'bg-[#ECFDF5] text-[#15803D]',
        'warning' => 'bg-[#FEF9C3] text-[#A16207]',
        'danger' => 'bg-[#FEF2F2] text-[#DC2626]',
        'neutral' => 'bg-[#F4F4F5] text-[#111114]',
        default => 'bg-[#FFD426] text-[#111114]',
    };

    $contextToneClasses = match ($tone) {
        'success' => 'text-[#15803D]',
        'warning' => 'text-[#A16207]',
        'danger' => 'text-[#DC2626]',
        default => 'text-[#52525B]',
    };
@endphp

@if($href)
<a href="{{ $href }}" class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-3 block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#111114]">
@else
<div class="hub-card p-4 sm:p-5 flex flex-col justify-between gap-3">
@endif
    <div class="flex items-start justify-between gap-3">
        <span class="text-[12px] font-medium text-[#52525B] leading-snug">{{ $label }}</span>
        <div class="w-9 h-9 rounded-[10px] shrink-0 flex items-center justify-center {{ $iconToneClasses }}">
            <i data-lucide="{{ $icon }}" class="w-[18px] h-[18px]"></i>
        </div>
    </div>

    <div>
        <div class="text-2xl sm:text-[28px] font-semibold tracking-tight text-[#111114] leading-tight tabular-nums">
            {{ $value }}
        </div>
        @if($context)
        <div class="text-[12px] font-medium mt-1.5 flex items-center gap-1.5 {{ $contextToneClasses }}">
            {{ $context }}
        </div>
        @elseif($slot->isNotEmpty())
        <div class="text-[12px] font-medium mt-1.5 {{ $contextToneClasses }}">
            {{ $slot }}
        </div>
        @endif
    </div>
@if($href)
</a>
@else
</div>
@endif
