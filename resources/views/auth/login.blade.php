@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
<div class="mb-6">
    <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] bg-primary-soft dark:bg-primary/15 border border-primary-border dark:border-primary/35 text-primary-ink dark:text-primary-dark-text text-[11px] font-medium uppercase tracking-[0.04em] mb-2.5">
        Team access
    </span>
    <h1 class="text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-tight">Sign in to your workspace</h1>
    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1">Enter your team credentials to continue.</p>
</div>

<form action="{{ route('login.post') }}" method="POST" class="space-y-4" data-single-submit>
    @csrf

    <div>
        <label for="email" class="form-label">Work email <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
        <input type="email"
               id="email"
               name="email"
               value="{{ old('email') }}"
               autocomplete="email"
               required
               autofocus
               class="form-input @error('email') form-input-error @enderror"
               placeholder="name@fmmedia.in">
        <x-ui.field-error field="email" />
    </div>

    <div>
        <div class="flex items-center justify-between mb-1.5">
            <label for="password" class="form-label !mb-0">Password <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
            <a href="{{ route('password.request') }}" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:text-primary-hover hover:underline underline-offset-4 transition-colors">
                Forgot password?
            </a>
        </div>
        <x-ui.password-input
            id="password"
            name="password"
            autocomplete="current-password"
            :required="true"
            placeholder="Enter your password" />
    </div>

    <div class="min-h-[36px] flex items-center">
        <x-ui.checkbox id="remember" name="remember" label="Keep me signed in on this device" />
    </div>

    <div class="pt-1">
        <button type="submit" class="btn-base btn-primary btn-lg w-full">
            <span>Sign in</span>
        </button>
    </div>
</form>
@endsection
