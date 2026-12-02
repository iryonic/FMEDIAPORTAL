@extends('layouts.app')

@section('title', 'Categories & Templates')
@section('page_title', 'Settings')

@section('content')
<div x-data="{
        categoryModal: false,
        hashtagModal: false,
        captionModal: false
     }"
     class="space-y-6">

    @include('settings._tabs')

    <x-ui.page-header
        title="Editorial policy & reusable templates"
        description="Manage publishing policies, media size thresholds, content categories, hashtag collections, and copy templates." />

    <!-- Editorial & Media Policy -->
    <form action="{{ route('settings.content.policy') }}" method="POST" class="hub-card p-5 sm:p-6 space-y-5" data-single-submit>
        @csrf
        <div class="pb-3.5 border-b border-[#E4E4E7]">
            <h3 class="text-[16px] font-semibold text-[#111114]">Publishing & media policy</h3>
            <p class="text-[12px] text-[#52525B] mt-0.5">Configure upload ceilings, approval workflows, and default post categorization.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-start">
            <div>
                <label for="max_upload_size_mb" class="form-label">Max media upload (MB) <span class="text-[#DC2626]">*</span></label>
                <input id="max_upload_size_mb" type="number" min="5" max="512" name="max_upload_size_mb" value="{{ old('max_upload_size_mb', $maxUploadSize) }}" required class="form-input tabular-nums @error('max_upload_size_mb') !border-[#DC2626] @enderror">
                <x-ui.field-error field="max_upload_size_mb" />
            </div>

            <div>
                <label for="default_category_id" class="form-label">Default category</label>
                <select id="default_category_id" name="default_category_id" class="form-input @error('default_category_id') !border-[#DC2626] @enderror">
                    <option value="">None (manual selection)</option>
                    @foreach($categories as $catOpt)
                        <option value="{{ $catOpt->id }}" {{ old('default_category_id', $defaultCategoryId) == $catOpt->id ? 'selected' : '' }}>{{ $catOpt->name }}</option>
                    @endforeach
                </select>
                <x-ui.field-error field="default_category_id" />
            </div>

            <div class="sm:col-span-2 space-y-2.5">
                <x-ui.toggle
                    name="auto_append_brand_hashtags"
                    label="Suggest brand hashtag set"
                    description="Offer primary company tags by default in Content Studio"
                    :checked="old('auto_append_brand_hashtags', $autoAppendBrandHashtags)" />

                <div class="p-3.5 rounded-[12px] border border-[#E4E4E7] bg-[#F4F4F5] flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[13px] font-semibold text-[#111114] block">
                            Creator Approval Policy: {{ \App\Models\SystemSetting::isAutoApproveEnabled() ? 'Auto-Approve Enabled' : 'Manual Review Gate' }}
                        </span>
                        <span class="text-[12px] text-[#52525B] block mt-0.5">
                            Configured exclusively by Super Admin in General & Security Policy.
                        </span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('approvals.index') }}" class="btn-base btn-secondary btn-sm">Approvals Desk</a>
                        @role('Super Admin')
                        <a href="{{ route('settings.general') }}" class="btn-base btn-primary btn-sm">Configure</a>
                        @endrole
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-3 border-t border-[#E4E4E7] flex justify-end">
            <button type="submit" class="btn-base btn-dark btn-mobile-touch w-full sm:w-auto">
                Save policy settings
            </button>
        </div>
    </form>

    <!-- Categories -->
    <div class="hub-card p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[#E4E4E7]">
            <div>
                <h3 class="text-[16px] font-semibold text-[#111114]">Content categories</h3>
                <p class="text-[13px] text-[#52525B]">Organize posts and campaign themes across the editorial calendar</p>
            </div>
            <button type="button" @click="categoryModal = true" class="btn-base btn-primary btn-sm btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Add category</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
            @foreach($categories as $cat)
            <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] bg-[#F4F4F5] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $cat->color }};"></span>
                    <div class="min-w-0">
                        <span class="text-[13px] font-semibold text-[#111114] block truncate">{{ $cat->name }}</span>
                        <span class="text-[11px] text-[#52525B] tabular-nums">{{ $cat->contents_count }} post(s)</span>
                    </div>
                </div>
                <form action="{{ route('settings.categories.destroy', $cat) }}" method="POST"
                      data-confirm="Delete category '{{ $cat->name }}'?"
                      data-confirm-title="Delete category">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete {{ $cat->name }}">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </button>
                </form>
            </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
        <!-- Hashtag Groups -->
        <div class="hub-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[#E4E4E7]">
                <div>
                    <h3 class="text-[16px] font-semibold text-[#111114]">Reusable hashtag sets</h3>
                    <p class="text-[13px] text-[#52525B]">Pre-approved collections for Content Studio</p>
                </div>
                <button type="button" @click="hashtagModal = true" class="btn-base btn-primary btn-sm btn-mobile-touch w-full sm:w-auto">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Add hashtag set</span>
                </button>
            </div>

            <div class="space-y-3">
                @foreach($hashtagTemplates as $ht)
                <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] flex items-start sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-[13px] text-[#111114]">{{ $ht->name }}</span>
                            <span class="text-[12px] text-[#71717A]">&bull; {{ $ht->group_name }}</span>
                        </div>
                        <p class="text-[12px] text-[#A16207] font-mono mt-1 break-words">{{ $ht->tags }}</p>
                    </div>
                    <form action="{{ route('settings.hashtags.destroy', $ht) }}" method="POST"
                          data-confirm="Delete hashtag set '{{ $ht->name }}'?"
                          data-confirm-title="Delete hashtag set"
                          class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete {{ $ht->name }}">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Caption Templates -->
        <div class="hub-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[#E4E4E7]">
                <div>
                    <h3 class="text-[16px] font-semibold text-[#111114]">Caption templates</h3>
                    <p class="text-[13px] text-[#52525B]">Standardised copy structures for announcements</p>
                </div>
                <button type="button" @click="captionModal = true" class="btn-base btn-primary btn-sm btn-mobile-touch w-full sm:w-auto">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Add template</span>
                </button>
            </div>

            <div class="space-y-3">
                @foreach($captionTemplates as $ct)
                <div class="p-4 rounded-[10px] border border-[#E4E4E7] flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="font-semibold text-[14px] text-[#111114] block">{{ $ct->title }}</span>
                        <p class="text-[13px] text-[#52525B] mt-1 whitespace-pre-line leading-relaxed">{{ $ct->content }}</p>
                    </div>
                    <form action="{{ route('settings.captions.destroy', $ct) }}" method="POST"
                          data-confirm="Delete caption template '{{ $ct->title }}'?"
                          data-confirm-title="Delete template"
                          class="shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete {{ $ct->title }}">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- ADD CATEGORY MODAL -->
    <x-ui.modal show="categoryModal" title="Add content category" size="sm">
        <form id="category-create-form" action="{{ route('settings.categories.store') }}" method="POST" class="space-y-4" data-single-submit>
            @csrf
            <div>
                <label for="cat_name" class="form-label">Category name <span class="text-[#DC2626]">*</span></label>
                <input id="cat_name" type="text" name="name" required class="form-input" placeholder="e.g. Product Updates">
                <x-ui.field-error field="name" />
            </div>
            <div>
                <label for="cat_color" class="form-label">Label colour (Hex)</label>
                <input id="cat_color" type="color" name="color" value="#FFD426" class="w-full h-11 p-1 rounded-[10px] border border-[#E4E4E7] bg-white cursor-pointer">
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="categoryModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="category-create-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save category</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- ADD HASHTAG MODAL -->
    <x-ui.modal show="hashtagModal" title="New hashtag set" size="sm">
        <form id="hashtag-create-form" action="{{ route('settings.hashtags.store') }}" method="POST" class="space-y-3.5" data-single-submit>
            @csrf
            <div>
                <label for="ht_name" class="form-label">Set name <span class="text-[#DC2626]">*</span></label>
                <input id="ht_name" type="text" name="name" required class="form-input" placeholder="e.g. Product Launch">
            </div>
            <div>
                <label for="ht_group" class="form-label">Group label</label>
                <input id="ht_group" type="text" name="group_name" class="form-input" placeholder="e.g. Marketing">
            </div>
            <div>
                <label for="ht_tags" class="form-label">Hashtags (space separated) <span class="text-[#DC2626]">*</span></label>
                <input id="ht_tags" type="text" name="tags" required class="form-input font-mono text-[13px]" placeholder="#Tech #ProductLaunch #Updates">
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="hashtagModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="hashtag-create-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save set</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- ADD CAPTION TEMPLATE MODAL -->
    <x-ui.modal show="captionModal" title="New caption template" size="md">
        <form id="caption-create-form" action="{{ route('settings.captions.store') }}" method="POST" class="space-y-3.5" data-single-submit>
            @csrf
            <div>
                <label for="ct_title" class="form-label">Template title <span class="text-[#DC2626]">*</span></label>
                <input id="ct_title" type="text" name="title" required class="form-input" placeholder="e.g. Weekly Roundup">
            </div>
            <div>
                <label for="ct_content" class="form-label">Content structure <span class="text-[#DC2626]">*</span></label>
                <textarea id="ct_content" name="content" rows="4" required class="form-input" placeholder="[Opening Hook]&#10;&#10;Key updates this week:&#10;- [Update 1]&#10;- [Update 2]"></textarea>
            </div>
        </form>

        <x-slot:footer>
            <button type="button" @click="captionModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="caption-create-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save template</button>
        </x-slot:footer>
    </x-ui.modal>

</div>
@endsection
