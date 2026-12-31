@props([
    'label' => 'Hold to confirm',
    'holdingLabel' => 'Keep holding...',
    'doneLabel' => 'Confirmed',
    'abortLabel' => 'Hold longer',
    'duration' => 900,
    'variant' => 'danger', // danger | primary | soft | secondary | danger-outline
    'size' => 'sm',        // sm | md | lg
    'icon' => null,
    'submit' => false,
    'disabled' => false,
    'showTimer' => true,
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'btn-primary',
        'soft' => 'btn-soft',
        'secondary' => 'btn-secondary',
        'danger-outline' => 'btn-danger-outline',
        'ghost' => 'btn-ghost',
        default => 'btn-danger',
    };
    $sizeClass = match ($size) {
        'md' => '',
        'lg' => 'btn-lg',
        default => 'btn-sm',
    };
    $cleanDoneLabel = trim((string) preg_replace('/[✓✔]+/u', '', html_entity_decode((string) $doneLabel, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($cleanDoneLabel === '') {
        $cleanDoneLabel = 'Confirmed';
    }
@endphp

<button type="{{ $type }}"
        data-hold-confirm
        @if($submit) data-hold-submit @endif
        data-hold-duration="{{ (int) $duration }}"
        data-hold-idle="{{ $label }}"
        data-hold-active="{{ $holdingLabel }}"
        data-hold-done="{{ $cleanDoneLabel }}"
        data-hold-abort="{{ $abortLabel }}"
        @if($variant === 'danger' || $variant === 'danger-outline') data-hold-tone="danger" @endif
        @if($disabled) disabled @endif
        {{ $attributes->merge(['class' => "btn-base ui-hold-btn {$variantClass} {$sizeClass}"]) }}>
    <span class="ui-hold-fill" aria-hidden="true"></span>
    <span class="relative z-10 inline-flex items-center gap-1.5 pointer-events-none">
        @if($icon)
            <span class="ui-hold-idle-icon inline-flex items-center justify-center shrink-0">
                <x-ui.icon :name="$icon" class="w-3.5 h-3.5 shrink-0" />
            </span>
        @endif
        <span class="ui-hold-done-icon items-center justify-center shrink-0" aria-hidden="true">
            <x-ui.icon name="check" class="w-4 h-4 shrink-0" />
        </span>
        <span class="ui-hold-label">{{ $label }}</span>
        @if($showTimer)
            <span class="ui-hold-timer text-[11px] font-mono tabular-nums opacity-85 empty:hidden"></span>
        @endif
    </span>
</button>
