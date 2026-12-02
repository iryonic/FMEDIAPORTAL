@extends('layouts.guest')

@section('content')
<div class="mb-5">
    <h2 class="text-[18px] font-semibold text-[#111114]">Sign in to your account</h2>
    <p class="text-[13px] text-[#52525B] mt-0.5">Use your company credentials to access your workspace.</p>
</div>

<form action="{{ route('login.post') }}" method="POST" class="space-y-4" data-single-submit
      x-data="{
        email: {{ \Illuminate\Support\Js::from(old('email', 'irfan.manzoor@fmmedia.in')) }},
        password: 'Password123!',
        fill(roleEmail) {
            this.email = roleEmail;
            this.password = 'Password123!';
        }
      }">
    @csrf

    <div>
        <label for="email" class="form-label">Email address <span class="text-[#DC2626]">*</span></label>
        <input type="email"
               id="email"
               name="email"
               x-model="email"
               autocomplete="email"
               required
               autofocus
               class="form-input @error('email') !border-[#DC2626] @enderror"
               placeholder="name@fmmedia.in">
        <x-ui.field-error field="email" />
    </div>

    <div>
        <div class="flex items-center justify-between mb-1.5">
            <label for="password" class="form-label !mb-0">Password <span class="text-[#DC2626]">*</span></label>
            <a href="{{ route('password.request') }}" class="text-[12px] text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B] font-medium transition-colors">Forgot password?</a>
        </div>
        <x-ui.password-input
            id="password"
            name="password"
            xModel="password"
            autocomplete="current-password"
            :required="true"
            placeholder="Enter your password" />
    </div>

    <label for="remember" class="inline-flex items-center gap-2.5 min-h-[40px] cursor-pointer select-none">
        <input type="checkbox" id="remember" name="remember" class="w-4 h-4 rounded-[4px] border-[#D4D4D8] accent-[#111114]">
        <span class="text-[13px] text-[#52525B]">Keep me signed in on this device</span>
    </label>

    <div class="pt-1">
        <button type="submit" class="btn-base btn-primary btn-lg w-full">
            <i data-lucide="lock" class="w-4 h-4"></i>
            <span>Sign in</span>
        </button>
    </div>

    <div class="pt-4 border-t border-[#E4E4E7] space-y-2.5">
        <span class="block text-[12px] text-[#71717A] text-center">Quick role fill for testing</span>
        <div class="grid grid-cols-3 gap-2">
            <button type="button" @click="fill('irfan.manzoor@fmmedia.in')" class="btn-base btn-sm bg-[#111114] text-[#FFD426] hover:bg-[#1F1F24]">
                Super Admin
            </button>
            <button type="button" @click="fill('zeeshan.khan@fmmedia.in')" class="btn-base btn-sm bg-[#FFD426] text-[#111114] font-semibold hover:bg-[#F2C200]">
                Admin
            </button>
            <button type="button" @click="fill('towseef.dar@fmmedia.in')" class="btn-base btn-sm bg-[#F4F4F5] text-[#111114] border-[#E4E4E7] hover:bg-[#ECECEE]">
                Creator
            </button>
        </div>
    </div>
</form>
@endsection
