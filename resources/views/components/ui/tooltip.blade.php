@props([
    'text',
    'position' => 'top', // top | bottom
])

@php
    $posClass = $position === 'bottom'
        ? 'top-full mt-2 left-1/2 -translate-x-1/2'
        : 'bottom-full mb-2 left-1/2 -translate-x-1/2';
@endphp

<span class="relative inline-flex items-center group/tip"
      x-data="{ tipOpen: false }"
      @click.outside="tipOpen = false"
      @keydown.escape.window="tipOpen = false">
    <span @click="tipOpen = !tipOpen" class="inline-flex items-center">
        {{ $slot }}
    </span>
    <span role="tooltip"
          :class="tipOpen ? 'opacity-100 pointer-events-auto scale-100' : 'opacity-0 pointer-events-none scale-95 group-hover/tip:opacity-100 group-focus-within/tip:opacity-100 group-hover/tip:scale-100 group-focus-within/tip:scale-100'"
          class="transition-[opacity,transform] duration-150 absolute {{ $posClass }} z-50 w-max max-w-[230px] px-2.5 py-1.5 rounded-[7px] bg-[#1D1E2C] dark:bg-[#18181F] text-white border border-transparent dark:border-[#2C2C36] text-[11.5px] font-medium leading-snug text-center shadow-md">
        {{ $text }}
    </span>
</span>
