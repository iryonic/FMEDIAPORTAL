@props([
    'name' => null,
    'options' => [], // [['value' => '', 'label' => '', 'disabled' => false, 'hint' => null], ...]
    'value' => null,
    'placeholder' => 'Select...',
    'searchable' => false,
    'multiple' => false,
    'clearable' => false,
    'submitOnChange' => false,
    'label' => null,
    'size' => 'md', // sm | md
    'alignRight' => false,
])

@php
    $normalized = [];
    foreach ($options as $k => $opt) {
        if (is_array($opt)) {
            $normalized[] = [
                'value' => (string) ($opt['value'] ?? $k),
                'label' => (string) ($opt['label'] ?? $opt['name'] ?? $k),
                'disabled' => (bool) ($opt['disabled'] ?? false),
                'hint' => $opt['hint'] ?? null,
            ];
        } else {
            $normalized[] = [
                'value' => (string) $k,
                'label' => (string) $opt,
                'disabled' => false,
                'hint' => null,
            ];
        }
    }

    $selectedValues = $multiple
        ? array_values(array_map('strval', is_array($value) ? $value : ($value !== null && $value !== '' ? [(string) $value] : [])))
        : [(string) ($value ?? '')];

    $triggerHeight = $size === 'sm' ? 'min-h-[38px] text-[12.5px]' : 'min-h-[42px] text-[13.5px]';
@endphp

<div x-ref="root"
     class="relative w-full"
     x-data="{
        open: false,
        search: '',
        multiple: {{ $multiple ? 'true' : 'false' }},
        clearable: {{ $clearable ? 'true' : 'false' }},
        searchable: {{ $searchable ? 'true' : 'false' }},
        submitOnChange: {{ $submitOnChange ? 'true' : 'false' }},
        alignRight: {{ $alignRight ? 'true' : 'false' }},
        options: {{ \Illuminate\Support\Js::from($normalized) }},
        selected: {{ \Illuminate\Support\Js::from($multiple ? $selectedValues : ($selectedValues[0] ?? '')) }},
        placeholder: {{ \Illuminate\Support\Js::from($placeholder) }},
        coords: { top: '0px', bottom: 'auto', left: '0px', width: '220px', maxHeight: 240, placeAbove: false },
        get filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter(o => o.label.toLowerCase().includes(q) || (o.hint && o.hint.toLowerCase().includes(q)));
        },
        get displayLabel() {
            if (this.multiple) {
                if (!this.selected.length) return this.placeholder;
                if (this.selected.length === 1) {
                    const hit = this.options.find(o => o.value === this.selected[0]);
                    return hit ? hit.label : this.selected[0];
                }
                return this.selected.length + ' selected';
            }
            const hit = this.options.find(o => o.value === String(this.selected));
            return hit ? hit.label : (String(this.selected) || this.placeholder);
        },
        reposition() {
            const trigger = this.$refs.trigger;
            if (!trigger) return;
            const rect = trigger.getBoundingClientRect();
            const vh = window.innerHeight;
            const vw = window.innerWidth;
            if (rect.bottom < 0 || rect.top > vh) {
                this.open = false;
                return;
            }
            const pad = 12;
            const gap = 6;
            const spaceBelow = Math.max(0, vh - rect.bottom - pad - gap);
            const spaceAbove = Math.max(0, rect.top - pad - gap);
            const searchExtra = this.searchable ? 56 : 14;
            const desiredTotal = Math.min(316, Math.max(140, this.filtered.length * 38 + searchExtra));
            const placeAbove = spaceBelow < Math.min(220, desiredTotal) && spaceAbove > spaceBelow;
            const avail = placeAbove ? spaceAbove : spaceBelow;
            const listMaxH = Math.max(112, Math.min(248, avail - searchExtra - 10));
            const w = Math.min(vw - pad * 2, Math.max(rect.width, 224));
            let left = this.alignRight ? (rect.right - w) : rect.left;
            left = Math.max(pad, Math.min(left, vw - w - pad));
            this.coords = {
                top: placeAbove ? 'auto' : `${Math.round(rect.bottom + gap)}px`,
                bottom: placeAbove ? `${Math.round(vh - rect.top + gap)}px` : 'auto',
                left: `${Math.round(left)}px`,
                width: `${Math.round(w)}px`,
                maxHeight: Math.round(listMaxH),
                placeAbove,
            };
        },
        toggle() {
            if (this.open) {
                this.open = false;
                return;
            }
            this.reposition();
            this.open = true;
            this.$nextTick(() => {
                this.reposition();
                if (window.initLucide) window.initLucide();
                if (this.searchable && this.$refs.searchInput) {
                    this.$refs.searchInput.focus({ preventScroll: true });
                }
            });
        },
        isSelected(val) {
            if (this.multiple) return this.selected.includes(String(val));
            return String(this.selected) === String(val);
        },
        pick(opt) {
            if (opt.disabled) return;
            const v = String(opt.value);
            if (this.multiple) {
                if (this.selected.includes(v)) {
                    this.selected = this.selected.filter(item => item !== v);
                } else {
                    this.selected = [...this.selected, v];
                }
            } else {
                this.selected = v;
                this.open = false;
                this.search = '';
                if (this.submitOnChange) {
                    this.$nextTick(() => {
                        const f = this.$refs.root?.closest('form');
                        if (f) f.submit();
                    });
                }
            }
        },
        clear() {
            this.selected = this.multiple ? [] : '';
            this.open = false;
            this.search = '';
            if (this.submitOnChange) {
                this.$nextTick(() => {
                    const f = this.$refs.root?.closest('form');
                    if (f) f.submit();
                });
            }
        }
     }"
     @keydown.escape.window="open = false"
     @resize.window="if (open) reposition()"
     @scroll.window.capture="if (open && (!$refs.panel || !$refs.panel.contains($event.target))) reposition()"
     @click.window="if (open && !$refs.root.contains($event.target) && !($refs.panel && $refs.panel.contains($event.target))) open = false"
     {{ $attributes }}>
    @if($label)
        <span class="form-label block">{{ $label }}</span>
    @endif

    @if($name)
        <template x-if="!multiple">
            <input type="hidden" name="{{ $name }}" :value="selected">
        </template>
        <template x-if="multiple">
            <template x-for="val in selected" :key="val">
                <input type="hidden" name="{{ $name }}[]" :value="val">
            </template>
        </template>
    @endif

    <button type="button"
            x-ref="trigger"
            @click="toggle()"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            class="w-full px-3 rounded-[8px] border bg-white dark:bg-[#121215] flex items-center justify-between gap-2 text-left transition-colors cursor-pointer focus-visible:outline-none focus-visible:border-primary dark:focus-visible:border-primary focus-visible:ring-3 focus-visible:ring-primary/20 {{ $triggerHeight }}"
            :class="open ? 'border-primary dark:border-primary ring-3 ring-primary/20' : 'border-[#E5E7F0] dark:border-[#24242D] hover:border-[#C5C8D9] dark:hover:border-[#343440]'">
        <span class="truncate font-medium"
              :class="(multiple ? selected.length > 0 : String(selected) !== '') ? 'text-[#1D1E2C] dark:text-[#F4F4F6]' : 'text-[#5D6078] dark:text-[#9D9DAA]'"
              x-text="displayLabel"></span>
        <span class="flex items-center gap-1 shrink-0">
            <span role="button"
                  tabindex="0"
                  x-show="clearable && (multiple ? selected.length > 0 : String(selected) !== '')"
                  x-cloak
                  @click.stop="clear()"
                  @keydown.enter.prevent.stop="clear()"
                  @keydown.space.prevent.stop="clear()"
                  aria-label="Clear selection"
                  class="w-6 h-6 rounded-[6px] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white hover:bg-[#F4F5FF] dark:hover:bg-[#18181D] inline-flex items-center justify-center">
                <x-ui.icon name="x" class="w-3 h-3" />
            </span>
            <x-ui.icon name="chevron-down" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA] transition-transform duration-150 shrink-0" ::class="open ? 'rotate-180 text-primary-ink dark:text-primary-dark-text' : ''" />
        </span>
    </button>

    <template x-teleport="body">
        <div x-ref="panel"
             x-show="open"
             x-cloak
             x-transition:enter="ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-[0.98]"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-[0.98]"
             role="listbox"
             :style="`position: fixed; z-index: 120; top: ${coords.top}; bottom: ${coords.bottom}; left: ${coords.left}; width: ${coords.width}; box-shadow: var(--shadow-dropdown);`"
             class="bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#24242D] rounded-[10px] p-1.5 select-none">
            @if($searchable)
                <div class="p-1 mb-1.5 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                    <div class="relative flex items-center">
                        <svg class="w-3.5 h-3.5 text-[#5D6078] dark:text-[#9D9DAA] absolute left-2.5 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                        <input x-ref="searchInput"
                               type="text"
                               x-model="search"
                               @input="reposition()"
                               placeholder="Search options..."
                               class="w-full h-8.5 pl-8 pr-7 text-[12.5px] font-normal bg-[#F9F9FE] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#24242D] rounded-[7px] text-[#1D1E2C] dark:text-[#F4F4F6] placeholder-[#8E92A6] dark:placeholder-[#71717A] focus:outline-none focus:bg-white dark:focus:bg-[#18181D] focus:border-primary dark:focus:border-primary focus:ring-2 focus:ring-primary/20">
                        <button type="button"
                                x-show="search.length > 0"
                                @click="search = ''; reposition(); $refs.searchInput?.focus()"
                                aria-label="Clear filter"
                                class="absolute right-1.5 w-6 h-6 rounded-[6px] text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white hover:bg-[#F4F5FF] dark:hover:bg-[#1E1E24] inline-flex items-center justify-center">
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
                        </button>
                    </div>
                </div>
            @endif

            <div class="overflow-y-auto thin-scrollbar space-y-0.5 pr-0.5"
                 :style="`max-height: ${coords.maxHeight}px`">
                <template x-for="opt in filtered" :key="opt.value">
                    <button type="button"
                            role="option"
                            :aria-selected="isSelected(opt.value).toString()"
                            :disabled="opt.disabled"
                            @click="pick(opt)"
                            class="w-full px-3 py-2 rounded-[7px] text-left flex items-center justify-between gap-2 text-[13px] transition-colors"
                            :class="[
                                opt.disabled ? 'opacity-45 cursor-not-allowed' : 'cursor-pointer',
                                isSelected(opt.value)
                                    ? 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text font-medium'
                                    : 'text-[#1D1E2C] dark:text-[#F4F4F6] font-normal hover:bg-[#F4F5FF] dark:hover:bg-[#18181D]'
                            ]">
                        <div class="min-w-0">
                            <span class="block truncate" x-text="opt.label"></span>
                            <span x-show="opt.hint" x-text="opt.hint" class="block text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA] truncate"></span>
                        </div>
                        <svg x-show="isSelected(opt.value)" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                    </button>
                </template>

                <div x-show="filtered.length === 0" class="py-6 text-center text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                    No matching options
                </div>
            </div>
        </div>
    </template>
</div>
