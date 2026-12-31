@props([
    'id' => null,
    'name',
    'label' => null,
    'value' => '',
    'placeholder' => 'Enter value',
    'autocomplete' => 'current-password',
    'required' => false,
    'minlength' => null,
    'hint' => null,
    'xModel' => null,
    'errorKey' => null,
])

@php
    $inputId = $id ?: $name;
    $resolvedErrorKey = $errorKey ?: $name;
    $hasError = $errors->has($resolvedErrorKey);
@endphp

<div x-data="{ visible: false }" class="w-full">
    @if($label)
        <label for="{{ $inputId }}" class="form-label">
            {{ $label }}
            @if($required) <span class="text-[#D92D20] dark:text-rose-400">*</span> @endif
        </label>
    @endif

    <div class="relative flex items-center">
        <input :type="visible ? 'text' : 'password'"
               id="{{ $inputId }}"
               name="{{ $name }}"
               @if($xModel)
                   x-model="{{ $xModel }}"
               @elseif($value !== '')
                   value="{{ $value }}"
               @endif
               autocomplete="{{ $autocomplete }}"
               @if($required) required @endif
               @if($minlength) minlength="{{ $minlength }}" @endif
               placeholder="{{ $placeholder }}"
               {{ $attributes->merge([
                   'class' => 'form-input pr-10 ' . ($hasError ? 'form-input-error' : '')
               ]) }}>

        <button type="button"
                @click="visible = !visible"
                :aria-label="visible ? 'Hide {{ strtolower($label ?: $name) }}' : 'Show {{ strtolower($label ?: $name) }}'"
                :aria-pressed="visible.toString()"
                :title="visible ? 'Hide' : 'Show'"
                class="absolute right-1.5 inline-flex items-center justify-center w-8 h-8 rounded-[6px] text-[#5D6078] dark:text-[#A1A1AA] hover:text-primary dark:hover:text-primary-dark-text hover:bg-primary-soft dark:hover:bg-[#1B1B22] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35">
            <span x-show="!visible" class="inline-flex">
                <x-ui.icon name="eye" class="w-4 h-4" />
            </span>
            <span x-show="visible" x-cloak class="inline-flex text-primary-ink dark:text-primary-dark-text">
                <x-ui.icon name="eye-off" class="w-4 h-4" />
            </span>
        </button>
    </div>

    @if($hint && !$hasError)
        <p class="form-hint">{{ $hint }}</p>
    @endif

    @error($resolvedErrorKey)
        <p class="text-[12px] text-[#D92D20] dark:text-rose-400 font-medium mt-1 flex items-center gap-1" role="alert">
            <x-ui.icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
