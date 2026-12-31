@props([
    'show',
    'title',
    'subtitle' => null,
    'size' => 'md', // sm | md | lg
    'close' => null,
])

@php
    $widthClass = match ($size) {
        'sm' => 'sm:max-w-[380px]',
        'lg' => 'sm:max-w-[640px]',
        default => 'sm:max-w-[480px]',
    };
    $closeExpr = $close ?? "{$show} = false";
@endphp

<template x-teleport="body">
    <div x-show="{{ $show }}"
         x-cloak
         @keydown.escape.window="if ({{ $show }}) { {{ $closeExpr }}; }"
         @keydown.tab="if ({{ $show }} && window.FocusTrap) { window.FocusTrap.trap($refs.drawerPanel, $event); }"
         role="dialog"
         aria-modal="true"
         aria-label="{{ $title }}"
         class="fixed inset-0 z-50 flex justify-end items-end sm:items-stretch">
        <div class="fixed inset-0 bg-[#1D1E2C]/45 dark:bg-black/75 backdrop-blur-[1px]"
             x-show="{{ $show }}"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="{{ $closeExpr }}"></div>

        <aside x-ref="drawerPanel"
               {{ $attributes->merge(['class' => "relative z-10 w-full {$widthClass} bg-white dark:bg-[#0B0B0D] border-t sm:border-t-0 sm:border-l border-[#E5E7F0] dark:border-[#1E1E24] rounded-t-[16px] sm:rounded-none max-h-[90dvh] sm:max-h-full sm:h-full flex flex-col overflow-hidden"]) }}
               style="box-shadow: var(--shadow-dialog);"
               x-show="{{ $show }}"
               x-transition:enter="ease-out duration-200"
               x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-full"
               x-transition:enter-end="translate-y-0 sm:translate-x-0"
               x-transition:leave="ease-in duration-150"
               x-transition:leave-start="translate-y-0 sm:translate-x-0"
               x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-full">
            <header class="px-5 py-4 border-b border-[#E5E7F0] dark:border-[#1E1E24] flex items-start justify-between gap-3 shrink-0 bg-[#F9F9FE] dark:bg-[#121215]">
                <div class="min-w-0">
                    <h3 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug truncate">{{ $title }}</h3>
                    @if($subtitle)
                        <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5 truncate">{{ $subtitle }}</p>
                    @endif
                </div>
                <button type="button"
                        @click="{{ $closeExpr }}"
                        class="btn-icon !w-8 !h-8 shrink-0"
                        aria-label="Close drawer">
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </header>

            <div class="p-5 overflow-y-auto thin-scrollbar flex-1">
                {{ $slot }}
            </div>

            @if(isset($footer))
                <footer class="px-5 py-3.5 border-t border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] flex flex-wrap items-center justify-end gap-2 shrink-0 safe-bottom">
                    {{ $footer }}
                </footer>
            @endif
        </aside>
    </div>
</template>
