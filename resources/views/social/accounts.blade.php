@extends('layouts.app')

@section('title', 'Social Accounts')
@section('page_title', 'Connected Channels')

@section('content')
@php
    $canConnect = auth()->user()?->can('connect', \App\Models\SocialAccount::class);
    $accountManager = app(\App\Services\Social\SocialAccountManager::class);

    $healthyCount = 0;
    $attentionCount = 0;
    $accountPayloads = [];

    foreach ($accounts as $acc) {
        $health = $accountManager->checkAccountHealth($acc);
        $isDemo = $acc->isDemoPlaceholder();
        $needsAttention = $isDemo || $health['status'] !== 'healthy' || !$acc->isConnected();

        if ($needsAttention) {
            $attentionCount++;
        } else {
            $healthyCount++;
        }

        $accountPayloads[$acc->id] = [
            'id' => $acc->id,
            'platform' => $acc->platform_slug,
            'platform_name' => $acc->platform?->name ?? ucfirst($acc->platform_slug),
            'name' => $acc->account_name,
            'username' => $acc->account_username ? '@' . ltrim($acc->account_username, '@') : null,
            'external_id' => $acc->account_id,
            'status' => $isDemo ? 'demo' : $health['status'],
            'connection_status' => $acc->connection_status,
            'is_demo' => $isDemo,
            'issues' => $isDemo ? ['Seeded demo token active — authorize a real live OAuth account to publish.'] : ($health['issues'] ?? []),
            'capabilities' => collect($acc->capabilities ?? [])->map(fn ($c) => ucwords(str_replace('_', ' ', $c)))->values(),
            'last_synced' => $acc->last_synced_at ? $acc->last_synced_at->format('M j, Y · h:i A') : 'Never synced',
            'expires_at' => $acc->token_expires_at ? $acc->token_expires_at->format('M j, Y · h:i A') . ' (' . $acc->token_expires_at->diffForHumans() . ')' : 'Long-lived / managed by provider',
            'connected_by' => $acc->connectedByUser?->name ?? 'System',
        ];
    }

    $configuredPlatformsCount = collect($availablePlatforms)->where('is_configured', true)->count();
@endphp

<div class="space-y-6"
     x-data="{
        connectDrawer: false,
        detailDrawer: false,
        activeAccount: null,
        accountsMap: @js($accountPayloads),
        openDetails(id) {
            this.activeAccount = this.accountsMap[id] || null;
            if (this.activeAccount) this.detailDrawer = true;
        }
     }">

    <x-ui.page-header title="Connected channels"
                      description="Authorize real publishing accounts, inspect token health, and manage platform access.">
        <x-slot:actions>
            @if(auth()->user()->hasRole('Super Admin'))
                <a href="{{ route('social.integrations') }}" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="plug" class="w-4 h-4" />
                    <span>Integration catalog</span>
                </a>
            @endif
            @if($canConnect)
                <button type="button" @click="connectDrawer = true" class="btn-base btn-primary btn-sm">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    <span>Connect channel</span>
                </button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Clean Connected Accounts Section -->
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px] text-[#5D6078] dark:text-[#A1A1AA]">
            <span>
                <span class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $healthyCount }}</span> healthy &middot;
                <span class="{{ $attentionCount > 0 ? 'font-medium text-[#B45309] dark:text-amber-300' : '' }}">{{ $attentionCount }} needing attention</span> &middot;
                <span>{{ $configuredPlatformsCount }}/{{ count($availablePlatforms) }} OAuth integrations active</span>
            </span>
        </div>

        @if($accounts->isEmpty())
            <x-ui.empty-state
                icon="share-2"
                title="No social accounts connected"
                description="Connect your brand's Facebook, Instagram, YouTube, LinkedIn, WhatsApp, or X profiles to start scheduling and publishing.">
                @if($canConnect)
                    <button type="button" @click="connectDrawer = true" class="btn-base btn-primary btn-sm">
                        <x-ui.icon name="plus" class="w-4 h-4" />
                        <span>Connect your first channel</span>
                    </button>
                @endif
            </x-ui.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach($accounts as $account)
                    @php
                        $health = $accountManager->checkAccountHealth($account);
                        $isDemo = $account->isDemoPlaceholder();
                        $initials = collect(explode(' ', trim($account->account_name ?: $account->platform_slug)))
                            ->filter()
                            ->take(2)
                            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                            ->join('') ?: 'CH';

                        $statusVariant = 'connected';
                        $statusLabel = 'Connected';
                        if ($isDemo) {
                            $statusVariant = 'warning';
                            $statusLabel = 'Demo';
                        } elseif ($account->connection_status === 'disconnected') {
                            $statusVariant = 'disconnected';
                            $statusLabel = 'Disconnected';
                        } elseif (in_array($health['status'], ['expired', 'error', 'reauth_required'], true)) {
                            $statusVariant = 'failed';
                            $statusLabel = ucfirst(str_replace('_', ' ', $health['status']));
                        } elseif ($health['status'] === 'expiring_soon') {
                            $statusVariant = 'warning';
                            $statusLabel = 'Expiring soon';
                        }
                    @endphp

                    <article class="hub-card p-5 flex flex-col justify-between gap-4 {{ $isDemo || $statusVariant === 'failed' ? 'border-[#D92D20]/30 dark:border-rose-500/35' : 'hover:border-primary-border dark:hover:border-primary/45' }} transition-colors">
                        <div class="space-y-3.5">
                            <!-- Card Header -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="relative shrink-0">
                                        @if($account->account_avatar)
                                            <img src="{{ $account->account_avatar }}"
                                                 alt="{{ $account->account_name }}"
                                                 class="w-10 h-10 rounded-[8px] object-cover border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F4F5FF] dark:bg-[#141418]"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                            <span class="hidden w-10 h-10 rounded-[8px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text font-medium text-[13px] items-center justify-center border border-primary-border dark:border-primary/35">
                                                {{ $initials }}
                                            </span>
                                        @else
                                            <span class="w-10 h-10 rounded-[8px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text font-medium text-[13px] flex items-center justify-center border border-primary-border dark:border-primary/35">
                                                {{ $initials }}
                                            </span>
                                        @endif
                                        @php
                                            $dotColor = match(strtolower($account->platform_slug)) {
                                                'instagram' => '#C13584',
                                                'facebook' => '#1877F2',
                                                'linkedin' => '#0A66C2',
                                                'youtube' => '#E62117',
                                                'whatsapp' => '#00865A',
                                                default => '#1D1E2C',
                                            };
                                        @endphp
                                        <span class="absolute -bottom-1 -right-1 w-3 h-3 rounded-full ring-2 ring-white dark:ring-[#0B0B0D]"
                                              style="background-color: {{ $dotColor }};"
                                              aria-hidden="true"
                                              title="{{ ucfirst($account->platform_slug) }}"></span>
                                    </div>

                                    <div class="min-w-0">
                                        <h2 class="text-[14.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate">{{ $account->account_name }}</h2>
                                        <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] truncate">
                                            {{ $account->account_username ? '@' . ltrim($account->account_username, '@') : ($account->platform?->name ?? ucfirst($account->platform_slug)) }}
                                        </p>
                                    </div>
                                </div>

                                <x-ui.status-badge :status="$statusVariant" :label="$statusLabel" />
                            </div>

                            <!-- Issue Notice -->
                            @if($isDemo)
                                <p class="text-[12px] font-normal text-[#B45309] dark:text-amber-300 bg-[#FEF4E6] dark:bg-amber-500/15 rounded-[6px] px-3 py-2 leading-snug">
                                    Seeded placeholder token. Authorize live OAuth to enable real publishing.
                                </p>
                            @elseif(!empty($health['issues']))
                                <p class="text-[12px] font-normal text-[#D92D20] dark:text-rose-400 bg-[#FEF2F2] dark:bg-rose-500/15 rounded-[6px] px-3 py-2 leading-snug">
                                    {{ $health['issues'][0] }}
                                </p>
                            @endif

                            <!-- Sync Summary -->
                            <div class="flex items-center justify-between gap-2 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] pt-1">
                                <span>Synced {{ $account->last_synced_at?->diffForHumans() ?? 'never' }}</span>
                                <span>{{ $account->token_expires_at ? 'Expires ' . $account->token_expires_at->diffForHumans() : 'Managed token' }}</span>
                            </div>
                        </div>

                        <!-- Actions Footer -->
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                            <button type="button"
                                    @click="openDetails({{ $account->id }})"
                                    class="btn-base btn-ghost btn-sm min-h-[34px]">
                                <x-ui.icon name="info" class="w-3.5 h-3.5" />
                                <span>Details</span>
                            </button>

                            <div class="flex items-center gap-2 ml-auto">
                                @can('reauthorize', $account)
                                    <form action="{{ route('social.reauthorize', $account) }}" method="POST" data-single-submit>
                                        @csrf
                                        <button type="submit" class="btn-base btn-sm min-h-[34px] {{ $isDemo || $statusVariant === 'failed' ? 'btn-primary' : 'btn-secondary' }}">
                                            <x-ui.icon name="refresh-cw" class="w-3.5 h-3.5" />
                                            <span>{{ $account->connection_status === 'disconnected' || $isDemo ? 'Authorize' : 'Reconnect' }}</span>
                                        </button>
                                    </form>
                                @endcan

                                @if($account->isConnected())
                                    @can('disconnect', $account)
                                        <form action="{{ route('social.disconnect', $account) }}" method="POST"
                                              data-confirm="Disconnect '{{ $account->account_name }}'? Queued jobs to this account will halt until reauthorized."
                                              data-confirm-title="Disconnect channel">
                                            @csrf
                                            <button type="submit" class="btn-base btn-danger-outline btn-sm min-h-[34px]">
                                                <span>Disconnect</span>
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Connect Channel Drawer -->
    <x-ui.drawer show="connectDrawer" title="Connect a social channel" subtitle="Choose an OAuth-configured platform to add a new destination.">
        <div class="space-y-2.5">
            @foreach($availablePlatforms as $slug => $platform)
                @php
                    $pColor = match(strtolower($slug)) {
                        'instagram' => '#C13584',
                        'facebook' => '#1877F2',
                        'linkedin' => '#0A66C2',
                        'youtube' => '#E62117',
                        'whatsapp' => '#00865A',
                        default => '#1D1E2C',
                    };
                @endphp
                <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-[8px] text-white font-medium text-[12px] flex items-center justify-center shrink-0 uppercase"
                              style="background-color: {{ $pColor }};">
                            {{ $slug === 'twitter' ? 'X' : strtoupper(substr($slug, 0, 2)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $platform['name'] }}</div>
                            <div class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] truncate">
                                {{ $platform['is_configured'] ? 'Ready to authorize via official OAuth 2.0' : 'Configure Client ID & Secret in Settings first' }}
                            </div>
                        </div>
                    </div>
                    @if($platform['is_configured'])
                        <a href="{{ route('social.connect', $slug) }}" class="btn-base btn-primary btn-sm shrink-0">
                            Authorize
                        </a>
                    @elseif(auth()->user()->hasRole('Super Admin'))
                        <a href="{{ route('settings.integrations') }}" class="btn-base btn-secondary btn-sm shrink-0">
                            Add keys
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    </x-ui.drawer>

    <!-- Channel Diagnostics Drawer -->
    <x-ui.drawer show="detailDrawer" title="Channel diagnostics" subtitle="Capabilities, authorization health, and ownership.">
        <template x-if="activeAccount">
            <div class="space-y-5">
                <div class="p-4 rounded-[10px] bg-primary-soft/70 dark:bg-primary/15 border border-primary-border dark:border-primary/35 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6] truncate" x-text="activeAccount.name"></div>
                        <div class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] truncate" x-text="(activeAccount.platform_name || '') + (activeAccount.username ? ' · ' + activeAccount.username : '')"></div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-[5px] text-[11px] font-medium uppercase bg-white dark:bg-[#0B0B0D] border border-primary-border dark:border-primary/35 text-primary-ink dark:text-primary-dark-text" x-text="activeAccount.connection_status"></span>
                </div>

                <template x-if="activeAccount.issues && activeAccount.issues.length">
                    <div class="p-3.5 rounded-[8px] bg-[#FEF2F2] dark:bg-rose-500/15 border border-[#D92D20]/30 space-y-1">
                        <div class="text-[11px] font-medium uppercase tracking-[0.06em] text-[#D92D20] dark:text-rose-400">Active diagnostics</div>
                        <template x-for="issue in activeAccount.issues" :key="issue">
                            <p class="text-[12.5px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="issue"></p>
                        </template>
                    </div>
                </template>

                <dl class="divide-y divide-[#E5E7F0] dark:divide-[#1E1E24] rounded-[10px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] px-4">
                    <div class="py-3 flex items-center justify-between gap-4 text-[12.5px]">
                        <dt class="font-normal text-[#5D6078] dark:text-[#A1A1AA]">External Account ID</dt>
                        <dd class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6] font-mono text-[12px]" x-text="activeAccount.external_id || '—'"></dd>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-4 text-[12.5px]">
                        <dt class="font-normal text-[#5D6078] dark:text-[#A1A1AA]">Connected by</dt>
                        <dd class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="activeAccount.connected_by"></dd>
                    </div>
                    <div class="py-3 flex items-center justify-between gap-4 text-[12.5px]">
                        <dt class="font-normal text-[#5D6078] dark:text-[#A1A1AA]">Last synced</dt>
                        <dd class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="activeAccount.last_synced"></dd>
                    </div>
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[12.5px]">
                        <dt class="font-normal text-[#5D6078] dark:text-[#A1A1AA]">Token expires</dt>
                        <dd class="font-medium text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="activeAccount.expires_at"></dd>
                    </div>
                </dl>

                <div>
                    <div class="text-[11.5px] font-medium uppercase tracking-[0.06em] text-[#5D6078] dark:text-[#A1A1AA] mb-2">Declared capabilities</div>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="cap in activeAccount.capabilities" :key="cap">
                            <span class="px-2.5 py-1 rounded-[6px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] text-[12px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="cap"></span>
                        </template>
                        <template x-if="!activeAccount.capabilities || activeAccount.capabilities.length === 0">
                            <span class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">No explicit capability tags recorded.</span>
                        </template>
                    </div>
                </div>

                <div class="p-3.5 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] flex items-center gap-2.5 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                    <x-ui.icon name="shield-check" class="w-4 h-4 text-[#00865A] dark:text-emerald-400 shrink-0" />
                    <span>Access &amp; refresh tokens remain encrypted at rest and are never exposed in client telemetry.</span>
                </div>
            </div>
        </template>
    </x-ui.drawer>
</div>
@endsection
