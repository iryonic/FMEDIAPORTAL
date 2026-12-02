@props(['field'])

@error($field)
    <p {{ $attributes->merge(['class' => 'text-[12px] text-[#DC2626] font-medium mt-1 flex items-center gap-1', 'role' => 'alert']) }}>
        <i data-lucide="alert-circle" class="w-3.5 h-3.5 shrink-0"></i>
        <span>{{ $message }}</span>
    </p>
@enderror
