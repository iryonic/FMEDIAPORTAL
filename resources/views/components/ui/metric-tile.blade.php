@props([
    'label',
    'value' => null,
    'xText' => null,
    'dot' => 'bg-[#5D6078]',
    'href' => null,
    'active' => false,
    'meta' => null,
])

@php
    $baseClass = 'group relative rounded-[10px] border px-3.5 py-2.5 transition-all flex flex-col justify-between min-w-0 '
        . ($active
            ? 'bg-primary-soft dark:bg-primary/20 border-primary dark:border-primary text-primary-ink dark:text-primary-dark-text'
            : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary-border dark:hover:border-[#30303A] hover:bg-[#F9F9FE] dark:hover:bg-[#121215] text-[#1D1E2C] dark:text-[#F4F4F6]');
@endphp

@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClass]) }}>
@else
<div {{ $attributes->merge(['class' => $baseClass]) }}>
@endif
    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium truncate {{ $active ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]' }}">
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dot }}" aria-hidden="true"></span>
        <span class="truncate">{{ $label }}</span>
    </span>
    <div class="flex items-baseline justify-between gap-2 mt-1">
        @if($xText)
            <span class="text-[19px] font-semibold tracking-tight tabular-nums leading-none text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="{{ $xText }}">{{ $value ?? '0' }}</span>
        @else
            <span class="text-[19px] font-semibold tracking-tight tabular-nums leading-none text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $value }}</span>
        @endif
        @if($meta)
            <span class="text-[12px] font-normal truncate text-[#5D6078] dark:text-[#A1A1AA]">{{ $meta }}</span>
        @endif
    </div>
@if($href)
</a>
@else
</div>
@endif
