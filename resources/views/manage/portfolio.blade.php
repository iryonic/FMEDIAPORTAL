@extends('layouts.app')

@section('title', 'Portfolio Management')
@section('page_title', 'Portfolio Showcase')

@section('content')
@php
    $canPublish = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);
    $portfolioPayloads = $projects->map(fn ($proj) => [
        'id' => $proj->id,
        'title' => $proj->title,
        'client_name' => $proj->client_name ?? '',
        'discipline' => $proj->discipline,
        'summary' => $proj->summary,
        'deliverables' => $proj->deliverables ?? '',
        'metrics_highlight' => $proj->metrics_highlight ?? '',
        'media_asset_id' => $proj->media_asset_id ?? '',
        'content_id' => $proj->content_id ?? '',
        'cover_url' => $proj->cover_url ?? '',
        'status' => $proj->status,
        'is_featured' => (bool) $proj->is_featured,
    ])->values()->all();
@endphp
<div x-data="managePortfolioApp()" class="space-y-6">

    <x-ui.page-header
        title="Portfolio work & case studies"
        description="Curate flagship campaigns, linked social broadcasts, and production results published on the public website">
        <x-slot:actions>
            <a href="{{ route('public.work') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-mobile-touch">
                <i data-lucide="external-link" class="w-4 h-4"></i>
                <span>View live page</span>
            </a>
            <button type="button" @click="createModal = true" class="btn-base btn-primary btn-mobile-touch">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Add project</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Filter Bar -->
    <form action="{{ route('manage.portfolio.index') }}" method="GET" class="hub-card p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search projects or clients..." class="form-input pl-9">
        </div>
        <select name="discipline" onchange="this.form.submit()" class="form-input sm:w-auto">
            <option value="">All disciplines</option>
            @foreach(['Brand Campaign', 'Motion & Video', 'Digital Editorial', 'Photography'] as $d)
                <option value="{{ $d }}" {{ request('discipline') === $d ? 'selected' : '' }}>{{ $d }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="form-input sm:w-auto">
            <option value="">All statuses</option>
            <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
            <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
        </select>
    </form>

    @if($projects->isEmpty())
        <x-ui.empty-state
            icon="briefcase"
            title="No portfolio projects yet"
            description="Add a completed campaign or creative case study to publish on your media company showcase." />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($projects as $proj)
            <div class="hub-card hub-card-hover overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="aspect-[16/10] bg-[#F4F4F5] border-b border-[#E4E4E7] overflow-hidden">
                        @if($proj->resolved_cover_url)
                            <img src="{{ $proj->resolved_cover_url }}" alt="{{ $proj->title }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-[#71717A]">
                                <i data-lucide="image" class="w-8 h-8"></i>
                            </div>
                        @endif
                    </div>

                    <div class="p-4 sm:p-5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.status-badge :status="$proj->status" />
                            <span class="text-[12px] text-[#71717A]">{{ $proj->discipline }}</span>
                        </div>
                        <h3 class="text-[16px] font-semibold text-[#111114] line-clamp-1">{{ $proj->title }}</h3>
                        <p class="text-[12px] text-[#71717A]">{{ $proj->client_name ?: 'Studio Production' }}@if($proj->is_featured) &bull; Featured @endif</p>
                        <p class="text-[13px] text-[#52525B] line-clamp-2">{{ $proj->summary }}</p>
                    </div>
                </div>

                <div class="px-4 sm:px-5 py-3 bg-[#F4F4F5] border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    <span class="text-[12px] text-[#52525B] font-medium truncate">{{ $proj->metrics_highlight ?: 'Case study' }}</span>
                    <div class="flex items-center gap-1.5 shrink-0">
                        @if($canPublish || $proj->user_id === auth()->id())
                        <button type="button" @click="openEdit(projects[{{ $loop->index }}])" class="btn-icon !w-8 !h-8" aria-label="Edit project">
                            <i data-lucide="edit-2" class="w-4 h-4"></i>
                        </button>
                        @endif
                        @if($canPublish)
                        <form action="{{ route('manage.portfolio.destroy', $proj) }}" method="POST"
                              data-confirm="Delete project '{{ $proj->title }}'?"
                              data-confirm-title="Remove portfolio project">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete project">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div>{{ $projects->links() }}</div>
    @endif

    <!-- CREATE MODAL -->
    <x-ui.modal show="createModal" title="Add portfolio project" size="lg">
        <form id="create-portfolio-form" action="{{ route('manage.portfolio.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pf_title" class="form-label">Project title <span class="text-[#DC2626]">*</span></label>
                    <input id="pf_title" type="text" name="title" required class="form-input" placeholder="e.g. Global Launch Documentary">
                </div>
                <div>
                    <label for="pf_client" class="form-label">Client / Brand</label>
                    <input id="pf_client" type="text" name="client_name" class="form-input" placeholder="e.g. Acme Global">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pf_discipline" class="form-label">Discipline <span class="text-[#DC2626]">*</span></label>
                    <select id="pf_discipline" name="discipline" required class="form-input">
                        <option value="Brand Campaign">Brand Campaign</option>
                        <option value="Motion & Video">Motion & Video</option>
                        <option value="Digital Editorial">Digital Editorial</option>
                        <option value="Photography">Photography</option>
                    </select>
                </div>
                <div>
                    <label for="pf_metrics" class="form-label">Outcome / Reach highlight</label>
                    <input id="pf_metrics" type="text" name="metrics_highlight" class="form-input" placeholder="e.g. 1.8M cross-platform views">
                </div>
            </div>

            <div>
                <label for="pf_summary" class="form-label">Case study summary <span class="text-[#DC2626]">*</span></label>
                <textarea id="pf_summary" name="summary" rows="3" required class="form-input" placeholder="Describe the brief, creative approach, and production execution..."></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pf_cover_file" class="form-label">Upload cover from system</label>
                    <input id="pf_cover_file" type="file" name="cover_file" accept="image/*,video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                    <x-ui.field-error field="cover_file" />
                </div>
                <div>
                    <label for="pf_asset" class="form-label">Or choose library image</label>
                    <select id="pf_asset" name="media_asset_id" class="form-input">
                        <option value="">None</option>
                        @foreach($mediaAssets as $m)
                            <option value="{{ $m->id }}">{{ $m->original_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pf_cover_url" class="form-label">Or external image URL</label>
                    <input id="pf_cover_url" type="url" name="cover_url" class="form-input" placeholder="https://...">
                </div>
                <div>
                    <label for="pf_deliverables" class="form-label">Deliverables</label>
                    <input id="pf_deliverables" type="text" name="deliverables" class="form-input" placeholder="Hero film, 6 cutdowns, editorial set">
                </div>
            </div>

            <div>
                <label for="pf_content" class="form-label">Link published social campaign (optional)</label>
                <select id="pf_content" name="content_id" class="form-input">
                    <option value="">Standalone portfolio item</option>
                    @foreach($publishedContents as $c)
                        <option value="{{ $c->id }}">{{ $c->title }}</option>
                    @endforeach
                </select>
            </div>

            @if($canPublish)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pt-2">
                <div>
                    <label for="pf_status" class="form-label">Visibility</label>
                    <select id="pf_status" name="status" class="form-input">
                        <option value="published">Published on live site</option>
                        <option value="draft">Draft (internal only)</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" class="w-4 h-4 rounded-[4px] border-[#D4D4D8] accent-[#111114]">
                    <span class="text-[13px] font-medium text-[#111114]">Feature on company homepage</span>
                </label>
            </div>
            @else
                <input type="hidden" name="status" value="draft">
            @endif
        </form>
        <x-slot:footer>
            <button type="button" @click="createModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="create-portfolio-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Save project</button>
        </x-slot:footer>
    </x-ui.modal>

    <!-- EDIT MODAL -->
    <x-ui.modal show="editModal" title="Edit portfolio project" size="lg">
        <form id="edit-portfolio-form" :action="'/manage/portfolio/' + (selected ? selected.id : '')" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Project title <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="title" :value="selected ? selected.title : ''" required class="form-input">
                </div>
                <div>
                    <label class="form-label">Client / Brand</label>
                    <input type="text" name="client_name" :value="selected ? selected.client_name : ''" class="form-input">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Discipline</label>
                    <select name="discipline" class="form-input" x-model="selected ? selected.discipline : 'Brand Campaign'">
                        <option value="Brand Campaign">Brand Campaign</option>
                        <option value="Motion & Video">Motion & Video</option>
                        <option value="Digital Editorial">Digital Editorial</option>
                        <option value="Photography">Photography</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Outcome / Reach</label>
                    <input type="text" name="metrics_highlight" :value="selected ? selected.metrics_highlight : ''" class="form-input">
                </div>
            </div>
            <div>
                <label class="form-label">Case study summary <span class="text-[#DC2626]">*</span></label>
                <textarea name="summary" rows="3" required class="form-input" x-text="selected ? selected.summary : ''"></textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Deliverables</label>
                    <input type="text" name="deliverables" :value="selected ? selected.deliverables : ''" class="form-input">
                </div>
                <div>
                    <label class="form-label">Replace cover from system</label>
                    <input type="file" name="cover_file" accept="image/*,video/mp4,video/quicktime,video/webm,.mp4,.mov,.webm" class="form-input file:mr-3 file:py-1 file:px-2.5 file:rounded-[6px] file:border-0 file:bg-[#111114] file:text-[#FFD426] file:text-[12px] file:font-semibold">
                </div>
            </div>
            <div>
                <label class="form-label">Or cover image URL</label>
                <input type="url" name="cover_url" :value="selected ? selected.cover_url : ''" class="form-input">
            </div>

            @if($canPublish)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pt-2">
                <div>
                    <label class="form-label">Visibility</label>
                    <select name="status" class="form-input" x-model="selected ? selected.status : 'draft'">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2.5 pt-5 cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" :checked="selected && selected.is_featured" class="w-4 h-4 rounded-[4px] accent-[#111114]">
                    <span class="text-[13px] font-medium text-[#111114]">Feature on homepage</span>
                </label>
            </div>
            @else
                <input type="hidden" name="status" value="draft">
            @endif
        </form>
        <x-slot:footer>
            <button type="button" @click="editModal = false" class="btn-base btn-secondary btn-mobile-touch w-full sm:w-auto">Cancel</button>
            <button type="submit" form="edit-portfolio-form" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">Update project</button>
        </x-slot:footer>
    </x-ui.modal>
</div>
@endsection

@push('scripts')
<script>
    function managePortfolioApp() {
        return {
            createModal: false,
            editModal: false,
            selected: null,
            projects: @json($portfolioPayloads),
            openEdit(proj) {
                this.selected = Object.assign({}, proj);
                this.editModal = true;
            }
        };
    }
</script>
@endpush
