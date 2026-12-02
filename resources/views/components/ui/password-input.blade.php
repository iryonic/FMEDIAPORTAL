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
            @if($required) <span class="text-[#DC2626]">*</span> @endif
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
                   'class' => 'form-input pr-11 ' . ($hasError ? '!border-[#DC2626] focus:!ring-[#DC2626]/20' : '')
               ]) }}>

        <button type="button"
                @click="visible = !visible"
                :aria-label="visible ? 'Hide {{ strtolower($label ?: $name) }}' : 'Show {{ strtolower($label ?: $name) }}'"
                :aria-pressed="visible.toString()"
                :title="visible ? 'Hide' : 'Show'"
                class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[8px] text-[#71717A] hover:text-[#111114] hover:bg-[#F4F4F5] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#111114]">
            <span x-show="!visible" class="inline-flex">
                <i data-lucide="eye" class="w-4 h-4"></i>
            </span>
            <span x-show="visible" x-cloak class="inline-flex text-[#111114]">
                <i data-lucide="eye-off" class="w-4 h-4"></i>
            </span>
        </button>
    </div>

    @if($hint && !$hasError)
        <p class="text-[12px] text-[#71717A] mt-1">{{ $hint }}</p>
    @endif

    @error($resolvedErrorKey)
        <p class="text-[12px] text-[#DC2626] font-medium mt-1 flex items-center gap-1" role="alert">
            <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0"></i>
            <span>{{ $message }}</span>
        </p>
    @enderror
</div>
