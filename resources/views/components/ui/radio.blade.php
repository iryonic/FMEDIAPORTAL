@props([
    'label' => null,
    'description' => null,
    'disabled' => false,
    'wrapperClass' => '',
])

@php
    $isDisabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN);
    $hasLabel = filled($label) || filled($description) || trim($slot) !== '';
@endphp

<label {{ $attributes->only(['title', 'style']) }}
       class="inline-flex {{ $hasLabel ? 'items-start' : 'items-center' }} gap-2.5 cursor-pointer select-none {{ $isDisabled ? 'opacity-55 cursor-not-allowed' : '' }} {{ $wrapperClass }}">
    <input type="radio"
           @if($isDisabled) disabled @endif
           {{ $attributes->except(['class', 'title', 'style'])->merge(['class' => 'mt-0.5 accent-primary']) }}>
    @if($hasLabel)
        <span class="min-w-0 flex-1 leading-snug">
            @if($label)
                <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $label }}</span>
            @elseif(trim($slot) !== '')
                <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $slot }}</span>
            @endif
            @if($description)
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block mt-0.5">{{ $description }}</span>
            @endif
        </span>
    @endif
</label>
