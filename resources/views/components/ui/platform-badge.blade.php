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
        'tiktok' => ['TikTok', '#1D1E2C'],
        'twitter', 'x' => ['X', '#1D1E2C'],
        'threads' => ['Threads', '#1D1E2C'],
        'whatsapp' => ['WhatsApp', '#00865A'],
        'pinterest' => ['Pinterest', '#BD081C'],
        default => [ucfirst($slug), '#5D6078'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] leading-snug whitespace-nowrap']) }}>
    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $hex }};" aria-hidden="true"></span>
    <span>{{ $name }}</span>
</span>
