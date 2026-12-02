@extends('layouts.app')

@section('title', 'API Integrations')
@section('page_title', 'API Integrations')

@section('content')
<div class="space-y-6">
    <div class="hub-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-[10px] bg-[#111114] text-[#FFD426] flex items-center justify-center shrink-0">
                <i data-lucide="shield" class="w-5 h-5"></i>
            </div>
            <div>
                <h2 class="text-[16px] font-semibold text-[#111114]">OAuth 2.0 platform integrations</h2>
                <p class="text-[13px] text-[#52525B] mt-0.5">
                    Configure developer app credentials. All tokens and client secrets are encrypted at rest.
                </p>
            </div>
        </div>
        <a href="{{ route('settings.integrations') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto shrink-0">
            <i data-lucide="key" class="w-4 h-4"></i>
            <span>Manage client secrets</span>
        </a>
    </div>

    <!-- Platforms Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        @foreach($platforms as $p)
        @php
            $isConfigured = $p['is_configured'];
            $slug = $p['slug'];
            $pColor = match($slug) {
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
        <div class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-[10px] text-white flex items-center justify-center shrink-0" style="background-color: {{ $pColor }};">
                            <i data-lucide="{{ $slug === 'twitter' ? 'twitter' : ($slug === 'youtube' ? 'youtube' : ($slug === 'instagram' ? 'instagram' : ($slug === 'whatsapp' ? 'message-circle' : ($slug === 'threads' ? 'at-sign' : 'share-2')))) }}" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold text-[15px] text-[#111114] truncate">{{ $p['name'] }}</h3>
                            <span class="text-[12px] text-[#52525B]">OAuth 2.0</span>
                        </div>
                    </div>

                    @if($isConfigured)
                        <x-ui.status-badge status="connected" label="Configured" />
                    @else
                        <x-ui.status-badge status="warning" label="Setup needed" />
                    @endif
                </div>

                <p class="text-[13px] text-[#52525B] leading-relaxed line-clamp-2">{{ $p['description'] }}</p>

                <div class="mt-4 p-3 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] space-y-2.5 text-[12px]">
                    <div>
                        <span class="font-medium text-[#111114] block mb-1">Callback URI</span>
                        <code class="block p-2 rounded-[8px] bg-white border border-[#E4E4E7] font-mono text-[11px] text-[#111114] select-all break-all">
                            {{ url("/social/oauth/{$slug}/callback") }}
                        </code>
                    </div>

                    <div>
                        <span class="font-medium text-[#111114] block mb-1">Required permissions</span>
                        <p class="font-mono text-[11px] text-[#52525B] leading-relaxed break-words">
                            {{ implode(' • ', array_slice($p['scopes'], 0, 4)) }}@if(count($p['scopes']) > 4) (+{{ count($p['scopes']) - 4 }} more)@endif
                        </p>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                <a href="{{ route('settings.integrations') }}" class="btn-base btn-secondary btn-sm">
                    Credentials
                </a>

                @if($isConfigured)
                <a href="{{ route('social.connect', $slug) }}" class="btn-base btn-primary btn-sm">
                    <i data-lucide="link" class="w-3.5 h-3.5"></i>
                    <span>Connect</span>
                </a>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
