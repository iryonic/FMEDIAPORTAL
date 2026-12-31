@props([
    'show',
    'title',
    'description' => null,
    'size' => 'md', // sm (420px) | md (560px) | lg (760px) | xl (920px)
    'close' => null,
])

@php
    $maxWidth = match ($size) {
        'sm' => 'sm:max-w-[420px]',
        'lg' => 'sm:max-w-[760px]',
        'xl' => 'sm:max-w-[920px]',
        default => 'sm:max-w-[560px]',
    };
    $closeExpr = $close ?? "{$show} = false";
@endphp

<template x-teleport="body">
    <div x-show="{{ $show }}"
         x-cloak
         data-modal-dialog="true"
         @keydown.escape.window="if ({{ $show }}) { {{ $closeExpr }}; }"
         @keydown.tab="if ({{ $show }} && window.FocusTrap) { window.FocusTrap.trap($refs.modalPanel, $event); }"
         role="dialog"
         aria-modal="true"
         aria-label="{{ $title }}"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-6 overflow-y-auto">
        <div class="fixed inset-0 bg-[#1D1E2C]/45 dark:bg-black/75 backdrop-blur-[1px]"
             x-show="{{ $show }}"
             x-transition:enter="ease-out duration-160"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-120"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="{{ $closeExpr }}"></div>

        <div x-ref="modalPanel"
             {{ $attributes->merge(['class' => "relative z-10 w-full {$maxWidth} sm:my-auto bg-white border border-[#E5E7F0] rounded-t-[16px] sm:rounded-[12px] dark:bg-[#0B0B0D] dark:border-[#1E1E24] max-h-[92dvh] flex flex-col overflow-hidden"]) }}
             style="box-shadow: var(--shadow-dialog);"
             x-show="{{ $show }}"
             x-transition:enter="ease-out duration-180"
             x-transition:enter-start="opacity-0 translate-y-2 sm:scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-130"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-2 sm:scale-[0.98]">
            <header class="px-5 py-4 border-b border-[#E5E7F0] dark:border-[#1E1E24] flex items-start justify-between gap-3 shrink-0 bg-[#F9F9FE] dark:bg-[#121215]">
                <div class="min-w-0">
                    <h3 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug">{{ $title }}</h3>
                    @if($description)
                        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-0.5 leading-snug">{{ $description }}</p>
                    @endif
                </div>
                <button type="button"
                        @click="{{ $closeExpr }}"
                        class="btn-icon !w-8 !h-8 shrink-0"
                        aria-label="Close modal">
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </header>

            <div class="p-5 overflow-y-auto thin-scrollbar flex-1">
                {{ $slot }}
            </div>

            @if(isset($footer))
                <footer class="px-5 py-3.5 border-t border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 shrink-0 safe-bottom">
                    {{ $footer }}
                </footer>
            @endif
        </div>
    </div>
</template>
