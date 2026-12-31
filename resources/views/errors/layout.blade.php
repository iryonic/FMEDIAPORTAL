    <!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('code') &mdash; @yield('title')</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('socialhub_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <meta name="brand-primary" content="{{ \App\Support\BrandTheme::currentHex() }}">
    <meta name="admin-font" content="{{ \App\Support\BrandTheme::currentFont() }}">
    {!! \App\Support\BrandTheme::fontLinkTag() !!}
    {!! \App\Support\BrandTheme::styleTag() !!}
    <style>
        .sh-err-page {
            min-height: 100vh;
            background-color: #F4F5FF;
            color: #1D1E2C;
            font-family: var(--font-sans-stack, 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            margin: 0;
        }
        html.dark .sh-err-page {
            background-color: #000000;
            color: #F4F4F6;
        }
        .sh-err-card {
            width: 100%;
            max-width: 27rem;
            background-color: #FFFFFF;
            border: 1px solid #E5E7F0;
            border-radius: 12px;
            padding: 2.25rem 1.75rem;
            text-align: center;
        }
        html.dark .sh-err-card {
            background-color: #0B0B0D;
            border-color: #1E1E24;
        }
        .sh-err-code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--color-primary-soft, #EFEAFF);
            color: var(--color-primary-ink, #5931D4);
            border: 1px solid var(--color-primary-border, #C6B4FF);
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.03em;
            line-height: 1;
            padding: 0.65rem 1.25rem;
            border-radius: 10px;
            font-size: clamp(1.85rem, 5vw, 2.25rem);
        }
        html.dark .sh-err-code {
            background-color: var(--color-primary-soft, rgba(123, 87, 235, 0.18));
            color: var(--color-primary-dark-text, #CBB8FF);
            border-color: var(--color-primary-border, rgba(123, 87, 235, 0.34));
        }
        .sh-err-name {
            margin: 1.15rem 0 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: #1D1E2C;
            letter-spacing: -0.02em;
        }
        html.dark .sh-err-name { color: #F4F4F6; }
        .sh-err-desc {
            margin: 0.5rem 0 0;
            font-size: 0.875rem;
            font-weight: 400;
            color: #5D6078;
            line-height: 1.5;
        }
        html.dark .sh-err-desc { color: #A1A1AA; }
        .sh-err-actions {
            margin-top: 1.5rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.625rem;
        }
        .sh-err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 1.15rem;
            border-radius: 8px;
            background-color: var(--color-primary, #673DE6);
            color: var(--color-on-primary, #FFFFFF);
            font-size: 0.84375rem;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 140ms ease;
        }
        .sh-err-btn:hover { background-color: var(--color-primary-hover, #572FD1); color: var(--color-on-primary-hover, var(--color-on-primary, #FFFFFF)); }
        .sh-err-btn:active { background-color: var(--color-primary-pressed, #4924BA); color: var(--color-on-primary-pressed, var(--color-on-primary, #FFFFFF)); }
        .sh-err-btn:focus-visible { outline: 2px solid var(--color-focus-ring, var(--color-primary, #673DE6)); outline-offset: 2px; }
        .sh-err-btn-sec {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 1rem;
            border-radius: 8px;
            background-color: #FFFFFF;
            border: 1px solid #E5E7F0;
            color: #1D1E2C;
            font-size: 0.84375rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 140ms ease;
        }
        .sh-err-btn-sec:hover { background-color: #F9F9FE; }
        html.dark .sh-err-btn-sec {
            background-color: #121215;
            border-color: #22222A;
            color: #F4F4F6;
        }
        html.dark .sh-err-btn-sec:hover { background-color: #1B1B21; }
    </style>
</head>
<body class="sh-err-page">
    <main class="sh-err-card" role="main" aria-labelledby="error-heading">
        <div class="sh-err-code" aria-label="Error code @yield('code')">@yield('code')</div>
        <h1 id="error-heading" class="sh-err-name">@yield('title')</h1>
        <p class="sh-err-desc">This page isn't available right now or your current session doesn't have permission to open it.</p>
        <div class="sh-err-actions">
            <button type="button" onclick="history.back()" class="sh-err-btn-sec">Go back</button>
            <a href="{{ auth()->check() ? route('dashboard') : url('/') }}" class="sh-err-btn">{{ auth()->check() ? 'Back to Dashboard' : 'Back to Home' }}</a>
        </div>
    </main>
</body>
</html>
