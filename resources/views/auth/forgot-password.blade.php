@extends('layouts.guest')

@section('content')
<div class="mb-5">
    <h2 class="text-[18px] font-semibold text-[#111114]">Reset your password</h2>
    <p class="text-[13px] text-[#52525B] mt-1">Enter your company email and we will send password reset instructions.</p>
</div>

<form action="{{ route('password.email') }}" method="POST" class="space-y-4" data-single-submit>
    @csrf

    <div>
        <label for="email" class="form-label">Employee email <span class="text-[#DC2626]">*</span></label>
        <input type="email"
               id="email"
               name="email"
               value="{{ old('email') }}"
               autocomplete="email"
               required
               autofocus
               class="form-input @error('email') !border-[#DC2626] @enderror"
               placeholder="name@socialhub.internal">
        <x-ui.field-error field="email" />
    </div>

    <button type="submit" class="btn-base btn-primary btn-lg w-full">
        <i data-lucide="mail" class="w-4 h-4"></i>
        <span>Send reset link</span>
    </button>

    <div class="text-center pt-1">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-[13px] text-[#52525B] hover:text-[#111114] font-medium transition-colors py-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            <span>Back to sign in</span>
        </a>
    </div>
</form>
@endsection
