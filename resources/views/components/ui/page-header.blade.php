@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4']) }}>
    <div class="min-w-0">
        <h2 class="text-[20px] sm:text-[24px] font-semibold tracking-tight text-[#111114] leading-tight">
            {{ $title }}
        </h2>
        @if($description)
            <p class="text-[13px] sm:text-[14px] text-[#52525B] mt-1">{{ $description }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endif
</div>
