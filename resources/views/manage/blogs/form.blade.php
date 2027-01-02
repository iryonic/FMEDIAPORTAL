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
    $initialStatus = old('status', $blog?->status ?? ($canPublish ? 'published' : 'draft'));

    $formatSelectOpts = [];
    foreach ($formats as $fmt) { $formatSelectOpts[$fmt] = $fmt; }

    $catSelectOpts = ['' => 'General (no category)'];
    foreach ($categories as $cat) { $catSelectOpts[(string) $cat->id] = $cat->name; }

    $layoutSelectOpts = $layouts;

    $coverAssetOpts = ['' => 'None (use upload or link)'];
    foreach ($mediaAssets as $m) { $coverAssetOpts[(string) $m->id] = $m->original_name; }

    $videoAssetOpts = ['' => 'None'];
    foreach ($videoAssets as $va) { $videoAssetOpts[(string) $va->id] = $va->original_name; }

    $editorOptions = $editorOptions ?? \App\Support\AccessControl::blogEditorOptions(auth()->user());
    $hasAdvancedTabs = $editorOptions['extra_blocks'] || $editorOptions['spell_check'] || $editorOptions['seo'];
    $firstAdvancedTab = $editorOptions['extra_blocks'] ? 'blocks' : ($editorOptions['spell_check'] ? 'qc' : 'seo');
    $hasMoreDetails = $editorOptions['publish'] || $editorOptions['feature'] || $editorOptions['metadata'] || $editorOptions['video_gallery'];

    $blogStudioBoot = [
        'postId' => $blog?->id,
        'isEdit' => $isEdit,
        'status' => $initialStatus,
        'spellCheckEnabled' => (bool) $editorOptions['spell_check'],
        'initialAdvancedTab' => $firstAdvancedTab,
        'title' => old('title', $blog?->title ?? ''),
        'slug' => old('slug', $blog?->slug ?? ''),
        'subtitle' => old('subtitle', $blog?->subtitle ?? ''),
        'excerpt' => old('excerpt', $blog?->excerpt ?? ''),
        'seoTitle' => old('seo_title', $blog?->seo_title ?? ''),
        'seoDescription' => old('seo_description', $blog?->seo_description ?? ''),
        'accentColor' => old('accent_color', $blog?->accent_color ?? \App\Support\BrandTheme::currentHex()),
        'bodyHtml' => old('body', $blog?->body ?? ''),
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

@section('title', $isEdit ? 'Edit article' : 'New article')
@section('page_title', $isEdit ? 'Edit article' : 'New article')

@push('styles')
<style>
    .blog-editor-canvas { outline: none; line-height: 1.8; color: #1D1E2C; word-break: break-word; font-family: var(--font-sans-stack, 'Plus Jakarta Sans', 'Inter', sans-serif); caret-color: var(--color-primary-ink); }
    html.dark .blog-editor-canvas { color: #F4F5FF; }
    .blog-editor-canvas:empty::before,
    .blog-editor-canvas > p:only-child:empty::before { content: "Start writing your article..."; color: #9A9FB5; pointer-events: none; }
    .blog-editor-canvas h2 { font-family: var(--font-display-stack, 'Plus Jakarta Sans', 'Inter', sans-serif); font-size: 1.5em; font-weight: 700; letter-spacing: -0.02em; margin: 1.5em 0 0.45em; color: #141522; line-height: 1.25; }
    .blog-editor-canvas h3 { font-size: 1.2em; font-weight: 600; letter-spacing: -0.015em; margin: 1.25em 0 0.35em; color: #1D1E2C; line-height: 1.32; }
    .blog-editor-canvas h4 { font-size: 1.05em; font-weight: 600; margin: 1em 0 0.3em; color: #1D1E2C; }
    .blog-editor-canvas p { margin: 0.72em 0; line-height: 1.82; color: #1D1E2C; }
    html.dark .blog-editor-canvas h2,
    html.dark .blog-editor-canvas h3,
    html.dark .blog-editor-canvas h4,
    html.dark .blog-editor-canvas p { color: #F4F5FA; }
    .blog-editor-canvas mark { background: var(--color-primary-soft); color: var(--color-primary-ink); padding: 0.08em 0.32em; border-radius: 5px; }
    html.dark .blog-editor-canvas mark { color: var(--color-primary-dark-text); }
    .blog-editor-canvas code { background: #F4F5FA; color: var(--color-primary-ink); font-family: ui-monospace, monospace; font-size: 0.88em; padding: 0.1em 0.35em; border-radius: 5px; border: 1px solid #E5E7F0; }
    .blog-editor-canvas blockquote { border-left: 3px solid var(--color-primary); background: color-mix(in srgb, var(--color-primary-soft) 50%, transparent); padding: 0.85rem 1.2rem; margin: 1.2em 0; font-style: italic; font-size: 1.04em; color: #1D1E2C; border-radius: 0 10px 10px 0; }
    .blog-editor-canvas blockquote p { margin: 0; }
    .blog-editor-canvas ul { list-style: disc; padding-left: 1.5rem; margin: 0.75em 0; }
    .blog-editor-canvas ol { list-style: decimal; padding-left: 1.5rem; margin: 0.75em 0; }
    .blog-editor-canvas li { margin: 0.3em 0; line-height: 1.7; }
    .blog-editor-canvas figure { position: relative; user-select: none; margin: 1.35em 0; background: #F7F8FC; padding: 0.65rem; border-radius: 12px; border: 1px solid #E5E7F0; transition: border-color 140ms ease; }
    .blog-editor-canvas figure:hover { border-color: var(--color-primary-border); }
    .blog-editor-canvas figure img, .blog-editor-canvas figure video { width: 100%; max-height: 440px; object-fit: cover; border-radius: 8px; display: block; }
    .blog-editor-canvas figcaption { user-select: text; font-size: 12.5px; color: #5D6078; margin-top: 0.5rem; text-align: center; outline: none; min-height: 1.25em; border-radius: 5px; padding: 0.15rem 0.35rem; }
    .blog-editor-canvas figcaption:focus { background: rgba(var(--brand-rgb), 0.08); }
    .blog-editor-canvas figcaption:empty::before { content: "Add caption (optional) — press Enter to write below"; color: #9A9FB5; }
    .blog-editor-canvas .sh-fig-remove { position: absolute; top: 1rem; right: 1rem; width: 28px; height: 28px; border-radius: 9999px; background: rgba(20, 21, 34, 0.78); color: #FFFFFF; font-size: 17px; line-height: 1; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(255, 255, 255, 0.25); opacity: 0; transition: opacity 140ms ease, background 140ms ease; cursor: pointer; }
    .blog-editor-canvas figure:hover .sh-fig-remove,
    .blog-editor-canvas .sh-fig-remove:focus-visible { opacity: 1; }
    .blog-editor-canvas .sh-fig-remove:hover { background: #D92D20; }
    .blog-editor-canvas .editorial-callout { border: 1px solid var(--color-primary-border); background: var(--color-primary-soft); padding: 1rem 1.2rem; border-radius: 10px; margin: 1.2em 0; font-size: 0.95em; }
    .blog-editor-canvas table { width: 100%; border-collapse: collapse; margin: 1.2em 0; font-size: 0.86em; border: 1px solid #E5E7F0; border-radius: 8px; overflow: hidden; }
    .blog-editor-canvas th, .blog-editor-canvas td { border: 1px solid #E5E7F0; padding: 0.6rem 0.85rem; text-align: left; }
    .blog-editor-canvas th { background: var(--color-primary-soft); color: var(--color-primary-ink); font-weight: 600; }
    html.dark .blog-editor-canvas th { color: var(--color-primary-dark-text); }
    .blog-editor-canvas hr { border: 0; border-top: 1px solid #E5E7F0; width: 45%; margin: 2em auto; }
    .blog-editor-canvas a { color: var(--color-primary-ink); text-decoration: underline; text-decoration-color: var(--color-primary-border); text-decoration-thickness: 2px; text-underline-offset: 3px; }
    html.dark .blog-editor-canvas a { color: var(--color-primary-dark-text); }
    ::highlight(fm-spelling) { text-decoration: underline wavy #D92D20; background-color: rgba(217, 45, 32, 0.08); }
    ::highlight(fm-grammar) { text-decoration: underline wavy #D97706; background-color: rgba(217, 119, 6, 0.09); }
    ::highlight(fm-style) { text-decoration: underline wavy #2563EB; background-color: rgba(37, 99, 235, 0.08); }
    html.dark ::highlight(fm-spelling) { text-decoration: underline wavy #F87171; background-color: rgba(248, 113, 113, 0.14); }
    html.dark ::highlight(fm-grammar) { text-decoration: underline wavy #FBBF24; background-color: rgba(251, 191, 36, 0.14); }
    html.dark ::highlight(fm-style) { text-decoration: underline wavy #60A5FA; background-color: rgba(96, 165, 250, 0.14); }
    .toolbar-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.3rem; min-width: 34px; min-height: 34px; padding: 0.25rem 0.5rem; border-radius: 7px; border: 1px solid transparent; background: transparent; color: #4C4F67; font-size: 12.5px; font-weight: 600; transition: background-color 120ms ease, color 120ms ease, border-color 120ms ease; cursor: pointer; white-space: nowrap; }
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

<div class="space-y-5 pb-28 xl:pb-10" x-data="blogRichComposer(window.__fmBlogStudioBoot)">

    <!-- Clean Top Bar: One clear path from Write to Publish -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('manage.blogs.index') }}" class="btn-icon shrink-0" title="Back to Blogs" aria-label="Back to Blogs">
                <x-ui.icon name="arrow-left" class="w-4 h-4" />
            </a>
            <div class="min-w-0">
                <h1 class="text-[20px] sm:text-[22px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F5F5F7] truncate leading-tight">
                    {{ $isEdit ? 'Edit article' : 'New article' }}
                </h1>
                <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1AA] tabular-nums mt-0.5">
                    <span x-text="wordCount + ' words'">0 words</span>
                    <span aria-hidden="true">&middot;</span>
                    <span x-text="estimatedMinutes + ' min read'">1 min read</span>
                    <span x-show="localSavedLabel" x-cloak class="text-[#00865A] dark:text-emerald-400 font-medium">&middot; Saved locally</span>
                    @if($editorOptions['spell_check'])
                        <button type="button"
                                x-show="liveCheckStatus === 'checking'"
                                x-cloak
                                @click="advancedOpen = true; advancedTab = 'qc'"
                                class="ml-1 inline-flex items-center gap-1.5 text-[11.5px] text-[#5D6078] dark:text-[#A3A6B8] cursor-pointer">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                            <span>Checking...</span>
                        </button>
                        <button type="button"
                                x-show="liveCheckStatus !== 'checking' && liveIssueCount > 0"
                                x-cloak
                                @click="jumpToNextLiveIssue()"
                                title="Jump to next issue (Ctrl+Shift+.)"
                                class="ml-1 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-[#FEF2F2] dark:bg-rose-500/15 text-[#D92D20] dark:text-rose-400 font-medium cursor-pointer hover:underline">
                            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                            <span x-text="liveIssueCount + (liveIssueCount === 1 ? ' issue' : ' issues')"></span>
                        </button>
                        <button type="button"
                                x-show="liveCheckStatus === 'clean' && liveIssueCount === 0 && wordCount >= 3"
                                x-cloak
                                @click="advancedOpen = true; advancedTab = 'qc'"
                                class="ml-1 inline-flex items-center gap-1 text-[11.5px] text-[#00865A] dark:text-emerald-400 font-medium cursor-pointer hover:underline">
                            <x-ui.icon name="check" class="w-3 h-3" />
                            <span>Score <span x-text="writingScore"></span></span>
                        </button>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if($isEdit)
                <a href="{{ route('manage.blogs.preview', $blog) }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="eye" class="w-3.5 h-3.5" />
                    <span>Preview</span>
                </a>
            @endif

            @if(!$isEdit && $canPublish)
                <button type="button" @click="saveWithStatus('draft')" class="hidden sm:inline-flex btn-base btn-secondary btn-sm">
                    <span>Save draft</span>
                </button>
                <button type="button" @click="saveWithStatus('published')" class="hidden sm:inline-flex btn-base btn-primary btn-sm">
                    <x-ui.icon name="send" class="w-3.5 h-3.5" />
                    <span>Publish</span>
                </button>
            @else
                <button type="submit" form="blog-studio-form" class="hidden sm:inline-flex btn-base btn-primary btn-sm">
                    <x-ui.icon name="check" class="w-3.5 h-3.5" />
                    <span>{{ $isEdit ? 'Save changes' : 'Save draft' }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Local Draft Recovery Banner -->
    <div x-show="hasLocalBackup" x-cloak class="hub-card p-3.5 border-primary-border bg-primary-soft flex flex-wrap items-center justify-between gap-3">
        <div class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">
            <span class="font-semibold text-primary-ink dark:text-primary-dark-text">Unsaved draft recovered</span>
            <span class="text-[#5D6078] dark:text-[#A3A6B8]">(<span x-text="localBackupTime"></span>)</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="restoreLocalBackup()" class="btn-base btn-primary btn-sm">Restore</button>
            <button type="button" @click="discardLocalBackup()" class="btn-base btn-secondary btn-sm">Dismiss</button>
        </div>
    </div>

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
        <input type="hidden" name="status" :value="publishStatus">

        <!-- ============================================================= -->
        <!-- MAIN COLUMN: TITLE + SUMMARY + WRITING CANVAS                 -->
        <!-- ============================================================= -->
        <div class="xl:col-span-8 space-y-5 min-w-0">

            <div class="hub-card">
                <!-- Title & Short Summary -->
                <div class="px-5 sm:px-8 pt-6 pb-4 space-y-3 border-b border-[#E5E7F0] dark:border-[#22242E]">
                    <div>
                        <label for="blog_title" class="sr-only">Article title</label>
                        <input id="blog_title" type="text" name="title" x-model="title" @input="onTitleChange()"
                               spellcheck="{{ $editorOptions['spell_check'] ? 'true' : 'false' }}"
                               placeholder="Write your article title"
                               class="w-full text-[25px] sm:text-[30px] font-semibold tracking-[-0.025em] text-[#1D1E2C] dark:text-[#F5F5F7] placeholder:text-[#9A9FB5] bg-transparent border-0 p-0 focus:outline-none"
                               required>
                        <x-ui.field-error field="title" />
                    </div>

                    <div>
                        <label for="blog_excerpt" class="sr-only">Short summary</label>
                        <textarea id="blog_excerpt" name="excerpt" x-model="excerpt" @input="scheduleLocalBackup(); scheduleProofread()"
                                  rows="2"
                                  spellcheck="{{ $editorOptions['spell_check'] ? 'true' : 'false' }}"
                                  class="w-full text-[14.5px] leading-relaxed text-[#5D6078] dark:text-[#A3A6B8] placeholder:text-[#9A9FB5] bg-transparent border-0 p-0 resize-none focus:outline-none"
                                  placeholder="Add a short summary shown on the blog list (optional)"></textarea>
                    </div>
                </div>

                <!-- Minimal Sticky Toolbar -->
                <div x-show="mode === 'visual'" class="sticky top-[64px] z-20 px-4 sm:px-6 py-2 bg-white/95 dark:bg-[#0D0E12]/95 backdrop-blur-md border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center gap-1 relative">
                    <button type="button" @click="exec('undo')" class="toolbar-btn" title="Undo (Ctrl+Z)" aria-label="Undo"><x-ui.icon name="undo-2" class="w-4 h-4" /></button>
                    <button type="button" @click="exec('redo')" class="toolbar-btn" title="Redo (Ctrl+Y)" aria-label="Redo"><x-ui.icon name="redo-2" class="w-4 h-4" /></button>
                    <span class="h-4 w-px bg-[#E5E7F0] dark:bg-[#262834] mx-1"></span>
                    <button type="button" @click="formatBlock('p')" class="toolbar-btn" :class="activeFormats.block === 'p' ? 'is-active' : ''" title="Normal text">Text</button>
                    <button type="button" @click="formatBlock('h2')" class="toolbar-btn" :class="activeFormats.block === 'h2' ? 'is-active' : ''" title="Heading">Heading</button>
                    <span class="h-4 w-px bg-[#E5E7F0] dark:bg-[#262834] mx-1"></span>
                    <button type="button" @click="exec('bold')" class="toolbar-btn font-bold" :class="activeFormats.bold ? 'is-active' : ''" title="Bold (Ctrl+B)">B</button>
                    <button type="button" @click="exec('italic')" class="toolbar-btn italic" :class="activeFormats.italic ? 'is-active' : ''" title="Italic (Ctrl+I)">I</button>
                    <button type="button" @click="exec('insertUnorderedList')" class="toolbar-btn" :class="activeFormats.ul ? 'is-active' : ''" title="Bullet list" aria-label="Bullet list"><x-ui.icon name="list" class="w-4 h-4" /></button>
                    <button type="button" @click="insertQuote()" class="toolbar-btn" :class="activeFormats.block === 'blockquote' ? 'is-active' : ''" title="Quote">&ldquo;&rdquo;</button>
                    <button type="button" @click="openLinkModal()" class="toolbar-btn" title="Insert link (Ctrl+K)" aria-label="Insert link"><x-ui.icon name="link" class="w-4 h-4" /></button>

                    @if($editorOptions['formatting_advanced'])
                        <button type="button" @click="moreToolsOpen = !moreToolsOpen" class="toolbar-btn ml-0.5" :aria-expanded="moreToolsOpen.toString()">
                            <span>More</span>
                            <x-ui.icon name="chevron-down" class="w-3.5 h-3.5" />
                        </button>
                    @endif

                    @if($editorOptions['media_upload'])
                        <div class="ml-auto flex items-center gap-1.5">
                            <label class="px-3 h-8 rounded-[8px] bg-primary-soft border border-primary-border text-primary-ink dark:text-primary-dark-text text-[12px] font-medium cursor-pointer inline-flex items-center gap-1.5 hover:bg-primary hover:text-[var(--color-on-primary)] hover:border-primary transition-colors shrink-0">
                                <x-ui.icon name="image-plus" class="w-3.5 h-3.5" />
                                <span x-text="inlineUploading ? 'Uploading...' : 'Add photo'"></span>
                                <input type="file" accept=".jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.mov,.webm,.m4v,.ogg,.ogv,image/jpeg,image/png,image/webp,image/gif,image/avif,video/mp4,video/quicktime,video/webm" @change="uploadInlineMedia($event.target)" class="sr-only">
                            </label>
                        </div>
                    @endif
                </div>

                <!-- Optional Extra Formatting & Tools Strip (Collapsed by default) -->
                @if($editorOptions['formatting_advanced'])
                <div x-show="moreToolsOpen" x-cloak class="px-4 sm:px-6 py-2.5 bg-[#F9FAFD] dark:bg-[#12131B] border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="formatBlock('h3')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">H3</button>
                    <button type="button" @click="exec('underline')" class="toolbar-btn underline !border-[#E5E7F0] dark:!border-[#262834]">U</button>
                    <button type="button" @click="wrapSelectionTag('mark')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Highlight</button>
                    <button type="button" @click="exec('insertOrderedList')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">1. List</button>
                    <button type="button" @click="insertCallout()" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Callout</button>
                    <button type="button" @click="insertTable()" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Table</button>
                    <button type="button" @click="exec('insertHorizontalRule')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Divider</button>
                    @if($editorOptions['media_upload'])
                        <button type="button" @click="openLibraryInsert()" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Media library</button>
                    @endif
                    <button type="button" @click="findOpen = !findOpen" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]">Find &amp; replace</button>
                    <button type="button" @click="setEditorMode(mode === 'source' ? 'visual' : 'source')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]" x-text="mode === 'source' ? 'Back to visual' : 'Edit HTML'"></button>
                    <button type="button" @click="setEditorMode(mode === 'preview' ? 'visual' : 'preview')" class="toolbar-btn !border-[#E5E7F0] dark:!border-[#262834]" x-text="mode === 'preview' ? 'Back to edit' : 'Read preview'"></button>
                </div>
                @endif

                <!-- Find & Replace Bar -->
                <div x-show="findOpen" x-cloak class="px-4 sm:px-6 py-2.5 bg-primary-soft border-b border-primary-border flex flex-wrap items-center gap-2">
                    <input type="text" x-model="findQuery" placeholder="Find text..." class="form-input sm:w-44">
                    <input type="text" x-model="replaceQuery" placeholder="Replace with..." class="form-input sm:w-44">
                    <button type="button" @click="replaceNextInBody()" class="btn-base btn-secondary btn-sm">Replace one</button>
                    <button type="button" @click="replaceAllInBody()" class="btn-base btn-primary btn-sm">Replace all</button>
                </div>

                <!-- Non-visual mode bar when editing HTML or reading preview -->
                <div x-show="mode !== 'visual'" x-cloak class="px-5 py-2.5 bg-[#F9FAFD] dark:bg-[#12131B] border-b border-[#E5E7F0] dark:border-[#22242E] flex items-center justify-between gap-2">
                    <span class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA]" x-text="mode === 'source' ? 'Editing raw HTML' : 'Reading preview'"></span>
                    <button type="button" @click="setEditorMode('visual')" class="btn-base btn-secondary btn-sm">Back to visual editor</button>
                </div>

                <!-- Writing Area -->
                <div x-ref="canvasWrap"
                     class="px-5 sm:px-8 py-6 relative"
                     @dragover.prevent="if (mode === 'visual') canvasDragActive = true"
                     @dragleave.prevent="canvasDragActive = false"
                     @drop.prevent="handleCanvasDrop($event)">

                    <!-- Floating Selection Bubble Toolbar -->
                    <div x-show="bubble.visible && mode === 'visual'"
                         x-cloak
                         @mousedown.prevent
                         :style="{ top: bubble.top + 'px', left: bubble.left + 'px' }"
                         class="absolute -translate-x-1/2 z-30 inline-flex items-center gap-0.5 px-1.5 py-1 rounded-[10px] bg-[#141522] dark:bg-[#1E202C] text-white border border-white/15"
                         style="box-shadow: 0 12px 30px rgba(0,0,0,0.32);">
                        <button type="button" @click="exec('bold')" class="w-7 h-7 rounded-[6px] font-bold text-[12px] hover:bg-white/15 cursor-pointer" title="Bold">B</button>
                        <button type="button" @click="exec('italic')" class="w-7 h-7 rounded-[6px] italic text-[12px] hover:bg-white/15 cursor-pointer" title="Italic">I</button>
                        <button type="button" @click="formatBlock('h2')" class="px-2 h-7 rounded-[6px] text-[11.5px] font-semibold hover:bg-white/15 cursor-pointer" title="Heading">H2</button>
                        <button type="button" @click="insertQuote()" class="px-1.5 h-7 rounded-[6px] text-[12px] hover:bg-white/15 cursor-pointer" title="Quote">&ldquo;&rdquo;</button>
                        <button type="button" @click="openLinkModal()" class="px-2 h-7 rounded-[6px] text-[11.5px] font-medium hover:bg-white/15 cursor-pointer" title="Link">Link</button>
                    </div>

                    <!-- Floating Pro Spell / Grammar / Style Quick-Fix Popover -->
                    <div x-show="spellPopover.visible && mode === 'visual'"
                         x-cloak
                         @mousedown.prevent
                         @click.outside="spellPopover.visible = false"
                         @keydown.escape.window="spellPopover.visible = false"
                         :style="{ top: spellPopover.top + 'px', left: spellPopover.left + 'px' }"
                         class="absolute -translate-x-1/2 z-30 w-[276px] rounded-[11px] bg-white dark:bg-[#14161F] border border-[#E5E7F0] dark:border-[#2A2D3D] p-3.5 space-y-2.5"
                         style="box-shadow: var(--shadow-dialog);">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded-[5px] text-[10.5px] font-semibold"
                                  :class="spellPopover.match?.kind === 'spelling'
                                      ? 'bg-[#FEF2F2] dark:bg-rose-500/20 text-[#D92D20] dark:text-rose-300'
                                      : (spellPopover.match?.kind === 'style'
                                          ? 'bg-[#EFF6FF] dark:bg-blue-500/20 text-[#1D4ED8] dark:text-blue-300'
                                          : 'bg-[#FFF5DF] dark:bg-amber-500/20 text-[#B45309] dark:text-amber-300')"
                                  x-text="spellPopover.match?.category || 'Check'"></span>
                            <div class="flex items-center gap-1">
                                <button type="button" x-show="liveIssueCount > 1" @click="jumpToNextLiveIssue()" title="Next issue" class="px-1.5 h-6 rounded-[5px] text-[11px] text-[#5D6078] hover:bg-[#F4F5FA] dark:hover:bg-[#1E202C] cursor-pointer">Next &rarr;</button>
                                <button type="button" @click="spellPopover.visible = false" class="text-[#686B84] hover:text-[#1D1E2C] dark:hover:text-white p-0.5 cursor-pointer" aria-label="Close suggestion">
                                    <x-ui.icon name="x" class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <p class="text-[12.5px] leading-snug text-[#1D1E2C] dark:text-[#F4F5FA]" x-text="spellPopover.match?.message"></p>

                        <div x-show="spellPopover.match?.replacements && spellPopover.match.replacements.length" class="flex flex-wrap gap-1.5">
                            <template x-for="(rep, rIdx) in (spellPopover.match?.replacements || [])" :key="'pop-rep-' + rIdx">
                                <button type="button"
                                        @click="applySpellPopoverFix(rep)"
                                        class="px-2.5 h-7 rounded-[7px] text-[12px] font-semibold transition-colors cursor-pointer"
                                        :class="rIdx === 0
                                            ? 'bg-primary text-[var(--color-on-primary)] hover:bg-primary-hover'
                                            : 'bg-[#F4F5FA] dark:bg-[#1E202C] text-[#1D1E2C] dark:text-[#F4F5FA] border border-[#E5E7F0] dark:border-[#2C2F40] hover:border-primary'"
                                        x-text="rep"></button>
                            </template>
                        </div>

                        <div class="pt-2 border-t border-[#E5E7F0] dark:border-[#22242E] flex items-center justify-between gap-2 text-[11.5px]">
                            <button type="button"
                                    @click="ignoreSpellPopoverMatch()"
                                    class="font-medium text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer">Ignore</button>
                            <button type="button"
                                    x-show="spellPopover.match?.kind === 'spelling' && spellPopover.match?.original"
                                    @click="addWordToDictionaryFromPopover()"
                                    class="font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer truncate max-w-[160px]"
                                    x-text="'Add &quot;' + (spellPopover.match?.original || '') + '&quot;'"></button>
                        </div>
                    </div>

                    <div x-show="mode === 'visual'"
                         x-ref="visualEditor"
                         contenteditable="true"
                         :spellcheck="spellCheckEnabled ? 'true' : 'false'"
                         :lang="articleSettings.spelling_locale === 'en-GB' ? 'en-GB' : 'en-US'"
                         :style="{ fontSize: editorFontSize + 'px' }"
                         @input="onVisualInput()"
                         @click="handleEditorClick($event)"
                         @blur="onVisualInput(); setTimeout(() => { bubble.visible = false; }, 140)"
                         @keyup="updateActiveFormats(); updateSelectionBubble()"
                         @mouseup="updateActiveFormats(); updateSelectionBubble()"
                         @paste="handleEditorPaste($event)"
                         @keydown="handleEditorKeydown($event)"
                         class="blog-editor-canvas max-w-[70ch] min-h-[420px] rounded-[8px] border border-transparent transition-colors"
                         :class="canvasDragActive ? '!border-dashed !border-primary bg-primary-soft/20 p-4' : ''"></div>

                    <div x-show="mode === 'source'" x-cloak>
                        <textarea id="blog_body"
                                  name="body"
                                  x-ref="bodyInput"
                                  x-model="bodyHtml"
                                  @input="onSourceInput()"
                                  rows="18"
                                  class="form-input !h-auto py-3 font-mono text-[13px] leading-relaxed"
                                  placeholder="Write article HTML or plain paragraphs..."></textarea>
                    </div>

                    <div x-show="mode === 'preview'" x-cloak class="max-w-[70ch] min-h-[420px] space-y-5">
                        <div class="space-y-2 pb-4 border-b border-[#E5E7F0] dark:border-[#262834]">
                            <h2 class="text-[26px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] leading-tight" x-text="title || 'Article title'"></h2>
                            <p x-show="excerpt" class="text-[15px] text-[#5D6078] dark:text-[#A3A6B8]" x-text="excerpt"></p>
                        </div>
                        <div class="blog-editor-canvas" x-html="bodyHtml"></div>
                    </div>

                    <p x-show="inlineUploadMsg" x-cloak x-text="inlineUploadMsg" class="mt-3 text-[12px] font-medium text-[#00865A] dark:text-emerald-400"></p>
                    <p x-show="inlineUploadError" x-cloak role="alert" x-text="inlineUploadError" class="mt-2 text-[12px] font-medium text-[#D92D20] dark:text-rose-400"></p>
                    <x-ui.field-error field="body" />
                </div>
            </div>

            <!-- Single Collapsed Optional Section for Power Users -->
            @if($hasAdvancedTabs)
            <div class="hub-card overflow-hidden">
                <button type="button"
                        @click="advancedOpen = !advancedOpen"
                        :aria-expanded="advancedOpen.toString()"
                        class="w-full px-5 py-4 flex items-center justify-between gap-3 text-left hover:bg-[#FAFBFD] dark:hover:bg-[#111218] transition-colors cursor-pointer">
                    <div>
                        <span class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] block">Advanced options (optional)</span>
                        <span class="text-[12px] text-[#5D6078] dark:text-[#A1A1AA] block mt-0.5">
                            {{ collect([
                                $editorOptions['extra_blocks'] ? 'Extra page blocks' : null,
                                $editorOptions['spell_check'] ? 'spelling & grammar check' : null,
                                $editorOptions['seo'] ? 'SEO & links' : null,
                            ])->filter()->implode(', ') }}
                        </span>
                    </div>
                    <x-ui.icon name="chevron-down" class="w-4 h-4 text-[#5D6078] dark:text-[#A1A1AA] shrink-0 transition-transform" ::class="advancedOpen ? 'rotate-180' : ''" />
                </button>

                <div x-show="advancedOpen" x-cloak class="border-t border-[#E5E7F0] dark:border-[#22242E] p-5 space-y-5">
                    <div class="inline-flex flex-wrap p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#12131A] border border-[#E5E7F0] dark:border-[#22242E] gap-0.5">
                        @if($editorOptions['extra_blocks'])
                        <button type="button" @click="advancedTab = 'blocks'"
                                class="px-3 h-8 rounded-[7px] text-[12.5px] font-medium cursor-pointer transition-colors"
                                :class="advancedTab === 'blocks' ? 'bg-white dark:bg-[#0B0B0D] text-[#1D1E2C] dark:text-[#F5F5F7] font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#A1A1AA]'">
                            Extra blocks <span x-show="sections.length > 0" class="tabular-nums text-primary-ink dark:text-primary-dark-text" x-text="'(' + sections.length + ')'"></span>
                        </button>
                        @endif
                        @if($editorOptions['spell_check'])
                        <button type="button" @click="advancedTab = 'qc'; runProofread()"
                                class="px-3 h-8 rounded-[7px] text-[12.5px] font-medium cursor-pointer transition-colors"
                                :class="advancedTab === 'qc' ? 'bg-white dark:bg-[#0B0B0D] text-[#1D1E2C] dark:text-[#F5F5F7] font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#A1A1AA]'">
                            Check spelling <span x-show="qcStats.errorsCount > 0" class="tabular-nums text-[#D92D20] dark:text-rose-400" x-text="'(' + qcStats.errorsCount + ')'"></span>
                        </button>
                        @endif
                        @if($editorOptions['seo'])
                        <button type="button" @click="advancedTab = 'seo'"
                                class="px-3 h-8 rounded-[7px] text-[12.5px] font-medium cursor-pointer transition-colors"
                                :class="advancedTab === 'seo' ? 'bg-white dark:bg-[#0B0B0D] text-[#1D1E2C] dark:text-[#F5F5F7] font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#A1A1AA]'">
                            SEO &amp; link
                        </button>
                        @endif
                    </div>

                    <!-- TAB 1: EXTRA BLOCKS -->
                    @if($editorOptions['extra_blocks'])
                    <div x-show="advancedTab === 'blocks'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                            <template x-for="tpl in sectionCatalog" :key="tpl.type">
                                <button type="button" @click="addSection(tpl.type)"
                                        class="p-3 rounded-[9px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D] hover:border-primary text-left transition-colors cursor-pointer">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]" x-text="tpl.label"></span>
                                        <span class="text-primary-ink dark:text-primary-dark-text font-semibold">+</span>
                                    </div>
                                    <p class="text-[11px] text-[#5D6078] dark:text-[#A3A6B8] mt-1 leading-snug" x-text="tpl.hint"></p>
                                </button>
                            </template>
                        </div>

                        <div class="space-y-3">
                            <template x-for="(sec, sIdx) in sections" :key="sec.id">
                                <div class="rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-[#FAFBFD] dark:bg-[#111218] overflow-hidden">
                                    <div class="px-4 py-2.5 border-b border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-[12px] font-semibold text-primary-ink dark:text-primary-dark-text" x-text="sectionTypes[sec.type] || sec.type"></span>
                                            <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] truncate max-w-[180px]" x-text="sec.title || 'Untitled block'"></span>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="moveSection(sIdx, -1)" :disabled="sIdx === 0" class="toolbar-btn disabled:opacity-40" title="Move up">&uarr;</button>
                                            <button type="button" @click="moveSection(sIdx, 1)" :disabled="sIdx === sections.length - 1" class="toolbar-btn disabled:opacity-40" title="Move down">&darr;</button>
                                            <button type="button" @click="removeSection(sIdx)" class="toolbar-btn !text-[#D92D20]">Remove</button>
                                        </div>
                                    </div>

                                    <div class="p-4 space-y-3">
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                            <input type="text" x-model="sec.title" @input="refreshOutline(); scheduleLocalBackup()" class="form-input sm:col-span-2" placeholder="Block title">
                                            <select x-model="sec.placement" @change="refreshOutline(); scheduleLocalBackup()" class="form-input">
                                                <option value="before_body">Above article</option>
                                                <option value="after_body">Below article</option>
                                            </select>
                                        </div>

                                        <template x-if="sec.type === 'key_takeaways'">
                                            <div class="space-y-2">
                                                <template x-for="(item, iIdx) in sec.items" :key="iIdx">
                                                    <div class="flex items-center gap-2">
                                                        <input type="text" x-model="sec.items[iIdx]" @input="scheduleLocalBackup()" class="form-input" placeholder="Key takeaway...">
                                                        <button type="button" @click="sec.items.splice(iIdx, 1)" class="btn-icon text-[#D92D20] shrink-0">&times;</button>
                                                    </div>
                                                </template>
                                                <button type="button" @click="sec.items.push('')" class="btn-base btn-secondary btn-sm">+ Add point</button>
                                            </div>
                                        </template>

                                        <template x-if="sec.type === 'rich_text' || sec.type === 'callout'">
                                            <textarea x-model="sec.body_html" @input="scheduleLocalBackup()" rows="3" class="form-input !h-auto py-2.5" placeholder="Block text..."></textarea>
                                        </template>

                                        <template x-if="sec.type === 'quote'">
                                            <div class="space-y-2.5">
                                                <textarea x-model="sec.quote_text" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2.5" placeholder="Quote text..."></textarea>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <input type="text" x-model="sec.author_name" @input="scheduleLocalBackup()" class="form-input" placeholder="Speaker">
                                                    <input type="text" x-model="sec.author_role" @input="scheduleLocalBackup()" class="form-input" placeholder="Role">
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="sec.type === 'metrics_grid'">
                                            <div class="space-y-2">
                                                <template x-for="(card, mIdx) in sec.items" :key="mIdx">
                                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                                        <input type="text" x-model="card.value" @input="scheduleLocalBackup()" class="form-input sm:col-span-3 font-semibold tabular-nums" placeholder="92%">
                                                        <input type="text" x-model="card.label" @input="scheduleLocalBackup()" class="form-input sm:col-span-4" placeholder="Label">
                                                        <input type="text" x-model="card.note" @input="scheduleLocalBackup()" class="form-input sm:col-span-4" placeholder="Note">
                                                        <button type="button" @click="sec.items.splice(mIdx, 1)" class="btn-icon text-[#D92D20] sm:col-span-1">&times;</button>
                                                    </div>
                                                </template>
                                                <button type="button" @click="sec.items.push({ value: '', label: '', note: '' })" class="btn-base btn-secondary btn-sm">+ Add number</button>
                                            </div>
                                        </template>

                                        <template x-if="sec.type === 'timeline'">
                                            <div class="space-y-2">
                                                <template x-for="(ev, tIdx) in sec.items" :key="tIdx">
                                                    <div class="space-y-2 p-2.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#262834]">
                                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                                            <input type="text" x-model="ev.date" @input="scheduleLocalBackup()" class="form-input sm:col-span-4" placeholder="Date">
                                                            <input type="text" x-model="ev.title" @input="scheduleLocalBackup()" class="form-input sm:col-span-7" placeholder="Title">
                                                            <button type="button" @click="sec.items.splice(tIdx, 1)" class="btn-icon text-[#D92D20] sm:col-span-1">&times;</button>
                                                        </div>
                                                        <textarea x-model="ev.description" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2 text-[12.5px]" placeholder="Details"></textarea>
                                                    </div>
                                                </template>
                                                <button type="button" @click="sec.items.push({ date: '', title: '', description: '' })" class="btn-base btn-secondary btn-sm">+ Add event</button>
                                            </div>
                                        </template>

                                        <template x-if="sec.type === 'faq'">
                                            <div class="space-y-2">
                                                <template x-for="(faq, fIdx) in sec.items" :key="fIdx">
                                                    <div class="space-y-2 p-2.5 rounded-[8px] border border-[#E5E7F0] dark:border-[#262834]">
                                                        <div class="flex items-center gap-2">
                                                            <input type="text" x-model="faq.question" @input="scheduleLocalBackup()" class="form-input" placeholder="Question">
                                                            <button type="button" @click="sec.items.splice(fIdx, 1)" class="btn-icon text-[#D92D20] shrink-0">&times;</button>
                                                        </div>
                                                        <textarea x-model="faq.answer" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2 text-[12.5px]" placeholder="Answer"></textarea>
                                                    </div>
                                                </template>
                                                <button type="button" @click="sec.items.push({ question: '', answer: '' })" class="btn-base btn-secondary btn-sm">+ Add question</button>
                                            </div>
                                        </template>

                                        <template x-if="sec.type === 'cta_banner'">
                                            <div class="space-y-2.5">
                                                <textarea x-model="sec.description" @input="scheduleLocalBackup()" rows="2" class="form-input !h-auto py-2.5" placeholder="Short invitation..."></textarea>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <input type="text" x-model="sec.button_label" @input="scheduleLocalBackup()" class="form-input" placeholder="Button label">
                                                    <input type="text" x-model="sec.button_url" @input="scheduleLocalBackup()" class="form-input font-mono text-[12px]" placeholder="/videos">
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#22242E] space-y-2.5">
                            <p class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Show on published page</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach([
                                    ['name' => 'article_settings[show_hero_media]', 'model' => 'articleSettings.show_hero_media', 'label' => 'Cover image or video'],
                                    ['name' => 'article_settings[show_meta_bar]', 'model' => 'articleSettings.show_meta_bar', 'label' => 'Date and read time'],
                                    ['name' => 'article_settings[show_companion_video]', 'model' => 'articleSettings.show_companion_video', 'label' => 'Companion video'],
                                    ['name' => 'article_settings[show_gallery]', 'model' => 'articleSettings.show_gallery', 'label' => 'Photo gallery'],
                                    ['name' => 'article_settings[show_tags]', 'model' => 'articleSettings.show_tags', 'label' => 'Tags'],
                                    ['name' => 'article_settings[show_related_posts]', 'model' => 'articleSettings.show_related_posts', 'label' => 'Related articles'],
                                    ['name' => 'article_settings[show_share_bar]', 'model' => 'articleSettings.show_share_bar', 'label' => 'Share button'],
                                ] as $reg)
                                    <x-ui.toggle :name="$reg['name']" :label="$reg['label']" x-model="{{ $reg['model'] }}" />
                                @endforeach
                                <x-ui.toggle name="show_toc" label="Table of contents" :checked="(bool) old('show_toc', $blog?->show_toc ?? true)" />
                                <x-ui.toggle name="show_author_box" label="Author bio" :checked="(bool) old('show_author_box', $blog?->show_author_box ?? true)" />
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: CHECK SPELLING -->
                    @endif
                    @if($editorOptions['spell_check'])
                    <div x-show="advancedTab === 'qc'" x-cloak class="space-y-4">
                        <!-- Writing Score & Controls Header -->
                        <div class="p-4 rounded-[11px] bg-[#F7F8FC] dark:bg-[#12131B] border border-[#E5E7F0] dark:border-[#22242E] flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-4 min-w-0">
                                <div class="w-12 h-12 rounded-[11px] flex flex-col items-center justify-center shrink-0 border"
                                     :class="writingScore >= 85 ? 'bg-[#E8F8F1] dark:bg-emerald-500/15 border-[#00865A]/25 text-[#00865A] dark:text-emerald-400' : (writingScore >= 65 ? 'bg-[#FFF5DF] dark:bg-amber-500/15 border-[#D97706]/30 text-[#B45309] dark:text-amber-300' : 'bg-[#FEF2F2] dark:bg-rose-500/15 border-[#D92D20]/30 text-[#D92D20] dark:text-rose-400')">
                                    <span class="text-[17px] font-bold leading-none tabular-nums" x-text="writingScore"></span>
                                    <span class="text-[9px] font-semibold uppercase tracking-wide mt-0.5">Score</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[12.5px] font-medium tabular-nums">
                                        <span class="text-[#D92D20] dark:text-rose-400"><span class="font-semibold" x-text="liveBreakdown.spelling"></span> spelling</span>
                                        <span class="text-[#B45309] dark:text-amber-300"><span class="font-semibold" x-text="liveBreakdown.grammar"></span> grammar</span>
                                        <span class="text-[#1D4ED8] dark:text-blue-400"><span class="font-semibold" x-text="liveBreakdown.style"></span> style</span>
                                    </div>
                                    <p class="text-[12px] text-[#5D6078] dark:text-[#A3A6B8] mt-0.5" x-text="(qcStats.readabilityLabel || 'Live check active') + (liveCheckStatus === 'offline' ? ' · Offline (local rules active)' : '')"></p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <input type="hidden" name="article_settings[spelling_locale]" :value="articleSettings.spelling_locale">
                                <div class="inline-flex p-0.5 rounded-[8px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#262834]">
                                    @foreach(['en-IN' => 'IN', 'en-GB' => 'UK', 'en-US' => 'US'] as $locCode => $locShort)
                                        <button type="button" @click="switchLocale('{{ $locCode }}')"
                                                class="px-2.5 h-7 rounded-[6px] text-[11.5px] font-medium cursor-pointer transition-colors"
                                                :class="articleSettings.spelling_locale === '{{ $locCode }}' ? 'bg-primary-soft text-primary-ink dark:text-primary-dark-text font-semibold' : 'text-[#5D6078] dark:text-[#A3A6B8]'">{{ $locShort }}</button>
                                    @endforeach
                                </div>
                                <button type="button" @click="runProofread()" class="btn-base btn-secondary btn-sm">Instant check</button>
                                <button type="button" @click="runDeepGrammarCheck()" :disabled="deepChecking" class="btn-base btn-primary btn-sm">
                                    <span x-text="deepChecking ? 'Scanning...' : 'Deep check'"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Category Filter Pills & Bulk Actions -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="inline-flex flex-wrap items-center gap-1">
                                @foreach(['all' => 'All', 'spelling' => 'Spelling', 'grammar' => 'Grammar', 'style' => 'Style'] as $fk => $fl)
                                    <button type="button" @click="qcFilter = '{{ $fk }}'"
                                            class="px-2.5 h-7 rounded-[7px] text-[12px] border transition-colors cursor-pointer"
                                            :class="qcFilter === '{{ $fk }}' ? 'bg-primary-soft border-primary-border text-primary-ink dark:text-primary-dark-text font-semibold' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#262834] text-[#5D6078] dark:text-[#A3A6B8]'">
                                        {{ $fl }}
                                    </button>
                                @endforeach
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" x-show="qcIssues.some(i => i.canAutoFix && i.kind === 'spelling')" @click="fixAllSafeIssues()" class="btn-base btn-secondary btn-sm">Fix all spelling</button>
                                <button type="button" x-show="liveIssueCount > 0" @click="jumpToNextLiveIssue()" class="btn-base btn-secondary btn-sm">Next in text &rarr;</button>
                            </div>
                        </div>

                        <p x-show="deepCheckNote" x-cloak x-text="deepCheckNote" class="text-[12px] font-medium px-3 py-2 rounded-[8px] bg-primary-soft border border-primary-border text-[#1D1E2C] dark:text-[#F5F5F7]"></p>

                        <!-- Issues Feed -->
                        <div class="space-y-2 max-h-[380px] overflow-y-auto pr-0.5">
                            <div x-show="filteredQcIssues.length === 0" class="p-6 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] text-center text-[13px] text-[#5D6078] dark:text-[#A3A6B8]">
                                No issues in this filter — your writing looks sharp.
                            </div>
                            <template x-for="issue in filteredQcIssues" :key="issue.id">
                                <div class="p-3.5 rounded-[10px] border border-[#E5E7F0] dark:border-[#262834] bg-white dark:bg-[#0D0E12] space-y-2">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0 space-y-1 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                                <span class="px-2 py-0.5 rounded-[5px] font-semibold"
                                                      :class="issue.kind === 'spelling'
                                                          ? 'bg-[#FEF2F2] dark:bg-rose-500/20 text-[#D92D20] dark:text-rose-300'
                                                          : (issue.kind === 'style'
                                                              ? 'bg-[#EFF6FF] dark:bg-blue-500/20 text-[#1D4ED8] dark:text-blue-300'
                                                              : 'bg-[#FFF5DF] dark:bg-amber-500/20 text-[#B45309] dark:text-amber-300')"
                                                      x-text="issue.category"></span>
                                                <span class="text-[#686B84] dark:text-[#8E93AA]" x-text="issue.fieldLabel"></span>
                                            </div>
                                            <p class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]" x-text="issue.message"></p>
                                            <p class="text-[12px] font-mono text-[#5D6078] dark:text-[#A3A6B8] break-words">
                                                <span x-text="issue.snippet.before"></span><span class="px-0.5 rounded underline font-semibold" :class="issue.kind === 'spelling' ? 'text-[#D92D20] dark:text-rose-400 bg-[#FEF2F2] dark:bg-rose-500/15' : (issue.kind === 'style' ? 'text-[#1D4ED8] dark:text-blue-400 bg-[#EFF6FF] dark:bg-blue-500/15' : 'text-[#B45309] dark:text-amber-300 bg-[#FFF5DF] dark:bg-amber-500/15')" x-text="issue.snippet.match"></span><span x-text="issue.snippet.after"></span>
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button" x-show="issue.fieldId === 'body'" @click="focusIssueInEditor(issue)" class="btn-base btn-ghost btn-sm !h-7 !px-2 !text-[11.5px]">Show</button>
                                            <button type="button" @click="ignoreQcIssue(issue)" class="btn-base btn-secondary btn-sm !h-7 !px-2.5 !text-[11.5px]">Ignore</button>
                                        </div>
                                    </div>

                                    <div x-show="issue.replacements && issue.replacements.length" class="flex flex-wrap items-center gap-1.5 pt-1">
                                        <template x-for="(rep, rIdx) in (issue.replacements || []).slice(0, 4)" :key="issue.id + '-rep-' + rIdx">
                                            <button type="button" @click="applyQcFix(issue, rep)"
                                                    class="px-2.5 h-7 rounded-[7px] text-[12px] font-semibold cursor-pointer transition-colors"
                                                    :class="rIdx === 0
                                                        ? 'bg-primary text-[var(--color-on-primary)] hover:bg-primary-hover'
                                                        : 'bg-[#F4F5FA] dark:bg-[#1E202C] text-[#1D1E2C] dark:text-[#F4F5FA] border border-[#E5E7F0] dark:border-[#2C2F40] hover:border-primary'"
                                                    x-text="rep"></button>
                                        </template>
                                        <button type="button"
                                                x-show="issue.kind === 'spelling' && issue.original"
                                                @click="addWordToDictionary(issue.original)"
                                                class="px-2.5 h-7 rounded-[7px] text-[11.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer">
                                            + Add to dictionary
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Personal Dictionary & Ignored Management -->
                        <details class="pt-3 border-t border-[#E5E7F0] dark:border-[#22242E]" x-show="customDictionary.length > 0 || ignoredQcKeys.length > 0">
                            <summary class="text-[12px] font-medium text-[#5D6078] dark:text-[#A3A6B8] cursor-pointer">
                                Personal dictionary (<span x-text="customDictionary.length"></span>) &middot; Ignored (<span x-text="ignoredQcKeys.length"></span>)
                            </summary>
                            <div class="pt-3 space-y-3">
                                <div x-show="customDictionary.length > 0" class="flex flex-wrap gap-1.5">
                                    <template x-for="dw in customDictionary" :key="'dict-' + dw">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#F4F5FA] dark:bg-[#1E202C] border border-[#E5E7F0] dark:border-[#2C2F40] text-[12px] text-[#1D1E2C] dark:text-[#F4F5FA]">
                                            <span x-text="dw"></span>
                                            <button type="button" @click="removeDictionaryWord(dw)" class="text-[#686B84] hover:text-[#D92D20] cursor-pointer" :aria-label="'Remove ' + dw">&times;</button>
                                        </span>
                                    </template>
                                </div>
                                <button type="button" x-show="ignoredQcKeys.length > 0" @click="ignoredQcKeys = []; runProofread(); updateLiveHighlights()" class="btn-base btn-secondary btn-sm">
                                    Reset ignored (<span x-text="ignoredQcKeys.length"></span>)
                                </button>
                            </div>
                        </details>
                    </div>

                    <!-- TAB 3: SEO & LINK -->
                    @endif
                    @if($editorOptions['seo'])
                    <div x-show="advancedTab === 'seo'" x-cloak class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="blog_subtitle" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Subheadline</label>
                                <input id="blog_subtitle" type="text" name="subtitle" x-model="subtitle" @input="scheduleLocalBackup(); scheduleProofread()" class="form-input" placeholder="Optional line under title">
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="blog_slug" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Page link slug</label>
                                    <button type="button" @click="regenerateSlug()" class="text-[11.5px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer">Reset</button>
                                </div>
                                <input id="blog_slug" type="text" name="slug" x-model="slug" @input="slugManuallyEdited = true; scheduleLocalBackup()" class="form-input font-mono text-[12px]" placeholder="auto-from-title">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="seo_title" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Search title</label>
                                <span class="text-[11px] font-mono tabular-nums text-[#5D6078] dark:text-[#A3A6B8]" x-text="(seoTitle || title).length + ' / 60'"></span>
                            </div>
                            <input id="seo_title" type="text" name="seo_title" x-model="seoTitle" class="form-input" placeholder="Defaults to your article title">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="seo_description" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Search description</label>
                                <span class="text-[11px] font-mono tabular-nums text-[#5D6078] dark:text-[#A3A6B8]" x-text="(seoDescription || excerpt).length + ' / 160'"></span>
                            </div>
                            <textarea id="seo_description" name="seo_description" x-model="seoDescription" rows="2" class="form-input !h-auto py-2.5" placeholder="Defaults to your short summary"></textarea>
                        </div>

                        <div class="p-3.5 rounded-[9px] border border-[#E5E7F0] dark:border-[#262834] bg-[#F9FAFD] dark:bg-[#14151D] space-y-0.5">
                            <span class="text-[11px] text-[#5D6078] dark:text-[#A3A6B8] block">Google preview</span>
                            <div class="text-[12px] text-[#00865A] dark:text-emerald-400 font-mono truncate" x-text="'https://' + domainHost + '/blogs/' + (slug || 'article-slug')"></div>
                            <div class="text-[15.5px] text-[#2877C7] dark:text-sky-400 font-semibold truncate" x-text="(seoTitle || title || 'Article title') + ' — Fmmedia'"></div>
                            <p class="text-[12.5px] text-[#5D6078] dark:text-[#A3A6B8] line-clamp-2" x-text="seoDescription || excerpt || 'Your summary appears here.'"></p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#E5E7F0] dark:border-[#22242E]">
                            <div>
                                <label for="custom_byline" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Custom author line</label>
                                <input id="custom_byline" type="text" name="article_settings[custom_byline]" x-model="articleSettings.custom_byline" class="form-input" placeholder="Optional">
                            </div>
                            <div>
                                <label for="canonical_url" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Original source URL</label>
                                <input id="canonical_url" type="url" name="article_settings[canonical_url]" x-model="articleSettings.canonical_url" class="form-input font-mono text-[12px]" placeholder="https://...">
                            </div>
                        </div>

                        <input type="hidden" name="article_settings[header_align]" :value="articleSettings.header_align">
                        <input type="hidden" name="article_settings[canvas_width]" :value="articleSettings.canvas_width">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <x-ui.toggle name="article_settings[enable_dropcap]" label="Large first letter" x-model="articleSettings.enable_dropcap" />
                            <x-ui.toggle name="article_settings[show_reading_progress]" label="Reading progress bar" x-model="articleSettings.show_reading_progress" />
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- ============================================================= -->
        <!-- SINGLE CALM RIGHT SIDEBAR: COVER, CATEGORY, STATUS, TAGS      -->
        <!-- ============================================================= -->
        <div class="xl:col-span-4 space-y-5 min-w-0">
            <div class="hub-card p-5 space-y-5">

                <!-- Cover Photo -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label for="blog_cover_file" class="text-[13.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Cover photo</label>
                        <button type="button" x-show="coverPreview" x-cloak @click="clearCoverPreview()" class="text-[12px] font-medium text-[#D92D20] hover:underline cursor-pointer">Remove</button>
                    </div>

                    <template x-if="coverPreview">
                        <div class="space-y-2">
                            <div class="aspect-video rounded-[10px] overflow-hidden border border-[#E5E7F0] dark:border-[#262834] bg-[#14151D]">
                                <img :src="coverPreview" alt="Cover preview" class="w-full h-full object-cover">
                            </div>
                            <label for="blog_cover_file" class="inline-flex text-[12px] font-medium text-primary-ink dark:text-primary-dark-text hover:underline cursor-pointer">Change cover photo</label>
                        </div>
                    </template>

                    <label x-show="!coverPreview"
                           for="blog_cover_file"
                           class="flex flex-col items-center justify-center gap-1.5 py-7 px-4 rounded-[10px] border border-dashed border-[#CFD3E2] dark:border-[#343746] bg-[#F9FAFD] dark:bg-[#14151D] hover:border-primary hover:bg-primary-soft/40 transition-colors cursor-pointer text-center">
                        <x-ui.icon name="image-plus" class="w-5 h-5 text-primary-ink dark:text-primary-dark-text" />
                        <span class="text-[13px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FA]">Click to add cover photo</span>
                        <span class="text-[11.5px] text-[#686B84] dark:text-[#8E93AA]">JPG, PNG, or WebP</span>
                    </label>

                    <input id="blog_cover_file" type="file" name="cover_file" accept="image/*" @change="previewCoverFile($event.target)" class="sr-only">
                    <x-ui.field-error field="cover_file" />
                </div>

                <div class="border-t border-[#E5E7F0] dark:border-[#22242E] pt-4 space-y-4">
                    @if($canPublish)
                        <div>
                            <span class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Status</span>
                            <div class="grid grid-cols-2 p-1 rounded-[9px] bg-[#F4F5FA] dark:bg-[#12131A] border border-[#E5E7F0] dark:border-[#22242E]">
                                <button type="button" @click="publishStatus = 'draft'"
                                        class="h-8 rounded-[7px] text-[12.5px] font-medium cursor-pointer transition-colors"
                                        :class="publishStatus === 'draft' ? 'bg-white dark:bg-[#0B0B0D] text-[#1D1E2C] dark:text-[#F5F5F7] font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Draft</button>
                                <button type="button" @click="publishStatus = 'published'"
                                        class="h-8 rounded-[7px] text-[12.5px] font-medium cursor-pointer transition-colors"
                                        :class="publishStatus === 'published' ? 'bg-white dark:bg-[#0B0B0D] text-[#00865A] dark:text-emerald-400 font-semibold shadow-xs' : 'text-[#5D6078] dark:text-[#A1A1AA]'">Published</button>
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-[9px] bg-[#F4F5FA] dark:bg-[#14151D] text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">
                            @if(auth()->user()->hasRole('Creator') && $autoApproveEnabled)
                                Auto-approve is on — your article publishes right away.
                            @else
                                Your article will be saved as a draft for an admin to review.
                            @endif
                        </div>
                    @endif

                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Category</label>
                        <x-ui.select name="category_id" :value="(string) old('category_id', $blog?->category_id ?? '')" :options="$catSelectOpts" />
                    </div>

                    <div>
                        <label for="blog_tags" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Tags</label>
                        <input id="blog_tags" type="text" name="tags_input" value="{{ $initialTags }}" class="form-input" placeholder="News, Events, Guide">
                    </div>
                </div>

                <!-- Optional Details tucked neatly away -->
                @if($hasMoreDetails)
                <details class="pt-3 border-t border-[#E5E7F0] dark:border-[#22242E] group">
                    <summary class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#A3A6B8] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer flex items-center justify-between">
                        <span>More details</span>
                        <x-ui.icon name="chevron-down" class="w-4 h-4 transition-transform group-open:rotate-180" />
                    </summary>

                    <div class="pt-4 space-y-3.5">
                        @if($canPublish)
                            <div>
                                <label for="blog_published_at" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Publish date</label>
                                <input id="blog_published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $blog?->published_at?->format('Y-m-d\TH:i')) }}" class="form-input">
                            </div>
                        @endif

                        @if($editorOptions['metadata'])
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Article format</label>
                            <x-ui.select name="format_label" :value="old('format_label', $blog?->format_label ?? 'Feature Article')" :options="$formatSelectOpts" />
                        </div>

                        <input type="text" name="cover_caption" value="{{ old('cover_caption', $blog?->cover_caption) }}" class="form-input" placeholder="Cover photo caption (optional)">
                        @endif

                        @if($canFeature)
                            <div class="space-y-2">
                                <x-ui.toggle name="is_featured" label="Feature on /blogs" :checked="(bool) old('is_featured', $blog?->is_featured)" />
                                <x-ui.toggle name="is_breaking" label="Breaking news badge" :checked="(bool) old('is_breaking', $blog?->is_breaking)" />
                            </div>
                        @endif

                        @if($editorOptions['metadata'])
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="blog_location" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">City</label>
                                <input id="blog_location" type="text" name="location_tag" value="{{ old('location_tag', $blog?->location_tag) }}" class="form-input" placeholder="New Delhi">
                            </div>
                            <div>
                                <label for="blog_read_time" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Read min</label>
                                <input id="blog_read_time" type="number" min="1" max="120" name="read_time_minutes" value="{{ old('read_time_minutes', $blog?->read_time_minutes) }}" class="form-input tabular-nums" placeholder="Auto">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Layout</label>
                                <x-ui.select name="layout_style" :value="old('layout_style', $blog?->layout_style ?? 'standard')" :options="$layoutSelectOpts" />
                            </div>
                            <div>
                                <label for="blog_accent" class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Accent hex</label>
                                <input id="blog_accent" type="text" name="accent_color" x-model="accentColor" class="form-input font-mono" placeholder="#673DE6">
                            </div>
                        </div>
                        @endif

                        @if($editorOptions['media_upload'])
                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#22242E] space-y-2.5">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Cover from library or URL</label>
                            <x-ui.select name="media_asset_id" :value="(string) old('media_asset_id', $blog?->media_asset_id ?? '')" :options="$coverAssetOpts" :searchable="true" />
                            <input type="url" name="cover_image_url" value="{{ old('cover_image_url', $blog?->cover_image_url) }}" class="form-input font-mono text-[12px]" placeholder="https://...">
                        </div>
                        @endif

                        @if($editorOptions['video_gallery'])
                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#22242E] space-y-2.5">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Video (optional, max {{ $maxUploadSizeMb }}MB)</label>
                            <input type="file" name="video_file" accept="video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm,.m4v" class="block w-full text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">
                            <x-ui.field-error field="video_file" />
                            <x-ui.select name="video_asset_id" :value="(string) old('video_asset_id', $blog?->video_asset_id ?? '')" :options="$videoAssetOpts" placeholder="Pick video from library" />
                            <input type="url" name="video_url" value="{{ old('video_url', $blog?->video_url) }}" class="form-input font-mono text-[12px]" placeholder="Or YouTube / video URL">
                        </div>

                        <div class="pt-3 border-t border-[#E5E7F0] dark:border-[#22242E] space-y-2.5">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Gallery photos (optional)</label>
                            <input type="file" name="gallery_files[]" multiple accept="image/*" class="block w-full text-[12px] text-[#5D6078] dark:text-[#A3A6B8]">
                            @if($mediaAssets->isNotEmpty())
                                <div class="grid grid-cols-3 gap-2 max-h-40 overflow-y-auto pt-1">
                                    @foreach($mediaAssets as $imgOpt)
                                        <label class="relative aspect-square rounded-[7px] overflow-hidden border cursor-pointer" :class="galleryIds.includes('{{ $imgOpt->id }}') ? 'ring-2 ring-primary border-primary' : 'border-[#E5E7F0] dark:border-[#262834]'">
                                            <input type="checkbox" name="gallery_media_ids[]" value="{{ $imgOpt->id }}" x-model="galleryIds" class="sr-only">
                                            <img src="{{ $imgOpt->thumbnail_url }}" alt="{{ $imgOpt->original_name }}" class="w-full h-full object-cover">
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        @endif
                    </div>
                </details>
                @endif
            </div>
        </div>
    </form>

    <!-- Mobile Sticky Action Bar -->
    <div class="sm:hidden fixed bottom-[64px] left-0 right-0 z-30 bg-white/95 dark:bg-[#0B0B0D]/95 backdrop-blur-md border-t border-[#E5E7F0] dark:border-[#262834] px-4 py-2.5 flex items-center justify-between gap-2">
        <span class="text-[12px] text-[#5D6078] dark:text-[#A3A6B8] tabular-nums" x-text="wordCount + ' words'"></span>
        <div class="flex items-center gap-2">
            @if(!$isEdit && $canPublish)
                <button type="button" @click="saveWithStatus('draft')" class="btn-base btn-secondary btn-sm">Draft</button>
                <button type="button" @click="saveWithStatus('published')" class="btn-base btn-primary btn-sm">Publish</button>
            @else
                <button type="submit" form="blog-studio-form" class="btn-base btn-primary btn-sm">{{ $isEdit ? 'Save' : 'Save draft' }}</button>
            @endif
        </div>
    </div>

    <!-- LIBRARY MEDIA INSERT MODAL -->
    <x-ui.modal show="showLibraryModal" title="Insert media" size="lg">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input type="text" x-model="libSearch" @input.debounce.250ms="loadLibrary()" placeholder="Search files..." class="form-input sm:w-64">
                <input type="text" x-model="pendingAssetCaption" placeholder="Optional caption..." class="form-input sm:w-64">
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
    <x-ui.modal show="showLinkModal" title="Insert link" size="md">
        <div class="space-y-4">
            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Web address (URL)</label>
                <input type="text" x-model="linkDraftUrl" class="form-input font-mono text-[13px]" placeholder="https://...">
            </div>
            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1">Link text (optional)</label>
                <input type="text" x-model="linkDraftText" class="form-input" placeholder="Click here">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="showLinkModal = false" class="btn-base btn-secondary btn-sm">Cancel</button>
                <button type="button" @click="confirmInsertLink()" class="btn-base btn-primary btn-sm">Insert link</button>
            </div>
        </div>
    </x-ui.modal>
</div>
@endsection
