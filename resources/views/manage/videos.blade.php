@extends('layouts.app')

@section('title', 'Video Originals CMS')
@section('page_title', 'Video Originals')

@section('content')
@php
    $canPublish = auth()->user()->hasAnyRole(['Super Admin', 'Admin']) || \App\Models\SystemSetting::isAutoApproveEnabled();
    $canFeature = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);

    $formatOpts = [];
    foreach ($videoFormats as $vf) {
        $formatOpts[$vf] = $vf;
    }

    $filterStatus = [
        '' => 'All statuses',
        'published' => 'Published',
        'draft' => 'Draft',
    ];

    $videoLibOpts = ['' => 'None (use file upload or URL)'];
    foreach ($videoAssets as $va) {
        $videoLibOpts[(string) $va->id] = $va->original_name;
    }

    $thumbLibOpts = ['' => 'None (auto or upload)'];
    foreach ($imageAssets as $ia) {
        $thumbLibOpts[(string) $ia->id] = $ia->original_name;
    }

    $publishOpts = $canPublish
        ? ['published' => 'Published on /videos', 'draft' => 'Draft (internal)']
        : ['draft' => 'Draft (internal)'];
@endphp

<div class="space-y-6 pb-20 md:pb-8"
     x-data="{
        createOpen: {{ ($errors->any() && old('_form_mode') === 'create') ? 'true' : 'false' }},
        editOpen: {{ ($errors->any() && old('_form_mode') === 'edit') ? 'true' : 'false' }},
        selectedIds: [],
        pageIds: @js($videos->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values()),
        toggleSelect(id) {
            if (this.selectedIds.includes(id)) this.selectedIds = this.selectedIds.filter(x => x !== id);
            else this.selectedIds.push(id);
        },
        isAllSelected() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },
        isIndeterminate() {
            return this.selectedIds.length > 0 && !this.isAllSelected();
        },
        toggleSelectAllPage() {
            this.selectedIds = this.isAllSelected() ? [] : [...this.pageIds];
        },
        submitBulk(actionName) {
            if (!this.selectedIds.length) return;
            this.$refs.vidBulkAction.value = actionName;
            this.$refs.vidBulkForm.submit();
        },
        playerOpen: false,
        playerTitle: '',
        playerSrc: '',
        playerEmbed: '',
        editBaseUrl: '{{ route('manage.videos.update', '__ID__') }}',
        editAction: '{{ old('_edit_action', '') }}',
        editForm: {
            id: {{ old('_edit_id', 'null') }},
            title: @js(old('title', '')),
            client_name: @js(old('client_name', '')),
            category_label: @js(old('category_label', $videoFormats[0] ?? 'Original Show')),
            duration: @js(old('duration', '')),
            description: @js(old('description', '')),
            video_url: @js(old('video_url', '')),
            thumbnail_url: @js(old('thumbnail_url', '')),
            status: @js(old('status', $canPublish ? 'published' : 'draft')),
            is_featured: {{ old('is_featured') ? 'true' : 'false' }}
        },
        openPlayer(v) {
            this.playerTitle = v.title || 'Video Showcase';
            this.playerEmbed = v.youtube_embed || '';
            this.playerSrc = v.video_src || '';
            this.playerOpen = true;
        },
        openEdit(v) {
            this.editForm = Object.assign({
                id: null, title: '', client_name: '', category_label: 'Original Show', duration: '',
                description: '', video_url: '', thumbnail_url: '', status: 'published', is_featured: false
            }, v);
            this.editAction = this.editBaseUrl.replace('__ID__', v.id);
            this.editOpen = true;
        }
     }">

    <x-ui.page-header title="Video originals catalog"
                      description="Curate showreels, 9:16 social reels, documentaries, and custom thumbnails.">
        <x-slot:actions>
            <a href="{{ route('public.videos') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>Live /videos</span>
            </a>
            <button type="button" @click="createOpen = true" class="btn-base btn-primary btn-sm">
                <x-ui.icon name="video" class="w-4 h-4" />
                <span>Add video show</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.filter-bar action="{{ route('manage.videos.index') }}"
                     search-placeholder="Search video titles or clients..."
                     :clear-url="request()->hasAny(['search', 'status']) ? route('manage.videos.index') : null">
        <div class="w-full sm:w-40">
            <x-ui.select name="status" :value="request('status', '')" :options="$filterStatus" placeholder="All statuses" :submit-on-change="true" />
        </div>
    </x-ui.filter-bar>

    @if($videos->isEmpty())
        <x-ui.empty-state icon="film" title="No videos added yet" description="Upload reels, original shows, or link YouTube episodes for the public Videos hub.">
            <x-slot:action>
                <button type="button" @click="createOpen = true" class="btn-base btn-primary btn-sm">Add first video</button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($videos as $video)
                @php
                    $thumb = $video->resolved_thumbnail_url;
                    $vSrc = $video->resolved_video_url;
                    $ytEmbed = $video->youtube_embed_url;
                    $editPayload = [
                        'id' => $video->id,
                        'title' => $video->title,
                        'client_name' => $video->client_name ?? '',
                        'category_label' => $video->category_label,
                        'duration' => $video->duration ?? '',
                        'description' => $video->description ?? '',
                        'video_url' => $video->video_url ?? '',
                        'thumbnail_url' => $video->thumbnail_url ?? '',
                        'status' => $video->status,
                        'is_featured' => (bool) $video->is_featured,
                    ];
                @endphp

                <article class="hub-card overflow-hidden flex flex-col justify-between group"
                         :class="selectedIds.includes({{ $video->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                    <div class="relative">
                        @if($canFeature)
                            <div class="absolute top-3 right-3 z-20 rounded-[8px] bg-white/95 dark:bg-black/80 p-1 shadow-xs transition-opacity"
                                 :class="selectedIds.includes({{ $video->id }}) ? 'opacity-100 ring-1 ring-primary' : 'sm:opacity-0 sm:group-hover:opacity-100 focus-within:opacity-100'"
                                 @click.stop>
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $video->id }})"
                                               @change="toggleSelect({{ $video->id }})"
                                               aria-label="Select {{ $video->title }}" />
                            </div>
                        @endif
                        <button type="button"
                                @click="openPlayer(@js(['title' => $video->title, 'video_src' => $vSrc, 'youtube_embed' => $ytEmbed]))"
                                class="aspect-video w-full bg-[#1D1E2C] relative overflow-hidden block text-left">
                            @if($thumb)
                                <img src="{{ $thumb }}"
                                     alt="{{ $video->title }}"
                                     class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div style="display: none;" class="w-full h-full items-center justify-center bg-[#1D1E2C] dark:bg-[#121216] text-white">
                                    <x-ui.icon name="video" class="w-10 h-10 opacity-75" />
                                </div>
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-[#1D1E2C] dark:bg-[#121216] text-white">
                                    <x-ui.icon name="video" class="w-10 h-10 opacity-75" />
                                </div>
                            @endif

                            <span class="absolute inset-0 bg-[#1D1E2C]/25 flex items-center justify-center">
                                <span class="w-11 h-11 rounded-full bg-white/95 dark:bg-[#0B0B0D]/95 text-primary dark:text-primary-dark-text shadow-md flex items-center justify-center group-hover:scale-110 transition-transform">
                                    <x-ui.icon name="play" class="w-4 h-4 fill-current ml-0.5" />
                                </span>
                            </span>

                            <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full bg-white/95 dark:bg-[#0B0B0D]/95 text-[#1D1E2C] dark:text-[#F5F5F7] text-[11px] font-medium">{{ $video->category_label }}</span>
                                @if($video->is_featured)
                                    <span class="px-2.5 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[11px] font-medium">Featured</span>
                                @endif
                            </div>

                            @if($video->duration)
                                <span class="absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-[7px] bg-[#1D1E2C]/85 text-white font-mono text-[11px] font-medium tabular-nums">
                                    {{ $video->duration }}
                                </span>
                            @endif
                        </button>

                        <div class="p-4 sm:p-5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[12px] font-medium text-primary dark:text-primary-dark-text truncate">{{ $video->client_name ?: 'Studio Original' }}</span>
                                <x-ui.status-badge :status="$video->status" />
                            </div>
                            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] line-clamp-1">{{ $video->title }}</h2>
                            @if($video->description)
                                <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#B0B0BA] line-clamp-2 leading-relaxed">{{ $video->description }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-3 border-t border-[#F0EEF7] bg-[#F9F9FE] dark:bg-[#121216] flex items-center justify-between gap-2">
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#B0B0BA]">{{ $video->producer?->name ?? 'Studio' }}</span>
                        <div class="flex items-center gap-1.5">
                            @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']) || (int) $video->user_id === (int) auth()->id())
                                <button type="button" @click="openEdit(@js($editPayload))" class="btn-base btn-secondary btn-sm min-h-[36px] sm:min-h-[30px]">
                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                            @endif
                            @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']))
                                <form action="{{ route('manage.videos.destroy', $video) }}" method="POST"
                                      data-confirm="Delete video '{{ $video->title }}'?"
                                      data-confirm-title="Delete video show">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon hover:text-[#D92D20] dark:hover:text-[#FB7185] hover:bg-[#FFF0F3] dark:hover:bg-[#31121A]" aria-label="Delete video">
                                        <x-ui.icon name="trash-2" class="w-4 h-4" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if($videos->hasPages())
            <div class="pt-1">{{ $videos->links() }}</div>
        @endif

        @if($canFeature)
            <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
                <form x-ref="vidBulkForm" action="{{ route('manage.videos.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="action" x-ref="vidBulkAction" value="publish">
                    <template x-for="id in selectedIds" :key="'vb-' + id">
                        <input type="hidden" name="video_ids[]" :value="id">
                    </template>
                    <button type="button" @click="submitBulk('publish')" class="px-3 py-1.5 rounded-full bg-[#00865A] hover:opacity-90 text-[11.5px] font-medium">Publish</button>
                    <button type="button" @click="submitBulk('draft')" class="px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-[11.5px] font-medium">Draft</button>
                    <button type="button" @click="submitBulk('feature')" class="px-3 py-1.5 rounded-full bg-primary hover:opacity-90 text-[11.5px] font-medium">Feature</button>
                    <x-ui.hold-button label="Hold to delete"
                                      holding-label="Keep holding..."
                                      done-label="Deleting..."
                                      icon="trash-2"
                                      variant="danger"
                                      :duration="850"
                                      @hold-confirmed="submitBulk('delete')" />
                </form>
            </x-ui.bulk-bar>
        @endif
    @endif

    <!-- Playback Preview Modal -->
    <x-ui.modal show="playerOpen" title="Video showcase preview" size="lg">
        <div class="space-y-3">
            <h3 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7]" x-text="playerTitle"></h3>
            <div class="aspect-video rounded-[8px] overflow-hidden bg-[#1D1E2C] border border-[#E5E7F0] dark:border-[#26262C]">
                <template x-if="playerEmbed">
                    <iframe :src="playerEmbed" class="w-full h-full" allowfullscreen></iframe>
                </template>
                <template x-if="!playerEmbed && playerSrc">
                    <video :src="playerSrc" controls autoplay class="w-full h-full"></video>
                </template>
                <template x-if="!playerEmbed && !playerSrc">
                    <div class="w-full h-full flex items-center justify-center text-white/75 text-[13px] font-semibold">No stream URL configured.</div>
                </template>
            </div>
        </div>
    </x-ui.modal>

    <!-- Create Video Modal -->
    <x-ui.modal show="createOpen" title="Add video production" description="Publish to the public Videos catalog." size="lg">
        <form action="{{ route('manage.videos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf
            <input type="hidden" name="_form_mode" value="create">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Video title <span class="text-[#D92D20] dark:text-[#FB7185]">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" class="form-input" required>
                    <x-ui.field-error field="title" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Format category <span class="text-[#D92D20] dark:text-[#FB7185]">*</span></label>
                    <x-ui.select name="category_label" :value="old('category_label', $videoFormats[0] ?? 'Original Show')" :options="$formatOpts" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Client / Series</label>
                    <input type="text" name="client_name" value="{{ old('client_name') }}" class="form-input" placeholder="e.g. Fmmedia Originals">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Duration badge</label>
                    <input type="text" name="duration" value="{{ old('duration') }}" class="form-input font-mono" placeholder="e.g. 02:18">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Description</label>
                <textarea name="description" rows="2" class="form-input !h-auto py-2.5">{{ old('description') }}</textarea>
            </div>

            <div class="p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Upload video file</label>
                        <input type="file" name="video_file" accept="video/*,.mp4,.mov,.webm" class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Or Media Library video</label>
                        <x-ui.select name="media_asset_id" :value="old('media_asset_id', '')" :options="$videoLibOpts" placeholder="Pick library video" />
                    </div>
                </div>
                <div>
                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Or YouTube / direct MP4 URL</label>
                    <input type="url" name="video_url" value="{{ old('video_url') }}" class="form-input font-mono text-[12px]" placeholder="https://youtube.com/watch?v=...">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-[#E5E7F0] dark:border-[#26262C]">
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Custom thumbnail upload</label>
                        <input type="file" name="thumbnail_file" accept="image/*" class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Or Media Library thumbnail</label>
                        <x-ui.select name="thumbnail_asset_id" :value="old('thumbnail_asset_id', '')" :options="$thumbLibOpts" placeholder="Pick library image" />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="w-48">
                    <x-ui.select name="status" :value="old('status', $canPublish ? 'published' : 'draft')" :options="$publishOpts" />
                </div>
                @if($canFeature)
                    <label class="inline-flex items-center gap-2.5 text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] cursor-pointer">
                        <span class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }} class="peer sr-only">
                            <span class="w-9 h-5 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </span>
                        <span>Feature video</span>
                    </label>
                @endif
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                <button type="button" @click="createOpen = false" class="btn-base btn-secondary btn-md">Cancel</button>
                <button type="submit" class="btn-base btn-primary btn-md">Save video</button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Edit Video Modal -->
    <x-ui.modal show="editOpen" title="Edit video production" description="Modify format tags, URLs, or publishing status." size="lg">
        <form :action="editAction" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf @method('PUT')
            <input type="hidden" name="_form_mode" value="edit">
            <input type="hidden" name="_edit_id" :value="editForm.id">
            <input type="hidden" name="_edit_action" :value="editAction">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Video title</label>
                    <input type="text" name="title" x-model="editForm.title" class="form-input" required>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Format</label>
                    <input type="hidden" name="category_label" :value="editForm.category_label">
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($videoFormats as $vf)
                            <button type="button" @click="editForm.category_label = '{{ $vf }}'"
                                    class="px-2.5 py-1 min-h-[34px] rounded-[8px] border text-[11px] font-medium transition-all"
                                    :class="editForm.category_label === '{{ $vf }}' ? 'bg-primary-soft dark:bg-primary-soft border-primary text-primary dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#B0B0BA]'">
                                {{ $vf }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Client / Series</label>
                    <input type="text" name="client_name" x-model="editForm.client_name" class="form-input">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Duration badge</label>
                    <input type="text" name="duration" x-model="editForm.duration" class="form-input font-mono">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Description</label>
                <textarea name="description" x-model="editForm.description" rows="2" class="form-input !h-auto py-2.5"></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C]">
                <div>
                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Video URL override</label>
                    <input type="url" name="video_url" x-model="editForm.video_url" class="form-input font-mono text-[12px]">
                </div>
                <div>
                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Replace thumbnail file</label>
                    <input type="file" name="thumbnail_file" accept="image/*" class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <input type="hidden" name="status" :value="editForm.status">
                <div class="inline-flex p-1 rounded-[10px] bg-primary-soft dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#26262C]">
                    @if($canPublish)
                        <button type="button" @click="editForm.status = 'published'" class="px-3 py-1.5 rounded-[7px] text-[12px] font-medium transition-all" :class="editForm.status === 'published' ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text shadow-2xs' : 'text-[#5D6078] dark:text-[#B0B0BA]'">Published</button>
                    @endif
                    <button type="button" @click="editForm.status = 'draft'" class="px-3 py-1.5 rounded-[7px] text-[12px] font-medium transition-all" :class="editForm.status === 'draft' ? 'bg-white dark:bg-[#0B0B0D] text-primary dark:text-primary-dark-text shadow-2xs' : 'text-[#5D6078] dark:text-[#B0B0BA]'">Draft</button>
                </div>

                @if($canFeature)
                    <label class="inline-flex items-center gap-2.5 text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] cursor-pointer">
                        <span class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" value="1" x-model="editForm.is_featured" class="peer sr-only">
                            <span class="w-9 h-5 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </span>
                        <span>Featured</span>
                    </label>
                @endif
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                <button type="button" @click="editOpen = false" class="btn-base btn-secondary btn-md">Cancel</button>
                <button type="submit" class="btn-base btn-primary btn-md">Update video</button>
            </div>
        </form>
    </x-ui.modal>
</div>
@endsection
