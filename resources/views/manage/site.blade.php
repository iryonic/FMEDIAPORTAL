@extends('layouts.app')

@section('title', 'Website Content CMS')
@section('page_title', 'Website Content')

@section('content')
@php
    $assetUrlMap = [];
    foreach ($imageAssets as $imgAsset) {
        $assetUrlMap[] = [
            'id' => $imgAsset->id,
            'name' => $imgAsset->original_name,
            'url' => $imgAsset->url,
            'thumb' => $imgAsset->thumbnail_url ?: $imgAsset->url,
            'meta' => $imgAsset->formatted_size,
        ];
    }

    $tabs = [
        ['id' => 'hero', 'label' => 'Hero & Showreel', 'icon' => 'sparkles'],
        ['id' => 'about', 'label' => 'About Showcase', 'icon' => 'layout-template'],
        ['id' => 'services', 'label' => 'Services Cards', 'icon' => 'layers'],
        ['id' => 'work', 'label' => 'Work & Metrics', 'icon' => 'bar-chart-3'],
        ['id' => 'process', 'label' => 'Process Stages', 'icon' => 'git-commit-horizontal'],
        ['id' => 'studio', 'label' => 'Studio & Reviews', 'icon' => 'award'],
        ['id' => 'contact', 'label' => 'Clients & CTA', 'icon' => 'megaphone'],
        ['id' => 'brand', 'label' => 'Identity & Palette', 'icon' => 'palette'],
    ];
@endphp

<div class="space-y-6 pb-20 lg:pb-6" x-data="siteContentEditor()">

    <x-ui.page-header title="Website content CMS"
                      description="Customize homepage copy, imagery, process steps, testimonials, and live color branding.">
        <x-slot:actions>
            <a href="{{ route('manage.legal.edit') }}" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="scale" class="w-4 h-4" />
                <span>Legal &amp; Policy CMS</span>
            </a>
            <a href="{{ route('public.home') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-soft btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>Open live site</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <form action="{{ route('manage.site.update') }}"
          method="POST"
          enctype="multipart/form-data"
          data-single-submit
          class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')
        <input type="hidden" name="active_tab" :value="tab">

        <!-- Left Navigation Rail -->
        <aside class="lg:col-span-3 lg:sticky lg:top-20 space-y-3">
            <div data-tab-glide="segmented" class="hub-card p-2 flex lg:flex-col gap-1 overflow-x-auto no-scrollbar">
                @foreach($tabs as $t)
                    <button type="button"
                            @click="tab = '{{ $t['id'] }}'"
                            class="flex items-center gap-2.5 px-3 py-2.5 min-h-[40px] rounded-[11px] text-[13px] font-medium whitespace-nowrap text-left transition-all border shrink-0"
                            :class="tab === '{{ $t['id'] }}' ? 'bg-primary-soft dark:bg-primary-soft text-primary dark:text-primary-dark-text border-primary-border dark:border-[#2C2C32] shadow-2xs' : 'border-transparent text-[#5D6078] dark:text-[#B0B0BA] hover:bg-[#F9F9FE] dark:hover:bg-[#141418] hover:text-[#1D1E2C] dark:hover:text-[#F5F5F7]'">
                        <x-ui.icon :name="$t['icon']" class="w-4 h-4 shrink-0" ::class="tab === '{{ $t['id'] }}' ? 'text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#B0B0BA]'" />
                        <span>{{ $t['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="hidden lg:block hub-card p-4 space-y-3 bg-[#F9F9FE] dark:bg-[#121216]">
                <div class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Publishing workflow</div>
                <p class="text-[12px] font-medium text-[#5D6078] dark:text-[#B0B0BA] leading-relaxed">
                    All section fields save together in one atomic update and push immediately to the public site cache.
                </p>
                <button type="submit" class="btn-base btn-primary btn-md w-full ui-morph-btn" data-morph-indeterminate="1">
                    <span class="ui-morph-bar progress-bar-striped" aria-hidden="true"></span>
                    <span class="relative z-10 inline-flex items-center gap-2">
                        <x-ui.icon name="save" class="w-4 h-4" />
                        <span>Save &amp; publish changes</span>
                    </span>
                </button>
            </div>
        </aside>

        <!-- Main Section Panels (all mounted cleanly so form submits all values) -->
        <div class="lg:col-span-9 space-y-6 min-w-0">

            <!-- TAB: HERO & SHOWREEL -->
            <div x-show="tab === 'hero'" class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Hero headline &amp; showreel</h2>
                    <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Configure above-the-fold typography, CTA labels, and looping hero background media.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Headline line 1</label>
                        <input type="text" name="site_hero_line_1" value="{{ old('site_hero_line_1', $site['site_hero_line_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Headline line 2</label>
                        <input type="text" name="site_hero_line_2" value="{{ old('site_hero_line_2', $site['site_hero_line_2']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Headline line 3</label>
                        <input type="text" name="site_hero_line_3" value="{{ old('site_hero_line_3', $site['site_hero_line_3']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Hero intro subtitle</label>
                    <textarea name="site_hero_subtitle" rows="3" class="form-input !h-auto py-3" required>{{ old('site_hero_subtitle', $site['site_hero_subtitle']) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Primary CTA button</label>
                        <input type="text" name="site_hero_cta_primary" value="{{ old('site_hero_cta_primary', $site['site_hero_cta_primary']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Secondary CTA button</label>
                        <input type="text" name="site_hero_cta_secondary" value="{{ old('site_hero_cta_secondary', $site['site_hero_cta_secondary']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Hero primary image</label>
                        <input type="hidden" name="site_hero_image" x-model="pickers.site_hero_image">
                        <div class="flex items-center gap-3">
                            <template x-if="pickers.site_hero_image">
                                <img :src="pickers.site_hero_image" alt="" class="w-16 h-12 rounded-[10px] object-cover border border-[#E5E7F0] dark:border-[#26262C] shrink-0">
                            </template>
                            <button type="button" @click="openPicker('site_hero_image', 'Hero primary image')" class="btn-base btn-secondary btn-sm flex-1 justify-between">
                                <span class="truncate" x-text="pickerLabel(pickers.site_hero_image, 'Choose from Media Library')"></span>
                                <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                            </button>
                        </div>
                        <input type="file" name="site_hero_image_file" data-chunk-url-target="site_hero_image" accept="image/*"
                               class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[9px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium file:cursor-pointer">
                    </div>

                    <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Hero overlapping detail image</label>
                        <input type="hidden" name="site_hero_overlap_image" x-model="pickers.site_hero_overlap_image">
                        <div class="flex items-center gap-3">
                            <template x-if="pickers.site_hero_overlap_image">
                                <img :src="pickers.site_hero_overlap_image" alt="" class="w-16 h-12 rounded-[10px] object-cover border border-[#E5E7F0] dark:border-[#26262C] shrink-0">
                            </template>
                            <button type="button" @click="openPicker('site_hero_overlap_image', 'Hero overlap image')" class="btn-base btn-secondary btn-sm flex-1 justify-between">
                                <span class="truncate" x-text="pickerLabel(pickers.site_hero_overlap_image, 'Choose from Media Library')"></span>
                                <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                            </button>
                        </div>
                        <input type="file" name="site_hero_overlap_image_file" data-chunk-url-target="site_hero_overlap_image" accept="image/*"
                               class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[9px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium file:cursor-pointer">
                    </div>
                </div>

                <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Showreel video stream URL or upload</label>
                    <input type="text" name="site_hero_video_url" value="{{ old('site_hero_video_url', $site['site_hero_video_url']) }}"
                           placeholder="Leave blank for automatic catalog showreel, or paste .mp4 URL"
                           class="form-input font-mono text-[12.5px]">
                    <input type="file" name="site_hero_video_file" data-chunk-url-target="site_hero_video_url" accept="video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm,.m4v"
                           class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[9px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium file:cursor-pointer">
                </div>
            </div>

            <!-- TAB: ABOUT SHOWCASE -->
            <div x-show="tab === 'about'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">About showcase story</h2>
                    <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Edit the studio bio, editorial focus callouts, and showcase image.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Heading part 1</label>
                        <input type="text" name="site_about_title_1" value="{{ old('site_about_title_1', $site['site_about_title_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Heading accent</label>
                        <input type="text" name="site_about_title_2" value="{{ old('site_about_title_2', $site['site_about_title_2']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Kicker label</label>
                        <input type="text" name="site_about_kicker" value="{{ old('site_about_kicker', $site['site_about_kicker']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Lead summary sentence</label>
                    <textarea name="site_about_lead" rows="2" class="form-input !h-auto py-3" required>{{ old('site_about_lead', $site['site_about_lead']) }}</textarea>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Story body copy</label>
                    <textarea name="site_about_body" rows="4" class="form-input !h-auto py-3" required>{{ old('site_about_body', $site['site_about_body']) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Focus label</label>
                        <input type="text" name="site_about_focus_label" value="{{ old('site_about_focus_label', $site['site_about_focus_label']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Focus metric/value</label>
                        <input type="text" name="site_about_focus_value" value="{{ old('site_about_focus_value', $site['site_about_focus_value']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Workflow label</label>
                        <input type="text" name="site_about_workflow_label" value="{{ old('site_about_workflow_label', $site['site_about_workflow_label']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Workflow metric/value</label>
                        <input type="text" name="site_about_workflow_value" value="{{ old('site_about_workflow_value', $site['site_about_workflow_value']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">About showcase visual</label>
                    <input type="hidden" name="site_about_image" x-model="pickers.site_about_image">
                    <div class="flex items-center gap-3">
                        <template x-if="pickers.site_about_image">
                            <img :src="pickers.site_about_image" alt="" class="w-16 h-12 rounded-[10px] object-cover border border-[#E5E7F0] dark:border-[#26262C] shrink-0">
                        </template>
                        <button type="button" @click="openPicker('site_about_image', 'About showcase visual')" class="btn-base btn-secondary btn-sm flex-1 justify-between max-w-md">
                            <span class="truncate" x-text="pickerLabel(pickers.site_about_image, 'Choose image from Media Library')"></span>
                            <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                        </button>
                    </div>
                    <input type="file" name="site_about_image_file" data-chunk-url-target="site_about_image" accept="image/*"
                           class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[9px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium file:cursor-pointer">
                </div>
            </div>

            <!-- TAB: SERVICES CARDS -->
            <div x-show="tab === 'services'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Capabilities &amp; services cards</h2>
                        <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Add, edit, or remove homepage service highlights.</p>
                    </div>
                    <button type="button" @click="addService()" class="btn-base btn-soft btn-sm shrink-0">
                        <x-ui.icon name="plus" class="w-4 h-4" />
                        <span>Add service</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Section title</label>
                        <input type="text" name="site_services_title" value="{{ old('site_services_title', $site['site_services_title']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Section subtitle</label>
                        <input type="text" name="site_services_intro" value="{{ old('site_services_intro', $site['site_services_intro']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="space-y-4">
                    <template x-for="(svc, idx) in services" :key="idx">
                        <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 sm:p-5 space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary-soft text-primary dark:text-primary-dark-text text-[11px] font-medium" x-text="'Service #' + (idx + 1)"></span>
                                <button type="button" @click="services.splice(idx, 1)" class="text-[12px] font-medium text-[#D92D20] dark:text-[#FB7185] hover:underline min-h-[32px]">Remove card</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Service title</label>
                                    <input type="text" :name="'services[' + idx + '][title]'" x-model="svc.title" class="form-input" required>
                                </div>
                                <div>
                                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">CTA button label</label>
                                    <input type="text" :name="'services[' + idx + '][cta_label]'" x-model="svc.cta_label" class="form-input" required>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Description</label>
                                <textarea :name="'services[' + idx + '][description]'" x-model="svc.description" rows="2" class="form-input !h-auto py-2.5" required></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                                <div>
                                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Link path</label>
                                    <input type="text" :name="'services[' + idx + '][link_url]'" x-model="svc.link_url" placeholder="/work or /videos" class="form-input font-mono text-[12px]" required>
                                </div>
                                <div>
                                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Card visual</label>
                                    <input type="hidden" :name="'services[' + idx + '][image_url]'" x-model="svc.image_url">
                                    <button type="button" @click="openArrayPicker('services', idx, 'image_url', 'Service Card Image')" class="btn-base btn-secondary btn-sm w-full justify-between">
                                        <span class="truncate" x-text="pickerLabel(svc.image_url, 'Pick cover image')"></span>
                                        <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                                    </button>
                                </div>
                            </div>
                            <input type="file" :name="'service_image_files[' + idx + ']'" :data-chunk-url-target="'services[' + idx + '][image_url]'" accept="image/*"
                                   class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                        </div>
                    </template>
                </div>
            </div>

            <!-- TAB: WORK & METRICS -->
            <div x-show="tab === 'work'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Work, video reel &amp; counter strip headings</h2>
                    <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Customize public section titles; projects and videos are managed in their dedicated libraries.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Portfolio heading main</label>
                        <input type="text" name="site_work_section_title_main" value="{{ old('site_work_section_title_main', $site['site_work_section_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Portfolio accent word</label>
                        <input type="text" name="site_work_section_title_accent" value="{{ old('site_work_section_title_accent', $site['site_work_section_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Portfolio button text</label>
                        <input type="text" name="site_work_section_cta" value="{{ old('site_work_section_cta', $site['site_work_section_cta']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Videos section title</label>
                        <input type="text" name="site_videos_section_title" value="{{ old('site_videos_section_title', $site['site_videos_section_title']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Videos CTA button</label>
                        <input type="text" name="site_videos_section_cta" value="{{ old('site_videos_section_cta', $site['site_videos_section_cta']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="space-y-4 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Statistics band heading</label>
                        <input type="text" name="site_stats_title" value="{{ old('site_stats_title', $site['site_stats_title']) }}" class="form-input uppercase max-w-md" required>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        @for($si = 1; $si <= 4; $si++)
                            <div>
                                <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Stat {{ $si }} label</label>
                                <input type="text" name="site_stat_{{ $si }}_label" value="{{ old("site_stat_{$si}_label", $site["site_stat_{$si}_label"]) }}" class="form-input" required>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>

            <!-- TAB: PROCESS STAGES -->
            <div x-show="tab === 'process'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Production workflow stages</h2>
                        <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Outline how your team takes campaigns from brief to broadcast.</p>
                    </div>
                    <button type="button" @click="addStage()" class="btn-base btn-soft btn-sm shrink-0">
                        <x-ui.icon name="plus" class="w-4 h-4" />
                        <span>Add stage</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Heading part 1</label>
                        <input type="text" name="site_process_title_1" value="{{ old('site_process_title_1', $site['site_process_title_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Heading accent</label>
                        <input type="text" name="site_process_title_2" value="{{ old('site_process_title_2', $site['site_process_title_2']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Workflow subtitle</label>
                    <input type="text" name="site_process_intro" value="{{ old('site_process_intro', $site['site_process_intro']) }}" class="form-input" required>
                </div>

                <div class="space-y-4">
                    <template x-for="(stage, idx) in processStages" :key="idx">
                        <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 sm:p-5 space-y-3.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full bg-primary-soft dark:bg-primary-soft text-primary dark:text-primary-dark-text text-[11px] font-medium" x-text="'Step ' + (stage.num || idx + 1)"></span>
                                <button type="button" @click="processStages.splice(idx, 1)" class="text-[12px] font-medium text-[#D92D20] dark:text-[#FB7185] hover:underline min-h-[32px]">Remove step</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Step number</label>
                                    <input type="text" :name="'process_stages[' + idx + '][num]'" x-model="stage.num" class="form-input font-mono" required>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Stage heading</label>
                                    <input type="text" :name="'process_stages[' + idx + '][title]'" x-model="stage.title" class="form-input uppercase" required>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Stage explanation</label>
                                <textarea :name="'process_stages[' + idx + '][description]'" x-model="stage.description" rows="2" class="form-input !h-auto py-2.5" required></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <div>
                                    <input type="hidden" :name="'process_stages[' + idx + '][image_url]'" x-model="stage.image_url">
                                    <button type="button" @click="openArrayPicker('processStages', idx, 'image_url', 'Process Stage Image')" class="btn-base btn-secondary btn-sm w-full justify-between">
                                        <span class="truncate" x-text="pickerLabel(stage.image_url, 'Pick stage photo')"></span>
                                        <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                                    </button>
                                </div>
                                <input type="file" :name="'process_image_files[' + idx + ']'" :data-chunk-url-target="'process_stages[' + idx + '][image_url]'" accept="image/*"
                                       class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- TAB: STUDIO & TESTIMONIALS -->
            <div x-show="tab === 'studio'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <input type="hidden" name="studio_cms_mounted" value="1">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Testimonials, newsroom studio &amp; team block</h2>
                        <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Curate partner reviews, behind-the-scenes studio details, and visible leadership cards.</p>
                    </div>
                    <button type="button" @click="addTestimonial()" class="btn-base btn-soft btn-sm shrink-0">
                        <x-ui.icon name="plus" class="w-4 h-4" />
                        <span>Add review</span>
                    </button>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Testimonials band heading</label>
                    <input type="text" name="site_testimonials_title" value="{{ old('site_testimonials_title', $site['site_testimonials_title']) }}" class="form-input uppercase max-w-md" required>
                </div>

                <div class="space-y-3.5">
                    <template x-for="(item, idx) in testimonials" :key="idx">
                        <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-[11.5px] font-medium text-primary dark:text-primary-dark-text" x-text="'Review #' + (idx + 1)"></span>
                                <button type="button" @click="testimonials.splice(idx, 1)" class="text-[12px] font-medium text-[#D92D20] dark:text-[#FB7185] hover:underline">Remove</button>
                            </div>
                            <textarea :name="'testimonials[' + idx + '][quote]'" x-model="item.quote" rows="2" placeholder="Client quote..." class="form-input !h-auto py-2.5" required></textarea>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <input type="text" :name="'testimonials[' + idx + '][name]'" x-model="item.name" placeholder="Client name" class="form-input" required>
                                <input type="text" :name="'testimonials[' + idx + '][role]'" x-model="item.role" placeholder="Role / Title" class="form-input">
                                <input type="text" :name="'testimonials[' + idx + '][company]'" x-model="item.company" placeholder="Company" class="form-input">
                            </div>
                        </div>
                    </template>
                </div>

                <div class="pt-4 border-t border-[#E5E7F0] dark:border-[#26262C] space-y-4">
                    <h3 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Studio editorial desk configuration</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Kicker</label>
                            <input type="text" name="site_studio_kicker" value="{{ old('site_studio_kicker', $site['site_studio_kicker']) }}" class="form-input">
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Title part 1</label>
                            <input type="text" name="site_studio_title_1" value="{{ old('site_studio_title_1', $site['site_studio_title_1']) }}" class="form-input uppercase" required>
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Title accent</label>
                            <input type="text" name="site_studio_title_2" value="{{ old('site_studio_title_2', $site['site_studio_title_2']) }}" class="form-input uppercase" required>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Lead summary</label>
                        <textarea name="site_studio_intro" rows="2" class="form-input !h-auto py-2.5" required>{{ old('site_studio_intro', $site['site_studio_intro']) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Studio background narrative</label>
                        <textarea name="site_studio_body" rows="3" class="form-input !h-auto py-2.5">{{ old('site_studio_body', $site['site_studio_body']) }}</textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">CTA label</label>
                            <input type="text" name="site_studio_cta_label" value="{{ old('site_studio_cta_label', $site['site_studio_cta_label']) }}" class="form-input">
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">CTA URL</label>
                            <input type="text" name="site_studio_cta_url" value="{{ old('site_studio_cta_url', $site['site_studio_cta_url']) }}" class="form-input font-mono text-[12px]">
                        </div>
                    </div>

                    <!-- Highlights -->
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Studio highlight metrics</span>
                            <button type="button" @click="addStudioHighlight()" class="btn-base btn-secondary btn-sm">+ Highlight</button>
                        </div>
                        <template x-for="(hl, hIdx) in studioHighlights" :key="hIdx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                                <input type="text" :name="'studio_highlights[' + hIdx + '][label]'" x-model="hl.label" placeholder="Label" class="form-input sm:col-span-5">
                                <input type="text" :name="'studio_highlights[' + hIdx + '][value]'" x-model="hl.value" placeholder="Value" class="form-input sm:col-span-6">
                                <button type="button" @click="studioHighlights.splice(hIdx, 1)" class="btn-icon text-[#D92D20] dark:text-[#FB7185] sm:col-span-1 justify-self-end">
                                    <x-ui.icon name="x" class="w-4 h-4" />
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Team block title</label>
                            <input type="text" name="site_studio_team_title" value="{{ old('site_studio_team_title', $site['site_studio_team_title']) }}" class="form-input uppercase" required>
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Journal block title</label>
                            <input type="text" name="site_studio_journal_title" value="{{ old('site_studio_journal_title', $site['site_studio_journal_title']) }}" class="form-input uppercase" required>
                        </div>
                        <div>
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Journal CTA button</label>
                            <input type="text" name="site_studio_journal_cta" value="{{ old('site_studio_journal_cta', $site['site_studio_journal_cta']) }}" class="form-input" required>
                        </div>
                    </div>

                    <!-- Visibility Switches -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label class="p-3.5 rounded-[12px] bg-[#F9F9FE] dark:bg-[#121216] flex items-center justify-between gap-3 cursor-pointer">
                            <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Show editorial team cards</span>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="site_studio_show_team" value="1" {{ old('site_studio_show_team', $site['site_studio_show_team'] ?? '1') ? 'checked' : '' }} class="peer sr-only">
                                <span class="w-10 h-6 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                            </span>
                        </label>
                        <label class="p-3.5 rounded-[12px] bg-[#F9F9FE] dark:bg-[#121216] flex items-center justify-between gap-3 cursor-pointer">
                            <span class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Show journal preview strip</span>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" name="site_studio_show_journal" value="1" {{ old('site_studio_show_journal', $site['site_studio_show_journal'] ?? '1') ? 'checked' : '' }} class="peer sr-only">
                                <span class="w-10 h-6 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                            </span>
                        </label>
                    </div>

                    <!-- Studio Team Members -->
                    <div class="space-y-2.5 pt-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Public team members</span>
                            <button type="button" @click="addStudioMember()" class="btn-base btn-secondary btn-sm">+ Member</button>
                        </div>
                        <template x-for="(member, mIdx) in studioTeamMembers" :key="mIdx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                                <input type="text" :name="'studio_team_members[' + mIdx + '][name]'" x-model="member.name" placeholder="Name" class="form-input sm:col-span-3">
                                <input type="text" :name="'studio_team_members[' + mIdx + '][role]'" x-model="member.role" placeholder="Role / Desk" class="form-input sm:col-span-4">
                                <input type="text" :name="'studio_team_members[' + mIdx + '][avatar_url]'" x-model="member.avatar_url" placeholder="Avatar image URL" class="form-input sm:col-span-4">
                                <button type="button" @click="studioTeamMembers.splice(mIdx, 1)" class="btn-icon text-[#D92D20] dark:text-[#FB7185] sm:col-span-1 justify-self-end">
                                    <x-ui.icon name="x" class="w-4 h-4" />
                                </button>
                            </div>
                        </template>
                    </div>

                    <!-- Studio Imagery -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                        <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Studio main photo</label>
                            <input type="hidden" name="site_studio_main_image" x-model="pickers.site_studio_main_image">
                            <button type="button" @click="openPicker('site_studio_main_image', 'Studio main photo')" class="btn-base btn-secondary btn-sm w-full justify-between">
                                <span class="truncate" x-text="pickerLabel(pickers.site_studio_main_image, 'Choose studio image')"></span>
                                <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                            </button>
                            <input type="file" name="site_studio_main_image_file" data-chunk-url-target="site_studio_main_image" accept="image/*"
                                   class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                            <input type="text" name="site_studio_main_caption" value="{{ old('site_studio_main_caption', $site['site_studio_main_caption']) }}" placeholder="Photo caption" class="form-input text-[12px]">
                        </div>
                        <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 space-y-3">
                            <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Studio inset detail photo</label>
                            <input type="hidden" name="site_studio_overlap_image" x-model="pickers.site_studio_overlap_image">
                            <button type="button" @click="openPicker('site_studio_overlap_image', 'Studio inset photo')" class="btn-base btn-secondary btn-sm w-full justify-between">
                                <span class="truncate" x-text="pickerLabel(pickers.site_studio_overlap_image, 'Choose inset image')"></span>
                                <x-ui.icon name="images" class="w-3.5 h-3.5 shrink-0" />
                            </button>
                            <input type="file" name="site_studio_overlap_image_file" data-chunk-url-target="site_studio_overlap_image" accept="image/*"
                                   class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                            <input type="text" name="site_studio_overlap_caption" value="{{ old('site_studio_overlap_caption', $site['site_studio_overlap_caption']) }}" placeholder="Inset caption" class="form-input text-[12px]">
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: CLIENTS & CONTACT -->
            <div x-show="tab === 'contact'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Partner marquee &amp; closing call-to-action</h2>
                    <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Define trusted client names and contact CTA copy at the bottom of the homepage.</p>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Custom partner brand list (comma-separated)</label>
                    <input type="text" name="site_brands_custom_list" value="{{ old('site_brands_custom_list', $site['site_brands_custom_list']) }}" placeholder="Leave blank to pull client names dynamically from Portfolio & Videos" class="form-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">CTA heading part 1</label>
                        <input type="text" name="site_contact_title_1" value="{{ old('site_contact_title_1', $site['site_contact_title_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">CTA heading part 2</label>
                        <input type="text" name="site_contact_title_2" value="{{ old('site_contact_title_2', $site['site_contact_title_2']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Contact intro paragraph</label>
                    <textarea name="site_contact_body" rows="3" class="form-input !h-auto py-3" required>{{ old('site_contact_body', $site['site_contact_body']) }}</textarea>
                </div>
            </div>

            <!-- TAB: IDENTITY & PALETTE -->
            <div x-show="tab === 'brand'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                    <h2 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]">Public website palette, brand metadata &amp; portal headings</h2>
                    <p class="text-[12.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Adjust the public site accent color and navigation page headings without altering the admin studio.</p>
                </div>

                <!-- Color Presets + Live Contrast Preview -->
                <div class="bg-[#F9F9FE] dark:bg-[#121216] rounded-[12px] p-4 sm:p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">Public showcase background tone</div>
                            <div class="text-[12px] font-medium text-[#5D6078] dark:text-[#B0B0BA]">Auto-calculates accessible foreground ink contrast.</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" name="site_bg_color" x-model="siteBgColor" class="form-input font-mono w-32 text-center uppercase" required>
                            <span class="w-10 h-10 rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] flex items-center justify-center text-[11px] font-medium shrink-0"
                                  :style="`background-color: ${validBgColor()}; color: ${contrastInk()};`">
                                Aa
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <template x-for="preset in bgPresets" :key="preset.hex">
                            <button type="button"
                                    @click="setBgColor(preset.hex)"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 min-h-[36px] rounded-[10px] border text-[12px] font-medium transition-all"
                                    :class="validBgColor() === preset.hex ? 'border-primary bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text shadow-2xs' : 'border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] text-[#1D1E2C] dark:text-[#F5F5F7] hover:border-primary-border dark:hover:border-primary-border'">
                                <span class="w-3.5 h-3.5 rounded-full border border-black/15 shrink-0" :style="`background-color: ${preset.hex};`"></span>
                                <span x-text="preset.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Brand display name</label>
                        <input type="text" name="app_name" value="{{ old('app_name', $site['app_name']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Registered entity name</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $site['company_name']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Public desk email</label>
                        <input type="email" name="company_email" value="{{ old('company_email', $site['company_email']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Footer tagline</label>
                        <input type="text" name="site_footer_tagline" value="{{ old('site_footer_tagline', $site['site_footer_tagline']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Footer copyright line</label>
                        <input type="text" name="site_footer_copyright" value="{{ old('site_footer_copyright', $site['site_footer_copyright']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">/work page main title</label>
                        <input type="text" name="site_work_title_main" value="{{ old('site_work_title_main', $site['site_work_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">/work page accent word</label>
                        <input type="text" name="site_work_title_accent" value="{{ old('site_work_title_accent', $site['site_work_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">/videos page main title</label>
                        <input type="text" name="site_videos_title_main" value="{{ old('site_videos_title_main', $site['site_videos_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">/videos page accent word</label>
                        <input type="text" name="site_videos_title_accent" value="{{ old('site_videos_title_accent', $site['site_videos_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">/blogs page main title</label>
                        <input type="text" name="site_journal_title_main" value="{{ old('site_journal_title_main', $site['site_journal_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">/blogs page accent word</label>
                        <input type="text" name="site_journal_title_accent" value="{{ old('site_journal_title_accent', $site['site_journal_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                <a href="{{ route('public.home') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-md">Preview live homepage</a>
                <button type="submit" class="btn-base btn-primary btn-lg">Save &amp; publish changes</button>
            </div>
        </div>
    </form>

    <!-- Visual Media Asset Picker Drawer (keeps UI free of raw <select> elements) -->
    <x-ui.drawer show="pickerOpen" title="Choose library asset" subtitle="Select an uploaded photo to assign to this website slot.">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[12.5px] font-medium text-primary dark:text-primary-dark-text" x-text="pickerTitle"></span>
                <button type="button" @click="assignPicked('')" class="btn-base btn-ghost btn-sm text-[#D92D20] dark:text-[#FB7185]">Clear selection</button>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <template x-for="asset in libraryImages" :key="asset.id">
                    <button type="button"
                            @click="assignPicked(asset.url)"
                            class="group rounded-[8px] overflow-hidden border border-[#E5E7F0] dark:border-[#26262C] hover:border-primary bg-white dark:bg-[#0B0B0D] text-left transition-all">
                        <div class="aspect-[4/3] bg-primary-soft dark:bg-[#141418] overflow-hidden">
                            <img :src="asset.thumb" :alt="asset.name" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                        </div>
                        <div class="p-2.5">
                            <div class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] truncate" x-text="asset.name"></div>
                            <div class="text-[12px] font-medium text-[#5D6078] dark:text-[#B0B0BA]" x-text="asset.meta"></div>
                        </div>
                    </button>
                </template>
            </div>
        </div>
    </x-ui.drawer>
</div>
@endsection

@push('scripts')
<script>
    function siteContentEditor() {
        return {
            tab: @json(request('tab', old('active_tab', 'hero'))),
            siteBgColor: @json(old('site_bg_color', $site['site_bg_color'] ?? '#F5F500')),
            bgPresets: [
                { label: 'Studio Yellow', hex: '#F5F500' },
                { label: 'Warm Canvas', hex: '#F5F5F0' },
                { label: 'Pure White', hex: '#FFFFFF' },
                { label: 'Warm Cream', hex: '#FEF3C7' },
                { label: 'Acid Lime', hex: '#D9FF00' },
                { label: 'Signal Orange', hex: '#FF6B2B' },
                { label: 'Sky Tint', hex: '#BAE6FD' },
                { label: 'Obsidian', hex: '#111114' },
            ],
            pickers: {
                site_hero_image: @json(old('site_hero_image', $site['site_hero_image'] ?? '')),
                site_hero_overlap_image: @json(old('site_hero_overlap_image', $site['site_hero_overlap_image'] ?? '')),
                site_about_image: @json(old('site_about_image', $site['site_about_image'] ?? '')),
                site_studio_main_image: @json(old('site_studio_main_image', $site['site_studio_main_image'] ?? '')),
                site_studio_overlap_image: @json(old('site_studio_overlap_image', $site['site_studio_overlap_image'] ?? '')),
            },
            libraryImages: @json($assetUrlMap),
            pickerOpen: false,
            pickerTitle: '',
            pickerMode: 'field',
            pickerKey: '',
            pickerArrayIdx: 0,
            pickerArraySubKey: 'image_url',

            services: @json(old('services', $site['site_services'])),
            processStages: @json(old('process_stages', $site['site_process_stages'])),
            testimonials: @json(old('testimonials', $site['client_testimonials'])),
            studioHighlights: @json(old('studio_highlights', $site['studio_highlights'] ?? [])),
            studioTeamMembers: @json(old('studio_team_members', $site['studio_team_members'] ?? [])),

            openPicker(key, title) {
                this.pickerMode = 'field';
                this.pickerKey = key;
                this.pickerTitle = title || 'Pick asset';
                this.pickerOpen = true;
            },
            openArrayPicker(arrName, idx, subKey, title) {
                this.pickerMode = 'array';
                this.pickerKey = arrName;
                this.pickerArrayIdx = idx;
                this.pickerArraySubKey = subKey;
                this.pickerTitle = title || 'Pick asset';
                this.pickerOpen = true;
            },
            assignPicked(url) {
                if (this.pickerMode === 'field') {
                    this.pickers[this.pickerKey] = url;
                } else if (this[this.pickerKey] && this[this.pickerKey][this.pickerArrayIdx]) {
                    this[this.pickerKey][this.pickerArrayIdx][this.pickerArraySubKey] = url;
                }
                this.pickerOpen = false;
            },
            pickerLabel(url, fallback) {
                if (!url) return fallback;
                const found = this.libraryImages.find((i) => i.url === url);
                if (found) return found.name;
                return String(url).split('/').pop() || fallback;
            },

            validBgColor() {
                const raw = String(this.siteBgColor || '').trim().toUpperCase();
                if (/^#[0-9A-F]{6}$/.test(raw)) return raw;
                if (/^#[0-9A-F]{3}$/.test(raw)) {
                    return '#' + raw[1] + raw[1] + raw[2] + raw[2] + raw[3] + raw[3];
                }
                return '#F5F500';
            },

            setBgColor(hex) {
                this.siteBgColor = String(hex || '#F5F500').toUpperCase();
            },

            contrastInk() {
                const hex = this.validBgColor();
                const toLinear = (c) => (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
                const r = toLinear(parseInt(hex.slice(1, 3), 16) / 255);
                const g = toLinear(parseInt(hex.slice(3, 5), 16) / 255);
                const b = toLinear(parseInt(hex.slice(5, 7), 16) / 255);
                const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
                return lum > 0.179 ? '#080808' : '#FFFFFF';
            },

            addService() {
                this.services.push({
                    title: 'New Creative Service',
                    description: 'Describe what the team plans, shoots, and ships for clients.',
                    cta_label: 'See examples',
                    link_url: '/work',
                    image_url: ''
                });
            },

            addStage() {
                const nextNum = String(this.processStages.length + 1).padStart(2, '0');
                this.processStages.push({
                    num: nextNum,
                    title: 'NEW STAGE',
                    description: 'Describe this step of the studio workflow.',
                    image_url: ''
                });
            },

            addTestimonial() {
                this.testimonials.push({
                    quote: '',
                    name: '',
                    role: '',
                    company: ''
                });
            },

            addStudioHighlight() {
                this.studioHighlights.push({
                    label: '',
                    value: ''
                });
            },

            addStudioMember() {
                this.studioTeamMembers.push({
                    name: '',
                    role: '',
                    avatar_url: ''
                });
            }
        };
    }
</script>
@endpush
