import Alpine from 'alpinejs';

window.Alpine = Alpine;
window.initLucide = () => {};

// Silence Alpine.js v3 internal rejection when an x-transition is interrupted by rapid state toggles.
window.addEventListener('unhandledrejection', (event) => {
    if (event.reason && event.reason.isFromCancelledTransition === true) {
        event.preventDefault();
    }
});

// Micro-Scroll Choreography & Progress Engine for Public Pages
window.initScrollMotion = () => {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const headerEl = document.querySelector('[data-public-header]');
    const progressBars = Array.from(document.querySelectorAll('[data-scroll-progress]'));
    const articleBody = document.querySelector('[data-article-body]');
    const articleProgress = document.querySelector('[data-article-progress]');
    const heroStage = document.querySelector('[data-hero-stage]');
    const heroFrame = document.querySelector('[data-hero-frame]');
    const heroCopy = document.querySelector('[data-hero-copy]');
    const scrollCue = document.querySelector('[data-scroll-cue]');
    const driftEls = prefersReduced ? [] : Array.from(document.querySelectorAll('[data-scroll-drift]'));
    const parallaxEls = prefersReduced || window.matchMedia('(pointer: coarse)').matches
        ? []
        : Array.from(document.querySelectorAll('[data-parallax]'));

    const animateCountUp = (el, isReentry = false) => {
        if (el.dataset.counted === '1') return;
        el.dataset.counted = '1';
        const target = parseInt(el.getAttribute('data-countup') || '0', 10);
        if (prefersReduced || isNaN(target) || target <= 0) {
            el.textContent = String(isNaN(target) ? 0 : target);
            return;
        }
        const fromVal = isReentry ? Math.floor(target * 0.5) : 0;
        const duration = isReentry ? 460 : 680;
        const start = performance.now();
        const tick = (now) => {
            if (el.dataset.counted !== '1') return;
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = String(Math.round(fromVal + (target - fromVal) * eased));
            if (p < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = String(target);
            }
        };
        requestAnimationFrame(tick);
    };

    const revealElements = Array.from(document.querySelectorAll('[data-reveal]'));
    const countElements = Array.from(document.querySelectorAll('[data-countup]'));

    if (prefersReduced || !('IntersectionObserver' in window)) {
        document.documentElement.classList.remove('motion-ready');
        revealElements.forEach((el) => el.classList.add('is-revealed'));
        countElements.forEach((el) => animateCountUp(el));
    } else {
        revealElements.forEach((el) => {
            const explicitDelay = el.getAttribute('data-delay');
            if (explicitDelay !== null) {
                el.style.setProperty('--reveal-delay', `${parseInt(explicitDelay, 10) || 0}ms`);
                return;
            }
            const stagger = parseInt(el.getAttribute('data-stagger') || '0', 10);
            if (stagger > 0) {
                el.style.setProperty('--reveal-delay', `${Math.min(stagger * 75, 450)}ms`);
            }
        });

        const triggerReveal = (el) => {
            if (el.classList.contains('is-revealed')) return;
            const isReentry = el.dataset.hasRevealedOnce === '1';
            el.dataset.hasRevealedOnce = '1';
            el.classList.add('is-revealed');
            el.querySelectorAll('[data-countup]').forEach((c) => animateCountUp(c, isReentry));
            if (el.hasAttribute('data-countup')) {
                animateCountUp(el, isReentry);
            }
        };

        const resetOffscreenReveal = (el, edge) => {
            if (el.classList.contains('is-revealed')) {
                el.classList.remove('is-revealed');
            }
            el.dataset.enterFrom = edge;
            el.querySelectorAll('[data-countup]').forEach((c) => { c.dataset.counted = '0'; });
            if (el.hasAttribute('data-countup')) {
                el.dataset.counted = '0';
            }
        };

        const evaluateRevealElement = (el, vh) => {
            const rect = el.getBoundingClientRect();
            if (rect.bottom <= -24) {
                resetOffscreenReveal(el, 'top');
            } else if (rect.top >= vh + 24) {
                resetOffscreenReveal(el, 'bottom');
            } else if (rect.top < vh * 0.94 && rect.bottom > vh * 0.04) {
                triggerReveal(el);
            }
        };

        const evaluateAllReveals = () => {
            const vh = window.innerHeight || document.documentElement.clientHeight;
            revealElements.forEach((el) => evaluateRevealElement(el, vh));
        };

        const observer = new IntersectionObserver(
            (entries) => {
                const vh = window.innerHeight || document.documentElement.clientHeight;
                entries.forEach((entry) => {
                    evaluateRevealElement(entry.target, vh);
                });
            },
            { threshold: [0, 0.04, 0.15], rootMargin: '24px 0px 24px 0px' }
        );

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                const vh = window.innerHeight || document.documentElement.clientHeight;
                revealElements.forEach((el) => {
                    evaluateRevealElement(el, vh);
                    observer.observe(el);
                });
            });
        });

        let lastScrollY = window.scrollY || window.pageYOffset || 0;
        let revealTicking = false;
        const scheduleRevealEvaluation = () => {
            const curY = window.scrollY || window.pageYOffset || 0;
            if (Math.abs(curY - lastScrollY) > 1) {
                document.documentElement.dataset.scrollDir = curY >= lastScrollY ? 'down' : 'up';
                lastScrollY = curY;
            }
            if (!revealTicking) {
                revealTicking = true;
                requestAnimationFrame(() => {
                    revealTicking = false;
                    evaluateAllReveals();
                });
            }
        };
        window.addEventListener('scroll', scheduleRevealEvaluation, { passive: true });
        window.addEventListener('resize', scheduleRevealEvaluation, { passive: true });

        countElements.forEach((el) => {
            if (!el.closest('[data-reveal]')) {
                const countObs = new IntersectionObserver(
                    (entries) => {
                        const vh = window.innerHeight || document.documentElement.clientHeight;
                        entries.forEach((entry) => {
                            const rect = entry.target.getBoundingClientRect();
                            if (rect.bottom <= -24 || rect.top >= vh + 24) {
                                entry.target.dataset.counted = '0';
                            } else if (entry.isIntersecting) {
                                animateCountUp(entry.target, entry.target.dataset.hasCountedOnce === '1');
                                entry.target.dataset.hasCountedOnce = '1';
                            }
                        });
                    },
                    { threshold: [0, 0.2] }
                );
                countObs.observe(el);
            }
        });
    }

    if (headerEl || progressBars.length || articleProgress || parallaxEls.length || heroStage || driftEls.length) {
        let ticking = false;
        const updateScroll = () => {
            ticking = false;
            const y = window.scrollY || window.pageYOffset || 0;
            const docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
            const ratio = Math.min(1, Math.max(0, y / docHeight));

            if (headerEl) {
                headerEl.classList.toggle('is-scrolled', y > 24);
            }

            progressBars.forEach((bar) => {
                bar.style.transform = `scaleX(${ratio.toFixed(4)})`;
            });

            if (heroStage && !prefersReduced) {
                const heroHeight = Math.max(360, heroStage.offsetHeight * 0.72);
                const heroProgress = Math.min(1, Math.max(0, y / heroHeight));

                if (heroFrame) {
                    const scale = 1 - heroProgress * 0.055;
                    const shiftY = heroProgress * 22;
                    const radius = heroProgress * 22;
                    heroFrame.style.transform = `translate3d(0, ${shiftY.toFixed(2)}px, 0) scale(${scale.toFixed(4)})`;
                    heroFrame.style.borderRadius = `${radius.toFixed(1)}px`;
                }

                if (heroCopy) {
                    heroCopy.style.transform = `translate3d(0, ${(-heroProgress * 28).toFixed(2)}px, 0)`;
                    heroCopy.style.opacity = String(Math.max(0.1, 1 - heroProgress * 0.92).toFixed(3));
                }

                if (scrollCue) {
                    scrollCue.style.opacity = String(Math.max(0, 1 - y / 95).toFixed(3));
                }
            }

            if (driftEls.length) {
                const vh = window.innerHeight || 1;
                driftEls.forEach((el) => {
                    const rect = el.getBoundingClientRect();
                    if (rect.bottom < -60 || rect.top > vh + 60) return;
                    const strength = parseFloat(el.getAttribute('data-scroll-drift') || '48');
                    const progress = ((rect.top + rect.height / 2) / vh) - 0.5;
                    const shiftX = Math.max(-strength, Math.min(strength, -progress * strength * 1.6));
                    el.style.transform = `translate3d(${shiftX.toFixed(2)}px, 0, 0)`;
                });
            }

            if (articleBody && articleProgress) {
                const rect = articleBody.getBoundingClientRect();
                const readable = Math.max(1, articleBody.offsetHeight - window.innerHeight * 0.55);
                const artRatio = Math.min(1, Math.max(0, (-rect.top + window.innerHeight * 0.22) / readable));
                articleProgress.style.transform = `scaleX(${artRatio.toFixed(4)})`;
            }

            if (parallaxEls.length && window.innerWidth >= 1024) {
                const vh = window.innerHeight || 1;
                parallaxEls.forEach((el) => {
                    const range = parseFloat(el.getAttribute('data-parallax') || '12');
                    const scale = parseFloat(el.getAttribute('data-parallax-scale') || '1');
                    const rect = el.getBoundingClientRect();
                    if (rect.bottom < -120 || rect.top > vh + 120) return;
                    const centerOffset = ((rect.top + rect.height / 2) / vh) - 0.5;
                    const shift = Math.max(-range, Math.min(range, -centerOffset * range * 1.4));
                    el.style.transform = scale !== 1
                        ? `translate3d(0, ${shift.toFixed(2)}px, 0) scale(${scale})`
                        : `translate3d(0, ${shift.toFixed(2)}px, 0)`;
                });
            }
        };

        window.addEventListener(
            'scroll',
            () => {
                if (!ticking) {
                    ticking = true;
                    requestAnimationFrame(updateScroll);
                }
            },
            { passive: true }
        );
        updateScroll();
    }
};

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    window.initScrollMotion();
});
