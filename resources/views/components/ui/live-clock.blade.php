@props([
    'align' => 'left',
    'variant' => 'inline', // inline | card
])
@php
    $userTz = auth()->check() ? auth()->user()?->timezone : null;
    $tz = $userTz ?: (\App\Models\SystemSetting::get('app_timezone') ?: (config('app.timezone') ?: 'UTC'));
    $timeFmt = (string) \App\Models\SystemSetting::get('time_format', 'h:i A');
    $is24 = $timeFmt === 'H:i';

    try {
        $now = now()->timezone($tz);
    } catch (\Throwable) {
        $tz = 'UTC';
        $now = now()->timezone('UTC');
    }

    $tzShort = $now->format('T');
    $hr24Init = (int) $now->format('G');
    $minInit = (int) $now->format('i');
    $dayPctInit = round((($hr24Init * 60 + $minInit) / 1440) * 100, 1);
    $isDayInit = $hr24Init >= 6 && $hr24Init < 19;
    $isCard = $variant === 'card';
    $wrapperClasses = $isCard
        ? 'relative flex items-center justify-between w-full h-[68px] rounded-[14px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] overflow-hidden select-none shrink-0'
        : 'relative flex sm:inline-flex items-center justify-between sm:justify-start w-full sm:w-auto h-[60px] sm:h-[52px] rounded-[14px] sm:rounded-[12px] bg-white dark:bg-[#0D0E12] border border-[#E5E7F0] dark:border-[#222430] overflow-hidden select-none shrink-0';
@endphp
<div {{ $attributes->merge([
        'class' => $wrapperClasses,
        'style' => 'box-shadow: var(--shadow-card);',
     ]) }}
     x-data="{
        hour: '{{ $now->format($is24 ? 'H' : 'h') }}',
        minute: '{{ $now->format('i') }}',
        second: '{{ $now->format('s') }}',
        ampm: '{{ $is24 ? '' : $now->format('A') }}',
        monthShort: '{{ strtoupper($now->format('M')) }}',
        monthTitle: '{{ $now->format('M') }}',
        dayNum: '{{ $now->format('j') }}',
        weekday: '{{ $now->format('l') }}',
        year: '{{ $now->format('Y') }}',
        tzLabel: '{{ $tzShort }}',
        dayPct: {{ $dayPctInit }},
        isDay: {{ $isDayInit ? 'true' : 'false' }},
        tz: @js($tz),
        is24: {{ $is24 ? 'true' : 'false' }},
        _timer: null,
        tick() {
            try {
                const d = new Date();
                const parts = {};
                new Intl.DateTimeFormat('en-US', {
                    timeZone: this.tz,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: !this.is24,
                    weekday: 'long',
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                    timeZoneName: 'short',
                }).formatToParts(d).forEach((p) => { parts[p.type] = p.value; });

                const p24 = {};
                new Intl.DateTimeFormat('en-GB', {
                    timeZone: this.tz,
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                }).formatToParts(d).forEach((p) => { p24[p.type] = p.value; });

                const h24 = parseInt(p24.hour || '0', 10) % 24;
                const m24 = parseInt(p24.minute || '0', 10);
                this.dayPct = Math.round(((h24 * 60 + m24) / 1440) * 1000) / 10;
                this.isDay = h24 >= 6 && h24 < 19;

                if (parts.hour) this.hour = parts.hour.padStart(2, '0');
                if (parts.minute) this.minute = parts.minute.padStart(2, '0');
                if (parts.second) this.second = parts.second.padStart(2, '0');
                this.ampm = this.is24 ? '' : String(parts.dayPeriod || '').toUpperCase();
                if (parts.month) {
                    this.monthTitle = parts.month;
                    this.monthShort = String(parts.month).toUpperCase();
                }
                if (parts.day) this.dayNum = String(parseInt(parts.day, 10));
                if (parts.weekday) this.weekday = parts.weekday;
                if (parts.year) this.year = parts.year;
                if (parts.timeZoneName) this.tzLabel = parts.timeZoneName;
            } catch (e) {}
        },
        init() {
            this.tick();
            this._timer = setInterval(() => this.tick(), 1000);
        },
        destroy() {
            if (this._timer) clearInterval(this._timer);
        }
     }"
     role="timer"
     aria-live="off"
     :title="weekday + ', ' + monthTitle + ' ' + dayNum + ', ' + year + ' · ' + tzLabel + ' (' + dayPct + '% through day)'">

    <!-- Left: Two-Tone Calendar Tear-Off Tile + Date Meta -->
    <div class="flex items-center {{ $isCard ? 'gap-3.5 pl-2.5' : 'gap-3 pl-2 sm:pl-2' }} h-full min-w-0">
        <div class="{{ $isCard ? 'w-[46px] h-[46px] rounded-[10px]' : 'w-[42px] h-[42px] sm:w-[36px] sm:h-[36px] rounded-[9px] sm:rounded-[8px]' }} border border-[#E5E7F0] dark:border-[#282B3A] bg-white dark:bg-[#14161F] overflow-hidden flex flex-col shrink-0">
            <div class="w-full {{ $isCard ? 'h-[15px] text-[9px]' : 'h-[14px] sm:h-[12px] text-[8.5px] sm:text-[8px]' }} bg-primary text-[var(--color-on-primary)] font-semibold tracking-[0.07em] uppercase flex items-center justify-center leading-none" x-text="monthShort">{{ strtoupper($now->format('M')) }}</div>
            <div class="flex-1 flex items-center justify-center {{ $isCard ? 'text-[19px]' : 'text-[17px] sm:text-[14.5px]' }} font-semibold text-[#141522] dark:text-[#F4F5FA] tabular-nums leading-none" x-text="dayNum">{{ $now->format('j') }}</div>
        </div>

        <div class="min-w-0 leading-tight {{ $isCard ? '' : 'pr-2' }}">
            <div class="flex items-center gap-1.5">
                <span class="{{ $isCard ? 'text-[13.5px]' : 'text-[13px] sm:text-[12px]' }} font-semibold text-[#141522] dark:text-[#F4F5FA] truncate" x-text="weekday">{{ $now->format('l') }}</span>
                <span class="inline-flex text-[#B45309] dark:text-[#FBBF24] shrink-0" x-show="isDay" aria-hidden="true">
                    <x-ui.icon name="sun" class="w-3 h-3" />
                </span>
                <span class="inline-flex text-primary-ink dark:text-primary-dark-text shrink-0" x-show="!isDay" x-cloak aria-hidden="true">
                    <x-ui.icon name="moon" class="w-3 h-3" />
                </span>
            </div>
            <div class="flex items-center gap-1.5 mt-0.5 {{ $isCard ? 'text-[11.5px]' : 'text-[11px] sm:text-[10.5px]' }} text-[#5D6078] dark:text-[#9A9FB5] whitespace-nowrap">
                <span class="tabular-nums" x-text="monthTitle + ' ' + dayNum + ', ' + year">{{ $now->format('M j, Y') }}</span>
                <span class="text-[#C5C8D9] dark:text-[#3A3E52]" aria-hidden="true">&middot;</span>
                <span class="inline-flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#00865A] shrink-0" aria-hidden="true"></span>
                    <span class="font-mono text-[9.5px] font-semibold text-primary-ink dark:text-primary-dark-text" x-text="tzLabel">{{ $tzShort }}</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Right: Precision Digital Clock Readout -->
    <div class="{{ $isCard ? 'px-4' : 'px-3.5 sm:px-3 sm:border-l sm:border-[#E5E7F0] dark:sm:border-[#222430]' }} h-full flex flex-col items-end justify-center leading-none shrink-0">
        <div class="inline-flex items-baseline gap-1">
            <span class="{{ $isCard ? 'text-[22px]' : 'text-[20px] sm:text-[16.5px]' }} font-semibold tracking-[-0.03em] text-[#141522] dark:text-[#F4F5FA] tabular-nums inline-flex items-baseline">
                <span x-text="hour">{{ $now->format($is24 ? 'H' : 'h') }}</span><span class="sh-clock-colon px-[1px] text-primary-ink dark:text-primary-dark-text">:</span><span x-text="minute">{{ $now->format('i') }}</span>
            </span>
            <span class="{{ $isCard ? 'text-[11.5px]' : 'text-[11px] sm:text-[10px]' }} font-medium font-mono text-[#686B84] dark:text-[#8E93AA] tabular-nums" x-text="second">{{ $now->format('s') }}</span>
        </div>
        <div class="flex items-center gap-1.5 mt-1">
            <span x-show="ampm" class="px-1.5 py-[2px] rounded-[4px] bg-[#F4F5FA] dark:bg-[#181922] border border-[#E5E7F0] dark:border-[#242632] text-[9px] font-semibold tracking-[0.04em] text-[#4C4F67] dark:text-[#B0B4C8] leading-none" x-text="ampm">{{ $is24 ? '' : $now->format('A') }}</span>
            <span class="{{ $isCard ? 'inline' : 'inline sm:hidden' }} text-[9.5px] font-mono text-[#686B84] dark:text-[#8E93AA] tabular-nums" x-text="Math.round(dayPct) + '% day'">{{ round($dayPctInit) }}% day</span>
        </div>
    </div>

    <!-- Subtle Day-Progress Hairline Along Bottom Edge -->
    <span class="absolute bottom-0 left-0 right-0 h-[2px] bg-[#F0F1F7] dark:bg-[#1B1D26] pointer-events-none" aria-hidden="true">
        <span class="block h-full bg-primary/80 transition-[width] duration-700" :style="{ width: dayPct + '%' }" style="width: {{ $dayPctInit }}%"></span>
    </span>
</div>
