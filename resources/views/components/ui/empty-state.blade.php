@props([
    'icon' => 'inbox',
    'art' => null, // empty | publish | queue | media | approval | idea
    'title',
    'description' => null,
    'actionHref' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'hub-card px-6 py-11 text-center flex flex-col items-center justify-center']) }}>
    <div class="mb-3 inline-flex items-center justify-center">
        <span class="w-11 h-11 rounded-[10px] bg-primary-soft dark:bg-primary/15 border border-primary-border dark:border-primary/35 text-primary-ink dark:text-primary-dark-text flex items-center justify-center">
            <x-ui.icon :name="$icon" class="w-5 h-5" />
        </span>
    </div>
    <h3 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $title }}</h3>
    @if($description)
        <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1 max-w-md leading-relaxed">{{ $description }}</p>
    @endif
    @if($actionHref && $actionLabel)
        <a href="{{ $actionHref }}" class="btn-base btn-primary btn-sm mt-5">
            <x-ui.icon name="plus" class="w-4 h-4" />
            <span>{{ $actionLabel }}</span>
        </a>
    @elseif($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
