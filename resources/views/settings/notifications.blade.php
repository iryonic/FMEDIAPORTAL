@extends('layouts.app')

@section('title', 'Workspace Alerts')
@section('page_title', 'Settings')

@section('content')
<div class="space-y-6">
    @include('settings._tabs')

    <x-ui.page-header
        title="Workspace workflow alerts"
        description="Configure global triggers for review submissions, publishing errors, expiring OAuth tokens, and security monitoring." />

    <form action="{{ route('settings.notifications.update') }}" method="POST" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" data-single-submit>
        @csrf

        <div class="lg:col-span-7 hub-card p-5 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-[#E4E4E7]">
                <h3 class="text-[16px] font-semibold text-[#111114]">Publishing & security triggers</h3>
                <p class="text-[12px] text-[#52525B] mt-0.5">Controlled by Admins and Super Admins across the entire workspace</p>
            </div>

            <div class="space-y-3">
                <x-ui.toggle
                    name="notify_on_submission"
                    label="Content submissions"
                    description="Notify editors and reviewers when a creator submits a post for review"
                    :checked="old('notify_on_submission', $notifyOnSubmission)" />

                <x-ui.toggle
                    name="notify_on_approval"
                    label="Approvals and revisions"
                    description="Notify authors when content is approved, rejected, or changes are requested"
                    :checked="old('notify_on_approval', $notifyOnApproval)" />

                <x-ui.toggle
                    name="notify_on_failure"
                    label="Publishing failures"
                    description="Send alerts when a scheduled broadcast encounters a platform or API error"
                    :checked="old('notify_on_failure', $notifyOnFailure)" />

                <x-ui.toggle
                    name="notify_on_token_expiry"
                    label="Expiring OAuth tokens"
                    description="Warn administrators ahead of social platform credential expiration"
                    :checked="old('notify_on_token_expiry', $notifyOnTokenExpiry)" />

                <x-ui.toggle
                    name="notify_on_security_events"
                    label="Authentication & security alerts"
                    description="Alert operations when repeated failed sign-in lockouts occur"
                    :checked="old('notify_on_security_events', $notifyOnSecurityEvents)" />
            </div>
        </div>

        <div class="lg:col-span-5 hub-card p-5 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-[#E4E4E7]">
                <h3 class="text-[16px] font-semibold text-[#111114]">Escalation routing</h3>
                <p class="text-[12px] text-[#52525B] mt-0.5">Optional operations mailbox for urgent failures and lockouts</p>
            </div>

            <div>
                <label for="escalation_email" class="form-label">Escalation email address</label>
                <input id="escalation_email"
                       type="email"
                       name="escalation_email"
                       value="{{ old('escalation_email', $escalationEmail) }}"
                       placeholder="ops-alerts@company.internal"
                       class="form-input @error('escalation_email') !border-[#DC2626] @enderror">
                <x-ui.field-error field="escalation_email" />
                <p class="text-[12px] text-[#71717A] mt-1">Receives critical failure and brute-force alert summaries.</p>
            </div>

            <div class="pt-4 border-t border-[#E4E4E7] flex justify-end">
                <button type="submit" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                    Save alert rules
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
