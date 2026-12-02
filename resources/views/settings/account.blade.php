@extends('layouts.app')

@section('title', 'Account & Security Settings')
@section('page_title', 'Settings')

@section('content')
<div class="space-y-6">
    @include('settings._tabs')

    <x-ui.page-header
        title="Account & security"
        description="Manage your profile identity, password credentials, active browser sessions, and personal alerts." />

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Profile & Personal Notification Preferences -->
        <div class="xl:col-span-7 space-y-6">
            <!-- Profile Form -->
            <form action="{{ route('settings.profile.update') }}" method="POST" class="hub-card p-5 sm:p-6 space-y-5" data-single-submit>
                @csrf

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#E4E4E7]">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-12 h-12 rounded-full object-cover border border-[#E4E4E7] shrink-0">
                        <div class="min-w-0">
                            <h3 class="text-[16px] font-semibold text-[#111114] truncate">{{ $user->name }}</h3>
                            <p class="text-[13px] text-[#52525B] truncate">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="text-[12px] text-[#52525B] font-medium shrink-0">
                        {{ $user->getRoleNames()->first() ?? 'Member' }} &bull; <x-ui.status-badge :status="$user->status" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="profile_name" class="form-label">Full name <span class="text-[#DC2626]">*</span></label>
                        <input id="profile_name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-input @error('name') !border-[#DC2626] @enderror">
                        <x-ui.field-error field="name" />
                    </div>

                    <div>
                        <label for="profile_role_title" class="form-label">Job title / Position</label>
                        <input id="profile_role_title" type="text" name="role_title" value="{{ old('role_title', $user->role_title) }}" class="form-input @error('role_title') !border-[#DC2626] @enderror" placeholder="e.g. Social Media Strategist">
                        <x-ui.field-error field="role_title" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="profile_phone" class="form-label">Work phone</label>
                        <input id="profile_phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input @error('phone') !border-[#DC2626] @enderror" placeholder="+1 (555) 000-0000">
                        <x-ui.field-error field="phone" />
                    </div>

                    <div>
                        <label for="profile_timezone" class="form-label">Personal timezone <span class="text-[#DC2626]">*</span></label>
                        <select id="profile_timezone" name="timezone" required class="form-input @error('timezone') !border-[#DC2626] @enderror">
                            @foreach($timezones as $tz)
                                <option value="{{ $tz }}" {{ old('timezone', $user->timezone ?: 'UTC') === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                            @endforeach
                        </select>
                        <x-ui.field-error field="timezone" />
                    </div>
                </div>

                <div>
                    <label for="profile_bio" class="form-label">Bio & responsibilities</label>
                    <textarea id="profile_bio" name="bio" rows="3" class="form-input @error('bio') !border-[#DC2626] @enderror" placeholder="Brief summary of your editorial role or assigned social channels">{{ old('bio', $user->bio) }}</textarea>
                    <x-ui.field-error field="bio" />
                </div>

                <div class="pt-4 border-t border-[#E4E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <span class="text-[12px] text-[#71717A]">Role and email changes require an administrator.</span>
                    <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                        Save profile
                    </button>
                </div>
            </form>

            <!-- Personal Alert Preferences -->
            <form action="{{ route('settings.preferences.update') }}" method="POST" class="hub-card p-5 sm:p-6 space-y-5" data-single-submit>
                @csrf
                <div>
                    <h3 class="text-[16px] font-semibold text-[#111114]">Personal notification alerts</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Choose which workflow notifications appear in your personal inbox.</p>
                </div>

                <div class="space-y-3">
                    <x-ui.toggle
                        name="notify_approvals"
                        label="Approval outcomes"
                        description="Notify me when posts I authored are approved or scheduled"
                        :checked="$personalPrefs['notify_approvals']" />

                    <x-ui.toggle
                        name="notify_revisions"
                        label="Revision requests"
                        description="Alert me immediately when a reviewer requests copy or media updates"
                        :checked="$personalPrefs['notify_revisions']" />

                    <x-ui.toggle
                        name="notify_schedule"
                        label="Broadcast confirmations"
                        description="Notify me when scheduled posts publish or encounter errors"
                        :checked="$personalPrefs['notify_schedule']" />

                    <x-ui.toggle
                        name="notify_security"
                        label="Account security alerts"
                        description="Receive alerts for password updates or session changes"
                        :checked="$personalPrefs['notify_security']" />
                </div>

                <div class="pt-4 border-t border-[#E4E4E7] flex justify-end">
                    <button type="submit" class="btn-base btn-dark btn-mobile-touch w-full sm:w-auto">
                        Update personal alerts
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Column: Password Change + Active Session & Audit Controls -->
        <div class="xl:col-span-5 space-y-6">
            <!-- Password Management -->
            <form action="{{ route('settings.password.update') }}" method="POST" class="hub-card p-5 sm:p-6 space-y-4" data-single-submit>
                @csrf
                <div class="flex items-start gap-3 pb-3 border-b border-[#E4E4E7]">
                    <div class="w-9 h-9 rounded-[10px] bg-[#111114] text-[#FFD426] flex items-center justify-center shrink-0">
                        <i data-lucide="key-round" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#111114]">Password & credentials</h3>
                        <p class="text-[12px] text-[#52525B] mt-0.5">Minimum 8 chars with uppercase, lowercase, number, and symbol.</p>
                    </div>
                </div>

                <x-ui.password-input
                    id="current_password"
                    name="current_password"
                    label="Current password"
                    autocomplete="current-password"
                    :required="true"
                    placeholder="Enter current password" />

                <x-ui.password-input
                    id="new_password"
                    name="password"
                    label="New password"
                    autocomplete="new-password"
                    :required="true"
                    :minlength="8"
                    hint="Must differ from your current password."
                    placeholder="Enter new strong password" />

                <x-ui.password-input
                    id="new_password_confirmation"
                    name="password_confirmation"
                    label="Confirm new password"
                    autocomplete="new-password"
                    :required="true"
                    placeholder="Re-enter new password" />

                <div class="pt-3 border-t border-[#E4E4E7] flex justify-end">
                    <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                        <span>Update password</span>
                    </button>
                </div>
            </form>

            <!-- Active Sessions & Recent Security Events -->
            <div class="hub-card p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E4E4E7]">
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#111114]">Sessions & activity</h3>
                        <p class="text-[12px] text-[#52525B]">Sign out stale sessions across other browsers</p>
                    </div>
                    <span class="text-[12px] font-medium text-[#52525B] tabular-nums shrink-0">
                        {{ $activeSessionCount }} active {{ $activeSessionCount === 1 ? 'session' : 'sessions' }}
                    </span>
                </div>

                <div class="p-3.5 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px] space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#52525B]">Last sign-in</span>
                        <span class="font-medium text-[#111114] tabular-nums">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Current session' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[#52525B]">Current IP</span>
                        <span class="font-mono text-[#111114] tabular-nums">{{ request()->ip() }}</span>
                    </div>
                </div>

                <form action="{{ route('settings.sessions.logout-others') }}" method="POST" class="space-y-3" data-single-submit>
                    @csrf
                    <x-ui.password-input
                        id="session_password"
                        name="session_password"
                        label="Confirm password to revoke other sessions"
                        autocomplete="current-password"
                        :required="true"
                        placeholder="Current password" />

                    <button type="submit" class="btn-base btn-secondary btn-mobile-touch w-full">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Sign out other devices</span>
                    </button>
                </form>

                @if($recentSecurityEvents->isNotEmpty())
                <div class="pt-3 border-t border-[#E4E4E7] space-y-2">
                    <span class="text-[12px] font-semibold text-[#111114] block">Recent account activity</span>
                    <div class="space-y-2">
                        @foreach($recentSecurityEvents as $ev)
                        <div class="flex items-start justify-between gap-2 text-[12px] p-2.5 rounded-[8px] bg-[#F4F4F5]">
                            <div class="min-w-0">
                                <span class="font-mono text-[11px] font-semibold text-[#111114] block">{{ $ev->event }}</span>
                                <span class="text-[#52525B] block truncate">{{ $ev->description }}</span>
                            </div>
                            <span class="text-[11px] text-[#71717A] tabular-nums shrink-0">{{ $ev->created_at->diffForHumans() }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
