import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Silence Alpine.js v3 internal rejection when an x-transition is interrupted by rapid state toggles.
window.addEventListener('unhandledrejection', (event) => {
    if (event.reason && event.reason.isFromCancelledTransition === true) {
        event.preventDefault();
    }
});

window.loadApexCharts = async () => {
    if (window.ApexCharts) return window.ApexCharts;
    const mod = await import('apexcharts');
    window.ApexCharts = mod.default || mod;
    return window.ApexCharts;
};

// Icons are served via static SSR SVG sprite (#sh-ico-*), so initLucide is a zero-cost no-op.
window.initLucide = () => {};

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
window.uploadMediaFiles = async (files, extraFields = {}, onProgress = null, options = {}) => {
    const fileList = Array.from(files || []);
    if (fileList.length === 0) return [];

    const signal = options?.signal || null;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const CHUNK_THRESHOLD = 4 * 1024 * 1024; // Switch cleanly to chunking above 4 MB
    const CHUNK_SIZE = 2 * 1024 * 1024; // 2 MB parts stay responsive under XAMPP / PHP workers
    const totalBatchBytes = Math.max(1, fileList.reduce((acc, f) => acc + (f.size || 0), 0));
    let completedBatchBytes = 0;

    const report = (currentLoaded) => {
        if (typeof onProgress === 'function') {
            const pct = Math.min(99, Math.round(((completedBatchBytes + currentLoaded) / totalBatchBytes) * 100));
            onProgress(pct);
        }
    };

    const makeAbortError = () => {
        const err = new Error('Upload cancelled.');
        err.name = 'AbortError';
        err.aborted = true;
        return err;
    };

    const sendSingleXhr = (url, formData, progressCb) => new Promise((resolve, reject) => {
        if (signal?.aborted) {
            reject(makeAbortError());
            return;
        }
        const xhr = new XMLHttpRequest();
        const onAbort = () => {
            try { xhr.abort(); } catch {}
        };
        if (signal) signal.addEventListener('abort', onAbort, { once: true });
        const cleanup = () => {
            if (signal) signal.removeEventListener('abort', onAbort);
        };

        xhr.open('POST', url, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        if (csrf) xhr.setRequestHeader('X-CSRF-TOKEN', csrf);

        xhr.upload.onprogress = (ev) => {
            if (ev.lengthComputable && typeof progressCb === 'function') {
                progressCb(ev.loaded);
            }
        };

        xhr.onabort = () => {
            cleanup();
            reject(makeAbortError());
        };

        xhr.onload = () => {
            cleanup();
            if ([502, 503, 504].includes(xhr.status)) {
                const transient = new Error(`Temporary server busy (${xhr.status}).`);
                transient.transient = true;
                reject(transient);
                return;
            }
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

        xhr.onerror = () => {
            cleanup();
            const netErr = new Error('Network interruption during upload. Please try again.');
            netErr.transient = true;
            reject(netErr);
        };
        xhr.send(formData);
    });

    const postXhr = async (url, formData, progressCb) => {
        for (let attempt = 0; attempt < 3; attempt++) {
            if (signal?.aborted) throw makeAbortError();
            try {
                return await sendSingleXhr(url, formData, progressCb);
            } catch (err) {
                if (err?.aborted || !err?.transient || attempt === 2) {
                    throw err;
                }
                await new Promise((r) => setTimeout(r, 450 * (attempt + 1)));
            }
        }
    };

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

// Centralized Motion Preferences + GPU WAAPI Micro-Celebration Utility
// =========================================================================
window.MotionPrefs = {
    media: typeof window.matchMedia === 'function' ? window.matchMedia('(prefers-reduced-motion: reduce)') : null,
    override: null,

    prefersReduced() {
        if (this.override === true) return true;
        if (this.override === false) return false;
        return Boolean(this.media?.matches);
    },

    sync() {
        document.documentElement.dataset.motion = this.prefersReduced() ? 'reduced' : 'full';
    },

    setReduced(flag) {
        this.override = flag === null ? null : Boolean(flag);
        this.sync();
    },

    init() {
        this.sync();
        if (this.media && !this._bound) {
            this._bound = true;
            const onChange = () => this.sync();
            if (typeof this.media.addEventListener === 'function') {
                this.media.addEventListener('change', onChange);
            } else if (typeof this.media.addListener === 'function') {
                this.media.addListener(onChange);
            }
        }
    },
};

// Confetti particles disabled in hPanel UI; kept as inert no-op for caller safety
window.StudioCelebration = {
    pop() {},
};

// Studio Tactile Motion System (rAF-Batched Tab Glide, Toggle Squash, Hold, Morph)
// =========================================================================
window.StudioMotion = {
    prefersReduced() {
        return window.MotionPrefs ? window.MotionPrefs.prefersReduced() : false;
    },

    initAll() {
        window.MotionPrefs?.init();
        if (document.body?.classList?.contains('public-site')) return;
        this.initTabGliders();
        this.initToggleSquash();
        this.initHoldToConfirm();
        this.initMorphRestore();
        this.initAsyncSaveForms();
    },

    // Reusable Async JSON Save Handler (avoids full-page reloads on Settings forms)
    initAsyncSaveForms() {
        if (this._asyncSaveBound) return;
        this._asyncSaveBound = true;

        document.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!form || form.tagName !== 'FORM' || !form.hasAttribute('data-async-save')) return;
            e.preventDefault();
            e.stopImmediatePropagation();

            const submitter = e.submitter
                || form.querySelector('button[type="submit"]')
                || (form.id ? document.querySelector(`button[type="submit"][form="${form.id}"]`) : null);
            const origHtml = submitter ? submitter.innerHTML : '';
            const isMorph = submitter && submitter.classList.contains('ui-morph-btn');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            // Reset prior async field errors
            form.querySelectorAll('[data-async-err]').forEach((el) => el.remove());
            form.querySelectorAll('.form-input-error').forEach((el) => el.classList.remove('form-input-error'));

            if (submitter) {
                submitter.disabled = true;
                submitter.setAttribute('aria-busy', 'true');
                if (isMorph) {
                    submitter.setAttribute('data-morph-indeterminate', '1');
                    submitter.classList.remove('is-done', 'is-error');
                    submitter.classList.add('is-morphing');
                }
            }

            try {
                const res = await fetch(form.action, {
                    method: (form.getAttribute('method') || 'POST').toUpperCase(),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                    },
                    body: new FormData(form),
                });

                const payload = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const errors = payload.errors || {};
                    let firstMsg = payload.message || `Could not save settings (${res.status}).`;
                    Object.entries(errors).forEach(([field, msgs]) => {
                        const msg = Array.isArray(msgs) ? msgs[0] : String(msgs);
                        if (!firstMsg) firstMsg = msg;
                        const input = form.querySelector(`[name="${field}"]`);
                        if (input) {
                            input.classList.add('form-input-error');
                            const errP = document.createElement('p');
                            errP.setAttribute('data-async-err', '1');
                            errP.setAttribute('role', 'alert');
                            errP.className = 'text-[12px] text-[#D92D20] dark:text-rose-400 font-medium mt-1';
                            errP.textContent = msg;
                            input.closest('div')?.appendChild(errP);
                        }
                    });
                    if (isMorph) {
                        submitter.classList.remove('is-morphing');
                        submitter.classList.add('is-error');
                        setTimeout(() => submitter.classList.remove('is-error'), 1200);
                    }
                    window.AppToast?.error(firstMsg);
                    return;
                }

                window.AppToast?.success(payload.message || 'Saved cleanly.');
                form.dispatchEvent(new CustomEvent('async-saved', { detail: payload, bubbles: true }));

                if (isMorph) {
                    const textEl = submitter.querySelector('.ui-morph-text');
                    const origText = textEl ? textEl.textContent : '';
                    const doneText = (submitter.dataset.doneLabel || 'Saved').replace(/[✓✔]+/g, '').trim() || 'Saved';
                    const hasBuiltInCheck = Boolean(submitter.querySelector('.ui-morph-done-icon'));
                    const innerRow = submitter.querySelector('.relative.z-10') || submitter;
                    let tempCheck = null;
                    const hiddenIcons = [];

                    submitter.removeAttribute('data-morph-indeterminate');
                    submitter.style.setProperty('--morph-pct', '100%');
                    submitter.classList.remove('is-morphing');
                    submitter.classList.add('is-done');
                    if (textEl) textEl.textContent = doneText;

                    if (!hasBuiltInCheck) {
                        innerRow.querySelectorAll('svg').forEach((svg) => {
                            if (svg.style.display !== 'none') {
                                hiddenIcons.push(svg);
                                svg.style.display = 'none';
                            }
                        });
                        tempCheck = document.createElement('span');
                        tempCheck.className = 'inline-flex items-center justify-center shrink-0 cs-check-pop';
                        tempCheck.setAttribute('aria-hidden', 'true');
                        tempCheck.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><use href="#sh-ico-check"></use></svg>';
                        innerRow.prepend(tempCheck);
                    }

                    setTimeout(() => {
                        submitter.classList.remove('is-done');
                        submitter.style.removeProperty('--morph-pct');
                        if (textEl) textEl.textContent = origText;
                        if (tempCheck) tempCheck.remove();
                        hiddenIcons.forEach((svg) => { svg.style.display = ''; });
                    }, 1300);
                }
            } catch (err) {
                window.AppToast?.error(err.message || 'Network error while saving.');
                if (isMorph && submitter) {
                    submitter.classList.remove('is-morphing');
                }
            } finally {
                if (submitter) {
                    submitter.disabled = false;
                    submitter.removeAttribute('aria-busy');
                    if (!isMorph) submitter.innerHTML = origHtml;
                }
            }
        });
    },

    // 1. Segmented & Underline Tab Pill Glide + Squash & Stretch
    initTabGliders() {
        const candidates = document.querySelectorAll(
            '[data-tab-glide], [role="tablist"], .inline-flex.p-1, .flex.p-1'
        );

        try {
            sessionStorage.removeItem('sh_tab_glide_prev');
        } catch {}

        candidates.forEach((tray) => {
            if (tray.dataset.glideBound === '1') return;
            const styleMode = tray.getAttribute('data-tab-glide')
                || (tray.className.includes('border-b') ? 'underline' : 'segmented');
            const isSegmentCandidate = tray.hasAttribute('data-tab-glide')
                || tray.getAttribute('role') === 'tablist'
                || ((tray.className.includes('bg-[#F4F5FF]') || tray.className.includes('bg-[#F4F1FC]')) && tray.className.includes('rounded-'));
            if (!isSegmentCandidate) return;

            const items = Array.from(tray.children).filter(
                (el) => (el.tagName === 'BUTTON' || el.tagName === 'A') && !el.disabled
            );
            if (items.length < 2) return;
            if (tray.querySelector('input:not([type="hidden"]), select')) return;

            tray.dataset.glideBound = '1';
            if (getComputedStyle(tray).position === 'static') {
                tray.style.position = 'relative';
            }

            const glider = document.createElement('span');
            glider.setAttribute('aria-hidden', 'true');
            glider.className = styleMode === 'underline'
                ? 'studio-tab-underline-glider'
                : 'studio-tab-glider';
            glider.style.opacity = '0';
            tray.insertBefore(glider, tray.firstChild);

            let prevEl = null;
            let lastL = null;
            let lastT = null;
            let stretchTimer = null;
            let rafId = 0;

            const findActive = () => {
                const kids = Array.from(tray.children).filter((el) => el.tagName === 'BUTTON' || el.tagName === 'A');
                return kids.find((el) => {
                    if (el.getAttribute('aria-selected') === 'true') return true;
                    if (el.getAttribute('aria-current') === 'page') return true;
                    const cls = el.className || '';
                    if (typeof cls === 'string' && (
                        cls.includes('bg-white')
                        || cls.includes('bg-[#FFFFFF]')
                        || cls.includes('border-primary')
                        || cls.includes('border-[#4000F9]')
                        || (styleMode === 'underline' && (cls.includes('text-primary') || cls.includes('text-[#4000F9]')))
                    )) {
                        return true;
                    }
                    return false;
                }) || null;
            };

            const positionTo = (el, animate = true) => {
                if (!el) return;
                cancelAnimationFrame(rafId);
                rafId = requestAnimationFrame(() => {
                    // Batched DOM read phase (zero interleaved write/read thrashing)
                    const trayW = tray.offsetWidth;
                    const elW = el.offsetWidth;
                    if (trayW === 0 || elW === 0) return;

                    const isVert = tray.dataset.dir === 'v' || (tray.dataset.dir !== 'h' && getComputedStyle(tray).flexDirection === 'column');
                    const targetL = el.offsetLeft;
                    const targetT = el.offsetTop;
                    const targetW = elW;
                    const targetH = el.offsetHeight;

                    const curL = lastL ?? targetL;
                    const curT = lastT ?? targetT;
                    lastL = targetL;
                    lastT = targetT;

                    const reduced = this.prefersReduced();
                    const dist = isVert ? Math.abs(targetT - curT) : Math.abs(targetL - curL);
                    const stretchRatio = (!reduced && animate && prevEl && prevEl !== el)
                        ? Math.min(1.16, Math.max(1.05, 1 + dist / 520))
                        : 1;

                    // Batched DOM write phase (GPU transform/opacity)
                    tray.dataset.dir = isVert ? 'v' : 'h';
                    glider.style.transition = (!animate || reduced) ? 'none' : '';
                    glider.style.transform = styleMode === 'underline'
                        ? `translate3d(${targetL}px, 0, 0)`
                        : `translate3d(${targetL}px, ${targetT}px, 0)`;
                    glider.style.width = `${targetW}px`;
                    if (styleMode !== 'underline') {
                        glider.style.height = `${targetH}px`;
                    }
                    glider.style.opacity = '1';

                    if (!tray.classList.contains('has-tab-glider')) {
                        tray.classList.add('has-tab-glider');
                    }

                    if (!animate || reduced) {
                        requestAnimationFrame(() => {
                            glider.style.transition = '';
                        });
                        return;
                    }

                    if (stretchRatio > 1) {
                        glider.style.scale = isVert ? `0.97 ${stretchRatio.toFixed(3)}` : `${stretchRatio.toFixed(3)} 0.97`;
                        clearTimeout(stretchTimer);
                        stretchTimer = setTimeout(() => {
                            glider.style.scale = '1';
                        }, 115);
                    }
                });
            };

            const sync = (animate = true) => {
                const active = findActive();
                if (!active) return;
                const shouldAnimate = animate && prevEl !== null && prevEl !== active;
                positionTo(active, shouldAnimate);
                prevEl = active;
            };

            tray.addEventListener('click', (e) => {
                const link = e.target.closest('a[href]');
                if (link && tray.contains(link)) {
                    const active = findActive();
                    if (active && active !== link) {
                        prevEl = active;
                        positionTo(link, true);
                    }
                    return;
                }
                const btn = e.target.closest('button');
                if (btn && tray.contains(btn)) {
                    requestAnimationFrame(() => sync(true));
                }
            });

            let moPending = false;
            const mo = new MutationObserver(() => {
                if (moPending) return;
                moPending = true;
                requestAnimationFrame(() => {
                    moPending = false;
                    sync(true);
                });
            });
            mo.observe(tray, {
                attributes: true,
                attributeFilter: ['class', 'aria-selected', 'aria-current'],
                subtree: true,
            });

            if (typeof ResizeObserver === 'function') {
                const ro = new ResizeObserver(() => {
                    const active = findActive();
                    if (active) positionTo(active, false);
                });
                ro.observe(tray);
            }

            sync(false);
        });
    },

    // 2. Toggle Pill Squash/Stretch Physics (synchronized frame-0 with native translate transition)
    initToggleSquash() {
        if (this._toggleBound) return;
        this._toggleBound = true;

        document.addEventListener('change', (e) => {
            if (this.prefersReduced()) return;
            const input = e.target;
            if (!(input instanceof HTMLInputElement) || input.type !== 'checkbox') return;
            const wrap = input.parentElement;
            if (!wrap) return;
            const track = wrap.querySelector('.ui-toggle-track, [class*="peer-checked:after:translate-x-"]');
            if (!track) return;

            const nextState = input.checked ? 'on' : 'off';
            clearTimeout(track._swTimer);
            const trigger = () => {
                track.setAttribute('data-switch-anim', nextState);
                track._swTimer = setTimeout(() => {
                    track.removeAttribute('data-switch-anim');
                }, 260);
            };

            if (track.hasAttribute('data-switch-anim')) {
                track.removeAttribute('data-switch-anim');
                requestAnimationFrame(trigger);
            } else {
                trigger();
            }
        });
    },

    // 3. Hold-to-Confirm Gesture Controller
    initHoldToConfirm() {
        if (this._holdBound) return;
        this._holdBound = true;

        let activeState = null;

        const updateLabel = (btn, text) => {
            const span = btn.querySelector('.ui-hold-label');
            if (span && text !== undefined && text !== null) {
                span.textContent = text;
            }
        };

        const cancelHold = (aborted = false) => {
            if (!activeState) return;
            const { btn, rafId, idleText } = activeState;
            cancelAnimationFrame(rafId);
            activeState = null;

            btn.classList.remove('is-holding');
            btn.style.setProperty('--hold-pct', '0%');
            const timerSpan = btn.querySelector('.ui-hold-timer');
            if (timerSpan) timerSpan.textContent = '';

            if (aborted) {
                btn.classList.add('is-aborted');
                updateLabel(btn, btn.dataset.holdAbort || 'Hold longer');
                setTimeout(() => {
                    btn.classList.remove('is-aborted');
                    if (btn.dataset.holdCompleted !== '1') {
                        updateLabel(btn, idleText);
                    }
                }, 650);
            } else if (btn.dataset.holdCompleted !== '1') {
                updateLabel(btn, idleText);
            }
        };

        const completeHold = (btn, idleText) => {
            if (!activeState) return;
            const { rafId } = activeState;
            cancelAnimationFrame(rafId);
            activeState = null;

            btn.dataset.holdCompleted = '1';
            btn.classList.remove('is-holding');
            btn.classList.add('is-confirmed');
            btn.style.setProperty('--hold-pct', '100%');
            const rawDone = (btn.dataset.holdDone || 'Confirmed').replace(/&#10003;|&check;|[✓✔]+/gi, '').trim();
            updateLabel(btn, rawDone || 'Confirmed');
            const timerSpan = btn.querySelector('.ui-hold-timer');
            if (timerSpan) timerSpan.textContent = '';

            let tempHoldCheck = null;
            if (!btn.querySelector('.ui-hold-done-icon')) {
                const row = btn.querySelector('.relative.z-10') || btn;
                tempHoldCheck = document.createElement('span');
                tempHoldCheck.className = 'inline-flex items-center justify-center shrink-0 cs-check-pop';
                tempHoldCheck.setAttribute('aria-hidden', 'true');
                tempHoldCheck.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><use href="#sh-ico-check"></use></svg>';
                row.prepend(tempHoldCheck);
            }

            try { if (navigator.vibrate) navigator.vibrate(16); } catch {}

            const form = btn.closest('form');
            const autoSubmit = btn.hasAttribute('data-hold-submit');

            setTimeout(() => {
                btn.dispatchEvent(new CustomEvent('hold-confirmed', { bubbles: true }));
                if (autoSubmit && form) {
                    form.removeAttribute('data-confirm');
                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }
                setTimeout(() => {
                    btn.classList.remove('is-confirmed');
                    btn.style.setProperty('--hold-pct', '0%');
                    delete btn.dataset.holdCompleted;
                    if (tempHoldCheck) tempHoldCheck.remove();
                    updateLabel(btn, idleText);
                }, 950);
            }, 180);
        };

        const startHold = (btn) => {
            if (!btn || btn.disabled || btn.dataset.holdCompleted === '1' || activeState) return;
            const duration = Math.max(350, parseInt(btn.dataset.holdDuration || '900', 10));
            const labelSpan = btn.querySelector('.ui-hold-label');
            const idleText = btn.dataset.holdIdle || (labelSpan ? labelSpan.textContent.trim() : btn.textContent.trim());
            const activeText = btn.dataset.holdActive || 'Keep holding...';
            const startedAt = performance.now();

            btn.classList.remove('is-aborted', 'is-confirmed');
            btn.classList.add('is-holding');
            updateLabel(btn, activeText);

            const step = (now) => {
                if (!activeState || activeState.btn !== btn) return;
                const elapsed = now - startedAt;
                const pct = Math.min(1, elapsed / duration);
                btn.style.setProperty('--hold-pct', `${(pct * 100).toFixed(1)}%`);

                const timerSpan = btn.querySelector('.ui-hold-timer');
                if (timerSpan) {
                    const rem = Math.max(0, (duration - elapsed) / 1000);
                    timerSpan.textContent = `${rem.toFixed(1)}s`;
                }

                if (pct >= 1) {
                    completeHold(btn, idleText);
                } else {
                    activeState.rafId = requestAnimationFrame(step);
                }
            };

            activeState = { btn, idleText, rafId: 0 };
            activeState.rafId = requestAnimationFrame(step);
        };

        document.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 && e.pointerType === 'mouse') return;
            const btn = e.target.closest('[data-hold-confirm]');
            if (btn) startHold(btn);
        });

        ['pointerup', 'pointercancel'].forEach((evName) => {
            window.addEventListener(evName, () => cancelHold(true));
        });

        document.addEventListener('pointerleave', (e) => {
            if (activeState && e.target === activeState.btn) {
                cancelHold(true);
            }
        }, true);

        document.addEventListener('keydown', (e) => {
            if (e.repeat) return;
            if (e.key !== ' ' && e.key !== 'Enter') return;
            const btn = e.target.closest('[data-hold-confirm]');
            if (btn) {
                e.preventDefault();
                startHold(btn);
            }
        });

        document.addEventListener('keyup', (e) => {
            if ((e.key === ' ' || e.key === 'Enter') && activeState) {
                cancelHold(true);
            }
        });

        document.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-hold-confirm]');
            if (btn && btn.dataset.holdCompleted !== '1') {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);
    },

    // 4. Restore Button-to-Progress Morph on BFCache Back Navigation
    initMorphRestore() {
        window.addEventListener('pageshow', () => {
            document.querySelectorAll('.ui-morph-btn').forEach((btn) => {
                btn.classList.remove('is-morphing', 'is-done', 'is-error');
                btn.removeAttribute('data-morph-indeterminate');
                btn.style.removeProperty('--morph-pct');
            });
        });

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!form || e.defaultPrevented) return;
            const submitter = e.submitter || form.querySelector('button[type="submit"].ui-morph-btn');
            if (submitter && submitter.classList.contains('ui-morph-btn')) {
                submitter.setAttribute('data-morph-indeterminate', '1');
                submitter.classList.add('is-morphing');
            }
        });
    },
};

const SHELL_KEYS = {
    sidebar: 'socialhub_sidebar_collapsed',
    theme: 'socialhub_theme',
    sections: 'sh_nav_sections_v2',
    navScroll: 'sh_sidebar_nav_scroll',
    cookieSidebar: 'sh_sidebar',
    cookieTheme: 'sh_theme',
    cookieSections: 'sh_nav_sections',
};

const DEFAULT_NAV_SECTIONS = {
    workspace: true,
    publish: true,
    publishing: true,
    channels_team: true,
    editorial: true,
    network: true,
    platform: true,
    website: true,
    admin: true,
};

const readCookie = (name) => {
    try {
        const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const match = document.cookie.match(new RegExp('(?:^|;\\s*)' + escaped + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    } catch {
        return null;
    }
};

const writeCookie = (name, value) => {
    try {
        document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=31536000; SameSite=Lax`;
    } catch {}
};

const safeStorageGet = (key) => {
    try { return window.localStorage.getItem(key); } catch { return null; }
};

const safeStorageSet = (key, value) => {
    try { window.localStorage.setItem(key, value); } catch {}
};

const parseSectionsJson = (raw) => {
    if (!raw) return null;
    try {
        const parsed = JSON.parse(raw);
        return (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? parsed : null;
    } catch {
        return null;
    }
};

const registerShellComponents = () => {
    if (window.__fmShellRegistered) return;
    window.__fmShellRegistered = true;

    Alpine.data('appShell', (config = {}) => ({
        mobileNavOpen: false,
        sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        isDark: document.documentElement.classList.contains('dark'),
        topbarScrolled: (window.scrollY || document.documentElement.scrollTop || 0) > 6,
        searchOpen: false,
        helpOpen: false,
        searchQuery: '',
        searchResults: [],
        searchLoading: false,
        searchTimer: null,
        searchAbort: null,
        searchUrl: config.searchUrl || '/search',
        sectionsOpen: { ...DEFAULT_NAV_SECTIONS },
        _resizeTimer: null,
        _animTimer: null,
        _scrollRaf: 0,

        init() {
            window.SocialHubShell = this;
            this.hydrateState();
            this.updateScrolled();

            const onScroll = () => {
                if (this._scrollRaf) return;
                this._scrollRaf = requestAnimationFrame(() => {
                    this._scrollRaf = 0;
                    this.updateScrolled();
                });
            };
            window.addEventListener('scroll', onScroll, { passive: true });

            window.addEventListener('pageshow', () => {
                this.hydrateState();
                this.updateScrolled();
                this.restoreNavScroll();
            });

            window.addEventListener('storage', (e) => {
                if (e.key === SHELL_KEYS.sidebar || e.key === SHELL_KEYS.theme || e.key === SHELL_KEYS.sections) {
                    this.hydrateState();
                }
            });

            this.$nextTick(() => {
                this.restoreNavScroll();
            });
        },

        hydrateState() {
            // Theme: prefer localStorage, fall back to cookie, sync both
            const lsTheme = safeStorageGet(SHELL_KEYS.theme);
            const ckTheme = readCookie(SHELL_KEYS.cookieTheme);
            const resolvedTheme = (lsTheme === 'dark' || lsTheme === 'light')
                ? lsTheme
                : ((ckTheme === 'dark' || ckTheme === 'light') ? ckTheme : (document.documentElement.classList.contains('dark') ? 'dark' : 'light'));
            const dark = resolvedTheme === 'dark';
            this.isDark = dark;
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
            safeStorageSet(SHELL_KEYS.theme, resolvedTheme);
            writeCookie(SHELL_KEYS.cookieTheme, resolvedTheme);

            // Sidebar collapse state: prefer localStorage, fall back to cookie, sync both
            const lsCollapsed = safeStorageGet(SHELL_KEYS.sidebar);
            const ckCollapsed = readCookie(SHELL_KEYS.cookieSidebar);
            const resolvedCollapsed = (lsCollapsed === '1' || lsCollapsed === '0')
                ? lsCollapsed
                : ((ckCollapsed === '1' || ckCollapsed === '0') ? ckCollapsed : (document.documentElement.classList.contains('sidebar-collapsed') ? '1' : '0'));
            const collapsed = resolvedCollapsed === '1';
            this.sidebarCollapsed = collapsed;
            document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
            document.documentElement.setAttribute('data-sidebar', collapsed ? 'collapsed' : 'expanded');
            safeStorageSet(SHELL_KEYS.sidebar, resolvedCollapsed);
            writeCookie(SHELL_KEYS.cookieSidebar, resolvedCollapsed);

            // Accordion section states
            const lsSections = parseSectionsJson(safeStorageGet(SHELL_KEYS.sections));
            const ckSections = parseSectionsJson(readCookie(SHELL_KEYS.cookieSections));
            const merged = Object.assign({}, DEFAULT_NAV_SECTIONS, ckSections || {}, lsSections || {});
            this.sectionsOpen = merged;
            const serialized = JSON.stringify(merged);
            safeStorageSet(SHELL_KEYS.sections, serialized);
            writeCookie(SHELL_KEYS.cookieSections, serialized);
        },

        updateScrolled() {
            const y = window.scrollY || document.documentElement.scrollTop || 0;
            this.topbarScrolled = y > 6;
        },

        isTypingTarget(target) {
            if (!target) return false;
            const tag = target.tagName;
            return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || Boolean(target.isContentEditable);
        },

        toggleSidebar(event) {
            if (event && this.isTypingTarget(event.target)) return;
            const root = document.documentElement;
            const next = !this.sidebarCollapsed;

            // Pause expensive topbar backdrop-filter and unrelated transitions during sidebar glide
            root.classList.add('sidebar-animating');
            clearTimeout(this._animTimer);

            this.sidebarCollapsed = next;
            root.classList.toggle('sidebar-collapsed', next);
            root.setAttribute('data-sidebar', next ? 'collapsed' : 'expanded');
            const val = next ? '1' : '0';
            safeStorageSet(SHELL_KEYS.sidebar, val);
            writeCookie(SHELL_KEYS.cookieSidebar, val);

            window.dispatchEvent(new CustomEvent('sidebar-state-changed', {
                detail: { collapsed: next },
            }));

            this._animTimer = setTimeout(() => {
                root.classList.remove('sidebar-animating');
            }, 250);

            // Allow charts/tables to reflow smoothly once the width transition settles
            clearTimeout(this._resizeTimer);
            this._resizeTimer = setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 260);
        },

        toggleSection(key) {
            if (this.sidebarCollapsed || !key) return;
            const current = this.sectionsOpen[key] !== false;
            this.sectionsOpen[key] = !current;
            const serialized = JSON.stringify(this.sectionsOpen);
            safeStorageSet(SHELL_KEYS.sections, serialized);
            writeCookie(SHELL_KEYS.cookieSections, serialized);
        },

        persistNavScroll(el) {
            if (!el) return;
            try {
                sessionStorage.setItem(SHELL_KEYS.navScroll, String(Math.round(el.scrollTop)));
            } catch {}
        },

        restoreNavScroll() {
            const el = document.getElementById('app-sidebar-nav');
            if (!el) return;
            try {
                const saved = parseInt(sessionStorage.getItem(SHELL_KEYS.navScroll) || '', 10);
                if (!Number.isNaN(saved) && saved >= 0) {
                    el.scrollTop = saved;
                }
            } catch {}
        },

        toggleTheme(event) {
            const next = !this.isDark;
            const apply = () => {
                this.isDark = next;
                const mode = next ? 'dark' : 'light';
                document.documentElement.classList.toggle('dark', next);
                document.documentElement.setAttribute('data-theme', mode);
                safeStorageSet(SHELL_KEYS.theme, mode);
                writeCookie(SHELL_KEYS.cookieTheme, mode);
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: next } }));
            };

            const reduced = window.MotionPrefs
                ? window.MotionPrefs.prefersReduced()
                : window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduced || typeof document.startViewTransition !== 'function') {
                apply();
                return;
            }

            let x = window.innerWidth - 110;
            let y = 32;
            if (event && typeof event.clientX === 'number' && (event.clientX || event.clientY)) {
                x = event.clientX;
                y = event.clientY;
            } else if (event?.currentTarget) {
                const rect = event.currentTarget.getBoundingClientRect();
                x = rect.left + rect.width / 2;
                y = rect.top + rect.height / 2;
            }

            const endRadius = Math.hypot(
                Math.max(x, window.innerWidth - x),
                Math.max(y, window.innerHeight - y)
            );

            document.documentElement.classList.add('theme-transitioning');
            const transition = document.startViewTransition(() => apply());
            transition.ready.then(() => {
                document.documentElement.animate(
                    {
                        clipPath: [
                            `circle(0px at ${x}px ${y}px)`,
                            `circle(${endRadius}px at ${x}px ${y}px)`,
                        ],
                    },
                    {
                        duration: 290,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        pseudoElement: '::view-transition-new(root)',
                    }
                );
            }).catch(() => {});

            transition.updateCallbackDone?.catch?.(() => {});
            transition.finished.catch(() => {}).finally(() => {
                document.documentElement.classList.remove('theme-transitioning');
            });
        },

        openSearch() {
            // Route Ctrl+K / global triggers straight to the morphing topbar inline search
            window.dispatchEvent(new CustomEvent('sh-inline-search-open'));
        },

        closeSearch() {
            this.searchOpen = false;
            if (this.searchAbort) {
                try { this.searchAbort.abort(); } catch {}
                this.searchAbort = null;
            }
            clearTimeout(this.searchTimer);
            this.searchLoading = false;
        },

        runSearch(q) {
            clearTimeout(this.searchTimer);
            if (this.searchAbort) {
                try { this.searchAbort.abort(); } catch {}
                this.searchAbort = null;
            }

            const trimmed = (q || '').trim();
            if (trimmed.length < 1) {
                this.searchResults = [];
                this.searchLoading = false;
                return;
            }

            this.searchLoading = true;
            this.searchTimer = setTimeout(async () => {
                const controller = new AbortController();
                this.searchAbort = controller;
                try {
                    const res = await fetch(`${this.searchUrl}?q=${encodeURIComponent(trimmed)}`, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    const data = await res.json();
                    this.searchResults = Array.isArray(data.groups) ? data.groups : [];
                } catch (err) {
                    if (err?.name !== 'AbortError') {
                        this.searchResults = [];
                    }
                } finally {
                    if (this.searchAbort === controller) {
                        this.searchAbort = null;
                        this.searchLoading = false;
                    }
                }
            }, 150);
        },
    }));

    Alpine.data('sidebarRail', (flyoutMap = {}) => ({
        flyoutMap,
        railTip: null,
        railTipY: 0,
        activeFlyoutKey: null,
        activeFlyout: null,
        flyoutTop: 0,
        flyoutPinned: false,
        _closeTimer: null,
        _scrollTimer: null,

        init() {
            window.addEventListener('sidebar-state-changed', () => {
                this.closeAll();
            });
            window.addEventListener('resize', () => {
                if (this.activeFlyoutKey) this.closeFlyout();
                this.hideTip();
            });
        },

        isCollapsed() {
            return document.documentElement.classList.contains('sidebar-collapsed');
        },

        showTip(el, label) {
            if (!this.isCollapsed() || !label || !el || this.activeFlyoutKey) return;
            const rect = el.getBoundingClientRect();
            this.railTip = label;
            this.railTipY = Math.round(rect.top + rect.height / 2);
        },

        hideTip() {
            this.railTip = null;
        },

        computeFlyoutTop(el, itemCount) {
            const rect = el.getBoundingClientRect();
            const estimatedHeight = Math.min(420, 48 + (itemCount * 38) + 16);
            const maxTop = Math.max(12, window.innerHeight - estimatedHeight - 16);
            return Math.max(12, Math.min(Math.round(rect.top - 4), maxTop));
        },

        openFlyout(el, key, pin = false) {
            if (!this.isCollapsed() || !key || !el) return;
            const data = this.flyoutMap[key];
            if (!data || !Array.isArray(data.items) || data.items.length === 0) return;

            clearTimeout(this._closeTimer);
            this.hideTip();
            this.activeFlyoutKey = key;
            this.activeFlyout = data;
            this.flyoutPinned = Boolean(pin);
            this.flyoutTop = this.computeFlyoutTop(el, data.items.length);
        },

        toggleFlyout(el, key) {
            if (!this.isCollapsed()) return;
            if (this.activeFlyoutKey === key && this.flyoutPinned) {
                this.closeFlyout();
            } else {
                this.openFlyout(el, key, true);
            }
        },

        scheduleCloseFlyout() {
            if (this.flyoutPinned) return;
            clearTimeout(this._closeTimer);
            this._closeTimer = setTimeout(() => {
                if (!this.flyoutPinned) {
                    this.closeFlyout();
                }
            }, 150);
        },

        cancelCloseFlyout() {
            clearTimeout(this._closeTimer);
        },

        closeFlyout() {
            clearTimeout(this._closeTimer);
            this.activeFlyoutKey = null;
            this.activeFlyout = null;
            this.flyoutPinned = false;
        },

        closeAll() {
            this.hideTip();
            this.closeFlyout();
        },
    }));

    Alpine.data('liveUserAvatar', () => ({
        src: '',
        init() {
            this.src = this.$el.dataset.src || '';
            window.addEventListener('user-avatar-updated', (e) => {
                this.src = e.detail?.avatar_url || '';
            });
        },
    }));

    Alpine.data('avatarUploader', (config = {}) => ({
        savedUrl: config.savedUrl || '',
        previewUrl: '',
        pendingFile: null,
        dragging: false,
        saving: false,
        removing: false,
        justSaved: false,
        error: '',
        status: '',
        uploadUrl: config.uploadUrl || '',
        deleteUrl: config.deleteUrl || '',
        maxBytes: 4 * 1024 * 1024,
        allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],

        displayUrl() {
            return this.previewUrl || this.savedUrl;
        },

        hasPending() {
            return this.pendingFile !== null;
        },

        handleDrop(event) {
            this.dragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (file) this.stageFile(file);
        },

        handleFileSelect(event) {
            const file = event.target?.files?.[0];
            if (file) this.stageFile(file);
        },

        stageFile(file) {
            this.error = '';
            this.status = '';
            this.justSaved = false;

            if (!this.allowedTypes.includes(file.type)) {
                this.error = 'Use JPG, PNG, or WebP images only.';
                this.clearInput();
                return;
            }
            if (file.size > this.maxBytes) {
                this.error = 'Image must be 4 MB or smaller.';
                this.clearInput();
                return;
            }

            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.pendingFile = file;
            this.previewUrl = URL.createObjectURL(file);
            // Save immediately so users never lose a chosen photo by skipping a second button click
            this.save();
        },

        clearInput() {
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        cancelPending() {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }
            this.previewUrl = '';
            this.pendingFile = null;
            this.error = '';
            this.clearInput();
        },

        async save() {
            if (!this.pendingFile || this.saving) return;
            this.saving = true;
            this.error = '';
            this.status = '';

            try {
                const formData = new FormData();
                formData.append('avatar', this.pendingFile);
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                const res = await fetch(this.uploadUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData,
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const firstErr = data?.errors?.avatar?.[0] || data?.message || 'Could not upload photo. Please try again.';
                    this.error = firstErr;
                    return;
                }

                if (this.previewUrl) {
                    URL.revokeObjectURL(this.previewUrl);
                }
                this.previewUrl = '';
                this.pendingFile = null;
                this.savedUrl = data.avatar_url || '';
                this.clearInput();
                this.justSaved = true;
                this.status = data.message || 'Profile photo saved.';
                window.dispatchEvent(new CustomEvent('user-avatar-updated', { detail: { avatar_url: this.savedUrl } }));
                setTimeout(() => { this.justSaved = false; }, 2200);
            } catch {
                this.error = 'Upload failed. Check your connection and try again.';
            } finally {
                this.saving = false;
            }
        },

        async remove() {
            if (!this.savedUrl || this.removing) return;
            if (!window.confirm('Remove your profile photo?')) return;

            this.removing = true;
            this.error = '';
            this.status = '';

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(this.deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    this.error = data?.message || 'Could not remove photo.';
                    return;
                }

                this.savedUrl = '';
                this.cancelPending();
                this.status = data.message || 'Profile photo removed.';
                window.dispatchEvent(new CustomEvent('user-avatar-updated', { detail: { avatar_url: '' } }));
            } catch {
                this.error = 'Request failed. Please try again.';
            } finally {
                this.removing = false;
            }
        },
    }));

    Alpine.data('brandColorPicker', (config = {}) => ({
        color: config.initialColor || '#673DE6',
        savedColor: config.initialColor || '#673DE6',
        defaultColor: config.defaultColor || '#673DE6',
        preview: null,

        init() {
            this.syncPreview();
            window.addEventListener('brand-theme-changed', () => this.syncPreview());
        },

        isValidHex(val) {
            return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(String(val || '').trim());
        },

        swatchColor() {
            return this.isValidHex(this.color) ? this.color : this.savedColor;
        },

        nativePickerColor() {
            const c = String(this.color || '').trim();
            return /^#[A-Fa-f0-9]{6}$/.test(c) ? c : this.savedColor;
        },

        upperHex() {
            return String(this.color || '').toUpperCase();
        },

        isPresetActive(hex) {
            return this.upperHex() === String(hex || '').toUpperCase();
        },

        syncPreview() {
            if (!window.BrandTheme?.palette) return;
            const p = window.BrandTheme.palette(this.swatchColor());
            this.preview = {
                ...p,
                lightBtnRatio: window.BrandTheme.contrastRatio(p.primary, p.on_primary).toFixed(1),
                lightInkRatio: window.BrandTheme.contrastRatio(p.ink, p.soft_hover).toFixed(1),
                darkBtnRatio: window.BrandTheme.contrastRatio(p.dark_primary, p.dark_on_primary).toFixed(1),
                darkInkRatio: window.BrandTheme.contrastRatio(p.dark_text, '#1A1B24').toFixed(1),
            };
        },

        applyLive(hex) {
            const raw = String(hex || '').trim();
            const norm = raw.startsWith('#') ? raw : '#' + raw;
            if (/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(norm)) {
                const full = norm.length === 4
                    ? '#' + norm[1] + norm[1] + norm[2] + norm[2] + norm[3] + norm[3]
                    : norm;
                this.color = full.toUpperCase();
                window.BrandTheme?.apply(this.color);
                this.syncPreview();
            } else {
                this.color = raw;
            }
        },

        pickPreset(hex) {
            this.color = String(hex || this.defaultColor).toUpperCase();
            window.BrandTheme?.apply(this.color);
            this.syncPreview();
        },

        resetDefault() {
            this.pickPreset(this.defaultColor);
        },

        handleSaved(detail) {
            if (detail?.brand_primary_color) {
                this.savedColor = detail.brand_primary_color;
                this.color = this.savedColor;
                window.BrandTheme?.apply(this.savedColor);
                this.syncPreview();
            }
        },
    }));

    Alpine.data('pageTransitionPicker', (config = {}) => ({
        enabled: Boolean(config.enabled),
        style: config.style || 'curtain',
        scope: config.scope || 'both',

        init() {
            this.syncRuntime();
        },

        toggleEnabled(val) {
            this.enabled = Boolean(val);
            this.syncRuntime();
        },

        selectStyle(key) {
            this.style = key;
            this.syncRuntime();
        },

        selectScope(key) {
            this.scope = key;
            this.syncRuntime();
        },

        preview(key, ev) {
            const target = key || this.style;
            this.style = target;
            this.syncRuntime();
            window.StudioTransition?.preview(target, ev);
        },

        syncRuntime() {
            window.StudioTransition?.setConfig({
                enabled: this.enabled,
                style: this.style,
                scope: this.scope,
            });
        },

        handleSaved(detail) {
            if (!detail) return;
            if (typeof detail.page_transitions_enabled === 'boolean') {
                this.enabled = detail.page_transitions_enabled;
            }
            if (detail.page_transition_style) {
                this.style = detail.page_transition_style;
            }
            if (detail.page_transition_scope) {
                this.scope = detail.page_transition_scope;
            }
            this.syncRuntime();
        },
    }));

    Alpine.data('adminFontPicker', (config = {}) => ({
        font: config.initialFont || 'inter',
        savedFont: config.initialFont || 'inter',
        defaultFont: config.defaultFont || 'inter',

        isActive(key) {
            return this.font === key;
        },

        selectFont(key) {
            this.font = window.BrandTheme?.normalizeFont ? window.BrandTheme.normalizeFont(key) : key;
            window.BrandTheme?.applyFont(this.font);
        },

        resetDefault() {
            this.selectFont(this.defaultFont);
        },

        activeSpec() {
            const fonts = window.BrandTheme?.FONTS || {};
            return fonts[this.font] || fonts.inter || { name: 'Inter', source: 'Local', sans: 'Inter, sans-serif', display: 'Inter, sans-serif', note: '' };
        },

        handleSaved(detail) {
            if (detail?.admin_font_family) {
                this.savedFont = detail.admin_font_family;
                this.font = this.savedFont;
                window.BrandTheme?.applyFont(this.savedFont);
            }
        },
    }));

    Alpine.data('editorialCalendar', (config = {}) => ({
        view: (() => {
            try {
                const saved = window.localStorage.getItem('sh_cal_view');
                if (['month', 'week', 'day', 'agenda'].includes(saved)) {
                    if (window.innerWidth < 768 && saved === 'month') return 'agenda';
                    return saved;
                }
            } catch {}
            return window.innerWidth < 768 ? 'agenda' : 'month';
        })(),
        queueOpen: (() => {
            try {
                const saved = window.localStorage.getItem('sh_cal_queue');
                if (saved === '1' || saved === '0') return saved === '1';
            } catch {}
            return window.innerWidth >= 1280 && Array.isArray(config.unscheduled) && config.unscheduled.length > 0;
        })(),
        monthKey: config.monthKey || '',
        monthLabel: config.monthLabel || '',
        prevMonthUrl: config.prevMonthUrl || '#',
        nextMonthUrl: config.nextMonthUrl || '#',
        todayUrl: config.todayUrl || '#',
        todayStr: config.todayStr || '',
        workspaceTz: config.workspaceTz || 'UTC',
        createBaseUrl: config.createBaseUrl || '/content/create',
        selectedDate: config.initialDate || config.todayStr || '',
        events: Array.isArray(config.events) ? config.events : [],
        unscheduled: Array.isArray(config.unscheduled) ? config.unscheduled : [],
        days: Array.isArray(config.days) ? config.days : [],
        searchQuery: '',
        platformFilter: config.initialPlatform || '',
        statusFilter: config.initialStatus || '',
        selectedEvent: null,
        selectedIsUnscheduled: false,
        newScheduleDate: '',
        rescheduling: false,
        draggingItem: null,
        draggingFromQueue: false,
        dragOverDate: null,
        undoData: null,
        _undoTimer: null,

        platformMeta: {
            instagram: { label: 'Instagram', color: '#C13584' },
            facebook: { label: 'Facebook', color: '#1877F2' },
            linkedin: { label: 'LinkedIn', color: '#0A66C2' },
            youtube: { label: 'YouTube', color: '#E62117' },
            tiktok: { label: 'TikTok', color: '#27272A' },
            twitter: { label: 'X', color: '#18181B' },
            threads: { label: 'Threads', color: '#3F3F46' },
            whatsapp: { label: 'WhatsApp', color: '#00865A' },
            pinterest: { label: 'Pinterest', color: '#BD081C' },
        },

        setView(next) {
            this.view = next;
            try { window.localStorage.setItem('sh_cal_view', next); } catch {}
        },

        toggleQueue() {
            this.queueOpen = !this.queueOpen;
            try { window.localStorage.setItem('sh_cal_queue', this.queueOpen ? '1' : '0'); } catch {}
        },

        handleKey(e) {
            const t = e.target;
            if (t && (['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName) || t.isContentEditable)) return;
            if (e.metaKey || e.ctrlKey || e.altKey) return;

            const k = (e.key || '').toLowerCase();
            if (k === 'escape' && this.selectedEvent) {
                this.selectedEvent = null;
            } else if (k === 'm' && window.innerWidth >= 768) {
                e.preventDefault();
                this.setView('month');
            } else if (k === 'w') {
                e.preventDefault();
                this.setView('week');
            } else if (k === 'd') {
                e.preventDefault();
                this.setView('day');
            } else if (k === 'a') {
                e.preventDefault();
                this.setView('agenda');
            } else if (k === 'q') {
                e.preventDefault();
                this.toggleQueue();
            } else if (k === 't') {
                e.preventDefault();
                this.jumpToday();
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                this.stepPeriod(-1);
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                this.stepPeriod(1);
            }
        },

        jumpToday() {
            if (this.days.some((d) => d.date === this.todayStr)) {
                this.selectedDate = this.todayStr;
                if (this.view === 'agenda') {
                    this.$nextTick(() => this.scrollAgendaTo(this.todayStr));
                }
            } else {
                window.location.href = this.todayUrl;
            }
        },

        addDays(dateStr, delta) {
            const [y, m, d] = dateStr.split('-').map(Number);
            const dt = new Date(Date.UTC(y, (m || 1) - 1, (d || 1) + delta));
            const yy = dt.getUTCFullYear();
            const mm = String(dt.getUTCMonth() + 1).padStart(2, '0');
            const dd = String(dt.getUTCDate()).padStart(2, '0');
            return `${yy}-${mm}-${dd}`;
        },

        stepPeriod(dir) {
            if (this.view === 'month' || this.view === 'agenda') {
                window.location.href = dir < 0 ? this.prevMonthUrl : this.nextMonthUrl;
                return;
            }
            const delta = this.view === 'week' ? dir * 7 : dir;
            const nextDate = this.addDays(this.selectedDate, delta);
            if (this.days.some((d) => d.date === nextDate)) {
                this.selectedDate = nextDate;
            } else {
                window.location.href = dir < 0 ? this.prevMonthUrl : this.nextMonthUrl;
            }
        },

        periodTitle() {
            if (this.view === 'day') {
                const found = this.days.find((d) => d.date === this.selectedDate);
                return found ? `${found.day_full}, ${found.month_short} ${found.day_num}` : this.selectedDate;
            }
            if (this.view === 'week') {
                const w = this.selectedWeekDays();
                if (w.length === 7) {
                    const a = w[0];
                    const b = w[6];
                    if (a.month_short === b.month_short) {
                        return `${a.month_short} ${a.day_num} – ${b.day_num}`;
                    }
                    return `${a.month_short} ${a.day_num} – ${b.month_short} ${b.day_num}`;
                }
            }
            return this.monthLabel;
        },

        toggleStatusFilter(st) {
            this.statusFilter = this.statusFilter === st ? '' : st;
        },

        clearFilters() {
            this.searchQuery = '';
            this.platformFilter = '';
            this.statusFilter = '';
        },

        hasActiveFilters() {
            return Boolean(this.searchQuery.trim() || this.platformFilter || this.statusFilter);
        },

        filteredEvents() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.events.filter((ev) => {
                if (this.statusFilter && ev.status !== this.statusFilter) return false;
                if (this.platformFilter) {
                    const plats = (ev.platforms || []).map((p) => String(p).toLowerCase());
                    if (!plats.includes(this.platformFilter)) return false;
                }
                if (q) {
                    const hay = `${ev.title || ''} ${ev.caption || ''} ${ev.author || ''} ${ev.campaign || ''} ${(ev.platforms || []).join(' ')}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });
        },

        filteredUnscheduled() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.unscheduled.filter((ev) => {
                if (this.platformFilter) {
                    const plats = (ev.platforms || []).map((p) => String(p).toLowerCase());
                    if (!plats.includes(this.platformFilter)) return false;
                }
                if (q) {
                    const hay = `${ev.title || ''} ${ev.caption || ''} ${ev.author || ''} ${ev.campaign || ''}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });
        },

        countByStatus(st) {
            return this.events.filter((e) => e.status === st).length;
        },

        eventsOn(dateStr) {
            return this.filteredEvents().filter((e) => e.date === dateStr);
        },

        agendaGroups() {
            const map = new Map();
            this.filteredEvents().forEach((ev) => {
                if (!map.has(ev.date)) {
                    const meta = this.days.find((d) => d.date === ev.date);
                    map.set(ev.date, {
                        date: ev.date,
                        label: meta ? `${meta.day_full}, ${meta.month_short} ${meta.day_num}` : ev.date_label,
                        is_today: Boolean(meta?.is_today || ev.date === this.todayStr),
                        items: [],
                    });
                }
                map.get(ev.date).items.push(ev);
            });
            return Array.from(map.values()).sort((a, b) => a.date.localeCompare(b.date));
        },

        scrollAgendaTo(dateStr) {
            this.selectedDate = dateStr;
            this.$nextTick(() => {
                const el = document.getElementById('cal-ag-' + dateStr);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        },

        dayBands(dateStr) {
            const list = this.eventsOn(dateStr);
            return [
                { key: 'morning', label: 'Morning', range: '00:00 – 11:59', items: list.filter((e) => (e.hour ?? 9) < 12) },
                { key: 'afternoon', label: 'Afternoon', range: '12:00 – 17:59', items: list.filter((e) => (e.hour ?? 12) >= 12 && (e.hour ?? 12) < 18) },
                { key: 'evening', label: 'Evening', range: '18:00 – 23:59', items: list.filter((e) => (e.hour ?? 18) >= 18) },
            ];
        },

        selectedWeekDays() {
            const idx = this.days.findIndex((d) => d.date === this.selectedDate);
            if (idx === -1) return this.days.slice(0, 7);
            const rowStart = Math.floor(idx / 7) * 7;
            return this.days.slice(rowStart, rowStart + 7);
        },

        openDay(dateStr) {
            this.selectedDate = dateStr;
            this.setView('day');
        },

        createUrlFor(dateStr) {
            return `${this.createBaseUrl}?date=${encodeURIComponent(dateStr)}`;
        },

        openEvent(ev, fromQueue = false) {
            this.selectedEvent = ev;
            this.selectedIsUnscheduled = Boolean(fromQueue);
            this.newScheduleDate = ev.datetime_local || `${this.selectedDate || this.todayStr}T10:00`;
        },

        applyQuickPreset(kind) {
            const pad = (n) => String(n).padStart(2, '0');
            const toLocal = (dt) => `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
            const now = new Date();

            if (kind === 'plus2h') {
                now.setHours(now.getHours() + 2, 0, 0, 0);
                this.newScheduleDate = toLocal(now);
            } else if (kind === 'tomorrow10') {
                now.setDate(now.getDate() + 1);
                now.setHours(10, 0, 0, 0);
                this.newScheduleDate = toLocal(now);
            } else if (kind === 'plus3d') {
                now.setDate(now.getDate() + 3);
                now.setHours(11, 0, 0, 0);
                this.newScheduleDate = toLocal(now);
            } else if (kind === 'plus1w') {
                now.setDate(now.getDate() + 7);
                now.setHours(10, 0, 0, 0);
                this.newScheduleDate = toLocal(now);
            }
        },

        copyCaption(text) {
            if (!text) return;
            navigator.clipboard?.writeText(text).then(() => {
                window.AppToast?.success('Caption copied to clipboard.');
            }).catch(() => {});
        },

        onDragStart(ev, fromQueue = false, domEvent = null) {
            if (!ev || !ev.can_reschedule) {
                if (domEvent) domEvent.preventDefault();
                return;
            }
            this.draggingItem = ev;
            this.draggingFromQueue = Boolean(fromQueue);
            if (domEvent?.dataTransfer) {
                domEvent.dataTransfer.effectAllowed = 'move';
                domEvent.dataTransfer.setData('text/plain', String(ev.id));
            }
        },

        onDragEnd() {
            this.draggingItem = null;
            this.draggingFromQueue = false;
            this.dragOverDate = null;
        },

        async onDropDate(targetDate, domEvent = null) {
            if (domEvent) domEvent.preventDefault();
            this.dragOverDate = null;
            const item = this.draggingItem;
            const fromQueue = this.draggingFromQueue;
            this.draggingItem = null;
            this.draggingFromQueue = false;

            if (!item || !item.can_reschedule) return;
            if (!fromQueue && item.date === targetDate) return;

            const timePart = item.time_24 || '10:00';
            const nextDateTime = `${targetDate}T${timePart}`;
            await this.commitReschedule(item, nextDateTime, fromQueue, true);
        },

        async submitDrawerReschedule() {
            if (!this.selectedEvent || !this.newScheduleDate || this.rescheduling) return;
            this.rescheduling = true;
            try {
                const ok = await this.commitReschedule(this.selectedEvent, this.newScheduleDate, this.selectedIsUnscheduled, false);
                if (ok) {
                    this.selectedEvent = null;
                    this.selectedIsUnscheduled = false;
                }
            } finally {
                this.rescheduling = false;
            }
        },

        async commitReschedule(item, targetDateTime, fromQueue = false, offerUndo = false) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const prevSnapshot = { ...item };

            try {
                const res = await fetch(item.reschedule_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                    },
                    body: JSON.stringify({ scheduled_at: targetDateTime }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || !payload.success || !payload.event) {
                    window.AppToast?.error(payload.message || 'Could not reschedule post.');
                    return false;
                }

                const updated = { ...item, ...payload.event };
                if (fromQueue) {
                    this.unscheduled = this.unscheduled.filter((u) => u.id !== item.id);
                    this.events.push(updated);
                } else {
                    this.events = this.events.map((e) => (e.id === item.id ? updated : e));
                }

                this.events.sort((a, b) => (a.datetime_local || '').localeCompare(b.datetime_local || ''));

                if (offerUndo && !fromQueue && prevSnapshot.datetime_local) {
                    clearTimeout(this._undoTimer);
                    this.undoData = {
                        item: updated,
                        prevDateTime: prevSnapshot.datetime_local,
                        label: `Moved to ${updated.date_label} · ${updated.time_label}`,
                    };
                    this._undoTimer = setTimeout(() => { this.undoData = null; }, 6500);
                } else {
                    window.AppToast?.success(payload.message || `Scheduled for ${updated.date_label} · ${updated.time_label}`);
                }

                return true;
            } catch {
                window.AppToast?.error('Network error while updating schedule.');
                return false;
            }
        },

        async undoLastMove() {
            if (!this.undoData) return;
            const { item, prevDateTime } = this.undoData;
            this.undoData = null;
            clearTimeout(this._undoTimer);
            await this.commitReschedule(item, prevDateTime, false, false);
        },

        statusDotClass(st) {
            if (st === 'published') return 'bg-[#00865A] dark:bg-emerald-400';
            if (st === 'scheduled') return 'bg-primary dark:bg-primary-dark-text';
            if (st === 'approved') return 'bg-[#D97706] dark:bg-amber-400';
            if (st === 'submitted') return 'bg-[#2563EB] dark:bg-sky-400';
            if (st === 'failed') return 'bg-[#D63151] dark:bg-rose-400';
            return 'bg-[#8E92A6]';
        },

        statusPillClass(st) {
            if (st === 'published') return 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-300 border-[#00865A]/20 dark:border-emerald-500/30';
            if (st === 'scheduled') return 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text border-primary-border dark:border-primary/35';
            if (st === 'approved') return 'bg-[#FEF5E7] dark:bg-amber-500/15 text-[#9A4707] dark:text-amber-300 border-[#B45309]/20 dark:border-amber-500/30';
            if (st === 'submitted') return 'bg-[#EEF4FF] dark:bg-sky-500/15 text-[#1D4ED8] dark:text-sky-300 border-[#2563EB]/20 dark:border-sky-500/30';
            if (st === 'failed') return 'bg-[#FDECEF] dark:bg-rose-500/15 text-[#C82848] dark:text-rose-300 border-[#D63151]/25 dark:border-rose-500/30';
            return 'bg-[#F4F5FA] dark:bg-[#161822] text-[#5D6078] dark:text-[#A1A1B5] border-[#E5E7F0] dark:border-[#242736]';
        },

        eventCardTone(st) {
            if (st === 'published') return 'bg-[#F2FBF7] dark:bg-emerald-950/35 border-[#CBEBDD] dark:border-emerald-500/25 hover:border-[#00865A]';
            if (st === 'scheduled') return 'bg-primary-soft/80 dark:bg-primary/16 border-primary-border/75 dark:border-primary/35 hover:border-primary';
            if (st === 'approved') return 'bg-[#FFF9EE] dark:bg-amber-950/30 border-[#F3DFBC] dark:border-amber-500/25 hover:border-[#D97706]';
            if (st === 'failed') return 'bg-[#FFF3F5] dark:bg-rose-950/35 border-[#F5CBD4] dark:border-rose-500/30 hover:border-[#D63151]';
            return 'bg-[#F8F9FD] dark:bg-[#141620] border-[#E5E7F0] dark:border-[#242736] hover:border-primary';
        },

        platformColor(slug) {
            const k = String(slug || '').toLowerCase();
            return this.platformMeta[k]?.color || '#686B84';
        },

        platformLabel(slug) {
            const k = String(slug || '').toLowerCase();
            return this.platformMeta[k]?.label || (k.charAt(0).toUpperCase() + k.slice(1));
        },

        typeIcon(type) {
            if (type === 'video_post') return 'video';
            if (type === 'carousel') return 'layers';
            if (type === 'story_status') return 'smartphone';
            return 'image';
        },

        typeLabel(type) {
            if (type === 'video_post') return 'Video / Reel';
            if (type === 'carousel') return 'Carousel';
            if (type === 'story_status') return 'Story / Status';
            return 'Image Post';
        },
    }));

    Alpine.data('notifCenter', (config = {}) => ({
        open: false,
        loaded: false,
        loading: false,
        markingAll: false,
        unreadCount: Number(config.initialUnread || 0),
        items: [],
        previewUrl: config.previewUrl || '/notifications?preview=1',
        markAllUrl: config.markAllUrl || '/notifications/mark-all-read',

        async toggle() {
            this.open = !this.open;
            if (this.open && !this.loaded) {
                await this.load();
            }
        },

        async load() {
            if (this.loading) return;
            this.loading = true;
            try {
                const res = await fetch(this.previewUrl, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error('Failed');
                const data = await res.json();
                this.items = Array.isArray(data.items) ? data.items : [];
                if (typeof data.unread_count === 'number') {
                    this.unreadCount = data.unread_count;
                }
                this.loaded = true;
            } catch {
                this.items = [];
            } finally {
                this.loading = false;
            }
        },

        async markAllRead() {
            if (this.markingAll || this.unreadCount === 0) return;
            this.markingAll = true;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(this.markAllUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                    },
                });
                if (res.ok) {
                    this.unreadCount = 0;
                    this.items = this.items.map((it) => ({ ...it, unread: false }));
                    window.AppToast?.success('All notifications marked as read.');
                }
            } catch {} finally {
                this.markingAll = false;
            }
        },
    }));

    Alpine.data('inlineSearch', (config = {}) => ({
        expanded: false,
        query: '',
        results: [],
        loading: false,
        searchUrl: config.searchUrl || '/search',
        phrases: Array.isArray(config.phrases) && config.phrases.length > 0
            ? config.phrases
            : [
                'Search posts and drafts...',
                'Find media assets...',
                'Jump to social accounts...',
                'Search team members...',
                'Search blog articles...',
            ],
        typedPlaceholder: '',
        _phraseIdx: 0,
        _charIdx: 0,
        _deleting: false,
        _typeTimer: null,
        _searchTimer: null,
        _abort: null,
        _closeDelay: null,

        init() {
            window.addEventListener('sh-inline-search-open', () => {
                this.open();
            });
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.expanded) {
                    this.close();
                }
            });
        },

        isReduced() {
            return window.MotionPrefs
                ? window.MotionPrefs.prefersReduced()
                : window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        },

        open() {
            clearTimeout(this._closeDelay);
            this.expanded = true;
            this.startTyping();
            this.$nextTick(() => {
                setTimeout(() => this.$refs.inlineSearchInput?.focus(), 60);
            });
        },

        close() {
            this.expanded = false;
            this.stopTyping();
            clearTimeout(this._searchTimer);
            if (this._abort) {
                try { this._abort.abort(); } catch {}
                this._abort = null;
            }
            this.loading = false;
            this.$refs.inlineSearchInput?.blur();
        },

        clearOrClose() {
            if (this.query.length > 0) {
                this.query = '';
                this.results = [];
                this.loading = false;
                clearTimeout(this._searchTimer);
                if (this._abort) {
                    try { this._abort.abort(); } catch {}
                    this._abort = null;
                }
                this.startTyping();
                this.$nextTick(() => this.$refs.inlineSearchInput?.focus());
            } else {
                this.close();
            }
        },

        startTyping() {
            this.stopTyping();
            if (!this.expanded || this.query.length > 0) return;

            if (this.isReduced()) {
                this.typedPlaceholder = 'Search posts, channels, team...';
                return;
            }

            const tick = () => {
                if (!this.expanded || this.query.length > 0) {
                    this.stopTyping();
                    return;
                }

                const phrase = this.phrases[this._phraseIdx % this.phrases.length];

                if (!this._deleting) {
                    this._charIdx = Math.min(phrase.length, this._charIdx + 1);
                    this.typedPlaceholder = phrase.slice(0, this._charIdx);

                    if (this._charIdx >= phrase.length) {
                        this._deleting = true;
                        this._typeTimer = setTimeout(tick, 1450);
                    } else {
                        this._typeTimer = setTimeout(tick, 48 + Math.round(Math.random() * 24));
                    }
                } else {
                    this._charIdx = Math.max(0, this._charIdx - 1);
                    this.typedPlaceholder = phrase.slice(0, this._charIdx);

                    if (this._charIdx <= 0) {
                        this._deleting = false;
                        this._phraseIdx = (this._phraseIdx + 1) % this.phrases.length;
                        this._typeTimer = setTimeout(tick, 240);
                    } else {
                        this._typeTimer = setTimeout(tick, 24);
                    }
                }
            };

            this._typeTimer = setTimeout(tick, 120);
        },

        stopTyping() {
            clearTimeout(this._typeTimer);
            this._typeTimer = null;
        },

        onInput(val) {
            this.query = val;
            if (val.length > 0) {
                this.stopTyping();
            } else {
                this.startTyping();
            }

            clearTimeout(this._searchTimer);
            if (this._abort) {
                try { this._abort.abort(); } catch {}
                this._abort = null;
            }

            const trimmed = (val || '').trim();
            if (trimmed.length < 1) {
                this.results = [];
                this.loading = false;
                return;
            }

            this.loading = true;
            this._searchTimer = setTimeout(async () => {
                const controller = new AbortController();
                this._abort = controller;
                try {
                    const res = await fetch(`${this.searchUrl}?q=${encodeURIComponent(trimmed)}`, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    const data = await res.json();
                    this.results = Array.isArray(data.groups) ? data.groups : [];
                } catch (err) {
                    if (err?.name !== 'AbortError') {
                        this.results = [];
                    }
                } finally {
                    if (this._abort === controller) {
                        this._abort = null;
                        this.loading = false;
                    }
                }
            }, 150);
        },
    }));

    Alpine.data('settingsNav', () => ({
        navMenuOpen: false,
        q: '',
        matches(text) {
            const term = (this.q || '').trim().toLowerCase();
            if (!term) return true;
            return String(text || '').toLowerCase().includes(term);
        },
    }));

    Alpine.data('appearancePrefs', () => ({
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        motion: localStorage.getItem('socialhub_motion') === 'reduced' ? 'reduced' : 'full',
        sidebar: localStorage.getItem('socialhub_sidebar_collapsed') === '1' ? 'collapsed' : 'expanded',
        init() {
            if (this.motion === 'reduced') {
                document.documentElement.setAttribute('data-motion', 'reduced');
            }
            window.addEventListener('theme-changed', (e) => {
                if (e.detail?.theme) this.theme = e.detail.theme;
            });
        },
        writeCookie(name, value) {
            document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=31536000; SameSite=Lax`;
        },
        setTheme(mode) {
            const next = mode === 'dark' ? 'dark' : 'light';
            this.theme = next;
            document.documentElement.classList.toggle('dark', next === 'dark');
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('socialhub_theme', next); } catch {}
            this.writeCookie('sh_theme', next);
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: next } }));
            window.AppToast?.success(`Switched to ${next === 'dark' ? 'Dark' : 'Light'} mode.`);
        },
        setMotion(mode) {
            const next = mode === 'reduced' ? 'reduced' : 'full';
            this.motion = next;
            if (next === 'reduced') {
                document.documentElement.setAttribute('data-motion', 'reduced');
            } else {
                document.documentElement.removeAttribute('data-motion');
            }
            try { localStorage.setItem('socialhub_motion', next); } catch {}
            window.AppToast?.success(next === 'reduced' ? 'Reduced motion enabled.' : 'Full motion enabled.');
        },
        setSidebar(mode) {
            const collapsed = mode === 'collapsed';
            this.sidebar = collapsed ? 'collapsed' : 'expanded';
            document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
            document.documentElement.setAttribute('data-sidebar', this.sidebar);
            try { localStorage.setItem('socialhub_sidebar_collapsed', collapsed ? '1' : '0'); } catch {}
            this.writeCookie('sh_sidebar', collapsed ? '1' : '0');
            window.AppToast?.success(`Sidebar set to ${this.sidebar} by default.`);
        },
    }));

    Alpine.data('passwordStrength', () => ({
        pw: '',
        confirmPw: '',
        get checks() {
            const v = this.pw || '';
            return {
                length: v.length >= 8,
                upper: /[A-Z]/.test(v),
                lower: /[a-z]/.test(v),
                number: /[0-9]/.test(v),
                symbol: /[^A-Za-z0-9]/.test(v),
            };
        },
        get score() {
            const c = this.checks;
            return [c.length, c.upper, c.lower, c.number, c.symbol].filter(Boolean).length;
        },
        get label() {
            if (!this.pw) return 'Enter password';
            if (this.score <= 2) return 'Weak';
            if (this.score === 3) return 'Fair';
            if (this.score === 4) return 'Good';
            return 'Strong';
        },
        get barClass() {
            if (this.score <= 2) return 'bg-[#D92D20]';
            if (this.score === 3) return 'bg-[#F59E0B]';
            if (this.score === 4) return 'bg-primary';
            return 'bg-[#00865A]';
        },
        get matches() {
            return Boolean(this.confirmPw) && this.pw === this.confirmPw;
        },
        reset() {
            this.pw = '';
            this.confirmPw = '';
        },
    }));

    Alpine.data('generalLivePreview', (cfg = {}) => ({
        timezone: cfg.timezone || 'Asia/Kolkata',
        dateFormat: cfg.dateFormat || 'd M Y',
        timeFormat: cfg.timeFormat || 'h:i A',
        bannerEnabled: Boolean(cfg.bannerEnabled),
        bannerMessage: cfg.bannerMessage || '',
        bannerTone: cfg.bannerTone || 'info',
        previewStamp() {
            const now = new Date();
            let parts = {};
            try {
                const fmt = new Intl.DateTimeFormat('en-GB', {
                    timeZone: this.timezone || 'UTC',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                });
                fmt.formatToParts(now).forEach((p) => { parts[p.type] = p.value; });
            } catch {
                return `${this.dateFormat} · ${this.timeFormat}`;
            }
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const mIdx = Math.max(0, Math.min(11, parseInt(parts.month || '1', 10) - 1));
            const mShort = months[mIdx];
            const dd = parts.day || '01';
            const mm = parts.month || '01';
            const yyyy = parts.year || '2026';
            const dateMap = {
                'M d, Y': `${mShort} ${dd}, ${yyyy}`,
                'd M Y': `${dd} ${mShort} ${yyyy}`,
                'Y-m-d': `${yyyy}-${mm}-${dd}`,
                'm/d/Y': `${mm}/${dd}/${yyyy}`,
                'd/m/Y': `${dd}/${mm}/${yyyy}`,
            };
            const hr24 = parseInt(parts.hour || '0', 10) % 24;
            const min = parts.minute || '00';
            const ampm = hr24 >= 12 ? 'PM' : 'AM';
            const hr12 = String(hr24 % 12 || 12).padStart(2, '0');
            const timeStr = this.timeFormat === 'H:i' ? `${String(hr24).padStart(2, '0')}:${min}` : `${hr12}:${min} ${ampm}`;
            return `${dateMap[this.dateFormat] || dateMap['d M Y']} · ${timeStr} (${this.timezone})`;
        },
        bannerClasses() {
            if (this.bannerTone === 'warning') return 'bg-[#FFFBEB] dark:bg-[#291E05] border-[#FDE68A] dark:border-[#4A360B] text-[#B45309] dark:text-[#FBBF24]';
            if (this.bannerTone === 'success') return 'bg-[#ECFDF5] dark:bg-[#06281D] border-[#A7F3D0] dark:border-[#0E4A35] text-[#00865A] dark:text-[#34D399]';
            return 'bg-primary-soft border-primary-border text-primary-ink dark:text-primary-dark-text';
        },
    }));

    Alpine.data('contentLibrarySettings', () => ({
        search: '',
        categoryModal: false,
        hashtagModal: false,
        captionModal: false,
        editingCategory: null,
        catColor: '#673DE6',
        catName: '',
        catDesc: '',
        editingHashtag: null,
        htName: '',
        htGroup: '',
        htTags: '',
        editingCaption: null,
        ctTitle: '',
        ctCategory: '',
        ctContent: '',
        copiedKey: '',
        matches(text) {
            const q = (this.search || '').trim().toLowerCase();
            if (!q) return true;
            return String(text || '').toLowerCase().includes(q);
        },
        copyText(text, key) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(() => {
                this.copiedKey = key;
                window.AppToast?.success('Copied to clipboard.');
                setTimeout(() => { if (this.copiedKey === key) this.copiedKey = ''; }, 1800);
            });
        },
        openNewCategory() {
            this.editingCategory = null;
            this.catName = '';
            this.catColor = window.BrandTheme?.primary() || '#673DE6';
            this.catDesc = '';
            this.categoryModal = true;
        },
        openEditCategory(item) {
            this.editingCategory = item;
            this.catName = item.name || '';
            this.catColor = item.color || '#673DE6';
            this.catDesc = item.description || '';
            this.categoryModal = true;
        },
        openNewHashtag() {
            this.editingHashtag = null;
            this.htName = '';
            this.htGroup = '';
            this.htTags = '';
            this.hashtagModal = true;
        },
        openEditHashtag(item) {
            this.editingHashtag = item;
            this.htName = item.name || '';
            this.htGroup = item.group_name || '';
            this.htTags = item.tags || '';
            this.hashtagModal = true;
        },
        openNewCaption() {
            this.editingCaption = null;
            this.ctTitle = '';
            this.ctCategory = '';
            this.ctContent = '';
            this.captionModal = true;
        },
        openEditCaption(item) {
            this.editingCaption = item;
            this.ctTitle = item.title || '';
            this.ctCategory = item.category || '';
            this.ctContent = item.content || '';
            this.captionModal = true;
        },
    }));

    Alpine.data('integrationsSettings', () => ({
        filter: 'all',
        q: '',
        openGuide: {},
        copiedSlug: '',
        visibleCard(ready, searchText) {
            if (this.filter === 'configured' && !ready) return false;
            if (this.filter === 'pending' && ready) return false;
            const term = (this.q || '').trim().toLowerCase();
            if (!term) return true;
            return String(searchText || '').toLowerCase().includes(term);
        },
        toggleGuide(slug) {
            this.openGuide = { ...this.openGuide, [slug]: !this.openGuide[slug] };
        },
        copyUri(uri, slug) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(uri).then(() => {
                this.copiedSlug = slug;
                window.AppToast?.success('Redirect URI copied.');
                setTimeout(() => { if (this.copiedSlug === slug) this.copiedSlug = ''; }, 1800);
            });
        },
    }));

    Alpine.data('copyTextBtn', (cfg = {}) => ({
        copied: false,
        copy(value) {
            const text = value ?? cfg.text ?? '';
            if (!navigator.clipboard || !text) return;
            navigator.clipboard.writeText(text).then(() => {
                this.copied = true;
                window.AppToast?.success(cfg.message || 'Copied to clipboard.');
                setTimeout(() => { this.copied = false; }, 1800);
            });
        },
    }));

    Alpine.data('permissionSetsStudio', (boot = {}) => ({
        users: Array.isArray(boot.users) ? boot.users : [],
        presets: boot.presets || {},
        allPermKeys: Array.isArray(boot.allPermKeys) ? boot.allPermKeys : [],
        allNavKeys: Array.isArray(boot.allNavKeys) ? boot.allNavKeys : [],
        selectedId: Number(boot.selectedUserId || 0),
        userSearch: '',
        roleFilter: 'all',
        activeTab: 'both',
        permSearch: '',
        draftPerms: {},
        draftNav: {},
        dirty: false,
        saving: false,
        saveState: 'idle',
        resetting: false,
        _saveTimer: null,

        init() {
            const initial = this.users.find((u) => u.id === this.selectedId) || this.users[0] || null;
            if (initial) {
                this.selectedId = initial.id;
                this.loadUserDraft(initial);
            }
        },

        get currentUser() {
            return this.users.find((u) => u.id === this.selectedId) || null;
        },

        get isLocked() {
            return Boolean(this.currentUser?.is_super_admin);
        },

        get filteredUsers() {
            const q = (this.userSearch || '').trim().toLowerCase();
            return this.users.filter((u) => {
                if (this.roleFilter === 'custom' && !u.has_overrides) return false;
                if (!['all', 'custom'].includes(this.roleFilter) && u.role !== this.roleFilter) return false;
                if (!q) return true;
                return `${u.name} ${u.email} ${u.role} ${u.role_title || ''}`.toLowerCase().includes(q);
            });
        },

        get enabledPermCount() {
            return Object.values(this.draftPerms).filter(Boolean).length;
        },

        get enabledNavCount() {
            return Object.values(this.draftNav).filter(Boolean).length;
        },

        userPermCount(u) {
            return Object.values(u.permissions || {}).filter(Boolean).length;
        },

        userNavCount(u) {
            return Object.values(u.nav || {}).filter(Boolean).length;
        },

        loadUserDraft(user) {
            this.draftPerms = { ...(user.permissions || {}) };
            this.draftNav = { ...(user.nav || {}) };
            this.dirty = false;
            this.saveState = 'idle';
        },

        selectUser(user) {
            if (!user) return;
            this.selectedId = user.id;
            this.loadUserDraft(user);
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('user', String(user.id));
                window.history.replaceState({}, '', url.toString());
            } catch {}
        },

        matchesSearch(text) {
            const q = (this.permSearch || '').trim().toLowerCase();
            if (!q) return true;
            return String(text || '').toLowerCase().includes(q);
        },

        setPerm(key, checked) {
            if (this.isLocked) return;
            this.draftPerms = { ...this.draftPerms, [key]: Boolean(checked) };
            this.dirty = true;
            this.saveState = 'idle';
        },

        setNav(key, checked) {
            if (this.isLocked) return;
            this.draftNav = { ...this.draftNav, [key]: Boolean(checked) };
            this.dirty = true;
            this.saveState = 'idle';
        },

        setGroupPerms(keys, val) {
            if (this.isLocked) return;
            const next = { ...this.draftPerms };
            (keys || []).forEach((k) => { next[k] = Boolean(val); });
            this.draftPerms = next;
            this.dirty = true;
            this.saveState = 'idle';
        },

        setGroupNav(keys, val) {
            if (this.isLocked) return;
            const next = { ...this.draftNav };
            (keys || []).forEach((k) => { next[k] = Boolean(val); });
            this.draftNav = next;
            this.dirty = true;
            this.saveState = 'idle';
        },

        applyPreset(presetName) {
            if (this.isLocked) return;
            const preset = this.presets[presetName];
            if (!preset) return;
            const nextPerms = {};
            this.allPermKeys.forEach((k) => { nextPerms[k] = preset.permissions.includes(k); });
            const nextNav = {};
            this.allNavKeys.forEach((k) => { nextNav[k] = preset.nav.includes(k); });
            this.draftPerms = nextPerms;
            this.draftNav = nextNav;
            this.dirty = true;
            this.saveState = 'idle';
            window.AppToast?.info(`Applied ${presetName} preset. Click Save to apply.`);
        },

        discard() {
            if (this.currentUser) {
                this.loadUserDraft(this.currentUser);
            }
        },

        async save() {
            const u = this.currentUser;
            if (!u || this.isLocked || this.saving) return;
            this.saving = true;
            this.saveState = 'saving';
            clearTimeout(this._saveTimer);
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const res = await fetch(u.update_url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        permissions: this.draftPerms,
                        nav: this.draftNav,
                    }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    this.saveState = 'error';
                    window.AppToast?.error(payload.message || 'Unable to save permission set.');
                    return;
                }
                u.has_overrides = true;
                u.permissions = payload.permissions || { ...this.draftPerms };
                u.nav = payload.nav || { ...this.draftNav };
                this.loadUserDraft(u);
                this.saveState = 'done';
                window.AppToast?.success(payload.message || 'Permission set saved.');
                this._saveTimer = setTimeout(() => { this.saveState = 'idle'; }, 1600);
            } catch {
                this.saveState = 'error';
                window.AppToast?.error('Network error while saving permission set.');
            } finally {
                this.saving = false;
            }
        },

        async resetToRole() {
            const u = this.currentUser;
            if (!u || this.isLocked || this.resetting) return;
            this.resetting = true;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const res = await fetch(u.reset_url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    window.AppToast?.error(payload.message || 'Unable to reset permissions.');
                    return;
                }
                u.has_overrides = false;
                u.permissions = payload.permissions || u.permissions;
                u.nav = payload.nav || u.nav;
                this.loadUserDraft(u);
                window.AppToast?.success(payload.message || 'Reset to default role permissions.');
            } catch {
                window.AppToast?.error('Network error while resetting permissions.');
            } finally {
                this.resetting = false;
            }
        },
    }));
};

const startStudioApp = () => {
    window.BrandTheme = {
        DEFAULT_HEX: '#673DE6',
        DEFAULT_FONT: 'inter',
        FONTS: {
            inter: {
                key: 'inter',
                name: 'Inter',
                source: 'Local',
                sans: 'Inter, "Plus Jakarta Sans", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                display: '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, sans-serif',
                href: null,
            },
            'plus-jakarta': {
                key: 'plus-jakarta',
                name: 'Plus Jakarta Sans',
                source: 'Local',
                sans: '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                display: '"Plus Jakarta Sans", Inter, ui-sans-serif, system-ui, sans-serif',
                href: null,
            },
            'dm-sans': {
                key: 'dm-sans',
                name: 'DM Sans',
                source: 'Web',
                sans: '"DM Sans", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                display: '"DM Sans", "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif',
                href: 'https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..600&display=swap',
            },
            manrope: {
                key: 'manrope',
                name: 'Manrope',
                source: 'Web',
                sans: '"Manrope", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                display: '"Manrope", "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif',
                href: 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap',
            },
            'ibm-plex': {
                key: 'ibm-plex',
                name: 'IBM Plex Sans',
                source: 'Web',
                sans: '"IBM Plex Sans", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                display: '"IBM Plex Sans", Inter, ui-sans-serif, system-ui, sans-serif',
                href: 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap',
            },
            onest: {
                key: 'onest',
                name: 'Onest',
                source: 'Web',
                sans: '"Onest", Inter, ui-sans-serif, system-ui, -apple-system, sans-serif',
                display: '"Onest", "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif',
                href: 'https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700&display=swap',
            },
            system: {
                key: 'system',
                name: 'System UI',
                source: 'Native',
                sans: 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                display: 'ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
                href: null,
            },
        },
        normalizeFont(key) {
            const k = String(key || '').trim().toLowerCase();
            return Object.prototype.hasOwnProperty.call(this.FONTS, k) ? k : this.DEFAULT_FONT;
        },
        currentFont() {
            const meta = document.querySelector('meta[name="admin-font"]');
            return this.normalizeFont(meta ? meta.getAttribute('content') : this.DEFAULT_FONT);
        },
        currentHex() {
            const meta = document.querySelector('meta[name="brand-primary"]');
            return this.normalize(meta ? meta.getAttribute('content') : this.DEFAULT_HEX);
        },
        normalize(hex) {
            const raw = String(hex || '').trim().replace(/^#/, '').toUpperCase();
            if (/^[A-F0-9]{6}$/.test(raw)) return '#' + raw;
            if (/^[A-F0-9]{3}$/.test(raw)) return '#' + raw[0] + raw[0] + raw[1] + raw[1] + raw[2] + raw[2];
            return this.DEFAULT_HEX;
        },
        hexToRgb(hex) {
            const clean = this.normalize(hex).slice(1);
            return [
                parseInt(clean.slice(0, 2), 16),
                parseInt(clean.slice(2, 4), 16),
                parseInt(clean.slice(4, 6), 16),
            ];
        },
        rgbToHex(r, g, b) {
            const clamp = (v) => Math.max(0, Math.min(255, Math.round(v)));
            return '#' + [clamp(r), clamp(g), clamp(b)].map((n) => n.toString(16).padStart(2, '0')).join('').toUpperCase();
        },
        mix(a, b, w) {
            const weight = Math.max(0, Math.min(1, w));
            const [r1, g1, b1] = this.hexToRgb(a);
            const [r2, g2, b2] = this.hexToRgb(b);
            return this.rgbToHex(r1 * weight + r2 * (1 - weight), g1 * weight + g2 * (1 - weight), b1 * weight + b2 * (1 - weight));
        },
        luminance(hex) {
            const [r, g, b] = this.hexToRgb(hex).map((c) => {
                const s = c / 255;
                return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        },
        contrastRatio(hexA, hexB) {
            const la = this.luminance(hexA);
            const lb = this.luminance(hexB);
            return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
        },
        ensureContrast(fg, bg, minRatio = 4.5, direction = 'auto') {
            const candidate = this.normalize(fg);
            if (this.contrastRatio(candidate, bg) >= minRatio) return candidate;
            const dir = direction === 'auto' ? (this.luminance(bg) > 0.25 ? 'darken' : 'lighten') : direction;
            const target = dir === 'lighten' ? '#FFFFFF' : '#000000';
            for (let i = 1; i <= 20; i++) {
                const mixed = this.mix(candidate, target, 1 - i * 0.05);
                if (this.contrastRatio(mixed, bg) >= minRatio) return mixed;
            }
            return target;
        },
        onColor(hex) {
            return this.contrastRatio(hex, '#0B0C10') > this.contrastRatio(hex, '#FFFFFF') ? '#0B0C10' : '#FFFFFF';
        },
        primary() {
            const val = getComputedStyle(document.documentElement).getPropertyValue('--color-primary').trim();
            return val || this.DEFAULT_HEX;
        },
        palette(hex) {
            const base = this.normalize(hex);
            const lum = this.luminance(base);

            let lightPrimary = base;
            let onPrimary = this.onColor(base);
            if (lum > 0.85) {
                lightPrimary = this.ensureContrast(base, '#FFFFFF', 2.4, 'darken');
                onPrimary = this.onColor(lightPrimary);
            }

            let hover, pressed, onPrimaryHover, onPrimaryPressed;
            if (onPrimary === '#FFFFFF') {
                if (lum < 0.015) {
                    hover = this.mix(lightPrimary, '#FFFFFF', 0.85);
                    pressed = this.mix(lightPrimary, '#FFFFFF', 0.74);
                } else {
                    hover = this.mix(lightPrimary, '#000000', 0.84);
                    pressed = this.mix(lightPrimary, '#000000', 0.72);
                }
                onPrimaryHover = '#FFFFFF';
                onPrimaryPressed = '#FFFFFF';
            } else {
                hover = this.mix(lightPrimary, '#000000', 0.89);
                pressed = this.mix(lightPrimary, '#000000', 0.79);
                onPrimaryHover = this.onColor(hover);
                onPrimaryPressed = this.onColor(pressed);
            }

            const soft = this.mix(lightPrimary, '#FFFFFF', 0.10);
            const softHover = this.mix(lightPrimary, '#FFFFFF', 0.17);
            const tint = this.mix(lightPrimary, '#FFFFFF', 0.055);
            const border = this.mix(lightPrimary, '#FFFFFF', 0.30);
            const ink = this.ensureContrast(this.mix(lightPrimary, '#000000', 0.88), softHover, 4.7, 'darken');
            const focusRing = this.ensureContrast(this.mix(lightPrimary, '#FFFFFF', 0.72), '#FFFFFF', 3.0, 'darken');

            let darkBase, darkHover, darkPressed, darkOnPrimary, darkOnPrimaryHover, darkOnPrimaryPressed;
            if (lum < 0.06) {
                darkBase = this.ensureContrast(this.mix(base, '#FFFFFF', 0.24), '#0D0E12', 9.0, 'lighten');
                darkOnPrimary = '#0B0C10';
                darkHover = this.mix(darkBase, '#FFFFFF', 0.82);
                darkPressed = this.mix(darkBase, '#000000', 0.84);
                darkOnPrimaryHover = this.onColor(darkHover);
                darkOnPrimaryPressed = this.onColor(darkPressed);
            } else {
                darkBase = this.ensureContrast(this.mix(base, '#FFFFFF', 0.86), '#0D0E12', 3.6, 'lighten');
                darkOnPrimary = this.onColor(darkBase);
                if (darkOnPrimary === '#FFFFFF') {
                    const liftedHover = this.mix(darkBase, '#FFFFFF', 0.88);
                    if (this.contrastRatio(liftedHover, '#FFFFFF') >= 4.5) {
                        darkHover = liftedHover;
                    } else {
                        const deepHover = this.mix(darkBase, '#000000', 0.86);
                        darkHover = this.contrastRatio(deepHover, '#0D0E12') >= 3.0 ? deepHover : liftedHover;
                    }
                    const deepPressed = this.mix(darkBase, '#000000', 0.78);
                    darkPressed = this.contrastRatio(deepPressed, '#0D0E12') >= 2.6 ? deepPressed : this.mix(darkHover, '#000000', 0.88);
                    darkPressed = this.ensureContrast(darkPressed, '#FFFFFF', 4.5, 'darken');
                } else {
                    darkHover = this.luminance(darkBase) > 0.92
                        ? this.mix(darkBase, '#000000', 0.90)
                        : this.mix(darkBase, '#FFFFFF', 0.84);
                    darkPressed = this.ensureContrast(this.mix(darkBase, '#000000', 0.86), '#0B0C10', 4.6, 'lighten');
                }
                darkOnPrimaryHover = this.onColor(darkHover);
                darkOnPrimaryPressed = this.onColor(darkPressed);
            }

            const darkTextSeed = lum < 0.06 ? this.mix(base, '#FFFFFF', 0.14) : this.mix(base, '#FFFFFF', 0.48);
            const darkText = this.ensureContrast(darkTextSeed, '#1A1B24', 5.2, 'lighten');
            const darkFocusRing = this.ensureContrast(darkText, '#0D0E12', 4.5, 'lighten');

            const [r, g, b] = this.hexToRgb(lightPrimary);
            const [dr, dg, db] = this.hexToRgb(darkBase);

            return {
                hex: base,
                rgb: `${r}, ${g}, ${b}`,
                primary: lightPrimary,
                hover,
                pressed,
                ink,
                soft,
                soft_hover: softHover,
                tint,
                border,
                focus_ring: focusRing,
                on_primary: onPrimary,
                on_primary_hover: onPrimaryHover,
                on_primary_pressed: onPrimaryPressed,
                dark_rgb: `${dr}, ${dg}, ${db}`,
                dark_primary: darkBase,
                dark_hover: darkHover,
                dark_pressed: darkPressed,
                dark_text: darkText,
                dark_soft: `rgba(${dr}, ${dg}, ${db}, 0.18)`,
                dark_soft_hover: `rgba(${dr}, ${dg}, ${db}, 0.28)`,
                dark_tint: `rgba(${dr}, ${dg}, ${db}, 0.11)`,
                dark_border: `rgba(${dr}, ${dg}, ${db}, 0.36)`,
                dark_focus_ring: darkFocusRing,
                dark_on_primary: darkOnPrimary,
                dark_on_primary_hover: darkOnPrimaryHover,
                dark_on_primary_pressed: darkOnPrimaryPressed,
            };
        },
        buildStyleCss(hex, fontKey) {
            const p = this.palette(hex);
            const font = this.FONTS[this.normalizeFont(fontKey ?? this.currentFont())];

            return `:root{--brand-hex:${p.hex};--brand-rgb:${p.rgb};--color-primary:${p.primary};--color-primary-hover:${p.hover};--color-primary-pressed:${p.pressed};--color-primary-ink:${p.ink};--color-primary-soft:${p.soft};--color-primary-soft-hover:${p.soft_hover};--color-primary-tint:${p.tint};--color-primary-border:${p.border};--color-focus-ring:${p.focus_ring};--color-primary-dark-text:${p.dark_text};--color-on-primary:${p.on_primary};--color-on-primary-hover:${p.on_primary_hover};--color-on-primary-pressed:${p.on_primary_pressed};--font-sans-stack:${font.sans};--font-display-stack:${font.display};}html.dark{--brand-rgb:${p.dark_rgb};--color-primary:${p.dark_primary};--color-primary-hover:${p.dark_hover};--color-primary-pressed:${p.dark_pressed};--color-primary-ink:${p.dark_text};--color-primary-soft:${p.dark_soft};--color-primary-soft-hover:${p.dark_soft_hover};--color-primary-tint:${p.dark_tint};--color-primary-border:${p.dark_border};--color-primary-dark-text:${p.dark_text};--color-focus-ring:${p.dark_focus_ring};--color-on-primary:${p.dark_on_primary};--color-on-primary-hover:${p.dark_on_primary_hover};--color-on-primary-pressed:${p.dark_on_primary_pressed};}`;
        },
        writeVars(hex, fontKey) {
            let styleEl = document.getElementById('brand-theme-vars');
            if (!styleEl) {
                styleEl = document.createElement('style');
                styleEl.id = 'brand-theme-vars';
                document.head.appendChild(styleEl);
            }
            styleEl.textContent = this.buildStyleCss(hex, fontKey);
        },
        apply(hex) {
            const normalized = this.normalize(hex);
            const meta = document.querySelector('meta[name="brand-primary"]');
            if (meta) meta.setAttribute('content', normalized);
            this.writeVars(normalized, this.currentFont());
            window.dispatchEvent(new CustomEvent('brand-theme-changed', { detail: { hex: normalized } }));
        },
        applyFont(key) {
            const normalized = this.normalizeFont(key);
            const spec = this.FONTS[normalized];
            const meta = document.querySelector('meta[name="admin-font"]');
            if (meta) meta.setAttribute('content', normalized);

            let linkEl = document.getElementById('admin-font-link');
            if (spec.href) {
                if (!linkEl) {
                    linkEl = document.createElement('link');
                    linkEl.id = 'admin-font-link';
                    linkEl.rel = 'stylesheet';
                    document.head.appendChild(linkEl);
                }
                if (linkEl.href !== spec.href) {
                    linkEl.href = spec.href;
                }
            } else if (linkEl) {
                linkEl.remove();
            }

            this.writeVars(this.currentHex(), normalized);
            window.dispatchEvent(new CustomEvent('admin-font-changed', { detail: { font: normalized, spec } }));
        },
    };

    registerShellComponents();
    if (!window.__fmAlpineStarted) {
        window.__fmAlpineStarted = true;
        Alpine.start();
    }
    if (!document.body.classList.contains('public-site')) {
        window.StudioMotion.initAll();
    }
    document.documentElement.classList.add('ui-ready');
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            document.documentElement.classList.remove('shell-booting');
        });
    });
};

if (document.readyState === 'loading' || document.readyState === 'interactive') {
    document.addEventListener('DOMContentLoaded', startStudioApp, { once: true });
} else {
    startStudioApp();
}
