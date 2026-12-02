@extends('layouts.guest')

@section('content')
<div class="mb-5">
    <h2 class="text-[18px] font-semibold text-[#111114]">Choose a new password</h2>
    <p class="text-[13px] text-[#52525B] mt-1">At least 8 characters with uppercase, lowercase, number, and symbol.</p>
</div>

<form action="{{ route('password.update') }}" method="POST" class="space-y-4" data-single-submit>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div>
        <label for="email" class="form-label">Employee email <span class="text-[#DC2626]">*</span></label>
        <input type="email"
               id="email"
               name="email"
               value="{{ old('email', $email) }}"
               autocomplete="email"
               required
               class="form-input @error('email') !border-[#DC2626] @enderror">
        <x-ui.field-error field="email" />
    </div>

    <x-ui.password-input
        id="password"
        name="password"
        label="New password"
        autocomplete="new-password"
        :required="true"
        :minlength="8"
        hint="Use mixed case letters, numbers, and a special character."
        placeholder="Minimum 8 characters" />

    <x-ui.password-input
        id="password_confirmation"
        name="password_confirmation"
        label="Confirm password"
        autocomplete="new-password"
        :required="true"
        placeholder="Repeat password" />

    <button type="submit" class="btn-base btn-primary btn-lg w-full">
        <i data-lucide="check" class="w-4 h-4"></i>
        <span>Update password</span>
    </button>
</form>
@endsection
