<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
@php
    $site = $site ?? \App\Services\SiteContentManager::all();
    $siteName = $appName ?? $site['app_name'];
    $siteCompany = $companyName ?? $site['company_name'];
    $siteEmail = $companyEmail ?? $site['company_email'];
    $pubBg = \App\Services\SiteContentManager::normalizeHexColor($site['site_bg_color'] ?? '#F5F500');
    $pubOnBg = \App\Services\SiteContentManager::contrastInk($pubBg);
    $isHomeRoute = request()->routeIs('public.home');
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $siteCompany . ' — Integrated News, Originals & Informative Media')</title>
    @stack('meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>
        (function () {
            try {
                if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.classList.add('motion-ready');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/public.css', 'resources/js/public.js'])
    <style>
        :root {
            --pub-bg: {{ $pubBg }};
            --pub-on-bg: {{ $pubOnBg }};
        }
    </style>
    @stack('styles')
</head>
<body x-data="{ navOpen: false }" class="public-site min-h-full bg-pub-bg text-pub-on-bg antialiased flex flex-col selection:bg-pub-on-bg selection:text-pub-bg">
    @include('partials.icon-sprite')
    @include('partials.page-transition', ['transitionContext' => 'public'])

    <!-- Editorial Admin-Themed Top Navigation -->
    <header data-public-header
            class="sticky top-0 z-40 h-16 sm:h-20 bg-pub-bg/92 backdrop-blur-md border-b border-pub-on-bg/12 transition-[background-color,border-color,box-shadow] duration-300 [&.is-scrolled]:bg-pub-bg/96 [&.is-scrolled]:border-pub-on-bg/20 [&.is-scrolled]:shadow-[0_10px_28px_rgba(8,8,8,0.08)]">
        <div class="w-full max-w-[1720px] mx-auto h-full px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center justify-between gap-4">
            <a href="{{ route('public.home') }}" class="flex items-center gap-3 shrink-0 group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pub-on-bg">
                <span class="w-9 h-9 bg-pub-on-bg text-pub-bg flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-95">
                    <x-ui.icon name="clapperboard" class="w-4 h-4" />
                </span>
                <span class="font-display text-[26px] leading-none tracking-wide uppercase text-pub-on-bg">{{ $siteName }}</span>
            </a>

            <nav class="hidden lg:flex items-center gap-7 text-[14px] font-semibold text-pub-on-bg/75 h-full" aria-label="Primary navigation">
                <a href="{{ $isHomeRoute ? '#about' : route('public.home') . '#about' }}" class="hover:text-pub-on-bg transition-colors editorial-underline-dark">About</a>
                <a href="{{ $isHomeRoute ? '#services' : route('public.home') . '#services' }}" class="hover:text-pub-on-bg transition-colors editorial-underline-dark">Formats</a>
                <a href="{{ route('public.work') }}" class="{{ request()->routeIs('public.work') ? 'text-pub-on-bg underline decoration-2 underline-offset-4' : 'hover:text-pub-on-bg editorial-underline-dark' }} transition-colors">Coverage</a>
                <a href="{{ route('public.videos') }}" class="{{ request()->routeIs('public.videos') ? 'text-pub-on-bg underline decoration-2 underline-offset-4' : 'hover:text-pub-on-bg editorial-underline-dark' }} transition-colors">Videos</a>
                <a href="{{ route('public.blogs.index') }}" class="{{ (request()->routeIs('public.blog.*') || request()->routeIs('public.blogs.*')) ? 'text-pub-on-bg underline decoration-2 underline-offset-4' : 'hover:text-pub-on-bg editorial-underline-dark' }} transition-colors">Blogs</a>
                <a href="{{ $isHomeRoute ? '#studio' : route('public.home') . '#studio' }}" class="hover:text-pub-on-bg transition-colors editorial-underline-dark">Newsroom</a>
            </nav>

            <div class="flex items-center gap-3 shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex items-center gap-2 text-[13px] font-semibold text-pub-on-bg/80 hover:text-pub-on-bg px-2.5 py-2 transition-colors">
                        <span>Studio desk</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center gap-1.5 text-[13px] font-semibold text-pub-on-bg/80 hover:text-pub-on-bg px-2.5 py-2 transition-colors">
                        <span>Team login</span>
                    </a>
                @endauth

                <a href="{{ $isHomeRoute ? '#contact' : route('public.home') . '#contact' }}"
                   class="hidden sm:inline-flex items-center gap-2 px-5 min-h-[40px] bg-pub-on-bg hover:opacity-90 text-pub-bg text-[13px] font-semibold uppercase tracking-wide transition-[opacity,transform] link-arrow-shift">
                    <span>Contact</span>
                    <x-ui.icon name="arrow-up-right" class="w-4 h-4" />
                </a>

                <button type="button"
                        @click="navOpen = !navOpen"
                        aria-label="Toggle site navigation"
                        :aria-expanded="navOpen.toString()"
                        class="lg:hidden inline-flex items-center justify-center w-10 h-10 bg-pub-on-bg text-pub-bg transition-transform active:scale-95">
                    <x-ui.icon name="menu" class="w-5 h-5" x-show="!navOpen" />
                    <x-ui.icon name="x" class="w-5 h-5" x-show="navOpen" x-cloak />
                </button>
            </div>
        </div>

        <!-- Global Reading & Scroll Progress Rule -->
        <div class="absolute inset-x-0 bottom-[-1px] h-[2px] bg-pub-on-bg/10 pointer-events-none overflow-hidden" aria-hidden="true">
            <div data-scroll-progress class="public-scroll-progress h-full w-full bg-pub-on-bg"></div>
        </div>

        <!-- Mobile Slide Drawer -->
        <div x-show="navOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             @click.outside="navOpen = false"
             class="lg:hidden bg-[#080808] text-white border-t border-white/10 px-4 py-6 space-y-1.5 shadow-2xl">
            <a href="{{ route('public.home') }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide {{ request()->routeIs('public.home') ? 'text-[#F5F500]' : 'text-white' }}">HOME</a>
            <a href="{{ $isHomeRoute ? '#about' : route('public.home') . '#about' }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide text-white/90">ABOUT</a>
            <a href="{{ $isHomeRoute ? '#services' : route('public.home') . '#services' }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide text-white/90">FORMATS</a>
            <a href="{{ route('public.work') }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide {{ request()->routeIs('public.work') ? 'text-[#F5F500]' : 'text-white/90' }}">COVERAGE</a>
            <a href="{{ route('public.videos') }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide {{ request()->routeIs('public.videos') ? 'text-[#F5F500]' : 'text-white/90' }}">VIDEOS</a>
            <a href="{{ route('public.blogs.index') }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide {{ (request()->routeIs('public.blog.*') || request()->routeIs('public.blogs.*')) ? 'text-[#F5F500]' : 'text-white/90' }}">ARTICLES</a>
            <a href="{{ $isHomeRoute ? '#contact' : route('public.home') . '#contact' }}" @click="navOpen = false" class="flex items-center justify-between min-h-[46px] px-3 text-[20px] font-display tracking-wide text-[#F5F500]">CONTACT</a>
            <div class="pt-4 mt-3 border-t border-white/15">
                @auth
                    <a href="{{ route('dashboard') }}" class="flex items-center justify-center min-h-[44px] w-full bg-pub-bg text-pub-on-bg border border-white/15 font-semibold text-[14px]">Open Studio Desk</a>
                @else
                    <a href="{{ route('login') }}" class="flex items-center justify-center min-h-[44px] w-full bg-pub-bg text-pub-on-bg border border-white/15 font-semibold text-[14px]">Team Portal Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1 min-w-0">
        @yield('content')
    </main>

    <!-- Minimal Deep Black Editorial Footer -->
    <footer class="bg-[#080808] text-white border-t border-white/10">
        <div class="w-full max-w-[1720px] mx-auto px-4 sm:px-8 lg:px-12 xl:px-16 py-14 sm:py-16">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-12 border-b border-white/15" data-reveal="up">
                <div class="md:col-span-5 space-y-3">
                    <div class="flex items-center gap-3">
                        <span class="w-3 h-3 bg-pub-bg border border-white/20" aria-hidden="true"></span>
                        <span class="font-display text-[28px] leading-none tracking-wide text-white uppercase">{{ $siteCompany }}</span>
                    </div>
                    <p class="text-[14px] text-white/65 max-w-[40ch] leading-relaxed">
                        {{ $site['site_footer_tagline'] }}
                    </p>
                </div>

                <div class="md:col-span-4 grid grid-cols-2 gap-6 text-[13px]">
                    <div class="space-y-2.5">
                        <p class="font-display text-[16px] tracking-wider text-[#F5F500] uppercase">Explore</p>
                        <ul class="space-y-2 text-white/80">
                            <li><a href="{{ $isHomeRoute ? '#about' : route('public.home') . '#about' }}" class="hover:text-[#F5F500] transition-colors">About</a></li>
                            <li><a href="{{ $isHomeRoute ? '#services' : route('public.home') . '#services' }}" class="hover:text-[#F5F500] transition-colors">Media Formats</a></li>
                            <li><a href="{{ route('public.work') }}" class="hover:text-[#F5F500] transition-colors">Special Coverage</a></li>
                            <li><a href="{{ route('public.videos') }}" class="hover:text-[#F5F500] transition-colors">Videos & Reels</a></li>
                            <li><a href="{{ route('public.blogs.index') }}" class="hover:text-[#F5F500] transition-colors">News & Guides</a></li>
                        </ul>
                    </div>
                    <div class="space-y-2.5">
                        <p class="font-display text-[16px] tracking-wider text-[#F5F500] uppercase">Connect &amp; Legal</p>
                        <ul class="space-y-2 text-white/80">
                            <li><a href="mailto:{{ $siteEmail }}" class="hover:text-[#F5F500] transition-colors break-all">{{ $siteEmail }}</a></li>
                            @if(($site['legal_privacy_enabled'] ?? '1') === '1')
                                <li><a href="{{ route('public.privacy') }}" class="hover:text-[#F5F500] transition-colors">{{ $site['legal_privacy_title'] ?? 'Privacy Policy' }}</a></li>
                            @endif
                            @if(($site['legal_terms_enabled'] ?? '1') === '1')
                                <li><a href="{{ route('public.terms') }}" class="hover:text-[#F5F500] transition-colors">{{ $site['legal_terms_title'] ?? 'Terms & Conditions' }}</a></li>
                            @endif
                            @auth
                                <li><a href="{{ route('dashboard') }}" class="text-[#F5F500] hover:underline">Open Studio Desk</a></li>
                            @else
                                <li><a href="{{ route('login') }}" class="text-[#F5F500] hover:underline">Team Portal</a></li>
                            @endauth
                        </ul>
                    </div>
                </div>

                <div class="md:col-span-3 flex flex-col justify-between items-start md:items-end gap-4">
                    <a href="#top" @click.prevent="window.scrollTo({ top: 0, behavior: 'smooth' })" class="inline-flex items-center gap-2 px-4 py-2.5 border border-white/20 hover:border-[#F5F500] text-[12px] font-semibold uppercase tracking-wide text-white/85 hover:text-[#F5F500] transition-colors">
                        <span>Back to top</span>
                        <x-ui.icon name="arrow-up" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-[12px] text-white/50">
                <span>&copy; {{ date('Y') }} {{ $siteCompany }}. {{ $site['site_footer_copyright'] }}</span>
                <div class="flex flex-wrap items-center gap-4">
                    @if(($site['legal_privacy_enabled'] ?? '1') === '1')
                        <a href="{{ route('public.privacy') }}" class="hover:text-[#F5F500] transition-colors">Privacy Policy</a>
                    @endif
                    @if(($site['legal_terms_enabled'] ?? '1') === '1')
                        <a href="{{ route('public.terms') }}" class="hover:text-[#F5F500] transition-colors">Terms &amp; Conditions</a>
                    @endif
                    <span>{{ $siteName }}</span>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
