@extends('layouts.app')

@section('title', 'Workspace Alerts')
@section('page_title', 'Settings')

@section('content')
@php
    $digestOpts = [
        'instant' => 'Instant (real-time)',
        'hourly' => 'Hourly digest',
        'daily' => 'Daily summary',
        'weekly' => 'Weekly roundup',
    ];
@endphp

<div class="flex flex-col xl:flex-row gap-6 items-start">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="Workspace alert rules"
                          description="Configure editorial notification triggers, digest cadence, quiet hours, escalation email, and webhook alerts.">
            <x-slot:actions>
                <form action="{{ route('settings.notifications.test-alert') }}" method="POST" data-single-submit>
                    @csrf
                    <button type="submit" class="btn-base btn-secondary btn-sm">
                        <x-ui.icon name="bell-ring" class="w-4 h-4" />
                        <span>Send test alert</span>
                    </button>
                </form>
            </x-slot:actions>
        </x-ui.page-header>

        <form action="{{ route('settings.notifications.update') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" data-async-save>
            @csrf

            <div class="lg:col-span-7 space-y-5">
                <x-ui.section-card title="Editorial & publishing triggers" icon="bell-ring" bodyClass="space-y-3">
                    <x-ui.toggle name="notify_on_submission"
                                 label="Content submissions"
                                 description="Notify editors when creators submit posts into the approval queue"
                                 :checked="old('notify_on_submission', $notifyOnSubmission)" />

                    <x-ui.toggle name="notify_on_approval"
                                 label="Approvals & revisions"
                                 description="Notify authors immediately when reviewers approve or request changes"
                                 :checked="old('notify_on_approval', $notifyOnApproval)" />

                    <x-ui.toggle name="notify_on_failure"
                                 label="Publishing failures"
                                 description="Trigger high-priority alerts whenever a social API delivery fails"
                                 :checked="old('notify_on_failure', $notifyOnFailure)" />

                    <x-ui.toggle name="notify_on_token_expiry"
                                 label="Expiring OAuth tokens"
                                 description="Warn operations before connected Facebook, Instagram, or YouTube tokens expire"
                                 :checked="old('notify_on_token_expiry', $notifyOnTokenExpiry)" />

                    <x-ui.toggle name="notify_on_security_events"
                                 label="Security lockouts"
                                 description="Alert administrators after repeated failed sign-in attempts"
                                 :checked="old('notify_on_security_events', $notifyOnSecurityEvents)" />
                </x-ui.section-card>

                <x-ui.section-card title="Delivery cadence & quiet hours" icon="clock" bodyClass="space-y-4">
                    <div>
                        <label class="form-label">Email digest frequency</label>
                        <x-ui.select name="digest_frequency" :value="old('digest_frequency', $digestFrequency ?? 'instant')" :options="$digestOpts" />
                    </div>

                    <div class="space-y-3" x-data="{ quiet: {{ old('quiet_hours_enabled', $quietHoursEnabled ?? false) ? 'true' : 'false' }} }">
                        <div @change="quiet = $event.target.checked">
                            <x-ui.toggle name="quiet_hours_enabled"
                                         label="Enable quiet hours"
                                         description="Mute non-critical workspace digests overnight"
                                         :checked="old('quiet_hours_enabled', $quietHoursEnabled ?? false)" />
                        </div>

                        <div x-show="quiet" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                            <div>
                                <label for="quiet_hours_start" class="form-label">Start time</label>
                                <input id="quiet_hours_start" type="time" name="quiet_hours_start" value="{{ old('quiet_hours_start', $quietHoursStart ?? '22:00') }}" class="form-input tabular-nums">
                            </div>
                            <div>
                                <label for="quiet_hours_end" class="form-label">End time</label>
                                <input id="quiet_hours_end" type="time" name="quiet_hours_end" value="{{ old('quiet_hours_end', $quietHoursEnd ?? '07:00') }}" class="form-input tabular-nums">
                            </div>
                        </div>
                    </div>
                </x-ui.section-card>
            </div>

            <div class="lg:col-span-5 space-y-5">
                <x-ui.section-card title="Incident escalation & webhook" icon="mail" bodyClass="space-y-4">
                    <div>
                        <label for="escalation_email" class="form-label">Escalation inbox email</label>
                        <input id="escalation_email"
                               type="email"
                               name="escalation_email"
                               value="{{ old('escalation_email', $escalationEmail) }}"
                               placeholder="ops-alerts@fmmedia.in"
                               class="form-input @error('escalation_email') form-input-error @enderror">
                        <x-ui.field-error field="escalation_email" />
                        <p class="form-hint">Receives critical token expiry and repeated failure digests.</p>
                    </div>

                    <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#26262C] space-y-3.5">
                        <div>
                            <label for="alert_webhook_label" class="form-label">Webhook channel label</label>
                            <input id="alert_webhook_label"
                                   type="text"
                                   name="alert_webhook_label"
                                   value="{{ old('alert_webhook_label', $alertWebhookLabel ?? '') }}"
                                   placeholder="e.g. Slack #ops-alerts"
                                   class="form-input">
                        </div>

                        <div>
                            <label for="alert_webhook_url" class="form-label">HTTPS webhook URL (Slack / Discord / Teams)</label>
                            <input id="alert_webhook_url"
                                   type="url"
                                   name="alert_webhook_url"
                                   value="{{ old('alert_webhook_url', $alertWebhookUrl ?? '') }}"
                                   placeholder="https://hooks.slack.com/services/..."
                                   class="form-input font-mono text-[12px] @error('alert_webhook_url') form-input-error @enderror">
                            <x-ui.field-error field="alert_webhook_url" />
                            <p class="form-hint">Optional outbound HTTPS endpoint stored for alert forwarding.</p>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-[8px] bg-primary-soft border border-primary-border text-[12px] text-[#1D1E2C] dark:text-[#F4F5FF] flex items-start gap-2.5">
                        <x-ui.icon name="info" class="w-4 h-4 text-primary-ink dark:text-primary-dark-text shrink-0 mt-0.5" />
                        <span>Rules apply workspace-wide; individual staff can still tune inbox noise under Account settings.</span>
                    </div>

                    <x-slot:footer>
                        <span class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5]">Applies workspace-wide</span>
                        <x-ui.progress-button label="Save alert rules" variant="primary" size="sm" class="w-full sm:w-auto" />
                    </x-slot:footer>
                </x-ui.section-card>
            </div>
        </form>
    </div>
</div>
@endsection
