<!-- INTERACTIVE IMAGE CROP, REPOSITION & ASPECT-RATIO MODAL -->
<x-ui.modal show="showCropModal" title="Crop, reposition & aspect ratio" description="Frame your image for square feeds, 4:5 Instagram portrait, 16:9 widescreen, or 9:16 Story / Status." size="lg" close="closeCropModal()">
    <template x-if="cropTarget">
        <div class="space-y-4">
            <!-- Aspect Ratio Presets & Rotate -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach(['original' => 'Original', '1:1' => '1:1 Square', '4:5' => '4:5 Portrait', '16:9' => '16:9 Widescreen', '9:16' => '9:16 Story'] as $rKey => $rLabel)
                    <button type="button"
                            @click="cropConfig.ratioKey = '{{ $rKey }}'"
                            class="px-3 py-1.5 rounded-[8px] text-[12px] font-medium border transition-colors cursor-pointer"
                            :class="cropConfig.ratioKey === '{{ $rKey }}' ? 'bg-primary text-[var(--color-on-primary)] border-primary' : 'bg-white dark:bg-[#0B0B0D] text-[#5D6078] dark:text-[#A1A1AA] border-[#E5E7F0] dark:border-[#1E1E24] hover:border-primary hover:text-[#1D1E2C] dark:hover:text-white'">
                        {{ $rLabel }}
                    </button>
                    @endforeach
                </div>

                <button type="button" @click="cropConfig.rotateDeg = (cropConfig.rotateDeg + 90) % 360" class="btn-base btn-secondary btn-sm">
                    <x-ui.icon name="rotate-cw" class="w-3.5 h-3.5" />
                    <span>Rotate 90&deg;</span>
                </button>
            </div>

            <!-- Live Crop Preview Canvas -->
            <div class="bg-[#1D1E2C] rounded-[10px] p-4 flex items-center justify-center overflow-hidden min-h-[280px] max-h-[52vh]">
                <div class="relative overflow-hidden border-2 border-primary bg-black transition-all duration-150 cursor-grab active:cursor-grabbing select-none"
                     @pointerdown="startCropDrag($event)"
                     @pointermove.window="onCropDrag($event)"
                     @pointerup.window="endCropDrag()"
                     :style="cropFrameStyle()">
                    <img x-ref="cropSourceImg"
                         :src="cropTarget.url"
                         crossorigin="anonymous"
                         alt="Crop preview"
                         draggable="false"
                         class="w-full h-full object-cover pointer-events-none select-none"
                         :style="cropImageStyle()">
                </div>
            </div>

            <!-- Precision Zoom & Pan Sliders -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-[10px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24]">
                <div>
                    <div class="flex justify-between text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] mb-1.5">
                        <span>Zoom</span>
                        <span class="tabular-nums text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="Number(cropConfig.zoom).toFixed(2) + 'x'"></span>
                    </div>
                    <input type="range" min="1" max="2.8" step="0.05" x-model.number="cropConfig.zoom" class="w-full accent-primary">
                </div>

                <div>
                    <div class="flex justify-between text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] mb-1.5">
                        <span>Horizontal</span>
                        <span class="tabular-nums text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="cropConfig.panX + '%'"></span>
                    </div>
                    <input type="range" min="-100" max="100" step="2" x-model.number="cropConfig.panX" class="w-full accent-primary">
                </div>

                <div>
                    <div class="flex justify-between text-[11.5px] font-medium text-[#5D6078] dark:text-[#A1A1AA] mb-1.5">
                        <span>Vertical</span>
                        <span class="tabular-nums text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="cropConfig.panY + '%'"></span>
                    </div>
                    <input type="range" min="-100" max="100" step="2" x-model.number="cropConfig.panY" class="w-full accent-primary">
                </div>
            </div>
        </div>
    </template>

    <x-slot:footer>
        <button type="button" @click="cropConfig = { ratioKey: 'original', zoom: 1, panX: 0, panY: 0, rotateDeg: 0 }" class="btn-base btn-ghost btn-sm">Reset</button>
        <button type="button" @click="closeCropModal()" class="btn-base btn-secondary btn-mobile-touch">Cancel</button>
        <button type="button" @click="applyAndSaveCrop()" :disabled="cropSaving" class="btn-base btn-primary btn-mobile-touch">
            <span x-text="cropSaving ? 'Saving Crop...' : 'Save Cropped Asset'"></span>
        </button>
    </x-slot:footer>
</x-ui.modal>
