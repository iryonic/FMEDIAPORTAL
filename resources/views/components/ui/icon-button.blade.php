@props([
    'icon',
    'label',
    'href' => null,
    'type' => 'button',
    'tone' => 'neutral', // neutral | danger | primary
])

@php
    $toneClass = match ($tone) {
        'danger' => '!text-[#D92D20] dark:!text-rose-400 hover:!bg-[#FEF2F2] dark:hover:!bg-rose-500/15 hover:!border-[#D92D20]/40 dark:hover:!border-rose-500/35',
        'primary' => '!text-primary dark:!text-primary-dark-text hover:!bg-primary-soft dark:hover:!bg-primary/20 hover:!border-primary-border dark:hover:!border-primary/40',
        default => '',
    };
@endphp

@if($href)
<a href="{{ $href }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => "btn-icon {$toneClass}"]) }}>
    <x-ui.icon :name="$icon" size="md" />
</a>
@else
<button type="{{ $type }}" aria-label="{{ $label }}" title="{{ $label }}" {{ $attributes->merge(['class' => "btn-icon {$toneClass}"]) }}>
    <x-ui.icon :name="$icon" size="md" />
</button>
@endif
