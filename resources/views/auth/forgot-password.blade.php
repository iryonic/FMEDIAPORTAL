@extends('layouts.guest')

@section('title', 'Reset password')

@section('content')
<div class="mb-6">
    <span class="inline-flex items-center px-2.5 py-1 rounded-[6px] bg-[#FEF4E6] dark:bg-amber-500/15 border border-[#B45309]/25 text-[#B45309] dark:text-amber-300 text-[11px] font-medium uppercase tracking-[0.04em] mb-2.5">
        Account recovery
    </span>
    <h1 class="text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-tight">Reset your password</h1>
    <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] mt-1">Enter your company email to receive reset instructions.</p>
</div>

<form action="{{ route('password.email') }}" method="POST" class="space-y-4" data-single-submit>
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

    <div class="pt-1">
        <button type="submit" class="btn-base btn-primary btn-lg w-full">
            <x-ui.icon name="mail" class="w-4 h-4" />
            <span>Send reset link</span>
        </button>
    </div>

    <div class="text-center pt-2">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[13px] text-primary-ink dark:text-primary-dark-text hover:text-primary-hover font-medium transition-colors py-2">
            <x-ui.icon name="arrow-left" class="w-4 h-4" />
            <span>Back to sign in</span>
        </a>
    </div>
</form>
@endsection
