@extends('layouts.app')

@section('title', 'General & Security Policy')
@section('page_title', 'Settings')

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400..700&family=IBM+Plex+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Onest:wght@400;500;600;700&display=swap">
@endpush

@section('content')
@php
    $tzOpts = [];
    foreach ($timezones as $tz) { $tzOpts[$tz] = $tz; }

    $dateOpts = [];
    foreach (['M d, Y', 'd M Y', 'Y-m-d', 'm/d/Y', 'd/m/Y'] as $df) {
        $dateOpts[$df] = $df . ' (' . now()->format($df) . ')';
    }

    $timeOpts = [
        'h:i A' => '12-hour (02:30 PM)',
        'H:i' => '24-hour (14:30)',
    ];

    $landingOpts = [
        'dashboard' => 'Dashboard overview',
        'content.index' => 'Content library',
        'calendar.index' => 'Editorial calendar',
        'approvals.index' => 'Approval queue',
    ];

    $weekOpts = [
        'monday' => 'Monday',
        'sunday' => 'Sunday',
    ];

    $bannerToneOpts = [
        'info' => 'Info (Brand tint)',
        'warning' => 'Warning (Amber)',
        'success' => 'Success (Green)',
    ];

    $previewBoot = [
        'timezone' => old('timezone', $timezone),
        'dateFormat' => old('date_format', $dateFormat),
        'timeFormat' => old('time_format', $timeFormat),
        'bannerEnabled' => (bool) old('workspace_banner_enabled', $workspaceBannerEnabled ?? false),
        'bannerMessage' => (string) old('workspace_banner_message', $workspaceBannerMessage ?? ''),
        'bannerTone' => (string) old('workspace_banner_tone', $workspaceBannerTone ?? 'info'),
    ];
@endphp

<div class="flex flex-col xl:flex-row gap-6 items-start">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="General & security policy"
                          description="Configure workspace identity, regional formatting, defaults, authentication limits, brand theme, and approval mode." />

        <script>window.__fmGeneralPreviewBoot = @json($previewBoot, JSON_HEX_TAG | JSON_HEX_AMP);</script>

        <form action="{{ route('settings.general.update') }}" method="POST" class="space-y-5" data-async-save>
            @csrf

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                <x-ui.section-card class="xl:col-span-7" title="Identity & localization" icon="globe" bodyClass="space-y-4">
                    <div x-data="generalLivePreview(window.__fmGeneralPreviewBoot)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="app_name" class="form-label">Workspace app name <span class="text-[#D92D20]">*</span></label>
                                <input id="app_name" type="text" name="app_name" value="{{ old('app_name', $appName) }}" required class="form-input @error('app_name') form-input-error @enderror">
                                <x-ui.field-error field="app_name" />
                            </div>

                            <div>
                                <label for="company_name" class="form-label">Registered company <span class="text-[#D92D20]">*</span></label>
                                <input id="company_name" type="text" name="company_name" value="{{ old('company_name', $companyName) }}" required class="form-input @error('company_name') form-input-error @enderror">
                                <x-ui.field-error field="company_name" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="company_email" class="form-label">Operations email <span class="text-[#D92D20]">*</span></label>
                                <input id="company_email" type="email" name="company_email" value="{{ old('company_email', $companyEmail) }}" required class="form-input @error('company_email') form-input-error @enderror">
                                <x-ui.field-error field="company_email" />
                            </div>

                            <div>
                                <label for="support_url" class="form-label">Internal wiki URL</label>
                                <input id="support_url" type="url" name="support_url" value="{{ old('support_url', $supportUrl) }}" placeholder="https://intranet.fmmedia.in" class="form-input @error('support_url') form-input-error @enderror">
                                <x-ui.field-error field="support_url" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4"
                             @change="if ($event.target.name === 'timezone') timezone = $event.target.value; if ($event.target.name === 'date_format') dateFormat = $event.target.value; if ($event.target.name === 'time_format') timeFormat = $event.target.value;">
                            <div>
                                <label class="form-label">Default timezone <span class="text-[#D92D20]">*</span></label>
                                <x-ui.select name="timezone" :value="old('timezone', $timezone)" :options="$tzOpts" :searchable="true" />
                                <x-ui.field-error field="timezone" />
                            </div>

                            <div>
                                <label class="form-label">Date format <span class="text-[#D92D20]">*</span></label>
                                <x-ui.select name="date_format" :value="old('date_format', $dateFormat)" :options="$dateOpts" />
                                <x-ui.field-error field="date_format" />
                            </div>

                            <div>
                                <label class="form-label">Clock format <span class="text-[#D92D20]">*</span></label>
                                <x-ui.select name="time_format" :value="old('time_format', $timeFormat)" :options="$timeOpts" />
                                <x-ui.field-error field="time_format" />
                            </div>
                        </div>

                        <div class="p-3 rounded-[9px] bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#222430] flex flex-wrap items-center justify-between gap-2 text-[12px]">
                            <span class="inline-flex items-center gap-1.5 text-[#5D6078] dark:text-[#A1A1B5]">
                                <x-ui.icon name="clock" class="w-3.5 h-3.5 text-primary-ink dark:text-primary-dark-text" />
                                Live timestamp format preview
                            </span>
                            <span class="font-mono font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] tabular-nums" x-text="previewStamp()"></span>
                        </div>
                    </div>
                </x-ui.section-card>

                <x-ui.section-card class="xl:col-span-5" title="Auth & approval governance" icon="shield" bodyClass="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="login_max_attempts" class="form-label">Max attempts <span class="text-[#D92D20]">*</span></label>
                            <input id="login_max_attempts" type="number" min="3" max="15" name="login_max_attempts" value="{{ old('login_max_attempts', $loginMaxAttempts) }}" required class="form-input tabular-nums @error('login_max_attempts') form-input-error @enderror">
                            <x-ui.field-error field="login_max_attempts" />
                        </div>

                        <div>
                            <label for="login_lockout_minutes" class="form-label">Lockout (min) <span class="text-[#D92D20]">*</span></label>
                            <input id="login_lockout_minutes" type="number" min="1" max="60" name="login_lockout_minutes" value="{{ old('login_lockout_minutes', $loginLockoutMinutes) }}" required class="form-input tabular-nums @error('login_lockout_minutes') form-input-error @enderror">
                            <x-ui.field-error field="login_lockout_minutes" />
                        </div>

                        <div>
                            <label for="session_timeout_minutes" class="form-label">Idle (min)</label>
                            <input id="session_timeout_minutes" type="number" min="15" max="1440" name="session_timeout_minutes" value="{{ old('session_timeout_minutes', $sessionTimeoutMinutes ?? 120) }}" class="form-input tabular-nums @error('session_timeout_minutes') form-input-error @enderror">
                            <x-ui.field-error field="session_timeout_minutes" />
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <x-ui.toggle name="enforce_strong_passwords"
                                     label="Enforce strong passwords"
                                     description="Require mixed case, digits & symbols across all staff"
                                     :checked="old('enforce_strong_passwords', $enforceStrongPasswords)" />

                        <x-ui.toggle name="auto_approve_creator_content"
                                     label="Auto-approve Creator content & blogs"
                                     description="Creators publish immediately without manual Admin sign-off"
                                     :checked="old('auto_approve_creator_content', $autoApproveCreatorContent)" />

                        @if(($pendingApprovalsCount ?? 0) > 0)
                            <x-ui.checkbox name="flush_pending_approvals" value="1" label="Also clear {{ $pendingApprovalsCount }} waiting post(s) immediately" wrapper-class="pt-1" />
                        @endif
                    </div>

                    <div class="p-3 rounded-[8px] text-[12.5px] font-medium flex items-center gap-2.5 border {{ $autoApproveCreatorContent ? 'bg-[#ECFDF5] dark:bg-[#06281D] border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399]' : 'bg-[#F7F8FC] dark:bg-[#11131B] border-[#E5E7F0] dark:border-[#222430] text-[#5D6078] dark:text-[#A1A1B5]' }}">
                        <x-ui.icon :name="$autoApproveCreatorContent ? 'zap' : 'shield-check'" class="w-4 h-4 shrink-0" />
                        <span>{{ $autoApproveCreatorContent ? 'Auto-Approve mode is active.' : 'Editorial Review Gate is active.' }}</span>
                    </div>

                    <x-slot:footer>
                        <button type="submit" class="btn-base btn-primary btn-sm ml-auto w-full sm:w-auto ui-morph-btn" data-morph-indeterminate="1">
                            <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                            <span class="relative z-10 inline-flex items-center gap-1.5">
                                <span class="ui-morph-text">Save general policies</span>
                            </span>
                        </button>
                    </x-slot:footer>
                </x-ui.section-card>
            </div>

            <!-- Workspace Defaults & Staff Announcement Banner -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                <x-ui.section-card class="xl:col-span-5" title="Workspace defaults" icon="layout-grid" bodyClass="space-y-4">
                    <div>
                        <label class="form-label">Default landing view</label>
                        <x-ui.select name="default_landing_route" :value="old('default_landing_route', $defaultLandingRoute ?? 'dashboard')" :options="$landingOpts" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Week starts on</label>
                            <x-ui.select name="week_starts_on" :value="old('week_starts_on', $weekStartsOn ?? 'monday')" :options="$weekOpts" />
                        </div>
                        <div>
                            <label for="default_schedule_lead_hours" class="form-label">Default schedule lead (h)</label>
                            <input id="default_schedule_lead_hours" type="number" min="1" max="72" name="default_schedule_lead_hours" value="{{ old('default_schedule_lead_hours', $defaultScheduleLeadHours ?? 2) }}" class="form-input tabular-nums">
                        </div>
                    </div>
                </x-ui.section-card>

                <x-ui.section-card class="xl:col-span-7" title="Internal announcement banner" icon="megaphone" subtitle="Store a workspace-wide notice for editorial coordination or maintenance windows." bodyClass="space-y-4">
                    <div x-data="generalLivePreview(window.__fmGeneralPreviewBoot)" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                            <div class="sm:col-span-2" @change="bannerEnabled = $event.target.checked">
                                <x-ui.toggle name="workspace_banner_enabled"
                                             label="Enable announcement banner"
                                             description="Marks the workspace notice as active"
                                             :checked="old('workspace_banner_enabled', $workspaceBannerEnabled ?? false)" />
                            </div>
                            <div @change="if ($event.target.name === 'workspace_banner_tone') bannerTone = $event.target.value;">
                                <label class="form-label">Tone</label>
                                <x-ui.select name="workspace_banner_tone" :value="old('workspace_banner_tone', $workspaceBannerTone ?? 'info')" :options="$bannerToneOpts" />
                            </div>
                        </div>

                        <div>
                            <label for="workspace_banner_message" class="form-label">Banner message</label>
                            <input id="workspace_banner_message"
                                   type="text"
                                   name="workspace_banner_message"
                                   x-model="bannerMessage"
                                   maxlength="280"
                                   value="{{ old('workspace_banner_message', $workspaceBannerMessage ?? '') }}"
                                   placeholder="e.g. Scheduled API maintenance this Sunday 02:00–03:00 IST."
                                   class="form-input">
                        </div>

                        <div x-show="bannerMessage.trim().length > 0"
                             x-cloak
                             class="p-3 rounded-[9px] border text-[12.5px] font-medium flex items-center gap-2.5"
                             :class="bannerClasses()">
                            <x-ui.icon name="info" class="w-4 h-4 shrink-0" />
                            <span x-text="bannerMessage"></span>
                        </div>
                    </div>
                </x-ui.section-card>
            </div>

            <!-- Workspace Brand Primary Accent Color (Applies Globally in Light & Dark Mode) -->
            @php
                $brandBoot = [
                    'initialColor' => old('brand_primary_color', $brandPrimaryColor ?? '#673DE6'),
                    'defaultColor' => '#673DE6',
                ];
                $fontBoot = [
                    'initialFont' => old('admin_font_family', $adminFontFamily ?? 'inter'),
                    'defaultFont' => \App\Support\BrandTheme::DEFAULT_FONT,
                ];
            @endphp
            <script>
                window.__fmBrandBoot = @json($brandBoot, JSON_HEX_TAG | JSON_HEX_AMP);
                window.__fmFontBoot = @json($fontBoot, JSON_HEX_TAG | JSON_HEX_AMP);
            </script>

            <x-ui.section-card title="Workspace brand color"
                               icon="palette"
                               subtitle="Adaptive WCAG-checked primary accent for Light and Dark modes across buttons, hover/active states, toggles, focus rings, tabs, charts, and sign-in pages."
                               bodyClass="space-y-5">
                <div x-data="brandColorPicker(window.__fmBrandBoot)"
                     @async-saved.window="handleSaved($event.detail)"
                     class="space-y-5">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                        <div class="lg:col-span-5 space-y-3">
                            <label for="brand_primary_color" class="form-label">Primary accent hex</label>
                            <div class="flex items-center gap-2.5">
                                <label class="relative w-11 h-10 rounded-[8px] border border-[#D0D4E2] dark:border-[#2C2F3E] overflow-hidden shrink-0 cursor-pointer"
                                       title="Pick custom color"
                                       :style="{ backgroundColor: swatchColor() }">
                                    <input type="color"
                                           :value="nativePickerColor()"
                                           @input="applyLive($event.target.value)"
                                           aria-label="Pick brand accent color"
                                           class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                </label>

                                <input id="brand_primary_color"
                                       type="text"
                                       name="brand_primary_color"
                                       x-model="color"
                                       @input="applyLive($event.target.value)"
                                       placeholder="#673DE6"
                                       maxlength="7"
                                       class="form-input font-mono uppercase tracking-[0.02em] @error('brand_primary_color') form-input-error @enderror">

                                <button type="button"
                                        @click.prevent="resetDefault()"
                                        class="btn-base btn-secondary btn-sm shrink-0">
                                    Reset
                                </button>
                            </div>
                            <x-ui.field-error field="brand_primary_color" />
                            <p class="form-hint">Every hue automatically derives legible hover, active, soft, border, focus ring, and foreground colors for both themes.</p>
                        </div>

                        <div class="lg:col-span-7 space-y-3">
                            <span class="form-label">Curated presets</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach(($brandPresets ?? []) as $preset)
                                    <button type="button"
                                            @click.prevent="pickPreset('{{ $preset['hex'] }}')"
                                            :aria-pressed="isPresetActive('{{ $preset['hex'] }}').toString()"
                                            title="{{ $preset['name'] }} ({{ $preset['hex'] }})"
                                            class="inline-flex items-center gap-2 h-9 pl-2 pr-3 rounded-[9px] border text-[12.5px] font-medium transition-colors cursor-pointer"
                                            :class="isPresetActive('{{ $preset['hex'] }}')
                                                ? 'border-primary bg-primary-soft text-primary-ink dark:text-primary-dark-text'
                                                : 'border-[#E2E4F0] dark:border-[#262938] bg-white dark:bg-[#12141C] text-[#4C4F67] dark:text-[#B0B4C8] hover:border-[#C5C8DC] dark:hover:border-[#383C52]'">
                                        <span class="w-4 h-4 rounded-full shrink-0 ring-1 ring-black/15" style="background-color: {{ $preset['hex'] }}"></span>
                                        <span>{{ $preset['name'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Dual Light & Dark Interactive State Preview -->
                    <template x-if="preview">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                        <!-- Light Theme Surface Preview -->
                        <div class="rounded-[10px] border border-[#E5E7F0] bg-white p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#1D1E2C]">
                                    <x-ui.icon name="sun" size="xs" class="text-[#B45309]" />
                                    Light theme states
                                </span>
                                <span class="text-[11px] font-mono tabular-nums text-[#5D6078]"
                                      x-text="'Btn ' + preview.lightBtnRatio + ':1 · Ink ' + preview.lightInkRatio + ':1'"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium"
                                      :style="{ backgroundColor: preview.primary, color: preview.on_primary }">Default</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium"
                                      :style="{ backgroundColor: preview.hover, color: preview.on_primary_hover }">Hover</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium"
                                      :style="{ backgroundColor: preview.pressed, color: preview.on_primary_pressed }">Active</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-semibold border"
                                      :style="{ backgroundColor: preview.soft, color: preview.ink, borderColor: preview.border }">Soft</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium border bg-white"
                                      :style="{ color: preview.ink, borderColor: preview.border, boxShadow: '0 0 0 3px rgba(' + preview.rgb + ', 0.22)' }">Focus</span>
                            </div>
                        </div>

                        <!-- Dark Theme Surface Preview -->
                        <div class="rounded-[10px] border border-[#22242E] bg-[#0D0E12] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#F4F5FA]">
                                    <x-ui.icon name="moon" size="xs" class="text-[#A3A6B8]" />
                                    Dark theme states
                                </span>
                                <span class="text-[11px] font-mono tabular-nums text-[#A3A6B8]"
                                      x-text="'Btn ' + preview.darkBtnRatio + ':1 · Ink ' + preview.darkInkRatio + ':1'"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium"
                                      :style="{ backgroundColor: preview.dark_primary, color: preview.dark_on_primary }">Default</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium"
                                      :style="{ backgroundColor: preview.dark_hover, color: preview.dark_on_primary_hover }">Hover</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium"
                                      :style="{ backgroundColor: preview.dark_pressed, color: preview.dark_on_primary_pressed }">Active</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-semibold border"
                                      :style="{ backgroundColor: preview.dark_soft, color: preview.dark_text, borderColor: preview.dark_border }">Soft</span>
                                <span class="inline-flex items-center h-8 px-3 rounded-[7px] text-[12px] font-medium border bg-[#0D0E12]"
                                      :style="{ color: preview.dark_text, borderColor: preview.dark_border, boxShadow: '0 0 0 3px rgba(' + preview.dark_rgb + ', 0.28)' }">Focus</span>
                            </div>
                        </div>
                        </div>
                    </template>
                </div>

                <x-slot:footer>
                    <span class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">Applies to Light Mode, Dark Mode, Sign-in &amp; Error pages.</span>
                    <button type="submit" class="btn-base btn-primary btn-sm ml-auto w-full sm:w-auto ui-morph-btn" data-morph-indeterminate="1">
                        <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                        <span class="relative z-10 inline-flex items-center gap-1.5">
                            <span class="ui-morph-text">Save theme &amp; brand</span>
                        </span>
                    </button>
                </x-slot:footer>
            </x-ui.section-card>

            <!-- Admin Panel Font Choice Management -->
            <x-ui.section-card title="Admin panel typography"
                               icon="type"
                               subtitle="Choose the interface typeface used across the studio workspace, navigation, tables, forms, sign-in, and error screens."
                               bodyClass="space-y-5">
                <div x-data="adminFontPicker(window.__fmFontBoot)"
                     @async-saved.window="handleSaved($event.detail)"
                     class="space-y-4">
                    <input type="hidden" name="admin_font_family" :value="font">

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                        @foreach(($adminFonts ?? \App\Support\BrandTheme::fonts()) as $fKey => $fSpec)
                            <button type="button"
                                    @click.prevent="selectFont('{{ $fKey }}')"
                                    :aria-pressed="isActive('{{ $fKey }}').toString()"
                                    class="text-left p-4 rounded-[10px] border transition-colors cursor-pointer flex flex-col justify-between gap-3"
                                    :class="isActive('{{ $fKey }}')
                                        ? 'border-primary bg-primary-soft dark:bg-primary-soft'
                                        : 'border-[#E5E7F0] dark:border-[#22242E] bg-white dark:bg-[#0D0E12] hover:border-[#C5C8DC] dark:hover:border-[#343746] hover:bg-[#F9F9FE] dark:hover:bg-[#14151C]'">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-[24px] leading-none font-semibold tracking-[-0.025em] text-[#1D1E2C] dark:text-[#F4F5FA] tabular-nums"
                                          style="font-family: {{ $fSpec['preview'] }};">Aa 01</span>
                                    <span class="px-2 py-0.5 rounded-[5px] text-[10.5px] font-medium border"
                                          :class="isActive('{{ $fKey }}')
                                              ? 'border-primary-border bg-white/80 dark:bg-black/30 text-primary-ink dark:text-primary-dark-text'
                                              : 'border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">
                                        {{ $fSpec['source'] }}
                                    </span>
                                </div>
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[13.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]"
                                              style="font-family: {{ $fSpec['preview'] }};">{{ $fSpec['name'] }}</span>
                                        <x-ui.icon x-show="isActive('{{ $fKey }}')" x-cloak name="check-circle-2" size="xs" class="text-primary-ink dark:text-primary-dark-text shrink-0" />
                                    </div>
                                    <span class="text-[11.5px] text-[#5D6078] dark:text-[#A3A6B8] block mt-0.5 leading-snug">{{ $fSpec['note'] }}</span>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    <div class="p-4 rounded-[10px] bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#222430] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <p class="text-[16px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F5FA]"
                               :style="{ fontFamily: activeSpec().display }">
                                Publishing queue &mdash; 14 scheduled drops
                            </p>
                            <p class="text-[12.5px] text-[#5D6078] dark:text-[#A3A6B8] tabular-nums"
                               :style="{ fontFamily: activeSpec().sans }">
                                Active family: <strong class="text-[#1D1E2C] dark:text-[#F4F5FA]" x-text="activeSpec().name"></strong> &middot; Reach 128,450 (+18.4%) &middot; Live preview applies immediately.
                            </p>
                        </div>
                        <button type="button"
                                @click.prevent="resetDefault()"
                                class="btn-base btn-secondary btn-sm shrink-0 self-start sm:self-center">
                            Reset to Inter
                        </button>
                    </div>
                </div>

                <x-slot:footer>
                    <span class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">Public site typography remains unaffected. Local &amp; Native fonts load with zero external requests.</span>
                    <button type="submit" class="btn-base btn-primary btn-sm ml-auto w-full sm:w-auto ui-morph-btn" data-morph-indeterminate="1">
                        <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                        <span class="relative z-10 inline-flex items-center gap-1.5">
                            <span class="ui-morph-text">Save typography</span>
                        </span>
                    </button>
                </x-slot:footer>
            </x-ui.section-card>

            <!-- Page Transitions (Super Admin Only — Live Preview & Scope Toggle) -->
            @php
                $transitionBoot = [
                    'enabled' => (bool) old('page_transitions_enabled', $pageTransitionsEnabled ?? true),
                    'style' => old('page_transition_style', $pageTransitionStyle ?? \App\Support\BrandTheme::DEFAULT_TRANSITION_STYLE),
                    'scope' => old('page_transition_scope', $pageTransitionScope ?? \App\Support\BrandTheme::DEFAULT_TRANSITION_SCOPE),
                ];
            @endphp
            <script>window.__fmTransitionBoot = @json($transitionBoot, JSON_HEX_TAG | JSON_HEX_AMP);</script>

            <x-ui.section-card title="Page transitions"
                               icon="sparkles"
                               subtitle="Control smooth, GPU-accelerated navigation transitions between screens. Automatically respects reduced-motion preferences."
                               bodyClass="space-y-5">
                <div x-data="pageTransitionPicker(window.__fmTransitionBoot)"
                     @async-saved.window="handleSaved($event.detail)"
                     class="space-y-5">
                    <input type="hidden" name="page_transitions_present" value="1">
                    <input type="hidden" name="page_transition_style" :value="style">
                    <input type="hidden" name="page_transition_scope" :value="scope">

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                        <div class="lg:col-span-7" @change="if ($event.target.name === 'page_transitions_enabled') toggleEnabled($event.target.checked)">
                            <x-ui.toggle name="page_transitions_enabled"
                                         label="Show page transitions"
                                         description="Enable creative wipe/reveal animations when users move between pages"
                                         :checked="$transitionBoot['enabled']" />
                        </div>

                        <div class="lg:col-span-5 space-y-1.5">
                            <span class="form-label !mb-1">Where to show</span>
                            <div class="grid grid-cols-3 gap-1 p-1 rounded-[10px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430]" role="group" aria-label="Transition scope">
                                @foreach(['both' => 'Both', 'admin' => 'Admin', 'public' => 'Public'] as $sKey => $sLabel)
                                    <button type="button"
                                            @click.prevent="selectScope('{{ $sKey }}')"
                                            :aria-pressed="(scope === '{{ $sKey }}').toString()"
                                            class="h-8 rounded-[7px] text-[12.5px] font-medium transition-colors cursor-pointer"
                                            :class="scope === '{{ $sKey }}'
                                                ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs'
                                                : 'text-[#5D6078] dark:text-[#9A9FB5] hover:text-[#1D1E2C] dark:hover:text-white'">
                                        {{ $sLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5" :class="!enabled ? 'opacity-65' : ''">
                        <span class="form-label">Transition style</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                            @foreach(($pageTransitionStyles ?? \App\Support\BrandTheme::pageTransitionStyles()) as $ptKey => $ptSpec)
                                <div class="p-4 rounded-[10px] border transition-colors flex flex-col justify-between gap-3 cursor-pointer"
                                     @click="selectStyle('{{ $ptKey }}')"
                                     role="button"
                                     tabindex="0"
                                     @keydown.enter.prevent="selectStyle('{{ $ptKey }}')"
                                     @keydown.space.prevent="selectStyle('{{ $ptKey }}')"
                                     :aria-pressed="(style === '{{ $ptKey }}').toString()"
                                     :class="style === '{{ $ptKey }}'
                                         ? 'border-primary bg-primary-soft dark:bg-primary-soft'
                                         : 'border-[#E5E7F0] dark:border-[#22242E] bg-white dark:bg-[#0D0E12] hover:border-[#C5C8DC] dark:hover:border-[#343746] hover:bg-[#F9F9FE] dark:hover:bg-[#14151C]'">
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="w-8 h-8 rounded-[8px] inline-flex items-center justify-center shrink-0"
                                                  :class="style === '{{ $ptKey }}'
                                                      ? 'bg-primary text-[var(--color-on-primary)]'
                                                      : 'bg-[#F4F5FA] dark:bg-[#14151D] text-[#5D6078] dark:text-[#A3A6B8]'">
                                                <x-ui.icon :name="$ptSpec['icon']" size="sm" />
                                            </span>
                                            <span class="text-[11px] font-mono tabular-nums text-[#686B84] dark:text-[#8E93AA]">{{ $ptSpec['speed'] }}</span>
                                        </div>
                                        <div>
                                            <div class="flex items-center justify-between gap-1.5">
                                                <span class="text-[13.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]">{{ $ptSpec['name'] }}</span>
                                                <x-ui.icon x-show="style === '{{ $ptKey }}'" x-cloak name="check-circle-2" size="xs" class="text-primary-ink dark:text-primary-dark-text shrink-0" />
                                            </div>
                                            <p class="text-[11.5px] text-[#5D6078] dark:text-[#A3A6B8] mt-0.5 leading-snug">{{ $ptSpec['note'] }}</p>
                                        </div>
                                    </div>

                                    <button type="button"
                                            @click.stop="preview('{{ $ptKey }}', $event)"
                                            class="btn-base btn-secondary btn-sm w-full justify-center">
                                        <x-ui.icon name="play" size="xs" />
                                        <span>Preview</span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <x-slot:footer>
                    <span class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">When turned off, zero overlay markup or script is loaded on pages.</span>
                    <button type="submit" class="btn-base btn-primary btn-sm ml-auto w-full sm:w-auto ui-morph-btn" data-morph-indeterminate="1">
                        <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                        <span class="relative z-10 inline-flex items-center gap-1.5">
                            <span class="ui-morph-text">Save transitions</span>
                        </span>
                    </button>
                </x-slot:footer>
            </x-ui.section-card>
        </form>
    </div>
</div>
@endsection
