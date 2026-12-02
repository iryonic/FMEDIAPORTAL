import Alpine from 'alpinejs';
import ApexCharts from 'apexcharts';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.ApexCharts = ApexCharts;
window.lucideIcons = icons;

// Initialize Lucide Icons with consistent design-system stroke
window.initLucide = () => {
    try {
        createIcons({
            icons,
            attrs: {
                'stroke-width': 1.8,
            },
        });
    } catch (e) {
        console.warn('Lucide icon initialization note:', e);
    }
};

// Accessible Focus Trap Utility for Dialogs & Sheets
window.FocusTrap = {
    getFocusable(container) {
        if (!container) return [];
        return Array.from(
            container.querySelectorAll(
                'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
            )
        ).filter((el) => el.offsetParent !== null);
    },
    trap(container, event) {
        const focusables = this.getFocusable(container);
        if (focusables.length === 0) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }
};

// Global Toast Notification System
window.AppToast = {
    show(message, type = 'success', title = null) {
        window.dispatchEvent(new CustomEvent('app-toast', {
            detail: {
                message,
                type,
                title,
                id: Date.now() + Math.random(),
            }
        }));
    },
    success(message, title = null) { this.show(message, 'success', title); },
    error(message, title = null) { this.show(message, 'error', title); },
    warning(message, title = null) { this.show(message, 'warning', title); },
    info(message, title = null) { this.show(message, 'info', title); }
};

// Global Custom Dialog System (accessible, focus-managed replacement for native alerts)
window.AppDialog = {
    alert({ title = 'Notice', message = '', type = 'info', confirmText = 'OK' }) {
        return new Promise((resolve) => {
            window.dispatchEvent(new CustomEvent('app-dialog-open', {
                detail: {
                    title,
                    message,
                    type,
                    confirmText,
                    cancelText: null,
                    isConfirm: false,
                    previousFocus: document.activeElement,
                    onConfirm: () => resolve(true),
                    onCancel: () => resolve(false),
                }
            }));
        });
    },

    confirm({ title = 'Confirm action', message = 'This action cannot be undone.', type = 'danger', confirmText = 'Confirm', cancelText = 'Cancel' }) {
        return new Promise((resolve) => {
            window.dispatchEvent(new CustomEvent('app-dialog-open', {
                detail: {
                    title,
                    message,
                    type,
                    confirmText,
                    cancelText,
                    isConfirm: true,
                    previousFocus: document.activeElement,
                    onConfirm: () => resolve(true),
                    onCancel: () => resolve(false),
                }
            }));
        });
    }
};

// Intercept form submissions with data-confirm attribute
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (form && form.hasAttribute('data-confirm')) {
        e.preventDefault();
        const msg = form.getAttribute('data-confirm');
        const title = form.getAttribute('data-confirm-title') || 'Confirm action';
        const type = form.getAttribute('data-confirm-type') || 'danger';
        const okText = form.getAttribute('data-confirm-ok') || 'Confirm';

        const confirmed = await window.AppDialog.confirm({
            title,
            message: msg,
            type,
            confirmText: okText,
        });

        if (confirmed) {
            form.removeAttribute('data-confirm');
            form.submit();
        }
    }
});

// Smart Chunked Media Uploader (handles small and 40MB-250MB+ video uploads cleanly)
window.uploadMediaFiles = async (files, extraFields = {}, onProgress = null) => {
    const fileList = Array.from(files || []);
    if (fileList.length === 0) return [];

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const CHUNK_THRESHOLD = 8 * 1024 * 1024; // Switch cleanly to chunking above 8 MB
    const CHUNK_SIZE = 4 * 1024 * 1024; // 4 MB parts safely stay under PHP 40M limit
    const totalBatchBytes = Math.max(1, fileList.reduce((acc, f) => acc + (f.size || 0), 0));
    let completedBatchBytes = 0;

    const report = (currentLoaded) => {
        if (typeof onProgress === 'function') {
            const pct = Math.min(99, Math.round(((completedBatchBytes + currentLoaded) / totalBatchBytes) * 100));
            onProgress(pct);
        }
    };

    const postXhr = (url, formData, progressCb) => new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        if (csrf) xhr.setRequestHeader('X-CSRF-TOKEN', csrf);

        xhr.upload.onprogress = (ev) => {
            if (ev.lengthComputable && typeof progressCb === 'function') {
                progressCb(ev.loaded);
            }
        };

        xhr.onload = () => {
            try {
                const payload = JSON.parse(xhr.responseText || '{}');
                if (xhr.status >= 200 && xhr.status < 300 && payload.success) {
                    resolve(payload);
                } else {
                    const firstErr = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                    reject(new Error(firstErr || payload.message || `Upload failed (${xhr.status}).`));
                }
            } catch (e) {
                reject(new Error(xhr.status === 413 ? 'File chunk exceeded server size limit.' : `Upload error (${xhr.status}).`));
            }
        };

        xhr.onerror = () => reject(new Error('Network interruption during upload. Please try again.'));
        xhr.send(formData);
    });

    const uploadedAssets = [];

    for (const file of fileList) {
        if (file.size <= CHUNK_THRESHOLD) {
            const fd = new FormData();
            fd.append('files[]', file);
            Object.entries(extraFields).forEach(([k, v]) => {
                if (v !== null && v !== undefined && v !== '') fd.append(k, String(v));
            });

            const res = await postXhr('/media/upload', fd, (loaded) => report(Math.min(loaded, file.size)));
            if (Array.isArray(res.assets)) {
                uploadedAssets.push(...res.assets);
            }
            completedBatchBytes += file.size;
            report(0);
        } else {
            const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
            const uploadId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                ? window.crypto.randomUUID().replace(/-/g, '')
                : `${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;

            let finalAsset = null;
            for (let idx = 0; idx < totalChunks; idx++) {
                const start = idx * CHUNK_SIZE;
                const end = Math.min(file.size, start + CHUNK_SIZE);
                const slice = file.slice(start, end);

                const fd = new FormData();
                fd.append('upload_id', uploadId);
                fd.append('chunk_index', String(idx));
                fd.append('total_chunks', String(totalChunks));
                fd.append('original_name', file.name);
                fd.append('mime_type', file.type || '');
                fd.append('total_size', String(file.size));
                fd.append('chunk', slice, file.name);
                Object.entries(extraFields).forEach(([k, v]) => {
                    if (v !== null && v !== undefined && v !== '') fd.append(k, String(v));
                });

                const res = await postXhr('/media/upload-chunk', fd, (chunkLoaded) => {
                    report(start + Math.min(chunkLoaded, slice.size));
                });
                if (res.completed && res.asset) {
                    finalAsset = res.asset;
                }
            }

            if (finalAsset) {
                uploadedAssets.push(finalAsset);
            }
            completedBatchBytes += file.size;
            report(0);
        }
    }

    if (typeof onProgress === 'function') {
        onProgress(100);
    }

    return uploadedAssets;
};

// Transparently chunk large files (> 8 MB) inside standard multipart forms before form submit
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form || form.tagName !== 'FORM' || form.hasAttribute('data-confirm') || form._chunkBypass) {
        return;
    }

    const enctype = (form.getAttribute('enctype') || '').toLowerCase();
    if (enctype !== 'multipart/form-data') {
        return;
    }

    const fileInputs = Array.from(form.elements || []).filter((el) => el.type === 'file' && el.files && el.files.length > 0);
    if (fileInputs.length === 0) return;

    const totalSelectedBytes = fileInputs.reduce((sum, inp) => sum + Array.from(inp.files).reduce((s, f) => s + f.size, 0), 0);
    const hasLargeFile = fileInputs.some((inp) => Array.from(inp.files).some((f) => f.size > 8 * 1024 * 1024));
    if (!hasLargeFile && totalSelectedBytes <= 20 * 1024 * 1024) {
        return;
    }

    e.preventDefault();
    e.stopImmediatePropagation();

    const submitter = e.submitter || form.querySelector('button[type="submit"]') || (form.id ? document.querySelector(`button[type="submit"][form="${form.id}"]`) : null);
    const origHtml = submitter ? submitter.innerHTML : '';
    if (submitter) {
        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
    }

    try {
        const heavyInputs = fileInputs.filter((inp) => Array.from(inp.files).some((f) => f.size > 8 * 1024 * 1024) || totalSelectedBytes > 20 * 1024 * 1024);
        const categoryVal = form.querySelector('[name="category_label"]')?.value || '';
        const isReel = /reel/i.test(categoryVal);

        for (const input of heavyInputs) {
            const files = Array.from(input.files);
            const isVideoInput = input.name.includes('video') || files.some((f) => (f.type || '').startsWith('video/'));
            const extra = isVideoInput ? { asset_kind: isReel ? 'reel' : 'video' } : {};

            const assets = await window.uploadMediaFiles(files, extra, (pct) => {
                if (submitter) submitter.textContent = `Uploading media ${pct}%...`;
            });

            if (assets.length > 0) {
                const firstAsset = assets[0];
                const urlTargetName = input.getAttribute('data-chunk-url-target');
                const idTargetName = input.getAttribute('data-chunk-id-target');

                const setFieldOverride = (fieldName, value) => {
                    const existing = form.querySelectorAll(`[name="${fieldName}"]`);
                    existing.forEach((el) => {
                        if (el.tagName === 'SELECT') el.disabled = true;
                        else if (el.tagName === 'INPUT') el.value = value;
                    });
                    if (!form.querySelector(`input[name="${fieldName}"]`)) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = fieldName;
                        hidden.value = value;
                        form.appendChild(hidden);
                    }
                };

                if (urlTargetName) {
                    setFieldOverride(urlTargetName, firstAsset.url);
                } else if (idTargetName) {
                    setFieldOverride(idTargetName, String(firstAsset.id));
                } else if (input.name === 'direct_files[]') {
                    assets.forEach((a) => {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = 'media_ids[]';
                        hidden.value = String(a.id);
                        form.appendChild(hidden);
                    });
                } else if (input.name === 'video_file') {
                    setFieldOverride('media_asset_id', String(firstAsset.id));
                } else if (input.name === 'thumbnail_file') {
                    setFieldOverride('thumbnail_asset_id', String(firstAsset.id));
                } else if (input.name === 'cover_file') {
                    setFieldOverride('media_asset_id', String(firstAsset.id));
                }
            }

            input.value = '';
        }

        if (submitter) submitter.textContent = 'Saving...';
        form._chunkBypass = true;
        HTMLFormElement.prototype.submit.call(form);
    } catch (err) {
        window.AppToast?.error(err.message || 'Media upload failed.');
        if (submitter) {
            submitter.disabled = false;
            submitter.removeAttribute('aria-busy');
            submitter.innerHTML = origHtml;
        }
    }
});

// Prevent duplicate submissions on forms marked data-single-submit
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form && !form.hasAttribute('data-confirm') && form.hasAttribute('data-single-submit')) {
        const submitter = e.submitter || form.querySelector('button[type="submit"]');
        if (submitter && !submitter.disabled) {
            submitter.disabled = true;
            submitter.setAttribute('aria-busy', 'true');
            const minWidth = submitter.offsetWidth;
            if (minWidth > 0) submitter.style.minWidth = `${minWidth}px`;
        }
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
    window.initLucide();
    window.initScrollMotion();
});
