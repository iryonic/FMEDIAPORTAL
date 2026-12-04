@extends('layouts.app')

@section('title', 'Website Content')
@section('page-title', 'Website Content')
@section('page-subtitle', 'Edit every section, copy block, image, service, testimonial, and video on the public company website')

@section('content')
<div x-data="siteContentEditor()" class="space-y-6">

    <!-- Top Action Bar -->
    <div class="hub-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-0.5">
            <h2 class="text-[16px] font-semibold text-[#111114]">Public Website CMS</h2>
            <p class="text-[13px] text-[#52525B]">Changes publish immediately across your home page, work archive, video screening room, and journal.</p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('public.home') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span>View live site</span>
            </a>
            <button type="submit" form="site-cms-form" class="btn-base btn-primary btn-sm">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Save & publish</span>
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="hub-card p-4 border-[#DC2626] bg-[#FEF2F2] text-[#991B1B] text-[13px] space-y-1">
            <p class="font-semibold">Please review the highlighted fields before saving:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="site-cms-form"
          action="{{ route('manage.site.update') }}"
          method="POST"
          enctype="multipart/form-data"
          class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
          data-single-submit>
        @csrf
        @method('PUT')
        <input type="hidden" name="active_tab" :value="tab">

        <!-- Section Tabs Navigation -->
        <aside class="lg:col-span-3 hub-card p-2.5 flex lg:flex-col gap-1 overflow-x-auto lg:sticky lg:top-20">
            @php
                $tabs = [
                    ['id' => 'hero', 'icon' => 'sparkles', 'label' => 'Hero Showcase'],
                    ['id' => 'about', 'icon' => 'info', 'label' => 'About Network'],
                    ['id' => 'services', 'icon' => 'layers', 'label' => 'Media Formats'],
                    ['id' => 'work', 'icon' => 'briefcase', 'label' => 'Coverage, Videos & Stats'],
                    ['id' => 'process', 'icon' => 'git-commit-horizontal', 'label' => 'Newsroom Workflow'],
                    ['id' => 'studio', 'icon' => 'camera', 'label' => 'Reader Notes & Desk'],
                    ['id' => 'contact', 'icon' => 'mail', 'label' => 'Contact & Beats'],
                    ['id' => 'brand', 'icon' => 'palette', 'label' => 'Theme, Brand & Footer'],
                ];
            @endphp
            @foreach($tabs as $t)
                <button type="button"
                        @click="tab = '{{ $t['id'] }}'"
                        class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-[9px] text-[13px] font-medium whitespace-nowrap text-left transition-colors"
                        :class="tab === '{{ $t['id'] }}' ? 'bg-[#111114] text-[#FFD426] font-semibold' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111114]'">
                    <i data-lucide="{{ $t['icon'] }}" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $t['label'] }}</span>
                </button>
            @endforeach
        </aside>

        <!-- Dynamic Tab Panels (All inputs stay mounted so switching tabs submits cleanly) -->
        <div class="lg:col-span-9 space-y-6">

            <!-- TAB: HERO -->
            <div x-show="tab === 'hero'" class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Hero Showcase</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Controls the hero opening stage, animated headline lines, buttons, background video, and overlapping still frame.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Headline line 1</label>
                        <input type="text" name="site_hero_line_1" value="{{ old('site_hero_line_1', $site['site_hero_line_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Headline line 2</label>
                        <input type="text" name="site_hero_line_2" value="{{ old('site_hero_line_2', $site['site_hero_line_2']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Italic highlight line</label>
                        <input type="text" name="site_hero_line_3" value="{{ old('site_hero_line_3', $site['site_hero_line_3']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="form-label">Company introduction statement</label>
                    <textarea name="site_hero_subtitle" rows="3" class="form-input" required>{{ old('site_hero_subtitle', $site['site_hero_subtitle']) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Primary button text</label>
                        <input type="text" name="site_hero_cta_primary" value="{{ old('site_hero_cta_primary', $site['site_hero_cta_primary']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Secondary button text</label>
                        <input type="text" name="site_hero_cta_secondary" value="{{ old('site_hero_cta_secondary', $site['site_hero_cta_secondary']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="pt-4 border-t border-[#E4E4E7] space-y-5">
                    <h4 class="text-[14px] font-semibold text-[#111114]">Hero Video & Still Media</h4>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                            <label class="form-label !mb-0">Hero main image / video poster</label>
                            <select name="site_hero_image" class="form-input !text-[13px]">
                                <option value="{{ asset('images/studio-hero.jpg') }}">Default Studio Image (studio-hero.jpg)</option>
                                @foreach($imageAssets as $img)
                                    <option value="{{ $img->url }}" {{ old('site_hero_image', $site['site_hero_image']) === $img->url ? 'selected' : '' }}>
                                        {{ $img->original_name }}
                                    </option>
                                @endforeach
                            </select>
                            <div>
                                <span class="text-[12px] text-[#52525B] block mb-1">Or upload image from your computer</span>
                                <input type="file" name="site_hero_image_file" data-chunk-url-target="site_hero_image" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                            </div>
                        </div>

                        <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                            <label class="form-label !mb-0">Overlapping corner frame image</label>
                            <select name="site_hero_overlap_image" class="form-input !text-[13px]">
                                <option value="{{ asset('images/studio-hero.jpg') }}">Default Studio Image</option>
                                @foreach($imageAssets as $img)
                                    <option value="{{ $img->url }}" {{ old('site_hero_overlap_image', $site['site_hero_overlap_image']) === $img->url ? 'selected' : '' }}>
                                        {{ $img->original_name }}
                                    </option>
                                @endforeach
                            </select>
                            <div>
                                <span class="text-[12px] text-[#52525B] block mb-1">Or upload image from your computer</span>
                                <input type="file" name="site_hero_overlap_image_file" data-chunk-url-target="site_hero_overlap_image" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                            </div>
                        </div>
                    </div>

                    <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <label class="form-label !mb-0">Hero looping background video (optional MP4/WebM URL or Media Library video)</label>
                            <span class="text-[11px] text-[#71717A]">Blank uses first featured Video Showcase automatically</span>
                        </div>
                        <input type="text" name="site_hero_video_url" value="{{ old('site_hero_video_url', $site['site_hero_video_url']) }}" placeholder="Leave empty for auto showreel, or paste .mp4 URL" class="form-input">
                        @if($videoAssets->isNotEmpty())
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach($videoAssets->take(6) as $va)
                                    <button type="button"
                                            onclick="document.querySelector('input[name=site_hero_video_url]').value='{{ $va->url }}'"
                                            class="px-2.5 py-1 rounded-[6px] bg-white border border-[#E4E4E7] hover:border-[#111114] text-[11px] font-medium text-[#111114]">
                                        Use: {{ \Illuminate\Support\Str::limit($va->original_name, 26) }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <div>
                            <span class="text-[12px] text-[#52525B] block mb-1">Or upload an MP4/MOV/WebM directly from your computer</span>
                            <input type="file" name="site_hero_video_file" data-chunk-url-target="site_hero_video_url" accept="video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm,.m4v" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: ABOUT -->
            <div x-show="tab === 'about'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">About the Company</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Storytelling headline, white editorial floating card, focus pillars, and studio portrait.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">About headline line 1</label>
                        <input type="text" name="site_about_title_1" value="{{ old('site_about_title_1', $site['site_about_title_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Underlined headline line 2</label>
                        <input type="text" name="site_about_title_2" value="{{ old('site_about_title_2', $site['site_about_title_2']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="form-label">Floating card heading</label>
                    <input type="text" name="site_about_kicker" value="{{ old('site_about_kicker', $site['site_about_kicker']) }}" class="form-input uppercase" required>
                </div>

                <div>
                    <label class="form-label">Lead statement</label>
                    <textarea name="site_about_lead" rows="2" class="form-input" required>{{ old('site_about_lead', $site['site_about_lead']) }}</textarea>
                </div>

                <div>
                    <label class="form-label">Company story</label>
                    <textarea name="site_about_body" rows="4" class="form-input" required>{{ old('site_about_body', $site['site_about_body']) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">Column 1 label</label>
                        <input type="text" name="site_about_focus_label" value="{{ old('site_about_focus_label', $site['site_about_focus_label']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Column 1 value</label>
                        <input type="text" name="site_about_focus_value" value="{{ old('site_about_focus_value', $site['site_about_focus_value']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Column 2 label</label>
                        <input type="text" name="site_about_workflow_label" value="{{ old('site_about_workflow_label', $site['site_about_workflow_label']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Column 2 value</label>
                        <input type="text" name="site_about_workflow_value" value="{{ old('site_about_workflow_value', $site['site_about_workflow_value']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                    <label class="form-label !mb-0">About photograph</label>
                    <select name="site_about_image" class="form-input !text-[13px]">
                        <option value="">Auto-pick from Media Library</option>
                        @foreach($imageAssets as $img)
                            <option value="{{ $img->url }}" {{ old('site_about_image', $site['site_about_image']) === $img->url ? 'selected' : '' }}>
                                {{ $img->original_name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="file" name="site_about_image_file" data-chunk-url-target="site_about_image" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                </div>
            </div>

            <!-- TAB: SERVICES -->
            <div x-show="tab === 'services'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#111114]">Our Services (What We Do)</h3>
                        <p class="text-[13px] text-[#52525B] mt-0.5">Edit service titles, copy, links, and asymmetrical visual photography.</p>
                    </div>
                    <button type="button" @click="addService()" class="btn-base btn-secondary btn-sm shrink-0">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Add service</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Section title</label>
                        <input type="text" name="site_services_title" value="{{ old('site_services_title', $site['site_services_title']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Section subtitle</label>
                        <input type="text" name="site_services_intro" value="{{ old('site_services_intro', $site['site_services_intro']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="space-y-4">
                    <template x-for="(svc, idx) in services" :key="idx">
                        <div class="p-4 sm:p-5 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13px] font-semibold text-[#111114]" x-text="'Service #' + (idx + 1)"></span>
                                <button type="button" x-show="services.length > 1" @click="services.splice(idx, 1)" class="text-[12px] text-[#DC2626] hover:underline font-medium">Remove</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="form-label">Service title</label>
                                    <input type="text" :name="'services[' + idx + '][title]'" x-model="svc.title" class="form-input" required>
                                </div>
                                <div>
                                    <label class="form-label">Exploration link label</label>
                                    <input type="text" :name="'services[' + idx + '][cta_label]'" x-model="svc.cta_label" class="form-input" required>
                                </div>
                            </div>

                            <div>
                                <label class="form-label">Description</label>
                                <textarea :name="'services[' + idx + '][description]'" x-model="svc.description" rows="2" class="form-input" required></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="form-label">Target page path or URL</label>
                                    <input type="text" :name="'services[' + idx + '][link_url]'" x-model="svc.link_url" placeholder="/videos or /work or /blog" class="form-input" required>
                                </div>
                                <div>
                                    <label class="form-label">Media image URL (optional or upload below)</label>
                                    <select :name="'services[' + idx + '][image_url]'" x-model="svc.image_url" class="form-input !text-[13px]">
                                        <option value="">Auto from latest showcase</option>
                                        <option value="{{ asset('images/studio-hero.jpg') }}">Default Studio Image</option>
                                        @foreach($imageAssets as $img)
                                            <option value="{{ $img->url }}">{{ $img->original_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <span class="text-[12px] text-[#52525B] block mb-1">Or upload a custom image for this service</span>
                                <input type="file" :name="'service_image_files[' + idx + ']'" :data-chunk-url-target="'services[' + idx + '][image_url]'" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- TAB: WORK, VIDEOS & STATS -->
            <div x-show="tab === 'work'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Work Gallery, Videos Strip & Statistics Labels</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Customize section headings. Individual projects and videos are managed in Portfolio and Videos.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">Work heading part 1</label>
                        <input type="text" name="site_work_section_title_main" value="{{ old('site_work_section_title_main', $site['site_work_section_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Work heading highlight</label>
                        <input type="text" name="site_work_section_title_accent" value="{{ old('site_work_section_title_accent', $site['site_work_section_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">All work link text</label>
                        <input type="text" name="site_work_section_cta" value="{{ old('site_work_section_cta', $site['site_work_section_cta']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">Videos strip heading</label>
                        <input type="text" name="site_videos_section_title" value="{{ old('site_videos_section_title', $site['site_videos_section_title']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Videos screening link text</label>
                        <input type="text" name="site_videos_section_cta" value="{{ old('site_videos_section_cta', $site['site_videos_section_cta']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="space-y-4 pt-4 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">Statistics band title (counts sync automatically from database)</label>
                        <input type="text" name="site_stats_title" value="{{ old('site_stats_title', $site['site_stats_title']) }}" class="form-input uppercase" required>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Stat 1 label (Published projects)</label>
                            <input type="text" name="site_stat_1_label" value="{{ old('site_stat_1_label', $site['site_stat_1_label']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label">Stat 2 label (Films & reels)</label>
                            <input type="text" name="site_stat_2_label" value="{{ old('site_stat_2_label', $site['site_stat_2_label']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label">Stat 3 label (Managed campaigns)</label>
                            <input type="text" name="site_stat_3_label" value="{{ old('site_stat_3_label', $site['site_stat_3_label']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label">Stat 4 label (Connected channels)</label>
                            <input type="text" name="site_stat_4_label" value="{{ old('site_stat_4_label', $site['site_stat_4_label']) }}" class="form-input" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: PROCESS -->
            <div x-show="tab === 'process'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
                    <div>
                        <h3 class="text-[16px] font-semibold text-[#111114]">Our Creative Process</h3>
                        <p class="text-[13px] text-[#52525B] mt-0.5">Manage the numbered creative production stages and their accompanying images.</p>
                    </div>
                    <button type="button" @click="addStage()" class="btn-base btn-secondary btn-sm shrink-0">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Add stage</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Process headline line 1</label>
                        <input type="text" name="site_process_title_1" value="{{ old('site_process_title_1', $site['site_process_title_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Process headline line 2</label>
                        <input type="text" name="site_process_title_2" value="{{ old('site_process_title_2', $site['site_process_title_2']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="form-label">Process introduction copy</label>
                    <input type="text" name="site_process_intro" value="{{ old('site_process_intro', $site['site_process_intro']) }}" class="form-input" required>
                </div>

                <div class="space-y-4">
                    <template x-for="(stage, idx) in processStages" :key="idx">
                        <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13px] font-semibold text-[#111114]" x-text="'Stage ' + (stage.num || (idx + 1))"></span>
                                <button type="button" x-show="processStages.length > 1" @click="processStages.splice(idx, 1)" class="text-[12px] text-[#DC2626] hover:underline font-medium">Remove</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="form-label">Step code</label>
                                    <input type="text" :name="'process_stages[' + idx + '][num]'" x-model="stage.num" class="form-input" required>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="form-label">Stage heading</label>
                                    <input type="text" :name="'process_stages[' + idx + '][title]'" x-model="stage.title" class="form-input uppercase" required>
                                </div>
                            </div>

                            <div>
                                <label class="form-label">Description</label>
                                <textarea :name="'process_stages[' + idx + '][description]'" x-model="stage.description" rows="2" class="form-input" required></textarea>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-end">
                                <div>
                                    <label class="form-label">Stage image</label>
                                    <select :name="'process_stages[' + idx + '][image_url]'" x-model="stage.image_url" class="form-input !text-[13px]">
                                        <option value="">Auto from studio gallery</option>
                                        <option value="{{ asset('images/studio-hero.jpg') }}">Default Studio Image</option>
                                        @foreach($imageAssets as $img)
                                            <option value="{{ $img->url }}">{{ $img->original_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <input type="file" :name="'process_image_files[' + idx + ']'" :data-chunk-url-target="'process_stages[' + idx + '][image_url]'" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- TAB: TESTIMONIALS & STUDIO -->
            <div x-show="tab === 'studio'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Client Testimonials & Studio Section</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Add verified client testimonials (leave blank to automatically display project case-study results) and manage Studio photography.</p>
                </div>

                <div>
                    <label class="form-label">Testimonials / impact slider title</label>
                    <input type="text" name="site_testimonials_title" value="{{ old('site_testimonials_title', $site['site_testimonials_title']) }}" class="form-input uppercase" required>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-[13px] font-semibold text-[#111114]">Verified Client Testimonials</span>
                        <button type="button" @click="addTestimonial()" class="btn-base btn-secondary btn-sm">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            <span>Add testimonial</span>
                        </button>
                    </div>

                    <template x-if="testimonials.length === 0">
                        <p class="p-4 rounded-[10px] border border-dashed border-[#D4D4D8] text-[13px] text-[#52525B] bg-[#F7F7F8]">
                            No custom client quotes added yet — homepage currently highlights verified published project outcomes cleanly. Click <strong>Add testimonial</strong> to publish real client quotes.
                        </p>
                    </template>

                    <template x-for="(item, idx) in testimonials" :key="idx">
                        <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[12px] font-semibold text-[#111114]" x-text="'Testimonial #' + (idx + 1)"></span>
                                <button type="button" @click="testimonials.splice(idx, 1)" class="text-[12px] text-[#DC2626] hover:underline font-medium">Remove</button>
                            </div>
                            <textarea :name="'testimonials[' + idx + '][quote]'" x-model="item.quote" rows="2" placeholder="Client quote..." class="form-input" required></textarea>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <input type="text" :name="'testimonials[' + idx + '][name]'" x-model="item.name" placeholder="Client name" class="form-input" required>
                                <input type="text" :name="'testimonials[' + idx + '][role]'" x-model="item.role" placeholder="Role / Title" class="form-input">
                                <input type="text" :name="'testimonials[' + idx + '][company]'" x-model="item.company" placeholder="Company" class="form-input">
                            </div>
                        </div>
                    </template>
                </div>

                <div class="pt-5 border-t border-[#E4E4E7] space-y-5">
                    <input type="hidden" name="studio_cms_mounted" value="1">
                    <div>
                        <h4 class="text-[14px] font-semibold text-[#111114]">Behind The Creation / Newsroom Section</h4>
                        <p class="text-[12px] text-[#52525B] mt-0.5">Manage every headline, story paragraph, highlight fact, team roster, image, caption, and visibility toggle in the Behind the Creation / Newsroom section.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="form-label">Section kicker</label>
                            <input type="text" name="site_studio_kicker" value="{{ old('site_studio_kicker', $site['site_studio_kicker']) }}" placeholder="e.g. Behind The Creation" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Headline line 1</label>
                            <input type="text" name="site_studio_title_1" value="{{ old('site_studio_title_1', $site['site_studio_title_1']) }}" class="form-input uppercase" required>
                        </div>
                        <div>
                            <label class="form-label">Headline line 2</label>
                            <input type="text" name="site_studio_title_2" value="{{ old('site_studio_title_2', $site['site_studio_title_2']) }}" class="form-input uppercase" required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Section lead summary</label>
                        <textarea name="site_studio_intro" rows="2" class="form-input" required>{{ old('site_studio_intro', $site['site_studio_intro']) }}</textarea>
                    </div>

                    <div>
                        <label class="form-label">Behind-the-scenes story copy (optional)</label>
                        <textarea name="site_studio_body" rows="3" class="form-input" placeholder="Share deeper editorial process, equipment notes, or newsroom standards...">{{ old('site_studio_body', $site['site_studio_body']) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="form-label">Action button label (optional)</label>
                            <input type="text" name="site_studio_cta_label" value="{{ old('site_studio_cta_label', $site['site_studio_cta_label']) }}" placeholder="e.g. Explore news & guides" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Action button URL</label>
                            <input type="text" name="site_studio_cta_url" value="{{ old('site_studio_cta_url', $site['site_studio_cta_url']) }}" placeholder="/blog" class="form-input">
                        </div>
                    </div>

                    <!-- Highlight Cards Repeater -->
                    <div class="space-y-3 pt-2 border-t border-[#E4E4E7]">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-[13px] font-semibold text-[#111114] block">Behind-the-Creation Highlights</span>
                                <span class="text-[12px] text-[#52525B]">Structured editorial or production notes shown below the newsroom narrative.</span>
                            </div>
                            <button type="button" @click="addStudioHighlight()" class="btn-base btn-secondary btn-sm shrink-0">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Add highlight</span>
                            </button>
                        </div>

                        <template x-for="(hl, hIdx) in studioHighlights" :key="hIdx">
                            <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] bg-[#F7F7F8] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                <div class="sm:col-span-4">
                                    <label class="text-[11px] font-medium text-[#52525B] block mb-1">Label</label>
                                    <input type="text" :name="'studio_highlights[' + hIdx + '][label]'" x-model="hl.label" placeholder="e.g. Editorial Desk" class="form-input !py-2">
                                </div>
                                <div class="sm:col-span-7">
                                    <label class="text-[11px] font-medium text-[#52525B] block mb-1">Detail</label>
                                    <input type="text" :name="'studio_highlights[' + hIdx + '][value]'" x-model="hl.value" placeholder="Daily reporting & explainers" class="form-input !py-2">
                                </div>
                                <div class="sm:col-span-1 text-right">
                                    <button type="button" @click="studioHighlights.splice(hIdx, 1)" class="text-[12px] text-[#DC2626] hover:underline font-medium">Remove</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Team & Journal Headings + Visibility -->
                    <div class="space-y-4 pt-2 border-t border-[#E4E4E7]">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="form-label">Team panel heading</label>
                                <input type="text" name="site_studio_team_title" value="{{ old('site_studio_team_title', $site['site_studio_team_title']) }}" class="form-input uppercase" required>
                            </div>
                            <div>
                                <label class="form-label">Journal panel heading</label>
                                <input type="text" name="site_studio_journal_title" value="{{ old('site_studio_journal_title', $site['site_studio_journal_title']) }}" class="form-input uppercase" required>
                            </div>
                            <div>
                                <label class="form-label">Journal link label</label>
                                <input type="text" name="site_studio_journal_cta" value="{{ old('site_studio_journal_cta', $site['site_studio_journal_cta']) }}" class="form-input" required>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-6">
                            <label class="inline-flex items-center gap-2 text-[13px] font-medium text-[#111114] cursor-pointer">
                                <input type="checkbox" name="site_studio_show_team" value="1" {{ old('site_studio_show_team', $site['site_studio_show_team'] ?? '1') ? 'checked' : '' }} class="w-4 h-4 rounded-[4px] accent-[#111114]">
                                <span>Show team roster panel</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-[13px] font-medium text-[#111114] cursor-pointer">
                                <input type="checkbox" name="site_studio_show_journal" value="1" {{ old('site_studio_show_journal', $site['site_studio_show_journal'] ?? '1') ? 'checked' : '' }} class="w-4 h-4 rounded-[4px] accent-[#111114]">
                                <span>Show latest articles feed</span>
                            </label>
                        </div>
                    </div>

                    <!-- Curated Team Members Override -->
                    <div class="space-y-3 pt-2 border-t border-[#E4E4E7]">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-[13px] font-semibold text-[#111114] block">Custom Editorial / Studio Team Members (Optional)</span>
                                <span class="text-[12px] text-[#52525B]">Leave empty to list active staff profiles automatically, or add curated members below.</span>
                            </div>
                            <button type="button" @click="addStudioMember()" class="btn-base btn-secondary btn-sm shrink-0">
                                <i data-lucide="plus" class="w-4 h-4"></i>
                                <span>Add member</span>
                            </button>
                        </div>

                        <template x-for="(member, mIdx) in studioTeamMembers" :key="mIdx">
                            <div class="p-3.5 rounded-[10px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[12px] font-semibold text-[#111114]" x-text="'Team Member #' + (mIdx + 1)"></span>
                                    <button type="button" @click="studioTeamMembers.splice(mIdx, 1)" class="text-[12px] text-[#DC2626] hover:underline font-medium">Remove</button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <input type="text" :name="'studio_team_members[' + mIdx + '][name]'" x-model="member.name" placeholder="Name" class="form-input !py-2">
                                    <input type="text" :name="'studio_team_members[' + mIdx + '][role]'" x-model="member.role" placeholder="Role / Desk (e.g. Managing Editor)" class="form-input !py-2">
                                    <input type="text" :name="'studio_team_members[' + mIdx + '][avatar_url]'" x-model="member.avatar_url" placeholder="Avatar image URL (optional)" class="form-input !py-2">
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Studio Visuals & Captions -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-[#E4E4E7]">
                        <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                            <label class="form-label !mb-0">Main studio / newsroom image</label>
                            <select name="site_studio_main_image" class="form-input !text-[13px]">
                                <option value="">Default Studio Rig Photo</option>
                                @foreach($imageAssets as $img)
                                    <option value="{{ $img->url }}" {{ old('site_studio_main_image', $site['site_studio_main_image']) === $img->url ? 'selected' : '' }}>
                                        {{ $img->original_name }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="file" name="site_studio_main_image_file" data-chunk-url-target="site_studio_main_image" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                            <div>
                                <label class="text-[11px] font-medium text-[#52525B] block mb-1">Main image caption (optional)</label>
                                <input type="text" name="site_studio_main_caption" value="{{ old('site_studio_main_caption', $site['site_studio_main_caption']) }}" class="form-input !py-1.5 !text-[12px]">
                            </div>
                        </div>
                        <div class="p-4 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-3">
                            <label class="form-label !mb-0">Overlapping corner frame</label>
                            <select name="site_studio_overlap_image" class="form-input !text-[13px]">
                                <option value="">Auto from Media Library</option>
                                @foreach($imageAssets as $img)
                                    <option value="{{ $img->url }}" {{ old('site_studio_overlap_image', $site['site_studio_overlap_image']) === $img->url ? 'selected' : '' }}>
                                        {{ $img->original_name }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="file" name="site_studio_overlap_image_file" data-chunk-url-target="site_studio_overlap_image" accept="image/*" class="block w-full text-[12px] text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:font-semibold">
                            <div>
                                <label class="text-[11px] font-medium text-[#52525B] block mb-1">Overlap caption / alt note</label>
                                <input type="text" name="site_studio_overlap_caption" value="{{ old('site_studio_overlap_caption', $site['site_studio_overlap_caption']) }}" class="form-input !py-1.5 !text-[12px]">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB: CONTACT & BRANDS -->
            <div x-show="tab === 'contact'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Brands Strip & Contact Section</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Configure brands shown and the closing call to action.</p>
                </div>

                <div>
                    <label class="form-label">Brands & partner list (comma-separated, optional)</label>
                    <input type="text" name="site_brands_custom_list" value="{{ old('site_brands_custom_list', $site['site_brands_custom_list']) }}" placeholder="Leave blank to pull client names automatically from published Portfolio & Videos" class="form-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">Contact headline line 1</label>
                        <input type="text" name="site_contact_title_1" value="{{ old('site_contact_title_1', $site['site_contact_title_1']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">Contact italic headline line 2</label>
                        <input type="text" name="site_contact_title_2" value="{{ old('site_contact_title_2', $site['site_contact_title_2']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div>
                    <label class="form-label">Contact collaboration message</label>
                    <textarea name="site_contact_body" rows="3" class="form-input" required>{{ old('site_contact_body', $site['site_contact_body']) }}</textarea>
                </div>
            </div>

            <!-- TAB: THEME, BRAND IDENTITY, SUBPAGE HEADERS & FOOTER -->
            <div x-show="tab === 'brand'" x-cloak class="hub-card p-5 sm:p-7 space-y-6">
                <div class="pb-4 border-b border-[#E4E4E7]">
                    <h3 class="text-[16px] font-semibold text-[#111114]">Theme Color, Company Identity & Footer</h3>
                    <p class="text-[13px] text-[#52525B] mt-0.5">Customize the public site canvas background color, global branding, and sub-page banners.</p>
                </div>

                <!-- Frontend Background Color Manager -->
                <div class="p-4 sm:p-5 rounded-[12px] border border-[#E4E4E7] bg-[#F7F7F8] space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h4 class="text-[14px] font-semibold text-[#111114]">Public Frontend Background Color</h4>
                            <p class="text-[12px] text-[#52525B]">Replaces the default canvas color (#F5F500) on the body, header, hero, statistics, studio sections, play badges, and sub-pages while keeping text contrast accessible.</p>
                        </div>
                        <button type="button"
                                @click="setBgColor('#F5F500')"
                                class="text-[12px] font-semibold text-[#111114] underline hover:opacity-75 shrink-0 self-start sm:self-center">
                            Reset default (#F5F500)
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                        <div class="md:col-span-5 flex items-center gap-3">
                            <input type="color"
                                   :value="validBgColor()"
                                   @input="setBgColor($event.target.value)"
                                   aria-label="Pick public frontend background color"
                                   class="w-12 h-11 p-1 rounded-[8px] border border-[#D4D4D8] bg-white cursor-pointer shrink-0">
                            <div class="flex-1 min-w-0">
                                <label class="text-[11px] font-medium text-[#52525B] block mb-1">Hex value</label>
                                <input type="text"
                                       name="site_bg_color"
                                       x-model="siteBgColor"
                                       maxlength="7"
                                       placeholder="#F5F500"
                                       class="form-input uppercase !py-2">
                            </div>
                        </div>

                        <div class="md:col-span-7">
                            <div class="rounded-[10px] border px-4 py-3 flex items-center justify-between gap-4 transition-colors"
                                 :style="{ backgroundColor: validBgColor(), color: contrastInk(), borderColor: contrastInk() === '#FFFFFF' ? 'rgba(255,255,255,0.22)' : 'rgba(8,8,8,0.18)' }">
                                <div class="min-w-0">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide opacity-75 block">Live Canvas Preview</span>
                                    <span class="font-display text-[22px] leading-none tracking-wide uppercase truncate block">WE CREATE STORIES</span>
                                </div>
                                <span class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wide shrink-0"
                                      :style="{ backgroundColor: contrastInk(), color: validBgColor() }">
                                    Primary CTA
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-[12px] font-medium text-[#52525B] mr-1">Presets:</span>
                        <template x-for="preset in bgPresets" :key="preset.hex">
                            <button type="button"
                                    @click="setBgColor(preset.hex)"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[8px] border text-[12px] font-medium bg-white transition-colors"
                                    :class="validBgColor() === preset.hex ? 'border-[#111114] text-[#111114] font-semibold' : 'border-[#E4E4E7] text-[#52525B] hover:border-[#111114]'">
                                <span class="w-3.5 h-3.5 rounded-full border border-black/15 shrink-0" :style="{ backgroundColor: preset.hex }"></span>
                                <span x-text="preset.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">Header brand mark</label>
                        <input type="text" name="app_name" value="{{ old('app_name', $site['app_name']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Company full name</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $site['company_name']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Contact email</label>
                        <input type="email" name="company_email" value="{{ old('company_email', $site['company_email']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">Footer tagline</label>
                        <input type="text" name="site_footer_tagline" value="{{ old('site_footer_tagline', $site['site_footer_tagline']) }}" class="form-input" required>
                    </div>
                    <div>
                        <label class="form-label">Copyright notice</label>
                        <input type="text" name="site_footer_copyright" value="{{ old('site_footer_copyright', $site['site_footer_copyright']) }}" class="form-input" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-4 border-t border-[#E4E4E7]">
                    <div>
                        <label class="form-label">/work page main word</label>
                        <input type="text" name="site_work_title_main" value="{{ old('site_work_title_main', $site['site_work_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">/work italic accent</label>
                        <input type="text" name="site_work_title_accent" value="{{ old('site_work_title_accent', $site['site_work_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                    <div class="hidden lg:block"></div>
                    <div>
                        <label class="form-label">/videos page main word</label>
                        <input type="text" name="site_videos_title_main" value="{{ old('site_videos_title_main', $site['site_videos_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">/videos italic accent</label>
                        <input type="text" name="site_videos_title_accent" value="{{ old('site_videos_title_accent', $site['site_videos_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                    <div class="hidden lg:block"></div>
                    <div>
                        <label class="form-label">/blog page main word</label>
                        <input type="text" name="site_journal_title_main" value="{{ old('site_journal_title_main', $site['site_journal_title_main']) }}" class="form-input uppercase" required>
                    </div>
                    <div>
                        <label class="form-label">/blog italic accent</label>
                        <input type="text" name="site_journal_title_accent" value="{{ old('site_journal_title_accent', $site['site_journal_title_accent']) }}" class="form-input uppercase" required>
                    </div>
                </div>

                <div class="p-4 rounded-[12px] bg-[#F4F4F5] border border-[#E4E4E7] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="text-[13px] font-semibold text-[#111114]">Privacy Policy &amp; Terms &amp; Conditions</p>
                        <p class="text-[12px] text-[#52525B]">Edit legal entity details, compliance text, effective dates, versions, and visibility in the dedicated Legal CMS.</p>
                    </div>
                    <a href="{{ route('manage.legal.edit') }}" class="btn-base btn-dark btn-sm shrink-0">
                        <i data-lucide="scale" class="w-3.5 h-3.5"></i>
                        <span>Manage Legal &amp; Policies</span>
                    </a>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('public.home') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary">Preview live homepage</a>
                <button type="submit" class="btn-base btn-primary btn-lg">Save & publish changes</button>
            </div>
        </div>
    </form>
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
            services: @json(old('services', $site['site_services'])),
            processStages: @json(old('process_stages', $site['site_process_stages'])),
            testimonials: @json(old('testimonials', $site['client_testimonials'])),
            studioHighlights: @json(old('studio_highlights', $site['studio_highlights'] ?? [])),
            studioTeamMembers: @json(old('studio_team_members', $site['studio_team_members'] ?? [])),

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
