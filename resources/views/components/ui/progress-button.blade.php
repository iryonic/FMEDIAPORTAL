@props([
    'label' => 'Save changes',
    'loadingLabel' => 'Working...',
    'doneLabel' => 'Saved',
    'variant' => 'primary', // primary | soft | secondary
    'size' => 'md',         // sm | md | lg
    'icon' => null,
    'type' => 'submit',
])

@php
    $variantClass = match ($variant) {
        'soft' => 'btn-soft',
        'secondary' => 'btn-secondary',
        default => 'btn-primary',
    };
    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };
    $cleanDoneLabel = trim((string) preg_replace('/[✓✔]+/u', '', html_entity_decode((string) $doneLabel, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if ($cleanDoneLabel === '') {
        $cleanDoneLabel = 'Saved';
    }
@endphp

<button type="{{ $type }}"
        data-done-label="{{ $cleanDoneLabel }}"
        {{ $attributes->merge(['class' => "btn-base ui-morph-btn {$variantClass} {$sizeClass}"]) }}>
    <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
    <span class="relative z-10 inline-flex items-center justify-center gap-1.5">
        @if($icon)
            <span class="ui-morph-idle-icon inline-flex items-center justify-center shrink-0">
                <x-ui.icon :name="$icon" class="w-4 h-4 shrink-0" />
            </span>
        @endif
        <span class="ui-morph-done-icon items-center justify-center shrink-0" aria-hidden="true">
            <x-ui.icon name="check" class="w-4 h-4 shrink-0" />
        </span>
        <span class="ui-morph-text">{{ $label }}</span>
    </span>
</button>
