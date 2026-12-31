@extends('layouts.app')

@section('title', 'Account & Security Settings')
@section('page_title', 'Settings')

@section('content')
@php
    $tzOpts = [];
    foreach ($timezones as $tz) {
        $tzOpts[$tz] = $tz;
    }
    $initials = $user->initials;
    $hasAvatarFile = $user->hasAvatar();
    $roleName = $user->getRoleNames()->first() ?? 'Member';
    $avatarBoot = [
        'savedUrl' => $user->local_avatar_url ?? '',
        'uploadUrl' => route('settings.avatar.update'),
        'deleteUrl' => route('settings.avatar.destroy'),
    ];
@endphp

<script>window.__fmAvatarBoot = @json($avatarBoot, JSON_HEX_TAG | JSON_HEX_AMP);</script>

<div class="flex flex-col xl:flex-row gap-6 items-start">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="Account & security"
                          description="Manage your profile photo, regional preferences, workspace appearance, password hygiene, and active sessions.">
            <x-slot:actions>
                <a href="{{ route('settings.account.export') }}" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="download" class="w-4 h-4" />
                    <span>Export my data</span>
                </a>
            </x-slot:actions>
        </x-ui.page-header>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- Left Column: Profile, Appearance & Alerts -->
            <div class="xl:col-span-7 space-y-5">
                <!-- Profile Photo & Details Card -->
                <div class="hub-card overflow-hidden">
                    <div x-data="avatarUploader(window.__fmAvatarBoot)"
                         @dragover.prevent="dragging = true"
                         @dragleave.prevent="dragging = false"
                         @drop.prevent="handleDrop($event)"
                         class="px-5 py-4 border-b border-[#E5E7F0] dark:border-[#26262C] transition-colors space-y-3"
                         :class="dragging ? 'bg-primary-soft/60 dark:bg-primary-soft' : 'bg-[#F7F8FC] dark:bg-[#11131B]'">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <button type="button"
                                        @click="$refs.fileInput.click()"
                                        title="Click or drag an image to update your photo"
                                        class="group relative w-16 h-16 rounded-[14px] overflow-hidden shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-3 focus-visible:ring-primary/35 border-2 transition-colors"
                                        :class="hasPending() ? 'border-primary' : (dragging ? 'border-dashed border-primary' : 'border-[#D8DBE8] dark:border-[#2C2F3E]')">
                                    <img x-show="displayUrl()"
                                         @if(!$hasAvatarFile) x-cloak @endif
                                         :src="displayUrl()"
                                         alt="{{ $user->name }}"
                                         class="w-full h-full object-cover bg-white dark:bg-[#121215]">
                                    <span x-show="!displayUrl()"
                                          @if($hasAvatarFile) x-cloak @endif
                                          class="w-full h-full bg-primary text-[var(--color-on-primary)] font-semibold text-[18px] flex items-center justify-center">
                                        {{ $initials }}
                                    </span>
                                    <span class="absolute inset-0 bg-black/50 text-white transition-opacity flex items-center justify-center"
                                          :class="saving ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100'">
                                        <x-ui.icon x-show="!saving" name="camera" class="w-4 h-4" />
                                        <span x-show="saving" x-cloak class="w-4 h-4 rounded-full border-2 border-white border-t-transparent animate-spin"></span>
                                    </span>
                                </button>

                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $user->name }}</h2>
                                        <span class="px-2 py-0.5 rounded-[6px] bg-primary-soft text-primary-ink dark:text-primary-dark-text border border-primary-border text-[11px] font-semibold">
                                            {{ $roleName }}
                                        </span>
                                        <x-ui.status-badge :status="$user->status ?? 'active'" />
                                    </div>
                                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5] truncate">{{ $user->email }}</p>
                                    <p class="text-[11.5px] text-[#686B84] dark:text-[#8E93AA]">Saves automatically when you pick or drop a JPG, PNG, or WebP photo (max 4 MB).</p>
                                </div>
                            </div>

                            <form action="{{ route('settings.avatar.update') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 shrink-0" @submit.prevent="save()">
                                @csrf
                                <input x-ref="fileInput"
                                       type="file"
                                       name="avatar"
                                       accept="image/jpeg,image/png,image/webp"
                                       class="sr-only"
                                       @change="handleFileSelect($event)">

                                <button type="button"
                                        @click="$refs.fileInput.click()"
                                        :disabled="saving"
                                        class="btn-base btn-secondary btn-sm">
                                    <x-ui.icon x-show="!saving" name="camera" class="w-3.5 h-3.5" />
                                    <span x-show="saving" x-cloak class="w-3.5 h-3.5 rounded-full border-2 border-current border-t-transparent animate-spin"></span>
                                    <span x-text="saving ? 'Saving...' : (savedUrl ? 'Change photo' : 'Upload photo')"></span>
                                </button>
                                <button type="button"
                                        x-show="savedUrl && !saving"
                                        @if(!$hasAvatarFile) x-cloak @endif
                                        @click="remove()"
                                        :disabled="removing"
                                        class="btn-base btn-ghost btn-sm text-[#D92D20] dark:text-[#F87171]">
                                    <span x-text="removing ? 'Removing...' : 'Remove'"></span>
                                </button>
                            </form>
                        </div>

                        <div x-show="saving" x-cloak class="flex items-center gap-2 text-[12px] font-medium text-primary-ink dark:text-primary-dark-text">
                            <span class="w-3.5 h-3.5 rounded-full border-2 border-current border-t-transparent animate-spin shrink-0"></span>
                            <span>Uploading and saving your profile photo across the workspace...</span>
                        </div>

                        <div x-show="status && !error" x-cloak role="status" class="flex items-center gap-2 text-[12px] font-medium text-[#00865A] dark:text-[#34D399]">
                            <x-ui.icon name="check-circle-2" class="w-3.5 h-3.5 shrink-0" />
                            <span x-text="status"></span>
                        </div>

                        <div x-show="error" x-cloak role="alert" class="flex items-center gap-2 text-[12px] font-medium text-[#D92D20] dark:text-[#F87171]">
                            <x-ui.icon name="alert-circle" class="w-3.5 h-3.5 shrink-0" />
                            <span x-text="error"></span>
                        </div>
                    </div>

                    @error('avatar')
                        <div class="px-5 pt-3">
                            <x-ui.field-error field="avatar" />
                        </div>
                    @enderror

                    <form action="{{ route('settings.profile.update') }}" method="POST" data-async-save>
                        @csrf
                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="profile_name" class="form-label">Full name <span class="text-[#D92D20]">*</span></label>
                                    <input id="profile_name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-input @error('name') form-input-error @enderror">
                                    <x-ui.field-error field="name" />
                                </div>
                                <div>
                                    <label for="profile_role_title" class="form-label">Editorial title</label>
                                    <input id="profile_role_title" type="text" name="role_title" value="{{ old('role_title', $user->role_title) }}" class="form-input @error('role_title') form-input-error @enderror" placeholder="e.g. Managing Editor">
                                    <x-ui.field-error field="role_title" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="profile_phone" class="form-label">Phone</label>
                                    <input id="profile_phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-input @error('phone') form-input-error @enderror" placeholder="+91 ...">
                                    <x-ui.field-error field="phone" />
                                </div>
                                <div>
                                    <label class="form-label">Personal timezone <span class="text-[#D92D20]">*</span></label>
                                    <x-ui.select name="timezone" :value="old('timezone', $user->timezone ?: 'UTC')" :options="$tzOpts" :searchable="true" />
                                    <x-ui.field-error field="timezone" />
                                </div>
                            </div>

                            <div>
                                <label for="profile_bio" class="form-label">Author biography</label>
                                <textarea id="profile_bio" name="bio" rows="3" class="form-input @error('bio') form-input-error @enderror" placeholder="Shown in blog author bio boxes and editorial metadata">{{ old('bio', $user->bio) }}</textarea>
                                <x-ui.field-error field="bio" />
                            </div>
                        </div>

                        <div class="px-5 py-3.5 bg-[#F7F8FC] dark:bg-[#11131B] border-t border-[#E5E7F0] dark:border-[#26262C] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5]">Email address and RBAC roles are managed by Super Admin.</span>
                            <x-ui.progress-button label="Save profile" variant="primary" size="sm" class="w-full sm:w-auto" />
                        </div>
                    </form>
                </div>

                <!-- Interface & Appearance Preferences (Instant Browser Persistence) -->
                <x-ui.section-card title="Appearance & workspace" icon="sliders" subtitle="Saved instantly for this browser across reloads." bodyClass="space-y-4">
                    <div x-data="appearancePrefs" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div class="space-y-2">
                            <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1B5] block">Color mode</span>
                            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430]">
                                <button type="button" @click="setTheme('light')"
                                        :aria-pressed="(theme === 'light').toString()"
                                        class="h-8 rounded-[6px] text-[12px] font-medium inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                        :class="theme === 'light' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">
                                    <x-ui.icon name="sun" class="w-3.5 h-3.5" />
                                    <span>Light</span>
                                </button>
                                <button type="button" @click="setTheme('dark')"
                                        :aria-pressed="(theme === 'dark').toString()"
                                        class="h-8 rounded-[6px] text-[12px] font-medium inline-flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                        :class="theme === 'dark' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">
                                    <x-ui.icon name="moon" class="w-3.5 h-3.5" />
                                    <span>Dark</span>
                                </button>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1B5] block">Motion</span>
                            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430]">
                                <button type="button" @click="setMotion('full')"
                                        :aria-pressed="(motion === 'full').toString()"
                                        class="h-8 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                                        :class="motion === 'full' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Full</button>
                                <button type="button" @click="setMotion('reduced')"
                                        :aria-pressed="(motion === 'reduced').toString()"
                                        class="h-8 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                                        :class="motion === 'reduced' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Reduced</button>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <span class="text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1B5] block">Sidebar layout</span>
                            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#222430]">
                                <button type="button" @click="setSidebar('expanded')"
                                        :aria-pressed="(sidebar === 'expanded').toString()"
                                        class="h-8 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                                        :class="sidebar === 'expanded' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Expanded</button>
                                <button type="button" @click="setSidebar('collapsed')"
                                        :aria-pressed="(sidebar === 'collapsed').toString()"
                                        class="h-8 rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                                        :class="sidebar === 'collapsed' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#9A9FB5]'">Compact</button>
                            </div>
                        </div>
                    </div>
                </x-ui.section-card>

                <!-- Personal Alert Subscriptions -->
                <form action="{{ route('settings.preferences.update') }}" method="POST" class="hub-card overflow-hidden" data-async-save>
                    @csrf
                    <div class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#26262C] bg-[#F7F8FC] dark:bg-[#11131B] flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-[6px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center"><x-ui.icon name="bell" class="w-4 h-4" /></span>
                        <h2 class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Personal inbox triggers</h2>
                    </div>

                    <div class="p-5 space-y-2.5">
                        <x-ui.toggle name="notify_approvals" label="Approval outcomes" description="Post cleared or queued by an editor" :checked="$personalPrefs['notify_approvals']" />
                        <x-ui.toggle name="notify_revisions" label="Revision requests" description="Requested edits or rejection feedback" :checked="$personalPrefs['notify_revisions']" />
                        <x-ui.toggle name="notify_schedule" label="Broadcast delivery" description="Published confirmations & failed retries" :checked="$personalPrefs['notify_schedule']" />
                        <x-ui.toggle name="notify_security" label="Security alerts" description="Password updates & remote session sign-outs" :checked="$personalPrefs['notify_security']" />
                    </div>

                    <div class="px-5 py-3.5 bg-[#F7F8FC] dark:bg-[#11131B] border-t border-[#E5E7F0] dark:border-[#26262C] flex justify-end">
                        <x-ui.progress-button label="Save personal alerts" variant="soft" size="sm" class="w-full sm:w-auto" />
                    </div>
                </form>
            </div>

            <!-- Right Column: Password Strength & Active Sessions -->
            <div class="xl:col-span-5 space-y-5">
                <x-ui.section-card title="Change password" icon="key-round">
                    <form id="pw-update-form"
                          action="{{ route('settings.password.update') }}"
                          method="POST"
                          x-data="passwordStrength"
                          class="space-y-3.5"
                          data-async-save
                          @async-saved="$el.reset(); reset()">
                        @csrf
                        <x-ui.password-input id="current_password" name="current_password" label="Current password" autocomplete="current-password" :required="true" placeholder="Enter current password" />
                        <x-ui.password-input id="new_password" name="password" label="New password" autocomplete="new-password" :required="true" :minlength="8" x-model="pw" placeholder="Create strong password" />

                        <!-- Live Password Strength Meter -->
                        <div class="space-y-2 p-3 rounded-[9px] bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#222430]">
                            <div class="flex items-center justify-between text-[11.5px]">
                                <span class="text-[#5D6078] dark:text-[#A1A1B5] font-medium">Password strength</span>
                                <span class="font-semibold" :class="score >= 5 ? 'text-[#00865A] dark:text-[#34D399]' : (score >= 4 ? 'text-primary-ink dark:text-primary-dark-text' : (score >= 3 ? 'text-[#B45309] dark:text-[#FBBF24]' : 'text-[#5D6078] dark:text-[#A1A1B5]'))" x-text="label"></span>
                            </div>
                            <div class="grid grid-cols-5 gap-1">
                                <template x-for="i in 5" :key="'pwbar-' + i">
                                    <span class="h-1.5 rounded-full transition-colors duration-200" :class="score >= i ? barClass : 'bg-[#E5E7F0] dark:bg-[#222430]'"></span>
                                </template>
                            </div>
                            <div class="grid grid-cols-2 gap-x-3 gap-y-1 text-[11px] pt-0.5">
                                <span class="inline-flex items-center gap-1" :class="checks.length ? 'text-[#00865A] dark:text-[#34D399] font-medium' : 'text-[#686B84] dark:text-[#8E93AA]'"><x-ui.icon name="check" class="w-3 h-3" />8+ characters</span>
                                <span class="inline-flex items-center gap-1" :class="checks.upper ? 'text-[#00865A] dark:text-[#34D399] font-medium' : 'text-[#686B84] dark:text-[#8E93AA]'"><x-ui.icon name="check" class="w-3 h-3" />Uppercase (A–Z)</span>
                                <span class="inline-flex items-center gap-1" :class="checks.lower ? 'text-[#00865A] dark:text-[#34D399] font-medium' : 'text-[#686B84] dark:text-[#8E93AA]'"><x-ui.icon name="check" class="w-3 h-3" />Lowercase (a–z)</span>
                                <span class="inline-flex items-center gap-1" :class="checks.number && checks.symbol ? 'text-[#00865A] dark:text-[#34D399] font-medium' : 'text-[#686B84] dark:text-[#8E93AA]'"><x-ui.icon name="check" class="w-3 h-3" />Number &amp; symbol</span>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <x-ui.password-input id="new_password_confirmation" name="password_confirmation" label="Confirm new password" autocomplete="new-password" :required="true" x-model="confirmPw" placeholder="Repeat new password" />
                            <p x-show="confirmPw.length > 0" x-cloak class="text-[11.5px] font-medium" :class="matches ? 'text-[#00865A] dark:text-[#34D399]' : 'text-[#D92D20] dark:text-[#F87171]'" x-text="matches ? 'Passwords match' : 'Passwords do not match'"></p>
                        </div>
                    </form>
                    <x-slot:footer>
                        <button type="submit" form="pw-update-form" class="btn-base btn-primary btn-sm ml-auto w-full sm:w-auto ui-morph-btn" data-morph-indeterminate="1">
                            <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                            <span class="relative z-10 inline-flex items-center gap-1.5">
                                <x-ui.icon name="shield-check" class="w-3.5 h-3.5" />
                                <span class="ui-morph-text">Update password</span>
                            </span>
                        </button>
                    </x-slot:footer>
                </x-ui.section-card>

                <x-ui.section-card title="Active sessions" subtitle="{{ $activeSessionCount }} connected device(s)" icon="laptop">
                    <div class="space-y-4">
                        <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                            @foreach($activeSessions as $sess)
                                <div class="py-2.5 flex items-center justify-between gap-2.5 text-[12.5px]">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-medium text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $sess['device'] }}</span>
                                            @if($sess['is_current'])
                                                <span class="px-1.5 py-0.5 rounded-[5px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] border border-[#A7F3D0] dark:border-[#0E4A35] text-[10.5px] font-semibold">Current</span>
                                            @endif
                                        </div>
                                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] font-mono tabular-nums">{{ $sess['ip'] }} · {{ $sess['last_active'] }}</span>
                                    </div>
                                    @if(!$sess['is_current'])
                                        <form action="{{ route('settings.sessions.revoke', $sess['id']) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-base btn-ghost btn-sm text-[#D92D20] dark:text-[#F87171]">Revoke</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                            <form action="{{ route('settings.sessions.logout-others') }}" method="POST" class="space-y-3" data-single-submit>
                                @csrf
                                <x-ui.password-input id="session_password" name="session_password" label="Sign out all other devices" autocomplete="current-password" :required="true" placeholder="Enter current password" />
                                <button type="submit" class="btn-base btn-danger-outline btn-sm w-full">
                                    <x-ui.icon name="log-out" class="w-3.5 h-3.5" />
                                    <span>Sign out other devices</span>
                                </button>
                            </form>
                        </div>

                        @if($recentSecurityEvents->isNotEmpty())
                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#26262C] space-y-2">
                            <h3 class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Recent security log</h3>
                            <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                                @foreach($recentSecurityEvents as $ev)
                                <div class="flex items-start justify-between gap-2 text-[11.5px] py-2">
                                    <div class="min-w-0">
                                        <span class="font-mono font-medium text-primary-ink dark:text-primary-dark-text block">{{ $ev->event }}</span>
                                        <span class="text-[#5D6078] dark:text-[#A1A1B5] block truncate">{{ $ev->description }}</span>
                                    </div>
                                    <span class="text-[#8E92A6] tabular-nums shrink-0">{{ $ev->created_at->diffForHumans() }}</span>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </x-ui.section-card>
            </div>
        </div>
    </div>
</div>
@endsection
