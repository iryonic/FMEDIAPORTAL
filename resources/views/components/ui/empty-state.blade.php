@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
    'actionHref' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'hub-card px-6 py-12 text-center flex flex-col items-center justify-center']) }}>
    <div class="w-12 h-12 rounded-[14px] bg-[#FFFBEB] border border-[#FDE047] text-[#111114] flex items-center justify-center mb-3.5">
        <i data-lucide="{{ $icon }}" class="w-6 h-6"></i>
    </div>
    <h3 class="text-[15px] font-semibold text-[#111114]">{{ $title }}</h3>
    @if($description)
        <p class="text-[13px] text-[#52525B] mt-1 max-w-md">{{ $description }}</p>
    @endif
    @if($actionHref && $actionLabel)
        <a href="{{ $actionHref }}" class="btn-base btn-primary btn-sm mt-4">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>{{ $actionLabel }}</span>
        </a>
    @elseif($slot->isNotEmpty())
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
