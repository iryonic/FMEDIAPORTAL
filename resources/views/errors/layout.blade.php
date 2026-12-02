<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('code') &mdash; @yield('title')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <style>
        .sh-err-page {
            min-height: 100vh;
            background-color: #F7F7F8;
            color: #111114;
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            margin: 0;
        }
        .sh-err-card {
            width: 100%;
            max-width: 24rem;
            background-color: #FFFFFF;
            border: 1px solid #E4E4E7;
            border-radius: 16px;
            padding: 2.25rem 1.75rem;
            text-align: center;
            box-shadow: 0 1px 2px rgba(9, 9, 11, 0.04);
        }
        .sh-err-code {
            display: inline-block;
            background-color: #111114;
            color: #FFD426;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.04em;
            line-height: 1;
            padding: 0.75rem 1.25rem;
            border-radius: 12px;
            font-size: clamp(2.5rem, 8vw, 3.5rem);
        }
        .sh-err-name {
            margin: 1.25rem 0 0;
            font-size: clamp(1.125rem, 3.5vw, 1.375rem);
            font-weight: 600;
            color: #111114;
            letter-spacing: -0.02em;
        }
        .sh-err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 1.5rem;
            min-height: 44px;
            padding: 0 1.25rem;
            border-radius: 10px;
            background-color: #FFD426;
            color: #111114;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 150ms ease;
        }
        .sh-err-btn:hover {
            background-color: #F2C200;
        }
        .sh-err-btn:focus-visible {
            outline: 2px solid #111114;
            outline-offset: 2px;
        }
    </style>
</head>
<body class="sh-err-page">
    <main class="sh-err-card" role="main" aria-labelledby="error-heading">
        <div class="sh-err-code" aria-label="Error code @yield('code')">@yield('code')</div>
        <h1 id="error-heading" class="sh-err-name">@yield('title')</h1>
        <div>
            <a href="{{ url('/') }}" class="sh-err-btn">Back to Home</a>
        </div>
    </main>
</body>
</html>
