<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SocialHub') }} &mdash; Authentication</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#F7F7F8] text-[#111114] antialiased flex flex-col justify-center items-center p-4 sm:p-6">
    <div class="w-full max-w-[420px]">
        <!-- Brand Header -->
        <div class="text-center mb-6 sm:mb-8">
            <div class="w-11 h-11 rounded-[12px] bg-[#111114] text-[#FFD426] flex items-center justify-center mx-auto mb-3 shadow-xs">
                <i data-lucide="share-2" class="w-5 h-5"></i>
            </div>
            <h1 class="text-[22px] sm:text-[24px] font-semibold tracking-tight text-[#111114]">SocialHub</h1>
            <p class="text-[13px] text-[#52525B] mt-1">Enterprise social publishing platform</p>
        </div>

        <!-- Auth Surface -->
        <div class="bg-white border border-[#E4E4E7] rounded-[16px] p-5 sm:p-8" style="box-shadow: var(--shadow-card);">
            @if(session('status'))
                <div class="mb-4 p-3 rounded-[10px] bg-[#ECFDF5] border border-[#BBF7D0] text-[#15803D] text-[13px] font-medium" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('success'))
                <div class="mb-4 p-3 rounded-[10px] bg-[#ECFDF5] border border-[#BBF7D0] text-[#15803D] text-[13px] font-medium" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-[10px] bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-[13px]" role="alert">
                    <div class="flex items-start gap-2 font-semibold">
                        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    @if($errors->count() > 1)
                        <ul class="mt-1.5 list-disc list-inside text-[12px] font-medium space-y-0.5">
                            @foreach(array_slice($errors->all(), 1) as $extraErr)
                                <li>{{ $extraErr }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            @yield('content')
        </div>

        <p class="text-center text-[12px] text-[#71717A] mt-6">
            Internal company platform &bull; Authorised personnel only
        </p>
        <p class="text-center mt-2.5 flex flex-wrap items-center justify-center gap-3 text-[12px]">
            <a href="{{ route('public.home') }}" class="font-medium text-[#111114] underline decoration-[#FFD426] decoration-2 underline-offset-4 hover:text-[#52525B]">
                Return to public company site
            </a>
            <span class="text-[#D4D4D8]">&bull;</span>
            <a href="{{ route('public.privacy') }}" class="text-[#52525B] hover:text-[#111114] underline-offset-4 hover:underline">
                Privacy Policy
            </a>
            <span class="text-[#D4D4D8]">&bull;</span>
            <a href="{{ route('public.terms') }}" class="text-[#52525B] hover:text-[#111114] underline-offset-4 hover:underline">
                Terms &amp; Conditions
            </a>
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.initLucide) window.initLucide();
        });
    </script>
</body>
</html>
