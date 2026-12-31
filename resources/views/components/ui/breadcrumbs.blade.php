@props([
    'items' => [], // [['label' => 'Dashboard', 'href' => '/dashboard'], ...]
])

@if(!empty($items))
<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-[12px] text-[#5D6078] dark:text-[#A1A1AA] mb-1.5 flex-wrap']) }}>
    @foreach($items as $idx => $item)
        @if($idx > 0)
            <x-ui.icon name="chevron-right" size="xs" class="text-[#8E92A6] dark:text-[#71717A]" aria-hidden="true" />
        @endif
        @if(!empty($item['href']) && !$loop->last)
            <a href="{{ $item['href'] }}" class="hover:text-primary dark:hover:text-primary-dark-text transition-colors font-medium">{{ $item['label'] }}</a>
        @else
            <span class="{{ $loop->last ? 'font-medium text-[#1D1E2C] dark:text-[#F4F4F6]' : 'font-normal' }}">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
@endif
