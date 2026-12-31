@extends('layouts.guest')

@section('title', 'Set new password')

@section('content')
<div class="mb-6">
    <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] bg-[#E8F7F0] dark:bg-emerald-500/15 border border-[#00865A]/25 text-[#00865A] dark:text-emerald-400 text-[11px] font-medium uppercase tracking-[0.04em] mb-2.5">
        New credentials
    </span>
    <h1 class="text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-tight">Choose a new password</h1>
    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1">Create a strong password with at least 8 characters.</p>
</div>

<form action="{{ route('password.update') }}" method="POST" class="space-y-4" data-single-submit>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div>
        <label for="email" class="form-label">Work email <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
        <input type="email"
               id="email"
               name="email"
               value="{{ old('email', $email ?? '') }}"
               autocomplete="email"
               required
               autofocus
               class="form-input @error('email') form-input-error @enderror"
               placeholder="name@fmmedia.in">
        <x-ui.field-error field="email" />
    </div>

    <x-ui.password-input
        id="password"
        name="password"
        label="New password"
        autocomplete="new-password"
        :required="true"
        :minlength="8"
        placeholder="At least 8 characters" />

    <x-ui.password-input
        id="password_confirmation"
        name="password_confirmation"
        label="Confirm new password"
        autocomplete="new-password"
        :required="true"
        :minlength="8"
        placeholder="Re-enter your new password" />

    <div class="pt-1">
        <button type="submit" class="btn-base btn-primary btn-lg w-full">
            <x-ui.icon name="shield-check" class="w-4 h-4" />
            <span>Update password</span>
        </button>
    </div>

    <div class="text-center pt-1">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[13px] text-primary-ink dark:text-primary-dark-text hover:text-primary-hover font-medium transition-colors py-2">
            <x-ui.icon name="arrow-left" class="w-4 h-4" />
            <span>Back to sign in</span>
        </a>
    </div>
</form>
@endsection
