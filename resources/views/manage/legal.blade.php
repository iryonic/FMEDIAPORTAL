@extends('layouts.app')

@section('title', 'Legal & Policy Pages CMS')
@section('page-title', 'Legal & Policies CMS')
@section('page-subtitle', 'Author, format, preview, and publish your Privacy Policy and Terms & Conditions')

@section('content')
@php
    $activeTab = request('tab', old('active_tab', 'privacy'));
    if (!in_array($activeTab, ['privacy', 'terms'], true)) {
        $activeTab = 'privacy';
    }
@endphp

<div x-data="legalCmsEditor({
        initialTab: @js($activeTab),
        previewUrl: @js(route('manage.legal.preview')),
        csrfToken: @js(csrf_token())
     })"
     class="space-y-6">

    <!-- Top Action Bar -->
    <div class="hub-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-0.5">
            <h2 class="text-[16px] font-semibold text-[#111114]">Legal &amp; Compliance Pages CMS</h2>
            <p class="text-[13px] text-[#52525B]">
                Manage live public legal documentation required for Meta/Google OAuth compliance, reader rights, and editorial licensing.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('public.privacy') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Live Privacy Policy</span>
            </a>
            <a href="{{ route('public.terms') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                <span>Live Terms</span>
            </a>
            <button type="submit" form="legal-cms-form" class="btn-base btn-primary btn-sm">
                <i data-lucide="save" class="w-3.5 h-3.5"></i>
                <span>Save &amp; publish</span>
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="hub-card p-4 border-[#DC2626] bg-[#FEF2F2] text-[#991B1B] text-[13px] space-y-1">
            <p class="font-semibold">Please fix the following before publishing legal pages:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="legal-cms-form"
          action="{{ route('manage.legal.update') }}"
          method="POST"
          class="space-y-6"
          data-single-submit>
        @csrf
        @method('PUT')
        <input type="hidden" name="active_tab" :value="tab">

        <!-- Legal Entity & Global Compliance Identity -->
        <div class="hub-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3.5 border-b border-[#E4E4E7]">
                <div>
                    <h3 class="text-[15px] font-semibold text-[#111114]">Legal Entity &amp; Compliance Desk Profile</h3>
                    <p class="text-[12px] text-[#52525B]">
                        Shared across both pages and inserted automatically wherever dynamic tokens
                        <code class="px-1 py-0.5 rounded bg-[#F4F4F5]">@{{company_name}}</code>,
                        <code class="px-1 py-0.5 rounded bg-[#F4F4F5]">@{{domain}}</code>,
                        <code class="px-1 py-0.5 rounded bg-[#F4F4F5]">@{{email}}</code>,
                        or <code class="px-1 py-0.5 rounded bg-[#F4F4F5]">@{{jurisdiction}}</code> are used.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="legal_entity_name" class="form-label">Registered Legal Entity Name</label>
                    <input id="legal_entity_name"
                           type="text"
                           name="legal_entity_name"
                           x-model="entityName"
                           value="{{ old('legal_entity_name', $site['legal_entity_name']) }}"
                           class="form-input"
                           required>
                </div>

                <div>
                    <label for="legal_domain" class="form-label">Official Website URL</label>
                    <input id="legal_domain"
                           type="url"
                           name="legal_domain"
                           x-model="legalDomain"
                           value="{{ old('legal_domain', $site['legal_domain']) }}"
                           class="form-input font-mono text-[13px]"
                           required>
                </div>

                <div>
                    <label for="legal_contact_email" class="form-label">Privacy &amp; Compliance Email</label>
                    <input id="legal_contact_email"
                           type="email"
                           name="legal_contact_email"
                           x-model="legalEmail"
                           value="{{ old('legal_contact_email', $site['legal_contact_email']) }}"
                           class="form-input"
                           required>
                </div>

                <div>
                    <label for="legal_dpo_name" class="form-label">Compliance / DPO Designation</label>
                    <input id="legal_dpo_name"
                           type="text"
                           name="legal_dpo_name"
                           x-model="dpoName"
                           value="{{ old('legal_dpo_name', $site['legal_dpo_name']) }}"
                           class="form-input"
                           required>
                </div>

                <div class="md:col-span-2">
                    <label for="legal_jurisdiction" class="form-label">Governing Law &amp; Jurisdiction</label>
                    <input id="legal_jurisdiction"
                           type="text"
                           name="legal_jurisdiction"
                           x-model="jurisdiction"
                           value="{{ old('legal_jurisdiction', $site['legal_jurisdiction']) }}"
                           class="form-input"
                           required>
                </div>
            </div>
        </div>

        <!-- Document Switcher -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <aside class="lg:col-span-3 space-y-3 lg:sticky lg:top-20">
                <div class="hub-card p-2.5 flex lg:flex-col gap-1.5 overflow-x-auto">
                    <button type="button"
                            @click="tab = 'privacy'; previewMode = false"
                            class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-[9px] text-[13px] font-medium whitespace-nowrap text-left transition-colors"
                            :class="tab === 'privacy' ? 'bg-[#111114] text-[#FFD426] font-semibold' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111114]'">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="shield" class="w-4 h-4 shrink-0"></i>
                            <span>Privacy Policy</span>
                        </span>
                        <span class="text-[11px] px-1.5 py-0.5 rounded bg-white/15">{{ $privacyDoc['version'] }}</span>
                    </button>

                    <button type="button"
                            @click="tab = 'terms'; previewMode = false"
                            class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-[9px] text-[13px] font-medium whitespace-nowrap text-left transition-colors"
                            :class="tab === 'terms' ? 'bg-[#111114] text-[#FFD426] font-semibold' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111114]'">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="scale" class="w-4 h-4 shrink-0"></i>
                            <span>Terms &amp; Conditions</span>
                        </span>
                        <span class="text-[11px] px-1.5 py-0.5 rounded bg-white/15">{{ $termsDoc['version'] }}</span>
                    </button>
                </div>

                <!-- Google Cloud / Meta / TikTok OAuth Verification URLs -->
                <div class="hub-card p-4 space-y-2.5 text-[12px]">
                    <p class="font-semibold text-[#111114]">OAuth App Verification URLs</p>
                    <p class="text-[11px] text-[#52525B]">Paste these exact URLs into Google Cloud Consent Screen, Meta App Review, LinkedIn &amp; TikTok portals.</p>
                    <div>
                        <span class="text-[#71717A] block mb-1">Application Homepage URL</span>
                        <code class="block p-2 rounded bg-[#F4F4F5] border border-[#E4E4E7] font-mono text-[11px] break-all select-all">{{ url('/') }}</code>
                    </div>
                    <div>
                        <span class="text-[#71717A] block mb-1">Privacy Policy URL</span>
                        <code class="block p-2 rounded bg-[#F4F4F5] border border-[#E4E4E7] font-mono text-[11px] break-all select-all">{{ url('/privacy-policy') }}</code>
                    </div>
                    <div>
                        <span class="text-[#71717A] block mb-1">Terms of Service URL</span>
                        <code class="block p-2 rounded bg-[#F4F4F5] border border-[#E4E4E7] font-mono text-[11px] break-all select-all">{{ url('/terms-and-conditions') }}</code>
                    </div>
                </div>
            </aside>

            <!-- Document Editor Panels (both remain mounted inside form) -->
            <div class="lg:col-span-9 space-y-6">

                <!-- PANEL: PRIVACY POLICY -->
                <div x-show="tab === 'privacy'" class="hub-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
                        <div>
                            <h3 class="text-[16px] font-semibold text-[#111114]">Privacy Policy Editor</h3>
                            <p class="text-[12px] text-[#52525B]">Includes GDPR, DPDP Act 2023, OAuth token handling, R2 cleanup &amp; Meta Data Deletion clauses.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#111114] cursor-pointer">
                                <input type="checkbox"
                                       name="legal_privacy_enabled"
                                       value="1"
                                       {{ old('legal_privacy_enabled', $site['legal_privacy_enabled']) == '1' ? 'checked' : '' }}
                                       class="rounded border-[#D4D4D8] accent-[#111114]">
                                <span>Published publicly</span>
                            </label>

                            <button type="submit"
                                    form="reset-privacy-form"
                                    class="btn-base btn-ghost btn-sm text-[#52525B]">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Restore default template</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="lg:col-span-2">
                            <label for="legal_privacy_title" class="form-label">Page Title</label>
                            <input id="legal_privacy_title" type="text" name="legal_privacy_title" value="{{ old('legal_privacy_title', $site['legal_privacy_title']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_privacy_effective_date" class="form-label">Effective Date</label>
                            <input id="legal_privacy_effective_date" type="text" name="legal_privacy_effective_date" value="{{ old('legal_privacy_effective_date', $site['legal_privacy_effective_date']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_privacy_version" class="form-label">Version</label>
                            <input id="legal_privacy_version" type="text" name="legal_privacy_version" value="{{ old('legal_privacy_version', $site['legal_privacy_version']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="legal_privacy_badge" class="form-label">Compliance Standard Badge</label>
                            <input id="legal_privacy_badge" type="text" name="legal_privacy_badge" value="{{ old('legal_privacy_badge', $site['legal_privacy_badge']) }}" class="form-input" placeholder="e.g. DPDP Act 2023 • GDPR • Meta Compliant">
                        </div>
                        <div>
                            <label for="legal_privacy_subtitle" class="form-label">Header Summary Statement</label>
                            <input id="legal_privacy_subtitle" type="text" name="legal_privacy_subtitle" value="{{ old('legal_privacy_subtitle', $site['legal_privacy_subtitle']) }}" class="form-input" required>
                        </div>
                    </div>

                    <!-- Formatting Toolbar & Mode Switcher -->
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="legal_privacy_body" class="form-label !mb-0">Policy Document Content (HTML or plain paragraphs)</label>

                            <div class="inline-flex rounded-[8px] border border-[#E4E4E7] p-0.5 bg-[#F4F4F5] text-[12px]">
                                <button type="button"
                                        @click="previewMode = false"
                                        class="px-3 py-1 rounded-[6px] font-medium transition-colors"
                                        :class="!previewMode ? 'bg-white text-[#111114] shadow-2xs' : 'text-[#52525B]'">
                                    HTML Editor
                                </button>
                                <button type="button"
                                        @click="loadPreview('privacy')"
                                        class="px-3 py-1 rounded-[6px] font-medium transition-colors"
                                        :class="previewMode ? 'bg-white text-[#111114] shadow-2xs' : 'text-[#52525B]'">
                                    <span x-text="previewLoading ? 'Rendering...' : 'Sanitized Preview'">Sanitized Preview</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="!previewMode" class="space-y-2">
                            <div class="flex flex-wrap gap-1.5 p-2 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px]">
                                <button type="button" @click="insertTag('privacy', '<h2>', '</h2>')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-semibold hover:border-[#111114]">H2 Section</button>
                                <button type="button" @click="insertTag('privacy', '<h3>', '</h3>')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-semibold hover:border-[#111114]">H3 Subsection</button>
                                <button type="button" @click="insertTag('privacy', '<strong>', '</strong>')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-bold hover:border-[#111114]">Bold</button>
                                <button type="button" @click="insertBlock('privacy', '\n<ul>\n<li>Point one</li>\n<li>Point two</li>\n</ul>\n')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] hover:border-[#111114]">Bullet List</button>
                                <button type="button" @click="insertBlock('privacy', '\n<div class=&quot;editorial-callout&quot;>\n<p><strong>Compliance Notice:</strong> Highlight key legal obligations here.</p>\n</div>\n')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] hover:border-[#111114]">Callout Box</button>
                                <button type="button" @click="insertBlock('privacy', '&lt;a href=&quot;mailto:@{{email}}&quot;&gt;@{{email}}&lt;/a&gt;')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] hover:border-[#111114]">Email Link</button>
                                <button type="button" @click="insertBlock('privacy', '@{{company_name}}')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-mono text-[11px] hover:border-[#111114]">@{{company_name}}</button>
                            </div>

                            <textarea id="legal_privacy_body"
                                      x-ref="privacyEditor"
                                      name="legal_privacy_body"
                                      rows="20"
                                      class="form-input font-mono text-[12.5px] leading-relaxed"
                                      required>{{ old('legal_privacy_body', $site['legal_privacy_body']) }}</textarea>
                        </div>

                        <div x-show="previewMode" x-cloak class="p-6 rounded-[12px] border border-[#E4E4E7] bg-white space-y-4">
                            <div class="flex items-center justify-between text-[12px] text-[#71717A] pb-2 border-b border-[#E4E4E7]">
                                <span>Sanitized live rendering preview</span>
                                <span x-text="previewMeta"></span>
                            </div>
                            <div class="prose max-w-none text-[14px] text-[#111114] space-y-3" x-html="previewHtml"></div>
                        </div>
                    </div>
                </div>

                <!-- PANEL: TERMS & CONDITIONS -->
                <div x-show="tab === 'terms'" x-cloak class="hub-card p-5 sm:p-7 space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E4E4E7]">
                        <div>
                            <h3 class="text-[16px] font-semibold text-[#111114]">Terms &amp; Conditions Editor</h3>
                            <p class="text-[12px] text-[#52525B]">Covers intellectual property, API provider rules, security restrictions, takedown notice &amp; liability.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-2 text-[12px] font-medium text-[#111114] cursor-pointer">
                                <input type="checkbox"
                                       name="legal_terms_enabled"
                                       value="1"
                                       {{ old('legal_terms_enabled', $site['legal_terms_enabled']) == '1' ? 'checked' : '' }}
                                       class="rounded border-[#D4D4D8] accent-[#111114]">
                                <span>Published publicly</span>
                            </label>

                            <button type="submit"
                                    form="reset-terms-form"
                                    class="btn-base btn-ghost btn-sm text-[#52525B]">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>Restore default template</span>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="lg:col-span-2">
                            <label for="legal_terms_title" class="form-label">Page Title</label>
                            <input id="legal_terms_title" type="text" name="legal_terms_title" value="{{ old('legal_terms_title', $site['legal_terms_title']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_terms_effective_date" class="form-label">Effective Date</label>
                            <input id="legal_terms_effective_date" type="text" name="legal_terms_effective_date" value="{{ old('legal_terms_effective_date', $site['legal_terms_effective_date']) }}" class="form-input" required>
                        </div>
                        <div>
                            <label for="legal_terms_version" class="form-label">Version</label>
                            <input id="legal_terms_version" type="text" name="legal_terms_version" value="{{ old('legal_terms_version', $site['legal_terms_version']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="legal_terms_badge" class="form-label">Compliance Standard Badge</label>
                            <input id="legal_terms_badge" type="text" name="legal_terms_badge" value="{{ old('legal_terms_badge', $site['legal_terms_badge']) }}" class="form-input" placeholder="e.g. Platform Terms • Editorial IP">
                        </div>
                        <div>
                            <label for="legal_terms_subtitle" class="form-label">Header Summary Statement</label>
                            <input id="legal_terms_subtitle" type="text" name="legal_terms_subtitle" value="{{ old('legal_terms_subtitle', $site['legal_terms_subtitle']) }}" class="form-input" required>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="legal_terms_body" class="form-label !mb-0">Terms Document Content (HTML or plain paragraphs)</label>

                            <div class="inline-flex rounded-[8px] border border-[#E4E4E7] p-0.5 bg-[#F4F4F5] text-[12px]">
                                <button type="button"
                                        @click="previewMode = false"
                                        class="px-3 py-1 rounded-[6px] font-medium transition-colors"
                                        :class="!previewMode ? 'bg-white text-[#111114] shadow-2xs' : 'text-[#52525B]'">
                                    HTML Editor
                                </button>
                                <button type="button"
                                        @click="loadPreview('terms')"
                                        class="px-3 py-1 rounded-[6px] font-medium transition-colors"
                                        :class="previewMode ? 'bg-white text-[#111114] shadow-2xs' : 'text-[#52525B]'">
                                    <span x-text="previewLoading ? 'Rendering...' : 'Sanitized Preview'">Sanitized Preview</span>
                                </button>
                            </div>
                        </div>

                        <div x-show="!previewMode" class="space-y-2">
                            <div class="flex flex-wrap gap-1.5 p-2 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[12px]">
                                <button type="button" @click="insertTag('terms', '<h2>', '</h2>')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-semibold hover:border-[#111114]">H2 Section</button>
                                <button type="button" @click="insertTag('terms', '<h3>', '</h3>')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-semibold hover:border-[#111114]">H3 Subsection</button>
                                <button type="button" @click="insertTag('terms', '<strong>', '</strong>')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-bold hover:border-[#111114]">Bold</button>
                                <button type="button" @click="insertBlock('terms', '\n<ul>\n<li>Clause one</li>\n<li>Clause two</li>\n</ul>\n')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] hover:border-[#111114]">Bullet List</button>
                                <button type="button" @click="insertBlock('terms', '\n<div class=&quot;editorial-callout&quot;>\n<p><strong>Important Legal Notice:</strong> Highlight governing terms cleanly.</p>\n</div>\n')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] hover:border-[#111114]">Callout Box</button>
                                <button type="button" @click="insertBlock('terms', '&lt;a href=&quot;mailto:@{{email}}&quot;&gt;@{{email}}&lt;/a&gt;')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] hover:border-[#111114]">Email Link</button>
                                <button type="button" @click="insertBlock('terms', '@{{jurisdiction}}')" class="px-2.5 py-1 rounded bg-white border border-[#E4E4E7] font-mono text-[11px] hover:border-[#111114]">@{{jurisdiction}}</button>
                            </div>

                            <textarea id="legal_terms_body"
                                      x-ref="termsEditor"
                                      name="legal_terms_body"
                                      rows="20"
                                      class="form-input font-mono text-[12.5px] leading-relaxed"
                                      required>{{ old('legal_terms_body', $site['legal_terms_body']) }}</textarea>
                        </div>

                        <div x-show="previewMode" x-cloak class="p-6 rounded-[12px] border border-[#E4E4E7] bg-white space-y-4">
                            <div class="flex items-center justify-between text-[12px] text-[#71717A] pb-2 border-b border-[#E4E4E7]">
                                <span>Sanitized live rendering preview</span>
                                <span x-text="previewMeta"></span>
                            </div>
                            <div class="prose max-w-none text-[14px] text-[#111114] space-y-3" x-html="previewHtml"></div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('manage.site.edit') }}" class="btn-base btn-secondary">Back to Site Content</a>
                    <button type="submit" class="btn-base btn-primary btn-lg">Save &amp; publish legal pages</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Standalone Template Reset Forms (kept outside main form to avoid nested forms) -->
    <form id="reset-privacy-form"
          action="{{ route('manage.legal.reset', 'privacy') }}"
          method="POST"
          data-confirm="Restore Privacy Policy title, badges, and body to the industry default template? Unsaved custom edits to Privacy Policy will be replaced."
          data-confirm-title="Restore Privacy Policy template">
        @csrf
    </form>

    <form id="reset-terms-form"
          action="{{ route('manage.legal.reset', 'terms') }}"
          method="POST"
          data-confirm="Restore Terms & Conditions title, badges, and body to the industry default template? Unsaved custom edits to Terms will be replaced."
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
                this.previewHtml = '<p class="text-[#71717A]">Generating sanitized preview...</p>';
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
                        this.previewMeta = `${tocCount} TOC sections • ~${data.reading_minutes || 1} min read`;
                    } else {
                        this.previewHtml = '<p class="text-[#DC2626]">Unable to render preview.</p>';
                    }
                } catch (e) {
                    this.previewHtml = '<p class="text-[#DC2626]">Network error rendering preview.</p>';
                } finally {
                    this.previewLoading = false;
                }
            }
        };
    }
</script>
@endpush
