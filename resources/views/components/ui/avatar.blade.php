@props([
    'user' => null,
    'name' => null,
    'src' => null,
    'size' => 'md',
    'rounded' => 'rounded-[8px]',
    'tone' => 'primary',
    'liveSelf' => false,
    'alt' => null,
    'singleInitial' => false,
])

@php
    $resolvedName = trim((string) ($name ?? $user?->name ?? 'User'));
    $resolvedAlt = $alt ?? $resolvedName;
    $resolvedSrc = $src ?? ($user?->local_avatar_url ?? null);

    if ($user && ! $singleInitial) {
        $initials = $user->initials;
    } else {
        $parts = preg_split('/\s+/u', $resolvedName) ?: [];
        $parts = array_values(array_filter($parts));
        if ($singleInitial) {
            $initials = isset($parts[0]) ? mb_strtoupper(mb_substr($parts[0], 0, 1)) : 'U';
        } else {
            $initials = '';
            foreach (array_slice($parts, 0, 2) as $p) {
                $initials .= mb_strtoupper(mb_substr($p, 0, 1));
            }
            $initials = $initials !== '' ? $initials : 'U';
        }
    }

    $sizeClasses = match ($size) {
        'xs' => 'w-6 h-6 text-[10px]',
        'sm' => 'w-7 h-7 text-[11px]',
        'md' => 'w-8 h-8 text-[12px]',
        'lg' => 'w-9 h-9 text-[12.5px]',
        'xl' => 'w-10 h-10 text-[13px]',
        '2xl' => 'w-12 h-12 text-[14.5px]',
        '3xl' => 'w-14 h-14 text-[16px]',
        '4xl' => 'w-16 h-16 text-[19px]',
        default => 'w-8 h-8 text-[12px]',
    };

    $toneClasses = match ($tone) {
        'solid' => 'bg-primary text-[var(--color-on-primary)]',
        'ink' => 'bg-[#181926] dark:bg-primary text-white dark:text-[var(--color-on-primary)] ring-1 ring-black/10 dark:ring-white/15',
        default => 'bg-primary-soft text-primary-ink dark:text-primary-dark-text border border-primary-border',
    };

    $baseClass = trim("{$sizeClasses} {$rounded} shrink-0 overflow-hidden select-none {$attributes->get('class', '')}");
@endphp

@if($liveSelf)
    <span x-data="liveUserAvatar"
          data-src="{{ $resolvedSrc ?? '' }}"
          class="inline-flex items-center justify-center relative {{ $baseClass }} {{ $toneClasses }}">
        <img x-show="src"
             @if(!$resolvedSrc) x-cloak @endif
             src="{{ $resolvedSrc ?? '' }}"
             :src="src"
             alt="{{ $resolvedAlt }}"
             class="w-full h-full object-cover bg-white dark:bg-[#121215]">
        <span x-show="!src"
              @if($resolvedSrc) x-cloak @endif
              class="font-semibold leading-none inline-flex items-center justify-center w-full h-full">
            {{ $initials }}
        </span>
    </span>
@elseif($resolvedSrc)
    <img src="{{ $resolvedSrc }}"
         alt="{{ $resolvedAlt }}"
         loading="lazy"
         class="{{ $baseClass }} object-cover border border-[#E5E7F0] dark:border-[#222430] bg-white dark:bg-[#121215]">
@else
    <span aria-hidden="true"
          class="inline-flex items-center justify-center font-semibold leading-none {{ $baseClass }} {{ $toneClasses }}">
        {{ $initials }}
    </span>
@endif
