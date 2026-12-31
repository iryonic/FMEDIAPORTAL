<div class="rounded-[14px] bg-[#F4F5FF]/75 dark:bg-[#101014] border border-[#E5E7F0] dark:border-[#1E1E24] p-3.5 sm:p-5 space-y-3.5">
    <!-- Preview Account Switcher -->
    <div x-show="selectedAccountObjects().length === 0" class="rounded-[10px] border border-dashed border-[#C5C8D9] dark:border-[#2C2C36] bg-white dark:bg-[#0B0B0D] p-8 text-center space-y-2">
        <span class="w-10 h-10 rounded-[8px] bg-primary-soft dark:bg-primary/15 text-primary-ink dark:text-primary-dark-text inline-flex items-center justify-center mx-auto">
            <x-ui.icon name="eye" class="w-5 h-5" />
        </span>
        <p class="text-[14px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">No destination selected</p>
        <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Pick at least one channel in Step 2 to render platform previews.</p>
    </div>

    <div x-show="selectedAccountObjects().length > 0" class="space-y-3">
        <!-- Channel Switch Pills -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 no-scrollbar">
            <template x-for="acc in selectedAccountObjects()" :key="'prev-tab-' + acc.id">
                <button type="button"
                        @click="previewAccountId = acc.id"
                        class="min-h-[34px] px-3 rounded-[9px] text-[12px] font-medium whitespace-nowrap shrink-0 border inline-flex items-center gap-1.5 transition-all cursor-pointer active:scale-[0.98]"
                        :class="activePreviewAccount() && activePreviewAccount().id === acc.id
                            ? 'bg-white dark:bg-[#191627] text-primary-ink dark:text-primary-dark-text border-primary shadow-xs'
                            : 'bg-white/80 dark:bg-[#121215] text-[#5D6078] dark:text-[#A1A1AA] border-[#E5E7F0] dark:border-[#242429] hover:bg-white dark:hover:bg-[#18181C]'">
                    <span class="w-2 h-2 rounded-full" :style="'background-color:' + platformHex(acc.platform_slug)"></span>
                    <span x-text="acc.account_name"></span>
                </button>
            </template>
        </div>

        <template x-if="activePreviewAccount()">
            <div class="space-y-3">
                <!-- Preview Format Header & Safe Zone Control -->
                <div class="flex items-center justify-between gap-2 px-1 text-[11.5px]">
                    <span class="font-medium text-[#5D6078] dark:text-[#A1A1B5] truncate" x-text="previewFormatSubtitle()"></span>
                    <button type="button"
                            x-show="isVerticalPreview(activePreviewAccount())"
                            @click="showSafeZone = !showSafeZone"
                            class="px-2.5 py-1 rounded-[7px] border text-[11px] font-medium shrink-0 transition-colors cursor-pointer"
                            :class="showSafeZone ? 'bg-primary-soft dark:bg-primary/20 text-primary-ink dark:text-primary-dark-text border-primary' : 'bg-white dark:bg-[#0B0B0D] text-[#5D6078] dark:text-[#A1A1AA] border-[#E5E7F0] dark:border-[#1E1E24]'">
                        <span x-text="showSafeZone ? 'Hide safe zone' : 'Safe zone'">Safe zone</span>
                    </button>
                </div>

                <!-- Safe-Zone Framing Helper -->
                <div x-show="showSafeZone && isVerticalPreview(activePreviewAccount())"
                     x-cloak
                     class="px-3 py-2 rounded-[8px] border border-dashed border-primary bg-primary-soft dark:bg-primary/15 text-[11.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] flex items-center justify-between gap-2">
                    <span>Keep faces &amp; captions inside the central 66% band away from overlays.</span>
                    <button type="button" @click="showSafeZone = false" class="text-primary-ink dark:text-primary-dark-text font-medium shrink-0 cursor-pointer">Hide</button>
                </div>

                <!-- 1A. INSTAGRAM STORY (9:16 VERTICAL FRAME) -->
                <div x-show="activePreviewSlug() === 'instagram' && contentType === 'story_status'"
                     class="rounded-[24px] bg-[#09090B] text-white overflow-hidden aspect-[9/16] relative flex flex-col justify-between shadow-lg border-4 border-[#1D1E2C]">
                    <template x-if="currentSlideMedia()">
                        <div class="absolute inset-0">
                            <template x-if="currentSlideMedia().is_video">
                                <video :src="currentSlideMedia().url" muted playsinline class="w-full h-full object-cover"></video>
                            </template>
                            <template x-if="!currentSlideMedia().is_video">
                                <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full h-full object-cover">
                            </template>
                        </div>
                    </template>
                    <div class="relative z-10 p-3 bg-gradient-to-b from-black/75 to-transparent space-y-2">
                        <div class="flex gap-1" x-show="selectedMedia.length > 0">
                            <template x-for="(m, idx) in selectedMedia" :key="'ig-st-bar-' + m.id">
                                <button type="button" @click="slideIndex = idx" class="h-1 flex-1 rounded-full transition-colors" :class="idx <= slideIndex ? 'bg-white dark:bg-[#0B0B0D]' : 'bg-white/35'"></button>
                            </template>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full p-0.5 bg-gradient-to-tr from-[#F59E0B] via-[#EC4899] to-[#8B5CF6]">
                                <div class="w-full h-full rounded-full bg-[#1D1E2C] text-white flex items-center justify-center text-[10px] font-semibold">IG</div>
                            </div>
                            <span class="text-[12px] font-medium" x-text="activePreviewAccount().account_username || activePreviewAccount().account_name"></span>
                            <span class="text-[10px] text-white/70">Just now</span>
                        </div>
                    </div>

                    <div x-show="selectedMedia.length > 1" class="relative z-10 flex items-center justify-between px-2">
                        <button type="button" @click="prevSlide()" class="w-8 h-8 rounded-full bg-black/60 text-white flex items-center justify-center text-[14px]">&lsaquo;</button>
                        <button type="button" @click="nextSlide()" class="w-8 h-8 rounded-full bg-black/60 text-white flex items-center justify-center text-[14px]">&rsaquo;</button>
                    </div>

                    <div class="relative z-10 p-3 bg-gradient-to-t from-black/80 to-transparent">
                        <div class="rounded-full border border-white/35 px-3 py-1.5 text-[11px] text-white/80">Send message...</div>
                    </div>
                    <div x-show="showSafeZone" class="pointer-events-none absolute inset-x-0 top-[14%] bottom-[20%] border-y-2 border-dashed border-primary-dark-text bg-primary/15 z-20 flex items-center justify-center">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#1D1E2C]/90 text-white text-[10px] font-medium">Safe Framing Area</span>
                    </div>
                </div>

                <!-- 1B. INSTAGRAM REELS (9:16) -->
                <div x-show="activePreviewSlug() === 'instagram' && contentType === 'video_post'"
                     class="rounded-[24px] bg-[#09090B] text-white overflow-hidden aspect-[9/16] relative flex flex-col justify-end shadow-lg border-4 border-[#1D1E2C]">
                    <template x-if="currentSlideMedia()">
                        <video :src="currentSlideMedia().url" :poster="previewThumbnailUrl()" controls muted playsinline class="absolute inset-0 w-full h-full object-cover"></video>
                    </template>
                    <div class="relative z-10 p-3.5 bg-gradient-to-t from-black/85 via-black/35 to-transparent space-y-1.5 pointer-events-none">
                        <span class="inline-block px-2 py-0.5 rounded bg-white/20 text-[10px] font-medium">Reels</span>
                        <div class="text-[12px] font-medium" x-text="'@' + (activePreviewAccount().account_username || 'channel').replace('@','')"></div>
                        <p class="text-[11px] text-white/90 line-clamp-2 whitespace-pre-line" x-text="previewCaption()"></p>
                    </div>
                </div>

                <!-- 1C. INSTAGRAM FEED / CAROUSEL -->
                <div x-show="activePreviewSlug() === 'instagram' && (contentType === 'image_post' || contentType === 'carousel')"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] overflow-hidden">
                    <div class="p-3 flex items-center justify-between border-b border-[#E5E7F0] dark:border-[#26262C]">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full p-0.5 bg-gradient-to-tr from-[#F59E0B] via-[#EC4899] to-[#8B5CF6] shrink-0">
                                <div class="w-full h-full rounded-full bg-white dark:bg-[#0B0B0D] flex items-center justify-center text-[10px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">IG</div>
                            </div>
                            <div class="min-w-0">
                                <span class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] block truncate" x-text="activePreviewAccount().account_username || activePreviewAccount().account_name"></span>
                                <span class="text-[10.5px] text-[#5D6078] dark:text-[#A1A1B5] block truncate" x-text="activePreviewVariant().settings.location || 'Feed Preview'"></span>
                            </div>
                        </div>
                        <span class="text-[11px] font-medium text-[#5D6078] dark:text-[#A1A1B5]">&bull;&bull;&bull;</span>
                    </div>

                    <div class="bg-[#1D1E2C] relative flex items-center justify-center overflow-hidden"
                         :class="contentType === 'carousel' ? 'aspect-[4/5]' : 'aspect-square'">
                        <template x-if="currentSlideMedia()">
                            <div class="w-full h-full relative">
                                <template x-if="currentSlideMedia().is_video">
                                    <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                                </template>
                                <template x-if="!currentSlideMedia().is_video">
                                    <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full h-full object-cover">
                                </template>
                                <template x-if="selectedMedia.length > 1">
                                    <div>
                                        <button type="button" @click="prevSlide()" aria-label="Previous slide" class="w-8 h-8 rounded-full bg-black/65 text-white flex items-center justify-center absolute left-2 top-1/2 -translate-y-1/2">&lsaquo;</button>
                                        <button type="button" @click="nextSlide()" aria-label="Next slide" class="w-8 h-8 rounded-full bg-black/65 text-white flex items-center justify-center absolute right-2 top-1/2 -translate-y-1/2">&rsaquo;</button>
                                        <span class="px-2 py-0.5 rounded-full bg-black/75 text-white text-[10px] font-medium tabular-nums absolute top-2.5 right-2.5" x-text="(slideIndex + 1) + ' / ' + selectedMedia.length"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="selectedMedia.length === 0">
                            <span class="text-[12px] font-semibold text-white/70">Attach image or carousel slides</span>
                        </template>
                    </div>

                    <div x-show="selectedMedia.length > 1" class="flex justify-center gap-1.5 py-2 bg-white dark:bg-[#0B0B0D]">
                        <template x-for="(m, idx) in selectedMedia" :key="'ig-dot-' + m.id">
                            <button type="button" @click="slideIndex = idx" class="w-1.5 h-1.5 rounded-full transition-colors" :class="slideIndex === idx ? 'bg-primary' : 'bg-[#D4D7E5]'"></button>
                        </template>
                    </div>

                    <div class="p-3 space-y-1.5 text-[12px]">
                        <div class="flex items-center justify-between text-[#1D1E2C] dark:text-[#F4F4F6]">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                                <x-ui.icon name="send" size="sm" />
                            </div>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                        </div>
                        <p class="text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug whitespace-pre-line">
                            <span class="font-semibold" x-text="activePreviewAccount().account_username || activePreviewAccount().account_name"></span>
                            <span x-text="' ' + (previewCaption() || 'Your Instagram caption appears here...')"></span>
                        </p>
                        <p x-show="previewHashtags()" class="text-primary-ink dark:text-primary-dark-text text-[11.5px] font-medium" x-text="previewHashtags()"></p>
                        <div x-show="activePreviewVariant().settings.first_comment" class="pt-1.5 border-t border-[#E5E7F0] dark:border-[#26262C] text-[11px] text-[#5D6078] dark:text-[#A1A1B5]">
                            <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]">First comment:</span>
                            <span x-text="activePreviewVariant().settings.first_comment"></span>
                        </div>
                    </div>
                </div>

                <!-- 2A. FACEBOOK STORY (9:16 VERTICAL FRAME) -->
                <div x-show="activePreviewSlug() === 'facebook' && contentType === 'story_status'"
                     class="rounded-[24px] bg-[#0F172A] text-white overflow-hidden aspect-[9/16] relative flex flex-col justify-between shadow-lg border-4 border-[#1D1E2C]">
                    <template x-if="currentSlideMedia()">
                        <div class="absolute inset-0">
                            <template x-if="currentSlideMedia().is_video">
                                <video :src="currentSlideMedia().url" muted playsinline class="w-full h-full object-cover"></video>
                            </template>
                            <template x-if="!currentSlideMedia().is_video">
                                <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full h-full object-cover">
                            </template>
                        </div>
                    </template>
                    <div class="relative z-10 p-3 bg-gradient-to-b from-black/75 to-transparent space-y-2">
                        <div class="flex gap-1" x-show="selectedMedia.length > 0">
                            <template x-for="(m, idx) in selectedMedia" :key="'fb-st-bar-' + m.id">
                                <div class="h-1 flex-1 rounded-full" :class="idx <= slideIndex ? 'bg-[#3B82F6]' : 'bg-white/35'"></div>
                            </template>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full bg-[#1266D4] text-white border-2 border-white flex items-center justify-center text-[10px] font-medium">FB</div>
                            <span class="text-[12px] font-medium" x-text="activePreviewAccount().account_name"></span>
                        </div>
                    </div>
                    <div class="relative z-10 p-3 bg-gradient-to-t from-black/75 to-transparent text-[11px] text-white/80 text-center">
                        Facebook Page Story &bull; Visible 24 hours
                    </div>
                </div>

                <!-- 2B. FACEBOOK FEED / VIDEO / MULTI-PHOTO -->
                <div x-show="activePreviewSlug() === 'facebook' && contentType !== 'story_status'"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] overflow-hidden">
                    <div class="p-3 flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-full bg-[#1266D4] text-white flex items-center justify-center text-[12px] font-semibold shrink-0">FB</div>
                        <div class="min-w-0">
                            <span class="text-[13px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] block truncate" x-text="activePreviewAccount().account_name"></span>
                            <span class="text-[11px] font-semibold text-[#5D6078] dark:text-[#A1A1B5] block">Just now &bull; Public</span>
                        </div>
                    </div>
                    <div class="px-3 pb-2.5 text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] whitespace-pre-line">
                        <p x-text="previewCaption() || 'Write your Facebook Page message...'"></p>
                        <p x-show="previewHashtags()" class="text-[#1266D4] text-[11.5px] font-semibold mt-1" x-text="previewHashtags()"></p>
                    </div>
                    <template x-if="selectedMedia.length > 0">
                        <div class="bg-[#1D1E2C]">
                            <template x-if="selectedMedia.length === 1 && currentSlideMedia()">
                                <div class="max-h-72 overflow-hidden flex items-center justify-center">
                                    <template x-if="currentSlideMedia().is_video">
                                        <video :src="currentSlideMedia().url" :poster="previewThumbnailUrl()" controls muted playsinline class="w-full max-h-72 object-cover"></video>
                                    </template>
                                    <template x-if="!currentSlideMedia().is_video">
                                        <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full max-h-72 object-cover">
                                    </template>
                                </div>
                            </template>
                            <template x-if="selectedMedia.length > 1">
                                <div class="grid grid-cols-2 gap-0.5 bg-white dark:bg-[#0B0B0D]">
                                    <template x-for="(img, iIdx) in selectedMedia.slice(0, 4)" :key="'fb-grid-' + img.id">
                                        <div class="aspect-square relative bg-[#1D1E2C] overflow-hidden">
                                            <img :src="img.thumbnail_url || img.url" class="w-full h-full object-cover">
                                            <div x-show="iIdx === 3 && selectedMedia.length > 4" class="absolute inset-0 bg-black/60 text-white font-semibold text-[18px] flex items-center justify-center" x-text="'+' + (selectedMedia.length - 4)"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                    <div class="p-2.5 border-t border-[#E5E7F0] dark:border-[#26262C] grid grid-cols-3 text-center text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1B5]">
                        <span>Like</span><span>Comment</span><span>Share</span>
                    </div>
                </div>

                <!-- 3. WHATSAPP STATUS -->
                <div x-show="activePreviewSlug() === 'whatsapp'"
                     class="rounded-[24px] bg-[#0B141A] text-white overflow-hidden aspect-[9/16] relative flex flex-col justify-between shadow-lg border-4 border-[#1D1E2C]">
                    <template x-if="currentSlideMedia()">
                        <div class="absolute inset-0 flex items-center justify-center bg-black">
                            <template x-if="currentSlideMedia().is_video">
                                <video :src="currentSlideMedia().url" :poster="previewThumbnailUrl()" muted playsinline controls class="w-full h-full object-contain"></video>
                            </template>
                            <template x-if="!currentSlideMedia().is_video">
                                <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full h-full object-cover">
                            </template>
                        </div>
                    </template>

                    <div class="relative z-10 p-3 bg-gradient-to-b from-black/85 to-transparent space-y-2 pointer-events-none">
                        <div class="flex gap-1">
                            <template x-for="(m, idx) in (selectedMedia.length ? selectedMedia : [{id:0}])" :key="'wa-st-' + idx">
                                <div class="h-1 flex-1 rounded-full" :class="idx <= slideIndex ? 'bg-[#0C7A56]' : 'bg-white/30'"></div>
                            </template>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full border-2 border-[#0C7A56] bg-[#075E54] flex items-center justify-center text-[11px] font-medium">WA</div>
                            <div class="min-w-0">
                                <span class="text-[12px] font-medium block truncate" x-text="activePreviewAccount().account_name + ' · My Status'"></span>
                                <span class="text-[10px] text-white/75">Today, Just now</span>
                            </div>
                        </div>
                    </div>

                    <div x-show="selectedMedia.length > 1" class="relative z-10 flex items-center justify-between px-2">
                        <button type="button" @click="prevSlide()" class="w-8 h-8 rounded-full bg-black/65 text-white flex items-center justify-center">&lsaquo;</button>
                        <button type="button" @click="nextSlide()" class="w-8 h-8 rounded-full bg-black/65 text-white flex items-center justify-center">&rsaquo;</button>
                    </div>

                    <div class="relative z-10 p-3 bg-gradient-to-t from-black/90 via-black/60 to-transparent space-y-1.5 text-center">
                        <p x-show="previewCaption() || previewHashtags()" class="text-[11.5px] text-white leading-snug line-clamp-3 whitespace-pre-line" x-text="[previewCaption(), previewHashtags()].filter(Boolean).join('\n')"></p>
                        <div class="text-[10px] text-white/60 uppercase tracking-wider pt-1">&#8963; Reply</div>
                    </div>
                    <div x-show="showSafeZone" class="pointer-events-none absolute inset-x-0 top-[14%] bottom-[22%] border-y-2 border-dashed border-primary-dark-text bg-primary/15 z-20 flex items-center justify-center">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#1D1E2C]/90 text-white text-[10px] font-medium">Safe Status Area</span>
                    </div>
                </div>

                <!-- 4A. YOUTUBE SHORTS -->
                <div x-show="activePreviewSlug() === 'youtube' && contentType === 'video_post' && activePreviewEval().intended_format === 'youtube_shorts'"
                     class="rounded-[24px] bg-[#09090B] text-white overflow-hidden aspect-[9/16] relative flex flex-col justify-end shadow-lg border-4 border-[#1D1E2C]">
                    <template x-if="currentSlideMedia() && currentSlideMedia().is_video">
                        <video :src="currentSlideMedia().url" :poster="previewThumbnailUrl()" controls muted playsinline class="absolute inset-0 w-full h-full object-cover"></video>
                    </template>
                    <div class="relative z-10 p-3.5 bg-gradient-to-t from-black/90 via-black/40 to-transparent space-y-1.5 pointer-events-none">
                        <span class="px-2 py-0.5 rounded bg-[#D41E15] text-white text-[10px] font-medium uppercase">Shorts</span>
                        <div class="text-[12.5px] font-semibold leading-snug" x-text="previewTitle()"></div>
                        <div class="text-[11px] text-white/80" x-text="activePreviewAccount().account_username || activePreviewAccount().account_name"></div>
                    </div>
                </div>

                <!-- 4B. YOUTUBE STANDARD VIDEO -->
                <div x-show="activePreviewSlug() === 'youtube' && contentType === 'video_post' && activePreviewEval().intended_format !== 'youtube_shorts'"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] overflow-hidden">
                    <div class="aspect-video bg-black relative flex items-center justify-center">
                        <template x-if="previewThumbnailUrl()">
                            <img :src="previewThumbnailUrl()" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!previewThumbnailUrl() && currentSlideMedia() && currentSlideMedia().is_video">
                            <video :src="currentSlideMedia().url" controls muted playsinline class="w-full h-full object-cover"></video>
                        </template>
                        <template x-if="!previewThumbnailUrl() && (!currentSlideMedia() || !currentSlideMedia().is_video)">
                            <div class="text-white/70 text-[12px]">Upload video for YouTube</div>
                        </template>
                        <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded bg-black/85 text-white text-[10px] font-medium">16:9</span>
                    </div>
                    <div class="p-3.5 space-y-2">
                        <h4 class="font-semibold text-[14px] text-[#1D1E2C] dark:text-[#F4F5FF] leading-snug line-clamp-2" x-text="previewTitle()"></h4>
                        <div class="flex items-center justify-between gap-2 text-[11.5px] font-semibold text-[#5D6078] dark:text-[#A1A1B5]">
                            <span x-text="activePreviewAccount().account_name"></span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#1D1E2C] text-white text-[10.5px] font-medium">Subscribe</span>
                        </div>
                        <p class="text-[11.5px] text-[#5D6078] dark:text-[#A1A1B5] line-clamp-2 whitespace-pre-line" x-text="previewCaption()"></p>
                    </div>
                </div>

                <!-- 4C. YOUTUBE COMMUNITY POST -->
                <div x-show="activePreviewSlug() === 'youtube' && (contentType === 'image_post' || contentType === 'carousel')"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] overflow-hidden p-3.5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-full bg-[#D41E15] text-white flex items-center justify-center text-[11px] font-medium">YT</div>
                            <div>
                                <span class="text-[12.5px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] block" x-text="activePreviewAccount().account_name"></span>
                                <span class="text-[10.5px] font-semibold text-[#5D6078] dark:text-[#A1A1B5]">Community Post</span>
                            </div>
                        </div>
                    </div>
                    <p class="text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] whitespace-pre-line" x-text="previewCaption() || 'Community update copy...'"></p>
                    <template x-if="currentSlideMedia()">
                        <div class="aspect-square rounded-[8px] overflow-hidden bg-[#F9F9FE] dark:bg-[#121216] relative">
                            <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full h-full object-cover">
                            <span x-show="selectedMedia.length > 1" class="px-2 py-0.5 rounded bg-black/75 text-white text-[10px] font-medium tabular-nums absolute top-2 right-2" x-text="(slideIndex + 1) + '/' + selectedMedia.length"></span>
                        </div>
                    </template>
                </div>

                <!-- 5. LINKEDIN FEED -->
                <div x-show="activePreviewSlug() === 'linkedin'"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] overflow-hidden">
                    <div class="p-3 flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-[9px] bg-[#0A66C2] text-white flex items-center justify-center text-[12px] font-semibold shrink-0">in</div>
                        <div class="min-w-0">
                            <span class="text-[13px] font-semibold text-[#1D1E2C] dark:text-[#F4F5FF] block truncate" x-text="activePreviewAccount().account_name"></span>
                            <span class="text-[11px] font-semibold text-[#5D6078] dark:text-[#A1A1B5] block">Just now &bull; <span x-text="activePreviewVariant().settings.visibility || 'PUBLIC'"></span></span>
                        </div>
                    </div>
                    <div class="px-3 pb-2.5 text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] whitespace-pre-line">
                        <p x-text="previewCaption() || 'Your LinkedIn commentary...'"></p>
                        <p x-show="previewHashtags()" class="text-[#0A66C2] font-semibold text-[11.5px] mt-1" x-text="previewHashtags()"></p>
                    </div>
                    <template x-if="selectedMedia.length > 0">
                        <div class="bg-[#F9F9FE] dark:bg-[#121216] border-t border-[#E5E7F0] dark:border-[#26262C]">
                            <template x-if="selectedMedia.length === 1 && currentSlideMedia()">
                                <div class="max-h-64 overflow-hidden">
                                    <template x-if="currentSlideMedia().is_video">
                                        <video :src="currentSlideMedia().url" controls muted playsinline class="w-full max-h-64 object-cover"></video>
                                    </template>
                                    <template x-if="!currentSlideMedia().is_video">
                                        <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full max-h-64 object-cover">
                                    </template>
                                </div>
                            </template>
                            <template x-if="selectedMedia.length > 1">
                                <div class="grid grid-cols-2 gap-1 p-1">
                                    <template x-for="(img, idx) in selectedMedia.slice(0, 4)" :key="'li-m-' + img.id">
                                        <div class="aspect-[4/3] relative bg-black overflow-hidden rounded-[8px]">
                                            <img :src="img.thumbnail_url || img.url" class="w-full h-full object-cover">
                                            <div x-show="idx === 3 && selectedMedia.length > 4" class="absolute inset-0 bg-black/60 text-white font-semibold text-[16px] flex items-center justify-center" x-text="'+' + (selectedMedia.length - 4)"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <!-- 6. TIKTOK -->
                <div x-show="activePreviewSlug() === 'tiktok'"
                     class="rounded-[24px] bg-[#09090B] text-white overflow-hidden aspect-[9/16] relative flex flex-col justify-end shadow-lg border-4 border-[#1D1E2C]">
                    <template x-if="currentSlideMedia()">
                        <div class="absolute inset-0">
                            <template x-if="currentSlideMedia().is_video">
                                <video :src="currentSlideMedia().url" :poster="previewThumbnailUrl()" controls muted playsinline class="w-full h-full object-cover"></video>
                            </template>
                            <template x-if="!currentSlideMedia().is_video">
                                <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full h-full object-contain bg-black">
                            </template>
                        </div>
                    </template>
                    <div class="relative z-10 p-3.5 bg-gradient-to-t from-black/85 via-black/35 to-transparent space-y-1.5">
                        <span class="px-2 py-0.5 rounded bg-white/20 text-[10px] font-medium" x-text="(contentType === 'image_post' || contentType === 'carousel') ? 'TikTok Photo Mode' : 'TikTok Video'"></span>
                        <div class="text-[12px] font-medium" x-text="activePreviewAccount().account_username || activePreviewAccount().account_name"></div>
                        <p class="text-[11px] text-white/90 line-clamp-2 whitespace-pre-line" x-text="previewCaption() + ' ' + previewHashtags()"></p>
                        <div x-show="selectedMedia.length > 1" class="flex gap-1 pt-1">
                            <template x-for="(m, idx) in selectedMedia" :key="'tt-dot-' + m.id">
                                <button type="button" @click="slideIndex = idx" class="h-1 flex-1 rounded-full" :class="slideIndex === idx ? 'bg-[#FE2C55]' : 'bg-white/30'"></button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 7. X (TWITTER) -->
                <div x-show="activePreviewSlug() === 'twitter'"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] p-3.5 space-y-2.5">
                    <div class="flex items-start gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-[#1D1E2C] text-white flex items-center justify-center text-[11px] font-medium shrink-0">X</div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="text-[12px]">
                                <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]" x-text="activePreviewAccount().account_name"></span>
                                <span class="text-[#5D6078] dark:text-[#A1A1B5]" x-text="' ' + (activePreviewAccount().account_username || '@channel')"></span>
                            </div>
                            <p class="text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] leading-snug whitespace-pre-line" x-text="[previewCaption(), previewHashtags()].filter(Boolean).join('\n\n') || 'What is happening?'"></p>
                            <template x-if="selectedMedia.length > 0">
                                <div class="rounded-[8px] overflow-hidden border border-[#E5E7F0] dark:border-[#26262C] bg-[#1D1E2C]">
                                    <template x-if="selectedMedia.length === 1 && currentSlideMedia()">
                                        <div>
                                            <template x-if="currentSlideMedia().is_video">
                                                <video :src="currentSlideMedia().url" controls muted playsinline class="w-full max-h-56 object-cover"></video>
                                            </template>
                                            <template x-if="!currentSlideMedia().is_video">
                                                <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full max-h-56 object-cover">
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="selectedMedia.length > 1">
                                        <div class="grid grid-cols-2 gap-0.5 bg-white dark:bg-[#0B0B0D]">
                                            <template x-for="img in selectedMedia.slice(0, 4)" :key="'x-img-' + img.id">
                                                <img :src="img.thumbnail_url || img.url" class="aspect-[16/10] w-full object-cover">
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 8. THREADS -->
                <div x-show="activePreviewSlug() === 'threads'"
                     class="rounded-[10px] border border-[#E5E7F0] dark:border-[#26262C] bg-white dark:bg-[#0B0B0D] p-3.5 space-y-2.5">
                    <div class="flex items-start gap-2.5">
                        <div class="w-8 h-8 rounded-full bg-[#1D1E2C] text-white flex items-center justify-center text-[13px] font-medium shrink-0">@</div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex items-center justify-between gap-2 text-[12px]">
                                <span class="font-semibold text-[#1D1E2C] dark:text-[#F4F5FF]" x-text="activePreviewAccount().account_username || activePreviewAccount().account_name"></span>
                                <span x-show="activePreviewVariant().settings.topic_tag" class="px-2 py-0.5 rounded bg-primary-soft dark:bg-[#141418] text-[10.5px] font-medium text-primary dark:text-primary-dark-text" x-text="activePreviewVariant().settings.topic_tag"></span>
                            </div>
                            <p class="text-[12.5px] text-[#1D1E2C] dark:text-[#F4F5FF] leading-snug whitespace-pre-line" x-text="[previewCaption(), previewHashtags()].filter(Boolean).join('\n\n') || 'Start a thread...'"></p>
                            <template x-if="selectedMedia.length > 0 && currentSlideMedia()">
                                <div class="rounded-[8px] overflow-hidden border border-[#E5E7F0] dark:border-[#26262C] bg-[#1D1E2C] relative">
                                    <template x-if="currentSlideMedia().is_video">
                                        <video :src="currentSlideMedia().url" controls muted playsinline class="w-full max-h-56 object-cover"></video>
                                    </template>
                                    <template x-if="!currentSlideMedia().is_video">
                                        <img :src="currentSlideMedia().thumbnail_url || currentSlideMedia().url" class="w-full max-h-56 object-cover">
                                    </template>
                                    <span x-show="selectedMedia.length > 1" class="px-2 py-0.5 rounded bg-black/75 text-white text-[10px] font-medium tabular-nums absolute top-2 right-2" x-text="(slideIndex + 1) + '/' + selectedMedia.length"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
