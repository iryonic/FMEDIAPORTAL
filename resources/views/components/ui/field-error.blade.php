@props(['field'])

@error($field)
    <p {{ $attributes->merge(['class' => 'text-[12px] text-[#D92D20] dark:text-rose-400 font-medium mt-1 flex items-center gap-1.5', 'role' => 'alert']) }}>
        <x-ui.icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
        <span>{{ $message }}</span>
    </p>
@enderror
