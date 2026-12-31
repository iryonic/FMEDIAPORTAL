@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'tone' => 'neutral', // neutral | primary | warning | success | danger
    'flush' => false,
    'bodyClass' => '',
])

@php
    $iconToneClass = match ($tone) {
        'primary' => 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text',
        'warning' => 'bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300',
        'success' => 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400',
        'danger' => 'bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400',
        default => 'bg-[#F9F9FE] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]',
    };
@endphp

<section {{ $attributes->merge(['class' => 'hub-card']) }}>
    @if($title || isset($actions))
        <header class="px-5 py-3.5 rounded-t-[11px] border-b border-[#E5E7F0] dark:border-[#1E1E24] flex flex-wrap items-center justify-between gap-3 bg-[#F9F9FE] dark:bg-[#121215]">
            <div class="flex items-center gap-2.5 min-w-0">
                @if($icon)
                    <span class="w-8 h-8 rounded-[8px] {{ $iconToneClass }} inline-flex items-center justify-center shrink-0">
                        <x-ui.icon :name="$icon" class="w-4 h-4" />
                    </span>
                @endif
                <div class="min-w-0">
                    @if($title)
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug truncate">{{ $title }}</h2>
                    @endif
                    @if($subtitle)
                        <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] leading-tight truncate mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @if(isset($actions))
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endif
        </header>
    @endif

    <div class="{{ $flush ? '' : 'p-5' }} {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if(isset($footer))
        <footer class="px-5 py-3 rounded-b-[11px] bg-[#F9F9FE] dark:bg-[#121215] border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-wrap items-center justify-between gap-2.5">
            {{ $footer }}
        </footer>
    @endif
</section>
