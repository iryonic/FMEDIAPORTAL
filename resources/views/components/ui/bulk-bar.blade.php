@props([
    'show' => 'selectedIds.length > 0',
    'countExpr' => 'selectedIds.length',
    'clearExpr' => 'selectedIds = []',
    'selectAllExpr' => null,
    'allSelectedExpr' => null,
])

<div x-show="{{ $show }}"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-3 scale-95"
     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
     x-transition:leave-end="opacity-0 translate-y-2 scale-95"
     role="region"
     aria-label="Bulk selection actions"
     class="fixed bottom-[78px] md:bottom-6 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-24px)] sm:w-auto max-w-[95vw]">
    <div class="rounded-[12px] bg-[#1D1E2C] dark:bg-[#121216] text-white border border-white/10 px-3.5 sm:px-4 py-2.5 flex flex-wrap items-center justify-between sm:justify-center gap-2 sm:gap-3" style="box-shadow: var(--shadow-dialog);">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center min-w-[24px] h-6 px-1.5 rounded-[6px] bg-primary text-[var(--color-on-primary)] text-[12px] font-medium tabular-nums"
                  x-text="{{ $countExpr }}">0</span>
            <span class="text-[12.5px] font-medium tracking-tight text-white/95">selected</span>

            @if($selectAllExpr)
                <button type="button"
                        @click="{{ $selectAllExpr }}"
                        class="min-h-[24px] px-2.5 py-0.5 rounded-[6px] bg-white/10 hover:bg-white/20 text-[11.5px] font-medium text-white/90 transition-colors cursor-pointer">
                    @if($allSelectedExpr)
                        <span x-text="{{ $allSelectedExpr }} ? 'Deselect page' : 'Select page'">Select page</span>
                    @else
                        Select page
                    @endif
                </button>
            @endif
        </div>

        <span class="hidden sm:inline-block w-px h-4 bg-white/15" aria-hidden="true"></span>

        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            {{ $slot }}
        </div>

        <button type="button"
                @click="{{ $clearExpr }}"
                class="w-7 h-7 rounded-[6px] inline-flex items-center justify-center text-white/70 hover:text-white hover:bg-white/15 transition-colors shrink-0 ml-auto sm:ml-0 cursor-pointer"
                aria-label="Clear selection"
                title="Clear selection">
            <x-ui.icon name="x" class="w-4 h-4" />
        </button>
    </div>
</div>
