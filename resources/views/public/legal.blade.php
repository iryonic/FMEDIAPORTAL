@extends('layouts.public')

@section('title', $doc['title'] . ' — ' . $doc['entity_name'])

@push('styles')
<style>
    .legal-prose h2 {
        font-family: 'Bebas Neue', sans-serif;
        font-size: 2.05rem;
        line-height: 1.05;
        text-transform: uppercase;
        letter-spacing: 0.015em;
        margin: 2.35rem 0 0.85rem;
        padding-top: 1.25rem;
        border-top: 1px solid #E5E5E0;
        color: #080808;
        scroll-margin-top: 6rem;
    }
    .legal-prose > h2:first-child {
        margin-top: 0;
        padding-top: 0;
        border-top: 0;
    }
    .legal-prose h3 {
        font-size: 1.15rem;
        font-weight: 700;
        margin: 1.5rem 0 0.55rem;
        color: #080808;
        scroll-margin-top: 6rem;
    }
    .legal-prose p {
        margin: 0.95rem 0;
        line-height: 1.72;
        color: #262626;
    }
    .legal-prose ul {
        list-style: disc;
        padding-left: 1.45rem;
        margin: 1rem 0;
    }
    .legal-prose ol {
        list-style: decimal;
        padding-left: 1.45rem;
        margin: 1rem 0;
    }
    .legal-prose li {
        margin: 0.45rem 0;
        line-height: 1.68;
        color: #262626;
    }
    .legal-prose .editorial-callout {
        border: 2px solid #080808;
        background: #FFFDF0;
        padding: 1.2rem 1.4rem;
        margin: 1.65rem 0;
    }
    .legal-prose .editorial-callout p:first-child {
        margin-top: 0;
    }
    .legal-prose .editorial-callout p:last-child,
    .legal-prose .editorial-callout ol:last-child {
        margin-bottom: 0;
    }
    .legal-prose blockquote {
        border-left: 4px solid #F5F500;
        background: #F7F7F3;
        padding: 1rem 1.35rem;
        margin: 1.5rem 0;
        color: #111114;
    }
    .legal-prose a {
        color: #080808;
        font-weight: 600;
        text-decoration: underline;
        text-decoration-color: #F5F500;
        text-decoration-thickness: 3px;
        text-underline-offset: 4px;
    }
    .legal-prose table {
        width: 100%;
        border-collapse: collapse;
        margin: 1.5rem 0;
        font-size: 0.92rem;
        border: 1px solid #D4D4D8;
    }
    .legal-prose th {
        background: #080808;
        color: #F5F500;
        text-align: left;
        padding: 0.7rem 0.9rem;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .legal-prose td {
        padding: 0.7rem 0.9rem;
        border-top: 1px solid #E4E4E7;
        color: #262626;
        vertical-align: top;
    }
    .legal-prose code {
        background: #F4F4F5;
        padding: 0.12rem 0.4rem;
        font-size: 0.85em;
        border: 1px solid #E4E4E7;
    }

    @media print {
        header[data-public-header],
        footer,
        .print-hide {
            display: none !important;
        }
        body.public-site {
            background: #FFFFFF !important;
            color: #000000 !important;
        }
        .legal-header-band {
            background: #FFFFFF !important;
            color: #000000 !important;
            border-bottom: 2px solid #000000 !important;
            padding-top: 0 !important;
        }
        .legal-main-section {
            border-top: 0 !important;
            padding-top: 1.5rem !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $otherRoute = $otherDoc['type'] === 'terms' ? route('public.terms') : route('public.privacy');
@endphp

<div x-data="{ copied: false }">
    <!-- Editorial Legal Header Band -->
    <section class="legal-header-band bg-pub-bg text-pub-on-bg pt-10 sm:pt-14 pb-12 sm:pb-16">
        <div class="w-full max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12 space-y-6">
            <div class="print-hide flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 text-[13px] font-semibold uppercase tracking-wide text-pub-on-bg editorial-underline-dark">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Back to homepage</span>
                </a>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if($otherDoc['enabled'])
                        <a href="{{ $otherRoute }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-pub-on-bg/30 text-[12px] font-semibold uppercase tracking-wide text-pub-on-bg hover:bg-pub-on-bg hover:text-pub-bg transition-colors">
                            <span>{{ $otherDoc['title'] }}</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif

                    <button type="button"
                            @click="navigator.clipboard?.writeText(window.location.href); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-pub-on-bg/30 text-[12px] font-semibold uppercase tracking-wide text-pub-on-bg hover:bg-pub-on-bg hover:text-pub-bg transition-colors">
                        <i data-lucide="link-2" class="w-3.5 h-3.5"></i>
                        <span x-text="copied ? 'Link Copied' : 'Copy Link'">Copy Link</span>
                    </button>

                    <button type="button"
                            @click="window.print()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-pub-on-bg text-pub-bg text-[12px] font-semibold uppercase tracking-wide hover:opacity-90 transition-opacity">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        <span>Print / PDF</span>
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 text-[12px] font-semibold uppercase tracking-wide text-pub-on-bg/85">
                @if(filled($doc['badge']))
                    <span class="px-2.5 py-1 bg-pub-on-bg text-pub-bg">{{ $doc['badge'] }}</span>
                @endif
                <span>&bull; Effective {{ $doc['effective_date'] }}</span>
                <span>&bull; Version {{ $doc['version'] }}</span>
                <span>&bull; {{ $doc['reading_minutes'] }} min read</span>
            </div>

            <h1 class="font-display text-[50px] sm:text-[74px] lg:text-[92px] leading-[0.88] uppercase text-pub-on-bg">
                {{ $doc['title'] }}
            </h1>

            @if(filled($doc['subtitle']))
                <p class="text-[17px] sm:text-[19px] font-medium leading-relaxed max-w-[66ch] text-pub-on-bg/85">
                    {{ $doc['subtitle'] }}
                </p>
            @endif
        </div>
    </section>

    <!-- Pure White Legal Reader Surface -->
    <section class="legal-main-section bg-[#FFFFFF] text-[#080808] py-12 sm:py-16 lg:py-20 border-t border-[#080808]/12">
        <div class="w-full max-w-[1360px] mx-auto px-4 sm:px-8 lg:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">

                <!-- Left Sticky Table of Contents & Compliance Card -->
                <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24 print-hide">
                    @if(count($doc['headings']) > 0)
                        <div class="p-6 bg-[#F5F5F0] border border-[#080808]/12 space-y-3">
                            <p class="font-display text-[20px] uppercase tracking-wide text-[#080808]">Contents</p>
                            <nav aria-label="Legal document sections" class="space-y-1.5 text-[13px]">
                                @foreach($doc['headings'] as $heading)
                                    <a href="#{{ $heading['id'] }}"
                                       class="block py-1 text-[#333333] hover:text-[#080808] hover:underline underline-offset-4 {{ $heading['level'] === 3 ? 'pl-4 text-[12px] text-[#525252]' : 'font-semibold' }}">
                                        {{ $heading['text'] }}
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    @endif

                    <div class="p-6 bg-[#080808] text-white space-y-4 border border-[#080808]">
                        <div class="flex items-center gap-2 text-[#F5F500] text-[12px] font-semibold uppercase tracking-wide">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span>Legal &amp; Compliance Desk</span>
                        </div>

                        <dl class="space-y-2.5 text-[13px]">
                            <div>
                                <dt class="text-white/55 text-[11px] uppercase tracking-wide">Legal Entity</dt>
                                <dd class="font-semibold text-white">{{ $doc['entity_name'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-white/55 text-[11px] uppercase tracking-wide">Compliance Officer</dt>
                                <dd class="text-white/90">{{ $doc['dpo_name'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-white/55 text-[11px] uppercase tracking-wide">Jurisdiction</dt>
                                <dd class="text-white/90">{{ $doc['jurisdiction'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-white/55 text-[11px] uppercase tracking-wide">Official Contact</dt>
                                <dd>
                                    <a href="mailto:{{ $doc['contact_email'] }}" class="text-[#F5F500] hover:underline break-all font-medium">
                                        {{ $doc['contact_email'] }}
                                    </a>
                                </dd>
                            </div>
                        </dl>

                        <a href="mailto:{{ $doc['contact_email'] }}?subject={{ rawurlencode(($doc['type'] === 'privacy' ? 'Privacy / Data Request — ' : 'Legal Inquiry — ') . $doc['entity_name']) }}"
                           class="inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 bg-[#F5F500] text-[#080808] font-semibold text-[12px] uppercase tracking-wide hover:bg-white transition-colors">
                            <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                            <span>Contact Compliance</span>
                        </a>
                    </div>
                </aside>

                <!-- Main Legal Text -->
                <article class="lg:col-span-8 min-w-0">
                    <div class="legal-prose max-w-[74ch] text-[15.5px] sm:text-[16px]">
                        {!! $doc['html'] !!}
                    </div>

                    @if($otherDoc['enabled'])
                        <div class="print-hide mt-14 p-6 sm:p-8 bg-[#F5F5F0] border border-[#080808]/15 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-[#525252] block">Related Document</span>
                                <h2 class="font-display text-[28px] leading-tight uppercase text-[#080808] mt-1">{{ $otherDoc['title'] }}</h2>
                                <p class="text-[13px] text-[#525252] mt-1">Effective {{ $otherDoc['effective_date'] }} &bull; {{ $otherDoc['version'] }}</p>
                            </div>
                            <a href="{{ $otherRoute }}" class="inline-flex items-center gap-2 px-5 py-3 bg-[#080808] text-[#F5F500] text-[13px] font-semibold uppercase tracking-wide hover:opacity-90 transition-opacity shrink-0">
                                <span>Read {{ $otherDoc['title'] }}</span>
                                <i data-lucide="arrow-right" class="w-4 h-4"></i>
                            </a>
                        </div>
                    @endif
                </article>
            </div>
        </div>
    </section>
</div>
@endsection
