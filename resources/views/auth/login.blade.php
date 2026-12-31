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
        <label for="email" class="form-label">Work email <span class="text-[#D92D20] dark:text-rose-400">*</span></label>
        <input type="email"
               id="email"
               name="email"
               x-model="email"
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
            xModel="password"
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

    <div class="pt-5 border-t border-[#E5E7F0] dark:border-[#1E1E24] space-y-2.5">
        <span class="block text-[11px] font-medium uppercase tracking-[0.05em] text-[#5D6078] dark:text-[#A1A1AA] text-center">Quick role fill</span>
        <div class="grid grid-cols-3 gap-2">
            <button type="button" @click="fill('irfan.manzoor@fmmedia.in')"
                    class="btn-base btn-sm border transition-colors cursor-pointer"
                    :class="email === 'irfan.manzoor@fmmedia.in' ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary font-medium' : 'bg-[#F9F9FE] dark:bg-[#121215] text-[#1D1E2C] dark:text-[#F4F4F6] border-[#E5E7F0] dark:border-[#1E1E24] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D]'">
                Super Admin
            </button>
            <button type="button" @click="fill('zeeshan.khan@fmmedia.in')"
                    class="btn-base btn-sm border transition-colors cursor-pointer"
                    :class="email === 'zeeshan.khan@fmmedia.in' ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary font-medium' : 'bg-[#F9F9FE] dark:bg-[#121215] text-[#1D1E2C] dark:text-[#F4F4F6] border-[#E5E7F0] dark:border-[#1E1E24] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D]'">
                Admin
            </button>
            <button type="button" @click="fill('towseef.dar@fmmedia.in')"
                    class="btn-base btn-sm border transition-colors cursor-pointer"
                    :class="email === 'towseef.dar@fmmedia.in' ? 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary font-medium' : 'bg-[#F9F9FE] dark:bg-[#121215] text-[#1D1E2C] dark:text-[#F4F4F6] border-[#E5E7F0] dark:border-[#1E1E24] hover:bg-[#F4F5FF] dark:hover:bg-[#18181D]'">
                Creator
            </button>
        </div>
    </div>
</form>
@endsection
