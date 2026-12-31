@props([
    'href',
    'icon' => 'plus',
    'title',
    'tag' => null,
    'highlight' => false,
])

<a href="{{ $href }}"
   {{ $attributes->merge([
       'class' => 'group flex items-center justify-between gap-3 p-3.5 rounded-[10px] border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35 '
           . ($highlight
               ? 'bg-primary-soft dark:bg-primary/15 border-primary-border dark:border-primary/40 text-[#1D1E2C] dark:text-[#F4F4F6] hover:border-primary'
               : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary-border dark:hover:border-[#30303A] hover:bg-[#F9F9FE] dark:hover:bg-[#121215] text-[#1D1E2C] dark:text-[#F4F4F6]')
   ]) }}>
    <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-[8px] flex items-center justify-center shrink-0 transition-colors {{ $highlight ? 'bg-primary text-[var(--color-on-primary)]' : 'bg-primary-soft dark:bg-primary/15 border border-primary-border dark:border-primary/35 text-primary-ink dark:text-primary-dark-text group-hover:bg-primary group-hover:text-[var(--color-on-primary)] group-hover:border-primary' }}">
            <x-ui.icon :name="$icon" class="w-4 h-4" />
        </span>
        <div class="min-w-0">
            <span class="text-[13.5px] font-medium block truncate">{{ $title }}</span>
            @if($tag)
                <span class="text-[12px] font-normal block truncate {{ $highlight ? 'text-primary-ink dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1AA]' }}">{{ $tag }}</span>
            @endif
        </div>
    </div>
    <x-ui.icon name="chevron-right" class="w-4 h-4 shrink-0 text-[#8E92A6] dark:text-[#71717A] group-hover:text-primary dark:group-hover:text-primary-dark-text transition-colors" />
</a>
