@props([
    'variant' => 'primary', // primary | secondary | soft | outline | ghost | danger | danger-outline | dark
    'size' => 'md', // sm | md | lg
    'icon' => null,
    'iconRight' => null,
    'href' => null,
    'type' => 'button',
    'loading' => false,
    'disabled' => false,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'btn-secondary',
        'soft' => 'btn-soft',
        'outline' => 'btn-outline',
        'ghost' => 'btn-ghost',
        'danger' => 'btn-danger',
        'danger-outline' => 'btn-danger-outline',
        'dark' => 'btn-dark',
        default => 'btn-primary',
    };
    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };
    $iconSize = match ($size) {
        'sm' => 'xs',
        'lg' => 'md',
        default => 'sm',
    };
    $classes = trim("btn-base {$variantClass} {$sizeClass}");
@endphp

@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if($icon)<x-ui.icon :name="$icon" :size="$iconSize" />@endif
    {{ $slot }}
    @if($iconRight)<x-ui.icon :name="$iconRight" :size="$iconSize" />@endif
</a>
@else
<button type="{{ $type }}"
        @if($disabled || $loading) disabled @endif
        @if($loading) aria-busy="true" @endif
        {{ $attributes->merge(['class' => $classes]) }}>
    @if($loading)
        <span class="w-4 h-4 border-2 border-current border-t-transparent rounded-full animate-spin shrink-0" aria-hidden="true"></span>
    @elseif($icon)
        <x-ui.icon :name="$icon" :size="$iconSize" />
    @endif
    {{ $slot }}
    @if(!$loading && $iconRight)
        <x-ui.icon :name="$iconRight" :size="$iconSize" />
    @endif
</button>
@endif
