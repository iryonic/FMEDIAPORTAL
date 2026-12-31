@props([
    'media',
    'controls' => false,
    'showBadge' => true,
    'iconSize' => 'w-3.5 h-3.5',
])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-[#F7F4FF] dark:bg-[#1B162C]']) }}>
    @if($media->is_purged)
        <div class="w-full h-full flex flex-col items-center justify-center bg-[#F9F9FE] dark:bg-[#121215] text-[#5D6078] dark:text-[#A1A1AA] p-2 text-center">
            <x-ui.icon name="cloud-off" class="w-4 h-4 mb-0.5 text-[#5D6078] dark:text-[#A1A1AA]" />
            <span class="text-[11px] font-medium leading-tight">Freed</span>
        </div>
    @elseif($media->has_thumbnail_image)
        <img src="{{ $media->thumbnail_url }}"
             alt="{{ $media->alt_text ?: $media->original_name }}"
             onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
             class="w-full h-full object-cover">
        <div class="hidden w-full h-full flex flex-col items-center justify-center bg-primary-soft dark:bg-[#181622] text-primary-ink dark:text-primary-dark-text p-2 text-center">
            <x-ui.icon :name="$media->is_video ? 'film' : 'image'" class="w-5 h-5 opacity-60" />
        </div>
    @elseif($media->is_video)
        @if($controls)
            <video src="{{ $media->url }}"
                   controls
                   playsinline
                   preload="metadata"
                   class="w-full h-full object-cover"></video>
        @else
            <div data-video-src="{{ $media->url }}"
                 class="w-full h-full flex flex-col items-center justify-center gap-1 bg-primary-soft dark:bg-[#161521] text-primary-ink dark:text-primary-dark-text p-2 text-center">
                <x-ui.icon name="video" class="w-5 h-5 opacity-75" />
            </div>
        @endif
    @else
        <img src="{{ $media->thumbnail_url }}"
             alt="{{ $media->alt_text ?: $media->original_name }}"
             onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
             class="w-full h-full object-cover">
        <div class="hidden w-full h-full flex flex-col items-center justify-center bg-primary-soft dark:bg-[#181622] text-primary-ink dark:text-primary-dark-text p-2 text-center">
            <x-ui.icon name="image" class="w-5 h-5 opacity-60" />
        </div>
    @endif

    @if(!$media->is_purged && $media->is_video && !$controls && $showBadge)
        <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-[#1D1E2C]/25">
            <span class="w-8 h-8 rounded-full bg-primary text-[var(--color-on-primary)] flex items-center justify-center">
                <x-ui.icon name="play" class="{{ $iconSize }} ml-0.5" />
            </span>
        </span>
    @endif
</div>
