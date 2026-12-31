@props([
    'name' => 'circle',
    'strokeWidth' => '1.75',
    'size' => null,
])

@php
    $sizeClasses = match ($size) {
        'xs' => 'w-3.5 h-3.5',
        'sm' => 'w-4 h-4',
        'md' => 'w-[18px] h-[18px]',
        'lg' => 'w-5 h-5',
        'xl' => 'w-6 h-6',
        '2xl' => 'w-7 h-7',
        default => '',
    };

    $callerClass = (string) $attributes->get('class', '');
    $hasExplicitDimensions = preg_match('/\b(?:size|w|h)-\S+/', $callerClass) === 1;
    $resolvedDefault = $sizeClasses !== '' ? $sizeClasses : ($hasExplicitDimensions ? '' : 'w-[18px] h-[18px]');
@endphp

<svg {{ $attributes->merge(['class' => trim("inline-block shrink-0 align-middle {$resolvedDefault}")]) }}
     viewBox="0 0 24 24"
     fill="none"
     stroke="currentColor"
     stroke-width="{{ $strokeWidth }}"
     stroke-linecap="round"
     stroke-linejoin="round"
     aria-hidden="true">
    <use href="#sh-ico-{{ $name }}"></use>
</svg>
