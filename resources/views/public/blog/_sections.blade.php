@foreach($sections as $sec)
    @continue(empty($sec['enabled']))
    @php
        $secType = $sec['type'] ?? '';
        $secTitle = trim((string) ($sec['title'] ?? ''));
        $secAnchor = $sec['anchor'] ?? '';
    @endphp

    @if($secType === 'key_takeaways' && !empty($sec['items']))
        <section @if($secAnchor) id="{{ $secAnchor }}" @endif class="my-8 p-6 sm:p-7 bg-[#FFFDF0] border-2 border-[#080808] shadow-[4px_4px_0_#080808] scroll-mt-24 space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3 border-b border-[#080808]/15">
                <span class="text-[11px] font-bold uppercase tracking-widest px-2.5 py-1 bg-[#080808] text-[#F5F500]">Key Takeaways</span>
                @if($secTitle !== '')
                    <h2 class="font-display text-[26px] sm:text-[30px] leading-none uppercase text-[#080808] !m-0 !p-0 !border-0">{{ $secTitle }}</h2>
                @endif
            </div>
            <ul class="space-y-2.5 !pl-0 !list-none !my-0">
                @foreach($sec['items'] as $point)
                    <li class="flex items-start gap-3 text-[15.5px] leading-relaxed text-[#111114] !my-0">
                        <span class="mt-2 w-2 h-2 shrink-0 rounded-full bg-[#080808]" style="box-shadow: 0 0 0 3px var(--story-accent, #F5F500);" aria-hidden="true"></span>
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

    @elseif($secType === 'rich_text' && (!empty($sec['body_html']) || $secTitle !== ''))
        <section @if($secAnchor) id="{{ $secAnchor }}" @endif class="my-8 scroll-mt-24 space-y-3">
            @if($secTitle !== '')
                <h2 class="font-display text-[32px] leading-[1.02] uppercase text-[#080808]">{{ $secTitle }}</h2>
            @endif
            @if(!empty($sec['body_html']))
                <div class="blog-prose">{!! $sec['body_html'] !!}</div>
            @endif
        </section>

    @elseif($secType === 'quote' && !empty($sec['quote_text']))
        <blockquote class="my-9 p-6 sm:p-8 bg-[#F5F5F0] border-l-4 border-[#080808] space-y-3 not-italic" style="border-left-color: var(--story-accent, #F5F500);">
            @if($secTitle !== '')
                <span class="text-[11px] font-bold uppercase tracking-widest text-[#71717A] block">{{ $secTitle }}</span>
            @endif
            <p class="text-[20px] sm:text-[23px] font-medium leading-snug text-[#080808] italic !my-0">&ldquo;{{ $sec['quote_text'] }}&rdquo;</p>
            @if(!empty($sec['author_name']) || !empty($sec['author_role']))
                <footer class="pt-2 text-[13px] font-semibold text-[#27272A]">
                    &mdash; {{ $sec['author_name'] ?? '' }}
                    @if(!empty($sec['author_name']) && !empty($sec['author_role'])) &bull; @endif
                    <span class="font-normal text-[#52525B]">{{ $sec['author_role'] ?? '' }}</span>
                </footer>
            @endif
        </blockquote>

    @elseif($secType === 'metrics_grid' && !empty($sec['items']))
        <section @if($secAnchor) id="{{ $secAnchor }}" @endif class="my-9 scroll-mt-24 space-y-4">
            @if($secTitle !== '')
                <h2 class="font-display text-[30px] leading-none uppercase text-[#080808]">{{ $secTitle }}</h2>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($sec['items'] as $card)
                    <div class="p-5 bg-[#F5F5F0] border border-[#080808]/20 space-y-1">
                        @if(!empty($card['value']))
                            <div class="font-display text-[42px] leading-none text-[#080808]" style="text-decoration: underline; text-decoration-color: var(--story-accent, #F5F500); text-decoration-thickness: 4px; text-underline-offset: 6px;">{{ $card['value'] }}</div>
                        @endif
                        @if(!empty($card['label']))
                            <div class="text-[14px] font-bold text-[#080808] pt-2">{{ $card['label'] }}</div>
                        @endif
                        @if(!empty($card['note']))
                            <p class="text-[12.5px] text-[#52525B] !my-0 leading-snug">{{ $card['note'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

    @elseif($secType === 'timeline' && !empty($sec['items']))
        <section @if($secAnchor) id="{{ $secAnchor }}" @endif class="my-9 scroll-mt-24 space-y-5">
            @if($secTitle !== '')
                <h2 class="font-display text-[30px] leading-none uppercase text-[#080808]">{{ $secTitle }}</h2>
            @endif
            <div class="border-l-2 border-[#080808] pl-5 sm:pl-6 space-y-6">
                @foreach($sec['items'] as $event)
                    <div class="relative">
                        <span class="absolute -left-[27px] sm:-left-[31px] top-1.5 w-3 h-3 rounded-full bg-[#080808] border-2 border-white" aria-hidden="true"></span>
                        @if(!empty($event['date']))
                            <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 bg-[#080808] text-[#F5F500] mb-1.5">{{ $event['date'] }}</span>
                        @endif
                        @if(!empty($event['title']))
                            <h3 class="text-[17px] font-bold text-[#080808] !m-0">{{ $event['title'] }}</h3>
                        @endif
                        @if(!empty($event['description']))
                            <p class="text-[14.5px] text-[#3F3F46] leading-relaxed !mt-1 !mb-0">{{ $event['description'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

    @elseif($secType === 'callout' && (!empty($sec['body_html']) || $secTitle !== ''))
        @php
            $tone = $sec['tone'] ?? 'note';
            $toneClasses = match ($tone) {
                'verified' => 'bg-[#ECFDF5] border-[#15803D] text-[#14532D]',
                'warning' => 'bg-[#FEF9C3] border-[#A16207] text-[#713F12]',
                'breaking' => 'bg-[#FEF2F2] border-[#DC2626] text-[#7F1D1D]',
                default => 'bg-[#F5F5F0] border-[#080808] text-[#111114]',
            };
            $toneLabel = match ($tone) {
                'verified' => 'Fact-Checked & Verified',
                'warning' => 'Reader Advisory',
                'breaking' => 'Urgent Dispatch Update',
                default => 'Editorial Note',
            };
        @endphp
        <aside class="my-8 p-5 sm:p-6 border-2 {{ $toneClasses }} space-y-2">
            <span class="text-[11px] font-bold uppercase tracking-wider block opacity-85">{{ $toneLabel }}</span>
            @if($secTitle !== '')
                <h3 class="text-[18px] font-bold !m-0 text-current">{{ $secTitle }}</h3>
            @endif
            @if(!empty($sec['body_html']))
                <div class="blog-prose text-[15px]">{!! $sec['body_html'] !!}</div>
            @endif
        </aside>

    @elseif($secType === 'faq' && !empty($sec['items']))
        <section @if($secAnchor) id="{{ $secAnchor }}" @endif class="my-9 scroll-mt-24 space-y-4">
            @if($secTitle !== '')
                <h2 class="font-display text-[30px] leading-none uppercase text-[#080808]">{{ $secTitle }}</h2>
            @endif
            <div class="space-y-2.5">
                @foreach($sec['items'] as $faq)
                    <details class="group border border-[#080808]/20 bg-[#FAFAF8] open:bg-white open:border-[#080808] transition-colors">
                        <summary class="flex items-center justify-between gap-4 p-4 sm:p-5 font-semibold text-[15.5px] text-[#080808] cursor-pointer list-none">
                            <span>{{ $faq['question'] ?? '' }}</span>
                            <span class="w-6 h-6 shrink-0 border border-[#080808]/25 flex items-center justify-center text-[15px] font-bold group-open:bg-[#080808] group-open:text-[#F5F500]">+</span>
                        </summary>
                        <div class="px-4 sm:px-5 pb-4 sm:pb-5 text-[14.5px] text-[#3F3F46] leading-relaxed border-t border-[#080808]/10 pt-3">
                            {{ $faq['answer'] ?? '' }}
                        </div>
                    </details>
                @endforeach
            </div>
        </section>

    @elseif($secType === 'cta_banner' && ($secTitle !== '' || !empty($sec['description'])))
        <section class="my-9 p-6 sm:p-8 bg-[#080808] text-white border border-[#080808] flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="space-y-1.5 max-w-[54ch]">
                @if($secTitle !== '')
                    <h3 class="font-display text-[30px] leading-none uppercase text-[#F5F500] !m-0">{{ $secTitle }}</h3>
                @endif
                @if(!empty($sec['description']))
                    <p class="text-[14.5px] text-white/85 leading-relaxed !m-0">{{ $sec['description'] }}</p>
                @endif
            </div>
            @if(!empty($sec['button_url']) && !empty($sec['button_label']))
                <a href="{{ $sec['button_url'] }}"
                   @if(preg_match('~^https?://~i', $sec['button_url'])) target="_blank" rel="noopener noreferrer" @endif
                   class="inline-flex items-center justify-center px-5 py-3 text-[13px] font-bold uppercase tracking-wide text-[#080808] shrink-0 hover:opacity-90 transition-opacity !no-underline"
                   style="background-color: var(--story-accent, #F5F500);">
                    {{ $sec['button_label'] }}
                </a>
            @endif
        </section>
    @endif
@endforeach
