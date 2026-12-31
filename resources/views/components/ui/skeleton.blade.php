@props([
    'variant' => 'card', // card | row | chart | line | media-grid | calendar | table
    'count' => 1,
])

@if($variant === 'media-grid')
    <div {{ $attributes->merge(['class' => 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4']) }}>
        @for($i = 0; $i < max(4, $count); $i++)
            <div class="hub-card overflow-hidden p-2 space-y-2">
                <div class="aspect-square w-full skeleton rounded-[8px]"></div>
                <div class="h-3 w-3/4 skeleton"></div>
                <div class="h-2.5 w-1/2 skeleton"></div>
            </div>
        @endfor
    </div>
@elseif($variant === 'calendar')
    <div {{ $attributes->merge(['class' => 'hub-card p-5 space-y-4']) }}>
        <div class="flex items-center justify-between">
            <div class="h-5 w-40 skeleton"></div>
            <div class="h-8 w-52 skeleton rounded-[8px]"></div>
        </div>
        <div class="grid grid-cols-7 gap-2">
            @for($i = 0; $i < 14; $i++)
                <div class="h-24 skeleton rounded-[8px]"></div>
            @endfor
        </div>
    </div>
@elseif($variant === 'table')
    <div {{ $attributes->merge(['class' => 'hub-card overflow-hidden']) }}>
        <div class="h-11 bg-[#F9F9FE] dark:bg-[#121215] border-b border-[#E5E7F0] dark:border-[#1E1E24] px-4 flex items-center gap-4">
            <div class="h-3 w-24 skeleton"></div>
            <div class="h-3 w-32 skeleton"></div>
            <div class="h-3 w-20 skeleton ml-auto"></div>
        </div>
        @for($i = 0; $i < max(3, $count); $i++)
            <div class="h-14 border-b border-[#E5E7F0] dark:border-[#1E1E24] px-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 flex-1">
                    <div class="w-8 h-8 rounded-[8px] skeleton"></div>
                    <div class="h-3.5 w-48 skeleton"></div>
                </div>
                <div class="h-6 w-20 skeleton rounded-[6px]"></div>
            </div>
        @endfor
    </div>
@else
    @for($i = 0; $i < $count; $i++)
        @if($variant === 'row')
            <div {{ $attributes->merge(['class' => 'p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] flex items-center justify-between gap-4']) }}>
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <div class="w-10 h-10 rounded-[8px] skeleton shrink-0"></div>
                    <div class="space-y-2 flex-1">
                        <div class="h-3.5 w-1/3 skeleton"></div>
                        <div class="h-2.5 w-1/2 skeleton"></div>
                    </div>
                </div>
                <div class="h-7 w-20 skeleton shrink-0 rounded-[6px]"></div>
            </div>
        @elseif($variant === 'chart')
            <div {{ $attributes->merge(['class' => 'hub-card p-5 space-y-4']) }}>
                <div class="flex items-center justify-between">
                    <div class="h-4 w-36 skeleton"></div>
                    <div class="h-4 w-24 skeleton"></div>
                </div>
                <div class="h-56 w-full skeleton rounded-[8px]"></div>
            </div>
        @elseif($variant === 'line')
            <div {{ $attributes->merge(['class' => 'h-3.5 w-full skeleton']) }}></div>
        @else
            <div {{ $attributes->merge(['class' => 'hub-card p-5 space-y-3']) }}>
                <div class="flex items-center justify-between">
                    <div class="h-4 w-2/5 skeleton"></div>
                    <div class="w-8 h-8 rounded-[8px] skeleton"></div>
                </div>
                <div class="h-7 w-1/3 skeleton"></div>
                <div class="h-3 w-3/5 skeleton"></div>
            </div>
        @endif
    @endfor
@endif
