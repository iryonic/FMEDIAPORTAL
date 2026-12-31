@props([
    'name',
    'label',
    'description' => null,
    'checked' => false,
    'disabled' => false,
    'value' => '1',
])

@php
    $id = $attributes->get('id', 'toggle-' . str_replace(['[', ']', '.'], '-', $name));
@endphp

<label for="{{ $id }}" class="flex items-start justify-between gap-4 p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:bg-[#F9F9FE] dark:hover:bg-[#121215] hover:border-primary-border dark:hover:border-[#30303A] transition-colors cursor-pointer {{ $disabled ? 'opacity-60 cursor-not-allowed' : '' }}">
    <div class="min-w-0">
        <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $label }}</span>
        @if($description)
            <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block mt-0.5 leading-snug">{{ $description }}</span>
        @endif
    </div>

    <div class="relative inline-flex items-center shrink-0">
        <input type="checkbox"
               id="{{ $id }}"
               name="{{ $name }}"
               value="{{ $value }}"
               @if($checked) checked @endif
               @if($disabled) disabled @endif
               class="sr-only peer"
               {{ $attributes->except(['class', 'id']) }}>
        <div class="ui-toggle-track overflow-hidden w-11 h-6 bg-[#D4D7E5] dark:bg-[#27272F] rounded-full peer peer-focus-visible:ring-3 peer-focus-visible:ring-primary/30 peer-checked:bg-primary dark:peer-checked:bg-primary transition-colors duration-200 relative after:content-[''] after:absolute after:top-[3px] after:left-[3px] after:w-[18px] after:h-[18px] after:bg-white after:rounded-full after:shadow-xs peer-checked:after:translate-x-5"></div>
    </div>
</label>
