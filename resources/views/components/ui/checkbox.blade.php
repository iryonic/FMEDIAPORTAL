@props([
    'label' => null,
    'description' => null,
    'error' => null,
    'loading' => false,
    'disabled' => false,
    'size' => 'md', // sm | md
    'wrapperClass' => '',
])

@php
    $isDisabled = filter_var($disabled, FILTER_VALIDATE_BOOLEAN) || filter_var($loading, FILTER_VALIDATE_BOOLEAN);
    $hasLabel = filled($label) || filled($description) || trim($slot) !== '';
    $indeterminateExpr = $attributes->get(':indeterminate.prop') ?? $attributes->get(':indeterminate') ?? $attributes->get('indeterminate-expr');
    $inputAttributes = $attributes->except(['class', 'title', 'style', ':indeterminate.prop', ':indeterminate', 'indeterminate-expr']);
@endphp

<label {{ $attributes->only(['title', 'style']) }}
       class="ui-checkbox-wrap {{ $hasLabel ? '' : 'items-center' }} {{ $wrapperClass }}"
       data-disabled="{{ $isDisabled ? 'true' : 'false' }}">
    <span class="ui-checkbox-control" data-size="{{ $size === 'sm' ? 'sm' : 'md' }}">
        <input type="checkbox"
               @if($isDisabled) disabled @endif
               @if($error) aria-invalid="true" @endif
               @if(filled($indeterminateExpr)) x-effect="$el.indeterminate = Boolean({{ $indeterminateExpr }})" @endif
               {{ $inputAttributes->merge(['class' => 'ui-checkbox-native peer']) }}>
        <span class="ui-checkbox-box"
              data-error="{{ $error ? 'true' : 'false' }}"
              aria-hidden="true">
            @if($loading)
                <span class="w-2.5 h-2.5 border-[1.75px] border-current border-t-transparent rounded-full animate-spin"></span>
            @else
                <svg class="ui-checkbox-tick" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3.5 8.5 6.5 11.5 12.5 4.5" />
                </svg>
                <svg class="ui-checkbox-dash" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <path d="M4 8h8" />
                </svg>
            @endif
        </span>
    </span>

    @if($hasLabel)
        <span class="min-w-0 flex-1 leading-snug">
            @if($label)
                <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $label }}</span>
            @elseif(trim($slot) !== '')
                <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">{{ $slot }}</span>
            @endif
            @if($description)
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block mt-0.5">{{ $description }}</span>
            @endif
            @if(is_string($error) && $error !== '')
                <span class="text-[12px] font-medium text-[#D92D20] dark:text-rose-400 block mt-0.5">{{ $error }}</span>
            @endif
        </span>
    @endif
</label>
