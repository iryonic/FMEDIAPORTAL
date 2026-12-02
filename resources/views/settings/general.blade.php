@extends('layouts.app')

@section('title', 'General & Security Policy')
@section('page_title', 'Settings')

@section('content')
<div class="space-y-6">
    @include('settings._tabs')

    <x-ui.page-header
        title="Workspace identity & security policy"
        description="Configure company defaults, localization standards, brute-force lockouts, and editorial governance rules." />

    <form action="{{ route('settings.general.update') }}" method="POST" class="space-y-6" data-single-submit>
        @csrf

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            <!-- Brand & Regional Identity -->
            <div class="xl:col-span-7 hub-card p-5 sm:p-6 space-y-5">
                <div class="pb-3 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Company identity & localization</h3>
                    <p class="text-[12px] text-[#52525B] mt-0.5">Displayed across workspace headers, audit exports, and scheduling clocks.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="app_name" class="form-label">Application name <span class="text-[#DC2626]">*</span></label>
                        <input id="app_name" type="text" name="app_name" value="{{ old('app_name', $appName) }}" required class="form-input @error('app_name') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="app_name" />
                    </div>

                    <div>
                        <label for="company_name" class="form-label">Company name <span class="text-[#DC2626]">*</span></label>
                        <input id="company_name" type="text" name="company_name" value="{{ old('company_name', $companyName) }}" required class="form-input @error('company_name') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="company_name" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="company_email" class="form-label">Administrator email <span class="text-[#DC2626]">*</span></label>
                        <input id="company_email" type="email" name="company_email" value="{{ old('company_email', $companyEmail) }}" required class="form-input @error('company_email') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="company_email" />
                    </div>

                    <div>
                        <label for="support_url" class="form-label">Internal help / wiki URL</label>
                        <input id="support_url" type="url" name="support_url" value="{{ old('support_url', $supportUrl) }}" placeholder="https://intranet.company.internal/social-ops" class="form-input @error('support_url') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="support_url" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="timezone" class="form-label">Default timezone <span class="text-[#DC2626]">*</span></label>
                        <select id="timezone" name="timezone" required class="form-input @error('timezone') !border-[#DC2626] @enderror">
                            @foreach($timezones as $tz)
                                <option value="{{ $tz }}" {{ old('timezone', $timezone) === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                            @endforeach
                        </select>
                        <x-ui.field-error field="timezone" />
                    </div>

                    <div>
                        <label for="date_format" class="form-label">Date format <span class="text-[#DC2626]">*</span></label>
                        <select id="date_format" name="date_format" required class="form-input font-mono @error('date_format') !border-[#DC2626] @enderror">
                            @foreach(['M d, Y', 'd M Y', 'Y-m-d', 'm/d/Y', 'd/m/Y'] as $df)
                                <option value="{{ $df }}" {{ old('date_format', $dateFormat) === $df ? 'selected' : '' }}>{{ $df }} ({{ now()->format($df) }})</option>
                            @endforeach
                        </select>
                        <x-ui.field-error field="date_format" />
                    </div>

                    <div>
                        <label for="time_format" class="form-label">Time format <span class="text-[#DC2626]">*</span></label>
                        <select id="time_format" name="time_format" required class="form-input font-mono @error('time_format') !border-[#DC2626] @enderror">
                            <option value="h:i A" {{ old('time_format', $timeFormat) === 'h:i A' ? 'selected' : '' }}>12-hour (02:30 PM)</option>
                            <option value="H:i" {{ old('time_format', $timeFormat) === 'H:i' ? 'selected' : '' }}>24-hour (14:30)</option>
                        </select>
                        <x-ui.field-error field="time_format" />
                    </div>
                </div>
            </div>

            <!-- Authentication & Governance Policy -->
            <div class="xl:col-span-5 hub-card p-5 sm:p-6 space-y-5">
                <div class="flex items-center gap-2.5 pb-3 border-b border-[#E4E4E7]">
                    <div class="w-8 h-8 rounded-[8px] bg-[#111114] text-[#FFD426] flex items-center justify-center shrink-0">
                        <i data-lucide="shield" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#111114]">Authentication & approval policy</h3>
                        <p class="text-[12px] text-[#52525B]">Applies globally to all team members</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="login_max_attempts" class="form-label">Max failed logins <span class="text-[#DC2626]">*</span></label>
                        <input id="login_max_attempts" type="number" min="3" max="15" name="login_max_attempts" value="{{ old('login_max_attempts', $loginMaxAttempts) }}" required class="form-input tabular-nums @error('login_max_attempts') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="login_max_attempts" />
                    </div>

                    <div>
                        <label for="login_lockout_minutes" class="form-label">Lockout window (min) <span class="text-[#DC2626]">*</span></label>
                        <input id="login_lockout_minutes" type="number" min="1" max="60" name="login_lockout_minutes" value="{{ old('login_lockout_minutes', $loginLockoutMinutes) }}" required class="form-input tabular-nums @error('login_lockout_minutes') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="login_lockout_minutes" />
                    </div>
                </div>

                <div class="space-y-3">
                    <x-ui.toggle
                        name="enforce_strong_passwords"
                        label="Enforce complex passwords"
                        description="Require mixed case, numbers, and special characters on password changes and provisioning"
                        :checked="old('enforce_strong_passwords', $enforceStrongPasswords)" />

                    <x-ui.toggle
                        name="auto_approve_creator_content"
                        label="Auto-approve Creator content & blogs"
                        description="Super Admin policy: when enabled, Creator posts, blogs, and showcases publish or schedule immediately without manual Admin approval"
                        :checked="old('auto_approve_creator_content', $autoApproveCreatorContent)" />

                    @if(($pendingApprovalsCount ?? 0) > 0)
                    <label class="flex items-start gap-2.5 p-3 rounded-[10px] border border-[#E4E4E7] bg-[#F4F4F5] text-[12px] text-[#111114] cursor-pointer">
                        <input type="checkbox" name="flush_pending_approvals" value="1" class="mt-0.5 w-4 h-4 accent-[#111114]">
                        <span>
                            <strong>Also approve & publish all {{ $pendingApprovalsCount }} currently waiting post(s)</strong>
                            <span class="block text-[#52525B] mt-0.5">Clears the existing submission queue right away when saving with Auto-Approve enabled.</span>
                        </span>
                    </label>
                    @endif
                </div>

                @if($autoApproveCreatorContent)
                <div class="p-3.5 rounded-[10px] bg-[#DCFCE7] border border-[#16A34A]/30 text-[12px] text-[#14532D] flex items-start gap-2.5">
                    <i data-lucide="zap" class="w-4 h-4 shrink-0 mt-0.5 text-[#15803D]"></i>
                    <span><strong>Auto-approve is active:</strong> Creator submissions automatically approve and dispatch live. Toggle off at any time to restore Admin editorial review.</span>
                </div>
                @else
                <div class="p-3.5 rounded-[10px] bg-[#FEF9C3] border border-[#CA8A04]/25 text-[12px] text-[#713F12] flex items-start gap-2.5">
                    <i data-lucide="shield-check" class="w-4 h-4 shrink-0 mt-0.5 text-[#A16207]"></i>
                    <span><strong>Manual review active:</strong> Creator social posts route to the Admin approval queue and blogs save as drafts until approved.</span>
                </div>
                @endif

                <div class="pt-4 border-t border-[#E4E4E7] flex justify-end">
                    <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                        Save settings & policies
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
