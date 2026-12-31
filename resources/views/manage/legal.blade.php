@extends('layouts.app')

@section('title', 'Legal & Policy CMS')
@section('page_title', 'Legal & Policies')

@section('content')
@php
    $activeTab = request('tab', old('active_tab', 'privacy'));
    if (!in_array($activeTab, ['privacy', 'terms'], true)) {
        $activeTab = 'privacy';
    }
@endphp

<div class="space-y-6"
     x-data="legalCmsEditor({
        initialTab: @js($activeTab),
        previewUrl: @js(route('manage.legal.preview')),
        csrfToken: @js(csrf_token()),
     })">

    <x-ui.page-header title="Legal & compliance CMS"
                      description="Manage your public Privacy Policy and Terms & Conditions formatted for OAuth app verification.">
        <x-slot:actions>
            <a href="{{ route('public.privacy') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>Live Privacy</span>
            </a>
            <a href="{{ route('public.terms') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>Live Terms</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <form action="{{ route('manage.legal.update') }}" method="POST" class="space-y-6" data-single-submit>
        @csrf
        @method('PUT')
        <input type="hidden" name="active_tab" :value="tab">

        <!-- Legal Entity & Jurisdiction Details -->
        <div class="hub-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 border-b border-[#E5E7F0] dark:border-[#26262C]">
                <div>
                    <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Verified operator identity</h2>
                    <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">Dynamic tokens (@{{company_name}}, @{{domain}}, @{{email}}, @{{jurisdiction}}) sync automatically across both documents.</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-[6px] bg-[#ECFDF5] dark:bg-[#06281D] text-[#00865A] dark:text-[#34D399] text-[11.5px] font-medium border border-[#A7F3D0] dark:border-[#0E4A35] shrink-0">
                    OAuth review ready
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="legal_entity_name" class="form-label">Legal entity name</label>
                    <input id="legal_entity_name" type="text" name="legal_entity_name" x-model="entityName" value="{{ old('legal_entity_name', $site['legal_entity_name']) }}" class="form-input" required>
                </div>
                <div>
                    <label for="legal_domain" class="form-label">Application domain</label>
                    <input id="legal_domain" type="url" name="legal_domain" x-model="legalDomain" value="{{ old('legal_domain', $site['legal_domain']) }}" class="form-input font-mono text-[12.5px]" required>
                </div>
                <div>
                    <label for="legal_contact_email" class="form-label">Privacy &amp; legal email</label>
                    <input id="legal_contact_email" type="email" name="legal_contact_email" x-model="legalEmail" value="{{ old('legal_contact_email', $site['legal_contact_email']) }}" class="form-input" required>
                </div>
                <div>
                    <label for="legal_dpo_name" class="form-label">Data protection / grievance officer</label>
                    <input id="legal_dpo_name" type="text" name="legal_dpo_name" x-model="dpoName" value="{{ old('legal_dpo_name', $site['legal_dpo_name']) }}" class="form-input" required>
                </div>
                <div class="sm:col-span-2">
                    <label for="legal_jurisdiction" class="form-label">Governing law &amp; jurisdiction</label>
                    <input id="legal_jurisdiction" type="text" name="legal_jurisdiction" x-model="jurisdiction" value="{{ old('legal_jurisdiction', $site['legal_jurisdiction']) }}" class="form-input" required>
                </div>
            </div>
        </div>

        <!-- 2-Pane Document Editor -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <aside class="lg:col-span-3 space-y-4 lg:sticky lg:top-20">
                <div class="hub-card p-2 flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar">
                    <button type="button"
                            @click="tab = 'privacy'; previewMode = false"
                            class="flex items-center justify-between gap-2 px-3 py-2 min-h-[38px] rounded-[8px] text-[13px] font-medium whitespace-nowrap text-left transition-colors border shrink-0"
                            :class="tab === 'privacy' ? 'bg-primary-soft dark:bg-primary-soft text-primary dark:text-primary-dark-text border-primary-border dark:border-primary-border' : 'border-transparent text-[#5D6078] dark:text-[#A1A1B5] hover:bg-[#F9F9FE] dark:hover:bg-[#121216] hover:text-[#1D1E2C]'">
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="shield" class="w-4 h-4 shrink-0" />
                            <span>Privacy Policy</span>
                        </span>
                        <span class="text-[11px] font-mono px-2 py-0.5 rounded-[5px]"
                              :class="tab === 'privacy' ? 'bg-primary text-[var(--color-on-primary)]' : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1B5]'">
                            {{ $privacyDoc['version'] }}
                        </span>
                    </button>

                    <button type="button"
                            @click="tab = 'terms'; previewMode = false"
                            class="flex items-center justify-between gap-2 px-3 py-2 min-h-[38px] rounded-[8px] text-[13px] font-medium whitespace-nowrap text-left transition-colors border shrink-0"
                            :class="tab === 'terms' ? 'bg-primary-soft dark:bg-primary-soft text-primary dark:text-primary-dark-text border-primary-border dark:border-primary-border' : 'border-transparent text-[#5D6078] dark:text-[#A1A1B5] hover:bg-[#F9F9FE] dark:hover:bg-[#121216] hover:text-[#1D1E2C]'">
                        <span class="flex items-center gap-2">
                            <x-ui.icon name="scale" class="w-4 h-4 shrink-0" />
                            <span>Terms &amp; Conditions</span>
                        </span>
                        <span class="text-[11px] font-mono px-2 py-0.5 rounded-[5px]"
                              :class="tab === 'terms' ? 'bg-primary text-[var(--color-on-primary)]' : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1B5]'">
                            {{ $termsDoc['version'] }}
                        </span>
                    </button>
                </div>

                <!-- Verification Endpoints Copy Box -->
                <div class="hub-card p-4 space-y-3 bg-[#F9F9FE] dark:bg-[#121216]">
                    <div class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">OAuth submission URLs</div>
                    <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5] leading-snug">Copy links for Google Cloud Consent Screen, Meta Review, LinkedIn, and TikTok verification.</p>

                    @foreach([
                        ['label' => 'Homepage URI', 'url' => url('/')],
                        ['label' => 'Privacy Policy URI', 'url' => url('/privacy-policy')],
                        ['label' => 'Terms of Service URI', 'url' => url('/terms-and-conditions')],
                    ] as $endpoint)
                        <div class="space-y-1">
                            <span class="text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1B5]">{{ $endpoint['label'] }}</span>
                            <div class="flex items-center gap-1.5">
                                <code class="flex-1 px-2.5 py-1.5 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-mono text-[11.5px] text-[#1D1E2C] dark:text-[#F4F5FF] truncate">{{ $endpoint['url'] }}</code>
                                <button type="button"
                                        @click="copyUrl('{{ $endpoint['url'] }}')"
                                        class="btn-icon w-8 h-8"
                                        aria-label="Copy {{ $endpoint['label'] }}">
                                    <x-ui.icon name="copy" class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </aside>

            <div class="lg:col-span-9 space-y-6 min-w-0">

                <!-- PANEL: PRIVACY POLICY -->
                <div x-show="tab === 'privacy'" class="hub-card p-5 sm:p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                        <div>
                            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Privacy Policy document</h2>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">Covers GDPR, DPDP Act 2023, encrypted OAuth tokens, R2 cleanup &amp; Meta deletion.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2.5 text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] cursor-pointer">
                                <span class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" name="legal_privacy_enabled" value="1"
                                           {{ old('legal_privacy_enabled', $site['legal_privacy_enabled']) == '1' ? 'checked' : '' }}
                                           class="peer sr-only">
                                    <span class="w-9 h-5 rounded-full bg-[#D1D5DB] dark:bg-[#26262C] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                                </span>
                                <span>Publicly visible</span>
                            </label>

                            <button type="submit" form="reset-privacy-form" class="btn-base btn-secondary btn-sm">
                                <x-ui.icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                <span>Restore default</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="lg:col-span-2">
                            <label for="legal_privacy_title" class="form-label">Page title</label>
                            <input id="legal_privacy_title" type="text" name="legal_privacy_title" value="{{ old('legal_privacy_title', $site['legal_privacy_title']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_privacy_effective_date" class="form-label">Effective date</label>
                            <input id="legal_privacy_effective_date" type="text" name="legal_privacy_effective_date" value="{{ old('legal_privacy_effective_date', $site['legal_privacy_effective_date']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_privacy_version" class="form-label">Version</label>
                            <input id="legal_privacy_version" type="text" name="legal_privacy_version" value="{{ old('legal_privacy_version', $site['legal_privacy_version']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="legal_privacy_badge" class="form-label">Compliance badge</label>
                            <input id="legal_privacy_badge" type="text" name="legal_privacy_badge" value="{{ old('legal_privacy_badge', $site['legal_privacy_badge']) }}" class="form-input">
                        </div>
                        <div>
                            <label for="legal_privacy_subtitle" class="form-label">Summary lead statement</label>
                            <input id="legal_privacy_subtitle" type="text" name="legal_privacy_subtitle" value="{{ old('legal_privacy_subtitle', $site['legal_privacy_subtitle']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="legal_privacy_body" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">Policy document source (HTML or paragraphs)</label>
                            <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C]">
                                <button type="button" @click="previewMode = false"
                                        class="px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors"
                                        :class="!previewMode ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">HTML Editor</button>
                                <button type="button" @click="loadPreview('privacy')"
                                        class="px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors"
                                        :class="previewMode ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">
                                    <span x-text="previewLoading ? 'Rendering...' : 'Sanitized Preview'">Sanitized Preview</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="!previewMode" class="space-y-2.5">
                            <div class="flex flex-wrap gap-1.5 p-2 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[12px]">
                                <button type="button" @click="insertTag('privacy', '<h2>', '</h2>')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">H2 Section</button>
                                <button type="button" @click="insertTag('privacy', '<h3>', '</h3>')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">H3 Subsection</button>
                                <button type="button" @click="insertTag('privacy', '<strong>', '</strong>')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Bold</button>
                                <button type="button" @click="insertBlock('privacy', '\n<ul>\n<li>Point one</li>\n<li>Point two</li>\n</ul>\n')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Bullet list</button>
                                <button type="button" @click="insertBlock('privacy', '\n<div class=&quot;editorial-callout&quot;>\n<p><strong>Compliance Notice:</strong> Highlight key legal obligations here.</p>\n</div>\n')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Callout</button>
                                <button type="button" @click="insertBlock('privacy', '&lt;a href=&quot;mailto:@{{email}}&quot;&gt;@{{email}}&lt;/a&gt;')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Email link</button>
                                <button type="button" @click="insertBlock('privacy', '@{{company_name}}')" class="px-2.5 py-1 rounded-[6px] bg-primary-soft dark:bg-primary-soft border border-primary-border dark:border-primary-border font-mono text-[11px] font-medium text-primary dark:text-primary-dark-text">@{{company_name}}</button>
                            </div>
                            <textarea id="legal_privacy_body" x-ref="privacyEditor" name="legal_privacy_body" rows="18" class="form-input !h-auto py-3 font-mono text-[12.5px] leading-relaxed" required>{{ old('legal_privacy_body', $site['legal_privacy_body']) }}</textarea>
                        </div>

                        <div x-show="previewMode" x-cloak class="p-6 rounded-[8px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] space-y-4">
                            <div class="flex items-center justify-between text-[12px] text-[#5D6078] dark:text-[#A1A1B5] pb-2.5 border-b border-[#E5E7F0] dark:border-[#26262C]">
                                <span>Sanitized live rendering preview</span>
                                <span x-text="previewMeta"></span>
                            </div>
                            <div class="prose max-w-none text-[14px] text-[#1D1E2C] dark:text-[#F4F5FF] space-y-3" x-html="previewHtml"></div>
                        </div>
                    </div>
                </div>

                <!-- PANEL: TERMS & CONDITIONS -->
                <div x-show="tab === 'terms'" x-cloak class="hub-card p-5 sm:p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E5E7F0] dark:border-[#26262C]">
                        <div>
                            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">Terms &amp; Conditions document</h2>
                            <p class="text-[12px] text-[#5D6078] dark:text-[#A1A1B5]">Covers intellectual property, API usage terms, security rules &amp; limitation of liability.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2.5 text-[12.5px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] cursor-pointer">
                                <span class="relative inline-flex items-center shrink-0">
                                    <input type="checkbox" name="legal_terms_enabled" value="1"
                                           {{ old('legal_terms_enabled', $site['legal_terms_enabled']) == '1' ? 'checked' : '' }}
                                           class="peer sr-only">
                                    <span class="w-9 h-5 rounded-full bg-[#D1D5DB] dark:bg-[#26262C] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                                </span>
                                <span>Publicly visible</span>
                            </label>

                            <button type="submit" form="reset-terms-form" class="btn-base btn-secondary btn-sm">
                                <x-ui.icon name="rotate-ccw" class="w-3.5 h-3.5" />
                                <span>Restore default</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="lg:col-span-2">
                            <label for="legal_terms_title" class="form-label">Page title</label>
                            <input id="legal_terms_title" type="text" name="legal_terms_title" value="{{ old('legal_terms_title', $site['legal_terms_title']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_terms_effective_date" class="form-label">Effective date</label>
                            <input id="legal_terms_effective_date" type="text" name="legal_terms_effective_date" value="{{ old('legal_terms_effective_date', $site['legal_terms_effective_date']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_terms_version" class="form-label">Version</label>
                            <input id="legal_terms_version" type="text" name="legal_terms_version" value="{{ old('legal_terms_version', $site['legal_terms_version']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="legal_terms_badge" class="form-label">Compliance badge</label>
                            <input id="legal_terms_badge" type="text" name="legal_terms_badge" value="{{ old('legal_terms_badge', $site['legal_terms_badge']) }}" class="form-input">
                        </div>
                        <div>
                            <label for="legal_terms_subtitle" class="form-label">Summary lead statement</label>
                            <input id="legal_terms_subtitle" type="text" name="legal_terms_subtitle" value="{{ old('legal_terms_subtitle', $site['legal_terms_subtitle']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="legal_terms_body" class="text-[12px] font-medium text-[#1D1E2C] dark:text-[#F4F5FF]">Terms document source (HTML or paragraphs)</label>
                            <div data-tab-glide="segmented" class="inline-flex p-1 rounded-[8px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C]">
                                <button type="button" @click="previewMode = false"
                                        class="px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors"
                                        :class="!previewMode ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">HTML Editor</button>
                                <button type="button" @click="loadPreview('terms')"
                                        class="px-3 py-1 rounded-[6px] text-[12px] font-medium transition-colors"
                                        :class="previewMode ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text' : 'text-[#5D6078] dark:text-[#A1A1B5]'">
                                    <span x-text="previewLoading ? 'Rendering...' : 'Sanitized Preview'">Sanitized Preview</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="!previewMode" class="space-y-2.5">
                            <div class="flex flex-wrap gap-1.5 p-2 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[12px]">
                                <button type="button" @click="insertTag('terms', '<h2>', '</h2>')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">H2 Section</button>
                                <button type="button" @click="insertTag('terms', '<h3>', '</h3>')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">H3 Subsection</button>
                                <button type="button" @click="insertTag('terms', '<strong>', '</strong>')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Bold</button>
                                <button type="button" @click="insertBlock('terms', '\n<ul>\n<li>Clause one</li>\n<li>Clause two</li>\n</ul>\n')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Bullet list</button>
                                <button type="button" @click="insertBlock('terms', '\n<div class=&quot;editorial-callout&quot;>\n<p><strong>Important Legal Notice:</strong> Highlight governing terms cleanly.</p>\n</div>\n')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Callout</button>
                                <button type="button" @click="insertBlock('terms', '&lt;a href=&quot;mailto:@{{email}}&quot;&gt;@{{email}}&lt;/a&gt;')" class="px-2.5 py-1 rounded-[6px] bg-white dark:bg-[#0B0B0D] border border-[#E5E7F0] dark:border-[#26262C] font-medium text-[#1D1E2C] dark:text-[#F4F5FF] hover:border-primary">Email link</button>
                                <button type="button" @click="insertBlock('terms', '@{{jurisdiction}}')" class="px-2.5 py-1 rounded-[6px] bg-primary-soft dark:bg-primary-soft border border-primary-border dark:border-primary-border font-mono text-[11px] font-medium text-primary dark:text-primary-dark-text">@{{jurisdiction}}</button>
                            </div>
                            <textarea id="legal_terms_body" x-ref="termsEditor" name="legal_terms_body" rows="18" class="form-input !h-auto py-3 font-mono text-[12.5px] leading-relaxed" required>{{ old('legal_terms_body', $site['legal_terms_body']) }}</textarea>
                        </div>

                        <div x-show="previewMode" x-cloak class="p-6 rounded-[8px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] space-y-4">
                            <div class="flex items-center justify-between text-[12px] text-[#5D6078] dark:text-[#A1A1B5] pb-2.5 border-b border-[#E5E7F0] dark:border-[#26262C]">
                                <span>Sanitized live rendering preview</span>
                                <span x-text="previewMeta"></span>
                            </div>
                            <div class="prose max-w-none text-[14px] text-[#1D1E2C] dark:text-[#F4F5FF] space-y-3" x-html="previewHtml"></div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('manage.site.edit') }}" class="btn-base btn-secondary btn-md">Back to Website Content</a>
                    <button type="submit" class="btn-base btn-primary btn-lg">Save &amp; publish legal pages</button>
                </div>
            </div>
        </div>
    </form>

    <form id="reset-privacy-form" action="{{ route('manage.legal.reset', 'privacy') }}" method="POST"
          data-confirm="Restore Privacy Policy to the default compliance template? Any unsaved edits will be lost."
          data-confirm-title="Restore Privacy Policy template">
        @csrf
    </form>

    <form id="reset-terms-form" action="{{ route('manage.legal.reset', 'terms') }}" method="POST"
          data-confirm="Restore Terms & Conditions to the default template? Any unsaved edits will be lost."
          data-confirm-title="Restore Terms template">
        @csrf
    </form>
</div>
@endsection

@push('scripts')
<script>
    function legalCmsEditor(config) {
        return {
            tab: config.initialTab || 'privacy',
            previewUrl: config.previewUrl,
            csrfToken: config.csrfToken,
            entityName: @json(old('legal_entity_name', $site['legal_entity_name'])),
            legalDomain: @json(old('legal_domain', $site['legal_domain'])),
            legalEmail: @json(old('legal_contact_email', $site['legal_contact_email'])),
            dpoName: @json(old('legal_dpo_name', $site['legal_dpo_name'])),
            jurisdiction: @json(old('legal_jurisdiction', $site['legal_jurisdiction'])),
            previewMode: false,
            previewLoading: false,
            previewHtml: '',
            previewMeta: '',

            copyUrl(url) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(url).then(() => {
                        window.AppToast?.show('URL copied to clipboard.', 'success');
                    });
                }
            },

            getEditor(doc) {
                return doc === 'terms' ? this.$refs.termsEditor : this.$refs.privacyEditor;
            },

            insertTag(doc, openTag, closeTag) {
                const el = this.getEditor(doc);
                if (!el) return;
                const start = el.selectionStart || 0;
                const end = el.selectionEnd || 0;
                const selected = el.value.slice(start, end) || 'Section Heading';
                const inserted = openTag + selected + closeTag;
                el.value = el.value.slice(0, start) + inserted + el.value.slice(end);
                el.focus();
                el.selectionStart = start + openTag.length;
                el.selectionEnd = start + openTag.length + selected.length;
            },

            insertBlock(doc, text) {
                const el = this.getEditor(doc);
                if (!el) return;
                const start = el.selectionStart || 0;
                const end = el.selectionEnd || 0;
                el.value = el.value.slice(0, start) + text + el.value.slice(end);
                el.focus();
                el.selectionStart = el.selectionEnd = start + text.length;
            },

            async loadPreview(doc) {
                const el = this.getEditor(doc);
                if (!el) return;
                this.previewMode = true;
                this.previewLoading = true;
                this.previewHtml = '<p class="text-[#5D6078]">Generating sanitized preview...</p>';
                this.previewMeta = '';

                try {
                    const res = await fetch(this.previewUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({
                            body: el.value,
                            entity_name: this.entityName,
                            domain: this.legalDomain,
                            email: this.legalEmail,
                            dpo_name: this.dpoName,
                            jurisdiction: this.jurisdiction,
                        }),
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.previewHtml = data.html || '<p>No content entered yet.</p>';
                        const tocCount = Array.isArray(data.headings) ? data.headings.length : 0;
                        this.previewMeta = `${tocCount} TOC sections · ~${data.reading_minutes || 1} min read`;
                    } else {
                        this.previewHtml = '<p class="text-[#D92D20]">Unable to render preview.</p>';
                    }
                } catch (e) {
                    this.previewHtml = '<p class="text-[#D92D20]">Network error rendering preview.</p>';
                } finally {
                    this.previewLoading = false;
                }
            }
        };
    }
</script>
@endpush
