@props([
    'platform',
])

@php
    $slug = strtolower((string) $platform);

    [$name, $hex] = match ($slug) {
        'instagram' => ['Instagram', '#C13584'],
        'facebook' => ['Facebook', '#1877F2'],
        'linkedin' => ['LinkedIn', '#0A66C2'],
        'youtube' => ['YouTube', '#E62117'],
        'tiktok' => ['TikTok', '#111111'],
        'twitter', 'x' => ['X', '#111114'],
        'threads' => ['Threads', '#101010'],
        'whatsapp' => ['WhatsApp', '#25D366'],
        'pinterest' => ['Pinterest', '#BD081C'],
        default => [ucfirst($slug), '#52525B'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-[12px] font-medium text-[#52525B] leading-snug whitespace-nowrap']) }}>
    <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $hex }};" aria-hidden="true"></span>
    <span>{{ $name }}</span>
</span>
