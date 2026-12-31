@extends('layouts.app')

@section('title', 'OAuth Credentials')
@section('page_title', 'Settings')

@section('content')
@php
    $configuredList = [];
    $pendingList = [];
    foreach ($platforms as $p) {
        $cred = $creds[$p->slug] ?? [];
        $hasClientId = !empty($cred['client_id']);
        $hasSecret = !empty($cred['client_secret']);
        $entry = ['platform' => $p, 'cred' => $cred, 'hasClientId' => $hasClientId, 'hasSecret' => $hasSecret, 'ready' => $hasClientId && $hasSecret];
        if ($entry['ready']) {
            $configuredList[] = $entry;
        } else {
            $pendingList[] = $entry;
        }
    }
    $orderedPlatforms = array_merge($configuredList, $pendingList);
@endphp

<div class="flex flex-col xl:flex-row gap-6 items-start" x-data="integrationsSettings">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="OAuth credentials"
                          description="Store encrypted OAuth 2.0 application keys per social network, check connected account counts, and copy callback URIs.">
            <x-slot:actions>
                <a href="{{ route('social.accounts') }}" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="share-2" class="w-4 h-4" />
                    <span>Connected channels</span>
                </a>
                <span class="px-2.5 py-1 rounded-[6px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] border border-[#A7F3D0] dark:border-[#0E4A35] text-[12px] font-medium tabular-nums">
                    {{ count($configuredList) }} / {{ count($orderedPlatforms) }} active
                </span>
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Filter & Search Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="inline-flex items-center p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430] gap-0.5 self-start" role="group" aria-label="Filter integrations">
                <button type="button" @click="filter = 'all'" class="h-7 px-3 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer" :class="filter === 'all' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">All ({{ count($orderedPlatforms) }})</button>
                <button type="button" @click="filter = 'configured'" class="h-7 px-3 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer" :class="filter === 'configured' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Configured ({{ count($configuredList) }})</button>
                <button type="button" @click="filter = 'pending'" class="h-7 px-3 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer" :class="filter === 'pending' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Pending ({{ count($pendingList) }})</button>
            </div>

            <div class="relative w-full sm:w-56">
                <x-ui.icon name="search" class="w-3.5 h-3.5 text-[#8E92A6] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                <input type="text" x-model="q" placeholder="Search platform..." aria-label="Search platforms" class="form-input !min-h-[36px] !h-9 !pl-8 !pr-7 !text-[12.5px]">
                <button type="button" x-show="q.length > 0" x-cloak @click="q = ''" aria-label="Clear search" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#8E92A6] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer">
                    <x-ui.icon name="x" class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            @foreach($orderedPlatforms as $item)
                @php
                    $p = $item['platform'];
                    $cred = $item['cred'];
                    $hasSecret = $item['hasSecret'];
                    $isConfigured = $item['ready'];
                    $connCount = (int) ($connectedCountsBySlug[$p->slug] ?? 0);
                    $guide = $setupGuides[$p->slug] ?? null;
                    $pColor = match ($p->slug) {
                        'instagram' => '#C13584',
                        'facebook' => '#1877F2',
                        'linkedin' => '#0A66C2',
                        'youtube' => '#D41E15',
                        'whatsapp' => '#00865A',
                        'twitter', 'x', 'tiktok', 'threads' => '#1D1E2C',
                        default => '#673DE6',
                    };
                    $redirectUri = $cred['redirect_uri'] ?? url("/social/oauth/{$p->slug}/callback");
                @endphp

                <div x-show="visibleCard({{ $isConfigured ? 'true' : 'false' }}, {{ json_encode($p->name . ' ' . $p->slug) }})"
                     class="hub-card overflow-hidden {{ $isConfigured ? 'border-[#00865A]/30 dark:border-[#34D399]/30' : '' }}">
                    <div class="px-5 py-4 border-b border-[#E5E7F0] dark:border-[#26262C] bg-[#F7F8FC] dark:bg-[#11131B] flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-[8px] text-white flex items-center justify-center font-semibold text-[11.5px] shrink-0 uppercase" style="background-color: {{ $pColor }};">
                                {{ in_array($p->slug, ['twitter', 'x'], true) ? 'X' : strtoupper(substr($p->slug, 0, 2)) }}
                            </span>
                            <div class="min-w-0">
                                <h2 class="font-semibold text-[14.5px] text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $p->name }} OAuth app</h2>
                                <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] tabular-nums">{{ $connCount }} connected account(s)</span>
                            </div>
                        </div>
                        <div class="shrink-0 flex items-center gap-2">
                            <x-ui.status-badge :status="$isConfigured ? 'connected' : 'warning'" :label="$isConfigured ? 'Configured' : 'Pending keys'" />
                        </div>
                    </div>

                    <form action="{{ route('settings.integrations.update', $p->slug) }}" method="POST" class="p-5 space-y-4" data-async-save>
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="{{ $p->slug }}_client_id" class="form-label">Client ID / Key</label>
                                <input id="{{ $p->slug }}_client_id"
                                       type="text"
                                       name="client_id"
                                       value="{{ $cred['client_id'] ?? '' }}"
                                       class="form-input font-mono text-[13px]"
                                       placeholder="{{ $p->slug }}_client_id">
                            </div>

                            <div>
                                <label for="{{ $p->slug }}_app_id" class="form-label">App ID (optional)</label>
                                <input id="{{ $p->slug }}_app_id"
                                       type="text"
                                       name="app_id"
                                       value="{{ $cred['app_id'] ?? '' }}"
                                       class="form-input font-mono text-[13px]"
                                       placeholder="Optional">
                            </div>
                        </div>

                        <div>
                            <x-ui.password-input
                                id="{{ $p->slug }}_client_secret"
                                name="client_secret"
                                label="Client secret"
                                autocomplete="new-password"
                                :hint="$hasSecret ? 'AES-256 encrypted secret stored. Leave blank to retain.' : 'Paste Client Secret generated in developer console.'"
                                :placeholder="$hasSecret ? '•••••••••••••••• (stored encrypted)' : 'Client secret'" />

                            @if($hasSecret)
                                <x-ui.checkbox name="clear_client_secret" value="1" size="sm" wrapper-class="mt-2.5">
                                    <span class="text-[12px] font-medium text-[#D92D20] dark:text-[#F87171]">Remove stored secret</span>
                                </x-ui.checkbox>
                            @endif
                        </div>

                        <div>
                            <label for="{{ $p->slug }}_redirect_uri" class="form-label text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">Authorised redirect URI</label>
                            <div class="flex items-center gap-2">
                                <input id="{{ $p->slug }}_redirect_uri"
                                       type="url"
                                       name="redirect_uri"
                                       value="{{ $redirectUri }}"
                                       class="form-input font-mono text-[12px] !bg-[#F7F8FC] dark:!bg-[#11131B]">
                                <button type="button"
                                        data-uri="{{ $redirectUri }}"
                                        @click="copyUri($el.dataset.uri, '{{ $p->slug }}')"
                                        class="btn-icon shrink-0"
                                        title="Copy redirect URI"
                                        aria-label="Copy redirect URI for {{ $p->name }}">
                                    <x-ui.icon name="check" class="w-4 h-4 text-[#00865A]" x-show="copiedSlug === '{{ $p->slug }}'" x-cloak />
                                    <x-ui.icon name="copy" class="w-4 h-4" x-show="copiedSlug !== '{{ $p->slug }}'" />
                                </button>
                            </div>
                        </div>

                        @if($guide)
                            <div class="rounded-[8px] border border-[#E5E7F0] dark:border-[#222430] overflow-hidden">
                                <button type="button"
                                        @click="toggleGuide('{{ $p->slug }}')"
                                        :aria-expanded="(!!openGuide['{{ $p->slug }}']).toString()"
                                        class="w-full px-3 py-2 bg-[#F7F8FC] dark:bg-[#11131B] flex items-center justify-between gap-2 text-[12px] font-medium text-[#4C4F67] dark:text-[#B0B4C8] hover:text-primary-ink dark:hover:text-primary-dark-text cursor-pointer">
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-ui.icon name="book-open" class="w-3.5 h-3.5" />
                                        Setup guide &amp; required scopes
                                    </span>
                                    <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150" ::class="openGuide['{{ $p->slug }}'] ? 'rotate-180' : ''" />
                                </button>
                                <div x-show="openGuide['{{ $p->slug }}']" x-cloak class="px-3 py-2.5 text-[12px] text-[#5D6078] dark:text-[#A1A1B5] space-y-1.5 border-t border-[#E5E7F0] dark:border-[#222430]">
                                    <p>{{ $guide['note'] }}</p>
                                    <p class="font-mono text-[11px] text-primary-ink dark:text-primary-dark-text break-words">Scopes: {{ $guide['scopes'] }}</p>
                                    <a href="{{ $guide['portal'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-medium text-primary-ink dark:text-primary-dark-text hover:underline pt-0.5">
                                        <span>Open developer portal</span>
                                        <x-ui.icon name="external-link" class="w-3 h-3" />
                                    </a>
                                </div>
                            </div>
                        @endif

                        <div class="pt-3 flex flex-wrap items-center justify-between gap-2.5 border-t border-[#E5E7F0] dark:border-[#26262C]">
                            @if($isConfigured)
                                <a href="{{ route('social.connect', $p->slug) }}" class="btn-base btn-soft btn-sm w-full sm:w-auto">
                                    <x-ui.icon name="link" class="w-3.5 h-3.5" />
                                    <span>Authorize {{ $p->name }}</span>
                                </a>
                                <x-ui.progress-button label="Save updated keys" variant="secondary" size="sm" class="w-full sm:w-auto" />
                            @else
                                <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5]">Save keys to enable OAuth</span>
                                <x-ui.progress-button label="Save API keys" variant="primary" size="sm" class="w-full sm:w-auto" />
                            @endif
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
