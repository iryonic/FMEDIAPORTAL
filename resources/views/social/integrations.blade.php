@extends('layouts.app')

@section('title', 'Social Integrations')
@section('page_title', 'Integrations Catalog')

@section('content')
@php
    $configured = collect($platforms)->filter(fn ($p) => !empty($p['is_configured']));
    $unconfigured = collect($platforms)->filter(fn ($p) => empty($p['is_configured']));

    $catalogMap = [];
    foreach ($platforms as $slug => $p) {
        $catalogMap[$slug] = [
            'slug' => $slug,
            'name' => $p['name'],
            'description' => $p['description'] ?: 'Official OAuth 2.0 application integration for scheduled and live content publishing.',
            'is_configured' => (bool) $p['is_configured'],
            'accounts_count' => (int) ($p['accounts_count'] ?? 0),
            'scopes' => array_values((array) ($p['scopes'] ?? [])),
            'setup_guide' => $p['setup_guide'] ?: "Register an OAuth application on the {$p['name']} developer console, whitelist the Authorized Redirect URI below, and paste your Client ID & Client Secret in Settings -> API Integrations.",
            'callback_url' => url("/social/oauth/{$slug}/callback"),
            'connect_url' => route('social.connect', $slug),
            'settings_url' => route('settings.integrations'),
        ];
    }
@endphp

<div class="space-y-6"
     x-data="{
        q: '',
        guideOpen: false,
        activeItem: null,
        catalog: @js($catalogMap),
        matches(name, desc) {
            const needle = this.q.trim().toLowerCase();
            if (!needle) return true;
            return (name + ' ' + desc).toLowerCase().includes(needle);
        },
        openGuide(slug) {
            this.activeItem = this.catalog[slug] || null;
            if (this.activeItem) this.guideOpen = true;
        },
        copyCallback(url) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => {
                    window.AppToast?.show('Redirect URI copied to clipboard.', 'success');
                });
            }
        }
     }">

    <x-ui.page-header title="OAuth integrations catalog"
                      description="Review configured developer applications, inspect API scopes, and copy callback URLs.">
        <x-slot:actions>
            <a href="{{ route('social.accounts') }}" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="share-2" class="w-4 h-4" />
                <span>Connected accounts</span>
            </a>
            <a href="{{ route('settings.integrations') }}" class="btn-base btn-primary btn-sm">
                <x-ui.icon name="key-round" class="w-4 h-4" />
                <span>Configure API keys</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Search & Status Filter Bar -->
    <div class="hub-card p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-md">
            <x-ui.icon name="search" class="w-4 h-4 text-[#8E92A6] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input type="text"
                   x-model="q"
                   placeholder="Filter integrations by platform or capability..."
                   class="form-input !pl-10 !h-9">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded-[6px] bg-[#ECFDF5] text-[#00865A] border border-[#A7F3D0] dark:bg-[#06281D] dark:text-[#34D399] dark:border-[#0E4A35] text-[12px] font-medium tabular-nums">
                {{ $configured->count() }} configured
            </span>
            <span class="px-2.5 py-1 rounded-[6px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A1A1B5] text-[12px] font-medium tabular-nums">
                {{ $unconfigured->count() }} pending keys
            </span>
        </div>
    </div>

    <!-- Section 1: Configured Integrations -->
    <section class="space-y-3.5">
        <div class="flex items-center gap-2">
            <x-ui.icon name="check-circle-2" class="w-4 h-4 text-[#00865A] dark:text-[#34D399]" />
            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Configured &amp; ready</h2>
            <span class="text-[12px] text-[#5D6078] dark:text-[#8E92A6] tabular-nums">({{ $configured->count() }})</span>
        </div>

        @if($configured->isEmpty())
            <x-ui.empty-state icon="key-round"
                              title="No OAuth applications configured yet"
                              description="Add at least one platform Client ID and Secret to authorize social accounts.">
                <x-slot:action>
                    <a href="{{ route('settings.integrations') }}" class="btn-base btn-primary btn-sm">Add API credentials</a>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach($configured as $slug => $platform)
                    @php
                        $pColor = match(strtolower($slug)) {
                            'instagram' => '#C13584',
                            'facebook' => '#1877F2',
                            'linkedin' => '#0A66C2',
                            'youtube' => '#D41E15',
                            'whatsapp' => '#00865A',
                            'twitter', 'x' => '#1D1E2C',
                            default => '#673DE6',
                        };
                    @endphp
                    <article class="hub-card p-5 flex flex-col justify-between gap-4 hover:border-primary-border dark:hover:border-primary-border transition-colors"
                             x-show="matches('{{ addslashes($platform['name']) }}', '{{ addslashes($platform['description'] ?? '') }}')">
                        <div class="space-y-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-[8px] text-white font-semibold text-[12px] flex items-center justify-center shrink-0 uppercase"
                                          style="background-color: {{ $pColor }};">
                                        {{ in_array(strtolower($slug), ['twitter', 'x'], true) ? 'X' : strtoupper(substr($slug, 0, 2)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $platform['name'] }}</h3>
                                        <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] tabular-nums">
                                            {{ $platform['accounts_count'] }} connected {{ Str::plural('account', $platform['accounts_count']) }}
                                        </p>
                                    </div>
                                </div>
                                <x-ui.status-badge status="connected" label="Configured" />
                            </div>

                            <p class="text-[13px] text-[#5D6078] dark:text-[#A1A1B5] leading-relaxed">
                                {{ $platform['description'] ?: "Official {$platform['name']} OAuth application ready for authorization and multi-format publishing." }}
                            </p>

                            <div class="space-y-1.5">
                                <div class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#8E92A6]">Required API scopes</div>
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($platform['scopes'] ?? [] as $scope)
                                        <span class="px-2 py-0.5 rounded-[6px] bg-primary-soft dark:bg-primary-soft border border-primary-border/70 dark:border-primary-border font-mono text-[11px] font-medium text-primary dark:text-primary-dark-text">
                                            {{ $scope }}
                                        </span>
                                    @empty
                                        <span class="text-[12px] text-[#5D6078] dark:text-[#8E92A6]">Standard publishing &amp; profile scopes</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3.5 border-t border-[#E5E7F0] dark:border-[#26262C]">
                            <button type="button"
                                    @click="openGuide('{{ $slug }}')"
                                    class="btn-base btn-ghost btn-sm">
                                <x-ui.icon name="book-open" class="w-3.5 h-3.5" />
                                <span>Setup &amp; Redirect URI</span>
                            </button>

                            <div class="flex items-center gap-2 ml-auto">
                                <a href="{{ route('settings.integrations') }}" class="btn-base btn-secondary btn-sm">
                                    <span>Edit keys</span>
                                </a>
                                <a href="{{ route('social.connect', $slug) }}" class="btn-base btn-primary btn-sm">
                                    <x-ui.icon name="plus" class="w-3.5 h-3.5" />
                                    <span>Connect account</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Section 2: Unconfigured Providers -->
    @if($unconfigured->isNotEmpty())
    <section class="space-y-3.5">
        <div class="flex items-center gap-2">
            <x-ui.icon name="key-round" class="w-4 h-4 text-[#B45309] dark:text-[#FBBF24]" />
            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Available providers (keys pending)</h2>
            <span class="text-[12px] text-[#5D6078] dark:text-[#8E92A6] tabular-nums">({{ $unconfigured->count() }})</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($unconfigured as $slug => $platform)
                @php
                    $pColor = match(strtolower($slug)) {
                        'instagram' => '#C13584',
                        'facebook' => '#1877F2',
                        'linkedin' => '#0A66C2',
                        'youtube' => '#D41E15',
                        'whatsapp' => '#00865A',
                        'twitter', 'x' => '#1D1E2C',
                        default => '#673DE6',
                    };
                @endphp
                <article class="hub-card p-5 flex flex-col justify-between gap-4 bg-[#F9F9FE]/70 dark:bg-[#0B0B0D]"
                         x-show="matches('{{ addslashes($platform['name']) }}', '{{ addslashes($platform['description'] ?? '') }}')">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-10 h-10 rounded-[8px] text-white font-semibold text-[12px] flex items-center justify-center shrink-0 uppercase"
                                      style="background-color: {{ $pColor }};">
                                    {{ in_array(strtolower($slug), ['twitter', 'x'], true) ? 'X' : strtoupper(substr($slug, 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $platform['name'] }}</h3>
                                    <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5]">Credentials required</span>
                                </div>
                            </div>
                            <x-ui.status-badge status="draft" label="Not set" />
                        </div>

                        <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5] leading-relaxed">
                            {{ $platform['description'] ?: "Register your developer app credentials to unlock {$platform['name']} authorization." }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                        <button type="button"
                                @click="openGuide('{{ $slug }}')"
                                class="btn-base btn-ghost btn-sm">
                            <x-ui.icon name="code-2" class="w-3.5 h-3.5" />
                            <span>Callback URI</span>
                        </button>
                        <a href="{{ route('settings.integrations') }}" class="btn-base btn-soft btn-sm">
                            <x-ui.icon name="key-round" class="w-3.5 h-3.5" />
                            <span>Add app keys</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
    @endif

    <!-- Setup Guide & Callback URI Drawer -->
    <x-ui.drawer show="guideOpen" title="Integration setup guide" subtitle="Copy your exact OAuth callback URI and review requested scopes.">
        <template x-if="activeItem">
            <div class="space-y-5">
                <div class="p-4 rounded-[8px] bg-primary-soft dark:bg-primary-soft border border-primary-border dark:border-primary-border flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate" x-text="activeItem.name"></h3>
                        <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5]" x-text="activeItem.is_configured ? 'App credentials stored & encrypted' : 'Credentials not entered yet'"></p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-[6px] text-[11px] font-medium shrink-0"
                          :class="activeItem.is_configured ? 'bg-[#ECFDF5] text-[#00865A] dark:bg-[#06281D] dark:text-[#34D399]' : 'bg-[#FFFBEB] text-[#B45309] dark:bg-[#291E05] dark:text-[#FBBF24]'"
                          x-text="activeItem.is_configured ? 'Ready' : 'Pending'"></span>
                </div>

                <div class="space-y-2">
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">Authorised Redirect URI</label>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly :value="activeItem.callback_url" class="form-input font-mono text-[12px] bg-[#F9F9FE] dark:bg-[#121216]">
                        <button type="button" @click="copyCallback(activeItem.callback_url)" class="btn-base btn-secondary btn-md shrink-0">
                            <x-ui.icon name="copy" class="w-4 h-4" />
                            <span>Copy</span>
                        </button>
                    </div>
                    <p class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5]">Paste this exact HTTPS URL inside your provider's OAuth app settings.</p>
                </div>

                <div class="space-y-2">
                    <div class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">Setup instructions</div>
                    <div class="p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[13px] text-[#1D1E2C] dark:text-[#E5E7F0] leading-relaxed whitespace-pre-line" x-text="activeItem.setup_guide"></div>
                </div>

                <template x-if="activeItem.scopes && activeItem.scopes.length">
                    <div class="space-y-2">
                        <div class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">Declared OAuth scopes</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="scope in activeItem.scopes" :key="scope">
                                <span class="px-2.5 py-1 rounded-[6px] bg-primary-soft dark:bg-primary-soft border border-primary-border/60 dark:border-primary-border font-mono text-[11.5px] font-medium text-primary dark:text-primary-dark-text" x-text="scope"></span>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <a :href="activeItem.settings_url" class="btn-base btn-secondary btn-md flex-1">
                        Manage API Keys
                    </a>
                    <template x-if="activeItem.is_configured">
                        <a :href="activeItem.connect_url" class="btn-base btn-primary btn-md flex-1">
                            Authorize Now
                        </a>
                    </template>
                </div>
            </div>
        </template>
    </x-ui.drawer>
</div>
@endsection
