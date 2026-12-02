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

<label for="{{ $id }}" class="flex items-start justify-between gap-4 p-3.5 sm:p-4 rounded-[12px] border border-[#E4E4E7] bg-white hover:bg-[#FFFBEB]/60 transition-colors cursor-pointer {{ $disabled ? 'opacity-60 cursor-not-allowed' : '' }}">
    <div class="min-w-0">
        <span class="text-[14px] font-medium text-[#111114] block">{{ $label }}</span>
        @if($description)
            <span class="text-[12px] text-[#52525B] block mt-0.5">{{ $description }}</span>
        @endif
    </div>

    <div class="relative inline-flex items-center shrink-0 pt-0.5">
        <input type="checkbox"
               id="{{ $id }}"
               name="{{ $name }}"
               value="{{ $value }}"
               {{ $checked ? 'checked' : '' }}
               {{ $disabled ? 'disabled' : '' }}
               {{ $attributes->except(['id', 'class']) }}
               class="sr-only peer">
        <div class="w-11 h-6 bg-[#D4D4D8] rounded-full peer peer-focus-visible:ring-2 peer-focus-visible:ring-[#111114] peer-focus-visible:ring-offset-2 peer-checked:bg-[#FFD426] transition-colors duration-[180ms]"></div>
        <div class="absolute left-0.5 top-1 w-5 h-5 bg-white rounded-full shadow-xs border border-[#E4E4E7] transition-transform duration-[180ms] peer-checked:translate-x-5 peer-checked:border-[#111114]"></div>
    </div>
</label>
