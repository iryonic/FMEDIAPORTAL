@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => '',
    'hint' => null,
    'required' => false,
    'icon' => null,
    'errorKey' => null,
])

@php
    $inputId = $id ?: 'in-' . str_replace(['[', ']', '.'], '-', $name);
    $errKey = $errorKey ?: $name;
    $hasError = $errors->has($errKey);
    $resolvedValue = $value ?? old($name, '');
@endphp

<div class="w-full">
    @if($label)
        <label for="{{ $inputId }}" class="form-label">
            {{ $label }}
            @if($required) <span class="text-[#D92D20] dark:text-rose-400">*</span> @endif
        </label>
    @endif

    <div class="relative flex items-center">
        @if($icon)
            <x-ui.icon :name="$icon" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
        @endif
        <input type="{{ $type }}"
               id="{{ $inputId }}"
               name="{{ $name }}"
               @if(!is_null($resolvedValue) && $type !== 'file') value="{{ $resolvedValue }}" @endif
               @if($required) required @endif
               placeholder="{{ $placeholder }}"
               {{ $attributes->merge(['class' => 'form-input ' . ($icon ? 'pl-9 ' : '') . ($hasError ? 'form-input-error' : '')]) }}>
    </div>

    <x-ui.field-error :field="$errKey" />
    @if($hint && !$hasError)
        <p class="form-hint">{{ $hint }}</p>
    @endif
</div>
