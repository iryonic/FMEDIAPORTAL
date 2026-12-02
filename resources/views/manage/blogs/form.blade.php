@extends('layouts.app')

@php
    $isEdit = $blog !== null;
    $initialBody = \App\Models\BlogPost::sanitizeRichBody((string) old('body', $blog ? $blog->rendered_body : ''));
    $initialGalleryIds = collect(old('gallery_media_ids', $blog?->gallery_media_ids ?? []))
        ->map(fn ($id) => (string) $id)
        ->values()
        ->all();
    $initialTags = old('tags_input', is_array($blog?->tags) ? implode(', ', $blog->tags) : '');
    $initialCoverPreview = $blog?->resolved_cover_url ?? '';
@endphp

@section('title', $isEdit ? 'Edit Rich Article' : 'Write Rich Article')
@section('page_title', $isEdit ? 'Edit Rich Article' : 'Write Rich Article')

@push('styles')
<style>
    .blog-editor-canvas h2 { font-size: 1.55rem; font-weight: 700; margin: 1.4rem 0 0.6rem; color: #111114; line-height: 1.25; }
    .blog-editor-canvas h3 { font-size: 1.22rem; font-weight: 700; margin: 1.1rem 0 0.45rem; color: #111114; }
    .blog-editor-canvas p { margin: 0.7rem 0; line-height: 1.75; color: #27272A; }
    .blog-editor-canvas blockquote { border-left: 4px solid #FFD426; background: #FFFBEB; padding: 0.85rem 1.1rem; margin: 1rem 0; font-style: italic; color: #111114; }
    .blog-editor-canvas ul { list-style: disc; padding-left: 1.5rem; margin: 0.75rem 0; }
    .blog-editor-canvas ol { list-style: decimal; padding-left: 1.5rem; margin: 0.75rem 0; }
    .blog-editor-canvas figure { margin: 1.15rem 0; background: #F4F4F5; padding: 0.65rem; border-radius: 10px; border: 1px solid #E4E4E7; }
    .blog-editor-canvas figure img, .blog-editor-canvas figure video { width: 100%; max-height: 380px; object-fit: cover; border-radius: 6px; }
    .blog-editor-canvas figcaption { font-size: 12px; color: #52525B; margin-top: 0.45rem; }
    .blog-editor-canvas .editorial-callout { border: 1px solid #111114; background: #F5F5F0; padding: 1rem 1.2rem; border-radius: 10px; margin: 1rem 0; }
    .blog-editor-canvas a { color: #0F172A; text-decoration: underline; text-decoration-color: #FFD426; text-decoration-thickness: 2px; }
</style>
@endpush

@section('content')
<div x-data="blogRichComposer()" x-init="init()" class="space-y-6">
    <x-ui.page-header
        :title="$isEdit ? 'Edit editorial article' : 'Write rich editorial article'"
        description="Industry-level rich composer with inline photos/videos, gallery uploads, layout presets, datelines, and SEO metadata">
        <x-slot:actions>
            @if($isEdit)
                <a href="{{ route('manage.blogs.preview', $blog) }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-mobile-touch">
                    <i data-lucide="eye" class="w-4 h-4"></i>
                    <span>Live preview</span>
                </a>
            @endif
            <a href="{{ route('manage.blogs.index') }}" class="btn-base btn-secondary btn-mobile-touch">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Back to blogs</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <form action="{{ $isEdit ? route('manage.blogs.update', $blog) : route('manage.blogs.store') }}"
          method="POST"
          enctype="multipart/form-data"
          @submit="syncBeforeSubmit()"
          class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
          data-single-submit>
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="editor_customization_mounted" value="1">

        <!-- LEFT 8 COLS: RICH STORY COMPOSER -->
        <div class="xl:col-span-8 space-y-6">
            <div class="hub-card p-5 sm:p-6 space-y-5">
                <div>
                    <label for="blog_title" class="form-label">Headline <span class="text-[#DC2626]">*</span></label>
                    <input id="blog_title" type="text" name="title" value="{{ old('title', $blog?->title) }}" required class="form-input text-[17px] font-semibold @error('title') !border-[#DC2626] @enderror" placeholder="e.g. Inside India's Clean Energy Corridors: From Ladakh to Kutch">
                    <x-ui.field-error field="title" />
                </div>

                <div>
                    <label for="blog_subtitle" class="form-label">Subheadline / Story Deck</label>
                    <input id="blog_subtitle" type="text" name="subtitle" value="{{ old('subtitle', $blog?->subtitle) }}" class="form-input @error('subtitle') !border-[#DC2626] @enderror" placeholder="Compelling second line shown directly below the display headline">
                    <x-ui.field-error field="subtitle" />
                </div>

                <div>
                    <label for="blog_excerpt" class="form-label">Summary Excerpt (Listing & Social Cards)</label>
                    <textarea id="blog_excerpt" name="excerpt" rows="2" class="form-input @error('excerpt') !border-[#DC2626] @enderror" placeholder="Short two-sentence lead shown on /blogs listing cards">{{ old('excerpt', $blog?->excerpt) }}</textarea>
                    <x-ui.field-error field="excerpt" />
                </div>
            </div>

            <!-- RICH TEXT & MULTIMEDIA BODY WORKSPACE -->
            <div class="hub-card overflow-hidden">
                <div class="px-4 sm:px-5 py-3 bg-[#F4F4F5] border-b border-[#E4E4E7] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="setEditorMode('visual')" class="px-3 py-1.5 rounded-[8px] text-[12px] font-semibold transition-colors" :class="mode === 'visual' ? 'bg-[#111114] text-[#FFD426]' : 'bg-white text-[#52525B] border border-[#E4E4E7]'">Visual Editor</button>
                        <button type="button" @click="setEditorMode('source')" class="px-3 py-1.5 rounded-[8px] text-[12px] font-semibold transition-colors" :class="mode === 'source' ? 'bg-[#111114] text-[#FFD426]' : 'bg-white text-[#52525B] border border-[#E4E4E7]'">HTML Source</button>
                        <button type="button" @click="setEditorMode('preview')" class="px-3 py-1.5 rounded-[8px] text-[12px] font-semibold transition-colors" :class="mode === 'preview' ? 'bg-[#111114] text-[#FFD426]' : 'bg-white text-[#52525B] border border-[#E4E4E7]'">Reader Preview</button>
                    </div>
                    <div class="text-[12px] text-[#52525B] font-mono tabular-nums">
                        <span x-text="wordCount + ' words'"></span> &bull; ~<span x-text="estimatedMinutes + ' min read'"></span>
                    </div>
                </div>

                <!-- Formatting Toolbar -->
                <div x-show="mode === 'visual'" class="px-4 py-2.5 bg-white border-b border-[#E4E4E7] flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="formatBlock('h2')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] font-bold hover:bg-[#F4F4F5]" title="Section Heading (H2)">H2</button>
                    <button type="button" @click="formatBlock('h3')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] font-semibold hover:bg-[#F4F4F5]" title="Subheading (H3)">H3</button>
                    <button type="button" @click="exec('bold')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] font-bold hover:bg-[#F4F4F5]" title="Bold">B</button>
                    <button type="button" @click="exec('italic')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] italic hover:bg-[#F4F4F5]" title="Italic">I</button>
                    <button type="button" @click="exec('insertUnorderedList')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] hover:bg-[#F4F4F5]" title="Bullets">• List</button>
                    <button type="button" @click="exec('insertOrderedList')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] hover:bg-[#F4F4F5]" title="Numbered List">1. List</button>
                    <button type="button" @click="insertQuote()" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] hover:bg-[#F4F4F5]" title="Pull Quote">“ Quote</button>
                    <button type="button" @click="insertCallout()" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] hover:bg-[#F4F4F5]" title="Fact / Key Takeaway Callout">Callout</button>
                    <button type="button" @click="insertLink()" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] hover:bg-[#F4F4F5]" title="Insert Link">Link</button>
                    <button type="button" @click="exec('insertHorizontalRule')" class="px-2.5 py-1.5 rounded-[7px] border border-[#E4E4E7] text-[12px] hover:bg-[#F4F4F5]" title="Divider">—</button>

                    <span class="h-5 w-px bg-[#E4E4E7] mx-1"></span>

                    <label class="px-2.5 py-1.5 rounded-[7px] bg-[#111114] text-[#FFD426] text-[12px] font-semibold cursor-pointer inline-flex items-center gap-1.5 hover:opacity-90">
                        <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                        <span x-text="inlineUploading ? 'Uploading...' : 'Upload & Insert Photo/Video'"></span>
                        <input type="file" accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.mp4,.mov,.webm" @change="uploadInlineMedia($event.target)" class="sr-only">
                    </label>

                    <button type="button" @click="openLibraryInsert()" class="px-2.5 py-1.5 rounded-[7px] bg-[#F4F4F5] border border-[#E4E4E7] text-[#111114] text-[12px] font-semibold inline-flex items-center gap-1.5 hover:bg-[#E4E4E7]">
                        <i data-lucide="images" class="w-3.5 h-3.5"></i>
                        <span>Insert from Library</span>
                    </button>
                </div>

                <!-- Visual Canvas -->
                <div class="p-5 sm:p-6">
                    <div x-show="mode === 'visual'"
                         x-ref="visualEditor"
                         contenteditable="true"
                         @input="onVisualInput()"
                         @blur="onVisualInput()"
                         class="blog-editor-canvas min-h-[380px] max-h-[680px] overflow-y-auto p-4 rounded-[10px] border border-[#E4E4E7] focus:outline-none focus:border-[#111114] bg-white text-[15px]"></div>

                    <div x-show="mode === 'source'" x-cloak>
                        <textarea id="blog_body"
                                  name="body"
                                  x-ref="bodyInput"
                                  x-model="bodyHtml"
                                  @input="updateMetrics()"
                                  rows="18"
                                  class="form-input font-mono text-[13px] leading-relaxed @error('body') !border-[#DC2626] @enderror"
                                  placeholder="Write rich editorial HTML or paragraphs..."></textarea>
                    </div>

                    <div x-show="mode === 'preview'" x-cloak class="blog-editor-canvas min-h-[380px] p-5 rounded-[10px] border border-[#E4E4E7] bg-[#FAFAF8]" x-html="bodyHtml"></div>

                    <x-ui.field-error field="body" />
                    <p x-show="inlineUploadMsg" x-text="inlineUploadMsg" class="text-[12px] font-medium text-[#15803D] mt-2"></p>
                </div>
            </div>
        </div>

        <!-- RIGHT 4 COLS: MEDIA, LAYOUT CUSTOMIZATION, SEO & PUBLISHING -->
        <div class="xl:col-span-4 space-y-6">
            <!-- Media Assets: Cover, Video & Gallery -->
            <div class="hub-card p-5 sm:p-6 space-y-4">
                <h3 class="text-[15px] font-semibold text-[#111114] pb-2.5 border-b border-[#E4E4E7]">Story media & uploads</h3>

                <template x-if="coverPreview">
                    <div class="aspect-[16/9] rounded-[10px] overflow-hidden border border-[#E4E4E7] bg-[#18181B]">
                        <img :src="coverPreview" alt="Cover preview" class="w-full h-full object-cover">
                    </div>
                </template>

                <div>
                    <label for="blog_cover_file" class="form-label">Upload cover image</label>
                    <input id="blog_cover_file" type="file" name="cover_file" accept="image/*" @change="previewCoverFile($event.target)" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold @error('cover_file') !border-[#DC2626] @enderror">
                    <x-ui.field-error field="cover_file" />
                </div>

                <div>
                    <label for="blog_asset" class="form-label">Or pick cover from Media Library</label>
                    <select id="blog_asset" name="media_asset_id" class="form-input">
                        <option value="">None (use upload or URL)</option>
                        @foreach($mediaAssets as $m)
                            <option value="{{ $m->id }}" {{ old('media_asset_id', $blog?->media_asset_id) == $m->id ? 'selected' : '' }}>{{ $m->original_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label for="blog_cover_url" class="form-label">Or external cover URL</label>
                        <input id="blog_cover_url" type="url" name="cover_image_url" value="{{ old('cover_image_url', $blog?->cover_image_url) }}" class="form-input" placeholder="https://...">
                    </div>
                    <div>
                        <label for="blog_cover_caption" class="form-label">Photo credit / cover caption</label>
                        <input id="blog_cover_caption" type="text" name="cover_caption" value="{{ old('cover_caption', $blog?->cover_caption) }}" class="form-input" placeholder="Photo: Towseef Dar / Fmmedia Srinagar">
                    </div>
                </div>

                <div class="pt-3 border-t border-[#E4E4E7] space-y-3">
                    <label for="blog_video_file" class="form-label">Companion Story Video / Explainer (Max {{ $maxUploadSizeMb }}MB)</label>
                    <input id="blog_video_file" type="file" name="video_file" accept="video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm,.m4v" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold @error('video_file') !border-[#DC2626] @enderror">
                    <x-ui.field-error field="video_file" />

                    <select name="video_asset_id" class="form-input">
                        <option value="">Or pick video from library</option>
                        @foreach($videoAssets as $va)
                            <option value="{{ $va->id }}" {{ old('video_asset_id', $blog?->video_asset_id) == $va->id ? 'selected' : '' }}>{{ $va->original_name }}</option>
                        @endforeach
                    </select>

                    <input type="url" name="video_url" value="{{ old('video_url', $blog?->video_url) }}" class="form-input" placeholder="Or YouTube / MP4 stream URL">
                </div>

                <div class="pt-3 border-t border-[#E4E4E7] space-y-2.5">
                    <label for="blog_gallery_files" class="form-label">Upload story gallery photos (multiple)</label>
                    <input id="blog_gallery_files" type="file" name="gallery_files[]" multiple accept="image/*" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                    <x-ui.field-error field="gallery_files" />

                    @if($mediaAssets->isNotEmpty())
                    <details class="rounded-[10px] border border-[#E4E4E7] bg-[#F4F4F5] p-3">
                        <summary class="text-[12px] font-semibold text-[#111114] cursor-pointer">
                            Attach existing library photos to gallery (<span x-text="galleryIds.length"></span> selected)
                        </summary>
                        <div class="grid grid-cols-3 gap-2 mt-3 max-h-44 overflow-y-auto">
                            @foreach($mediaAssets as $imgOpt)
                            <label class="relative aspect-square rounded-[6px] overflow-hidden border cursor-pointer" :class="galleryIds.includes('{{ $imgOpt->id }}') ? 'ring-2 ring-[#FFD426] border-[#111114]' : 'border-[#E4E4E7]'">
                                <input type="checkbox" name="gallery_media_ids[]" value="{{ $imgOpt->id }}" x-model="galleryIds" class="sr-only">
                                <img src="{{ $imgOpt->thumbnail_url }}" alt="{{ $imgOpt->original_name }}" class="w-full h-full object-cover">
                            </label>
                            @endforeach
                        </div>
                    </details>
                    @endif
                </div>
            </div>

            <!-- Editorial Customization & Taxonomy -->
            <div class="hub-card p-5 sm:p-6 space-y-4">
                <h3 class="text-[15px] font-semibold text-[#111114] pb-2.5 border-b border-[#E4E4E7]">Format & reader customization</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="blog_format" class="form-label">Story format</label>
                        <select id="blog_format" name="format_label" class="form-input">
                            @foreach($formats as $fmt)
                                <option value="{{ $fmt }}" {{ old('format_label', $blog?->format_label ?? 'Feature Article') === $fmt ? 'selected' : '' }}>{{ $fmt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="blog_category" class="form-label">Topic category</label>
                        <select id="blog_category" name="category_id" class="form-input">
                            <option value="">Editorial</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $blog?->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="blog_location" class="form-label">Dateline / Bureau city</label>
                        <input id="blog_location" type="text" name="location_tag" value="{{ old('location_tag', $blog?->location_tag) }}" class="form-input" placeholder="e.g. Srinagar, New Delhi">
                    </div>
                    <div>
                        <label for="blog_layout" class="form-label">Article layout preset</label>
                        <select id="blog_layout" name="layout_style" class="form-input">
                            @foreach($layouts as $lk => $lv)
                                <option value="{{ $lk }}" {{ old('layout_style', $blog?->layout_style ?? 'standard') === $lk ? 'selected' : '' }}>{{ $lv }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="blog_read_time" class="form-label">Read time (min)</label>
                        <input id="blog_read_time" type="number" min="1" max="120" name="read_time_minutes" value="{{ old('read_time_minutes', $blog?->read_time_minutes) }}" class="form-input tabular-nums" placeholder="Auto">
                    </div>
                    <div>
                        <label for="blog_accent" class="form-label">Story highlight hex</label>
                        <input id="blog_accent" type="text" name="accent_color" value="{{ old('accent_color', $blog?->accent_color) }}" class="form-input font-mono" placeholder="#F5F500">
                    </div>
                </div>

                <div>
                    <label for="blog_tags" class="form-label">Topic tags (comma-separated)</label>
                    <input id="blog_tags" type="text" name="tags_input" value="{{ $initialTags }}" class="form-input" placeholder="India, Digital India, Clean Energy, Field Report">
                </div>

                <div class="space-y-2 pt-1">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="show_toc" value="1" {{ old('show_toc', $blog?->show_toc ?? true) ? 'checked' : '' }} class="w-4 h-4 accent-[#111114]">
                        <span class="text-[13px] font-medium text-[#111114]">Show sticky Table of Contents (H2/H3)</span>
                    </label>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="show_author_box" value="1" {{ old('show_author_box', $blog?->show_author_box ?? true) ? 'checked' : '' }} class="w-4 h-4 accent-[#111114]">
                        <span class="text-[13px] font-medium text-[#111114]">Show journalist / author bio box</span>
                    </label>
                </div>
            </div>

            <!-- Publishing & SEO Card -->
            <div class="hub-card p-5 sm:p-6 space-y-4">
                <h3 class="text-[15px] font-semibold text-[#111114] pb-2.5 border-b border-[#E4E4E7]">Publishing & SEO</h3>

                @if(auth()->user()->hasRole('Creator') && $autoApproveEnabled)
                    <div class="p-3 rounded-[8px] bg-[#DCFCE7] text-[#14532D] text-[12px] font-medium">
                        Auto-approve active: you can publish this article live immediately.
                    </div>
                @endif

                @if($canPublish)
                <div>
                    <label for="blog_status" class="form-label">Visibility status</label>
                    <select id="blog_status" name="status" class="form-input">
                        <option value="published" {{ old('status', $blog?->status ?? 'published') === 'published' ? 'selected' : '' }}>Published on /blogs</option>
                        <option value="draft" {{ old('status', $blog?->status) === 'draft' ? 'selected' : '' }}>Draft (internal)</option>
                    </select>
                </div>

                <div>
                    <label for="blog_published_at" class="form-label">Publish timestamp (optional)</label>
                    <input id="blog_published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $blog?->published_at?->format('Y-m-d\TH:i')) }}" class="form-input">
                </div>
                @else
                    <input type="hidden" name="status" value="draft">
                    <p class="text-[12px] text-[#71717A]">Saved as draft for Admin editorial publication (or enable Auto-Approve in Super Admin settings).</p>
                @endif

                @if($canFeature)
                <div class="space-y-2 pt-1">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $blog?->is_featured) ? 'checked' : '' }} class="w-4 h-4 accent-[#111114]">
                        <span class="text-[13px] font-medium text-[#111114]">Feature in /blogs Hero & Homepage</span>
                    </label>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_breaking" value="1" {{ old('is_breaking', $blog?->is_breaking) ? 'checked' : '' }} class="w-4 h-4 accent-[#DC2626]">
                        <span class="text-[13px] font-medium text-[#DC2626]">Mark as Breaking News dispatch</span>
                    </label>
                </div>
                @endif

                <details class="rounded-[10px] border border-[#E4E4E7] bg-[#F4F4F5] p-3 space-y-2.5">
                    <summary class="text-[12px] font-semibold text-[#111114] cursor-pointer">SEO Title & Meta Description</summary>
                    <div class="pt-2 space-y-2.5">
                        <div>
                            <label for="seo_title" class="form-label">SEO title (optional)</label>
                            <input id="seo_title" type="text" name="seo_title" value="{{ old('seo_title', $blog?->seo_title) }}" class="form-input" placeholder="Custom search title">
                        </div>
                        <div>
                            <label for="seo_description" class="form-label">SEO meta description (optional)</label>
                            <textarea id="seo_description" name="seo_description" rows="2" class="form-input" placeholder="155-char summary for search & social cards">{{ old('seo_description', $blog?->seo_description) }}</textarea>
                        </div>
                    </div>
                </details>

                <div class="pt-3 border-t border-[#E4E4E7]">
                    <button type="submit" class="btn-base btn-primary btn-lg w-full">
                        {{ $isEdit ? 'Save rich article' : ($canPublish ? 'Save & publish article' : 'Save draft') }}
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- LIBRARY MEDIA INSERT MODAL -->
    <x-ui.modal show="showLibraryModal" title="Insert photo or video into story body" size="lg">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <input type="text" x-model="libSearch" @input.debounce.250ms="loadLibrary()" placeholder="Search filenames..." class="form-input sm:w-64">
                <button type="button" @click="showLibraryModal = false" class="btn-base btn-secondary btn-sm">Done</button>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-[55vh] overflow-y-auto">
                <template x-for="asset in libraryAssets" :key="asset.id">
                    <button type="button" @click="insertAssetIntoBody(asset)" class="group rounded-[10px] overflow-hidden border border-[#E4E4E7] hover:border-[#111114] text-left bg-white">
                        <div class="aspect-video bg-[#18181B] overflow-hidden relative">
                            <template x-if="asset.has_thumbnail_image">
                                <img :src="asset.thumbnail_url" :alt="asset.original_name" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!asset.has_thumbnail_image && asset.is_video">
                                <video :src="asset.url" muted preload="metadata" class="w-full h-full object-cover"></video>
                            </template>
                            <span x-show="asset.is_video" class="absolute top-1.5 right-1.5 px-1.5 py-0.5 bg-[#111114]/85 text-[#FFD426] text-[10px] font-semibold rounded-[4px]">Video</span>
                        </div>
                        <div class="p-2 text-[11px] font-medium text-[#111114] truncate" x-text="asset.original_name"></div>
                    </button>
                </template>
            </div>
        </div>
    </x-ui.modal>
</div>
@endsection

@push('scripts')
<script>
    function blogRichComposer() {
        return {
            mode: 'visual',
            bodyHtml: @json($initialBody),
            galleryIds: @json($initialGalleryIds),
            coverPreview: @json($initialCoverPreview),
            wordCount: 0,
            estimatedMinutes: 1,
            inlineUploading: false,
            inlineUploadMsg: '',
            showLibraryModal: false,
            libSearch: '',
            libraryAssets: [],

            init() {
                if (!this.bodyHtml) {
                    this.bodyHtml = '<p>Write your opening lead paragraph here...</p>';
                }
                this.$refs.visualEditor.innerHTML = this.bodyHtml;
                this.updateMetrics();
            },
            setEditorMode(nextMode) {
                if (this.mode === 'visual') {
                    this.bodyHtml = this.$refs.visualEditor.innerHTML;
                }
                this.mode = nextMode;
                if (nextMode === 'visual') {
                    this.$nextTick(() => {
                        this.$refs.visualEditor.innerHTML = this.bodyHtml;
                    });
                }
                this.updateMetrics();
            },
            onVisualInput() {
                this.bodyHtml = this.$refs.visualEditor.innerHTML;
                this.updateMetrics();
            },
            syncBeforeSubmit() {
                if (this.mode === 'visual' && this.$refs.visualEditor) {
                    this.bodyHtml = this.$refs.visualEditor.innerHTML;
                }
                if (this.$refs.bodyInput) {
                    this.$refs.bodyInput.value = this.bodyHtml;
                }
            },
            updateMetrics() {
                const tmp = document.createElement('div');
                tmp.innerHTML = this.bodyHtml || '';
                const text = (tmp.textContent || tmp.innerText || '').trim();
                const words = text ? text.split(/\s+/).filter(Boolean).length : 0;
                this.wordCount = words;
                this.estimatedMinutes = Math.max(1, Math.ceil(words / 200));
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
            insertQuote() {
                this.exec('insertHTML', '<blockquote><p>Add pull quote or key statement from the dispatch...</p></blockquote><p></p>');
            },
            insertCallout() {
                this.exec('insertHTML', '<div class="editorial-callout"><strong>Key Takeaway:</strong> Add verified highlights or quick context readers should know.</div><p></p>');
            },
            insertLink() {
                const url = window.prompt('Enter destination URL (https://...)', 'https://');
                if (url && /^https?:\/\//i.test(url)) {
                    this.exec('createLink', url);
                }
            },
            insertAssetIntoBody(asset) {
                if (this.mode !== 'visual') {
                    this.setEditorMode('visual');
                }
                const caption = window.prompt('Optional caption / photo credit:', asset.alt_text || asset.original_name || '') || '';
                const safeCaption = caption.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                const safeAlt = (asset.alt_text || asset.original_name || '').replace(/"/g, '&quot;');
                let snippet = '';
                if (asset.is_video) {
                    snippet = `<figure><video src="${asset.url}" controls playsinline></video>${safeCaption ? `<figcaption>${safeCaption}</figcaption>` : ''}</figure><p></p>`;
                } else {
                    snippet = `<figure><img src="${asset.url}" alt="${safeAlt}">${safeCaption ? `<figcaption>${safeCaption}</figcaption>` : ''}</figure><p></p>`;
                }
                this.exec('insertHTML', snippet);
                this.showLibraryModal = false;
            },
            async uploadInlineMedia(inputEl) {
                const file = inputEl.files && inputEl.files[0];
                if (!file) return;

                this.inlineUploading = true;
                this.inlineUploadMsg = '';
                const formData = new FormData();
                formData.append('files[]', file);
                formData.append('tags', 'blog-inline');

                try {
                    const res = await fetch('{{ route('media.upload') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const data = await res.json();
                    if (res.ok && data.assets && data.assets.length) {
                        this.insertAssetIntoBody(data.assets[0]);
                        this.inlineUploadMsg = 'Media uploaded and inserted into article body.';
                    } else {
                        alert(data.message || 'Upload failed.');
                    }
                } catch (e) {
                    alert('Failed uploading media file.');
                } finally {
                    this.inlineUploading = false;
                    inputEl.value = '';
                }
            },
            async loadLibrary() {
                try {
                    const q = encodeURIComponent(this.libSearch || '');
                    const res = await fetch(`{{ route('media.api.list') }}?search=${q}`, {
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
            }
        };
    }
</script>
@endpush
