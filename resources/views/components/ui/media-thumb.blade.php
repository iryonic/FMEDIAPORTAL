@props([
    'media',
    'controls' => false,
    'showBadge' => true,
    'iconSize' => 'w-3 h-3',
])

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-[#111114]/5']) }}>
    @if($media->is_purged)
        <div class="w-full h-full flex flex-col items-center justify-center bg-[#F4F4F5] text-[#71717A] p-2 text-center">
            <i data-lucide="cloud-off" class="w-4 h-4 mb-0.5"></i>
            <span class="text-[10px] font-medium leading-tight">Freed</span>
        </div>
    @elseif($media->has_thumbnail_image)
        <img src="{{ $media->thumbnail_url }}" alt="{{ $media->alt_text ?: $media->original_name }}" class="w-full h-full object-cover">
    @elseif($media->is_video)
        <video src="{{ $media->url }}"
               @if($controls) controls @else muted @endif
               playsinline
               preload="metadata"
               class="w-full h-full object-cover"></video>
    @else
        <img src="{{ $media->thumbnail_url }}" alt="{{ $media->alt_text ?: $media->original_name }}" class="w-full h-full object-cover">
    @endif

    @if(!$media->is_purged && $media->is_video && !$controls && $showBadge)
        <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-black/20">
            <span class="w-6 h-6 rounded-full bg-[#111114]/85 text-[#FFD426] flex items-center justify-center">
                <i data-lucide="play" class="{{ $iconSize }} ml-0.5"></i>
            </span>
        </span>
    @endif
</div>
