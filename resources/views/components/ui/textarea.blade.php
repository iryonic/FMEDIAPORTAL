@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 3,
    'placeholder' => '',
    'hint' => null,
    'required' => false,
    'errorKey' => null,
    'maxlength' => null,
])

@php
    $inputId = $id ?: 'ta-' . str_replace(['[', ']', '.'], '-', $name);
    $errKey = $errorKey ?: $name;
    $hasError = $errors->has($errKey);
    $resolvedValue = $value ?? old($name, '');
@endphp

<div class="w-full" @if($maxlength) x-data="{ len: {{ strlen((string) $resolvedValue) }} }" @endif>
    @if($label)
        <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="{{ $inputId }}" class="form-label !mb-0">
                {{ $label }}
                @if($required) <span class="text-[#D92D20] dark:text-rose-400">*</span> @endif
            </label>
            @if($maxlength)
                <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] tabular-nums" x-text="len + ' / {{ $maxlength }}'"></span>
            @endif
        </div>
    @endif

    <textarea id="{{ $inputId }}"
              name="{{ $name }}"
              rows="{{ $rows }}"
              @if($required) required @endif
              @if($maxlength) maxlength="{{ $maxlength }}" @input="len = $el.value.length" @endif
              placeholder="{{ $placeholder }}"
              {{ $attributes->merge(['class' => 'form-input leading-relaxed ' . ($hasError ? 'form-input-error' : '')]) }}>{{ $resolvedValue }}</textarea>

    <x-ui.field-error :field="$errKey" />
    @if($hint && !$hasError)
        <p class="form-hint">{{ $hint }}</p>
    @endif
</div>
