<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SocialHub') }} &mdash; @yield('title', 'Sign in')</title>

    <script>
        (function () {
            try {
                var dark = localStorage.getItem('socialhub_theme') === 'dark';
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta name="brand-primary" content="{{ \App\Support\BrandTheme::currentHex() }}">
    <meta name="admin-font" content="{{ \App\Support\BrandTheme::currentFont() }}">
    {!! \App\Support\BrandTheme::fontLinkTag() !!}
    {!! \App\Support\BrandTheme::styleTag() !!}
</head>
@php
    $siteData = \App\Services\SiteContentManager::all();
    $siteName = $siteName ?? ($siteData['app_name'] ?? config('app.name', 'SocialHub'));
@endphp
<body class="min-h-full bg-[#F4F5FF] dark:bg-black text-[#1D1E2C] dark:text-[#F4F4F6] antialiased flex flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">
    @include('partials.icon-sprite')

    <main class="flex-1 flex items-center justify-center w-full max-w-[980px] mx-auto my-auto">
        <div class="w-full rounded-[20px] overflow-hidden bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#1E1E24] grid grid-cols-1 lg:grid-cols-12 shadow-[0_24px_64px_rgba(16,18,32,0.08)] dark:shadow-none">

            <!-- Full-Bleed Architectural Artwork Panel (Desktop) -->
            <section class="hidden lg:flex lg:col-span-6 relative min-h-[580px] bg-[#141724] overflow-hidden flex-col justify-between p-8">
                <img src="{{ asset('images/signin-art.jpg') }}"
                     alt=""
                     aria-hidden="true"
                     class="absolute inset-0 w-full h-full object-cover object-center select-none pointer-events-none">
                <div class="absolute inset-0 bg-gradient-to-b from-[#0D101A]/55 via-transparent to-[#0D101A]/75 pointer-events-none" aria-hidden="true"></div>

                <div class="relative z-10 flex items-center justify-between gap-3">
                    <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2.5 rounded-[10px] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/50">
                        <span class="w-9 h-9 rounded-[9px] bg-white/15 backdrop-blur-sm border border-white/25 text-white flex items-center justify-center">
                            <x-ui.icon name="sparkles" class="w-4 h-4" />
                        </span>
                        <span class="text-[16px] font-semibold tracking-[-0.015em] text-white leading-none">{{ $siteName }}</span>
                    </a>
                </div>

                <div class="relative z-10 flex items-end justify-between gap-4 pt-6">
                    <p class="text-[12.5px] font-normal text-white/80 leading-snug">Authorized team access.</p>
                    <a href="{{ route('public.home') }}" class="text-[12.5px] font-medium text-white hover:text-white/85 inline-flex items-center gap-1 shrink-0 transition-colors">
                        <span>Public site</span>
                        <x-ui.icon name="external-link" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </section>

            <!-- Authentication Card -->
            <section class="lg:col-span-6 p-7 sm:p-10 lg:p-12 flex flex-col justify-center">
                <!-- Compact mobile brand -->
                <div class="lg:hidden flex items-center justify-between gap-3 pb-4 mb-5 border-b border-[#E5E7F0] dark:border-[#1E1E24]">
                    <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-[8px] bg-primary text-[var(--color-on-primary)] flex items-center justify-center">
                            <x-ui.icon name="sparkles" class="w-4 h-4" />
                        </span>
                        <span class="text-[15.5px] font-semibold tracking-[-0.015em] text-[#1D1E2C] dark:text-[#F4F4F6]">{{ $siteName }}</span>
                    </a>
                    <a href="{{ route('public.home') }}" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline">Home</a>
                </div>

                @if(session('status'))
                    <div class="mb-4 p-3 rounded-[8px] bg-primary-soft dark:bg-primary/15 border border-primary-border dark:border-primary/35 text-primary-ink dark:text-primary-dark-text text-[13px] font-medium flex items-start gap-2.5" role="status">
                        <x-ui.icon name="check-circle-2" class="w-4 h-4 shrink-0 mt-0.5" />
                        <span class="text-[#1D1E2C] dark:text-[#F4F4F6]">{{ session('status') }}</span>
                    </div>
                @endif

                @if(session('success'))
                    <div class="mb-4 p-3 rounded-[8px] bg-[#E8F7F0] dark:bg-[#052E1D] border border-[#00865A]/25 dark:border-[#34D399]/30 text-[#00865A] dark:text-[#34D399] text-[13px] font-medium flex items-start gap-2.5" role="status">
                        <x-ui.icon name="check-circle-2" class="w-4 h-4 shrink-0 mt-0.5" />
                        <span class="text-[#1D1E2C] dark:text-[#F4F4F6]">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-4 p-3 rounded-[8px] bg-[#FEF2F2] dark:bg-[#2A1014] border border-[#D92D20]/25 dark:border-rose-500/30 text-[#D92D20] dark:text-rose-400 text-[13px] font-medium flex items-start gap-2.5" role="alert">
                        <x-ui.icon name="alert-circle" class="w-4 h-4 shrink-0 mt-0.5" />
                        <span class="text-[#1D1E2C] dark:text-[#F4F4F6]">{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </section>
        </div>
    </main>

    <footer class="w-full max-w-[980px] mx-auto pt-5 flex flex-wrap items-center justify-between gap-3 text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
        <span>&copy; {{ date('Y') }} {{ $siteName }}</span>
        <div class="flex items-center gap-4">
            <a href="{{ route('public.privacy') }}" class="hover:text-primary dark:hover:text-primary-dark-text transition-colors">Privacy Policy</a>
            <a href="{{ route('public.terms') }}" class="hover:text-primary dark:hover:text-primary-dark-text transition-colors">Terms of Service</a>
        </div>
    </footer>
</body>
</html>
