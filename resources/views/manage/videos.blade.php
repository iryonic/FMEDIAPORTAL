@extends('layouts.app')

@section('title', 'Videos & Reels Management')
@section('page_title', 'Videos & Reels Showcase')

@section('content')
@php
    $canPublish = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);
    $videoFormats = $videoFormats ?? \App\Http\Controllers\ShowcaseManagementController::VIDEO_FORMATS;
    $videoPayloads = $videos->map(fn ($vid) => [
        'id' => $vid->id,
        'title' => $vid->title,
        'client_name' => $vid->client_name ?? '',
        'category_label' => $vid->category_label,
        'description' => $vid->description ?? '',
        'duration' => $vid->duration ?? '',
        'media_asset_id' => $vid->media_asset_id ? (string) $vid->media_asset_id : '',
        'media_name' => $vid->mediaAsset?->original_name ?? '',
        'thumbnail_asset_id' => $vid->thumbnail_asset_id ? (string) $vid->thumbnail_asset_id : '',
        'video_url' => $vid->video_url ?? '',
        'thumbnail_url' => $vid->thumbnail_url ?? '',
        'status' => $vid->status,
        'is_featured' => (bool) $vid->is_featured,
    ])->values()->all();
@endphp
<div x-data="manageVideosApp()" class="space-y-6">

    <x-ui.page-header
        title="Video & reel productions"
        description="Upload films or 9:16 vertical reels directly from your computer, or connect hosted streams to the public website">
        <x-slot:actions>
            <a href="{{ route('public.videos') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-mobile-touch">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span>Watch live page</span>
            </a>
            <button type="button" @click="createModal = true" class="btn-base btn-primary btn-mobile-touch">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Add video / reel</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <form action="{{ route('manage.videos.index') }}" method="GET" class="hub-card p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search videos, reels, or clients..." class="form-input pl-9">
        </div>
        <select name="status" onchange="this.form.submit()" class="form-input sm:w-auto">
            <option value="">All statuses</option>
            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
        </select>
    </form>

    @if($videos->isEmpty())
        <x-ui.empty-state
            icon="film"
            title="No videos or reels uploaded yet"
            description="Upload MP4, MOV, or WebM videos & vertical reels straight from your computer." />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($videos as $vid)
            @php
                $hasImagePoster = !empty($vid->thumbnail_url) || $vid->thumbnailAsset !== null || ($vid->mediaAsset?->thumbnail_path !== null);
            @endphp
            <div class="hub-card hub-card-hover overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="relative aspect-video bg-[#111114] border-b border-[#E4E4E7] overflow-hidden">
                        @if($hasImagePoster && $vid->resolved_thumbnail_url)
                            <img src="{{ $vid->resolved_thumbnail_url }}" alt="{{ $vid->title }}" class="w-full h-full object-cover opacity-90">
                        @elseif($vid->resolved_video_url)
                            <video src="{{ $vid->resolved_video_url }}" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                        @endif
                        @if($vid->duration)
                            <span class="absolute bottom-2 right-2 px-2 py-0.5 rounded-[6px] bg-[#111114]/85 text-white font-mono text-[11px] tabular-nums">{{ $vid->duration }}</span>
                        @endif
                    </div>

                    <div class="p-4 sm:p-5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.status-badge :status="$vid->status" />
                            <span class="text-[12px] text-[#71717A]">{{ $vid->category_label }}</span>
                        </div>
                        <h3 class="text-[16px] font-semibold text-[#111114] line-clamp-1">{{ $vid->title }}</h3>
                        <p class="text-[12px] text-[#71717A]">{{ $vid->client_name ?: 'Studio Production' }}@if($vid->is_featured) &bull; Featured @endif</p>
                        @if($vid->description)
                            <p class="text-[13px] text-[#52525B] line-clamp-2">{{ $vid->description }}</p>
                        @endif
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-3 bg-[#F4F4F5] border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    <span class="text-[12px] text-[#52525B] truncate">{{ $vid->mediaAsset ? 'Uploaded Video' : 'Stream URL' }}</span>
                    <div class="flex items-center gap-1.5 shrink-0">
                        @if($canPublish || $vid->user_id === auth()->id())
                        <button type="button" @click="openEdit(videos[{{ $loop->index }}])" class="btn-icon !w-8 !h-8" aria-label="Edit video">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                        @endif
                        @if($canPublish)
                        <form action="{{ route('manage.videos.destroy', $vid) }}" method="POST"
                              data-confirm="Delete video '{{ $vid->title }}'?"
                              data-confirm-title="Remove video">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete video">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div>{{ $videos->links() }}</div>
    @endif

    <!-- CREATE VIDEO / REEL MODAL -->
    <x-ui.modal show="createModal" title="Add video or reel" size="lg">
        <form id="create-video-form" action="{{ route('manage.videos.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vid_title" class="form-label">Title <span class="text-[#DC2626]">*</span></label>
                    <input id="vid_title" type="text" name="title" required class="form-input" placeholder="e.g. Launch Reel 2026">
                </div>
                <div>
                    <label for="vid_client" class="form-label">Client</label>
                    <input id="vid_client" type="text" name="client_name" class="form-input" placeholder="Optional client name">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vid_cat" class="form-label">Format <span class="text-[#DC2626]">*</span></label>
                    <select id="vid_cat" name="category_label" required class="form-input">
                        @foreach($videoFormats as $format)
                            <option value="{{ $format }}">{{ $format }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="vid_dur" class="form-label">Duration</label>
                    <input id="vid_dur" type="text" name="duration" class="form-input font-mono" placeholder="00:45 or 02:15">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vid_file" class="form-label">Upload video / reel from computer</label>
                    <input id="vid_file" type="file" name="video_file" accept="video/mp4,video/quicktime,video/webm,video/ogg,.mp4,.mov,.webm,.m4v" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                    <x-ui.field-error field="video_file" />
                </div>
                <div>
                    <label for="vid_asset" class="form-label">Or pick library video</label>
                    <select id="vid_asset" name="media_asset_id" class="form-input">
                        <option value="">None</option>
                        @foreach($videoAssets as $va)
                            <option value="{{ $va->id }}">{{ $va->original_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vid_url" class="form-label">Or external stream URL (YouTube / MP4)</label>
                    <input id="vid_url" type="url" name="video_url" class="form-input" placeholder="https://www.youtube.com/watch?v=...">
                    <x-ui.field-error field="video_url" />
                </div>
                <div>
                    <label for="vid_thumb_file" class="form-label">Upload poster thumbnail (optional)</label>
                    <input id="vid_thumb_file" type="file" name="thumbnail_file" accept="image/*" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="vid_thumb_asset" class="form-label">Or library poster image</label>
                    <select id="vid_thumb_asset" name="thumbnail_asset_id" class="form-input">
                        <option value="">Auto / none</option>
                        @foreach($imageAssets as $ia)
                            <option value="{{ $ia->id }}">{{ $ia->original_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="vid_thumb_url" class="form-label">Or poster image URL</label>
                    <input id="vid_thumb_url" type="url" name="thumbnail_url" class="form-input" placeholder="https://...">
                </div>
            </div>

            <div>
                <label for="vid_desc" class="form-label">Production notes</label>
                <textarea id="vid_desc" name="description" rows="2" class="form-input" placeholder="Credits, camera notes, and brief context..."></textarea>
            </div>

            @if($canPublish)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pt-2">
                <div>
                    <label for="vid_status" class="form-label">Visibility</label>
                    <select id="vid_status" name="status" class="form-input">
                        <option value="published">Published on live site</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" class="w-4 h-4 rounded-[4px] accent-[#111114]">
                    <span class="text-[13px] font-medium text-[#111114]">Feature on homepage reel</span>
                </label>
            </div>
            @else
                <input type="hidden" name="status" value="draft">
            @endif
        </form>
        <x-slot:footer>
            <button type="button" @click="createModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="create-video-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save video</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- EDIT VIDEO MODAL -->
    <x-ui.modal show="editModal" title="Edit video or reel" size="lg">
        <form id="edit-video-form" :action="'/manage/videos/' + selected.id" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Title <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="title" x-model="selected.title" required class="form-input">
                </div>
                <div>
                    <label class="form-label">Client / Desk</label>
                    <input type="text" name="client_name" x-model="selected.client_name" class="form-input">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Format</label>
                    <select name="category_label" class="form-input" x-model="selected.category_label">
                        @foreach($videoFormats as $format)
                            <option value="{{ $format }}">{{ $format }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Duration</label>
                    <input type="text" name="duration" x-model="selected.duration" class="form-input font-mono">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Replace video file from computer</label>
                    <input type="file" name="video_file" accept="video/mp4,video/quicktime,video/webm,video/ogg,.mp4,.mov,.webm,.m4v" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                    <p x-show="selected.media_name" class="text-[11px] text-[#71717A] mt-1">
                        Attached file: <span class="font-medium text-[#111114]" x-text="selected.media_name"></span>
                    </p>
                </div>
                <div>
                    <label class="form-label">Or pick library video</label>
                    <select name="media_asset_id" class="form-input" x-model="selected.media_asset_id">
                        <option value="">None (use stream URL)</option>
                        @foreach($videoAssets as $va)
                            <option value="{{ $va->id }}">{{ $va->original_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Or stream URL</label>
                    <input type="url" name="video_url" x-model="selected.video_url" class="form-input">
                </div>
                <div>
                    <label class="form-label">Replace poster thumbnail</label>
                    <input type="file" name="thumbnail_file" accept="image/*" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Or library poster image</label>
                    <select name="thumbnail_asset_id" class="form-input" x-model="selected.thumbnail_asset_id">
                        <option value="">Auto / none</option>
                        @foreach($imageAssets as $ia)
                            <option value="{{ $ia->id }}">{{ $ia->original_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Or poster URL</label>
                    <input type="url" name="thumbnail_url" x-model="selected.thumbnail_url" class="form-input">
                </div>
            </div>
            <div>
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-input" x-model="selected.description"></textarea>
            </div>
            @if($canPublish)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pt-2">
                <div>
                    <label class="form-label">Visibility</label>
                    <select name="status" class="form-input" x-model="selected.status">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" x-model="selected.is_featured" class="w-4 h-4 rounded-[4px] accent-[#111114]">
                    <span class="text-[13px] font-medium text-[#111114]">Feature on homepage reel</span>
                </label>
            </div>
            @else
                <input type="hidden" name="status" value="draft">
            @endif
        </form>
        <x-slot:footer>
            <button type="button" @click="editModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="edit-video-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Update video</button>
        </x-slot:footer>
    </x-ui.modal>
</div>
@endsection

@push('scripts')
<script>
    function emptyVideoPayload() {
        return {
            id: '',
            title: '',
            client_name: '',
            category_label: 'Original Show',
            description: '',
            duration: '',
            media_asset_id: '',
            media_name: '',
            thumbnail_asset_id: '',
            video_url: '',
            thumbnail_url: '',
            status: 'published',
            is_featured: false,
        };
    }

    function manageVideosApp() {
        return {
            createModal: false,
            editModal: false,
            selected: emptyVideoPayload(),
            videos: @json($videoPayloads),
            openEdit(v) {
                this.selected = Object.assign(emptyVideoPayload(), v);
                this.editModal = true;
            }
        };
    }
</script>
@endpush
