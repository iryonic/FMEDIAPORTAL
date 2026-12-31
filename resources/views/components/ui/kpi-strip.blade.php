@props([
    'items' => [], // [['label' => ..., 'value' => ..., 'xText' => null, 'meta' => ..., 'dot' => 'bg-primary', 'href' => null]]
])

@php
    $lgColsClass = match (count($items)) {
        1, 2 => 'lg:grid-cols-2',
        3 => 'lg:grid-cols-3',
        5 => 'lg:grid-cols-5',
        default => 'lg:grid-cols-4',
    };
    $isOddCount = count($items) % 2 === 1;
@endphp

<div {{ $attributes->merge(['class' => "grid grid-cols-2 {$lgColsClass} gap-px bg-[#E5E7F0] dark:bg-[#1E1E24] border border-[#E5E7F0] dark:border-[#1E1E24] rounded-[12px] overflow-hidden"]) }}>
    @foreach($items as $item)
        @php
            $tag = !empty($item['href']) ? 'a' : 'div';
            $dot = $item['dot'] ?? 'bg-primary';
            $spanOddClass = ($isOddCount && $loop->last) ? 'col-span-2 lg:col-span-1' : '';
            $rawVal = (string) ($item['value'] ?? '');
            $isLongText = strlen(strip_tags($rawVal)) > 8;
        @endphp
        <{{ $tag }}
            @if(!empty($item['href'])) href="{{ $item['href'] }}" @endif
            class="bg-white dark:bg-[#0B0B0D] px-4 py-3.5 sm:px-5 sm:py-4 flex flex-col justify-between gap-1.5 min-w-0 {{ $spanOddClass }} {{ !empty($item['href']) ? 'hover:bg-[#F9F9FE] dark:hover:bg-[#121215] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary/35' : '' }}">
            <span class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA] truncate">
                <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dot }}" aria-hidden="true"></span>
                <span class="truncate">{{ $item['label'] }}</span>
            </span>

            <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-0.5 sm:gap-2 min-w-0">
                @if(!empty($item['xText']))
                    <span class="text-[18px] sm:text-[21px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-tight tabular-nums truncate" x-text="{{ $item['xText'] }}">{{ $item['value'] ?? '0' }}</span>
                @else
                    <span class="{{ $isLongText ? 'text-[15.5px] sm:text-[18px]' : 'text-[20px] sm:text-[23px]' }} font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-tight tabular-nums truncate">{{ $item['value'] ?? '—' }}</span>
                @endif

                @if(!empty($item['meta']))
                    <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] truncate">{{ $item['meta'] }}</span>
                @endif
            </div>
        </{{ $tag }}>
    @endforeach
</div>
