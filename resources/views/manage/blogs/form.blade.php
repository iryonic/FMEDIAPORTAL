@extends('layouts.app')

@push('head_scripts')
    @vite(['resources/js/blog-editor-studio.js'])
@endpush

@php
    $isEdit = !is_null($blog);
    $formAction = $isEdit ? route('manage.blogs.update', $blog) : route('manage.blogs.store');
    $initialCover = $blog?->resolved_cover_url ?? '';
    $initialTags = old('tags_input', is_array($blog?->tags) ? implode(', ', $blog->tags) : '');
    $initialGalleryIds = collect(old('gallery_media_ids', $blog?->gallery_media_ids ?? []))->map(fn ($id) => (string) $id)->values()->all();
    $initialSections = is_string(old('content_sections_json'))
        ? (json_decode(old('content_sections_json'), true) ?: [])
        : old('content_sections_json', $blog?->resolved_sections ?? []);

    $baseSettings = $blog ? $blog->resolved_settings : \App\Models\BlogPost::defaultArticleSettings();
    $initialSettings = array_merge($baseSettings, is_array(old('article_settings')) ? old('article_settings') : []);

    $statusSelectOpts = $canPublish
        ? ['published' => 'Published on /blogs', 'draft' => 'Draft (internal)']
        : ['draft' => 'Draft (internal)'];

    $formatSelectOpts = [];
    foreach ($formats as $fmt) { $formatSelectOpts[$fmt] = $fmt; }

    $catSelectOpts = ['' => 'Editorial (uncategorized)'];
    foreach ($categories as $cat) { $catSelectOpts[(string) $cat->id] = $cat->name; }

    $layoutSelectOpts = $layouts;

    $coverAssetOpts = ['' => 'None (use file upload or URL)'];
    foreach ($mediaAssets as $m) { $coverAssetOpts[(string) $m->id] = $m->original_name; }

    $videoAssetOpts = ['' => 'None (pick uploaded or external video)'];
    foreach ($videoAssets as $va) { $videoAssetOpts[(string) $va->id] = $va->original_name; }

    $blogStudioBoot = [
        'postId' => $blog?->id,
        'isEdit' => $isEdit,
        'title' => old('title', $blog?->title ?? ''),
        'slug' => old('slug', $blog?->slug ?? ''),
        'subtitle' => old('subtitle', $blog?->subtitle ?? ''),
        'excerpt' => old('excerpt', $blog?->excerpt ?? ''),
        'seoTitle' => old('seo_title', $blog?->seo_title ?? ''),
        'seoDescription' => old('seo_description', $blog?->seo_description ?? ''),
        'accentColor' => old('accent_color', $blog?->accent_color ?? \App\Support\BrandTheme::currentHex()),
        'bodyHtml' => old('body', $blog?->body ?? '<p>Write your opening lead paragraph here...</p>'),
        'galleryIds' => $initialGalleryIds,
        'coverPreview' => $initialCover,
        'sections' => $initialSections,
        'settings' => $initialSettings,
        'sectionTypes' => \App\Models\BlogPost::SECTION_TYPES,
        'grammarCheckUrl' => route('manage.blogs.grammar-check'),
        'mediaUploadUrl' => route('media.upload'),
        'mediaListUrl' => route('media.api.list'),
        'domainHost' => parse_url(config('app.url'), PHP_URL_HOST) ?: 'fmmedianetwork.com',
    ];
@endphp

@section('title', $isEdit ? 'Edit Blog Article' : 'Editorial Writing Studio')
@section('page_title', $isEdit ? 'Edit Article' : 'Writing Studio')

@push('styles')
<style>
    .blog-editor-canvas { outline: none; line-height: 1.82; color: #1D1E2C; word-break: break-word; font-family: var(--font-sans-stack, 'Plus Jakarta Sans', 'Inter', sans-serif); caret-color: var(--color-primary-ink); }
    html.dark .blog-editor-canvas { color: #F4F5FF; }
    .blog-editor-canvas:empty::before,
    .blog-editor-canvas > p:only-child:empty::before { content: "Start writing your story... or type / on an empty line to insert blocks"; color: #9A9FB5; pointer-events: none; }
    .blog-editor-canvas h2 { font-family: var(--font-display-stack, 'Plus Jakarta Sans', 'Inter', sans-serif); font-size: 1.55em; font-weight: 700; letter-spacing: -0.025em; margin: 1.65em 0 0.5em; color: #141522; line-height: 1.24; }
    .blog-editor-canvas h3 { font-size: 1.22em; font-weight: 600; letter-spacing: -0.015em; margin: 1.3em 0 0.4em; color: #1D1E2C; line-height: 1.32; }
    .blog-editor-canvas h4 { font-size: 1.05em; font-weight: 600; margin: 1.05em 0 0.35em; color: #1D1E2C; }
    .blog-editor-canvas p { margin: 0.78em 0; line-height: 1.84; color: #1D1E2C; }
    html.dark .blog-editor-canvas h2,
    html.dark .blog-editor-canvas h3,
    html.dark .blog-editor-canvas h4,
    html.dark .blog-editor-canvas p { color: #F4F5FA; }
    .blog-editor-canvas mark { background: var(--color-primary-soft); color: var(--color-primary-ink); padding: 0.08em 0.32em; border-radius: 5px; }
    html.dark .blog-editor-canvas mark { color: var(--color-primary-dark-text); }
    .blog-editor-canvas code { background: #F4F5FA; color: var(--color-primary-ink); font-family: ui-monospace, monospace; font-size: 0.88em; padding: 0.1em 0.35em; border-radius: 5px; border: 1px solid #E5E7F0; }
    .blog-editor-canvas blockquote { border-left: 3px solid var(--color-primary); background: color-mix(in srgb, var(--color-primary-soft) 55%, transparent); padding: 0.9rem 1.25rem; margin: 1.25em 0; font-style: italic; font-size: 1.05em; color: #1D1E2C; border-radius: 0 10px 10px 0; }
    .blog-editor-canvas blockquote p { margin: 0; }
    .blog-editor-canvas ul { list-style: disc; padding-left: 1.5rem; margin: 0.8em 0; }
    .blog-editor-canvas ol { list-style: decimal; padding-left: 1.5rem; margin: 0.8em 0; }
    .blog-editor-canvas li { margin: 0.32em 0; line-height: 1.7; }
    .blog-editor-canvas figure { position: relative; user-select: none; margin: 1.4em 0; background: #F7F8FC; padding: 0.65rem; border-radius: 12px; border: 1px solid #E5E7F0; transition: border-color 140ms ease; }
    .blog-editor-canvas figure:hover { border-color: var(--color-primary-border); }
    .blog-editor-canvas figure img, .blog-editor-canvas figure video { width: 100%; max-height: 440px; object-fit: cover; border-radius: 8px; display: block; }
    .blog-editor-canvas figcaption { user-select: text; font-size: 12.5px; color: #5D6078; margin-top: 0.5rem; text-align: center; outline: none; min-height: 1.25em; border-radius: 5px; padding: 0.15rem 0.35rem; }
    .blog-editor-canvas figcaption:focus { background: rgba(var(--brand-rgb), 0.08); }
    .blog-editor-canvas figcaption:empty::before { content: "Add a photo caption or credit (optional) — press Enter to write below"; color: #9A9FB5; }
    .blog-editor-canvas .sh-fig-remove { position: absolute; top: 1rem; right: 1rem; width: 28px; height: 28px; border-radius: 9999px; background: rgba(20, 21, 34, 0.78); color: #FFFFFF; font-size: 17px; line-height: 1; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(255, 255, 255, 0.25); opacity: 0; transition: opacity 140ms ease, background 140ms ease; cursor: pointer; }
    .blog-editor-canvas figure:hover .sh-fig-remove,
    .blog-editor-canvas .sh-fig-remove:focus-visible { opacity: 1; }
    .blog-editor-canvas .sh-fig-remove:hover { background: #D92D20; }
    .blog-editor-canvas .editorial-callout { border: 1px solid var(--color-primary-border); background: var(--color-primary-soft); padding: 1rem 1.25rem; border-radius: 10px; margin: 1.2em 0; font-size: 0.95em; }
    .blog-editor-canvas table { width: 100%; border-collapse: collapse; margin: 1.2em 0; font-size: 0.86em; border: 1px solid #E5E7F0; border-radius: 8px; overflow: hidden; }
    .blog-editor-canvas th, .blog-editor-canvas td { border: 1px solid #E5E7F0; padding: 0.6rem 0.85rem; text-align: left; }
    .blog-editor-canvas th { background: var(--color-primary-soft); color: var(--color-primary-ink); font-weight: 600; }
    html.dark .blog-editor-canvas th { color: var(--color-primary-dark-text); }
    .blog-editor-canvas hr { border: 0; border-top: 1px solid #E5E7F0; width: 45%; margin: 2em auto; }
    .blog-editor-canvas a { color: var(--color-primary-ink); text-decoration: underline; text-decoration-color: var(--color-primary-border); text-decoration-thickness: 2px; text-underline-offset: 3px; }
    html.dark .blog-editor-canvas a { color: var(--color-primary-dark-text); }
    .toolbar-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.3rem; min-width: 34px; min-height: 34px; padding: 0.25rem 0.55rem; border-radius: 7px; border: 1px solid transparent; background: transparent; color: #4C4F67; font-size: 12px; font-weight: 600; transition: all 120ms ease; cursor: pointer; white-space: nowrap; }
    @media (min-width: 640px) { .toolbar-btn { min-width: 32px; min-height: 30px; } }
    .toolbar-btn:hover { background: var(--color-primary-soft); color: var(--color-primary-ink); }
    .toolbar-btn.is-active { background: var(--color-primary-soft); color: var(--color-primary-ink); border-color: var(--color-primary-border); }
    .toolbar-btn:focus-visible { outline: 2px solid var(--color-focus-ring); outline-offset: 1px; }
    html.dark .toolbar-btn { color: #B0B4C8; }
    html.dark .toolbar-btn:hover,
    html.dark .toolbar-btn.is-active { background: var(--color-primary-soft); color: var(--color-primary-dark-text); }
    html.dark .blog-editor-canvas code,
    html.dark .blog-editor-canvas figure,
    html.dark .blog-editor-canvas .editorial-callout { background: #14151D; border-color: #262834; color: #F4F5FF; }
    html.dark .blog-editor-canvas blockquote { background: rgba(var(--brand-rgb), 0.14); color: #F4F5FF; }
    html.dark .blog-editor-canvas th,
    html.dark .blog-editor-canvas td { border-color: #262834; }
    html.dark .blog-editor-canvas hr { border-top-color: #262834; }
</style>
@endpush

@section('content')
<script>window.__fmBlogStudioBoot = @json($blogStudioBoot, JSON_HEX_TAG | JSON_HEX_AMP);</script>

<div class="space-y-5 pb-32 xl:pb-10" x-data="blogRichComposer(window.__fmBlogStudioBoot)">

    <!-- Clean Guided Header -->
    <div class="hub-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('manage.blogs.index') }}" class="btn-icon shrink-0" title="Back to Editorial Desk" aria-label="Back to articles">
                <x-ui.icon name="arrow-left" class="w-4 h-4" />
            </a>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-[19px] sm:text-[21px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F5F5F7] truncate">
                        {{ $isEdit ? 'Edit story' : 'Write a new story' }}
                    </h1>
                    <span class="px-2 py-0.5 rounded-full bg-primary-soft text-primary-ink dark:text-primary-dark-text text-[11px] font-semibold whitespace-nowrap" x-text="milestoneLabel()">{{ $isEdit ? 'Editing draft' : 'Blank canvas' }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[12px] text-[#5D6078] dark:text-[#A3A6B8] tabular-nums mt-0.5">
                    <span x-text="wordCount + ' words'">0 words</span>
                    <span>&middot;</span>
                    <span x-text="estimatedMinutes + ' min read'">1 min read</span>
                    <span x-show="localSavedLabel" x-cloak class="text-[#00865A] dark:text-[#34D399] font-medium">&middot; Saved locally</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="studioTab = 'qc'; runProofread()"
                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-full border text-[12px] font-medium transition-colors cursor-pointer"
                    :class="qcStats.errorsCount === 0 ? 'bg-[#E8F8F1] dark:bg-[#0C3526] border-[#00865A]/25 text-[#00865A] dark:text-[#34D399]' : 'bg-[#FFF5DF] dark:bg-[#2F2109] border-[#FFB84D]/45 text-[#B45309] dark:text-[#FBBF24]'">
                <x-ui.icon name="spell-check" class="w-3.5 h-3.5" />
                <span x-text="qcStats.errorsCount === 0 ? 'Copy looks clean' : qcStats.errorsCount + ' to fix'">Copy looks clean</span>
            </button>

            <button type="button"
                    @click="focusMode = !focusMode"
                    class="hidden xl:inline-flex items-center gap-1.5 h-8 px-3 rounded-[9px] border text-[12px] font-medium transition-colors cursor-pointer"
                    :class="focusMode ? 'bg-primary-soft border-primary-border text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#1D1E2C] dark:hover:text-white'">
                <x-ui.icon name="maximize-2" class="w-3.5 h-3.5" />
                <span x-text="focusMode ? 'Exit focus' : 'Focus mode'"></span>
            </button>

            @if($isEdit)
                <a href="{{ route('manage.blogs.preview', $blog) }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="eye" class="w-3.5 h-3.5" />
                    <span>Preview</span>
                </a>
            @endif

            <button type="submit" form="blog-studio-form" class="hidden sm:inline-flex btn-base btn-primary btn-sm">
                <x-ui.icon name="send" class="w-3.5 h-3.5" />
                <span>{{ $isEdit ? 'Save changes' : ($canPublish ? 'Publish story' : 'Save draft') }}</span>
            </button>
        </div>
    </div>

    <!-- Local Draft Recovery Banner -->
    <div x-show="hasLocalBackup" x-cloak class="hub-card p-3.5 border-primary-border bg-primary-soft flex flex-wrap items-center justify-between gap-3">
        <div class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">
            <strong class="font-semibold text-primary-ink dark:text-primary-dark-text">Unsaved local draft found</strong>
            <span class="text-[#5D6078] dark:text-[#A3A6B8]">(<span x-text="localBackupTime"></span>)</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="restoreLocalBackup()" class="btn-base btn-primary btn-sm">Restore</button>
            <button type="button" @click="discardLocalBackup()" class="btn-base btn-secondary btn-sm">Dismiss</button>
        </div>
    </div>

    <!-- Guided 4-Step Story Journey Bar -->
    <nav aria-label="Story creation steps" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
        @foreach([
            ['key' => 'write', 'num' => '1', 'label' => 'Write story', 'hint' => 'Headline & draft', 'icon' => 'pen-line'],
            ['key' => 'sections', 'num' => '2', 'label' => 'Enhance layout', 'hint' => 'Blocks & callouts', 'icon' => 'layout-list'],
            ['key' => 'qc', 'num' => '3', 'label' => 'Polish copy', 'hint' => 'Spelling & clarity', 'icon' => 'spell-check'],
            ['key' => 'design', 'num' => '4', 'label' => 'SEO & style', 'hint' => 'Search preview', 'icon' => 'search'],
        ] as $step)
            <button type="button"
                    @click="studioTab = '{{ $step['key'] }}'; if ('{{ $step['key'] }}' === 'qc') runProofread();"
                    :aria-current="studioTab === '{{ $step['key'] }}' ? 'step' : null"
                    class="flex items-center gap-3 p-3 rounded-[12px] border text-left transition-colors cursor-pointer {{ $step['key'] === 'write' ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0D0E12] border-[#E5E7F0] dark:border-[#22242E] hover:border-primary-border text-[#1D1E2C] dark:text-[#F4F5FA]' }}"
                    :class="studioTab === '{{ $step['key'] }}'
                        ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text'
                        : 'bg-white dark:bg-[#0D0E12] border-[#E5E7F0] dark:border-[#22242E] hover:border-primary-border text-[#1D1E2C] dark:text-[#F4F5FA]'">
                <span class="w-8 h-8 rounded-[9px] text-[12.5px] font-semibold inline-flex items-center justify-center shrink-0 tabular-nums transition-colors {{ $step['key'] === 'write' ? 'bg-primary text-[var(--color-on-primary)]' : 'bg-[#F4F5FA] dark:bg-[#14151D] text-[#5D6078] dark:text-[#A3A6B8]' }}"
                      :class="studioTab === '{{ $step['key'] }}'
                          ? 'bg-primary text-[var(--color-on-primary)]'
                          : (stepComplete('{{ $step['key'] }}')
                              ? 'bg-[#E6F6EF] dark:bg-emerald-500/20 text-[#00865A] dark:text-emerald-400'
                              : 'bg-[#F4F5FA] dark:bg-[#14151D] text-[#5D6078] dark:text-[#A3A6B8]')">
                    <x-ui.icon x-show="stepComplete('{{ $step['key'] }}') && studioTab !== '{{ $step['key'] }}'" x-cloak name="check" size="xs" stroke-width="2.5" />
                    <span x-show="!stepComplete('{{ $step['key'] }}') || studioTab === '{{ $step['key'] }}'">{{ $step['num'] }}</span>
                </span>
                <span class="min-w-0">
                    <span class="text-[13px] font-semibold block truncate">{{ $step['label'] }}</span>
                    <span class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5] block truncate">{{ $step['hint'] }}</span>
                </span>
            </button>
        @endforeach
    </nav>

    <form id="blog-studio-form"
          action="{{ $formAction }}"
          method="POST"
          enctype="multipart/form-data"
          @submit="syncBeforeSubmit()"
          class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <input type="hidden" name="editor_customization_mounted" value="1">
        <input type="hidden" name="article_settings_mounted" value="1">
        <input type="hidden" name="content_sections_json" x-ref="sectionsJsonInput" :value="JSON.stringify(sections)">

        <!-- MAIN WORKSPACE (static xl:col-span-8 prevents 1-column flash before Alpine boots) -->
        <div class="xl:col-span-8 space-y-5 min-w-0" :class="focusMode ? 'xl:!col-span-12 max-w-[860px] mx-auto w-full' : ''">

            <!-- ========================================================= -->
            <!-- STEP 1: WRITE STORY                                       -->
            <!-- ========================================================= -->
            <div x-show="studioTab === 'write'" class="space-y-5">

                <!-- 1-Click Fun Story Starters (SSR painted on new posts so zero reload jump) -->
                @php
                    $ssrStarters = [
                        ['key' => 'news', 'title' => 'Breaking News', 'hint' => 'Fast lead, key facts & quote', 'icon' => 'zap', 'tone' => 'bg-[#FFF0F3] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400'],
                        ['key' => 'explainer', 'title' => 'Easy Explainer', 'hint' => 'TL;DR box, chapters & FAQ', 'icon' => 'book-open', 'tone' => 'bg-primary-soft text-primary-ink dark:text-primary-dark-text'],
                        ['key' => 'feature', 'title' => 'Visual Feature', 'hint' => 'Editorial story & quote deck', 'icon' => 'camera', 'tone' => 'bg-[#EFF6FF] dark:bg-sky-500/15 text-[#1D4ED8] dark:text-sky-400'],
                        ['key' => 'data', 'title' => 'Data Brief', 'hint' => 'Key stats, takeaways & table', 'icon' => 'bar-chart-3', 'tone' => 'bg-[#ECFDF5] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400'],
                    ];
                @endphp
                <div x-show="showStarters" @if($isEdit) x-cloak @endif class="hub-card p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]">Start with a ready-made story outline</h2>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#9A9FB5]">Pick a template to fill in sections and prompts in one click — or start blank below.</p>
                        </div>
                        <button type="button" @click="showStarters = false" class="btn-icon !w-8 !h-8 shrink-0" aria-label="Hide templates">
                            <x-ui.icon name="x" size="xs" />
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach($ssrStarters as $st)
                            <button type="button"
                                    @click="applyStarter('{{ $st['key'] }}')"
                                    class="group p-3.5 rounded-[11px] border border-[#E5E7F0] dark:border-[#22242E] bg-[#F9FAFD] dark:bg-[#14151D] hover:border-primary hover:-translate-y-0.5 text-left transition-all cursor-pointer space-y-2">
                                <span class="w-8 h-8 rounded-[8px] inline-flex items-center justify-center transition-transform group-hover:scale-105 {{ $st['tone'] }}">
                                    <x-ui.icon :name="$st['icon']" size="sm" />
                                </span>
                                <div>
                                    <span class="text-[13px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA] block">{{ $st['title'] }}</span>
                                    <span class="text-[11.5px] text-[#5D6078] dark:text-[#9A9FB5] block mt-0.5 leading-snug">{{ $st['hint'] }}</span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Headline & Summary Card -->
                <div class="hub-card p-5 sm:p-7 space-y-4">
                    <div>
                        <label for="blog_title" class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#9A9FB5] mb-1.5">Headline <span class="text-[#D92D20]">*</span></label>
                        <input id="blog_title" type="text" name="title" x-model="title" @input="onTitleChange()"
                               placeholder="Give your story a bold, clear headline..."
                               class="w-full text-[23px] sm:text-[28px] font-semibold tracking-[-0.025em] text-[#1D1E2C] dark:text-[#F5F5F7] placeholder:text-[#9A9FB5] bg-transparent border-0 border-b border-[#E5E7F0] dark:border-[#262834] pb-2.5 focus:outline-none focus:border-primary"
                               required>
                        <x-ui.field-error field="title" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="blog_subtitle" class="block text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5] mb-1">Subheadline (optional)</label>
                            <input id="blog_subtitle" type="text" name="subtitle" x-model="subtitle" @input="scheduleLocalBackup(); scheduleProofread()"
                                   placeholder="One short sentence framing why it matters..."
                                   class="form-input">
                        </div>
                        <div>
                            <label for="blog_slug" class="block text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5] mb-1">Web link slug</label>
                            <div class="flex items-center gap-1.5">
                                <input id="blog_slug" type="text" name="slug" x-model="slug" @input="slugManuallyEdited = true; scheduleLocalBackup()"
                                       class="form-input font-mono text-[12px]" placeholder="auto-generated-from-headline">
                                <button type="button" @click="regenerateSlug()" class="btn-icon shrink-0" title="Match headline" aria-label="Reset slug">
                                    <x-ui.icon name="refresh-cw" class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="blog_excerpt" class="block text-[12px] font-medium text-[#5D6078] dark:text-[#9A9FB5]">Short summary for cards &amp; shares</label>
                            <button type="button" @click="autoGenerateExcerpt()" class="text-[11.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer">Auto-fill from story</button>
                        </div>
                        <textarea id="blog_excerpt" name="excerpt" x-model="excerpt" @input="scheduleLocalBackup(); scheduleProofread()"
                                  rows="2" class="form-input !h-auto py-2.5"
                                  placeholder="A 1–2 sentence preview readers see before clicking..."></textarea>
                    </div>
                </div>

                <!-- Calm, Distraction-Free Writing Surface -->
                <div class="hub-card">
                    <div class="px-4 py-2.5 rounded-t-[12px] bg-[#F9FAFD] dark:bg-[#12131B] border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center justify-between gap-2">
                        <div class="inline-flex p-0.5 rounded-[9px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#262834]">
                            <button type="button" @click="setEditorMode('visual')"
                                    class="px-3 h-7 rounded-[7px] text-[12px] font-medium transition-colors cursor-pointer"
                                    :class="mode === 'visual' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#A3A6B8]'">Write</button>
                            <button type="button" @click="setEditorMode('source')"
                                    class="px-3 h-7 rounded-[7px] text-[12px] font-medium transition-colors cursor-pointer"
                                    :class="mode === 'source' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#A3A6B8]'">HTML</button>
                            <button type="button" @click="setEditorMode('preview')"
                                    class="px-3 h-7 rounded-[7px] text-[12px] font-medium transition-colors cursor-pointer"
                                    :class="mode === 'preview' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#A3A6B8]'">Read Preview</button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <span class="hidden sm:inline text-[11.5px] text-[#686B84] dark:text-[#8E93AA]">Tip: type <kbd class="studio-kbd !text-[10px]">/</kbd> on an empty line</span>
                            <button type="button" @click="outlineOpen = !outlineOpen" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">
                                <x-ui.icon name="list-tree" class="w-3.5 h-3.5" />
                                <span x-text="outlineItems.length"></span>
                            </button>
                            <button type="button" @click="findOpen = !findOpen" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]" title="Find & Replace">
                                <x-ui.icon name="search" class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Find & Replace Bar -->
                    <div x-show="findOpen" x-cloak class="px-4 py-2.5 bg-primary-soft border-b border-primary-border flex flex-wrap items-center gap-2">
                        <input type="text" x-model="findQuery" placeholder="Find text..." class="form-input sm:w-44">
                        <input type="text" x-model="replaceQuery" placeholder="Replace with..." class="form-input sm:w-44">
                        <button type="button" @click="replaceNextInBody()" class="btn-base btn-secondary btn-sm">Replace one</button>
                        <button type="button" @click="replaceAllInBody()" class="btn-base btn-primary btn-sm">Replace all</button>
                    </div>

                    <!-- Simplified Sticky Primary Toolbar + Live Active Format States -->
                    <div x-show="mode === 'visual'" class="sticky top-[64px] z-20 px-3 sm:px-4 py-2 bg-white/95 dark:bg-[#0D0E12]/95 backdrop-blur-md border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center gap-1">
                        <button type="button" @click="exec('undo')" class="toolbar-btn" title="Undo (Ctrl+Z)"><x-ui.icon name="undo-2" class="w-3.5 h-3.5" /></button>
                        <button type="button" @click="exec('redo')" class="toolbar-btn" title="Redo (Ctrl+Y)"><x-ui.icon name="redo-2" class="w-3.5 h-3.5" /></button>
                        <span class="h-4 w-px bg-[#E5E7F0] dark:bg-[#262834] mx-1"></span>
                        <button type="button" @click="formatBlock('p')" class="toolbar-btn" :class="activeFormats.block === 'p' ? 'is-active' : ''" title="Normal text (Alt+3)">P</button>
                        <button type="button" @click="formatBlock('h2')" class="toolbar-btn" :class="activeFormats.block === 'h2' ? 'is-active' : ''" title="Chapter heading (Alt+1)">H2</button>
                        <button type="button" @click="formatBlock('h3')" class="toolbar-btn" :class="activeFormats.block === 'h3' ? 'is-active' : ''" title="Subheading (Alt+2)">H3</button>
                        <span class="h-4 w-px bg-[#E5E7F0] dark:bg-[#262834] mx-1"></span>
                        <button type="button" @click="exec('bold')" class="toolbar-btn font-bold" :class="activeFormats.bold ? 'is-active' : ''" title="Bold (Ctrl+B)">B</button>
                        <button type="button" @click="exec('italic')" class="toolbar-btn italic" :class="activeFormats.italic ? 'is-active' : ''" title="Italic (Ctrl+I)">I</button>
                        <button type="button" @click="exec('underline')" class="toolbar-btn underline" :class="activeFormats.underline ? 'is-active' : ''" title="Underline (Ctrl+U)">U</button>
                        <button type="button" @click="wrapSelectionTag('mark')" class="toolbar-btn bg-primary-soft text-primary-ink dark:text-primary-dark-text" title="Highlight (Ctrl+Shift+H)">Mark</button>
                        <span class="h-4 w-px bg-[#E5E7F0] dark:bg-[#262834] mx-1"></span>
                        <button type="button" @click="exec('insertUnorderedList')" class="toolbar-btn" :class="activeFormats.ul ? 'is-active' : ''" title="Bullet list"><x-ui.icon name="list" class="w-3.5 h-3.5" /></button>
                        <button type="button" @click="insertQuote()" class="toolbar-btn" :class="activeFormats.block === 'blockquote' ? 'is-active' : ''" title="Pull quote">&ldquo;&rdquo;</button>
                        <button type="button" @click="openLinkModal()" class="toolbar-btn" title="Insert link (Ctrl+K)">Link</button>

                        <button type="button" @click="slashOpen = !slashOpen" class="toolbar-btn text-primary-ink dark:text-primary-dark-text bg-primary-soft ml-0.5">
                            <x-ui.icon name="plus" class="w-3.5 h-3.5" />
                            <span>Block</span>
                        </button>

                        <button type="button" @click="moreToolsOpen = !moreToolsOpen" class="toolbar-btn" :aria-expanded="moreToolsOpen.toString()">
                            <span>More</span>
                            <x-ui.icon name="chevron-down" class="w-3 h-3" />
                        </button>

                        <div class="ml-auto flex items-center gap-1.5">
                            <label class="px-2.5 h-8 rounded-[8px] bg-primary text-[var(--color-on-primary)] text-[12px] font-medium cursor-pointer inline-flex items-center gap-1.5 hover:bg-primary-hover shrink-0">
                                <x-ui.icon name="upload" class="w-3.5 h-3.5" />
                                <span x-text="inlineUploading ? 'Uploading...' : 'Add media'"></span>
                                <input type="file" accept=".jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv,image/jpeg,image/png,image/webp,image/gif,image/avif,video/mp4,video/quicktime,video/webm" @change="uploadInlineMedia($event.target)" class="sr-only">
                            </label>
                            <button type="button" @click="openLibraryInsert()" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]" title="Pick from media library">
                                <x-ui.icon name="images" class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <!-- Slash / Quick Block Menu -->
                        <div x-show="slashOpen"
                             x-cloak
                             @click.outside="slashOpen = false"
                             class="absolute left-3 top-[calc(100%+4px)] w-[250px] rounded-[12px] bg-white dark:bg-[#0E0F15] border border-[#E5E7F0] dark:border-[#262938] p-1.5 z-30"
                             style="box-shadow: var(--shadow-dialog);">
                            <p class="px-2.5 py-1 text-[11px] font-medium text-[#686B84] dark:text-[#8E93AA]">Insert block</p>
                            <template x-for="item in slashItems" :key="item.id">
                                <button type="button"
                                        @click="insertSlashBlock(item.id)"
                                        class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-[8px] text-left hover:bg-primary-soft transition-colors cursor-pointer">
                                    <span class="w-7 h-7 rounded-[7px] bg-[#F4F5FA] dark:bg-[#14151D] text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center shrink-0">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <use :href="'#sh-ico-' + item.icon"></use>
                                        </svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FA] block" x-text="item.label"></span>
                                        <span class="text-[11px] text-[#686B84] dark:text-[#8E93AA] block truncate" x-text="item.hint"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Secondary Formatting Strip -->
                    <div x-show="moreToolsOpen && mode === 'visual'" x-cloak class="px-4 py-2 bg-[#F9FAFD] dark:bg-[#12131B] border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center gap-1.5">
                        <button type="button" @click="formatBlock('h4')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">H4</button>
                        <button type="button" @click="exec('justifyLeft')" class="toolbar-btn" title="Align left"><x-ui.icon name="align-left" class="w-3.5 h-3.5" /></button>
                        <button type="button" @click="exec('justifyCenter')" class="toolbar-btn" title="Align center"><x-ui.icon name="align-center" class="w-3.5 h-3.5" /></button>
                        <button type="button" @click="exec('justifyRight')" class="toolbar-btn" title="Align right"><x-ui.icon name="align-right" class="w-3.5 h-3.5" /></button>
                        <button type="button" @click="exec('insertOrderedList')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">1. List</button>
                        <button type="button" @click="insertCallout()" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Callout</button>
                        <button type="button" @click="insertTable()" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Table</button>
                        <button type="button" @click="exec('insertHorizontalRule')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Divider</button>
                    </div>

                    <!-- Outline Drawer -->
                    <div x-show="outlineOpen" x-cloak class="px-4 py-3 bg-[#F9FAFD] dark:bg-[#12131B] border-b border-[#E5E7F0] dark:border-[#22242E] space-y-2">
                        <div class="text-[11px] font-medium text-[#5D6078] dark:text-[#A3A6B8]">Story outline (auto-generated Table of Contents)</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="(item, idx) in outlineItems" :key="idx">
                                <button type="button"
                                        @click="scrollToHeading(item)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#262834] hover:border-primary text-[12px] cursor-pointer transition-colors"
                                        :class="item.level === 3 ? 'text-[#5D6078] dark:text-[#A3A6B8]' : 'font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]'">
                                    <span class="text-[11px] font-mono text-primary-ink dark:text-primary-dark-text" x-text="'H' + item.level"></span>
                                    <span x-text="item.text"></span>
                                </button>
                            </template>
                            <span x-show="outlineItems.length === 0" class="text-[12px] text-[#686B84] dark:text-[#8E93AA]">Add H2 or H3 headings to build a table of contents automatically.</span>
                        </div>
                    </div>

                    <!-- Paper-Like Writing Canvas + Floating Selection Bubble -->
                    <div x-ref="canvasWrap"
                         class="p-4 sm:p-6 md:p-8 relative bg-[#FAFBFD] dark:bg-[#0A0B0F]"
                         @dragover.prevent="if (mode === 'visual') canvasDragActive = true"
                         @dragleave.prevent="canvasDragActive = false"
                         @drop.prevent="handleCanvasDrop($event)">

                        <!-- Medium-Style Floating Selection Bubble Toolbar -->
                        <div x-show="bubble.visible && mode === 'visual'"
                             x-cloak
                             @mousedown.prevent
                             :style="{ top: bubble.top + 'px', left: bubble.left + 'px' }"
                             class="absolute -translate-x-1/2 z-30 inline-flex items-center gap-0.5 px-1.5 py-1 rounded-[10px] bg-[#141522] dark:bg-[#1E202C] text-white border border-white/15"
                             style="box-shadow: 0 12px 30px rgba(0,0,0,0.32);">
                            <button type="button" @click="exec('bold')" class="w-7 h-7 rounded-[6px] font-bold text-[12px] hover:bg-white/15 cursor-pointer" title="Bold">B</button>
                            <button type="button" @click="exec('italic')" class="w-7 h-7 rounded-[6px] italic text-[12px] hover:bg-white/15 cursor-pointer" title="Italic">I</button>
                            <button type="button" @click="exec('underline')" class="w-7 h-7 rounded-[6px] underline text-[12px] hover:bg-white/15 cursor-pointer" title="Underline">U</button>
                            <span class="w-px h-4 bg-white/20 mx-0.5"></span>
                            <button type="button" @click="wrapSelectionTag('mark')" class="px-2 h-7 rounded-[6px] text-[11.5px] font-medium hover:bg-white/15 cursor-pointer" title="Highlight">Mark</button>
                            <button type="button" @click="formatBlock('h2')" class="px-2 h-7 rounded-[6px] text-[11.5px] font-semibold hover:bg-white/15 cursor-pointer" title="Heading">H2</button>
                            <button type="button" @click="insertQuote()" class="px-1.5 h-7 rounded-[6px] text-[12px] hover:bg-white/15 cursor-pointer" title="Quote">&ldquo;&rdquo;</button>
                            <button type="button" @click="openLinkModal()" class="px-2 h-7 rounded-[6px] text-[11.5px] font-medium hover:bg-white/15 cursor-pointer" title="Link">Link</button>
                        </div>

                        <div x-show="mode === 'visual'"
                             x-ref="visualEditor"
                             contenteditable="true"
                             :spellcheck="true"
                             :lang="articleSettings.spelling_locale"
                             :style="{ fontSize: editorFontSize + 'px' }"
                             @input="onVisualInput()"
                             @click="handleEditorClick($event)"
                             @blur="onVisualInput(); setTimeout(() => { bubble.visible = false; }, 140)"
                             @keyup="updateActiveFormats(); updateSelectionBubble()"
                             @mouseup="updateActiveFormats(); updateSelectionBubble()"
                             @paste="handleEditorPaste($event)"
                             @keydown="handleEditorKeydown($event)"
                             class="blog-editor-canvas max-w-[72ch] mx-auto min-h-[460px] p-6 sm:p-10 rounded-[12px] border transition-colors bg-white dark:bg-[#0D0E12]"
                             style="box-shadow: var(--shadow-card);"
                             :class="canvasDragActive ? 'border-dashed border-primary bg-primary-soft/20' : 'border-[#E5E7F0] dark:border-[#22242E] focus:border-primary/60'"></div>

                        <div x-show="mode === 'source'" x-cloak>
                            <textarea id="blog_body"
                                      name="body"
                                      x-ref="bodyInput"
                                      x-model="bodyHtml"
                                      @input="onSourceInput()"
                                      rows="20"
                                      class="form-input !h-auto py-3 font-mono text-[13px] leading-relaxed"
                                      placeholder="Write rich editorial HTML or plain paragraphs..."></textarea>
                        </div>

                        <div x-show="mode === 'preview'" x-cloak class="max-w-[72ch] mx-auto min-h-[460px] p-6 sm:p-10 rounded-[12px] border border-[#E5E7F0] dark:border-[#22242E] bg-white dark:bg-[#0D0E12] space-y-6" style="box-shadow: var(--shadow-card);">
                            <div class="space-y-2 pb-4 border-b border-[#E5E7F0] dark:border-[#262834]" :class="articleSettings.header_align === 'center' ? 'text-center' : ''">
                                <h2 class="text-[24px] sm:text-[30px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] leading-tight" x-text="title || 'Article Headline Preview'"></h2>
                                <p x-show="subtitle" class="text-[15px] font-medium text-[#5D6078] dark:text-[#A3A6B8]" x-text="subtitle"></p>
                            </div>
                            <template x-for="sec in sections.filter(s => s.enabled && s.placement === 'before_body')" :key="'prev-b-' + sec.id">
                                <div class="p-4 rounded-[10px] bg-[#F7F8FC] dark:bg-[#14151D] border border-primary-border space-y-1.5">
                                    <span class="text-[11px] uppercase tracking-wider font-medium text-primary-ink dark:text-primary-dark-text" x-text="sectionTypes[sec.type]"></span>
                                    <h4 class="font-semibold text-[15px] text-[#1D1E2C] dark:text-[#F5F5F7]" x-show="sec.title" x-text="sec.title"></h4>
                                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#A3A6B8]" x-text="summarizeSection(sec)"></p>
                                </div>
                            </template>
                            <div class="blog-editor-canvas" x-html="bodyHtml"></div>
                            <template x-for="sec in sections.filter(s => s.enabled && s.placement === 'after_body')" :key="'prev-a-' + sec.id">
                                <div class="p-4 rounded-[10px] bg-[#F7F8FC] dark:bg-[#14151D] border border-primary-border space-y-1.5">
                                    <span class="text-[11px] uppercase tracking-wider font-medium text-primary-ink dark:text-primary-dark-text" x-text="sectionTypes[sec.type]"></span>
                                    <h4 class="font-semibold text-[15px] text-[#1D1E2C] dark:text-[#F5F5F7]" x-show="sec.title" x-text="sec.title"></h4>
                                    <p class="text-[12.5px] text-[#5D6078] dark:text-[#A3A6B8]" x-text="summarizeSection(sec)"></p>
                                </div>
                            </template>
                        </div>

                        <p x-show="inlineUploadMsg" x-cloak x-text="inlineUploadMsg" class="max-w-[72ch] mx-auto mt-3 text-[12px] font-medium text-[#00865A] dark:text-[#34D399]"></p>
                        <p x-show="inlineUploadError" x-cloak role="alert" x-text="inlineUploadError" class="max-w-[72ch] mx-auto mt-2 text-[12px] font-medium text-[#D92D20] dark:text-rose-400"></p>
                        <x-ui.field-error field="body" />
                    </div>

                    <!-- Pro Editor Footer Status Bar -->
                    <div class="px-4 py-2 rounded-b-[12px] bg-[#F9FAFD] dark:bg-[#12131B] border-t border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center justify-between gap-2.5 text-[11.5px] text-[#5D6078] dark:text-[#A3A6B8]">
                        <div class="flex flex-wrap items-center gap-2 tabular-nums">
                            <span x-text="wordCount + ' words'">0 words</span>
                            <span>&middot;</span>
                            <span x-text="charCount + ' chars'">0 chars</span>
                            <span>&middot;</span>
                            <span x-text="paraCount + ' blocks'">0 blocks</span>
                            <span class="hidden sm:inline">&middot;</span>
                            <span class="hidden sm:inline text-[#686B84] dark:text-[#8E93AA]">Ctrl+K link &middot; / blocks &middot; Ctrl+S save</span>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <div class="inline-flex items-center rounded-[7px] border border-[#E5E7F0] dark:border-[#262834] bg-white dark:bg-[#0B0B0D] overflow-hidden" title="Canvas text size">
                                <button type="button" @click="setEditorZoom(-1)" class="px-2 h-6 text-[11px] font-semibold hover:bg-primary-soft cursor-pointer" aria-label="Decrease text size">A&minus;</button>
                                <button type="button" @click="setEditorZoom(0)" class="px-2 h-6 text-[11px] font-medium border-x border-[#E5E7F0] dark:border-[#262834] hover:bg-primary-soft tabular-nums cursor-pointer" x-text="Math.round(editorFontSize)"></button>
                                <button type="button" @click="setEditorZoom(1)" class="px-2 h-6 text-[11px] font-semibold hover:bg-primary-soft cursor-pointer" aria-label="Increase text size">A+</button>
                            </div>
                            <button type="button" @click="clearSelectionFormatting()" class="toolbar-btn !min-h-[26px] !py-0 !px-2 !text-[11px] !border-[#E5E7F0] dark:!border-[#262834]" title="Clear formatting">Clear</button>
                            <button type="button" @click="copyPlainText()" class="toolbar-btn !min-h-[26px] !py-0 !px-2 !text-[11px] !border-[#E5E7F0] dark:!border-[#262834]" title="Copy plain text">Copy</button>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="button" @click="nextStep()" class="btn-base btn-secondary">
                        <span>Next: Enhance layout</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 2: ENHANCE LAYOUT (MODULAR BLOCKS)                   -->
            <!-- ========================================================= -->
            <div x-show="studioTab === 'sections'" x-cloak class="space-y-5">
                <div class="hub-card p-5 sm:p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[#E5E7F0] dark:border-[#262834]">
                        <div>
                            <h2 class="text-[16px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Enhance your story with visual blocks</h2>
                            <p class="text-[12.5px] text-[#5D6078] dark:text-[#A3A6B8]">Optional boxes placed above or below your main writing — great for key takeaways, stats, quotes, and FAQs.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" @click="applySectionPack('investigation')" class="btn-base btn-secondary btn-sm">+ News pack</button>
                            <button type="button" @click="applySectionPack('explainer')" class="btn-base btn-secondary btn-sm">+ Explainer pack</button>
                            <button type="button" @click="applySectionPack('data')" class="btn-base btn-secondary btn-sm">+ Data pack</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <template x-for="tpl in sectionCatalog" :key="tpl.type">
                            <button type="button" @click="addSection(tpl.type)"
                                    class="p-3 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D] hover:bg-white dark:hover:bg-[#191B25] hover:border-primary text-left transition-all group cursor-pointer">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]" x-text="tpl.label"></span>
                                    <span class="w-5 h-5 rounded-full bg-primary text-[var(--color-on-primary)] inline-flex items-center justify-center text-[13px] font-medium group-hover:scale-105 transition-transform">+</span>
                                </div>
                                <p class="text-[11px] text-[#5D6078] dark:text-[#A3A6B8] leading-snug" x-text="tpl.hint"></p>
                            </button>
                        </template>
                    </div>

                    <div x-show="sections.length === 0" class="p-6 rounded-[10px] border border-dashed border-primary-border bg-primary-soft text-center space-y-2">
                        <span class="w-10 h-10 rounded-[10px] bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center mx-auto border border-primary-border">
                            <x-ui.icon name="layers" class="w-5 h-5" />
                        </span>
                        <p class="text-[13.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">No extra blocks yet — that's totally optional</p>
                        <p class="text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">Tap any block above if you want takeaways, quotes, stats, or FAQs around your story.</p>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(sec, sIdx) in sections" :key="sec.id">
                            <div class="rounded-[10px] border bg-white dark:bg-[#0D0E12] overflow-hidden transition-opacity" :class="sec.enabled ? 'border-[#D1D5DB] dark:border-[#2C2F3E]' : 'border-[#E5E7F0] dark:border-[#22242E] opacity-70'">
                                <div class="px-4 py-3 bg-[#F9FAFD] dark:bg-[#14151D] border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="px-2.5 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[11px] font-medium" x-text="sectionTypes[sec.type] || sec.type"></span>
                                        <span class="text-[13px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] truncate max-w-[200px]" x-text="sec.title || 'Untitled section'"></span>
                                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]" x-text="sec.placement === 'before_body' ? 'Above Story' : 'Below Story'"></span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <label class="inline-flex items-center gap-1.5 px-2.5 h-7 rounded-[7px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#262834] text-[11.5px] font-medium cursor-pointer">
                                            <input type="checkbox" x-model="sec.enabled" @change="scheduleLocalBackup(); refreshOutline()" class="peer sr-only">
                                            <span class="w-2 h-2 rounded-full transition-colors" :class="sec.enabled ? 'bg-[#00865A]' : 'bg-[#686B84]'"></span>
                                            <span x-text="sec.enabled ? 'Visible' : 'Hidden'"></span>
                                        </label>
                                        <button type="button" @click="moveSection(sIdx, -1)" :disabled="sIdx === 0" class="toolbar-btn disabled:opacity-40" title="Move up">&uarr;</button>
                                        <button type="button" @click="moveSection(sIdx, 1)" :disabled="sIdx === sections.length - 1" class="toolbar-btn disabled:opacity-40" title="Move down">&darr;</button>
                                        <button type="button" @click="duplicateSection(sIdx)" class="toolbar-btn">Copy</button>
                                        <button type="button" @click="sec._collapsed = !sec._collapsed" class="toolbar-btn" x-text="sec._collapsed ? 'Open' : 'Hide'"></button>
                                        <button type="button" @click="removeSection(sIdx)" class="toolbar-btn !text-[#D92D20]">Remove</button>
                                    </div>
                                </div>

                                <div x-show="!sec._collapsed" class="p-4 space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#A3A6B8] mb-1">Block heading</label>
                                            <input type="text" x-model="sec.title" @input="refreshOutline(); scheduleLocalBackup()" class="form-input" placeholder="Section heading...">
                                        </div>
                                        <div>
                                            <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#A3A6B8] mb-1">Where it shows</label>
                                            <div class="grid grid-cols-2 gap-1.5">
                                                <button type="button" @click="sec.placement = 'before_body'; refreshOutline(); scheduleLocalBackup()"
                                                        class="min-h-[38px] px-2 rounded-[8px] border text-[11.5px] font-medium cursor-pointer"
                                                        :class="sec.placement === 'before_body' ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">Above</button>
                                                <button type="button" @click="sec.placement = 'after_body'; refreshOutline(); scheduleLocalBackup()"
                                                        class="min-h-[38px] px-2 rounded-[8px] border text-[11.5px] font-medium cursor-pointer"
                                                        :class="sec.placement === 'after_body' ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">Below</button>
                                            </div>
                                        </div>
                                    </div>

                                    <template x-if="sec.type === 'key_takeaways'">
                                        <div class="space-y-2">
                                            <template x-for="(item, iIdx) in sec.items" :key="iIdx">
                                                <div class="flex items-center gap-2">
                                                    <input type="text" x-model="sec.items[iIdx]" @input="scheduleLocalBackup()" class="form-input" placeholder="Concise key point...">
                                                    <button type="button" @click="sec.items.splice(iIdx, 1)" class="btn-icon text-[#D92D20] shrink-0">&times;</button>
                                                </div>
                                            </template>
                                            <button type="button" @click="sec.items.push('')" class="btn-base btn-secondary btn-sm">+ Add point</button>
                                        </div>
                                    </template>

                                    <template x-if="sec.type === 'rich_text'">
                                        <textarea x-model="sec.body_html" @input="scheduleLocalBackup()" rows="4" class="form-input !h-auto py-2.5 text-[13.5px]"></textarea>
                                    </template>

                                    <template x-if="sec.type === 'quote'">
                                        <div class="space-y-3">
                                            <textarea x-model="sec.quote_text" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2.5" placeholder="Pull quote text..."></textarea>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <input type="text" x-model="sec.author_name" @input="scheduleLocalBackup()" class="form-input" placeholder="Speaker / Source">
                                                <input type="text" x-model="sec.author_role" @input="scheduleLocalBackup()" class="form-input" placeholder="Title / Affiliation">
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="sec.type === 'metrics_grid'">
                                        <div class="space-y-2.5">
                                            <template x-for="(card, mIdx) in sec.items" :key="mIdx">
                                                <div class="p-3 rounded-[9px] bg-[#F9FAFD] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#262834] grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                                    <input type="text" x-model="card.value" @input="scheduleLocalBackup()" class="form-input sm:col-span-3 font-semibold tabular-nums" placeholder="92%">
                                                    <input type="text" x-model="card.label" @input="scheduleLocalBackup()" class="form-input sm:col-span-4" placeholder="Metric">
                                                    <input type="text" x-model="card.note" @input="scheduleLocalBackup()" class="form-input sm:col-span-4" placeholder="Footnote">
                                                    <button type="button" @click="sec.items.splice(mIdx, 1)" class="btn-icon text-[#D92D20] sm:col-span-1">&times;</button>
                                                </div>
                                            </template>
                                            <button type="button" @click="sec.items.push({ value: '', label: '', note: '' })" class="btn-base btn-secondary btn-sm">+ Add fact card</button>
                                        </div>
                                    </template>

                                    <template x-if="sec.type === 'timeline'">
                                        <div class="space-y-2.5">
                                            <template x-for="(ev, tIdx) in sec.items" :key="tIdx">
                                                <div class="p-3 rounded-[9px] bg-[#F9FAFD] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#262834] space-y-2">
                                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                                        <input type="text" x-model="ev.date" @input="scheduleLocalBackup()" class="form-input sm:col-span-4 font-mono text-[12px]" placeholder="Date">
                                                        <input type="text" x-model="ev.title" @input="scheduleLocalBackup()" class="form-input sm:col-span-7 font-semibold" placeholder="Milestone title">
                                                        <button type="button" @click="sec.items.splice(tIdx, 1)" class="btn-icon text-[#D92D20] sm:col-span-1">&times;</button>
                                                    </div>
                                                    <textarea x-model="ev.description" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2 text-[12.5px]"></textarea>
                                                </div>
                                            </template>
                                            <button type="button" @click="sec.items.push({ date: '', title: '', description: '' })" class="btn-base btn-secondary btn-sm">+ Add milestone</button>
                                        </div>
                                    </template>

                                    <template x-if="sec.type === 'callout'">
                                        <div class="space-y-3">
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach(['note' => 'Editorial Note', 'verified' => 'Fact-Checked', 'warning' => 'Reader Advisory', 'breaking' => 'Urgent Update'] as $tKey => $tLbl)
                                                    <button type="button" @click="sec.tone = '{{ $tKey }}'; scheduleLocalBackup()"
                                                            class="px-3 py-1.5 rounded-[8px] border text-[11.5px] font-medium cursor-pointer"
                                                            :class="sec.tone === '{{ $tKey }}' ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">
                                                        {{ $tLbl }}
                                                    </button>
                                                @endforeach
                                            </div>
                                            <textarea x-model="sec.body_html" @input="scheduleLocalBackup()" rows="3" class="form-input !h-auto py-2.5"></textarea>
                                        </div>
                                    </template>

                                    <template x-if="sec.type === 'faq'">
                                        <div class="space-y-2.5">
                                            <template x-for="(faq, fIdx) in sec.items" :key="fIdx">
                                                <div class="p-3 rounded-[9px] bg-[#F9FAFD] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#262834] space-y-2">
                                                    <div class="flex items-center gap-2">
                                                        <input type="text" x-model="faq.question" @input="scheduleLocalBackup()" class="form-input font-semibold" placeholder="Question...">
                                                        <button type="button" @click="sec.items.splice(fIdx, 1)" class="btn-icon text-[#D92D20] shrink-0">&times;</button>
                                                    </div>
                                                    <textarea x-model="faq.answer" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2 text-[12.5px]"></textarea>
                                                </div>
                                            </template>
                                            <button type="button" @click="sec.items.push({ question: '', answer: '' })" class="btn-base btn-secondary btn-sm">+ Add FAQ</button>
                                        </div>
                                    </template>

                                    <template x-if="sec.type === 'cta_banner'">
                                        <div class="space-y-3">
                                            <textarea x-model="sec.description" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2.5" placeholder="Invite readers..."></textarea>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <input type="text" x-model="sec.button_label" @input="scheduleLocalBackup()" class="form-input" placeholder="Button Label">
                                                <input type="text" x-model="sec.button_url" @input="scheduleLocalBackup()" class="form-input font-mono text-[12px]" placeholder="/videos">
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Reader Page Region Toggles -->
                <div class="hub-card p-5 sm:p-6 space-y-4">
                    <div class="pb-3 border-b border-[#E5E7F0] dark:border-[#262834]">
                        <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Visible reader page parts</h2>
                        <p class="text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">Toggle which extras appear on the published article page.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach([
                            ['name' => 'article_settings[show_hero_media]', 'model' => 'articleSettings.show_hero_media', 'label' => 'Hero Cover / Video', 'hint' => 'Lead image or video player'],
                            ['name' => 'article_settings[show_meta_bar]', 'model' => 'articleSettings.show_meta_bar', 'label' => 'Metadata Bar', 'hint' => 'Format, date & read time'],
                            ['name' => 'article_settings[show_companion_video]', 'model' => 'articleSettings.show_companion_video', 'label' => 'Companion Video', 'hint' => 'Embedded player above prose'],
                            ['name' => 'article_settings[show_gallery]', 'model' => 'articleSettings.show_gallery', 'label' => 'Photo Gallery', 'hint' => 'Multi-frame lightbox strip'],
                            ['name' => 'article_settings[show_tags]', 'model' => 'articleSettings.show_tags', 'label' => 'Topic Tags Strip', 'hint' => 'Clickable tag chips'],
                            ['name' => 'article_settings[show_related_posts]', 'model' => 'articleSettings.show_related_posts', 'label' => 'Related Stories', 'hint' => 'Bottom recommendations'],
                            ['name' => 'article_settings[show_share_bar]', 'model' => 'articleSettings.show_share_bar', 'label' => 'Share Bar', 'hint' => 'Copy-link share button'],
                        ] as $reg)
                            <x-ui.toggle :name="$reg['name']" :label="$reg['label']" :description="$reg['hint']" x-model="{{ $reg['model'] }}" />
                        @endforeach

                        <x-ui.toggle name="show_toc" label="Table of Contents" description="Sticky jump links" :checked="(bool) old('show_toc', $blog?->show_toc ?? true)" />
                        <x-ui.toggle name="show_author_box" label="Author Bio Card" description="Byline profile & bio" :checked="(bool) old('show_author_box', $blog?->show_author_box ?? true)" />
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <button type="button" @click="prevStep()" class="btn-base btn-ghost">
                        <x-ui.icon name="arrow-left" class="w-4 h-4" />
                        <span>Back to writing</span>
                    </button>
                    <button type="button" @click="nextStep()" class="btn-base btn-secondary">
                        <span>Next: Polish copy</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 3: POLISH COPY (SPELLING & GRAMMAR)                  -->
            <!-- ========================================================= -->
            <div x-show="studioTab === 'qc'" x-cloak class="space-y-5">
                <div class="hub-card p-5 sm:p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[#E5E7F0] dark:border-[#262834]">
                        <div>
                            <h2 class="text-[16px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Polish spelling, grammar &amp; readability</h2>
                            <p class="text-[12.5px] text-[#5D6078] dark:text-[#A3A6B8]">Checks your headline, summary, body, and blocks in one pass.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <input type="hidden" name="article_settings[spelling_locale]" :value="articleSettings.spelling_locale">
                            <div class="inline-flex p-0.5 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#262834]">
                                @foreach(['en-IN' => 'IN', 'en-GB' => 'UK', 'en-US' => 'US'] as $locCode => $locShort)
                                    <button type="button" @click="articleSettings.spelling_locale = '{{ $locCode }}'; runProofread()"
                                            class="px-2.5 h-7 rounded-[7px] text-[11.5px] font-medium cursor-pointer"
                                            :class="articleSettings.spelling_locale === '{{ $locCode }}' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#A3A6B8]'">{{ $locShort }}</button>
                                @endforeach
                            </div>
                            <button type="button" @click="runProofread()" class="btn-base btn-secondary btn-sm">Instant check</button>
                            <button type="button" @click="runDeepGrammarCheck()" :disabled="deepChecking" class="btn-base btn-primary btn-sm">
                                <span x-text="deepChecking ? 'Scanning...' : 'Deep check'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D]">
                            <span class="text-[11px] font-medium text-[#5D6078] dark:text-[#A3A6B8] block">Spelling</span>
                            <span class="text-[22px] font-semibold tabular-nums mt-0.5 block" :class="qcStats.errorsCount > 0 ? 'text-[#D92D20] dark:text-rose-400' : 'text-[#00865A] dark:text-emerald-400'" x-text="qcStats.errorsCount"></span>
                        </div>
                        <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D]">
                            <span class="text-[11px] font-medium text-[#5D6078] dark:text-[#A3A6B8] block">Grammar</span>
                            <span class="text-[22px] font-semibold tabular-nums mt-0.5 block" :class="qcStats.warningCount > 0 ? 'text-[#B45309] dark:text-amber-300' : 'text-[#00865A] dark:text-emerald-400'" x-text="qcStats.warningCount"></span>
                        </div>
                        <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D]">
                            <span class="text-[11px] font-medium text-[#5D6078] dark:text-[#A3A6B8] block">Readability</span>
                            <span class="text-[22px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] tabular-nums mt-0.5 block" x-text="qcStats.fleschScore !== null ? qcStats.fleschScore + '/100' : '—'"></span>
                            <span class="text-[11px] text-[#5D6078] dark:text-[#A3A6B8]" x-text="qcStats.readabilityLabel"></span>
                        </div>
                        <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D]">
                            <span class="text-[11px] font-medium text-[#5D6078] dark:text-[#A3A6B8] block">Sentence pace</span>
                            <span class="text-[22px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] tabular-nums mt-0.5 block" x-text="qcStats.avgSentenceWords + ' w/s'"></span>
                            <span class="text-[11px] text-[#5D6078] dark:text-[#A3A6B8]" x-text="qcStats.sentenceCount + ' sentences'"></span>
                        </div>
                    </div>

                    <p x-show="deepCheckNote" x-cloak x-text="deepCheckNote" class="text-[12px] font-medium px-3.5 py-2.5 rounded-[9px] bg-primary-soft border border-primary-border text-[#1D1E2C] dark:text-[#F5F5F7]"></p>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]" x-text="qcIssues.length === 0 ? 'No spelling or grammar issues flagged.' : qcIssues.length + ' suggestion(s) found'"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" x-show="qcIssues.some(i => i.canAutoFix)" @click="fixAllSafeIssues()" class="btn-base btn-primary btn-sm">Fix all safe edits</button>
                            <button type="button" x-show="ignoredQcKeys.length > 0" @click="ignoredQcKeys = []; runProofread()" class="btn-base btn-secondary btn-sm">Reset ignored (<span x-text="ignoredQcKeys.length"></span>)</button>
                        </div>
                    </div>

                    <div class="space-y-2.5 max-h-[520px] overflow-y-auto pr-1">
                        <template x-for="issue in qcIssues" :key="issue.id">
                            <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-white dark:bg-[#0D0E12] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-medium">
                                        <span class="px-2 py-0.5 rounded uppercase"
                                              :class="issue.severity === 'error' ? 'bg-[#FFF0F3] dark:bg-rose-500/20 text-[#D92D20] dark:text-rose-300' : (issue.severity === 'warning' ? 'bg-[#FFF5DF] dark:bg-amber-500/20 text-[#B45309] dark:text-amber-300' : 'bg-primary-soft text-primary-ink dark:text-primary-dark-text')"
                                              x-text="issue.category"></span>
                                        <span class="text-[#5D6078] dark:text-[#A3A6B8]" x-text="issue.fieldLabel"></span>
                                    </div>
                                    <p class="text-[13px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]" x-text="issue.message"></p>
                                    <p class="text-[12px] font-mono text-[#5D6078] dark:text-[#A3A6B8] bg-[#F9FAFD] dark:bg-[#14151D] px-2.5 py-1.5 rounded-[7px] border border-[#E5E7F0] dark:border-[#262834] break-words">
                                        <span x-text="issue.snippet.before"></span><span class="bg-[#FFF0F3] dark:bg-rose-500/20 text-[#D92D20] dark:text-rose-300 px-1 rounded underline font-semibold" x-text="issue.snippet.match"></span><span x-text="issue.snippet.after"></span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" x-show="issue.canAutoFix" @click="applyQcFix(issue)" class="btn-base btn-primary btn-sm">
                                        Fix: <span class="font-mono" x-text="issue.replacement"></span>
                                    </button>
                                    <button type="button" @click="ignoreQcIssue(issue)" class="btn-base btn-secondary btn-sm">Ignore</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <button type="button" @click="prevStep()" class="btn-base btn-ghost">
                        <x-ui.icon name="arrow-left" class="w-4 h-4" />
                        <span>Back to layout</span>
                    </button>
                    <button type="button" @click="nextStep()" class="btn-base btn-secondary">
                        <span>Next: SEO &amp; style</span>
                        <x-ui.icon name="arrow-right" class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <!-- ========================================================= -->
            <!-- STEP 4: SEO & STYLE                                       -->
            <!-- ========================================================= -->
            <div x-show="studioTab === 'design'" x-cloak class="space-y-5">
                <div class="hub-card p-5 sm:p-6 space-y-5">
                    <h2 class="text-[16px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] pb-3 border-b border-[#E5E7F0] dark:border-[#262834]">Google search preview &amp; SEO</h2>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="seo_title" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">SEO Search Title</label>
                            <span class="text-[11px] font-mono tabular-nums font-medium" :class="(seoTitle || title).length <= 60 ? 'text-[#00865A] dark:text-emerald-400' : 'text-[#B45309] dark:text-amber-300'" x-text="(seoTitle || title).length + ' / 60 chars'"></span>
                        </div>
                        <input id="seo_title" type="text" name="seo_title" x-model="seoTitle" class="form-input" placeholder="Defaults to your headline">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="seo_description" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">SEO Meta Description</label>
                            <span class="text-[11px] font-mono tabular-nums font-medium" :class="(seoDescription || excerpt).length <= 160 ? 'text-[#00865A] dark:text-emerald-400' : 'text-[#B45309] dark:text-amber-300'" x-text="(seoDescription || excerpt).length + ' / 160 chars'"></span>
                        </div>
                        <textarea id="seo_description" name="seo_description" x-model="seoDescription" rows="2" class="form-input !h-auto py-2.5" placeholder="140–160 character summary for Search and social previews"></textarea>
                    </div>

                    <div class="p-4 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D] space-y-1">
                        <span class="text-[10.5px] font-medium text-[#5D6078] dark:text-[#A3A6B8] block mb-1">Live search snippet</span>
                        <div class="text-[12px] text-[#00865A] dark:text-emerald-400 font-mono truncate" x-text="'https://' + domainHost + '/blogs/' + (slug || 'article-slug')"></div>
                        <div class="text-[17px] text-[#2877C7] dark:text-sky-400 font-semibold leading-snug line-clamp-1" x-text="(seoTitle || title || 'Your Headline Appears Here') + ' — Fmmedia'"></div>
                        <p class="text-[13px] text-[#5D6078] dark:text-[#A3A6B8] line-clamp-2 leading-relaxed" x-text="seoDescription || excerpt || 'Add a concise meta description or summary excerpt to preview search indexing.'"></p>
                    </div>
                </div>

                <div class="hub-card p-5 sm:p-6 space-y-5">
                    <h2 class="text-[16px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] pb-3 border-b border-[#E5E7F0] dark:border-[#262834]">Reading style &amp; column options</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Header alignment</label>
                            <input type="hidden" name="article_settings[header_align]" :value="articleSettings.header_align">
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($headerAligns as $hk => $hv)
                                    <button type="button" @click="articleSettings.header_align = '{{ $hk }}'"
                                            class="min-h-[38px] px-3 rounded-[9px] border text-[12px] font-medium cursor-pointer"
                                            :class="articleSettings.header_align === '{{ $hk }}' ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">
                                        {{ $hk === 'left' ? 'Left editorial' : 'Centered feature' }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Reading width</label>
                            <input type="hidden" name="article_settings[canvas_width]" :value="articleSettings.canvas_width">
                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach($canvasWidths as $wk => $wv)
                                    <button type="button" @click="articleSettings.canvas_width = '{{ $wk }}'"
                                            class="min-h-[38px] px-2 rounded-[9px] border text-[11.5px] font-medium capitalize cursor-pointer"
                                            :class="articleSettings.canvas_width === '{{ $wk }}' ? 'bg-primary-soft border-primary text-primary-ink dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">
                                        {{ $wk }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="custom_byline" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Custom byline override</label>
                            <input id="custom_byline" type="text" name="article_settings[custom_byline]" x-model="articleSettings.custom_byline" class="form-input" placeholder="e.g. Reported by Fmmedia Energy Bureau">
                        </div>

                        <div>
                            <label for="canonical_url" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Canonical URL (optional)</label>
                            <input id="canonical_url" type="url" name="article_settings[canonical_url]" x-model="articleSettings.canonical_url" class="form-input font-mono text-[12px]" placeholder="https://...">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-ui.toggle name="article_settings[enable_dropcap]" label="Magazine drop-cap" description="Oversized decorative first letter" x-model="articleSettings.enable_dropcap" />
                        <x-ui.toggle name="article_settings[show_reading_progress]" label="Reader progress bar" description="Top scroll indicator for long reads" x-model="articleSettings.show_reading_progress" />
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <button type="button" @click="prevStep()" class="btn-base btn-ghost">
                        <x-ui.icon name="arrow-left" class="w-4 h-4" />
                        <span>Back to polish</span>
                    </button>
                    <button type="submit" class="btn-base btn-primary">
                        <x-ui.icon name="send" class="w-4 h-4" />
                        <span>{{ $isEdit ? 'Save article' : ($canPublish ? 'Publish story' : 'Save draft') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CALM RIGHT SIDEBAR: READINESS, ESSENTIALS & MEDIA -->
        <div x-show="!focusMode" class="xl:col-span-4 space-y-5 min-w-0">

            <!-- Story Readiness Checklist -->
            <div class="hub-card p-5 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Story readiness</h2>
                    <span class="text-[13px] font-semibold text-primary-ink dark:text-primary-dark-text tabular-nums" x-text="readinessScore() + '%'">0%</span>
                </div>
                <div class="h-1.5 rounded-full bg-[#ECEEF6] dark:bg-[#1E202B] overflow-hidden">
                    <div class="h-full w-0 rounded-full bg-primary transition-[width] duration-300" :style="{ width: readinessScore() + '%' }"></div>
                </div>
                @php
                    $ssrReadiness = [
                        ['key' => 'title', 'label' => 'Compelling headline', 'tab' => 'write'],
                        ['key' => 'excerpt', 'label' => 'Short summary', 'tab' => 'write'],
                        ['key' => 'words', 'label' => 'At least 120 words', 'tab' => 'write'],
                        ['key' => 'cover', 'label' => 'Cover photo added', 'tab' => 'write'],
                        ['key' => 'qc', 'label' => 'Zero spelling errors', 'tab' => 'qc'],
                        ['key' => 'seo', 'label' => 'Search snippet ready', 'tab' => 'design'],
                    ];
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-1.5">
                    @foreach($ssrReadiness as $chk)
                        <button type="button"
                                @click="studioTab = '{{ $chk['tab'] }}'; if ('{{ $chk['tab'] }}' === 'qc') runProofread()"
                                class="flex items-center gap-2 text-left py-1 text-[12.5px] rounded-[6px] hover:bg-[#F7F8FC] dark:hover:bg-[#14151D] px-1.5 -mx-1.5 transition-colors cursor-pointer">
                            <span class="w-4 h-4 rounded-full inline-flex items-center justify-center shrink-0 border border-[#D0D4E2] dark:border-[#343746]"
                                  :class="(readinessItems().find(i => i.key === '{{ $chk['key'] }}')?.done) ? '!bg-[#E6F6EF] dark:!bg-emerald-500/20 !border-transparent text-[#00865A] dark:text-emerald-400' : ''">
                                <x-ui.icon x-show="readinessItems().find(i => i.key === '{{ $chk['key'] }}')?.done" x-cloak name="check" class="w-2.5 h-2.5" stroke-width="3" />
                            </span>
                            <span class="text-[#1D1E2C] dark:text-[#F4F5FA] font-medium"
                                  :class="(readinessItems().find(i => i.key === '{{ $chk['key'] }}')?.done) ? '!text-[#5D6078] dark:!text-[#9A9FB5] line-through !font-normal' : ''">{{ $chk['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Essentials Publish Card -->
            <div class="hub-card p-5 space-y-4">
                <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] pb-2.5 border-b border-[#E5E7F0] dark:border-[#262834]">Publish settings</h2>

                @if(auth()->user()->hasRole('Creator') && $autoApproveEnabled)
                    <div class="p-3 rounded-[9px] bg-[#E8F8F1] dark:bg-[#0C3526] text-[#00865A] dark:text-[#34D399] text-[12px] font-medium">
                        Auto-approve is on — your story goes live immediately.
                    </div>
                @endif

                @if($canPublish)
                    <div class="space-y-3">
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Visibility</label>
                            <x-ui.select name="status" :value="old('status', $blog?->status ?? 'published')" :options="$statusSelectOpts" />
                        </div>
                        <div>
                            <label for="blog_published_at" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Publish date/time</label>
                            <input id="blog_published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $blog?->published_at?->format('Y-m-d\TH:i')) }}" class="form-input">
                        </div>
                    </div>
                @else
                    <input type="hidden" name="status" value="draft">
                    <p class="text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">Saved as an internal draft for editorial release.</p>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Format</label>
                        <x-ui.select name="format_label" :value="old('format_label', $blog?->format_label ?? 'Feature Article')" :options="$formatSelectOpts" />
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Category</label>
                        <x-ui.select name="category_id" :value="(string) old('category_id', $blog?->category_id ?? '')" :options="$catSelectOpts" />
                    </div>
                </div>

                <div>
                    <label for="blog_tags" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Tags (comma-separated)</label>
                    <input id="blog_tags" type="text" name="tags_input" value="{{ $initialTags }}" class="form-input" placeholder="India, Clean Energy">
                </div>

                @if($canFeature)
                    <div class="space-y-2 pt-1">
                        <x-ui.toggle name="is_featured" label="Feature in /blogs hero" :checked="(bool) old('is_featured', $blog?->is_featured)" />
                        <x-ui.toggle name="is_breaking" label="Breaking News alert" :checked="(bool) old('is_breaking', $blog?->is_breaking)" />
                    </div>
                @endif

                <button type="submit" class="btn-base btn-primary btn-lg w-full">
                    {{ $isEdit ? 'Save story' : ($canPublish ? 'Publish story' : 'Save draft') }}
                </button>

                <!-- Optional Pro Metadata tucked cleanly away -->
                <details class="pt-3 border-t border-[#E5E7F0] dark:border-[#262834] group">
                    <summary class="text-[12px] font-medium text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer flex items-center justify-between">
                        <span>More story details (optional)</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 transition-transform group-open:rotate-180" />
                    </summary>
                    <div class="pt-3 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="blog_location" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Bureau city</label>
                                <input id="blog_location" type="text" name="location_tag" value="{{ old('location_tag', $blog?->location_tag) }}" class="form-input" placeholder="New Delhi">
                            </div>
                            <div>
                                <label for="blog_read_time" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Read min</label>
                                <input id="blog_read_time" type="number" min="1" max="120" name="read_time_minutes" value="{{ old('read_time_minutes', $blog?->read_time_minutes) }}" class="form-input tabular-nums" placeholder="Auto">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Layout preset</label>
                                <x-ui.select name="layout_style" :value="old('layout_style', $blog?->layout_style ?? 'standard')" :options="$layoutSelectOpts" />
                            </div>
                            <div>
                                <label for="blog_accent" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Story accent</label>
                                <input id="blog_accent" type="text" name="accent_color" x-model="accentColor" class="form-input font-mono" placeholder="#673DE6">
                            </div>
                        </div>
                    </div>
                </details>
            </div>

            <!-- Cover Image & Media Panel -->
            <div class="hub-card p-5 space-y-4">
                <div class="flex items-center justify-between pb-2.5 border-b border-[#E5E7F0] dark:border-[#262834]">
                    <h2 class="text-[14.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Cover image</h2>
                    <button type="button" x-show="coverPreview" x-cloak @click="clearCoverPreview()" class="text-[11.5px] font-medium text-[#D92D20] hover:underline cursor-pointer">Remove</button>
                </div>

                <template x-if="coverPreview">
                    <div class="aspect-video rounded-[10px] overflow-hidden border border-[#E5E7F0] dark:border-[#262834] bg-[#14151D]">
                        <img :src="coverPreview" alt="Cover preview" class="w-full h-full object-cover">
                    </div>
                </template>

                <label x-show="!coverPreview"
                       for="blog_cover_file"
                       class="flex flex-col items-center justify-center gap-1.5 py-6 px-4 rounded-[10px] border border-dashed border-[#CFD3E2] dark:border-[#343746] bg-[#F9FAFD] dark:bg-[#14151D] hover:border-primary hover:bg-primary-soft/40 transition-colors cursor-pointer text-center">
                    <span class="w-9 h-9 rounded-[9px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center">
                        <x-ui.icon name="image-plus" size="sm" />
                    </span>
                    <span class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]">Upload a cover photo</span>
                    <span class="text-[11px] text-[#686B84] dark:text-[#8E93AA]">16:9 landscape looks best</span>
                </label>

                <input id="blog_cover_file" type="file" name="cover_file" accept="image/*" @change="previewCoverFile($event.target)"
                       class="block w-full text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">
                <x-ui.field-error field="cover_file" />

                <input type="text" name="cover_caption" value="{{ old('cover_caption', $blog?->cover_caption) }}" class="form-input" placeholder="Photo credit or caption (optional)">

                <details class="pt-3 border-t border-[#E5E7F0] dark:border-[#262834] group">
                    <summary class="text-[12px] font-medium text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer flex items-center justify-between">
                        <span>Library cover, video &amp; gallery</span>
                        <x-ui.icon name="chevron-down" class="w-3.5 h-3.5 transition-transform group-open:rotate-180" />
                    </summary>
                    <div class="pt-3 space-y-3">
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Pick cover from library</label>
                            <x-ui.select name="media_asset_id" :value="(string) old('media_asset_id', $blog?->media_asset_id ?? '')" :options="$coverAssetOpts" :searchable="true" />
                        </div>
                        <input type="url" name="cover_image_url" value="{{ old('cover_image_url', $blog?->cover_image_url) }}" class="form-input font-mono text-[12px]" placeholder="Or external cover https://...">

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#262834] space-y-2.5">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Companion video (Max {{ $maxUploadSizeMb }}MB)</label>
                            <input type="file" name="video_file" accept="video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm,.m4v"
                                   class="block w-full text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">
                            <x-ui.field-error field="video_file" />
                            <x-ui.select name="video_asset_id" :value="(string) old('video_asset_id', $blog?->video_asset_id ?? '')" :options="$videoAssetOpts" placeholder="Or pick video from library" />
                            <input type="url" name="video_url" value="{{ old('video_url', $blog?->video_url) }}" class="form-input font-mono text-[12px]" placeholder="Or YouTube / MP4 stream URL">
                        </div>

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#262834] space-y-2.5">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Gallery photos</label>
                            <input type="file" name="gallery_files[]" multiple accept="image/*"
                                   class="block w-full text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">
                            @if($mediaAssets->isNotEmpty())
                                <details class="rounded-[9px] bg-[#F9FAFD] dark:bg-[#14151D] p-3 border border-[#E5E7F0] dark:border-[#262834]">
                                    <summary class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] cursor-pointer">
                                        Attach library photos (<span x-text="galleryIds.length"></span> selected)
                                    </summary>
                                    <div class="grid grid-cols-3 gap-2 mt-3 max-h-44 overflow-y-auto">
                                        @foreach($mediaAssets as $imgOpt)
                                            <label class="relative aspect-square rounded-[7px] overflow-hidden border cursor-pointer" :class="galleryIds.includes('{{ $imgOpt->id }}') ? 'ring-2 ring-primary border-primary' : 'border-[#E5E7F0] dark:border-[#262834]'">
                                                <input type="checkbox" name="gallery_media_ids[]" value="{{ $imgOpt->id }}" x-model="galleryIds" class="sr-only">
                                                <img src="{{ $imgOpt->thumbnail_url }}" alt="{{ $imgOpt->original_name }}" class="w-full h-full object-cover">
                                            </label>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </div>
                    </div>
                </details>
            </div>
        </div>
    </form>

    <!-- Mobile / Tablet Sticky Save Bar -->
    <div class="xl:hidden fixed bottom-[64px] md:bottom-0 left-0 right-0 z-30 bg-white/95 dark:bg-[#0B0B0D]/95 backdrop-blur-md border-t border-[#E5E7F0] dark:border-[#262834] px-4 py-2.5 flex items-center justify-between gap-3">
        <div class="text-[12px] font-mono font-medium text-[#5D6078] dark:text-[#A3A6B8] tabular-nums truncate">
            <span x-text="wordCount + 'w'"></span> &middot; <span x-text="readinessScore() + '% ready'"></span>
        </div>
        <button type="submit" form="blog-studio-form" class="btn-base btn-primary btn-sm shrink-0">
            {{ $isEdit ? 'Save story' : ($canPublish ? 'Publish story' : 'Save draft') }}
        </button>
    </div>

    <!-- LIBRARY MEDIA INSERT MODAL -->
    <x-ui.modal show="showLibraryModal" title="Insert media into story body" size="lg">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input type="text" x-model="libSearch" @input.debounce.250ms="loadLibrary()" placeholder="Search filenames..." class="form-input sm:w-64">
                <input type="text" x-model="pendingAssetCaption" placeholder="Optional caption or credit..." class="form-input sm:w-72">
                <button type="button" @click="showLibraryModal = false" class="btn-base btn-secondary btn-sm">Done</button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-[55vh] overflow-y-auto">
                <template x-for="asset in libraryAssets" :key="asset.id">
                    <button type="button" @click="insertAssetIntoBody(asset, pendingAssetCaption)" class="group rounded-[10px] overflow-hidden border border-[#E5E7F0] dark:border-[#262834] hover:border-primary text-left bg-white dark:bg-[#0B0B0D] cursor-pointer">
                        <div class="aspect-video bg-[#14151D] overflow-hidden relative">
                            <template x-if="asset.has_thumbnail_image">
                                <img :src="asset.thumbnail_url" :alt="asset.original_name" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!asset.has_thumbnail_image && asset.is_video">
                                <video :src="asset.url" muted preload="metadata" class="w-full h-full object-cover"></video>
                            </template>
                            <span x-show="asset.is_video" class="absolute top-1.5 right-1.5 px-1.5 py-0.5 bg-primary text-[var(--color-on-primary)] text-[11px] font-medium rounded-[5px]">Video</span>
                        </div>
                        <div class="p-2 text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] truncate" x-text="asset.original_name"></div>
                    </button>
                </template>
            </div>
        </div>
    </x-ui.modal>

    <!-- HYPERLINK MODAL -->
    <x-ui.modal show="showLinkModal" title="Insert hyperlink" size="md">
        <div class="space-y-4">
            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Destination URL (https:// or /path)</label>
                <input type="text" x-model="linkDraftUrl" class="form-input font-mono text-[13px]" placeholder="https://fmmedianetwork.com/...">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Link label (optional)</label>
                <input type="text" x-model="linkDraftText" class="form-input" placeholder="Read official report">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="showLinkModal = false" class="btn-base btn-secondary btn-sm">Cancel</button>
                <button type="button" @click="confirmInsertLink()" class="btn-base btn-primary btn-sm">Insert link</button>
            </div>
        </div>
    </x-ui.modal>
</div>
@endsection
