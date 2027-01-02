const MISSPELLINGS = {
    teh: 'the',
    recieve: 'receive',
    recieved: 'received',
    seperate: 'separate',
    seperated: 'separated',
    occured: 'occurred',
    occuring: 'occurring',
    definately: 'definitely',
    definatly: 'definitely',
    accomodate: 'accommodate',
    goverment: 'government',
    enviroment: 'environment',
    untill: 'until',
    wierd: 'weird',
    acheive: 'achieve',
    beleive: 'believe',
    calender: 'calendar',
    commitee: 'committee',
    independant: 'independent',
    managment: 'management',
    neccessary: 'necessary',
    publically: 'publicly',
    recomend: 'recommend',
    reccomend: 'recommend',
    refered: 'referred',
    succesful: 'successful',
    tommorow: 'tomorrow',
    wich: 'which',
    becuase: 'because',
    beacuse: 'because',
    langauge: 'language',
    responsiblity: 'responsibility',
    artical: 'article',
    freind: 'friend',
    knowlege: 'knowledge',
    buisness: 'business',
    adress: 'address',
    arguement: 'argument',
    begining: 'beginning',
    catagory: 'category',
    collegue: 'colleague',
    concious: 'conscious',
    desicion: 'decision',
    embarass: 'embarrass',
    existance: 'existence',
    foriegn: 'foreign',
    grammer: 'grammar',
    speeling: 'spelling',
    guarentee: 'guarantee',
    happend: 'happened',
    immedietly: 'immediately',
    immediatly: 'immediately',
    intresting: 'interesting',
    lisence: 'license',
    mispell: 'misspell',
    noticable: 'noticeable',
    occassion: 'occasion',
    persistant: 'persistent',
    posession: 'possession',
    prefered: 'preferred',
    priviledge: 'privilege',
    rythm: 'rhythm',
    schedual: 'schedule',
    similiar: 'similar',
    speach: 'speech',
    suprise: 'surprise',
    therefor: 'therefore',
    truely: 'truly',
    vaccum: 'vacuum',
    wether: 'whether',
    writting: 'writing',
    feture: 'feature',
    feauture: 'feature',
    featrure: 'feature',
    resposnive: 'responsive',
    thier: 'their',
    alot: 'a lot',
    dont: "don't",
    doesnt: "doesn't",
    didnt: "didn't",
    cant: "can't",
    wont: "won't",
    isnt: "isn't",
    arent: "aren't",
    shouldnt: "shouldn't",
    wouldnt: "wouldn't",
    couldnt: "couldn't",
    wasnt: "wasn't",
    werent: "weren't",
    youre: "you're",
    theyre: "they're",
    theres: "there's",
    ive: "I've",
    irregardless: 'regardless',
    infomation: 'information',
    analisys: 'analysis',
    documnet: 'document',
    publishd: 'published',
    jouranlist: 'journalist',
    journlist: 'journalist',
    reprot: 'report',
    articel: 'article',
    campagin: 'campaign',
    audiance: 'audience',
    announcment: 'announcement',
    developement: 'development',
    performence: 'performance',
    exprience: 'experience',
    experince: 'experience',
    tecnology: 'technology',
    technlogy: 'technology',
    speling: 'spelling',
    wrting: 'writing',
    realy: 'really',
    qucik: 'quick',
    artice: 'article',
    gramativcal: 'grammatical',
    mistaek: 'mistake',
    mistaks: 'mistakes',
    occure: 'occur',
    lattest: 'latest',
    fetaured: 'featured',
    channle: 'channel',
    simplfy: 'simplify',
    conusing: 'confusing',
    confusng: 'confusing',
    ocuur: 'occur',
    beautifull: 'beautiful',
    proffesional: 'professional',
    importent: 'important',
    differnt: 'different',
    informtion: 'information',
    govenment: 'government',
    publsih: 'publish',
    pbulish: 'publish',
    artilce: 'article',
    upadte: 'update',
    messaeg: 'message',
};

const NEWSROOM_ALLOWLIST = new Set([
    'fmmedia', 'fm', 'srinagar', 'kashmir', 'ladakh', 'jammu', 'delhi', 'mumbai', 'bengaluru', 'kolkata', 'chennai', 'hyderabad',
    'upi', 'whatsapp', 'youtube', 'linkedin', 'tiktok', 'instagram', 'threads', 'reels', 'shorts', 'facebook', 'google',
    'seo', 'saas', 'api', 'pdf', 'url', 'faq', 'cms', 'crm', 'roi', 'kpi', 'b2b', 'b2c', 'json', 'html', 'css', 'php', 'ai',
    'microgrid', 'microgrids', 'fy25', 'fy26', 'fy27', 'yoy', 'qoq', 'fmcg', 'ott',
]);

function loadCustomDictionary() {
    try {
        const raw = localStorage.getItem('fm_blog_custom_dict');
        const arr = raw ? JSON.parse(raw) : [];
        return Array.isArray(arr) ? arr.filter((w) => typeof w === 'string' && w.trim() !== '') : [];
    } catch (_) {
        return [];
    }
}

const US_TO_UK_SPELLING = {
    customization: 'customisation',
    customize: 'customise',
    color: 'colour',
    colors: 'colours',
    organization: 'organisation',
    organizations: 'organisations',
    analyze: 'analyse',
    center: 'centre',
    program: 'programme',
    behavior: 'behaviour',
    favor: 'favour',
    honor: 'honour',
    labor: 'labour',
};

const UK_TO_US_SPELLING = Object.fromEntries(
    Object.entries(US_TO_UK_SPELLING).map(([us, uk]) => [uk, us])
);

const WORDY_PHRASES = [
    { pattern: /\bdue to the fact that\b/gi, replace: 'because', note: 'Tighten wordy transition phrase.' },
    { pattern: /\bat this point in time\b/gi, replace: 'now', note: 'Replace verbose filler with "now".' },
    { pattern: /\bin order to\b/gi, replace: 'to', note: '"to" is usually tighter than "in order to".' },
    { pattern: /\bprior to\b/gi, replace: 'before', note: 'Plain language alternative: "before".' },
    { pattern: /\bsubsequent to\b/gi, replace: 'after', note: 'Plain language alternative: "after".' },
    { pattern: /\bin the event that\b/gi, replace: 'if', note: 'Concise conditional: "if".' },
];

const VOWEL_CONSONANT_EXCEPTIONS = /^(user|users|use|useful|usual|usually|university|unit|units|union|unique|uniform|euro|euros|one|once|european|utensil|utility|utilities)/i;
const SILENT_H_WORDS = /^(hour|hours|hourly|honest|honestly|honor|honour|honorable|honourable|heir|heirs)/i;

function preserveCase(source, target) {
    if (!source) return target;
    if (source.length > 1 && source === source.toUpperCase()) {
        return target.toUpperCase();
    }
    if (source[0] === source[0].toUpperCase() && target[0]) {
        return target[0].toUpperCase() + target.slice(1);
    }
    return target;
}

function stripHtmlToBlocks(html) {
    const tmp = document.createElement('div');
    tmp.innerHTML = html || '';
    const lines = [];
    const blocks = tmp.querySelectorAll('h1,h2,h3,h4,p,li,blockquote,td,th,.editorial-callout');
    if (blocks.length > 0) {
        blocks.forEach((b) => {
            const t = (b.textContent || '').replace(/\u00A0/g, ' ').trim();
            if (t) lines.push(t);
        });
    } else {
        const plain = (tmp.textContent || '').replace(/\u00A0/g, ' ').trim();
        if (plain) lines.push(plain);
    }
    return lines.join('\n');
}

function makeSnippet(text, index, length) {
    const start = Math.max(0, index - 24);
    const end = Math.min(text.length, index + length + 28);
    const prefix = start > 0 ? '...' : '';
    const suffix = end < text.length ? '...' : '';
    return {
        before: prefix + text.slice(start, index),
        match: text.slice(index, index + length),
        after: text.slice(index + length, end) + suffix,
    };
}

function lintTextString(fieldId, fieldLabel, text, locale, ignoredKeys, issues, opts = {}) {
    if (!text || !text.trim()) return;
    const isRichField = !!opts.isHtmlTarget;

    const addIssue = (ruleId, category, severity, index, length, message, replacement) => {
        const original = text.slice(index, index + length);
        const key = `${fieldId}|${ruleId}|${original.toLowerCase()}`;
        if (ignoredKeys.has(key)) return;

        issues.push({
            id: `${fieldId}_${ruleId}_${index}_${issues.length}`,
            key,
            fieldId,
            fieldLabel,
            category,
            severity,
            original,
            replacement: replacement ?? null,
            message,
            snippet: makeSnippet(text, index, length),
            isHtmlTarget: isRichField,
            canAutoFix: replacement !== null && replacement !== undefined && replacement !== original,
        });
    };

    // 1. Dictionary spelling + locale check
    const wordRegex = /\b([A-Za-z]{2,})\b/g;
    let wm;
    while ((wm = wordRegex.exec(text)) !== null) {
        const raw = wm[1];
        const lower = raw.toLowerCase();
        if (MISSPELLINGS[lower]) {
            const fix = preserveCase(raw, MISSPELLINGS[lower]);
            addIssue('typo', 'Spelling', 'error', wm.index, raw.length, `Possible misspelling: "${raw}". Did you mean "${fix}"?`, fix);
        } else if ((locale === 'en-IN' || locale === 'en-GB') && US_TO_UK_SPELLING[lower]) {
            const fix = preserveCase(raw, US_TO_UK_SPELLING[lower]);
            addIssue('locale_us', 'Locale Style', 'suggestion', wm.index, raw.length, `Uses US spelling "${raw}" in ${locale} mode. Use "${fix}"?`, fix);
        } else if (locale === 'en-US' && UK_TO_US_SPELLING[lower]) {
            const fix = preserveCase(raw, UK_TO_US_SPELLING[lower]);
            addIssue('locale_uk', 'Locale Style', 'suggestion', wm.index, raw.length, `Uses UK spelling "${raw}" in en-US mode. Use "${fix}"?`, fix);
        }
    }

    // 2. Repeated consecutive words ("the the")
    const repeatRegex = /\b([A-Za-z]{2,})\s+\1\b/gi;
    let rm;
    while ((rm = repeatRegex.exec(text)) !== null) {
        addIssue('repeat', 'Grammar', 'error', rm.index, rm[0].length, `Repeated word "${rm[1]}". Remove duplicate?`, rm[1]);
    }

    // 3. Wrong indefinite article ("a apple", "an university")
    const articleRegex = /\b(an?)\s+([A-Za-z]{2,})\b/gi;
    let am;
    while ((am = articleRegex.exec(text)) !== null) {
        const art = am[1];
        const word = am[2];
        const lowerArt = art.toLowerCase();
        const startsWithVowelSound = (/^[aeiou]/i.test(word) && !VOWEL_CONSONANT_EXCEPTIONS.test(word)) || SILENT_H_WORDS.test(word);

        if (lowerArt === 'a' && startsWithVowelSound) {
            const fix = preserveCase(art, 'an') + ' ' + word;
            addIssue('article_an', 'Grammar', 'error', am.index, am[0].length, `Use "an" before "${word}" instead of "a".`, fix);
        } else if (lowerArt === 'an' && !startsWithVowelSound && !/^[aeiou]/i.test(word)) {
            const fix = preserveCase(art, 'a') + ' ' + word;
            addIssue('article_a', 'Grammar', 'error', am.index, am[0].length, `Use "a" before "${word}" instead of "an".`, fix);
        } else if (lowerArt === 'an' && VOWEL_CONSONANT_EXCEPTIONS.test(word)) {
            const fix = preserveCase(art, 'a') + ' ' + word;
            addIssue('article_exc', 'Grammar', 'error', am.index, am[0].length, `Use "a" before "${word}" (starts with a consonant sound).`, fix);
        }
    }

    // 4. "should of / could of / would of"
    const ofRegex = /\b(should|could|would|must|might)\s+of\b/gi;
    let om;
    while ((om = ofRegex.exec(text)) !== null) {
        const fix = `${om[1]} have`;
        addIssue('modal_of', 'Grammar', 'error', om.index, om[0].length, `Replace "${om[0]}" with "${fix}".`, fix);
    }

    // 5. Standalone lowercase "i"
    const lowerIRegex = /(^|[\s(])(i)(?=[\s.,!?;:)'"])/g;
    let im;
    while ((im = lowerIRegex.exec(text)) !== null) {
        const idx = im.index + im[1].length;
        addIssue('lower_i', 'Grammar', 'error', idx, 1, 'Capitalize pronoun "I".', 'I');
    }

    // 6. Capitalization after sentence ending (". the")
    const capRegex = /([.!?]\s+)([a-z][a-z]{1,})/g;
    let cm;
    while ((cm = capRegex.exec(text)) !== null) {
        const beforeContext = text.slice(Math.max(0, cm.index - 6), cm.index + 1).toLowerCase();
        if (/(e\.g\.|i\.e\.|etc\.|vs\.)$/.test(beforeContext)) {
            continue;
        }
        const idx = cm.index + cm[1].length;
        const word = cm[2];
        const capped = word[0].toUpperCase() + word.slice(1);
        addIssue('sentence_cap', 'Grammar', 'warning', idx, word.length, `Sentence starts with lowercase "${word}". Capitalize to "${capped}"?`, capped);
    }

    // 7. Double spacing & punctuation spacing
    const spacePunctRegex = /\s+([,.;!?])(?=\s|$)/g;
    let spm;
    while ((spm = spacePunctRegex.exec(text)) !== null) {
        addIssue('space_before_punct', 'Punctuation', 'warning', spm.index, spm[0].length, `Extra space before "${spm[1]}".`, spm[1]);
    }

    const doubleSpaceRegex = /([^\s])( {2,})([^\s])/g;
    let dsm;
    while ((dsm = doubleSpaceRegex.exec(text)) !== null) {
        addIssue('double_space', 'Punctuation', 'warning', dsm.index + 1, dsm[2].length, 'Multiple consecutive spaces found.', ' ');
    }

    // 8. Wordy journalistic filler (only on body & subtitles/excerpts)
    WORDY_PHRASES.forEach((rule, idx) => {
        let wm2;
        const rx = new RegExp(rule.pattern.source, rule.pattern.flags);
        while ((wm2 = rx.exec(text)) !== null) {
            const fix = preserveCase(wm2[0], rule.replace);
            addIssue(`wordy_${idx}`, 'Clarity', 'suggestion', wm2.index, wm2[0].length, `${rule.note} Consider "${fix}".`, fix);
        }
    });

    // 9. Long sentences (> 32 words) in long-form copy
    if (opts.checkLongSentences) {
        const sentences = text.split(/(?<=[.!?])\s+/);
        let cursor = 0;
        sentences.forEach((sentence) => {
            const sTrim = sentence.trim();
            const foundAt = text.indexOf(sTrim, cursor);
            if (foundAt >= 0) {
                cursor = foundAt + sTrim.length;
                const sWords = sTrim.split(/\s+/).filter(Boolean);
                if (sWords.length > 32) {
                    const preview = sWords.slice(0, 7).join(' ') + '...';
                    addIssue(
                        'long_sentence',
                        'Readability',
                        'suggestion',
                        foundAt,
                        Math.min(48, sTrim.length),
                        `Long sentence (${sWords.length} words) starting "${preview}". Consider splitting for faster reading.`,
                        null
                    );
                }
            }
        });
    }
}

function estimateSyllables(word) {
    const clean = word.toLowerCase().replace(/[^a-z]/g, '');
    if (clean.length <= 3) return 1;
    const trimmed = clean.replace(/(?:[^laeiouy]es|ed|[^laeiouy]e)$/, '').replace(/^y/, '');
    const m = trimmed.match(/[aeiouy]{1,2}/g);
    return m ? Math.max(1, m.length) : 1;
}

export function extractOutlineFromEditor(bodyHtml, sections) {
    const items = [];
    (sections || []).forEach((s) => {
        if (s.enabled && s.placement === 'before_body' && s.title && ['key_takeaways', 'rich_text', 'metrics_grid', 'timeline', 'faq'].includes(s.type)) {
            items.push({ level: 2, text: s.title, source: 'Before Story Section' });
        }
    });

    const tmp = document.createElement('div');
    tmp.innerHTML = bodyHtml || '';
    tmp.querySelectorAll('h2, h3').forEach((node) => {
        const text = (node.textContent || '').trim();
        if (text) {
            items.push({
                level: node.tagName.toLowerCase() === 'h2' ? 2 : 3,
                text,
                source: 'Main Body',
            });
        }
    });

    (sections || []).forEach((s) => {
        if (s.enabled && (s.placement || 'after_body') === 'after_body' && s.title && ['key_takeaways', 'rich_text', 'metrics_grid', 'timeline', 'faq'].includes(s.type)) {
            items.push({ level: 2, text: s.title, source: 'After Story Section' });
        }
    });

    return items;
}

export function runLocalEditorialCheck({ title, subtitle, excerpt, bodyHtml, sections, locale, ignoredKeys }) {
    const issues = [];
    const ignored = new Set(ignoredKeys || []);
    const bodyText = stripHtmlToBlocks(bodyHtml);

    lintTextString('title', 'Headline', title || '', locale, ignored, issues);
    lintTextString('subtitle', 'Subheadline', subtitle || '', locale, ignored, issues);
    lintTextString('excerpt', 'Summary Excerpt', excerpt || '', locale, ignored, issues);
    lintTextString('body', 'Article Body', bodyText, locale, ignored, issues, { isHtmlTarget: true, checkLongSentences: true });

    (sections || []).forEach((sec, idx) => {
        if (!sec.enabled) return;
        const secNum = idx + 1;
        lintTextString(`sec:${sec.id}:title`, `Section #${secNum} Title`, sec.title || '', locale, ignored, issues);
        if (sec.type === 'quote') {
            lintTextString(`sec:${sec.id}:quote_text`, `Section #${secNum} Quote`, sec.quote_text || '', locale, ignored, issues);
        } else if (sec.type === 'rich_text' || sec.type === 'callout') {
            lintTextString(`sec:${sec.id}:body_html`, `Section #${secNum} Copy`, stripHtmlToBlocks(sec.body_html || ''), locale, ignored, issues, { isHtmlTarget: true });
        } else if (sec.type === 'cta_banner') {
            lintTextString(`sec:${sec.id}:description`, `Section #${secNum} CTA Copy`, sec.description || '', locale, ignored, issues);
        } else if (sec.type === 'key_takeaways' && Array.isArray(sec.items)) {
            sec.items.forEach((item, ii) => {
                lintTextString(`sec:${sec.id}:takeaway:${ii}`, `Section #${secNum} Point #${ii + 1}`, String(item || ''), locale, ignored, issues);
            });
        } else if (sec.type === 'faq' && Array.isArray(sec.items)) {
            sec.items.forEach((faq, fi) => {
                lintTextString(`sec:${sec.id}:faq_q:${fi}`, `Section #${secNum} FAQ Q#${fi + 1}`, faq.question || '', locale, ignored, issues);
                lintTextString(`sec:${sec.id}:faq_a:${fi}`, `Section #${secNum} FAQ A#${fi + 1}`, faq.answer || '', locale, ignored, issues);
            });
        } else if (sec.type === 'timeline' && Array.isArray(sec.items)) {
            sec.items.forEach((ev, ei) => {
                lintTextString(`sec:${sec.id}:tl_t:${ei}`, `Section #${secNum} Event #${ei + 1}`, ev.title || '', locale, ignored, issues);
                lintTextString(`sec:${sec.id}:tl_d:${ei}`, `Section #${secNum} Event #${ei + 1} Note`, ev.description || '', locale, ignored, issues);
            });
        }
    });

    // Compute readability stats over combined copy
    const combinedSectionCopy = (sections || [])
        .filter((s) => s.enabled)
        .map((s) => [s.title || '', stripHtmlToBlocks(s.body_html || ''), s.quote_text || '', s.description || ''].join(' '))
        .join(' ');
    const fullPlain = [title || '', subtitle || '', bodyText, combinedSectionCopy].join(' ').trim();
    const words = fullPlain ? fullPlain.match(/[A-Za-z0-9'\u2019-]+/g) || [] : [];
    const wordCount = words.length;
    const sentences = Math.max(1, (fullPlain.match(/[.!?]+(?=\s|$)/g) || []).length || (wordCount > 0 ? 1 : 0));
    const syllables = words.reduce((acc, w) => acc + estimateSyllables(w), 0);

    let flesch = 68;
    if (wordCount > 0) {
        flesch = Math.round(206.835 - 1.015 * (wordCount / sentences) - 84.6 * (syllables / Math.max(1, wordCount)));
        flesch = Math.max(0, Math.min(100, flesch));
    }

    let readabilityLabel = 'Balanced Editorial';
    if (wordCount < 10) readabilityLabel = 'Waiting for copy';
    else if (flesch >= 75) readabilityLabel = 'Very Clear & Accessible';
    else if (flesch >= 58) readabilityLabel = 'Standard Journalism';
    else if (flesch >= 40) readabilityLabel = 'Analytical / In-Depth';
    else readabilityLabel = 'Dense / Technical';

    const errorsCount = issues.filter((i) => i.category === 'Spelling' || i.severity === 'error').length;
    const warningCount = issues.filter((i) => i.severity === 'warning' || i.category === 'Grammar' || i.category === 'Punctuation').length;

    return {
        issues: issues.slice(0, 80),
        stats: {
            wordCount,
            sentenceCount: wordCount > 0 ? sentences : 0,
            avgSentenceWords: wordCount > 0 ? Math.round((wordCount / sentences) * 10) / 10 : 0,
            fleschScore: wordCount >= 10 ? flesch : null,
            readabilityLabel,
            errorsCount,
            warningCount,
            suggestionCount: issues.filter((i) => i.severity === 'suggestion').length,
        },
    };
}

export function replaceFirstInHtmlTextNodes(html, search, replacement) {
    if (!search || !html) return { changed: false, html };
    const container = document.createElement('div');
    container.innerHTML = html;

    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            const parent = node.parentElement;
            if (!parent) return NodeFilter.FILTER_REJECT;
            const tag = parent.tagName.toLowerCase();
            if (tag === 'script' || tag === 'style') return NodeFilter.FILTER_REJECT;
            return NodeFilter.FILTER_ACCEPT;
        },
    });

    let current;
    while ((current = walker.nextNode())) {
        const val = current.nodeValue || '';
        const idx = val.indexOf(search);
        if (idx !== -1) {
            current.nodeValue = val.slice(0, idx) + replacement + val.slice(idx + search.length);
            return { changed: true, html: container.innerHTML };
        }
    }

    return { changed: false, html };
}

export function slugifyTitle(str) {
    return String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, 180);
}

window.FmBlogStudio = {
    runLocalEditorialCheck,
    replaceFirstInHtmlTextNodes,
    extractOutlineFromEditor,
    stripHtmlToBlocks,
    slugifyTitle,
};

export function blogRichComposer(cfg) {
    return {
        postId: cfg.postId,
        isEdit: cfg.isEdit,
        studioTab: 'write',
        focusMode: false,
        mode: 'visual',
        advancedOpen: false,
        advancedTab: cfg.initialAdvancedTab || 'blocks',
        publishStatus: cfg.status || 'published',
        spellCheckEnabled: cfg.spellCheckEnabled !== false,
        liveIssueCount: 0,
        liveCheckStatus: 'idle',
        liveBreakdown: { spelling: 0, grammar: 0, style: 0 },
        writingScore: 100,
        qcFilter: 'all',
        customDictionary: loadCustomDictionary(),
        spellPopover: { visible: false, top: 0, left: 0, match: null },
        _liveMatches: [],
        _cloudMatches: [],
        _lastCloudText: '',
        _cloudTimer: null,
        _cloudAbort: null,
        _cloudCooldownUntil: 0,
        _hlTimer: null,
        _issueCursorIdx: -1,
        findOpen: false,

        get filteredQcIssues() {
            if (this.qcFilter === 'all') return this.qcIssues;
            return this.qcIssues.filter((i) => i.kind === this.qcFilter);
        },
        outlineOpen: false,
        findQuery: '',
        replaceQuery: '',

        title: cfg.title || '',
        slug: cfg.slug || '',
        slugManuallyEdited: !!(cfg.slug),
        subtitle: cfg.subtitle || '',
        excerpt: cfg.excerpt || '',
        seoTitle: cfg.seoTitle || '',
        seoDescription: cfg.seoDescription || '',
        accentColor: cfg.accentColor || (window.BrandTheme?.primary ? window.BrandTheme.primary() : '#673DE6'),
        bodyHtml: cfg.bodyHtml ?? '',
        galleryIds: cfg.galleryIds || [],
        coverPreview: cfg.coverPreview || '',
        sections: (cfg.sections || []).map((s) => ({ ...s, _collapsed: false })),
        articleSettings: cfg.settings || {},
        sectionTypes: cfg.sectionTypes || {},
        domainHost: cfg.domainHost || 'fmmedianetwork.com',

        moreToolsOpen: false,
        showStarters: !cfg.isEdit,
        slashOpen: false,
        slashItems: [
            { id: 'h2', label: 'Section Heading', hint: 'Major chapter (H2)', icon: 'type' },
            { id: 'h3', label: 'Subheading', hint: 'Smaller break (H3)', icon: 'align-left' },
            { id: 'quote', label: 'Pull Quote', hint: 'Highlight a voice', icon: 'file-text' },
            { id: 'callout', label: 'Callout Box', hint: 'Key note or tip', icon: 'info' },
            { id: 'ul', label: 'Bullet List', hint: 'Quick scannable points', icon: 'list' },
            { id: 'table', label: 'Data Table', hint: 'Compare facts cleanly', icon: 'layout-list' },
            { id: 'hr', label: 'Divider Line', hint: 'Breathing space', icon: 'align-left' },
            { id: 'media', label: 'Insert Media', hint: 'Open library picker', icon: 'image' },
        ],
        storyStarters: [
            {
                key: 'news',
                title: 'Breaking News',
                hint: 'Fast lead, key facts & quote',
                icon: 'zap',
                tone: 'bg-[#FFF0F3] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400',
                format: 'News Dispatch',
            },
            {
                key: 'explainer',
                title: 'Easy Explainer',
                hint: 'TL;DR box, chapters & FAQ',
                icon: 'book-open',
                tone: 'bg-primary-soft text-primary-ink dark:text-primary-dark-text',
                format: 'Explainer',
            },
            {
                key: 'feature',
                title: 'Visual Feature',
                hint: 'Editorial story & quote deck',
                icon: 'camera',
                tone: 'bg-[#EFF6FF] dark:bg-sky-500/15 text-[#1D4ED8] dark:text-sky-400',
                format: 'Photo Essay',
            },
            {
                key: 'data',
                title: 'Data Brief',
                hint: 'Key stats, takeaways & table',
                icon: 'bar-chart-3',
                tone: 'bg-[#ECFDF5] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400',
                format: 'Data Report',
            },
        ],
        canvasDragActive: false,

        wordCount: 0,
        charCount: 0,
        paraCount: 0,
        estimatedMinutes: 1,
        editorFontSize: (() => {
            try {
                const v = parseFloat(localStorage.getItem('fm_blog_font_size'));
                return (!Number.isNaN(v) && v >= 14 && v <= 21) ? v : 16.5;
            } catch {
                return 16.5;
            }
        })(),
        activeFormats: {
            bold: false,
            italic: false,
            underline: false,
            ul: false,
            ol: false,
            block: 'p',
        },
        bubble: {
            visible: false,
            top: 0,
            left: 0,
        },
        outlineItems: [],
        inlineUploading: false,
        inlineUploadMsg: '',
        inlineUploadError: '',
        showLibraryModal: false,
        libSearch: '',
        pendingAssetCaption: '',
        libraryAssets: [],
        showLinkModal: false,
        linkDraftUrl: 'https://',
        linkDraftText: '',

        qcIssues: [],
        qcStats: { wordCount: 0, sentenceCount: 0, avgSentenceWords: 0, fleschScore: null, readabilityLabel: 'Waiting for copy', errorsCount: 0, warningCount: 0, suggestionCount: 0 },
        ignoredQcKeys: [],
        deepChecking: false,
        deepCheckNote: '',

        localSavedLabel: '',
        hasLocalBackup: false,
        localBackupTime: '',
        _backupTimer: null,
        _qcTimer: null,
        _savedRange: null,

        sectionCatalog: [
            { type: 'key_takeaways', label: 'Key Takeaways', hint: 'Bullet TL;DR box above or below the story' },
            { type: 'rich_text', label: 'Story Chapter', hint: 'Dedicated H2 sub-chapter included in TOC' },
            { type: 'quote', label: 'Pull Quote', hint: 'Attributed highlight quote from a source' },
            { type: 'metrics_grid', label: 'Stats & Facts Grid', hint: '2-4 bold key numbers & context metrics' },
            { type: 'timeline', label: 'News Timeline', hint: 'Dated event chronology for dispatches' },
            { type: 'callout', label: 'Fact-Check Callout', hint: 'Verified notice, advisory, or urgent update' },
            { type: 'faq', label: 'FAQ Accordion', hint: 'Expandable reader Q&A section' },
            { type: 'cta_banner', label: 'Action Banner', hint: 'High-contrast banner with link CTA' },
        ],

        init() {
            if (this.$refs.visualEditor) {
                this.$refs.visualEditor.innerHTML = (this.bodyHtml && this.bodyHtml.trim() !== '')
                    ? this.bodyHtml
                    : '<p></p>';
                this.protectFiguresInEditor();
            }
            document.addEventListener('selectionchange', () => {
                if (this.mode === 'visual') {
                    this.updateActiveFormats();
                    this.updateSelectionBubble();
                }
            });
            this.updateMetrics();
            this.refreshOutline();
            if (this.spellCheckEnabled) {
                this.runProofread();
                this.scheduleLiveHighlights(30);
                this.scheduleLiveCloudCheck(600);
            }
            this.checkForLocalBackup();
        },

        clearLiveHighlights() {
            this._liveMatches = [];
            this._cloudMatches = [];
            this._lastCloudText = '';
            clearTimeout(this._cloudTimer);
            if (this._cloudAbort) {
                try { this._cloudAbort.abort(); } catch (_) {}
                this._cloudAbort = null;
            }
            this.liveIssueCount = 0;
            this.spellPopover.visible = false;
            try {
                if (typeof CSS !== 'undefined' && 'highlights' in CSS) {
                    CSS.highlights.delete('fm-spelling');
                    CSS.highlights.delete('fm-grammar');
                }
            } catch (_) {}
        },

        buildEditorTextMap() {
            const ed = this.$refs.visualEditor;
            if (!ed) return { text: '', segments: [] };
            const segments = [];
            let flat = '';
            let lastBlock = null;
            const walker = document.createTreeWalker(ed, NodeFilter.SHOW_TEXT, {
                acceptNode: (n) => {
                    if (!n.nodeValue) return NodeFilter.FILTER_REJECT;
                    const p = n.parentElement;
                    if (!p || p.closest('[data-editor-ui="remove-figure"], button, script, style, code')) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    return NodeFilter.FILTER_ACCEPT;
                },
            });
            let node;
            while ((node = walker.nextNode())) {
                const block = node.parentElement?.closest('p,h1,h2,h3,h4,li,blockquote,td,th,figcaption,.editorial-callout');
                if (lastBlock && block && block !== lastBlock && flat.length > 0 && !flat.endsWith('\n')) {
                    flat += '\n';
                }
                lastBlock = block || lastBlock;
                const start = flat.length;
                flat += node.nodeValue;
                segments.push({ node, flatStart: start, flatEnd: flat.length });
            }
            return { text: flat, segments };
        },

        scheduleLiveCloudCheck(delay = 900) {
            if (!this.spellCheckEnabled || this.mode !== 'visual' || !cfg.grammarCheckUrl) return;
            clearTimeout(this._cloudTimer);
            this._cloudTimer = setTimeout(() => this.runLiveCloudCheck(false), delay);
        },

        async runLiveCloudCheck(force = false) {
            if (!this.spellCheckEnabled || this.mode !== 'visual' || !this.$refs.visualEditor) return null;
            if (!force && Date.now() < this._cloudCooldownUntil) {
                return null;
            }
            const { text } = this.buildEditorTextMap();
            const trimmed = text.trim();
            if (trimmed.length < 3) {
                this._cloudMatches = [];
                this._lastCloudText = trimmed;
                this.liveCheckStatus = 'idle';
                this.updateLiveHighlights();
                this.runProofread();
                return [];
            }
            if (!force && trimmed === this._lastCloudText) {
                return this._cloudMatches;
            }
            this._lastCloudText = trimmed;
            this.liveCheckStatus = 'checking';

            if (this._cloudAbort) {
                try { this._cloudAbort.abort(); } catch (_) {}
            }
            this._cloudAbort = new AbortController();

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(cfg.grammarCheckUrl, {
                    method: 'POST',
                    signal: this._cloudAbort.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        text: text.slice(0, 24000),
                        language: this.articleSettings.spelling_locale || 'en-US',
                    }),
                });
                if (!res.ok) {
                    if (res.status === 429) this._cloudCooldownUntil = Date.now() + 15000;
                    this.liveCheckStatus = 'offline';
                    return null;
                }
                const data = await res.json().catch(() => null);
                if (!data || data.source !== 'languagetool' || !Array.isArray(data.matches)) {
                    if (data?.source === 'rate_limited') this._cloudCooldownUntil = Date.now() + 15000;
                    this.liveCheckStatus = 'offline';
                    return null;
                }
                this._cloudMatches = data.matches;
                this.updateLiveHighlights();
                this.runProofread();
                return data.matches;
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    this._lastCloudText = '';
                    this._cloudCooldownUntil = Date.now() + 15000;
                    this.liveCheckStatus = 'offline';
                }
                return null;
            }
        },

        isAllowedWord(word) {
            const clean = String(word || '').trim().toLowerCase().replace(/^[^a-z0-9]+|[^a-z0-9]+$/gi, '');
            if (!clean) return false;
            if (NEWSROOM_ALLOWLIST.has(clean)) return true;
            return this.customDictionary.some((w) => w.toLowerCase() === clean);
        },

        addWordToDictionary(word) {
            const clean = String(word || '').trim();
            if (!clean) return;
            if (!this.customDictionary.some((w) => w.toLowerCase() === clean.toLowerCase())) {
                this.customDictionary = [...this.customDictionary, clean].sort((a, b) => a.localeCompare(b));
                try {
                    localStorage.setItem('fm_blog_custom_dict', JSON.stringify(this.customDictionary));
                } catch (_) {}
            }
            this.updateLiveHighlights();
            this.runProofread();
            window.AppToast?.success(`Added "${clean}" to personal dictionary.`);
        },

        addWordToDictionaryFromPopover() {
            const word = this.spellPopover.match?.original;
            if (!word) return;
            this.spellPopover.visible = false;
            this.addWordToDictionary(word);
        },

        removeDictionaryWord(word) {
            this.customDictionary = this.customDictionary.filter((w) => w.toLowerCase() !== String(word || '').toLowerCase());
            try {
                localStorage.setItem('fm_blog_custom_dict', JSON.stringify(this.customDictionary));
            } catch (_) {}
            this.updateLiveHighlights();
            this.runProofread();
        },

        switchLocale(code) {
            this.articleSettings.spelling_locale = code;
            this._lastCloudText = '';
            this._cloudCooldownUntil = 0;
            this.updateLiveHighlights();
            this.runProofread();
            this.scheduleLiveCloudCheck(120);
        },

        scheduleLiveHighlights(delay = 100) {
            if (!this.spellCheckEnabled) {
                this.clearLiveHighlights();
                return;
            }
            clearTimeout(this._hlTimer);
            this._hlTimer = setTimeout(() => this.updateLiveHighlights(), delay);
        },

        updateLiveHighlights() {
            const ed = this.$refs.visualEditor;
            if (!this.spellCheckEnabled || this.mode !== 'visual' || !ed) {
                this.clearLiveHighlights();
                return;
            }

            const locale = this.articleSettings.spelling_locale || 'en-US';
            const ignored = new Set(this.ignoredQcKeys || []);
            const matches = [];
            const spellingRanges = [];
            const grammarRanges = [];
            const styleRanges = [];

            const pushMatch = (node, start, len, ruleId, category, kind, message, replacements) => {
                if (!node || !node.isConnected || len <= 0) return;
                const maxLen = (node.nodeValue || '').length;
                if (start < 0 || start + len > maxLen) return;
                const orig = node.nodeValue.slice(start, start + len);
                if (kind === 'spelling' && this.isAllowedWord(orig)) return;
                const key = `body|${ruleId}|${orig.toLowerCase()}`;
                if (ignored.has(key)) return;
                const dup = matches.some((m) => m.node === node && !(start + len <= m.start || start >= m.end));
                if (dup) return;
                const repList = Array.isArray(replacements)
                    ? replacements.filter((r) => typeof r === 'string' && r !== '' && r !== orig).slice(0, 4)
                    : (replacements && replacements !== orig ? [replacements] : []);
                const range = document.createRange();
                range.setStart(node, start);
                range.setEnd(node, start + len);
                matches.push({
                    id: `${ruleId}_${start}_${matches.length}`,
                    key,
                    node,
                    start,
                    end: start + len,
                    original: orig,
                    replacement: repList[0] || null,
                    replacements: repList,
                    category,
                    kind,
                    message,
                    range,
                });
                if (kind === 'spelling') spellingRanges.push(range);
                else if (kind === 'style') styleRanges.push(range);
                else grammarRanges.push(range);
            };

            const { text: currentFlat, segments } = this.buildEditorTextMap();

            // 1. Instant local dictionary, grammar & clarity rules (<5ms)
            for (const seg of segments) {
                const textNode = seg.node;
                const text = textNode.nodeValue || '';
                if (!text.trim()) continue;

                const wordRx = /\b([A-Za-z]{2,})\b/g;
                let wm;
                while ((wm = wordRx.exec(text)) !== null) {
                    const raw = wm[1];
                    const lower = raw.toLowerCase();
                    if (MISSPELLINGS[lower]) {
                        const fix = preserveCase(raw, MISSPELLINGS[lower]);
                        pushMatch(textNode, wm.index, raw.length, 'typo', 'Spelling', 'spelling', `Possible misspelling — did you mean "${fix}"?`, [fix]);
                    } else if ((locale === 'en-IN' || locale === 'en-GB') && US_TO_UK_SPELLING[lower]) {
                        const fix = preserveCase(raw, US_TO_UK_SPELLING[lower]);
                        pushMatch(textNode, wm.index, raw.length, 'locale_us', 'Locale Style', 'style', `Prefer "${fix}" in ${locale} English?`, [fix]);
                    } else if (locale === 'en-US' && UK_TO_US_SPELLING[lower]) {
                        const fix = preserveCase(raw, UK_TO_US_SPELLING[lower]);
                        pushMatch(textNode, wm.index, raw.length, 'locale_uk', 'Locale Style', 'style', `Prefer "${fix}" in US English?`, [fix]);
                    }
                }

                const repeatRx = /\b([A-Za-z]{2,})\s+\1\b/gi;
                let rm;
                while ((rm = repeatRx.exec(text)) !== null) {
                    pushMatch(textNode, rm.index, rm[0].length, 'repeat', 'Grammar', 'grammar', `Repeated word "${rm[1]}".`, [rm[1]]);
                }

                const artRx = /\b(an?)\s+([A-Za-z]{2,})\b/gi;
                let am;
                while ((am = artRx.exec(text)) !== null) {
                    const art = am[1];
                    const word = am[2];
                    const la = art.toLowerCase();
                    const vowelSound = (/^[aeiou]/i.test(word) && !VOWEL_CONSONANT_EXCEPTIONS.test(word)) || SILENT_H_WORDS.test(word);
                    if (la === 'a' && vowelSound) {
                        const fix = `${preserveCase(art, 'an')} ${word}`;
                        pushMatch(textNode, am.index, am[0].length, 'article_an', 'Grammar', 'grammar', `Use "an" before "${word}".`, [fix]);
                    } else if (la === 'an' && !vowelSound) {
                        const fix = `${preserveCase(art, 'a')} ${word}`;
                        pushMatch(textNode, am.index, am[0].length, 'article_a', 'Grammar', 'grammar', `Use "a" before "${word}".`, [fix]);
                    }
                }

                const ofRx = /\b(should|could|would|must|might)\s+of\b/gi;
                let om;
                while ((om = ofRx.exec(text)) !== null) {
                    const fix = `${om[1]} have`;
                    pushMatch(textNode, om.index, om[0].length, 'modal_of', 'Grammar', 'grammar', `Use "${fix}" instead of "${om[0]}".`, [fix]);
                }

                const lowerIRx = /(^|[\s(])(i)(?=[\s.,!?;:)'"])/g;
                let im;
                while ((im = lowerIRx.exec(text)) !== null) {
                    pushMatch(textNode, im.index + im[1].length, 1, 'lower_i', 'Grammar', 'grammar', 'Capitalize pronoun "I".', ['I']);
                }

                const capRx = /([.!?]\s+)([a-z][a-z]{1,})/g;
                let cm;
                while ((cm = capRx.exec(text)) !== null) {
                    const before = text.slice(Math.max(0, cm.index - 6), cm.index + 1).toLowerCase();
                    if (/(e\.g\.|i\.e\.|etc\.|vs\.)$/.test(before)) continue;
                    const idx = cm.index + cm[1].length;
                    const word = cm[2];
                    const capped = word[0].toUpperCase() + word.slice(1);
                    pushMatch(textNode, idx, word.length, 'sentence_cap', 'Grammar', 'grammar', `Start sentence with "${capped}".`, [capped]);
                }

                const spRx = /\s+([,.;!?])(?=\s|$)/g;
                let sm;
                while ((sm = spRx.exec(text)) !== null) {
                    pushMatch(textNode, sm.index, sm[0].length, 'space_before_punct', 'Punctuation', 'grammar', `Remove extra space before "${sm[1]}".`, [sm[1]]);
                }

                WORDY_PHRASES.forEach((rule, idx) => {
                    const rx = new RegExp(rule.pattern.source, rule.pattern.flags);
                    let wm2;
                    while ((wm2 = rx.exec(text)) !== null) {
                        const fix = preserveCase(wm2[0], rule.replace);
                        pushMatch(textNode, wm2.index, wm2[0].length, `wordy_${idx}`, 'Clarity', 'style', `${rule.note}`, [fix]);
                    }
                });
            }

            // 2. Full live LanguageTool spelling, grammar & style matches (up to 4 suggestions each)
            if (currentFlat.trim() === this._lastCloudText && this._cloudMatches.length > 0) {
                for (const m of this._cloudMatches) {
                    const off = Number(m.offset);
                    const len = Number(m.length);
                    if (Number.isNaN(off) || Number.isNaN(len) || len <= 0) continue;
                    const endOff = off + len;
                    const startSeg = segments.find((s) => off >= s.flatStart && off < s.flatEnd);
                    const endSeg = segments.find((s) => endOff > s.flatStart && endOff <= s.flatEnd);
                    if (!startSeg || !endSeg || startSeg !== endSeg) continue;
                    const localStart = off - startSeg.flatStart;
                    const kind = ['spelling', 'style', 'grammar'].includes(m.kind)
                        ? m.kind
                        : (String(m.issueType || '').toLowerCase() === 'misspelling' ? 'spelling' : 'grammar');
                    pushMatch(
                        startSeg.node,
                        localStart,
                        len,
                        m.ruleId || (kind === 'spelling' ? 'lt_spell' : 'lt_grammar'),
                        m.category || (kind === 'spelling' ? 'Spelling' : (kind === 'style' ? 'Style' : 'Grammar')),
                        kind,
                        m.message || m.shortMessage || (kind === 'spelling' ? 'Possible spelling mistake.' : 'Possible grammar suggestion.'),
                        Array.isArray(m.replacements) ? m.replacements : []
                    );
                }
            }

            this._liveMatches = matches;
            const breakdown = { spelling: 0, grammar: 0, style: 0 };
            matches.forEach((m) => { breakdown[m.kind] = (breakdown[m.kind] || 0) + 1; });
            this.liveBreakdown = breakdown;
            this.liveIssueCount = matches.length;
            this.writingScore = Math.max(0, Math.min(100, 100 - breakdown.spelling * 5 - breakdown.grammar * 3 - breakdown.style * 1));
            if (this.liveCheckStatus !== 'offline') {
                this.liveCheckStatus = matches.length > 0 ? 'issues' : (currentFlat.trim().length >= 3 ? 'clean' : 'idle');
            }

            try {
                if (typeof CSS !== 'undefined' && 'highlights' in CSS && typeof window.Highlight === 'function') {
                    if (spellingRanges.length > 0) CSS.highlights.set('fm-spelling', new window.Highlight(...spellingRanges));
                    else CSS.highlights.delete('fm-spelling');

                    if (grammarRanges.length > 0) CSS.highlights.set('fm-grammar', new window.Highlight(...grammarRanges));
                    else CSS.highlights.delete('fm-grammar');

                    if (styleRanges.length > 0) CSS.highlights.set('fm-style', new window.Highlight(...styleRanges));
                    else CSS.highlights.delete('fm-style');
                }
            } catch (_) {}
        },

        showPopoverForMatch(hit) {
            const wrap = this.$refs.canvasWrap;
            if (!hit || !wrap) {
                this.spellPopover.visible = false;
                return;
            }
            const rect = hit.range.getBoundingClientRect();
            const wrapRect = wrap.getBoundingClientRect();
            const rawLeft = rect.left - wrapRect.left + rect.width / 2;
            const clampedLeft = Math.max(142, Math.min(wrapRect.width - 142, rawLeft));
            this.spellPopover = {
                visible: true,
                top: Math.max(8, rect.bottom - wrapRect.top + 8),
                left: clampedLeft,
                match: hit,
            };
        },

        checkSpellPopoverAtCaret() {
            if (!this.spellCheckEnabled || this.mode !== 'visual' || !this._liveMatches.length) {
                this.spellPopover.visible = false;
                return;
            }
            const sel = window.getSelection();
            if (!sel || !sel.rangeCount || !sel.isCollapsed) {
                this.spellPopover.visible = false;
                return;
            }
            const node = sel.anchorNode;
            const offset = sel.anchorOffset;
            const hit = this._liveMatches.find((m) => m.node === node && offset >= m.start && offset <= m.end);
            if (!hit) {
                this.spellPopover.visible = false;
                return;
            }
            this.showPopoverForMatch(hit);
        },

        jumpToNextLiveIssue() {
            if (this.mode !== 'visual') this.setEditorMode('visual');
            if (!this._liveMatches.length) {
                window.AppToast?.info('No inline issues flagged in your article.');
                return;
            }
            this._issueCursorIdx = (this._issueCursorIdx + 1) % this._liveMatches.length;
            const hit = this._liveMatches[this._issueCursorIdx];
            if (!hit || !hit.node || !hit.node.isConnected) return;
            const el = hit.node.parentElement;
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            this.$nextTick(() => {
                this.showPopoverForMatch(hit);
            });
        },

        focusIssueInEditor(issue) {
            if (this.mode !== 'visual') this.setEditorMode('visual');
            const needle = (issue?.original || '').toLowerCase();
            const hit = this._liveMatches.find((m) => m.original.toLowerCase() === needle) || this._liveMatches[0];
            if (hit && hit.node && hit.node.isConnected) {
                hit.node.parentElement?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => this.showPopoverForMatch(hit), 180);
            }
        },

        applySpellPopoverFix(chosenRep = null) {
            const hit = this.spellPopover.match;
            const rep = chosenRep || hit?.replacement;
            if (!hit || !rep || !hit.node || !hit.node.isConnected) {
                this.spellPopover.visible = false;
                return;
            }
            try {
                const range = document.createRange();
                range.setStart(hit.node, hit.start);
                range.setEnd(hit.node, hit.end);
                const sel = window.getSelection();
                if (sel) {
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
                // Use native insertText so Ctrl+Z undoes the fix seamlessly!
                const inserted = document.execCommand && document.execCommand('insertText', false, rep);
                if (!inserted) {
                    const replacementNode = document.createTextNode(rep);
                    range.deleteContents();
                    range.insertNode(replacementNode);
                    if (sel) {
                        const nextRange = document.createRange();
                        nextRange.setStartAfter(replacementNode);
                        nextRange.collapse(true);
                        sel.removeAllRanges();
                        sel.addRange(nextRange);
                    }
                }
                this.spellPopover.visible = false;
                this.onVisualInput();
                this.updateLiveHighlights();
            } catch (_) {
                this.spellPopover.visible = false;
            }
        },

        ignoreSpellPopoverMatch() {
            const hit = this.spellPopover.match;
            if (!hit) return;
            if (!this.ignoredQcKeys.includes(hit.key)) {
                this.ignoredQcKeys.push(hit.key);
            }
            this.spellPopover.visible = false;
            this.updateLiveHighlights();
            this.runProofread();
        },

        saveWithStatus(nextStatus) {
            if (nextStatus) {
                this.publishStatus = nextStatus;
            }
            this.syncBeforeSubmit();
            this.$nextTick(() => {
                const form = document.getElementById('blog-studio-form');
                if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
            });
        },

        storageKey() {
            return 'fm_blog_studio_draft_' + (this.postId ? String(this.postId) : 'new');
        },

        checkForLocalBackup() {
            try {
                const raw = localStorage.getItem(this.storageKey());
                if (!raw) return;
                const parsed = JSON.parse(raw);
                if (!parsed || !parsed.savedAt) return;
                const differs = (parsed.title || '') !== this.title
                    || (parsed.bodyHtml || '') !== this.bodyHtml
                    || JSON.stringify(parsed.sections || []) !== JSON.stringify(this.sections.map(({ _collapsed, ...r }) => r));
                if (differs) {
                    this.hasLocalBackup = true;
                    this.localBackupTime = new Date(parsed.savedAt).toLocaleString();
                }
            } catch (e) {}
        },

        scheduleLocalBackup() {
            clearTimeout(this._backupTimer);
            this._backupTimer = setTimeout(() => {
                try {
                    const cleanSections = this.sections.map(({ _collapsed, ...rest }) => rest);
                    localStorage.setItem(this.storageKey(), JSON.stringify({
                        savedAt: Date.now(),
                        title: this.title,
                        slug: this.slug,
                        subtitle: this.subtitle,
                        excerpt: this.excerpt,
                        bodyHtml: this.bodyHtml,
                        sections: cleanSections,
                    }));
                    this.localSavedLabel = 'Draft saved locally';
                } catch (e) {}
            }, 700);
        },

        restoreLocalBackup() {
            try {
                const raw = localStorage.getItem(this.storageKey());
                if (!raw) return;
                const d = JSON.parse(raw);
                this.title = d.title ?? this.title;
                this.slug = d.slug ?? this.slug;
                this.subtitle = d.subtitle ?? this.subtitle;
                this.excerpt = d.excerpt ?? this.excerpt;
                this.bodyHtml = d.bodyHtml ?? this.bodyHtml;
                if (Array.isArray(d.sections)) {
                    this.sections = d.sections.map((s) => ({ ...s, _collapsed: false }));
                }
                if (this.$refs.visualEditor) {
                    this.$refs.visualEditor.innerHTML = this.bodyHtml;
                }
                this.hasLocalBackup = false;
                this.updateMetrics();
                this.refreshOutline();
                this.runProofread();
                window.AppToast?.success('Restored local browser draft.');
            } catch (e) {}
        },

        discardLocalBackup() {
            try { localStorage.removeItem(this.storageKey()); } catch (e) {}
            this.hasLocalBackup = false;
        },

        onTitleChange() {
            if (!this.slugManuallyEdited && window.FmBlogStudio) {
                this.slug = window.FmBlogStudio.slugifyTitle(this.title);
            }
            this.scheduleLocalBackup();
            this.scheduleProofread();
        },

        regenerateSlug() {
            this.slugManuallyEdited = false;
            if (window.FmBlogStudio) {
                this.slug = window.FmBlogStudio.slugifyTitle(this.title);
            }
            this.scheduleLocalBackup();
        },

        autoGenerateExcerpt() {
            if (!window.FmBlogStudio) return;
            const plain = window.FmBlogStudio.stripHtmlToBlocks(this.bodyHtml).replace(/\s+/g, ' ').trim();
            this.excerpt = plain.slice(0, 178) + (plain.length > 178 ? '...' : '');
            this.scheduleLocalBackup();
        },

        cleanHtmlForSave(rawHtml) {
            const tmp = document.createElement('div');
            tmp.innerHTML = rawHtml || '';
            tmp.querySelectorAll('[data-editor-ui]').forEach((el) => el.remove());
            tmp.querySelectorAll('[contenteditable]').forEach((el) => el.removeAttribute('contenteditable'));
            tmp.querySelectorAll('figcaption').forEach((fc) => {
                if (!(fc.textContent || '').trim()) {
                    fc.remove();
                }
            });
            return tmp.innerHTML;
        },

        protectFiguresInEditor() {
            const ed = this.$refs.visualEditor;
            if (!ed) return;

            ed.querySelectorAll('figure').forEach((fig) => {
                // Keep media non-editable so typing never happens inside or over pictures/videos
                fig.setAttribute('contenteditable', 'false');

                let cap = fig.querySelector('figcaption');
                if (!cap) {
                    cap = document.createElement('figcaption');
                    fig.appendChild(cap);
                }
                cap.setAttribute('contenteditable', 'true');

                if (!fig.querySelector('[data-editor-ui="remove-figure"]')) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('data-editor-ui', 'remove-figure');
                    btn.setAttribute('title', 'Remove media');
                    btn.setAttribute('aria-label', 'Remove media');
                    btn.className = 'sh-fig-remove';
                    btn.textContent = '×';
                    fig.appendChild(btn);
                }

                // Guarantee a real, non-collapsed paragraph immediately after every figure
                const next = fig.nextElementSibling;
                if (!next || !['P', 'H2', 'H3', 'H4', 'UL', 'OL', 'BLOCKQUOTE'].includes(next.tagName)) {
                    const p = document.createElement('p');
                    p.innerHTML = '<br>';
                    fig.insertAdjacentElement('afterend', p);
                } else if (next.tagName === 'P' && !(next.textContent || '').trim() && !next.querySelector('br,img,video')) {
                    next.innerHTML = '<br>';
                }
            });
        },

        focusParagraphAfter(node) {
            const ed = this.$refs.visualEditor;
            if (!ed || !node) return;
            let target = node.nextElementSibling;
            if (!target || target.tagName !== 'P') {
                target = document.createElement('p');
                target.innerHTML = '<br>';
                node.insertAdjacentElement('afterend', target);
            } else if (!(target.textContent || '').trim() && !target.querySelector('br')) {
                target.innerHTML = '<br>';
            }

            ed.focus();
            const range = document.createRange();
            range.setStart(target, 0);
            range.collapse(true);
            const sel = window.getSelection();
            if (sel) {
                sel.removeAllRanges();
                sel.addRange(range);
            }
            target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            this.updateActiveFormats();
        },

        handleEditorClick(event) {
            const removeBtn = event.target?.closest?.('[data-editor-ui="remove-figure"]');
            if (removeBtn) {
                event.preventDefault();
                event.stopPropagation();
                const fig = removeBtn.closest('figure');
                if (fig) {
                    const fallback = fig.nextElementSibling || fig.previousElementSibling;
                    fig.remove();
                    this.onVisualInput();
                    if (fallback && fallback.tagName === 'P') {
                        const range = document.createRange();
                        range.setStart(fallback, 0);
                        range.collapse(true);
                        const sel = window.getSelection();
                        sel?.removeAllRanges();
                        sel?.addRange(range);
                    }
                }
                return;
            }
            requestAnimationFrame(() => this.checkSpellPopoverAtCaret());
        },

        setEditorMode(nextMode) {
            if (this.mode === 'visual' && this.$refs.visualEditor) {
                this.bodyHtml = this.cleanHtmlForSave(this.$refs.visualEditor.innerHTML);
            }
            this.mode = nextMode;
            if (nextMode === 'visual') {
                this.$nextTick(() => {
                    if (this.$refs.visualEditor) {
                        this.$refs.visualEditor.innerHTML = this.bodyHtml;
                        this.protectFiguresInEditor();
                        this.scheduleLiveHighlights(30);
                    }
                });
            } else {
                this.clearLiveHighlights();
            }
            this.updateMetrics();
            this.refreshOutline();
        },

        onVisualInput() {
            if (this.$refs.visualEditor) {
                this.bodyHtml = this.cleanHtmlForSave(this.$refs.visualEditor.innerHTML);
            }
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
            if (this.spellCheckEnabled) {
                this.scheduleLiveHighlights(100);
                this.scheduleLiveCloudCheck(900);
                this.scheduleProofread();
            }
        },

        onSourceInput() {
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
            if (this.spellCheckEnabled) {
                this.scheduleLiveHighlights(100);
                this.scheduleLiveCloudCheck(900);
                this.scheduleProofread();
            }
        },

        syncBeforeSubmit() {
            if (this.mode === 'visual' && this.$refs.visualEditor) {
                this.bodyHtml = this.cleanHtmlForSave(this.$refs.visualEditor.innerHTML);
            } else {
                this.bodyHtml = this.cleanHtmlForSave(this.bodyHtml);
            }
            if (this.$refs.bodyInput) {
                this.$refs.bodyInput.value = this.bodyHtml;
            }
            if (this.$refs.sectionsJsonInput) {
                const cleanSections = this.sections.map(({ _collapsed, ...rest }) => rest);
                this.$refs.sectionsJsonInput.value = JSON.stringify(cleanSections);
            }
            try { localStorage.removeItem(this.storageKey()); } catch (e) {}
        },

        updateMetrics() {
            const tmp = document.createElement('div');
            tmp.innerHTML = this.bodyHtml || '';
            const bodyText = (tmp.textContent || tmp.innerText || '').trim();
            const sectionChunks = this.sections
                .filter((s) => s.enabled)
                .map((s) => [s.title || '', s.quote_text || '', s.description || '', (s.body_html || '').replace(/<[^>]+>/g, ' '), ...(s.items || []).map((i) => typeof i === 'string' ? i : Object.values(i || {}).join(' '))].join(' '))
                .join(' ');
            const combined = (bodyText + ' ' + sectionChunks).trim();
            const words = combined ? combined.split(/\s+/).filter(Boolean).length : 0;
            this.wordCount = words;
            this.charCount = bodyText.length;
            this.paraCount = Math.max(0, tmp.querySelectorAll('p,h2,h3,h4,li,blockquote').length);
            this.estimatedMinutes = Math.max(1, Math.ceil(words / 200));
        },

        updateActiveFormats() {
            const ed = this.$refs.visualEditor;
            const sel = window.getSelection();
            if (!ed || !sel || !sel.rangeCount || !ed.contains(sel.anchorNode)) {
                return;
            }
            try {
                const rawBlock = String(document.queryCommandValue('formatBlock') || 'p')
                    .replace(/[<>]/g, '')
                    .toLowerCase();
                this.activeFormats = {
                    bold: document.queryCommandState('bold'),
                    italic: document.queryCommandState('italic'),
                    underline: document.queryCommandState('underline'),
                    ul: document.queryCommandState('insertUnorderedList'),
                    ol: document.queryCommandState('insertOrderedList'),
                    block: ['h2', 'h3', 'h4', 'blockquote'].includes(rawBlock) ? rawBlock : 'p',
                };
            } catch (e) {}
        },

        updateSelectionBubble() {
            const ed = this.$refs.visualEditor;
            const wrap = this.$refs.canvasWrap;
            const sel = window.getSelection();
            if (!ed || !wrap || !sel || sel.isCollapsed || !sel.rangeCount || !ed.contains(sel.anchorNode) || !ed.contains(sel.focusNode)) {
                this.bubble.visible = false;
                return;
            }
            const text = sel.toString().trim();
            if (!text) {
                this.bubble.visible = false;
                return;
            }
            const rect = sel.getRangeAt(0).getBoundingClientRect();
            const wrapRect = wrap.getBoundingClientRect();
            if (!rect.width && !rect.height) {
                this.bubble.visible = false;
                return;
            }
            const rawLeft = rect.left - wrapRect.left + rect.width / 2;
            const clampedLeft = Math.max(145, Math.min(wrapRect.width - 145, rawLeft));
            this.bubble = {
                visible: true,
                top: Math.max(4, rect.top - wrapRect.top - 46),
                left: clampedLeft,
            };
        },

        setEditorZoom(delta) {
            if (delta === 0) {
                this.editorFontSize = 16.5;
            } else {
                this.editorFontSize = Math.max(14, Math.min(21, Math.round((this.editorFontSize + delta) * 2) / 2));
            }
            try { localStorage.setItem('fm_blog_font_size', String(this.editorFontSize)); } catch (e) {}
        },

        clearSelectionFormatting() {
            this.exec('removeFormat');
            this.bubble.visible = false;
        },

        copyPlainText() {
            const tmp = document.createElement('div');
            tmp.innerHTML = this.bodyHtml || '';
            const plain = (tmp.innerText || tmp.textContent || '').trim();
            if (!plain) {
                window.AppToast?.info('Nothing to copy yet.');
                return;
            }
            navigator.clipboard?.writeText(plain).then(() => {
                window.AppToast?.success('Plain text copied to clipboard.');
            }).catch(() => {
                window.AppToast?.error('Could not access clipboard.');
            });
        },

        scrollToHeading(item) {
            if (this.mode !== 'visual') this.setEditorMode('visual');
            const ed = this.$refs.visualEditor;
            if (!ed || !item?.text) return;
            const nodes = ed.querySelectorAll('h2,h3,h4');
            for (const node of nodes) {
                if ((node.textContent || '').trim() === item.text.trim()) {
                    node.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    node.focus?.();
                    break;
                }
            }
        },

        handleEditorPaste(event) {
            const html = event.clipboardData?.getData('text/html');
            const plain = event.clipboardData?.getData('text/plain') || '';
            if (!html) return;

            // Strip messy Word / Google Docs inline styles while preserving clean editorial semantics
            event.preventDefault();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const allowedTags = new Set(['P', 'BR', 'H2', 'H3', 'H4', 'STRONG', 'B', 'EM', 'I', 'U', 'MARK', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'A', 'CODE', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD']);

            const sanitize = (node) => {
                if (node.nodeType === Node.TEXT_NODE) {
                    return document.createTextNode(node.textContent || '');
                }
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return document.createTextNode('');
                }
                const tag = node.tagName.toUpperCase();
                if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'META' || tag === 'LINK') {
                    return document.createTextNode('');
                }
                if (tag === 'H1') {
                    const h2 = document.createElement('h2');
                    node.childNodes.forEach((c) => h2.appendChild(sanitize(c)));
                    return h2;
                }
                if (!allowedTags.has(tag)) {
                    const frag = document.createDocumentFragment();
                    node.childNodes.forEach((c) => frag.appendChild(sanitize(c)));
                    return frag;
                }
                const el = document.createElement(tag.toLowerCase());
                if (tag === 'A') {
                    const href = node.getAttribute('href') || '';
                    if (/^(https?:\/\/|\/)/i.test(href)) {
                        el.setAttribute('href', href);
                    }
                }
                node.childNodes.forEach((c) => el.appendChild(sanitize(c)));
                return el;
            };

            const box = document.createElement('div');
            parsed.body.childNodes.forEach((c) => box.appendChild(sanitize(c)));
            const cleanHtml = box.innerHTML.trim() || plain.replace(/\n{2,}/g, '</p><p>').replace(/\n/g, '<br>');
            this.exec('insertHTML', cleanHtml);
        },

        refreshOutline() {
            if (window.FmBlogStudio) {
                this.outlineItems = window.FmBlogStudio.extractOutlineFromEditor(this.bodyHtml, this.sections);
            }
        },

        exec(command, value = null) {
            this.$refs.visualEditor.focus();
            document.execCommand(command, false, value);
            this.onVisualInput();
        },

        formatBlock(tag) {
            this.$refs.visualEditor.focus();
            document.execCommand('formatBlock', false, '<' + tag + '>');
            this.onVisualInput();
        },

        wrapSelectionTag(tag) {
            this.$refs.visualEditor.focus();
            const sel = window.getSelection();
            const selectedText = sel ? sel.toString() : '';
            if (!selectedText) {
                this.exec('insertHTML', `<${tag}>highlighted text</${tag}>`);
                return;
            }
            const safeText = selectedText.replace(/</g, '&lt;').replace(/>/g, '&gt;');
            this.exec('insertHTML', `<${tag}>${safeText}</${tag}>`);
        },

        insertQuote() {
            this.exec('insertHTML', '<blockquote><p>Add pull quote or key statement from the dispatch...</p></blockquote><p></p>');
        },

        insertCallout() {
            this.exec('insertHTML', '<div class="editorial-callout"><strong>Key Takeaway:</strong> Add verified highlights or quick context readers should know.</div><p></p>');
        },

        insertTable() {
            this.exec('insertHTML', '<table><thead><tr><th>Metric / Item</th><th>Current</th><th>Notes</th></tr></thead><tbody><tr><td>Row 1</td><td>Value</td><td>Details</td></tr><tr><td>Row 2</td><td>Value</td><td>Details</td></tr></tbody></table><p></p>');
        },

        openLinkModal() {
            const sel = window.getSelection();
            this._savedRange = (sel && sel.rangeCount > 0) ? sel.getRangeAt(0).cloneRange() : null;
            this.linkDraftText = sel ? sel.toString().trim() : '';
            this.linkDraftUrl = 'https://';
            this.showLinkModal = true;
        },

        confirmInsertLink() {
            const url = (this.linkDraftUrl || '').trim();
            if (!url || !(/^(https?:\/\/|\/)/i.test(url))) {
                window.AppToast?.error('Please enter a valid https:// or / relative URL.');
                return;
            }
            this.showLinkModal = false;
            this.$nextTick(() => {
                this.$refs.visualEditor.focus();
                const sel = window.getSelection();
                if (this._savedRange && sel) {
                    sel.removeAllRanges();
                    sel.addRange(this._savedRange);
                }
                const selected = sel ? sel.toString().trim() : '';
                if (selected && !this.linkDraftText) {
                    this.exec('createLink', url);
                } else {
                    const label = (this.linkDraftText || url).replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    const safeUrl = url.replace(/"/g, '&quot;');
                    this.exec('insertHTML', `<a href="${safeUrl}" target="_blank" rel="noopener noreferrer">${label}</a>`);
                }
            });
        },

        replaceNextInBody() {
            if (!this.findQuery || !window.FmBlogStudio) return;
            if (this.mode === 'source') {
                const idx = this.bodyHtml.indexOf(this.findQuery);
                if (idx === -1) {
                    window.AppToast?.info('Text not found in HTML source.');
                    return;
                }
                this.bodyHtml = this.bodyHtml.slice(0, idx) + (this.replaceQuery || '') + this.bodyHtml.slice(idx + this.findQuery.length);
                this.updateMetrics();
                return;
            }
            if (this.$refs.visualEditor) {
                this.bodyHtml = this.$refs.visualEditor.innerHTML;
            }
            const res = window.FmBlogStudio.replaceFirstInHtmlTextNodes(this.bodyHtml, this.findQuery, this.replaceQuery || '');
            if (!res.changed) {
                window.AppToast?.info('Text not found in visible copy.');
                return;
            }
            this.bodyHtml = res.html;
            if (this.$refs.visualEditor) {
                this.$refs.visualEditor.innerHTML = this.bodyHtml;
                this.protectFiguresInEditor();
            }
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
        },

        replaceAllInBody() {
            if (!this.findQuery || !window.FmBlogStudio) return;
            let count = 0;
            if (this.mode === 'source') {
                while (this.bodyHtml.includes(this.findQuery) && count < 200) {
                    this.bodyHtml = this.bodyHtml.replace(this.findQuery, this.replaceQuery || '');
                    count++;
                }
            } else {
                if (this.$refs.visualEditor) {
                    this.bodyHtml = this.$refs.visualEditor.innerHTML;
                }
                while (count < 200) {
                    const res = window.FmBlogStudio.replaceFirstInHtmlTextNodes(this.bodyHtml, this.findQuery, this.replaceQuery || '');
                    if (!res.changed) break;
                    this.bodyHtml = res.html;
                    count++;
                }
                if (this.$refs.visualEditor) {
                    this.$refs.visualEditor.innerHTML = this.bodyHtml;
                }
            }
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
            window.AppToast?.success(`Replaced ${count} occurrence(s).`);
        },

        createSectionObject(type) {
            const id = 'sec_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6);
            const defaults = {
                key_takeaways: { id, type, title: 'Key Takeaways at a Glance', placement: 'before_body', enabled: true, _collapsed: false, items: ['Highlight one verified finding here...', 'Summarize reader impact in one clear sentence.'] },
                rich_text: { id, type, title: 'Deep-Dive Chapter', placement: 'after_body', enabled: true, _collapsed: false, body_html: '<p>Write this independent chapter with full editorial context...</p>' },
                quote: { id, type, title: '', placement: 'after_body', enabled: true, _collapsed: false, quote_text: 'Enter a compelling verbatim statement from an interview or primary source.', author_name: '', author_role: '' },
                metrics_grid: { id, type, title: 'By the Numbers', placement: 'after_body', enabled: true, _collapsed: false, items: [{ value: '84%', label: 'Adoption Rate', note: 'Verified Q4 survey benchmark' }, { value: '24/7', label: 'Uptime Coverage', note: 'Across regional hubs' }] },
                timeline: { id, type, title: 'How Events Unfolded', placement: 'after_body', enabled: true, _collapsed: false, items: [{ date: 'Phase 1', title: 'Initial Rollout', description: 'Describe the milestone event and verified outcome.' }] },
                callout: { id, type, title: 'Fact-Check & Methodology', placement: 'after_body', enabled: true, _collapsed: false, tone: 'verified', body_html: '<p>All figures and timelines in this dispatch were cross-verified with official public records.</p>' },
                faq: { id, type, title: 'Frequently Asked Questions', placement: 'after_body', enabled: true, _collapsed: false, items: [{ question: 'What does this development mean for readers?', answer: 'Provide a concise, authoritative explanation here.' }] },
                cta_banner: { id, type, title: 'Explore Related Coverage', placement: 'after_body', enabled: true, _collapsed: false, description: 'Watch our video documentary or browse original studio dispatches on this topic.', button_label: 'Watch Originals', button_url: '/videos' },
            };
            return defaults[type] || defaults.rich_text;
        },

        addSection(type) {
            this.sections.push(this.createSectionObject(type));
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
            this.$nextTick(() => window.initLucide?.());
        },

        applySectionPack(pack) {
            const map = {
                investigation: ['key_takeaways', 'timeline', 'callout'],
                explainer: ['key_takeaways', 'faq', 'cta_banner'],
                data: ['key_takeaways', 'metrics_grid', 'quote'],
            };
            (map[pack] || []).forEach((t) => this.sections.push(this.createSectionObject(t)));
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
            window.AppToast?.success('Added starter editorial sections pack.');
        },

        moveSection(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.sections.length) return;
            const copy = [...this.sections];
            const [moved] = copy.splice(index, 1);
            copy.splice(target, 0, moved);
            this.sections = copy;
            this.refreshOutline();
            this.scheduleLocalBackup();
        },

        duplicateSection(index) {
            const orig = JSON.parse(JSON.stringify(this.sections[index]));
            orig.id = 'sec_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6);
            orig.title = orig.title ? (orig.title + ' (Copy)') : '';
            orig._collapsed = false;
            this.sections.splice(index + 1, 0, orig);
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
        },

        removeSection(index) {
            this.sections.splice(index, 1);
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
        },

        summarizeSection(sec) {
            if (sec.type === 'quote') return sec.quote_text || 'Pull quote block';
            if (sec.type === 'cta_banner') return sec.description || 'Action CTA banner';
            if (sec.type === 'rich_text' || sec.type === 'callout') return (sec.body_html || '').replace(/<[^>]+>/g, ' ').trim();
            if (Array.isArray(sec.items)) return sec.items.length + ' item(s) configured';
            return '';
        },

        scheduleProofread() {
            clearTimeout(this._qcTimer);
            this._qcTimer = setTimeout(() => this.runProofread(), 500);
        },

        runProofread() {
            if (!window.FmBlogStudio) return;
            const res = window.FmBlogStudio.runLocalEditorialCheck({
                title: this.title,
                subtitle: this.subtitle,
                excerpt: this.excerpt,
                bodyHtml: this.bodyHtml,
                sections: this.sections,
                locale: this.articleSettings.spelling_locale || 'en-IN',
                ignoredKeys: this.ignoredQcKeys,
            });

            const localFiltered = res.issues
                .filter((i) => !(i.category === 'Spelling' && this.isAllowedWord(i.original)))
                .map((i) => {
                    const kind = i.category === 'Spelling'
                        ? 'spelling'
                        : (['Clarity', 'Locale Style', 'Readability'].includes(i.category) ? 'style' : 'grammar');
                    return {
                        ...i,
                        kind,
                        replacements: i.replacement ? [i.replacement] : [],
                    };
                });

            // Merge live LanguageTool cloud matches cleanly so inline underlines and panel stay 100% synced
            const seen = new Set(localFiltered.map((i) => i.original.toLowerCase()));
            const merged = [...localFiltered];
            (this._cloudMatches || []).forEach((m, idx) => {
                const orig = (m.contextText || '').slice(m.contextOffset, m.contextOffset + m.contextLength);
                if (!orig || seen.has(orig.toLowerCase())) return;
                const kind = ['spelling', 'style', 'grammar'].includes(m.kind)
                    ? m.kind
                    : (String(m.issueType || '').toLowerCase() === 'misspelling' ? 'spelling' : 'grammar');
                if (kind === 'spelling' && this.isAllowedWord(orig)) return;
                const key = `body|${m.ruleId || kind}|${orig.toLowerCase()}`;
                if (this.ignoredQcKeys.includes(key)) return;
                const reps = Array.isArray(m.replacements) ? m.replacements.slice(0, 4) : [];
                seen.add(orig.toLowerCase());
                merged.push({
                    id: `lt_${idx}_${orig}`,
                    key,
                    fieldId: 'body',
                    fieldLabel: 'Article Body',
                    category: m.category || (kind === 'spelling' ? 'Spelling' : (kind === 'style' ? 'Style' : 'Grammar')),
                    kind,
                    severity: kind === 'spelling' ? 'error' : (kind === 'style' ? 'suggestion' : 'warning'),
                    original: orig,
                    replacement: reps[0] || null,
                    replacements: reps,
                    message: m.message || m.shortMessage || 'Suggested edit.',
                    snippet: {
                        before: (m.contextText || '').slice(0, m.contextOffset),
                        match: orig,
                        after: (m.contextText || '').slice(m.contextOffset + m.contextLength),
                    },
                    isHtmlTarget: true,
                    canAutoFix: reps.length > 0 && reps[0] !== orig,
                });
            });

            this.qcIssues = merged;
            this.qcStats = res.stats;
        },

        async runDeepGrammarCheck() {
            this.deepChecking = true;
            this.deepCheckNote = '';
            this._cloudCooldownUntil = 0;
            try {
                const matches = await this.runLiveCloudCheck(true);
                if (matches === null) {
                    this.deepCheckNote = 'LanguageTool is temporarily unavailable — showing instant local checks.';
                } else {
                    const count = this.qcIssues.length;
                    this.deepCheckNote = count > 0
                        ? `Full scan complete — ${count} suggestion(s) highlighted inline.`
                        : 'Full scan complete — no spelling or grammar issues found.';
                }
            } finally {
                this.deepChecking = false;
            }
        },

        applyQcFix(issue, chosenReplacement = null) {
            const rep = chosenReplacement || issue.replacement;
            if (!rep) return;
            const search = issue.original;
            let changed = false;

            const replaceOnePlain = (val) => {
                if (!val || !val.includes(search)) return { val, ok: false };
                return { val: val.replace(search, rep), ok: true };
            };

            if (issue.fieldId === 'title' || issue.fieldId === 'cloud_guess') {
                const r = replaceOnePlain(this.title);
                if (r.ok) { this.title = r.val; changed = true; }
            }
            if (!changed && (issue.fieldId === 'subtitle' || issue.fieldId === 'cloud_guess')) {
                const r = replaceOnePlain(this.subtitle);
                if (r.ok) { this.subtitle = r.val; changed = true; }
            }
            if (!changed && (issue.fieldId === 'excerpt' || issue.fieldId === 'cloud_guess')) {
                const r = replaceOnePlain(this.excerpt);
                if (r.ok) { this.excerpt = r.val; changed = true; }
            }
            if (!changed && (issue.fieldId === 'body' || issue.fieldId === 'cloud_guess') && window.FmBlogStudio) {
                const htmlRes = window.FmBlogStudio.replaceFirstInHtmlTextNodes(this.bodyHtml, search, rep);
                if (htmlRes.changed) {
                    this.bodyHtml = htmlRes.html;
                    if (this.$refs.visualEditor && this.mode === 'visual') {
                        this.$refs.visualEditor.innerHTML = this.bodyHtml;
                    }
                    changed = true;
                }
            }
            if (!changed && issue.fieldId.startsWith('sec:')) {
                const parts = issue.fieldId.split(':');
                const sec = this.sections.find((s) => s.id === parts[1]);
                if (sec) {
                    const field = parts[2];
                    const subIdx = parts[3] !== undefined ? parseInt(parts[3], 10) : null;
                    if (field === 'title' || field === 'quote_text' || field === 'description') {
                        const r = replaceOnePlain(sec[field]);
                        if (r.ok) { sec[field] = r.val; changed = true; }
                    } else if (field === 'body_html' && window.FmBlogStudio) {
                        const htmlRes = window.FmBlogStudio.replaceFirstInHtmlTextNodes(sec.body_html || '', search, rep);
                        if (htmlRes.changed) { sec.body_html = htmlRes.html; changed = true; }
                    } else if (field === 'takeaway' && subIdx !== null) {
                        const r = replaceOnePlain(sec.items[subIdx]);
                        if (r.ok) { sec.items[subIdx] = r.val; changed = true; }
                    } else if (field === 'faq_q' && subIdx !== null) {
                        const r = replaceOnePlain(sec.items[subIdx].question);
                        if (r.ok) { sec.items[subIdx].question = r.val; changed = true; }
                    } else if (field === 'faq_a' && subIdx !== null) {
                        const r = replaceOnePlain(sec.items[subIdx].answer);
                        if (r.ok) { sec.items[subIdx].answer = r.val; changed = true; }
                    } else if (field === 'tl_t' && subIdx !== null) {
                        const r = replaceOnePlain(sec.items[subIdx].title);
                        if (r.ok) { sec.items[subIdx].title = r.val; changed = true; }
                    } else if (field === 'tl_d' && subIdx !== null) {
                        const r = replaceOnePlain(sec.items[subIdx].description);
                        if (r.ok) { sec.items[subIdx].description = r.val; changed = true; }
                    }
                }
            }

            if (changed) {
                this.updateMetrics();
                this.refreshOutline();
                this.scheduleLocalBackup();
                this.runProofread();
                this.scheduleLiveHighlights(10);
                window.AppToast?.success(`Updated "${search}" → "${rep}".`);
            }
        },

        fixAllSafeIssues() {
            const autoFixable = this.qcIssues.filter((i) => i.canAutoFix && i.kind === 'spelling');
            let fixed = 0;
            autoFixable.forEach((issue) => {
                this.applyQcFix(issue);
                fixed++;
            });
            if (fixed > 0) {
                window.AppToast?.success(`Fixed ${fixed} spelling issue(s).`);
            }
        },

        ignoreQcIssue(issue) {
            if (!this.ignoredQcKeys.includes(issue.key)) {
                this.ignoredQcKeys.push(issue.key);
            }
            this.qcIssues = this.qcIssues.filter((i) => i.id !== issue.id);
            this.scheduleLiveHighlights(10);
        },

        insertAssetIntoBody(asset, customCaption = '') {
            if (this.mode !== 'visual') {
                this.setEditorMode('visual');
            }
            this.$nextTick(() => {
                const ed = this.$refs.visualEditor;
                if (!ed) return;

                const caption = (customCaption || asset.alt_text || '').trim();
                const fig = document.createElement('figure');
                fig.setAttribute('contenteditable', 'false');

                if (asset.is_video) {
                    const video = document.createElement('video');
                    video.src = asset.url;
                    video.controls = true;
                    video.setAttribute('playsinline', '');
                    fig.appendChild(video);
                } else {
                    const img = document.createElement('img');
                    img.src = asset.url;
                    img.alt = asset.alt_text || asset.original_name || '';
                    fig.appendChild(img);
                }

                const fc = document.createElement('figcaption');
                fc.setAttribute('contenteditable', 'true');
                fc.textContent = caption;
                fig.appendChild(fc);

                // Always insert figure as a top-level block right after the current paragraph
                let anchorBlock = null;
                const sel = window.getSelection();
                if (sel && sel.rangeCount > 0 && ed.contains(sel.anchorNode)) {
                    let cur = sel.anchorNode.nodeType === Node.ELEMENT_NODE
                        ? sel.anchorNode
                        : sel.anchorNode.parentElement;
                    while (cur && cur.parentElement !== ed) {
                        cur = cur.parentElement;
                    }
                    if (cur && cur.parentElement === ed) {
                        anchorBlock = cur;
                    }
                }

                const afterP = document.createElement('p');
                afterP.innerHTML = '<br>';

                if (anchorBlock) {
                    const isEmptyP = anchorBlock.tagName === 'P' && !(anchorBlock.textContent || '').trim() && !anchorBlock.querySelector('img,video,figure');
                    if (isEmptyP) {
                        anchorBlock.replaceWith(fig);
                    } else {
                        anchorBlock.insertAdjacentElement('afterend', fig);
                    }
                } else {
                    ed.appendChild(fig);
                }
                fig.insertAdjacentElement('afterend', afterP);

                this.protectFiguresInEditor();
                this.onVisualInput();
                this.focusParagraphAfter(fig);
            });

            this.showLibraryModal = false;
            this.pendingAssetCaption = '';
        },

        async uploadInlineMedia(inputEl) {
            const file = inputEl.files && inputEl.files[0];
            if (!file) return;

            this.inlineUploadMsg = '';
            this.inlineUploadError = '';

            const allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'mp4', 'mov', 'webm', 'm4v', 'ogg', 'ogv'];
            const mimeExtMap = {
                'image/jpeg': 'jpg',
                'image/png': 'png',
                'image/webp': 'webp',
                'image/gif': 'gif',
                'image/avif': 'avif',
                'video/mp4': 'mp4',
                'video/quicktime': 'mov',
                'video/webm': 'webm',
                'video/ogg': 'ogg',
            };
            const nameParts = String(file.name || '').split('.');
            let ext = nameParts.length > 1 ? nameParts.pop().toLowerCase() : '';
            let uploadFile = file;

            if (!ext && mimeExtMap[file.type]) {
                ext = mimeExtMap[file.type];
                uploadFile = new File([file], `inline-media.${ext}`, { type: file.type });
            }

            if (!allowedExts.includes(ext)) {
                this.inlineUploadError = `Unsupported format (.${ext || 'unknown'}). Use JPG, PNG, WebP, GIF, AVIF, MP4, MOV, or WebM.`;
                window.AppToast?.error(this.inlineUploadError);
                inputEl.value = '';
                return;
            }

            if (file.size > 40 * 1024 * 1024) {
                this.inlineUploadError = 'Inline upload limit is 40 MB. For larger videos, upload in the Media Library first and click Library to insert.';
                window.AppToast?.error(this.inlineUploadError);
                inputEl.value = '';
                return;
            }

            this.inlineUploading = true;
            const formData = new FormData();
            formData.append('files[]', uploadFile);
            formData.append('tags', 'blog-inline');
            formData.append('asset_kind', 'auto');

            try {
                const res = await fetch(cfg.mediaUploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.assets && data.assets.length) {
                    this.insertAssetIntoBody(data.assets[0]);
                    this.inlineUploadMsg = 'Media uploaded and inserted into article body.';
                    window.AppToast?.success('Inline media uploaded & inserted.');
                } else {
                    const firstFieldErr = data?.errors
                        ? Object.values(data.errors).flat()[0]
                        : null;
                    this.inlineUploadError = firstFieldErr || data?.message || `Upload rejected (HTTP ${res.status}).`;
                    window.AppToast?.error(this.inlineUploadError);
                }
            } catch (e) {
                this.inlineUploadError = 'Failed uploading media file. Please check your connection and try again.';
                window.AppToast?.error(this.inlineUploadError);
            } finally {
                this.inlineUploading = false;
                inputEl.value = '';
            }
        },

        async loadLibrary() {
            try {
                const q = encodeURIComponent(this.libSearch || '');
                const res = await fetch(`${cfg.mediaListUrl}?search=${q}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    this.libraryAssets = await res.json();
                }
            } catch (e) {}
        },

        openLibraryInsert() {
            this.showLibraryModal = true;
            this.loadLibrary();
        },

        previewCoverFile(inputEl) {
            const file = inputEl.files && inputEl.files[0];
            if (file && file.type.startsWith('image/')) {
                this.coverPreview = URL.createObjectURL(file);
            }
        },

        clearCoverPreview() {
            this.coverPreview = '';
            const input = document.getElementById('blog_cover_file');
            if (input) input.value = '';
        },

        nextStep() {
            const order = ['write', 'sections', 'qc', 'design'];
            const idx = order.indexOf(this.studioTab);
            if (idx >= 0 && idx < order.length - 1) {
                this.studioTab = order[idx + 1];
                if (this.studioTab === 'qc') this.runProofread();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        prevStep() {
            const order = ['write', 'sections', 'qc', 'design'];
            const idx = order.indexOf(this.studioTab);
            if (idx > 0) {
                this.studioTab = order[idx - 1];
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        stepComplete(stepKey) {
            if (stepKey === 'write') {
                return this.title.trim().length >= 8 && this.wordCount >= 40;
            }
            if (stepKey === 'sections') {
                return this.sections.some((s) => s.enabled);
            }
            if (stepKey === 'qc') {
                return this.qcIssues.filter((i) => i.severity === 'error').length === 0 && this.wordCount >= 20;
            }
            if (stepKey === 'design') {
                return (this.seoDescription || this.excerpt).trim().length >= 30;
            }
            return false;
        },

        readinessItems() {
            return [
                { key: 'title', label: 'Compelling headline', done: this.title.trim().length >= 10, tab: 'write' },
                { key: 'excerpt', label: 'Short summary', done: this.excerpt.trim().length >= 25, tab: 'write' },
                { key: 'words', label: 'At least 120 words', done: this.wordCount >= 120, tab: 'write' },
                { key: 'cover', label: 'Cover photo added', done: !!this.coverPreview, tab: 'write' },
                { key: 'qc', label: 'Zero spelling errors', done: this.qcStats.errorsCount === 0 && this.wordCount >= 15, tab: 'qc' },
                { key: 'seo', label: 'Search snippet ready', done: (this.seoDescription || this.excerpt).trim().length >= 40, tab: 'design' },
            ];
        },

        readinessScore() {
            const items = this.readinessItems();
            const done = items.filter((i) => i.done).length;
            return Math.round((done / items.length) * 100);
        },

        milestoneLabel() {
            if (this.wordCount === 0) return 'Blank canvas';
            if (this.wordCount < 50) return 'Great opening!';
            if (this.wordCount < 150) return 'Building momentum';
            if (this.wordCount < 350) return 'Solid story draft';
            if (this.wordCount < 700) return 'Feature-length ready';
            return 'Deep-dive masterpiece';
        },

        applyStarter(key) {
            if (this.wordCount > 40 && !window.confirm('Replace your current editor text with this starter template?')) {
                return;
            }

            const templates = {
                news: {
                    subtitle: 'Key developments confirmed so far, with context on what happens next.',
                    excerpt: 'A concise breakdown of the latest update, verified facts, and what readers should watch next.',
                    body: '<p><strong>LEAD —</strong> State the single most important fact in one clear sentence (who, what, when, and where).</p><h2>What happened</h2><p>Share the confirmed timeline and verified details from primary sources.</p><blockquote>"Add a sharp direct quote from an eyewitness, official, or desk editor here."</blockquote><h2>What happens next</h2><p>Explain the immediate impact and upcoming dates readers should keep on their radar.</p>',
                    pack: 'investigation',
                },
                explainer: {
                    subtitle: 'Everything you need to know in plain language — no jargon required.',
                    excerpt: 'A clear, reader-friendly guide breaking down the topic step by step.',
                    body: '<p>Start with why this topic matters to everyday readers in two short sentences.</p><h2>The short version</h2><p>Summarize the core idea so anyone skimming understands it in ten seconds.</p><h2>How it works</h2><ul><li><strong>First point:</strong> Keep each bullet crisp and focused.</li><li><strong>Second point:</strong> Use everyday examples where helpful.</li><li><strong>Third point:</strong> Link to official sources for deeper reading.</li></ul><h2>Why it matters now</h2><p>Close with practical takeaways your audience can remember and share.</p>',
                    pack: 'explainer',
                },
                feature: {
                    subtitle: 'A closer look from the ground, told through voices and moments.',
                    excerpt: 'An in-depth editorial feature exploring the people and details behind the headline.',
                    body: '<p>Open with a vivid scene, moment, or striking detail that pulls the reader straight into the story.</p><h2>Setting the scene</h2><p>Introduce the core setting, tension, or question driving the piece.</p><blockquote>"Let a memorable human voice carry the heart of the story."</blockquote><h2>The bigger picture</h2><p>Zoom out to connect this story with wider shifts readers care about.</p>',
                    pack: null,
                },
                data: {
                    subtitle: 'Numbers, trends, and context distilled into a fast visual read.',
                    excerpt: 'Key statistics and takeaways explaining what the latest numbers actually show.',
                    body: '<p>Open with the headline number and what changed compared to last period.</p><h2>What stands out in the data</h2><p>Highlight the two or three patterns that surprised your reporting team.</p><table><thead><tr><th>Metric</th><th>Current</th><th>Change</th></tr></thead><tbody><tr><td>Key Indicator A</td><td>00%</td><td>+0%</td></tr><tr><td>Key Indicator B</td><td>00%</td><td>+0%</td></tr></tbody></table><h2>Bottom line</h2><p>Translate the numbers into one clear takeaway readers can use.</p>',
                    pack: 'data',
                },
            };

            const tpl = templates[key];
            if (!tpl) return;

            this.subtitle = this.subtitle.trim() ? this.subtitle : tpl.subtitle;
            this.excerpt = this.excerpt.trim() ? this.excerpt : tpl.excerpt;
            this.bodyHtml = tpl.body;
            if (this.$refs.visualEditor) {
                this.$refs.visualEditor.innerHTML = this.bodyHtml;
                this.protectFiguresInEditor();
            }
            if (tpl.pack && typeof this.applySectionPack === 'function') {
                this.applySectionPack(tpl.pack);
            }
            this.showStarters = false;
            this.updateMetrics();
            this.refreshOutline();
            this.scheduleLocalBackup();
            this.runProofread();
            window.AppToast?.success('Starter outline loaded! Just fill in your story.');
        },

        handleEditorKeydown(event) {
            // Pressing Enter inside a figure caption jumps cleanly to a paragraph below the image/video
            const selForCap = window.getSelection();
            const capEl = selForCap?.anchorNode?.nodeType === Node.ELEMENT_NODE
                ? selForCap.anchorNode.closest?.('figcaption')
                : selForCap?.anchorNode?.parentElement?.closest?.('figcaption');
            if (event.key === 'Enter' && capEl) {
                event.preventDefault();
                const fig = capEl.closest('figure');
                if (fig) {
                    this.focusParagraphAfter(fig);
                    this.onVisualInput();
                }
                return;
            }
            if (event.key === 'Escape' && (this.slashOpen || this.bubble.visible)) {
                this.slashOpen = false;
                this.bubble.visible = false;
                return;
            }
            const mod = event.ctrlKey || event.metaKey;
            if (mod && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                this.openLinkModal();
                return;
            }
            if (mod && event.key.toLowerCase() === 's') {
                event.preventDefault();
                this.scheduleLocalBackup();
                window.AppToast?.success('Draft saved locally.');
                return;
            }
            if (mod && event.shiftKey && event.key === '.') {
                event.preventDefault();
                this.jumpToNextLiveIssue();
                return;
            }
            if (mod && event.shiftKey && event.key.toLowerCase() === 'h') {
                event.preventDefault();
                this.wrapSelectionTag('mark');
                return;
            }
            if (event.altKey && ['1', '2', '3'].includes(event.key)) {
                event.preventDefault();
                this.formatBlock(event.key === '1' ? 'h2' : (event.key === '2' ? 'h3' : 'p'));
                return;
            }
            if (event.key === '/' && this.mode === 'visual' && !mod) {
                const sel = window.getSelection();
                const nodeText = sel?.anchorNode?.textContent || '';
                if (nodeText.trim() === '') {
                    setTimeout(() => {
                        try {
                            const s = window.getSelection();
                            if (s && s.rangeCount > 0) {
                                this._savedRange = s.getRangeAt(0).cloneRange();
                            }
                        } catch (e) {}
                        this.slashOpen = true;
                    }, 10);
                }
            }
        },

        insertSlashBlock(id) {
            this.slashOpen = false;
            if (this.mode !== 'visual') this.setEditorMode('visual');
            // Strip lone trailing "/" from the active empty line if present
            try {
                const sel = window.getSelection();
                if (sel && sel.anchorNode && sel.anchorNode.nodeType === Node.TEXT_NODE && sel.anchorNode.textContent.trim() === '/') {
                    sel.anchorNode.textContent = '';
                }
            } catch (e) {}

            if (id === 'h2') this.formatBlock('h2');
            else if (id === 'h3') this.formatBlock('h3');
            else if (id === 'quote') this.insertQuote();
            else if (id === 'callout') this.insertCallout();
            else if (id === 'ul') this.exec('insertUnorderedList');
            else if (id === 'table') this.insertTable();
            else if (id === 'hr') this.exec('insertHorizontalRule');
            else if (id === 'media') this.openLibraryInsert();
        },

        handleCanvasDrop(event) {
            this.canvasDragActive = false;
            const file = event.dataTransfer?.files?.[0];
            if (file && (file.type.startsWith('image/') || file.type.startsWith('video/'))) {
                this.uploadInlineMedia({ files: [file], value: '' });
            }
        }
    };
}

window.blogRichComposer = blogRichComposer;
if (window.Alpine && typeof window.Alpine.data === 'function') {
    window.Alpine.data('blogRichComposer', blogRichComposer);
} else {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('blogRichComposer', blogRichComposer);
    });
}
