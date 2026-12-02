@extends('layouts.app')

@section('title', 'Connected Accounts')
@section('page_title', 'Connected Accounts')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Official brand channels"
        description="Connected social profiles ready for publishing with encrypted OAuth credentials">
        <x-slot:actions>
            @can('manage', App\Models\SocialAccount::class)
            <a href="{{ route('social.integrations') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="sliders" class="w-4 h-4"></i>
                <span>API credentials</span>
            </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if($accounts->isEmpty())
        <x-ui.empty-state
            icon="link-2"
            title="No connected channels"
            description="Configure an OAuth 2.0 integration and authorise an official brand account to start publishing."
            :actionHref="route('social.integrations')"
            actionLabel="Configure integrations" />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach($accounts as $acc)
            @php
                $pColor = match($acc->platform_slug) {
                    'instagram' => '#C13584',
                    'facebook' => '#1877F2',
                    'linkedin' => '#0A66C2',
                    'youtube' => '#E62117',
                    'threads' => '#101010',
                    'whatsapp' => '#25D366',
                    'pinterest' => '#BD081C',
                    default => '#111111',
                };
            @endphp
            <div class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3.5">
                        <x-ui.platform-badge :platform="$acc->platform_slug" />
                        <x-ui.status-badge :status="$acc->connection_status" />
                    </div>

                    <div class="flex items-center gap-3 mb-3.5">
                        <div class="relative shrink-0">
                            <img src="{{ $acc->account_avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($acc->account_name) }}"
                                 alt="{{ $acc->account_name }}"
                                 class="w-11 h-11 rounded-[10px] object-cover border border-[#E4E4E7]">
                            <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full border-2 border-white"
                                  style="background-color: {{ $pColor }};"
                                  aria-hidden="true"></span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-[15px] text-[#111114] truncate">{{ $acc->account_name }}</h3>
                            <span class="text-[12px] text-[#52525B] block truncate">{{ $acc->account_username }}</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px] space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[#52525B]">Token status</span>
                            <span class="font-medium text-[#111114] tabular-nums">
                                {{ $acc->token_expires_at ? 'Expires ' . $acc->token_expires_at->diffForHumans() : 'Active / Long-lived' }}
                            </span>
                        </div>
                        @if($acc->metrics)
                        <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-[#E4E4E7]">
                            <span class="text-[#52525B]">Audience</span>
                            <span class="font-semibold text-[#111114] tabular-nums">
                                {{ number_format($acc->metrics['followers'] ?? ($acc->metrics['subscribers'] ?? 0)) }}
                            </span>
                        </div>
                        @endif
                    </div>

                    @if($acc->error_message)
                    <div class="p-2.5 rounded-[10px] bg-[#FEF2F2] border border-[#FECACA] text-[12px] text-[#DC2626] mt-3 font-medium flex items-start gap-2">
                        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <span>{{ $acc->error_message }}</span>
                    </div>
                    @endif
                </div>

                @can('manage', $acc)
                <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    @if($acc->connection_status !== 'connected')
                        <form action="{{ route('social.reauthorize', $acc) }}" method="POST" data-single-submit>
                            @csrf
                            <button type="submit" class="btn-base btn-primary btn-sm">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                                <span>Reconnect</span>
                            </button>
                        </form>
                    @else
                        <span class="text-[12px] text-[#15803D] font-medium inline-flex items-center gap-1.5">
                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Ready to publish
                        </span>
                    @endif

                    <form action="{{ route('social.disconnect', $acc) }}" method="POST"
                          data-confirm="Disconnect '{{ $acc->account_name }}'? Broadcasts targeting this channel will pause."
                          data-confirm-title="Disconnect channel">
                        @csrf
                        <button type="submit" class="btn-base btn-ghost btn-sm !text-[#DC2626] hover:!bg-[#FEF2F2]">
                            Disconnect
                        </button>
                    </form>
                </div>
                @endcan
            </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
