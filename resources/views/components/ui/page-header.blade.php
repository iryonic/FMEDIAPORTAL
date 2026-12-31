@props([
    'title',
    'description' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'flex flex-col lg:flex-row lg:items-end justify-between gap-3 sm:gap-4']) }}>
    <div class="min-w-0 flex-1">
        @if(!empty($breadcrumbs))
            <x-ui.breadcrumbs :items="$breadcrumbs" />
        @endif
        <h1 class="text-[22px] sm:text-[25px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-tight">
            {{ $title }}
        </h1>
        @if($description)
            <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 leading-snug">{{ $description }}</p>
        @endif
    </div>

    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2 lg:shrink-0 max-w-full">
            {{ $actions }}
        </div>
    @endif
</div>
