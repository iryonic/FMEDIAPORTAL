@extends('layouts.app')

@section('title', 'Categories & Templates')
@section('page_title', 'Settings')

@section('content')
@php
    $catSelectOpts = ['' => 'No default category'];
    foreach ($categories as $catOpt) {
        $catSelectOpts[(string) $catOpt->id] = $catOpt->name;
    }

    $formatOpts = [
        'image_post' => 'Image post',
        'video_post' => 'Video post',
        'story_status' => 'Story / Status',
        'carousel' => 'Carousel deck',
    ];
    $catPresets = ['#673DE6', '#2563EB', '#059669', '#D97706', '#E11D48', '#0D9488', '#18181B'];
@endphp

<div x-data="contentLibrarySettings" class="flex flex-col xl:flex-row gap-6 items-start">
    @include('settings._tabs')

    <div class="flex-1 min-w-0 w-full space-y-6">
        <x-ui.page-header title="Categories & templates"
                          description="Configure upload limits, default studio formats, editable taxonomy colors, hashtag packs, and caption snippets.">
            <x-slot:actions>
                <div class="relative w-full sm:w-60">
                    <x-ui.icon name="search" class="w-3.5 h-3.5 text-[#8E92A6] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input type="text"
                           x-model="search"
                           placeholder="Filter tags & templates..."
                           aria-label="Filter categories, hashtag sets, and caption templates"
                           class="form-input !min-h-[36px] !h-9 !pl-8 !pr-7 !text-[12.5px]">
                    <button type="button" x-show="search.length > 0" x-cloak @click="search = ''" aria-label="Clear filter" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#8E92A6] hover:text-[#1D1E2C] dark:hover:text-white cursor-pointer">
                        <x-ui.icon name="x" class="w-3.5 h-3.5" />
                    </button>
                </div>
            </x-slot:actions>
        </x-ui.page-header>

        <!-- Media & Editorial Policy -->
        <form action="{{ route('settings.content.policy') }}" method="POST" class="hub-card overflow-hidden" data-async-save>
            @csrf
            <div class="px-5 py-3.5 border-b border-[#E5E7F0] dark:border-[#26262C] bg-[#F7F8FC] dark:bg-[#11131B] flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-[6px] bg-primary-soft text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center"><x-ui.icon name="sliders" class="w-4 h-4" /></span>
                <h2 class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Media &amp; editorial defaults</h2>
            </div>

            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
                    <div>
                        <label for="max_upload_size_mb" class="form-label">Max upload (MB) <span class="text-[#D92D20]">*</span></label>
                        <input id="max_upload_size_mb" type="number" min="5" max="512" name="max_upload_size_mb" value="{{ old('max_upload_size_mb', $maxUploadSize) }}" required class="form-input tabular-nums @error('max_upload_size_mb') form-input-error @enderror">
                        <x-ui.field-error field="max_upload_size_mb" />
                    </div>

                    <div>
                        <label for="max_carousel_slides" class="form-label">Max carousel slides</label>
                        <input id="max_carousel_slides" type="number" min="2" max="20" name="max_carousel_slides" value="{{ old('max_carousel_slides', $maxCarouselSlides ?? 10) }}" class="form-input tabular-nums @error('max_carousel_slides') form-input-error @enderror">
                        <x-ui.field-error field="max_carousel_slides" />
                    </div>

                    <div>
                        <label class="form-label">Default category</label>
                        <x-ui.select name="default_category_id" :value="(string) old('default_category_id', $defaultCategoryId ?? '')" :options="$catSelectOpts" />
                        <x-ui.field-error field="default_category_id" />
                    </div>

                    <div>
                        <label class="form-label">Default studio format</label>
                        <x-ui.select name="default_content_type" :value="(string) old('default_content_type', $defaultContentType ?? 'image_post')" :options="$formatOpts" />
                        <x-ui.field-error field="default_content_type" />
                    </div>
                </div>

                <div>
                    <label for="default_hashtags" class="form-label">Default brand hashtags</label>
                    <input id="default_hashtags" type="text" name="default_hashtags" value="{{ old('default_hashtags', $defaultHashtags ?? '') }}" placeholder="#Fmmedia #Newsroom #DigitalMedia" class="form-input font-mono text-[12.5px]">
                    <p class="form-hint">Optional baseline tag line available to editors in Content Studio.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                    <x-ui.toggle name="auto_append_brand_hashtags"
                                 label="Suggest brand hashtags"
                                 description="Surface preset hashtag sets in Content Studio"
                                 :checked="old('auto_append_brand_hashtags', $autoAppendBrandHashtags)" />

                    <x-ui.toggle name="require_alt_text_warning"
                                 label="Alt-text accessibility prompt"
                                 description="Remind creators to fill descriptive alt text on images"
                                 :checked="old('require_alt_text_warning', $requireAltTextWarning ?? true)" />
                </div>

                <div class="p-3 rounded-[9px] bg-[#F7F8FC] dark:bg-[#11131B] border border-[#E5E7F0] dark:border-[#222430] flex flex-wrap items-center justify-between gap-3">
                    <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">
                        Gate mode: <span class="text-primary-ink dark:text-primary-dark-text font-semibold">{{ \App\Models\SystemSetting::isAutoApproveEnabled() ? 'Auto-Approve' : 'Manual Queue' }}</span>
                    </span>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('approvals.index') }}" class="btn-base btn-secondary btn-sm">Queue</a>
                        @role('Super Admin')
                            <a href="{{ route('settings.general') }}" class="btn-base btn-soft btn-sm">Policy</a>
                        @endrole
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-[#F7F8FC] dark:bg-[#11131B] border-t border-[#E5E7F0] dark:border-[#26262C] flex justify-end">
                <x-ui.progress-button label="Save policy" variant="primary" size="sm" class="w-full sm:w-auto" />
            </div>
        </form>

        <!-- Categories Grid -->
        <x-ui.section-card title="Editorial categories" subtitle="{{ $categories->count() }} active taxonomy tag(s)" icon="tag" :flush="true">
            <x-slot:actions>
                <button type="button" @click="openNewCategory()" class="btn-base btn-primary btn-sm">
                    <x-ui.icon name="plus" class="w-3.5 h-3.5" />
                    <span>Add category</span>
                </button>
            </x-slot:actions>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 divide-y sm:divide-y-0 sm:gap-px bg-[#E5E7F0] dark:bg-[#26262C]">
                @foreach($categories as $cat)
                    @php
                        $catPayload = json_encode([
                            'id' => $cat->id,
                            'name' => $cat->name,
                            'color' => $cat->color,
                            'description' => $cat->description ?? '',
                            'action' => route('settings.categories.update', $cat),
                        ]);
                    @endphp
                    <div x-show="matches({{ json_encode($cat->name . ' ' . ($cat->description ?? '')) }})"
                         class="p-3.5 bg-white dark:bg-[#0B0B0D] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-3.5 h-3.5 rounded-[5px] shrink-0 ring-1 ring-black/10" style="background-color: {{ $cat->color }};"></span>
                            <div class="min-w-0">
                                <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] block truncate">{{ $cat->name }}</span>
                                <span class="text-[11px] text-[#5D6078] dark:text-[#A1A1B5] tabular-nums">{{ $cat->contents_count }} post(s)</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-0.5 shrink-0">
                            <button type="button"
                                    data-payload="{{ $catPayload }}"
                                    @click="openEditCategory(JSON.parse($el.dataset.payload))"
                                    class="btn-icon"
                                    aria-label="Edit {{ $cat->name }}"
                                    title="Edit">
                                <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                            </button>
                            <form action="{{ route('settings.categories.destroy', $cat) }}" method="POST"
                                  data-confirm="Delete category '{{ $cat->name }}'?"
                                  data-confirm-title="Delete category">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icon hover:!text-[#D92D20] hover:!bg-[#FEF3F2] dark:hover:!bg-[#2C0B0E]" aria-label="Delete {{ $cat->name }}">
                                    <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.section-card>

        <!-- Hashtag Sets & Caption Templates Split -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 items-start">
            <x-ui.section-card title="Hashtag sets" subtitle="{{ $hashtagTemplates->count() }} saved pack(s)" icon="hash" :flush="true">
                <x-slot:actions>
                    <button type="button" @click="openNewHashtag()" class="btn-base btn-soft btn-sm">
                        <x-ui.icon name="plus" class="w-3.5 h-3.5" />
                        <span>Add set</span>
                    </button>
                </x-slot:actions>

                <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                    @forelse($hashtagTemplates as $ht)
                        @php
                            $htPayload = json_encode([
                                'id' => $ht->id,
                                'name' => $ht->name,
                                'group_name' => $ht->group_name,
                                'tags' => $ht->tags,
                                'action' => route('settings.hashtags.update', $ht),
                            ]);
                        @endphp
                        <div x-show="matches({{ json_encode($ht->name . ' ' . $ht->group_name . ' ' . $ht->tags) }})"
                             class="px-5 py-3.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $ht->name }}</span>
                                    <span class="px-2 py-0.5 rounded-[6px] bg-[#F7F8FC] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#242632] text-[11px] font-medium text-[#5D6078] dark:text-[#A1A1B5]">{{ $ht->group_name }}</span>
                                </div>
                                <p class="text-[12px] text-primary-ink dark:text-primary-dark-text font-mono font-medium mt-1 break-words">{{ $ht->tags }}</p>
                            </div>
                            <div class="flex items-center gap-0.5 shrink-0">
                                <button type="button"
                                        data-copy="{{ $ht->tags }}"
                                        @click="copyText($el.dataset.copy, 'ht-{{ $ht->id }}')"
                                        class="btn-icon"
                                        aria-label="Copy {{ $ht->name }}"
                                        title="Copy hashtags">
                                    <x-ui.icon name="check" class="w-3.5 h-3.5 text-[#00865A]" x-show="copiedKey === 'ht-{{ $ht->id }}'" x-cloak />
                                    <x-ui.icon name="copy" class="w-3.5 h-3.5" x-show="copiedKey !== 'ht-{{ $ht->id }}'" />
                                </button>
                                <button type="button"
                                        data-payload="{{ $htPayload }}"
                                        @click="openEditHashtag(JSON.parse($el.dataset.payload))"
                                        class="btn-icon"
                                        aria-label="Edit {{ $ht->name }}"
                                        title="Edit">
                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                </button>
                                <form action="{{ route('settings.hashtags.destroy', $ht) }}" method="POST"
                                      data-confirm="Delete hashtag set '{{ $ht->name }}'?"
                                      data-confirm-title="Delete hashtag set">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon hover:!text-[#D92D20] hover:!bg-[#FEF3F2] dark:hover:!bg-[#2C0B0E]" aria-label="Delete {{ $ht->name }}">
                                        <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5]">No hashtag presets saved yet.</div>
                    @endforelse
                </div>
            </x-ui.section-card>

            <x-ui.section-card title="Caption templates" subtitle="{{ $captionTemplates->count() }} saved snippet(s)" icon="file-text" :flush="true">
                <x-slot:actions>
                    <button type="button" @click="openNewCaption()" class="btn-base btn-soft btn-sm">
                        <x-ui.icon name="plus" class="w-3.5 h-3.5" />
                        <span>Add template</span>
                    </button>
                </x-slot:actions>

                <div class="divide-y divide-[#E5E7F0] dark:divide-[#26262C]">
                    @forelse($captionTemplates as $ct)
                        @php
                            $ctPayload = json_encode([
                                'id' => $ct->id,
                                'title' => $ct->title,
                                'category' => $ct->category ?? 'General',
                                'content' => $ct->content,
                                'action' => route('settings.captions.update', $ct),
                            ]);
                        @endphp
                        <div x-show="matches({{ json_encode($ct->title . ' ' . ($ct->category ?? '') . ' ' . $ct->content) }})"
                             class="px-5 py-3.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-[13.5px] text-[#1D1E2C] dark:text-[#F4F5FF]">{{ $ct->title }}</span>
                                    @if(!empty($ct->category))
                                        <span class="px-2 py-0.5 rounded-[6px] bg-[#F7F8FC] dark:bg-[#14151D] border border-[#E5E7F0] dark:border-[#242632] text-[10.5px] font-medium text-[#5D6078] dark:text-[#A1A1B5]">{{ $ct->category }}</span>
                                    @endif
                                </div>
                                <p class="text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5] mt-1 whitespace-pre-line line-clamp-3">{{ $ct->content }}</p>
                            </div>
                            <div class="flex items-center gap-0.5 shrink-0">
                                <button type="button"
                                        data-copy="{{ $ct->content }}"
                                        @click="copyText($el.dataset.copy, 'ct-{{ $ct->id }}')"
                                        class="btn-icon"
                                        aria-label="Copy {{ $ct->title }}"
                                        title="Copy template">
                                    <x-ui.icon name="check" class="w-3.5 h-3.5 text-[#00865A]" x-show="copiedKey === 'ct-{{ $ct->id }}'" x-cloak />
                                    <x-ui.icon name="copy" class="w-3.5 h-3.5" x-show="copiedKey !== 'ct-{{ $ct->id }}'" />
                                </button>
                                <button type="button"
                                        data-payload="{{ $ctPayload }}"
                                        @click="openEditCaption(JSON.parse($el.dataset.payload))"
                                        class="btn-icon"
                                        aria-label="Edit {{ $ct->title }}"
                                        title="Edit">
                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                </button>
                                <form action="{{ route('settings.captions.destroy', $ct) }}" method="POST"
                                      data-confirm="Delete caption template '{{ $ct->title }}'?"
                                      data-confirm-title="Delete template">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon hover:!text-[#D92D20] hover:!bg-[#FEF3F2] dark:hover:!bg-[#2C0B0E]" aria-label="Delete {{ $ct->title }}">
                                        <x-ui.icon name="trash-2" class="w-3.5 h-3.5" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-[12.5px] text-[#5D6078] dark:text-[#A1A1B5]">No caption snippets saved yet.</div>
                    @endforelse
                </div>
            </x-ui.section-card>
        </div>

        <!-- CREATE / EDIT CATEGORY MODAL -->
        <x-ui.modal show="categoryModal" title="Category" size="sm">
            <form id="category-modal-form"
                  :action="editingCategory ? editingCategory.action : '{{ route('settings.categories.store') }}'"
                  method="POST"
                  class="space-y-4"
                  data-single-submit>
                @csrf
                <template x-if="editingCategory">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label for="cat_name" class="form-label">Name <span class="text-[#D92D20]">*</span></label>
                    <input id="cat_name" type="text" name="name" x-model="catName" required class="form-input" placeholder="e.g. Product Updates">
                </div>
                <div class="space-y-2">
                    <label for="cat_color" class="form-label">Badge color</label>
                    <div class="flex items-center gap-2.5">
                        <label class="relative w-10 h-10 rounded-[8px] border border-[#D0D4E2] dark:border-[#2C2F3E] overflow-hidden shrink-0 cursor-pointer"
                               :style="{ backgroundColor: /^#[0-9A-Fa-f]{6}$/.test(catColor) ? catColor : '#673DE6' }">
                            <input type="color" x-model="catColor" aria-label="Pick category color" class="absolute inset-0 opacity-0 cursor-pointer">
                        </label>
                        <input id="cat_color" type="text" name="color" x-model="catColor" pattern="^#[0-9A-Fa-f]{6}$" class="form-input font-mono uppercase" required>
                    </div>
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        @foreach($catPresets as $presetHex)
                            <button type="button" @click="catColor = '{{ $presetHex }}'" class="w-6 h-6 rounded-full ring-1 ring-black/15 cursor-pointer hover:scale-110 transition-transform" style="background-color: {{ $presetHex }}" aria-label="Use color {{ $presetHex }}"></button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="cat_desc" class="form-label">Description (optional)</label>
                    <input id="cat_desc" type="text" name="description" x-model="catDesc" maxlength="255" class="form-input" placeholder="Short editorial note">
                </div>
            </form>
            <x-slot:footer>
                <button type="button" @click="categoryModal = false" class="btn-base btn-secondary w-full sm:w-auto">Cancel</button>
                <button type="submit" form="category-modal-form" class="btn-base btn-primary w-full sm:w-auto" x-text="editingCategory ? 'Update category' : 'Save category'"></button>
            </x-slot:footer>
        </x-ui.modal>

        <!-- CREATE / EDIT HASHTAG MODAL -->
        <x-ui.modal show="hashtagModal" title="Hashtag set" size="sm">
            <form id="hashtag-modal-form"
                  :action="editingHashtag ? editingHashtag.action : '{{ route('settings.hashtags.store') }}'"
                  method="POST"
                  class="space-y-3.5"
                  data-single-submit>
                @csrf
                <template x-if="editingHashtag">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div>
                    <label for="ht_name" class="form-label">Name <span class="text-[#D92D20]">*</span></label>
                    <input id="ht_name" type="text" name="name" x-model="htName" required class="form-input" placeholder="e.g. Product Launch">
                </div>
                <div>
                    <label for="ht_group" class="form-label">Group</label>
                    <input id="ht_group" type="text" name="group_name" x-model="htGroup" class="form-input" placeholder="e.g. Marketing">
                </div>
                <div>
                    <label for="ht_tags" class="form-label">Hashtags <span class="text-[#D92D20]">*</span></label>
                    <textarea id="ht_tags" name="tags" rows="3" x-model="htTags" required class="form-input font-mono text-[13px]" placeholder="#Tech #Updates"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" @click="hashtagModal = false" class="btn-base btn-secondary w-full sm:w-auto">Cancel</button>
                <button type="submit" form="hashtag-modal-form" class="btn-base btn-primary w-full sm:w-auto" x-text="editingHashtag ? 'Update set' : 'Save set'"></button>
            </x-slot:footer>
        </x-ui.modal>

        <!-- CREATE / EDIT CAPTION TEMPLATE MODAL -->
        <x-ui.modal show="captionModal" title="Caption template" size="md">
            <form id="caption-modal-form"
                  :action="editingCaption ? editingCaption.action : '{{ route('settings.captions.store') }}'"
                  method="POST"
                  class="space-y-3.5"
                  data-single-submit>
                @csrf
                <template x-if="editingCaption">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="sm:col-span-2">
                        <label for="ct_title" class="form-label">Title <span class="text-[#D92D20]">*</span></label>
                        <input id="ct_title" type="text" name="title" x-model="ctTitle" required class="form-input" placeholder="e.g. Weekly Roundup">
                    </div>
                    <div>
                        <label for="ct_category" class="form-label">Category</label>
                        <input id="ct_category" type="text" name="category" x-model="ctCategory" class="form-input" placeholder="General">
                    </div>
                </div>
                <div>
                    <label for="ct_content" class="form-label">Template body <span class="text-[#D92D20]">*</span></label>
                    <textarea id="ct_content" name="content" rows="5" x-model="ctContent" required class="form-input" placeholder="[Opening Hook]"></textarea>
                </div>
            </form>
            <x-slot:footer>
                <button type="button" @click="captionModal = false" class="btn-base btn-secondary w-full sm:w-auto">Cancel</button>
                <button type="submit" form="caption-modal-form" class="btn-base btn-primary w-full sm:w-auto" x-text="editingCaption ? 'Update template' : 'Save template'"></button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</div>
@endsection
