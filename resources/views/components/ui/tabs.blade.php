@props([
    'variant' => 'segmented', // segmented | underline
    'items' => [], // [['label' => 'All', 'href' => '...', 'active' => true, 'count' => null, 'icon' => null]]
])

@if($variant === 'underline')
    <nav data-tab-glide="underline" {{ $attributes->merge(['class' => 'relative flex items-center gap-1 border-b border-[#E5E7F0] dark:border-[#1E1E24] overflow-x-auto no-scrollbar']) }}>
        @foreach($items as $item)
            @php $isActive = !empty($item['active']); @endphp
            <a href="{{ $item['href'] ?? '#' }}"
               class="inline-flex items-center gap-2 px-3.5 py-2.5 text-[13px] whitespace-nowrap border-b-2 -mb-px transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35 {{ $isActive ? 'border-primary dark:border-primary text-primary-ink dark:text-primary-dark-text font-medium' : 'border-transparent text-[#5D6078] dark:text-[#A1A1AA] font-medium hover:text-[#1D1E2C] dark:hover:text-white hover:border-[#D4D7E5] dark:hover:border-[#30303A]' }}">
                @if(!empty($item['icon']))
                    <x-ui.icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                @endif
                <span>{{ $item['label'] }}</span>
                @if(isset($item['count']) && $item['count'] !== null)
                    <span class="px-1.5 py-0.5 rounded-[5px] text-[11px] font-medium tabular-nums {{ $isActive ? 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text' : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]' }}">
                        {{ $item['count'] }}
                    </span>
                @endif
            </a>
        @endforeach
    </nav>
@else
    <div data-tab-glide="segmented" {{ $attributes->merge(['class' => 'relative inline-flex items-center gap-1 p-1 rounded-[10px] bg-[#F4F5FF] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] overflow-x-auto max-w-full no-scrollbar']) }}>
        @foreach($items as $item)
            @php $isActive = !empty($item['active']); @endphp
            <a href="{{ $item['href'] ?? '#' }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[7px] text-[12.5px] whitespace-nowrap transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/35 {{ $isActive ? 'bg-white dark:bg-[#1B1B22] text-primary-ink dark:text-primary-dark-text font-medium border border-[#E5E7F0] dark:border-[#2C2C36]' : 'text-[#5D6078] dark:text-[#A1A1AA] font-medium hover:text-[#1D1E2C] dark:hover:text-white' }}">
                @if(!empty($item['icon']))
                    <x-ui.icon :name="$item['icon']" class="w-3.5 h-3.5 shrink-0" />
                @endif
                <span>{{ $item['label'] }}</span>
                @if(isset($item['count']) && $item['count'] !== null)
                    <span class="text-[11.5px] font-normal tabular-nums opacity-75">({{ $item['count'] }})</span>
                @endif
            </a>
        @endforeach
    </div>
@endif
