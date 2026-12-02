@props([
    'show',
    'title',
    'description' => null,
    'size' => 'md', // sm (420px) | md (560px) | lg (760px)
    'close' => null,
])

@php
    $maxWidth = match ($size) {
        'sm' => 'sm:max-w-[420px]',
        'lg' => 'sm:max-w-[760px]',
        default => 'sm:max-w-[560px]',
    };
    $closeExpr = $close ?? "{$show} = false";
@endphp

<template x-teleport="body">
    <div x-show="{{ $show }}"
         x-cloak
         @keydown.escape.window="if ({{ $show }}) { {{ $closeExpr }}; }"
         @keydown.tab="window.FocusTrap && window.FocusTrap.trap($refs.dialogPanel, $event)"
         role="dialog"
         aria-modal="true"
         class="fixed inset-0 w-screen h-[100dvh] z-50 flex items-center justify-center p-3 sm:p-6 overflow-y-auto">

        <!-- Backdrop -->
        <div class="fixed inset-0 bg-[#09090B]/55 transition-opacity duration-[180ms]"
             x-show="{{ $show }}"
             x-transition:enter="ease-out duration-[180ms]"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-[140ms]"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="{{ $closeExpr }}"></div>

        <!-- Centered Dialog Panel -->
        <div x-ref="dialogPanel"
             x-show="{{ $show }}"
             x-transition:enter="ease-out duration-[200ms]"
             x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="ease-in duration-[150ms]"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
             class="relative w-full {{ $maxWidth }} my-auto bg-white border border-[#E4E4E7] rounded-[18px] p-5 sm:p-6 z-10 max-h-[90dvh] flex flex-col safe-bottom"
             style="box-shadow: var(--shadow-dialog);">

            <div class="flex items-start justify-between gap-4 pb-3.5 border-b border-[#E4E4E7] shrink-0">
                <div class="min-w-0">
                    <h3 class="text-[18px] font-semibold text-[#111114] leading-snug">{{ $title }}</h3>
                    @if($description)
                        <p class="text-[13px] text-[#52525B] mt-0.5">{{ $description }}</p>
                    @endif
                </div>
                <button type="button"
                        @click="{{ $closeExpr }}"
                        aria-label="Close dialog"
                        class="btn-icon !w-9 !h-9 !border-transparent hover:!bg-[#F4F4F5] shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18"></path>
                        <path d="m6 6 12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="overflow-y-auto flex-1 py-4 min-h-0">
                {{ $slot }}
            </div>

            @if(isset($footer))
                <div class="pt-3.5 border-t border-[#E4E4E7] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 shrink-0">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</template>
