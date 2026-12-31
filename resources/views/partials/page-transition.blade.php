@php
    $ptContext = $transitionContext ?? 'admin';
    $ptForcePreview = (bool) ($forcePreviewHost ?? false);
    $ptCfg = \App\Support\BrandTheme::pageTransitionConfig($ptContext);
    $ptMount = $ptCfg['active'] || $ptForcePreview;
@endphp

@if($ptMount)
<style id="sh-pt-styles">
    #sh-pt-root {
        position: fixed;
        inset: 0;
        z-index: 99990;
        pointer-events: none;
        overflow: hidden;
        visibility: hidden;
        opacity: 0;
        contain: layout style paint;
        --pt-bg: {{ $ptContext === 'public' ? 'var(--pub-on-bg, #080808)' : 'var(--color-primary, #673DE6)' }};
        --pt-fg: {{ $ptContext === 'public' ? 'var(--pub-bg, #F5F500)' : 'var(--color-on-primary, #FFFFFF)' }};
        --pt-surface: {{ $ptContext === 'public' ? 'var(--pub-bg, #F5F500)' : 'var(--color-surface, #FFFFFF)' }};
        --pt-ink: {{ $ptContext === 'public' ? 'var(--pub-on-bg, #080808)' : 'var(--color-text, #1D1E2C)' }};
        --pt-trail: color-mix(in srgb, var(--pt-bg) 50%, var(--pt-surface));
        --pt-edge: color-mix(in srgb, var(--pt-bg) 76%, var(--pt-fg));
        --pt-x: 50vw;
        --pt-y: 50vh;
        --pt-r: 150vmax;
        --pt-ease-out: cubic-bezier(0.76, 0, 0.24, 1);
        --pt-ease-in: cubic-bezier(0.16, 1, 0.3, 1);
        --pt-ease-silk: cubic-bezier(0.22, 1, 0.36, 1);
    }
    html.dark #sh-pt-root {
        --pt-surface: #0D0E12;
        --pt-ink: #F4F5FA;
        --pt-trail: color-mix(in srgb, var(--pt-bg) 44%, #0D0E12);
    }

    /* Completely inert when idle: zero rewind transitions possible */
    #sh-pt-root:not(.is-active),
    #sh-pt-root:not(.is-active) * {
        transition: none !important;
        animation: none !important;
    }

    #sh-pt-root.is-active {
        visibility: visible;
        opacity: 1;
    }

    #sh-pt-root .sh-pt-bar,
    #sh-pt-root .sh-pt-trail,
    #sh-pt-root .sh-pt-panel,
    #sh-pt-root .sh-pt-ring,
    #sh-pt-root .sh-pt-slat,
    #sh-pt-root .sh-pt-mark {
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
    }

    #sh-pt-root.is-active .sh-pt-trail,
    #sh-pt-root.is-active .sh-pt-panel,
    #sh-pt-root.is-active .sh-pt-ring,
    #sh-pt-root.is-active .sh-pt-slat,
    #sh-pt-root.is-active .sh-pt-mark {
        will-change: transform, clip-path, opacity;
    }

    /* Top luminous progress hairline */
    #sh-pt-root .sh-pt-bar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 2.5px;
        background: linear-gradient(90deg, var(--pt-bg) 0%, var(--pt-edge) 85%, rgba(255, 255, 255, 0.9) 100%);
        transform: translate3d(0, 0, 0) scaleX(0);
        transform-origin: left center;
        opacity: 0;
        z-index: 6;
    }
    #sh-pt-root.is-leaving .sh-pt-bar {
        opacity: 1;
        transform: translate3d(0, 0, 0) scaleX(0.76);
        transition: transform 340ms var(--pt-ease-silk), opacity 180ms ease;
    }
    #sh-pt-root.is-instant .sh-pt-bar {
        opacity: 1;
        transform: translate3d(0, 0, 0) scaleX(0.78);
        transition: none;
    }
    #sh-pt-root.is-entering .sh-pt-bar {
        opacity: 0;
        transform: translate3d(0, 0, 0) scaleX(1);
        transition: transform 260ms var(--pt-ease-in), opacity 260ms ease 140ms;
    }

    /* Layered depth ribbon */
    #sh-pt-root .sh-pt-trail {
        position: absolute;
        inset: 0;
        background: var(--pt-trail);
        display: none;
        z-index: 1;
    }

    /* Primary overlay panel + brand wordmark */
    #sh-pt-root .sh-pt-panel {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        z-index: 3;
    }

    #sh-pt-root .sh-pt-mark {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
        font-family: {{ $ptContext === 'public' ? 'var(--font-display, "Bebas Neue", sans-serif)' : 'var(--font-display-stack, "Plus Jakarta Sans", Inter, sans-serif)' }};
        font-size: {{ $ptContext === 'public' ? 'clamp(2.2rem, 5.4vw, 3.6rem)' : 'clamp(1.25rem, 2.5vw, 1.65rem)' }};
        font-weight: 700;
        letter-spacing: {{ $ptContext === 'public' ? '0.08em' : '-0.02em' }};
        text-transform: {{ $ptContext === 'public' ? 'uppercase' : 'none' }};
        color: var(--pt-fg);
        opacity: 0;
        transform: translate3d(0, 12px, 0) scale(0.96);
    }

    #sh-pt-root .sh-pt-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background: currentColor;
    }

    /* Soft outer halo for Radial Iris */
    #sh-pt-root .sh-pt-ring {
        position: absolute;
        inset: 0;
        display: none;
        background: var(--pt-trail);
        clip-path: circle(0px at var(--pt-x) var(--pt-y));
        z-index: 2;
    }

    /* 3-slat staggered shutters */
    #sh-pt-root .sh-pt-slats {
        position: absolute;
        inset: 0;
        display: none;
        grid-template-columns: repeat(3, 1fr);
        z-index: 2;
    }
    #sh-pt-root .sh-pt-slat {
        height: 102%;
        margin-top: -1%;
        background: var(--pt-bg);
        border-right: 1px solid color-mix(in srgb, var(--pt-fg) 10%, transparent);
        transform: translate3d(0, 102%, 0);
    }
    #sh-pt-root .sh-pt-slat:last-child { border-right: none; }
    #sh-pt-root .sh-pt-slat[data-i="1"] {
        background: color-mix(in srgb, var(--pt-bg) 91%, var(--pt-ink));
    }

    /* ===================================================================== */
    /* STYLE 1: BRAND CURTAIN (One-way Left -> Center -> Right silk wipe)    */
    /* ===================================================================== */
    #sh-pt-root[data-style="curtain"] .sh-pt-trail {
        display: block;
        transform: translate3d(-102%, 0, 0);
    }
    #sh-pt-root[data-style="curtain"] .sh-pt-panel {
        opacity: 1;
        background: var(--pt-bg);
        transform: translate3d(-102%, 0, 0);
    }
    #sh-pt-root[data-style="curtain"].is-instant .sh-pt-trail,
    #sh-pt-root[data-style="curtain"].is-instant .sh-pt-panel {
        transform: translate3d(0, 0, 0);
    }
    #sh-pt-root[data-style="curtain"].is-instant .sh-pt-mark {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
    #sh-pt-root[data-style="curtain"].is-leaving .sh-pt-trail {
        transform: translate3d(0, 0, 0);
        transition: transform 290ms var(--pt-ease-out);
    }
    #sh-pt-root[data-style="curtain"].is-leaving .sh-pt-panel {
        transform: translate3d(0, 0, 0);
        transition: transform 340ms var(--pt-ease-out) 38ms;
    }
    #sh-pt-root[data-style="curtain"].is-leaving .sh-pt-mark {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
        transition: opacity 220ms var(--pt-ease-silk) 105ms, transform 300ms var(--pt-ease-in) 95ms;
    }
    #sh-pt-root[data-style="curtain"].is-entering .sh-pt-panel {
        transform: translate3d(102%, 0, 0);
        transition: transform 440ms var(--pt-ease-in);
    }
    #sh-pt-root[data-style="curtain"].is-entering .sh-pt-trail {
        transform: translate3d(102%, 0, 0);
        transition: transform 420ms var(--pt-ease-in) 52ms;
    }
    #sh-pt-root[data-style="curtain"].is-entering .sh-pt-mark {
        opacity: 0;
        transform: translate3d(20px, 0, 0) scale(0.96);
        transition: opacity 160ms ease, transform 240ms var(--pt-ease-in);
    }

    /* ===================================================================== */
    /* STYLE 2: RADIAL IRIS (Expands from click, gently dissolves open)      */
    /* ===================================================================== */
    #sh-pt-root[data-style="iris"] .sh-pt-ring {
        display: block;
        opacity: 1;
        clip-path: circle(0px at var(--pt-x) var(--pt-y));
    }
    #sh-pt-root[data-style="iris"] .sh-pt-panel {
        opacity: 1;
        background: var(--pt-bg);
        clip-path: circle(0px at var(--pt-x) var(--pt-y));
    }
    #sh-pt-root[data-style="iris"].is-instant .sh-pt-ring,
    #sh-pt-root[data-style="iris"].is-instant .sh-pt-panel {
        clip-path: circle(var(--pt-r) at var(--pt-x) var(--pt-y));
        opacity: 1;
    }
    #sh-pt-root[data-style="iris"].is-instant .sh-pt-mark {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
    #sh-pt-root[data-style="iris"].is-leaving .sh-pt-ring {
        clip-path: circle(calc(var(--pt-r) + 32px) at var(--pt-x) var(--pt-y));
        transition: clip-path 330ms var(--pt-ease-out);
    }
    #sh-pt-root[data-style="iris"].is-leaving .sh-pt-panel {
        clip-path: circle(var(--pt-r) at var(--pt-x) var(--pt-y));
        transition: clip-path 370ms var(--pt-ease-out) 42ms;
    }
    #sh-pt-root[data-style="iris"].is-leaving .sh-pt-mark {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
        transition: opacity 220ms var(--pt-ease-silk) 115ms, transform 300ms var(--pt-ease-in) 105ms;
    }
    /* Smooth open fade-scale instead of awkward shrinking back to center */
    #sh-pt-root[data-style="iris"].is-entering .sh-pt-panel {
        clip-path: circle(var(--pt-r) at var(--pt-x) var(--pt-y));
        opacity: 0;
        transform: scale(1.035);
        transition: opacity 380ms var(--pt-ease-silk), transform 420ms var(--pt-ease-in);
    }
    #sh-pt-root[data-style="iris"].is-entering .sh-pt-ring {
        clip-path: circle(calc(var(--pt-r) + 32px) at var(--pt-x) var(--pt-y));
        opacity: 0;
        transition: opacity 360ms var(--pt-ease-silk) 40ms;
    }
    #sh-pt-root[data-style="iris"].is-entering .sh-pt-mark {
        opacity: 0;
        transform: scale(0.92);
        transition: opacity 150ms ease, transform 240ms var(--pt-ease-in);
    }

    /* ===================================================================== */
    /* STYLE 3: STUDIO SHUTTERS (One-way Bottom -> Center -> Top wave)       */
    /* ===================================================================== */
    #sh-pt-root[data-style="layers"] .sh-pt-slats {
        display: grid;
    }
    #sh-pt-root[data-style="layers"] .sh-pt-panel {
        opacity: 1;
        background: transparent;
        z-index: 4;
    }
    #sh-pt-root[data-style="layers"].is-instant .sh-pt-slat {
        transform: translate3d(0, 0, 0);
    }
    #sh-pt-root[data-style="layers"].is-instant .sh-pt-mark {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
    }
    #sh-pt-root[data-style="layers"].is-leaving .sh-pt-slat {
        transform: translate3d(0, 0, 0);
        transition: transform 310ms var(--pt-ease-out);
    }
    #sh-pt-root[data-style="layers"].is-leaving .sh-pt-slat[data-i="0"] { transition-delay: 0ms; }
    #sh-pt-root[data-style="layers"].is-leaving .sh-pt-slat[data-i="1"] { transition-delay: 42ms; }
    #sh-pt-root[data-style="layers"].is-leaving .sh-pt-slat[data-i="2"] { transition-delay: 84ms; }
    #sh-pt-root[data-style="layers"].is-leaving .sh-pt-mark {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
        transition: opacity 210ms var(--pt-ease-silk) 130ms, transform 280ms var(--pt-ease-in) 120ms;
    }
    #sh-pt-root[data-style="layers"].is-entering .sh-pt-slat {
        transform: translate3d(0, -102%, 0);
        transition: transform 420ms var(--pt-ease-in);
    }
    #sh-pt-root[data-style="layers"].is-entering .sh-pt-slat[data-i="0"] { transition-delay: 0ms; }
    #sh-pt-root[data-style="layers"].is-entering .sh-pt-slat[data-i="1"] { transition-delay: 48ms; }
    #sh-pt-root[data-style="layers"].is-entering .sh-pt-slat[data-i="2"] { transition-delay: 96ms; }
    #sh-pt-root[data-style="layers"].is-entering .sh-pt-mark {
        opacity: 0;
        transform: translate3d(0, -16px, 0) scale(0.95);
        transition: opacity 150ms ease, transform 240ms var(--pt-ease-in);
    }

    /* ===================================================================== */
    /* STYLE 4: SOFT MIST (Silky frosted veil + hairline shimmer)            */
    /* ===================================================================== */
    #sh-pt-root[data-style="fade"] .sh-pt-panel {
        background: color-mix(in srgb, var(--pt-surface) 86%, transparent);
        backdrop-filter: blur(14px) saturate(135%);
        -webkit-backdrop-filter: blur(14px) saturate(135%);
        opacity: 0;
    }
    #sh-pt-root[data-style="fade"] .sh-pt-mark {
        color: var(--pt-ink);
        font-size: {{ $ptContext === 'public' ? 'clamp(1.9rem, 4.5vw, 3rem)' : 'clamp(1.1rem, 2vw, 1.35rem)' }};
    }
    #sh-pt-root[data-style="fade"].is-instant .sh-pt-panel {
        opacity: 1;
    }
    #sh-pt-root[data-style="fade"].is-instant .sh-pt-mark {
        opacity: 0.78;
        transform: translate3d(0, 0, 0) scale(1);
    }
    #sh-pt-root[data-style="fade"].is-leaving .sh-pt-panel {
        opacity: 1;
        transition: opacity 230ms var(--pt-ease-silk);
    }
    #sh-pt-root[data-style="fade"].is-leaving .sh-pt-mark {
        opacity: 0.78;
        transform: translate3d(0, 0, 0) scale(1);
        transition: opacity 190ms var(--pt-ease-silk) 40ms, transform 260ms var(--pt-ease-in);
    }
    #sh-pt-root[data-style="fade"].is-entering .sh-pt-panel {
        opacity: 0;
        transition: opacity 380ms var(--pt-ease-in);
    }
    #sh-pt-root[data-style="fade"].is-entering .sh-pt-mark {
        opacity: 0;
        transform: translate3d(0, -6px, 0) scale(0.98);
        transition: opacity 160ms ease, transform 240ms var(--pt-ease-in);
    }

    /* Subtle content fade-settle only during active navigation (never leaves transform behind) */
    main.sh-pt-content-out {
        opacity: 0.88;
        transition: opacity 260ms ease;
    }
    main.sh-pt-content-in {
        opacity: 1;
        transition: opacity 360ms var(--pt-ease-silk);
    }

    @media (prefers-reduced-motion: reduce) {
        #sh-pt-root { display: none !important; }
        main.sh-pt-content-out,
        main.sh-pt-content-in { opacity: 1 !important; transition: none !important; }
    }
    html[data-motion="reduced"] #sh-pt-root {
        display: none !important;
    }
</style>

<div id="sh-pt-root"
     data-style="{{ $ptCfg['style'] }}"
     data-enabled="{{ $ptCfg['active'] ? '1' : '0' }}"
     data-scope="{{ $ptCfg['scope'] }}"
     data-context="{{ $ptContext }}"
     aria-hidden="true">
    <div class="sh-pt-bar"></div>
    <div class="sh-pt-trail"></div>
    <div class="sh-pt-ring"></div>
    <div class="sh-pt-slats">
        <div class="sh-pt-slat" data-i="0"></div>
        <div class="sh-pt-slat" data-i="1"></div>
        <div class="sh-pt-slat" data-i="2"></div>
    </div>
    <div class="sh-pt-panel">
        <span class="sh-pt-mark">
            <span class="sh-pt-dot"></span>
            <span>{{ $ptCfg['site_name'] }}</span>
        </span>
    </div>
</div>

<script>
(function () {
    if (window.__shPageTransitionBooted) return;
    window.__shPageTransitionBooted = true;

    var STORAGE_KEY = 'sh_pt_pending';
    var root = document.getElementById('sh-pt-root');
    if (!root) return;

    var cleanupTimer = null;
    var previewTimer = null;
    var navSafetyTimer = null;

    var isReduced = function () {
        if (document.documentElement.getAttribute('data-motion') === 'reduced') return true;
        try { return window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return false; }
    };

    var getMain = function () {
        return document.getElementById('main-content') || document.querySelector('main');
    };

    var setOrigin = function (x, y) {
        var vw = window.innerWidth || 1280;
        var vh = window.innerHeight || 720;
        var px = (typeof x === 'number' && !isNaN(x)) ? x : vw / 2;
        var py = (typeof y === 'number' && !isNaN(y)) ? y : vh / 2;
        var radius = Math.ceil(Math.hypot(Math.max(px, vw - px), Math.max(py, vh - py))) + 20;

        root.style.setProperty('--pt-x', Math.round(px) + 'px');
        root.style.setProperty('--pt-y', Math.round(py) + 'px');
        root.style.setProperty('--pt-r', radius + 'px');
    };

    // Instant invisible snap-reset (no CSS transitions run when is-active is removed!)
    var reset = function () {
        if (cleanupTimer) { clearTimeout(cleanupTimer); cleanupTimer = null; }
        if (previewTimer) { clearTimeout(previewTimer); previewTimer = null; }
        if (navSafetyTimer) { clearTimeout(navSafetyTimer); navSafetyTimer = null; }
        root.classList.remove('is-active', 'is-instant', 'is-leaving', 'is-entering');
        var m = getMain();
        if (m) m.classList.remove('sh-pt-content-out', 'sh-pt-content-in');
    };

    var exitDuration = function (style) {
        if (style === 'fade') return 240;
        if (style === 'iris') return 410;
        if (style === 'layers') return 400;
        return 380;
    };

    var enterDuration = function (style) {
        if (style === 'fade') return 400;
        if (style === 'iris') return 440;
        if (style === 'layers') return 530;
        return 490;
    };

    // Immediate arrival reveal if navigated here via a transition
    try {
        var raw = sessionStorage.getItem(STORAGE_KEY);
        if (raw && root.dataset.enabled === '1' && !isReduced()) {
            sessionStorage.removeItem(STORAGE_KEY);
            var payload = JSON.parse(raw);
            if (payload && payload.t && (Date.now() - payload.t) < 6000) {
                var arrStyle = payload.style || root.dataset.style || 'curtain';
                root.setAttribute('data-style', arrStyle);
                setOrigin(payload.x, payload.y);
                root.classList.add('is-active', 'is-instant');
                void root.offsetWidth;
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        root.classList.remove('is-instant');
                        root.classList.add('is-entering');
                        var m = getMain();
                        if (m) m.classList.add('sh-pt-content-in');
                        cleanupTimer = setTimeout(reset, enterDuration(arrStyle) + 50);
                    });
                });
            }
        } else if (raw) {
            sessionStorage.removeItem(STORAGE_KEY);
        }
    } catch (e) {}

    // Reset cleanly if restored from browser bfcache (Back/Forward)
    window.addEventListener('pageshow', function (ev) {
        if (ev.persisted) reset();
    });

    // Global click interceptor for internal same-origin links
    var navigating = false;
    document.addEventListener('click', function (e) {
        if (navigating) return;
        if (root.dataset.enabled !== '1' || isReduced()) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        var anchor = e.target && e.target.closest ? e.target.closest('a[href]') : null;
        if (!anchor) return;
        if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-transition')) return;
        var targetAttr = (anchor.getAttribute('target') || '').toLowerCase();
        if (targetAttr && targetAttr !== '_self') return;

        var href = anchor.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return;

        var url;
        try { url = new URL(anchor.href, window.location.href); } catch (err) { return; }
        if (url.origin !== window.location.origin) return;
        if (url.protocol !== 'http:' && url.protocol !== 'https:') return;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return;

        e.preventDefault();
        navigating = true;

        var style = root.dataset.style || 'curtain';
        root.setAttribute('data-style', style);
        setOrigin(e.clientX, e.clientY);

        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
                style: style,
                x: e.clientX,
                y: e.clientY,
                t: Date.now()
            }));
        } catch (err) {}

        reset();
        root.classList.add('is-active');
        void root.offsetWidth;
        requestAnimationFrame(function () {
            root.classList.add('is-leaving');
            var m = getMain();
            if (m) m.classList.add('sh-pt-content-out');
        });

        setTimeout(function () {
            window.location.assign(url.href);
        }, exitDuration(style));

        // Safety reset only if the browser cancels navigation or returns a file download
        navSafetyTimer = setTimeout(function () {
            navigating = false;
            reset();
        }, 4000);
    }, false);

    // Public API for Settings live preview and dynamic config sync
    window.StudioTransition = {
        setConfig: function (cfg) {
            if (!cfg) return;
            if (typeof cfg.style === 'string' && cfg.style) {
                root.setAttribute('data-style', cfg.style);
            }
            if (typeof cfg.enabled === 'boolean' && typeof cfg.scope === 'string') {
                var ctx = root.dataset.context || 'admin';
                var active = cfg.enabled && (cfg.scope === 'both' || cfg.scope === ctx);
                root.setAttribute('data-scope', cfg.scope);
                root.setAttribute('data-enabled', active ? '1' : '0');
            }
        },
        preview: function (styleKey, ev) {
            reset();
            var style = styleKey || root.dataset.style || 'curtain';
            root.setAttribute('data-style', style);
            var cx = ev && typeof ev.clientX === 'number' ? ev.clientX : window.innerWidth / 2;
            var cy = ev && typeof ev.clientY === 'number' ? ev.clientY : window.innerHeight / 2;
            setOrigin(cx, cy);

            root.classList.add('is-active');
            void root.offsetWidth;
            requestAnimationFrame(function () {
                root.classList.add('is-leaving');
                var m = getMain();
                if (m) m.classList.add('sh-pt-content-out');

                previewTimer = setTimeout(function () {
                    root.classList.remove('is-leaving');
                    root.classList.add('is-entering');
                    if (m) {
                        m.classList.remove('sh-pt-content-out');
                        m.classList.add('sh-pt-content-in');
                    }
                    cleanupTimer = setTimeout(reset, enterDuration(style) + 50);
                }, exitDuration(style) + 120);
            });
        }
    };
})();
</script>
@endif
