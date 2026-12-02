@extends('layouts.app')

@section('title', 'OAuth Credentials')
@section('page_title', 'Settings')

@section('content')
<div class="space-y-6">
    @include('settings._tabs')

    <x-ui.page-header
        title="Developer API credentials"
        description="Configure OAuth Client IDs and Secrets from each platform portal. Existing secrets stay encrypted and masked unless replaced." />

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        @foreach($platforms as $p)
        @php
            $cred = $creds[$p->slug] ?? [];
            $hasClientId = !empty($cred['client_id']);
            $hasSecret = !empty($cred['client_secret']);
            $isConfigured = $hasClientId && $hasSecret;
            $pColor = match($p->slug) {
                'instagram' => '#C13584',
                'facebook' => '#1877F2',
                'linkedin' => '#0A66C2',
                'youtube' => '#E62117',
                'threads' => '#101010',
                'whatsapp' => '#128C7E',
                'pinterest' => '#BD081C',
                default => '#111111',
            };
        @endphp
        <div class="hub-card p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E4E4E7]">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-[10px] text-white flex items-center justify-center font-semibold text-[12px] shrink-0 uppercase" style="background-color: {{ $pColor }};">
                        {{ substr($p->slug, 0, 2) }}
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-semibold text-[15px] text-[#111114] truncate">{{ $p->name }} credentials</h3>
                        <span class="text-[12px] text-[#52525B]">OAuth 2.0 application keys</span>
                    </div>
                </div>
                <div class="shrink-0">
                    @if($isConfigured)
                        <x-ui.status-badge status="connected" label="Configured" />
                    @else
                        <x-ui.status-badge status="warning" label="Incomplete" />
                    @endif
                </div>
            </div>

            <form action="{{ route('settings.integrations.update', $p->slug) }}" method="POST" class="space-y-4" data-single-submit>
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="{{ $p->slug }}_client_id" class="form-label">Client ID / App Key</label>
                        <input id="{{ $p->slug }}_client_id"
                               type="text"
                               name="client_id"
                               value="{{ $cred['client_id'] ?? '' }}"
                               class="form-input font-mono text-[13px]"
                               placeholder="e.g. {{ $p->slug }}_client_id">
                    </div>

                    <div>
                        <label for="{{ $p->slug }}_app_id" class="form-label">App ID (optional)</label>
                        <input id="{{ $p->slug }}_app_id"
                               type="text"
                               name="app_id"
                               value="{{ $cred['app_id'] ?? '' }}"
                               class="form-input font-mono text-[13px]"
                               placeholder="Optional partner app ID">
                    </div>
                </div>

                <div>
                    <x-ui.password-input
                        id="{{ $p->slug }}_client_secret"
                        name="client_secret"
                        label="Client secret"
                        autocomplete="new-password"
                        :hint="$hasSecret ? 'Encrypted secret is currently stored. Leave blank to keep the existing secret.' : 'Enter the OAuth client secret from the developer console.'"
                        :placeholder="$hasSecret ? '•••••••••••••••• (stored)' : 'Enter client secret'" />

                    @if($hasSecret)
                        <label class="inline-flex items-center gap-2 mt-2 text-[12px] text-[#52525B] cursor-pointer">
                            <input type="checkbox" name="clear_client_secret" value="1" class="rounded-[4px] border-[#D4D4D8] accent-[#111114]">
                            <span>Remove stored client secret</span>
                        </label>
                    @endif
                </div>

                <div>
                    <label for="{{ $p->slug }}_redirect_uri" class="form-label text-[12px] text-[#52525B]">Authorised redirect URI</label>
                    <input id="{{ $p->slug }}_redirect_uri"
                           type="url"
                           name="redirect_uri"
                           value="{{ $cred['redirect_uri'] ?? url("/social/oauth/{$p->slug}/callback") }}"
                           class="form-input font-mono text-[12px]">
                </div>

                <div class="pt-2 flex flex-wrap items-center justify-between gap-2 border-t border-[#E4E4E7]">
                    @if($isConfigured)
                        <a href="{{ route('social.connect', $p->slug) }}" class="btn-base btn-secondary btn-sm w-full sm:w-auto">
                            <i data-lucide="link" class="w-3.5 h-3.5"></i>
                            <span>Authorize {{ $p->name }} account</span>
                        </a>
                    @else
                        <span class="text-[12px] text-[#71717A]">Save keys to enable OAuth login</span>
                    @endif
                    <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                        Save {{ $p->name }} credentials
                    </button>
                </div>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endsection
