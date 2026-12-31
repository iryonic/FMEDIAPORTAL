/**
 * Content Studio Client Engine:
 * - Client-side Format Compatibility Evaluator
 * - HTML5 Canvas Image Cropper / Aspect Ratio / Pan & Zoom Exporter
 * - Video Frame Capture -> Thumbnail Uploader
 * - Alpine contentComposer Component (with scoped localStorage draft autosave & recovery)
 */

export function evaluateAccountCompatibility(account, contentType, mediaList, variant, masterCaption, masterTitle, formatSpecs) {
    const specs = formatSpecs || {};
    const typeSpec = specs[contentType] || specs.image_post || { platforms: {} };
    const slug = account.platform_slug;
    const rule = (typeSpec.platforms && typeSpec.platforms[slug]) || {
        mode: 'unsupported',
        intended_format: 'unsupported',
        intended_label: 'Unsupported',
        reason: `${slug} does not support this format.`,
    };

    if (rule.mode === 'unsupported') {
        return {
            account_id: account.id,
            compatibility: 'unsupported',
            delivery_mode: 'blocked',
            intended_format: 'unsupported',
            intended_label: rule.intended_label || 'Unsupported',
            reason: rule.reason || 'Unsupported format for this platform.',
            suggested_type: rule.suggested_type || null,
            suggested_label: rule.suggested_label || null,
            errors: [rule.reason || 'Unsupported format'],
            warnings: [],
        };
    }

    const errors = [];
    const warnings = [];
    const count = mediaList.length;
    const images = mediaList.filter((m) => !m.is_video);
    const videos = mediaList.filter((m) => m.is_video);
    const minSlides = Number(rule.min_slides ?? 0);
    const maxSlides = Number(rule.max_slides ?? 10);

    if (count < minSlides) {
        errors.push(
            minSlides === 1
                ? `Requires at least 1 media file for ${account.platform_name} ${typeSpec.label}.`
                : `Requires at least ${minSlides} slides for ${account.platform_name} ${typeSpec.label}.`
        );
    }
    if (maxSlides > 0 && count > maxSlides) {
        errors.push(`Max ${maxSlides} media item(s) allowed on ${account.platform_name} (selected ${count}).`);
    }

    if (contentType === 'image_post' && videos.length > 0) {
        errors.push('Image Post accepts images only — switch to Video Post for videos.');
    }
    if (contentType === 'video_post') {
        if (images.length > 0 && videos.length === 0) {
            errors.push(`${account.platform_name} Video Post requires a video attachment.`);
        } else if (videos.length > 0 && count > 1) {
            errors.push('Video Post accepts 1 primary video file.');
        }
    }
    if (rule.images_only && videos.length > 0) {
        errors.push(`${account.platform_name} ${typeSpec.label} allows photos only (no mixed video).`);
    }

    if (Array.isArray(rule.accepted_extensions) && images.length > 0) {
        images.forEach((img) => {
            const ext = String(img.original_name || img.url || '').split('?')[0].split('.').pop().toLowerCase();
            if (ext && !rule.accepted_extensions.includes(ext)) {
                errors.push(`${account.platform_name} accepts ${rule.accepted_extensions.join('/').toUpperCase()} only (${img.original_name}).`);
            }
        });
    }

    if (rule.max_duration_seconds && videos.length > 0) {
        const limit = Number(rule.max_duration_seconds);
        videos.forEach((vid) => {
            const effectiveDur = vid.trim_end && vid.trim_end > (vid.trim_start || 0)
                ? (vid.trim_end - (vid.trim_start || 0))
                : Number(vid.duration_seconds || 0);
            if (effectiveDur > limit) {
                warnings.push(`${vid.original_name} exceeds ${limit}s recommended cap (${Math.round(effectiveDur)}s).`);
            }
        });
    }

    const cap = ((variant?.custom_caption || '').trim() || masterCaption || '').trim();
    const tags = (variant?.custom_hashtags || '').trim();
    const fullText = tags ? `${cap} ${tags}`.trim() : cap;
    if (rule.max_caption && fullText.length > Number(rule.max_caption)) {
        errors.push(`${account.platform_name} caption exceeds ${rule.max_caption} chars (${fullText.length} used).`);
    }
    if (contentType === 'story_status' && (slug === 'instagram' || slug === 'facebook') && cap.length > 0) {
        warnings.push(`${account.platform_name} Stories API ignores text overlays—keep text inside your visual graphic.`);
    }
    if (slug === 'youtube' && contentType === 'video_post') {
        const title = ((variant?.custom_title || '').trim() || masterTitle || '').trim();
        if (title.length > 100) {
            errors.push('YouTube video title exceeds 100 characters.');
        }
    }

    if (account.is_demo_placeholder && rule.mode === 'api') {
        warnings.push('Demo token connected — authorize live OAuth in Social Accounts for real API publish.');
    }

    const hasConnIssue = ['reauth_required', 'disconnected', 'error'].includes(account.connection_status);
    let compatibility = 'supported';
    if (rule.mode === 'manual') compatibility = 'manual_required';
    else if (hasConnIssue) compatibility = 'connection_issue';

    let intendedFormat = rule.intended_format || contentType;
    let intendedLabel = rule.intended_label || typeSpec.label;
    const postType = variant?.settings?.post_type || '';
    if (slug === 'youtube' && contentType === 'video_post' && (postType === 'shorts' || videos[0]?.is_reel)) {
        intendedFormat = 'youtube_shorts';
        intendedLabel = 'YouTube Shorts';
    } else if (slug === 'facebook' && contentType === 'video_post' && (postType === 'reels' || videos[0]?.is_reel)) {
        intendedFormat = 'facebook_reels';
        intendedLabel = 'Facebook Reels';
    }

    return {
        account_id: account.id,
        compatibility,
        delivery_mode: rule.mode === 'manual' ? 'manual' : 'api',
        intended_format: intendedFormat,
        intended_label: intendedLabel,
        reason: rule.note || '',
        suggested_type: null,
        suggested_label: null,
        errors,
        warnings,
    };
}

export function renderCroppedCanvasBlob(imgEl, { ratioKey = 'original', zoom = 1, panX = 0, panY = 0, rotateDeg = 0 }) {
    return new Promise((resolve, reject) => {
        if (!imgEl || !imgEl.naturalWidth || !imgEl.naturalHeight) {
            reject(new Error('Image not loaded yet for cropping.'));
            return;
        }

        const natW = imgEl.naturalWidth;
        const natH = imgEl.naturalHeight;
        const swapped = Math.abs(rotateDeg % 180) === 90;
        const srcW = swapped ? natH : natW;
        const srcH = swapped ? natW : natH;

        const ratioMap = {
            original: srcW / srcH,
            '1:1': 1,
            '4:5': 4 / 5,
            '16:9': 16 / 9,
            '9:16': 9 / 16,
        };
        const targetRatio = ratioMap[ratioKey] || (srcW / srcH);

        let outW = 1080;
        let outH = Math.round(outW / targetRatio);
        if (targetRatio > 1) {
            outW = 1280;
            outH = Math.round(outW / targetRatio);
        } else if (ratioKey === 'original') {
            outW = Math.min(1600, srcW);
            outH = Math.round(outW / targetRatio);
        }

        const canvas = document.createElement('canvas');
        canvas.width = outW;
        canvas.height = outH;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            reject(new Error('Canvas 2D context unavailable.'));
            return;
        }

        ctx.fillStyle = '#09090B';
        ctx.fillRect(0, 0, outW, outH);

        // Cover-scale image to fill target frame cleanly, then apply user zoom & pan
        const coverScale = Math.max(outW / srcW, outH / srcH) * Math.max(1, Number(zoom || 1));
        const maxShiftX = Math.max(0, (srcW * coverScale - outW) / 2);
        const maxShiftY = Math.max(0, (srcH * coverScale - outH) / 2);
        const dx = (Number(panX || 0) / 100) * maxShiftX;
        const dy = (Number(panY || 0) / 100) * maxShiftY;

        ctx.save();
        ctx.translate(outW / 2 + dx, outH / 2 + dy);
        ctx.rotate((rotateDeg * Math.PI) / 180);
        ctx.scale(coverScale, coverScale);
        ctx.drawImage(imgEl, -natW / 2, -natH / 2, natW, natH);
        ctx.restore();

        canvas.toBlob((blob) => {
            if (!blob) {
                reject(new Error('Unable to export cropped JPEG blob (cross-origin image restriction or canvas error).'));
                return;
            }
            resolve(blob);
        }, 'image/jpeg', 0.92);
    });
}

export async function captureVideoFrameBlob(videoEl) {
    return new Promise((resolve, reject) => {
        if (!videoEl || !videoEl.videoWidth || !videoEl.videoHeight) {
            reject(new Error('Load and play the video briefly before capturing a frame thumbnail.'));
            return;
        }
        const canvas = document.createElement('canvas');
        canvas.width = videoEl.videoWidth;
        canvas.height = videoEl.videoHeight;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            reject(new Error('Canvas context unavailable.'));
            return;
        }
        ctx.drawImage(videoEl, 0, 0, canvas.width, canvas.height);
        canvas.toBlob((blob) => {
            if (!blob) {
                reject(new Error('Unable to capture video frame (cross-origin media policy). Upload a custom thumbnail image instead.'));
                return;
            }
            resolve(blob);
        }, 'image/jpeg', 0.9);
    });
}

window.FmContentStudio = {
    evaluateAccountCompatibility,
    renderCroppedCanvasBlob,
    captureVideoFrameBlob,
};

export function createContentComposerState(config) {
    return {
        studioStep: Number(config.initialStep || 1),
        stepDir: 1,
        stepError: '',
        contentType: config.contentType || 'image_post',
        storyFocus: config.storyFocus || 'story',
        formatPulseKey: '',
        lastPoppedAccountId: null,
        channelSearch: '',
        allAccounts: config.accounts || [],
        formatSpecs: config.formatSpecs || {},
        ffmpegAvailable: Boolean(config.ffmpegAvailable),
        maxUploadSizeMb: Math.max(5, Number(config.maxUploadSizeMb || 100)),
        selectedAccountIds: (config.selectedAccountIds || []).map(Number),
        selectedPlatforms: [],
        activeAccountTabId: null,
        previewAccountId: null,
        slideIndex: 0,
        dragSlideIdx: null,
        dragOverSlideIdx: null,
        expandedSlideIds: {},
        freshAssetIds: {},
        uploadBurstActive: false,
        _burstTimer: null,

        editMode: 'unified',
        lockedAccounts: config.initialLockedAccounts || {},
        variants: config.initialVariants || {},
        accountEvaluations: {},

        masterTitle: config.masterTitle || '',
        masterCaption: config.masterCaption || '',
        masterHashtags: config.masterHashtags || '',

        selectedMedia: config.initialMedia || [],
        libraryAssets: config.libraryAssets || [],
        slideMeta: config.initialSlideMeta || {},
        thumbnailMediaId: config.thumbnailMediaId || null,
        thumbnailAsset: config.thumbnailAsset || null,
        videoTrim: config.videoTrim || { start: 0, end: 0 },
        videoDetectedDuration: 0,

        uploadAssetKind: 'auto',
        mediaUploading: false,
        thumbnailUploading: false,
        uploadProgress: 0,
        uploadMorphState: 'idle',
        uploadMorphTimer: null,
        uploadQueue: [],
        mediaDragging: false,
        windowDragActive: false,
        _dragDepth: 0,
        showSafeZone: false,
        pickerType: 'all',
        pickerSearch: '',
        libraryLoading: false,
        showMediaPicker: false,
        previewMediaItem: null,

        showCropModal: false,
        cropTarget: null,
        cropConfig: { ratioKey: 'original', zoom: 1, panX: 0, panY: 0, rotateDeg: 0 },
        cropDragState: null,
        cropSaving: false,

        showScheduleModal: false,
        scheduledDateTime: config.scheduledAt || '',
        showBlogPickerModal: false,
        showUtmModal: false,
        utm: { url: '', source: 'social', medium: 'fmmedia', campaign: '' },
        showTemplateModal: false,
        showHashtagModal: false,

        hasLocalBackup: false,
        localBackupTime: '',
        localSavedLabel: '',
        _backupTimer: null,

        dirty: false,
        submitting: false,
        _compatTimer: null,

        init() {
            this.ensureAllAccountVariants();
            this.selectedMedia.forEach((m) => this.ensureSlideMeta(m));
            this.refreshSelectedPlatforms();
            this.refreshCompatibility();

            if (this.selectedAccountIds.length > 0) {
                this.activeAccountTabId = this.selectedAccountIds[0];
                this.previewAccountId = this.selectedAccountIds[0];
            }

            if (!config.hasValidationErrors) {
                this.checkForLocalBackup();
            }

            window.addEventListener('beforeunload', (e) => {
                if (this.dirty && !this.submitting) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        },

        ensureAllAccountVariants() {
            if (!this.variants || typeof this.variants !== 'object') {
                this.variants = {};
            }
            (this.allAccounts || []).forEach((acc) => {
                const key = 'account_' + acc.id;
                if (!this.variants[key] || typeof this.variants[key] !== 'object') {
                    this.variants[key] = { custom_title: '', custom_caption: '', custom_hashtags: '', settings: {} };
                } else if (!this.variants[key].settings || typeof this.variants[key].settings !== 'object') {
                    this.variants[key].settings = {};
                }
            });
        },

        storageKey() {
            const uid = config.userId || 0;
            const cid = config.contentId ? String(config.contentId) : 'new';
            return `fm_content_studio_draft_${uid}_${cid}`;
        },

        checkForLocalBackup() {
            try {
                const raw = localStorage.getItem(this.storageKey());
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (!parsed || !parsed.savedAt) return;
                const differs = (parsed.masterTitle || '') !== (this.masterTitle || '')
                    || (parsed.masterCaption || '') !== (this.masterCaption || '')
                    || (parsed.masterHashtags || '') !== (this.masterHashtags || '')
                    || (parsed.contentType || 'image_post') !== (this.contentType || 'image_post')
                    || JSON.stringify((parsed.selectedMedia || []).map((m) => m.id)) !== JSON.stringify(this.selectedMedia.map((m) => m.id));
                if (differs) {
                    this.hasLocalBackup = true;
                    this.localBackupTime = new Date(parsed.savedAt).toLocaleString();
                }
            } catch (_) {}
        },

        scheduleLocalBackup() {
            clearTimeout(this._backupTimer);
            this._backupTimer = setTimeout(() => {
                try {
                    localStorage.setItem(this.storageKey(), JSON.stringify({
                        savedAt: Date.now(),
                        contentType: this.contentType,
                        storyFocus: this.storyFocus,
                        selectedAccountIds: this.selectedAccountIds,
                        masterTitle: this.masterTitle,
                        masterCaption: this.masterCaption,
                        masterHashtags: this.masterHashtags,
                        editMode: this.editMode,
                        variants: this.variants,
                        lockedAccounts: this.lockedAccounts,
                        selectedMedia: this.selectedMedia,
                        slideMeta: this.slideMeta,
                        thumbnailMediaId: this.thumbnailMediaId,
                        thumbnailAsset: this.thumbnailAsset,
                        scheduledDateTime: this.scheduledDateTime,
                    }));
                    this.localSavedLabel = 'Saved locally';
                } catch (_) {}
            }, 650);
        },

        restoreLocalBackup() {
            try {
                const raw = localStorage.getItem(this.storageKey());
                if (!raw) return;
                const d = JSON.parse(raw);
                if (d.contentType) this.contentType = d.contentType;
                if (typeof d.storyFocus === 'string') this.storyFocus = d.storyFocus;
                if (Array.isArray(d.selectedAccountIds)) this.selectedAccountIds = d.selectedAccountIds.map(Number);
                if (typeof d.masterTitle === 'string') this.masterTitle = d.masterTitle;
                if (typeof d.masterCaption === 'string') this.masterCaption = d.masterCaption;
                if (typeof d.masterHashtags === 'string') this.masterHashtags = d.masterHashtags;
                if (d.editMode) this.editMode = d.editMode;
                if (d.variants && typeof d.variants === 'object') {
                    Object.keys(d.variants).forEach((k) => {
                        const incoming = d.variants[k] || {};
                        const existing = this.variants[k] || { custom_title: '', custom_caption: '', custom_hashtags: '', settings: {} };
                        this.variants[k] = {
                            ...existing,
                            ...incoming,
                            settings: { ...(existing.settings || {}), ...(incoming.settings || {}) },
                        };
                    });
                }
                this.ensureAllAccountVariants();
                if (d.lockedAccounts && typeof d.lockedAccounts === 'object') this.lockedAccounts = d.lockedAccounts;
                if (Array.isArray(d.selectedMedia)) this.selectedMedia = d.selectedMedia;
                if (d.slideMeta && typeof d.slideMeta === 'object') this.slideMeta = d.slideMeta;
                if (d.thumbnailMediaId !== undefined) this.thumbnailMediaId = d.thumbnailMediaId;
                if (d.thumbnailAsset !== undefined) this.thumbnailAsset = d.thumbnailAsset;
                if (typeof d.scheduledDateTime === 'string') this.scheduledDateTime = d.scheduledDateTime;
                this.hasLocalBackup = false;
                this.dirty = true;
                this.refreshSelectedPlatforms();
                this.ensureActiveAccountTab();
                this.refreshCompatibility();
                window.AppToast?.success('Restored local browser draft.');
            } catch (_) {}
        },

        discardLocalBackup() {
            this.clearLocalBackup();
            this.hasLocalBackup = false;
        },

        clearLocalBackup() {
            clearTimeout(this._backupTimer);
            try { localStorage.removeItem(this.storageKey()); } catch (_) {}
        },

        markDirty() {
            this.dirty = true;
            this.scheduleLocalBackup();
        },

        goToStep(stepNum) {
            this.stepError = '';
            this.stepDir = stepNum >= this.studioStep ? 1 : -1;
            this.studioStep = stepNum;
            this.$nextTick(() => {
                if (window.initLucide) window.initLucide();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        },

        validateStep(step) {
            if (step === 2) {
                if (this.selectedAccountIds.length === 0) {
                    return 'Select at least one compatible channel before adding media.';
                }
            }
            if (step === 3) {
                if (this.contentType === 'video_post' && !this.primaryVideoMedia()) {
                    return 'Attach a video file (MP4, MOV, or WebM) to continue with a Video post.';
                }
                if (this.contentType === 'story_status' && this.selectedMedia.length === 0) {
                    return 'Attach at least 1 image or vertical video clip for your Story / Status.';
                }
                if (this.contentType === 'carousel' && this.selectedMedia.length < 2) {
                    return 'Carousel posts need at least 2 media slides. Add another slide or switch to Image post.';
                }
                if (this.contentType === 'image_post' && this.selectedMedia.some((m) => m.is_video)) {
                    return 'Image posts accept images only. Remove video files or switch to Video post.';
                }
            }
            if (step === 4) {
                if (!this.masterTitle.trim()) {
                    return 'Enter a Post title before previewing.';
                }
            }
            return '';
        },

        goToNextFrom(currentStep) {
            const err = this.validateStep(currentStep);
            if (err) {
                this.stepError = err;
                window.AppToast?.warning(err);
                return;
            }
            this.goToStep(Math.min(6, currentStep + 1));
        },

        attemptStepJump(targetStep) {
            if (targetStep <= this.studioStep) {
                this.goToStep(targetStep);
                return;
            }
            for (let s = this.studioStep; s < targetStep; s++) {
                const err = this.validateStep(s);
                if (err) {
                    this.stepError = err;
                    window.AppToast?.warning(err);
                    return;
                }
            }
            this.goToStep(targetStep);
        },

        isFormatOptionActive(type, focus = '') {
            if (this.contentType !== type) return false;
            if (type !== 'story_status') return true;
            return (this.storyFocus || 'story') === (focus || 'story');
        },

        selectFormatOption(type, focus = '') {
            this.stepError = '';
            this.contentType = type;
            this.storyFocus = focus || (type === 'story_status' ? 'story' : '');
            this.slideIndex = 0;
            this.uploadAssetKind = type === 'video_post' ? 'reel' : (type === 'story_status' ? 'image' : 'auto');
            this.triggerFormatPop(`${type}:${this.storyFocus}`);

            if (type === 'story_status' && this.storyFocus === 'status') {
                const waIds = this.allAccounts
                    .filter((a) => a.platform_slug === 'whatsapp' && this.computeClientEval(a).compatibility !== 'unsupported')
                    .map((a) => Number(a.id));
                if (waIds.length > 0) {
                    this.selectedAccountIds = waIds;
                }
            } else {
                this.selectedAccountIds = this.selectedAccountIds.filter((id) => {
                    const acc = this.allAccounts.find((a) => a.id === id);
                    if (!acc) return false;
                    if (type === 'story_status' && this.storyFocus === 'story' && acc.platform_slug === 'whatsapp') {
                        return false;
                    }
                    return this.computeClientEval(acc).compatibility !== 'unsupported';
                });
            }

            if (this.selectedAccountIds.length === 0) {
                this.selectAllCompatibleAccounts();
            } else {
                this.refreshSelectedPlatforms();
                this.ensureActiveAccountTab();
                this.refreshCompatibility();
                this.markDirty();
            }
        },

        setContentType(type) {
            this.selectFormatOption(type, type === 'story_status' ? (this.storyFocus || 'story') : '');
        },

        activeFormatLabel() {
            if (this.contentType === 'story_status') {
                return this.storyFocus === 'status' ? 'WhatsApp Status' : 'Story';
            }
            return {
                image_post: 'Image post',
                video_post: 'Video post',
                carousel: 'Carousel',
            }[this.contentType] || this.contentType;
        },

        fixIssueForAccount(acc) {
            const ev = this.getEval(acc.id);
            const firstErr = (ev.errors && ev.errors[0]) ? ev.errors[0].toLowerCase() : '';
            if (firstErr.includes('caption') || firstErr.includes('title') || firstErr.includes('char')) {
                this.editMode = 'per_platform';
                this.activeAccountTabId = acc.id;
                this.goToStep(4);
                return;
            }
            if (firstErr.includes('media') || firstErr.includes('slide') || firstErr.includes('video') || firstErr.includes('image')) {
                this.goToStep(3);
                return;
            }
            this.goToStep(2);
        },

        toggleSlideDetails(id) {
            this.expandedSlideIds = { ...this.expandedSlideIds, [id]: !this.expandedSlideIds[id] };
        },

        onWindowDragEnter(e) {
            if (!e.dataTransfer || !Array.from(e.dataTransfer.types || []).includes('Files')) return;
            this._dragDepth++;
            this.windowDragActive = true;
        },

        onWindowDragOver(e) {
            if (!e.dataTransfer || !Array.from(e.dataTransfer.types || []).includes('Files')) return;
            this.windowDragActive = true;
        },

        onWindowDragLeave(e) {
            if (!e.dataTransfer || !Array.from(e.dataTransfer.types || []).includes('Files')) return;
            this._dragDepth = Math.max(0, this._dragDepth - 1);
            if (this._dragDepth === 0) this.windowDragActive = false;
        },

        onWindowDrop(e) {
            this._dragDepth = 0;
            this.windowDragActive = false;
            const files = e.dataTransfer?.files;
            if (files && files.length > 0 && !this.mediaDragging) {
                this.goToStep(3);
                this.uploadDirectMedia(files, null);
            }
        },

        handleWindowPaste(e) {
            const items = Array.from(e.clipboardData?.items || []);
            const mediaFiles = items
                .filter((it) => it.kind === 'file' && (it.type.startsWith('image/') || it.type.startsWith('video/')))
                .map((it) => it.getAsFile())
                .filter(Boolean);
            if (mediaFiles.length === 0) return;
            e.preventDefault();
            this.goToStep(3);
            this.uploadDirectMedia(mediaFiles, null);
        },

        mediaAspectLabel(item) {
            const w = Number(item.width || 0);
            const h = Number(item.height || 0);
            if (!w || !h) return item.is_video ? 'Video' : 'Photo';
            const ratio = w / h;
            if (ratio <= 0.65) return '9:16';
            if (ratio <= 0.88) return '4:5';
            if (ratio <= 1.12) return '1:1';
            return '16:9';
        },

        get wordCount() {
            const trimmed = (this.masterCaption || '').trim();
            return trimmed ? trimmed.split(/\s+/).length : 0;
        },

        hashtagCount(text) {
            const matches = String(text || '').match(/#[a-zA-Z0-9_]+/g);
            return matches ? matches.length : 0;
        },

        tightestPlatformLimit() {
            const caps = { twitter: 280, threads: 500, whatsapp: 700, instagram: 2200, tiktok: 2200, linkedin: 3000, facebook: 63206, youtube: 5000 };
            let min = null;
            this.selectedAccountObjects().forEach((a) => {
                const c = caps[a.platform_slug];
                if (c && (!min || c < min)) min = c;
            });
            return min;
        },

        platformHex(slug) {
            return {
                instagram: '#C13584', facebook: '#1266D4', whatsapp: '#0C7A56', youtube: '#D41E15',
                linkedin: '#0A66C2', tiktok: '#29243A', twitter: '#29243A', threads: '#29243A',
            }[slug] || '#686278';
        },

        platformShort(slug) {
            return {
                instagram: 'IG', facebook: 'FB', whatsapp: 'WA', youtube: 'YT',
                linkedin: 'in', tiktok: 'TT', twitter: 'X', threads: '@',
            }[slug] || slug.slice(0, 2).toUpperCase();
        },

        mediaStepHeading() {
            return {
                image_post: 'Upload photos',
                video_post: 'Upload video & cover frame',
                story_status: this.storyFocus === 'status' ? 'Upload WhatsApp Status deck' : 'Upload vertical Story slides',
                carousel: 'Upload & order carousel slides',
            }[this.contentType] || 'Upload media';
        },

        mediaStepHint() {
            return {
                image_post: 'Attach photos and crop individual frames.',
                video_post: 'Drop a single MP4, MOV, or WebM clip.',
                story_status: this.storyFocus === 'status'
                    ? '9:16 vertical framing · <=30s recommended.'
                    : '9:16 vertical framing for 24-hour Stories.',
                carousel: '2–20 slides · drag cards to reorder.',
            }[this.contentType] || '';
        },

        uploadAcceptString() {
            if (this.contentType === 'image_post') return 'image/*,.jpg,.jpeg,.png,.webp,.gif,.avif';
            if (this.contentType === 'video_post') return 'video/*,.mp4,.mov,.webm,.m4v,.ogg,.ogv';
            return 'image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv';
        },

        mediaMismatchNotice() {
            const hasVideo = this.selectedMedia.some((m) => m.is_video);
            const hasImage = this.selectedMedia.some((m) => !m.is_video);
            if (this.contentType === 'image_post' && hasVideo) {
                return { message: 'Video file attached while Image post is selected.', actionType: 'video_post', actionLabel: 'Switch to Video post' };
            }
            if (this.contentType === 'video_post' && hasImage && !hasVideo) {
                return { message: 'Only image files are attached.', actionType: 'image_post', actionLabel: 'Switch to Image post' };
            }
            if (this.contentType === 'carousel' && this.selectedMedia.length === 1) {
                return { message: 'Carousel requires at least 2 slides.', actionType: 'image_post', actionLabel: 'Use Image post' };
            }
            return null;
        },

        computeClientEval(acc) {
            const engine = window.FmContentStudio;
            if (!engine) {
                return { account_id: acc.id, compatibility: 'supported', delivery_mode: 'api', intended_format: this.contentType, intended_label: 'Ready', reason: '', errors: [], warnings: [] };
            }
            const variant = this.variants['account_' + acc.id] || { custom_title: '', custom_caption: '', custom_hashtags: '', settings: {} };
            return engine.evaluateAccountCompatibility(acc, this.contentType, this.selectedMedia, variant, this.masterCaption, this.masterTitle, this.formatSpecs);
        },

        getEval(accountId) {
            const acc = this.allAccounts.find((a) => a.id === Number(accountId));
            if (!acc) return { compatibility: 'unsupported', delivery_mode: 'blocked', intended_label: 'Off', reason: '', errors: [], warnings: [] };
            return this.accountEvaluations[accountId] || this.computeClientEval(acc);
        },

        refreshCompatibility() {
            const localMap = {};
            this.allAccounts.forEach((acc) => { localMap[acc.id] = this.computeClientEval(acc); });
            this.accountEvaluations = localMap;

            clearTimeout(this._compatTimer);
            if (!config.compatibilityUrl) return;
            this._compatTimer = setTimeout(async () => {
                try {
                    const res = await fetch(config.compatibilityUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken },
                        body: JSON.stringify({
                            content_type: this.contentType,
                            media_ids: this.selectedMedia.map((m) => m.id),
                            title: this.masterTitle,
                            default_caption: this.masterCaption,
                            variants: this.variants,
                        }),
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data?.evaluations) this.accountEvaluations = data.evaluations;
                } catch (_) {}
            }, 220);
        },

        accountCardClass(acc) {
            const ev = this.getEval(acc.id);
            if (ev.compatibility === 'unsupported') return 'border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] opacity-65';
            if (this.isAccountSelected(acc.id)) {
                return ev.errors.length > 0 && this.studioStep > 2
                    ? 'border-[#D92D20] dark:border-rose-500 bg-[#FEF2F2]/70 dark:bg-rose-500/10 ring-1 ring-[#D92D20]'
                    : 'border-primary dark:border-[#8C6EFF] bg-primary-soft/75 dark:bg-primary/15 ring-1 ring-primary';
            }
            return 'border-[#E5E7F0] dark:border-[#1E1E24] bg-white dark:bg-[#0B0B0D] hover:border-primary-border dark:hover:border-primary/45';
        },

        compatibleAccountIds() {
            return this.allAccounts
                .filter((acc) => this.computeClientEval(acc).compatibility !== 'unsupported')
                .map((acc) => Number(acc.id));
        },

        areAllCompatibleSelected() {
            const compat = this.compatibleAccountIds();
            return compat.length > 0 && compat.every((id) => this.selectedAccountIds.includes(id));
        },

        areSomeCompatibleSelected() {
            const compat = this.compatibleAccountIds();
            return compat.some((id) => this.selectedAccountIds.includes(id)) && !this.areAllCompatibleSelected();
        },

        toggleAllCompatible(checked) {
            if (checked) {
                this.selectAllCompatibleAccounts();
            } else {
                this.selectedAccountIds = [];
                this.refreshSelectedPlatforms();
                this.ensureActiveAccountTab();
                this.markDirty();
            }
        },

        triggerFormatPop(key) {
            this.formatPulseKey = '';
            requestAnimationFrame(() => {
                this.formatPulseKey = key;
                setTimeout(() => {
                    if (this.formatPulseKey === key) this.formatPulseKey = '';
                }, 360);
            });
        },

        triggerAccountPop(id) {
            this.lastPoppedAccountId = null;
            requestAnimationFrame(() => {
                this.lastPoppedAccountId = Number(id);
                setTimeout(() => {
                    if (this.lastPoppedAccountId === Number(id)) this.lastPoppedAccountId = null;
                }, 380);
            });
        },

        triggerUploadBurst() {
            clearTimeout(this._burstTimer);
            this.uploadBurstActive = false;
            requestAnimationFrame(() => {
                this.uploadBurstActive = true;
                this._burstTimer = setTimeout(() => {
                    this.uploadBurstActive = false;
                }, 760);
            });
        },

        formatCompatibleAccounts(type, focus = '') {
            const specs = this.formatSpecs || {};
            const typeSpec = specs[type] || { platforms: {} };
            return (this.allAccounts || []).filter((acc) => {
                const slug = acc.platform_slug;
                if (type === 'story_status' && focus === 'status') return slug === 'whatsapp';
                if (type === 'story_status' && focus === 'story' && slug === 'whatsapp') return false;
                const rule = typeSpec.platforms && typeSpec.platforms[slug];
                return rule && rule.mode !== 'unsupported';
            });
        },

        filteredAccounts() {
            const q = (this.channelSearch || '').trim().toLowerCase();
            if (!q) return this.allAccounts || [];
            return (this.allAccounts || []).filter((a) =>
                `${a.account_name || ''} ${a.account_username || ''} ${a.platform_name || ''} ${a.platform_slug || ''}`.toLowerCase().includes(q)
            );
        },

        selectChannelPreset(preset) {
            const compat = this.allAccounts.filter((a) => this.computeClientEval(a).compatibility !== 'unsupported');
            let picked = [];
            if (preset === 'all') {
                picked = compat;
            } else if (preset === 'visual') {
                picked = compat.filter((a) => ['instagram', 'facebook', 'tiktok', 'pinterest'].includes(a.platform_slug));
            } else if (preset === 'video') {
                picked = compat.filter((a) => ['youtube', 'instagram', 'tiktok', 'facebook'].includes(a.platform_slug));
            } else if (preset === 'social') {
                picked = compat.filter((a) => ['linkedin', 'twitter', 'threads', 'facebook'].includes(a.platform_slug));
            }
            if (picked.length === 0 && preset !== 'clear') {
                window.AppToast?.info('No compatible channels match that preset for this format.');
                return;
            }
            this.selectedAccountIds = preset === 'clear' ? [] : picked.map((a) => Number(a.id));
            this.refreshSelectedPlatforms();
            this.ensureActiveAccountTab();
            this.refreshCompatibility();
            this.markDirty();
        },

        uploadStageLabel(pct) {
            const p = Number(pct || 0);
            if (this.uploadMorphState === 'done') return 'Ready to shine';
            if (this.uploadMorphState === 'error') return 'Could not upload';
            if (p < 20) return 'Warming up upload...';
            if (p < 65) return 'Sending media pixels...';
            if (p < 92) return 'Almost there...';
            return 'Finalizing asset...';
        },

        mediaReadiness() {
            const count = this.selectedMedia.length;
            const hasVid = this.selectedMedia.some((m) => m.is_video);
            if (this.contentType === 'video_post') {
                return {
                    ready: hasVid,
                    pct: hasVid ? 100 : 0,
                    label: hasVid ? 'Video clip attached — ready for Content' : 'Attach 1 MP4, MOV, or WebM video',
                };
            }
            if (this.contentType === 'carousel') {
                const target = 2;
                const pct = Math.min(100, Math.round((count / target) * 100));
                return {
                    ready: count >= target,
                    pct,
                    label: count >= target
                        ? `${count} slides ready — drag cards to reorder`
                        : `${count}/2 slides added — add ${target - count} more`,
                };
            }
            if (this.contentType === 'story_status') {
                return {
                    ready: count >= 1,
                    pct: count >= 1 ? 100 : 0,
                    label: count >= 1
                        ? `${count} vertical slide(s) ready`
                        : 'Add at least 1 vertical photo or video',
                };
            }
            const badVid = hasVid;
            return {
                ready: !badVid && count >= 1,
                pct: badVid ? 40 : (count >= 1 ? 100 : 0),
                label: badVid
                    ? 'Remove video or switch to Video post'
                    : (count >= 1 ? `${count} photo(s) ready — crop or add more` : 'Drop 1+ photos or paste from clipboard'),
            };
        },

        isAccountSelected(id) { return this.selectedAccountIds.includes(Number(id)); },

        toggleAccount(acc) {
            if (this.getEval(acc.id).compatibility === 'unsupported') return;
            const id = Number(acc.id);
            if (this.isAccountSelected(id)) {
                this.selectedAccountIds = this.selectedAccountIds.filter((x) => x !== id);
            } else {
                this.selectedAccountIds = [...this.selectedAccountIds, id];
                this.activeAccountTabId = id;
                this.previewAccountId = id;
                this.triggerAccountPop(id);
            }
            this.refreshSelectedPlatforms();
            this.ensureActiveAccountTab();
            this.markDirty();
        },

        selectAllCompatibleAccounts() {
            this.selectedAccountIds = this.compatibleAccountIds();
            this.refreshSelectedPlatforms();
            this.ensureActiveAccountTab();
            this.refreshCompatibility();
            this.markDirty();
        },

        refreshSelectedPlatforms() {
            const slugs = [];
            this.selectedAccountIds.forEach((id) => {
                const acc = this.allAccounts.find((a) => a.id === id);
                if (acc && !slugs.includes(acc.platform_slug)) slugs.push(acc.platform_slug);
            });
            this.selectedPlatforms = slugs;
        },

        ensureActiveAccountTab() {
            if (!this.selectedAccountIds.includes(Number(this.activeAccountTabId))) {
                this.activeAccountTabId = this.selectedAccountIds[0] || null;
            }
            if (!this.selectedAccountIds.includes(Number(this.previewAccountId))) {
                this.previewAccountId = this.selectedAccountIds[0] || null;
            }
        },

        selectedAccountObjects() {
            return this.selectedAccountIds.map((id) => this.allAccounts.find((a) => a.id === Number(id))).filter(Boolean);
        },

        directApiCount() { return this.selectedAccountObjects().filter((a) => this.getEval(a.id).delivery_mode === 'api').length; },
        manualKitCount() { return this.selectedAccountObjects().filter((a) => this.getEval(a.id).compatibility === 'manual_required').length; },
        hardBlockedCount() {
            return this.selectedAccountObjects().filter((a) => {
                const ev = this.getEval(a.id);
                return ev.compatibility === 'unsupported' || (ev.errors && ev.errors.length > 0);
            }).length;
        },
        readyAccountCount() { return Math.max(0, this.selectedAccountIds.length - this.hardBlockedCount()); },
        canExecutePublishNow() { return this.selectedAccountIds.length > 0 && this.hardBlockedCount() === 0; },

        lockAccount(accountId) {
            this.lockedAccounts = { ...this.lockedAccounts, [accountId]: true };
            this.refreshCompatibility();
            this.scheduleLocalBackup();
        },
        copyMasterToAccount(accountId) {
            const key = 'account_' + accountId;
            if (!this.variants[key]) return;
            this.variants[key].custom_caption = this.masterCaption || '';
            this.variants[key].custom_hashtags = this.masterHashtags || '';
            this.lockAccount(accountId);
        },
        resetAccountToMaster(accountId) {
            const key = 'account_' + accountId;
            if (!this.variants[key]) return;
            this.variants[key].custom_title = '';
            this.variants[key].custom_caption = '';
            this.variants[key].custom_hashtags = '';
            const next = { ...this.lockedAccounts };
            delete next[accountId];
            this.lockedAccounts = next;
            this.refreshCompatibility();
            this.scheduleLocalBackup();
        },
        customizedCount() { return this.selectedAccountIds.filter((id) => Boolean(this.lockedAccounts[id])).length; },
        inheritingCount() { return Math.max(0, this.selectedAccountIds.length - this.customizedCount()); },

        trimAccountLimit(accountId, limit) {
            const key = 'account_' + accountId;
            const tags = (this.variants[key]?.custom_hashtags || this.masterHashtags || '').trim();
            const reserve = tags ? tags.length + 1 : 0;
            const maxBody = Math.max(40, limit - reserve - 3);
            const raw = (this.variants[key]?.custom_caption || this.masterCaption || '').trim();
            this.variants[key].custom_caption = raw.length > maxBody ? (raw.slice(0, maxBody).trim() + '...') : raw;
            this.lockAccount(accountId);
        },

        accountCharRemaining(accountId, slug) {
            const caps = { twitter: 280, threads: 500, whatsapp: 700, instagram: 2200, tiktok: 2200, linkedin: 3000, facebook: 63206, youtube: 5000 };
            const limit = caps[slug] || 2200;
            const v = this.variants['account_' + accountId] || {};
            const cap = (v.custom_caption || this.masterCaption || '').trim();
            const tags = (v.custom_hashtags || this.masterHashtags || '').trim();
            return limit - (tags ? cap.length + 1 + tags.length : cap.length);
        },

        ensureSlideMeta(item) {
            if (!item || !item.id || this.slideMeta[item.id]) return;
            this.slideMeta = { ...this.slideMeta, [item.id]: { caption: '', alt: item.alt_text || '', crop_preset: 'original' } };
        },
        setSlideField(assetId, field, value) {
            this.ensureSlideMeta({ id: assetId });
            this.slideMeta = { ...this.slideMeta, [assetId]: { ...this.slideMeta[assetId], [field]: value } };
            this.scheduleLocalBackup();
        },
        primaryVideoMedia() { return this.selectedMedia.find((m) => m.is_video) || null; },
        formatSeconds(sec) {
            const s = Math.max(0, Math.round(Number(sec || 0)));
            return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
        },
        onVideoMetadataLoaded(e) {
            const dur = Math.round(e.target.duration || 0);
            this.videoDetectedDuration = dur;
            if (dur > 0 && (!this.videoTrim.end || this.videoTrim.end > dur)) this.videoTrim.end = dur;
        },
        onVideoTimeUpdate(e) {
            if (!this.ffmpegAvailable) return;
            const end = Number(this.videoTrim.end || 0);
            if (end > 0 && end > Number(this.videoTrim.start || 0) && e.target.currentTime > end) {
                e.target.pause();
                e.target.currentTime = Number(this.videoTrim.start || 0);
            }
        },
        seekVideoTo(sec) { if (this.$refs.studioVideoPlayer) this.$refs.studioVideoPlayer.currentTime = Number(sec || 0); },

        async captureCurrentVideoFrame() {
            const video = this.primaryVideoMedia();
            const videoEl = this.$refs.studioVideoPlayer;
            if (!video || !videoEl || !window.FmContentStudio) return;
            this.thumbnailUploading = true;
            try {
                const blob = await window.FmContentStudio.captureVideoFrameBlob(videoEl);
                const fd = new FormData();
                fd.append('thumbnail', blob, 'video_frame.jpg');
                const res = await fetch(config.thumbnailUploadUrlTemplate.replace('__ID__', String(video.id)), {
                    method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken }, body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Frame capture failed.');
                this.applyUploadedThumbnailResult(video.id, data);
                window.AppToast?.success('Captured cover frame.');
            } catch (err) {
                window.AppToast?.error(err.message || 'Unable to capture frame.');
            } finally {
                this.thumbnailUploading = false;
            }
        },

        async uploadCustomThumbnail(fileList, inputEl) {
            const video = this.primaryVideoMedia();
            const file = fileList && fileList[0];
            if (!video || !file) return;
            this.thumbnailUploading = true;
            try {
                const fd = new FormData();
                fd.append('thumbnail', file);
                const res = await fetch(config.thumbnailUploadUrlTemplate.replace('__ID__', String(video.id)), {
                    method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrfToken }, body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Thumbnail upload failed.');
                this.applyUploadedThumbnailResult(video.id, data);
                window.AppToast?.success('Updated video cover.');
            } catch (err) {
                window.AppToast?.error(err.message || 'Upload failed.');
            } finally {
                this.thumbnailUploading = false;
                if (inputEl) inputEl.value = '';
            }
        },

        applyUploadedThumbnailResult(videoId, data) {
            if (data.thumbnail_asset) {
                this.thumbnailMediaId = data.thumbnail_asset.id;
                this.thumbnailAsset = data.thumbnail_asset;
            }
            if (data.asset) this.selectedMedia = this.selectedMedia.map((m) => m.id === videoId ? { ...m, ...data.asset } : m);
            this.markDirty();
        },

        openCropModal(item, preferredRatio = 'original') {
            this.cropTarget = item;
            const savedRatio = this.slideMeta[item.id]?.crop_preset;
            this.cropConfig = { ratioKey: (savedRatio && savedRatio !== 'original') ? savedRatio : preferredRatio, zoom: 1, panX: 0, panY: 0, rotateDeg: 0 };
            this.showCropModal = true;
        },
        closeCropModal() { this.showCropModal = false; this.cropTarget = null; },
        cropFrameStyle() {
            const ratios = { original: '16 / 10', '1:1': '1 / 1', '4:5': '4 / 5', '16:9': '16 / 9', '9:16': '9 / 16' };
            const r = ratios[this.cropConfig.ratioKey] || '1 / 1';
            const width = this.cropConfig.ratioKey === '9:16' ? '210px' : (this.cropConfig.ratioKey === '4:5' ? '250px' : '320px');
            return `aspect-ratio: ${r}; width: ${width}; max-width: 100%;`;
        },
        cropImageStyle() {
            const posX = 50 + (Number(this.cropConfig.panX || 0) / 2);
            const posY = 50 + (Number(this.cropConfig.panY || 0) / 2);
            return `object-position: ${posX}% ${posY}%; transform: scale(${this.cropConfig.zoom}) rotate(${this.cropConfig.rotateDeg}deg);`;
        },
        startCropDrag(e) { this.cropDragState = { startX: e.clientX, startY: e.clientY, initPanX: this.cropConfig.panX, initPanY: this.cropConfig.panY }; },
        onCropDrag(e) {
            if (!this.cropDragState) return;
            this.cropConfig.panX = Math.max(-100, Math.min(100, Math.round(this.cropDragState.initPanX + (e.clientX - this.cropDragState.startX) * 0.6)));
            this.cropConfig.panY = Math.max(-100, Math.min(100, Math.round(this.cropDragState.initPanY + (e.clientY - this.cropDragState.startY) * 0.6)));
        },
        endCropDrag() { this.cropDragState = null; },

        async applyAndSaveCrop() {
            if (!this.cropTarget || !window.FmContentStudio) return;
            const target = this.cropTarget;
            this.cropSaving = true;
            try {
                const blob = await window.FmContentStudio.renderCroppedCanvasBlob(this.$refs.cropSourceImg, this.cropConfig);
                const baseName = String(target.original_name || 'image').replace(/\.[^/.]+$/, '');
                const croppedFile = new File([blob], baseName + '_cropped.jpg', { type: 'image/jpeg' });
                const assets = await window.uploadMediaFiles([croppedFile], { asset_kind: 'image' });
                if (assets.length > 0) {
                    const replacement = assets[0];
                    const idx = this.selectedMedia.findIndex((m) => m.id === target.id);
                    const prevMeta = this.slideMeta[target.id] || { caption: '', alt: target.alt_text || '', crop_preset: this.cropConfig.ratioKey };
                    if (idx !== -1) {
                        const copy = [...this.selectedMedia];
                        copy[idx] = replacement;
                        this.selectedMedia = copy;
                    }
                    this.libraryAssets = [replacement, ...this.libraryAssets.filter((a) => a.id !== replacement.id)];
                    this.slideMeta = { ...this.slideMeta, [replacement.id]: { ...prevMeta, crop_preset: this.cropConfig.ratioKey } };
                    window.AppToast?.success('Saved cropped asset.');
                }
                this.closeCropModal();
                this.refreshCompatibility();
                this.markDirty();
            } catch (err) {
                this.setSlideField(target.id, 'crop_preset', this.cropConfig.ratioKey);
                window.AppToast?.warning((err.message || 'Canvas restricted') + ' Saved crop preset.');
                this.closeCropModal();
            } finally {
                this.cropSaving = false;
            }
        },

        cancelUploadEntry(entry) {
            if (entry?.abortController) {
                entry.abortController.abort();
            }
        },

        dismissUploadEntry(uid) {
            const target = this.uploadQueue.find((q) => q.uid === uid);
            if (target?.previewUrl) {
                try { URL.revokeObjectURL(target.previewUrl); } catch {}
            }
            this.uploadQueue = this.uploadQueue.filter((q) => q.uid !== uid);
        },

        async retryUploadEntry(entry) {
            if (!entry || !entry.file) return;
            await this.runUploadBatch([entry.uid]);
        },

        async uploadDirectMedia(fileList, inputEl) {
            const files = Array.from(fileList || []);
            if (files.length === 0) return;

            const maxMb = this.maxUploadSizeMb;
            const maxBytes = maxMb * 1024 * 1024;
            const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'mp4', 'mov', 'webm', 'm4v', 'ogg', 'ogv'];
            const videoExts = ['mp4', 'mov', 'webm', 'm4v', 'ogg', 'ogv'];

            const batch = files.map((file) => {
                const ext = String(file.name || '').split('.').pop().toLowerCase();
                const isVideo = (file.type || '').startsWith('video/') || videoExts.includes(ext);
                let errorMsg = '';
                if (!allowedExt.includes(ext)) errorMsg = 'Unsupported .' + ext;
                else if (file.size > maxBytes) errorMsg = 'Over ' + maxMb + 'MB';
                return {
                    uid: Date.now() + '_' + Math.random().toString(36).slice(2, 8),
                    file,
                    name: file.name,
                    isVideo,
                    previewUrl: (!errorMsg && window.URL) ? URL.createObjectURL(file) : '',
                    progress: 0,
                    status: errorMsg ? 'error' : 'uploading',
                    errorMsg,
                    abortController: null,
                };
            });

            this.uploadQueue = [...batch, ...this.uploadQueue.slice(0, 6)];
            if (inputEl) inputEl.value = '';

            const validUids = batch.filter((b) => b.status === 'uploading').map((b) => b.uid);
            if (validUids.length === 0) {
                window.AppToast?.error(batch[0]?.errorMsg || 'Invalid file selected.');
                return;
            }
            await this.runUploadBatch(validUids);
        },

        async runUploadBatch(validUids) {
            clearTimeout(this.uploadMorphTimer);
            this.mediaUploading = true;
            this.uploadMorphState = 'progress';
            this.uploadProgress = 0;
            let attachedCount = 0;
            let failedCount = 0;
            let lastErrorMsg = '';

            try {
                for (let idx = 0; idx < validUids.length; idx++) {
                    const uid = validUids[idx];
                    const entry = this.uploadQueue.find((q) => q.uid === uid);
                    if (!entry) continue;

                    entry.status = 'uploading';
                    entry.errorMsg = '';
                    entry.progress = 0;
                    entry.abortController = new AbortController();

                    try {
                        const assets = await window.uploadMediaFiles(
                            [entry.file],
                            { asset_kind: this.uploadAssetKind },
                            (pct) => {
                                entry.progress = pct;
                                this.uploadProgress = Math.round(((idx * 100) + pct) / validUids.length);
                            },
                            { signal: entry.abortController.signal }
                        );
                        entry.progress = 100;
                        entry.status = 'done';
                        assets.forEach((asset) => {
                            this.libraryAssets = [asset, ...this.libraryAssets.filter((x) => x.id !== asset.id)];
                            if (!this.isSelected(asset.id)) {
                                this.selectedMedia.push(asset);
                                this.ensureSlideMeta(asset);
                                this.freshAssetIds = { ...this.freshAssetIds, [asset.id]: true };
                                setTimeout(() => {
                                    const copy = { ...this.freshAssetIds };
                                    delete copy[asset.id];
                                    this.freshAssetIds = copy;
                                }, 650);
                                attachedCount++;
                            }
                        });
                    } catch (err) {
                        if (err?.aborted || err?.name === 'AbortError') {
                            entry.status = 'cancelled';
                            entry.errorMsg = 'Cancelled';
                        } else {
                            failedCount++;
                            entry.status = 'error';
                            entry.errorMsg = err.message || 'Upload failed';
                            lastErrorMsg = entry.errorMsg;
                        }
                    } finally {
                        entry.abortController = null;
                    }
                }

                this.refreshCompatibility();
                this.markDirty();
                if (attachedCount > 0) {
                    this.uploadProgress = 100;
                    this.uploadMorphState = 'done';
                    this.triggerUploadBurst();
                    window.AppToast?.success(attachedCount + ' file(s) attached.');
                    if (failedCount > 0 && lastErrorMsg) window.AppToast?.warning(lastErrorMsg);
                } else if (failedCount > 0) {
                    this.uploadMorphState = 'error';
                    window.AppToast?.error(lastErrorMsg || 'Media upload failed. Check file format or size.');
                } else {
                    this.uploadMorphState = 'idle';
                }

                this.uploadMorphTimer = setTimeout(() => {
                    this.uploadMorphState = 'idle';
                    this.uploadProgress = 0;
                    this.$nextTick(() => { if (window.initLucide) window.initLucide(); });
                }, 1150);

                setTimeout(() => {
                    this.uploadQueue = this.uploadQueue.filter((item) => {
                        if (item.status === 'done') {
                            if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
                            return false;
                        }
                        return true;
                    });
                }, 1800);
            } finally {
                this.mediaUploading = false;
                this.$nextTick(() => { if (window.initLucide) window.initLucide(); });
            }
        },

        async replaceSlideMedia(idx, fileList, inputEl) {
            const file = fileList && fileList[0];
            if (!file || idx < 0) return;
            this.mediaUploading = true;
            try {
                const assets = await window.uploadMediaFiles([file], { asset_kind: this.uploadAssetKind }, (pct) => { this.uploadProgress = pct; });
                if (assets[0]) {
                    const next = [...this.selectedMedia];
                    next[idx] = assets[0];
                    this.selectedMedia = next;
                    this.ensureSlideMeta(assets[0]);
                    this.refreshCompatibility();
                    this.markDirty();
                    window.AppToast?.success('Replaced slide.');
                }
            } catch (err) {
                window.AppToast?.error(err.message || 'Replace failed.');
            } finally {
                this.mediaUploading = false;
                if (inputEl) inputEl.value = '';
            }
        },

        handleMediaDrop(e) {
            this.mediaDragging = false;
            const files = e.dataTransfer?.files;
            if (files && files.length > 0) this.uploadDirectMedia(files, null);
        },

        isSelected(id) { return this.selectedMedia.some((m) => Number(m.id) === Number(id)); },
        toggleSelectAsset(asset) {
            if (this.isSelected(asset.id)) this.removeMedia(asset.id);
            else { this.selectedMedia.push(asset); this.ensureSlideMeta(asset); }
            this.refreshCompatibility();
            this.markDirty();
        },
        removeMedia(id) {
            this.selectedMedia = this.selectedMedia.filter((m) => Number(m.id) !== Number(id));
            if (this.slideIndex >= this.selectedMedia.length) this.slideIndex = Math.max(0, this.selectedMedia.length - 1);
            this.refreshCompatibility();
            this.markDirty();
        },
        moveMedia(idx, delta) {
            const target = idx + delta;
            if (target < 0 || target >= this.selectedMedia.length) return;
            const arr = [...this.selectedMedia];
            const [item] = arr.splice(idx, 1);
            arr.splice(target, 0, item);
            this.selectedMedia = arr;
            this.markDirty();
        },
        dropReorderSlide(dropIdx) {
            this.dragOverSlideIdx = null;
            if (this.dragSlideIdx === null || this.dragSlideIdx === dropIdx) {
                this.dragSlideIdx = null;
                return;
            }
            const arr = [...this.selectedMedia];
            const [moved] = arr.splice(this.dragSlideIdx, 1);
            arr.splice(dropIdx, 0, moved);
            this.selectedMedia = arr;
            this.dragSlideIdx = null;
            this.markDirty();
        },

        setPickerType(pk) { this.pickerType = pk; this.refreshLibraryAssets(); },
        openMediaPicker() { this.showMediaPicker = true; this.refreshLibraryAssets(); },
        async refreshLibraryAssets() {
            this.libraryLoading = true;
            try {
                const params = new URLSearchParams();
                if (this.pickerType !== 'all') params.set('type', this.pickerType);
                if (this.pickerSearch.trim()) params.set('search', this.pickerSearch.trim());
                const res = await fetch(config.mediaListUrl + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const list = await res.json();
                    if (Array.isArray(list)) this.libraryAssets = list;
                }
            } finally { this.libraryLoading = false; }
        },
        get filteredLibraryAssets() {
            const q = this.pickerSearch.trim().toLowerCase();
            return this.libraryAssets.filter((a) => {
                if (this.pickerType === 'image' && a.is_video) return false;
                if (this.pickerType === 'video' && !a.is_video) return false;
                if (this.pickerType === 'reel' && !a.is_reel) return false;
                if (q && !String(a.original_name || '').toLowerCase().includes(q)) return false;
                return true;
            });
        },

        activePreviewAccount() {
            const objs = this.selectedAccountObjects();
            return objs.find((a) => a.id === Number(this.previewAccountId)) || objs[0] || null;
        },
        activePreviewSlug() { return this.activePreviewAccount()?.platform_slug || ''; },
        activePreviewEval() {
            const acc = this.activePreviewAccount();
            return acc ? this.getEval(acc.id) : { compatibility: 'supported', intended_format: this.contentType, intended_label: '' };
        },
        activePreviewVariant() {
            const acc = this.activePreviewAccount();
            if (!acc) return { custom_title: '', custom_caption: '', custom_hashtags: '', settings: {} };
            return this.variants['account_' + acc.id] || { custom_title: '', custom_caption: '', custom_hashtags: '', settings: {} };
        },
        isVerticalPreview(acc) {
            if (!acc) return false;
            if (this.contentType === 'story_status' || acc.platform_slug === 'whatsapp' || acc.platform_slug === 'tiktok') return true;
            return acc.platform_slug === 'youtube' && this.getEval(acc.id).intended_format === 'youtube_shorts';
        },
        previewFormatSubtitle() {
            const acc = this.activePreviewAccount();
            if (!acc) return 'Select channel';
            return (this.getEval(acc.id).intended_label || this.activeFormatLabel()) + ' · ' + acc.account_name;
        },
        previewTitle() {
            const v = this.activePreviewVariant();
            return (v.custom_title || '').trim() || (this.masterTitle || '').trim() || 'Untitled Video';
        },
        previewCaption() {
            const v = this.activePreviewVariant();
            return (v.custom_caption || '').trim() || (this.masterCaption || '').trim();
        },
        previewHashtags() {
            const v = this.activePreviewVariant();
            return (v.custom_hashtags || '').trim() || (this.masterHashtags || '').trim();
        },
        previewThumbnailUrl() {
            if (this.thumbnailAsset?.url) return this.thumbnailAsset.url;
            const vid = this.primaryVideoMedia();
            return vid?.has_thumbnail_image ? vid.thumbnail_url : '';
        },
        currentSlideMedia() { return this.selectedMedia[this.slideIndex] || this.selectedMedia[0] || null; },
        prevSlide() { if (this.selectedMedia.length > 1) this.slideIndex = (this.slideIndex - 1 + this.selectedMedia.length) % this.selectedMedia.length; },
        nextSlide() { if (this.selectedMedia.length > 1) this.slideIndex = (this.slideIndex + 1) % this.selectedMedia.length; },

        insertAtCursor(text) {
            const el = this.$refs.captionInput;
            if (!el) { this.masterCaption += text; return; }
            const start = el.selectionStart ?? this.masterCaption.length;
            const end = el.selectionEnd ?? this.masterCaption.length;
            this.masterCaption = this.masterCaption.slice(0, start) + text + this.masterCaption.slice(end);
            this.$nextTick(() => { el.focus(); el.selectionStart = el.selectionEnd = start + text.length; });
        },
        boldSelection() {
            const el = this.$refs.captionInput;
            if (!el) return;
            const start = el.selectionStart ?? 0, end = el.selectionEnd ?? 0;
            if (start === end) return;
            const converted = this.masterCaption.slice(start, end).split('').map((c) => {
                const code = c.charCodeAt(0);
                if (code >= 65 && code <= 90) return String.fromCodePoint(0x1D5D4 + (code - 65));
                if (code >= 97 && code <= 122) return String.fromCodePoint(0x1D5EE + (code - 97));
                if (code >= 48 && code <= 57) return String.fromCodePoint(0x1D7EC + (code - 48));
                return c;
            }).join('');
            this.masterCaption = this.masterCaption.slice(0, start) + converted + this.masterCaption.slice(end);
        },
        insertTemplate(content) { this.masterCaption = content; this.showTemplateModal = false; this.markDirty(); },
        insertHashtags(tags) { this.masterHashtags = (this.masterHashtags || '').trim() ? (this.masterHashtags.trim() + ' ' + tags) : tags; this.showHashtagModal = false; this.markDirty(); },
        importBlogStory(blog) {
            if (!this.masterTitle) this.masterTitle = blog.title || '';
            this.masterCaption = (blog.title || '') + '\n\n' + (blog.excerpt || '') + '\n\n' + (blog.url || '');
            this.showBlogPickerModal = false;
            this.markDirty();
        },
        builtUtmUrl() {
            const raw = (this.utm.url || '').trim();
            if (!raw) return '';
            try {
                const u = new URL(raw);
                if (this.utm.source) u.searchParams.set('utm_source', this.utm.source);
                if (this.utm.medium) u.searchParams.set('utm_medium', this.utm.medium);
                if (this.utm.campaign) u.searchParams.set('utm_campaign', this.utm.campaign);
                return u.toString();
            } catch (_) { return ''; }
        },
        insertUtmIntoCaption() {
            const url = this.builtUtmUrl();
            if (!url) return;
            this.insertAtCursor('\n' + url);
            this.showUtmModal = false;
            this.markDirty();
        },

        minScheduleIso() {
            const d = new Date();
            d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
            return d.toISOString().slice(0, 16);
        },
        openScheduleModal() { if (!this.scheduledDateTime) this.setQuickSchedule(2); this.showScheduleModal = true; },
        setQuickSchedule(hoursFromNow) {
            const d = new Date(Date.now() + hoursFromNow * 3600000), pad = (n) => String(n).padStart(2, '0');
            this.scheduledDateTime = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
            this.scheduleLocalBackup();
        },
        setQuickScheduleTomorrow(hour) {
            const d = new Date(); d.setDate(d.getDate() + 1); d.setHours(hour, 0, 0, 0);
            const pad = (n) => String(n).padStart(2, '0');
            this.scheduledDateTime = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:00`;
            this.scheduleLocalBackup();
        },
        confirmSchedule() { if (!this.scheduledDateTime) return; this.showScheduleModal = false; this.submitForm('schedule'); },

        submitForm(action) {
            if (this.submitting) return;
            if (action !== 'draft' && this.selectedAccountIds.length === 0) {
                window.AppToast?.error('Select at least one destination channel.');
                this.goToStep(2);
                return;
            }
            if (!this.masterTitle.trim()) {
                window.AppToast?.error('Enter a Post Title first.');
                this.goToStep(4);
                return;
            }
            if (action !== 'draft' && this.hardBlockedCount() > 0) {
                window.AppToast?.error('Resolve compatibility or validation errors before submitting.');
                this.goToStep(6);
                return;
            }
            if (this.$refs.actionInput) {
                this.$refs.actionInput.value = action;
            }
            if (this.$refs.scheduledAtInput) {
                this.$refs.scheduledAtInput.value = this.scheduledDateTime || '';
            }
            this.submitting = true;
            this.dirty = false;
            this.clearLocalBackup();
            document.getElementById('composer-form')?.submit();
        },
    };
}

window.contentComposer = createContentComposerState;

if (window.Alpine && typeof window.Alpine.data === 'function') {
    window.Alpine.data('contentComposer', createContentComposerState);
} else {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('contentComposer', createContentComposerState);
    });
}
