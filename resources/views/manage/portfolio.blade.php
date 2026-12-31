@extends('layouts.app')

@section('title', 'Portfolio Showcase CMS')
@section('page_title', 'Portfolio Projects')

@section('content')
@php
    $canPublish = auth()->user()->hasAnyRole(['Super Admin', 'Admin']) || \App\Models\SystemSetting::isAutoApproveEnabled();
    $canFeature = auth()->user()->hasAnyRole(['Super Admin', 'Admin']);

    $disciplines = [
        'Brand Campaign' => 'Brand Campaign',
        'Motion & Video' => 'Motion & Video',
        'Digital Editorial' => 'Digital Editorial',
        'Photography' => 'Photography',
    ];

    $filterDisciplines = ['' => 'All disciplines'] + $disciplines;
    $filterStatus = [
        '' => 'All statuses',
        'published' => 'Published',
        'draft' => 'Draft',
    ];

    $mediaOpts = ['' => 'None (use upload or external URL)'];
    foreach ($mediaAssets as $m) {
        $mediaOpts[(string) $m->id] = $m->original_name;
    }

    $contentOpts = ['' => 'No linked social campaign'];
    foreach ($publishedContents as $pc) {
        $contentOpts[(string) $pc->id] = \Illuminate\Support\Str::limit($pc->title ?: $pc->default_caption, 42);
    }

    $publishStatusOpts = $canPublish
        ? ['published' => 'Published on /work', 'draft' => 'Save as draft']
        : ['draft' => 'Save as draft'];
@endphp

<div class="space-y-6 pb-20 md:pb-8"
     x-data="{
        createOpen: {{ ($errors->any() && old('_form_mode') === 'create') ? 'true' : 'false' }},
        editOpen: {{ ($errors->any() && old('_form_mode') === 'edit') ? 'true' : 'false' }},
        selectedIds: [],
        pageIds: @js($projects->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values()),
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
            this.$refs.portBulkAction.value = actionName;
            this.$refs.portBulkForm.submit();
        },
        editBaseUrl: '{{ route('manage.portfolio.update', '__ID__') }}',
        editAction: '{{ old('_edit_action', '') }}',
        editForm: {
            id: {{ old('_edit_id', 'null') }},
            title: @js(old('title', '')),
            client_name: @js(old('client_name', '')),
            discipline: @js(old('discipline', 'Brand Campaign')),
            summary: @js(old('summary', '')),
            deliverables: @js(old('deliverables', '')),
            metrics_highlight: @js(old('metrics_highlight', '')),
            media_asset_id: @js((string) old('media_asset_id', '')),
            content_id: @js((string) old('content_id', '')),
            cover_url: @js(old('cover_url', '')),
            status: @js(old('status', $canPublish ? 'published' : 'draft')),
            is_featured: {{ old('is_featured') ? 'true' : 'false' }}
        },
        openEdit(proj) {
            this.editForm = Object.assign({
                id: null, title: '', client_name: '', discipline: 'Brand Campaign', summary: '', deliverables: '', metrics_highlight: '',
                media_asset_id: '', content_id: '', cover_url: '', status: 'published', is_featured: false
            }, proj);
            this.editAction = this.editBaseUrl.replace('__ID__', proj.id);
            this.editOpen = true;
        }
     }">

    <x-ui.page-header title="Portfolio showcase gallery"
                      description="Curate brand campaigns, client deliverables, and headline impact case studies.">
        <x-slot:actions>
            <a href="{{ route('public.work') }}" target="_blank" rel="noopener noreferrer" class="btn-base btn-secondary btn-sm">
                <x-ui.icon name="external-link" class="w-4 h-4" />
                <span>Live /work</span>
            </a>
            <button type="button" @click="createOpen = true" class="btn-base btn-primary btn-sm">
                <x-ui.icon name="plus" class="w-4 h-4" />
                <span>Add project</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.filter-bar action="{{ route('manage.portfolio.index') }}"
                     search-placeholder="Search case studies or clients..."
                     :clear-url="request()->hasAny(['search', 'discipline', 'status']) ? route('manage.portfolio.index') : null">
        <div class="w-full sm:w-44">
            <x-ui.select name="discipline" :value="request('discipline', '')" :options="$filterDisciplines" placeholder="All disciplines" :submit-on-change="true" />
        </div>
        <div class="w-full sm:w-36">
            <x-ui.select name="status" :value="request('status', '')" :options="$filterStatus" placeholder="All statuses" :submit-on-change="true" />
        </div>
    </x-ui.filter-bar>

    @if($projects->isEmpty())
        <x-ui.empty-state icon="briefcase" title="No portfolio case studies yet" description="Publish client work, deliverables, and campaign impact cards to your public showcase.">
            <x-slot:action>
                <button type="button" @click="createOpen = true" class="btn-base btn-primary btn-sm">Add first project</button>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($projects as $project)
                @php
                    $cover = $project->resolved_cover_url;
                    $projPayload = [
                        'id' => $project->id,
                        'title' => $project->title,
                        'client_name' => $project->client_name ?? '',
                        'discipline' => $project->discipline,
                        'summary' => $project->summary,
                        'deliverables' => $project->deliverables ?? '',
                        'metrics_highlight' => $project->metrics_highlight ?? '',
                        'media_asset_id' => $project->media_asset_id ? (string) $project->media_asset_id : '',
                        'content_id' => $project->content_id ? (string) $project->content_id : '',
                        'cover_url' => $project->cover_url ?? '',
                        'status' => $project->status,
                        'is_featured' => (bool) $project->is_featured,
                    ];
                @endphp

                <article class="hub-card overflow-hidden flex flex-col justify-between group"
                         :class="selectedIds.includes({{ $project->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                    <div>
                        <div class="aspect-[4/3] bg-primary-soft dark:bg-[#141418] relative overflow-hidden">
                            @if($cover)
                                <img src="{{ $cover }}"
                                     alt="{{ $project->title }}"
                                     class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div style="display: none;" class="w-full h-full items-center justify-center text-[#5D6078] dark:text-[#B0B0BA]">
                                    <x-ui.icon name="image" class="w-9 h-9" />
                                </div>
                            @else
                                <div class="w-full h-full flex items-center justify-center text-[#5D6078] dark:text-[#B0B0BA]">
                                    <x-ui.icon name="image" class="w-9 h-9" />
                                </div>
                            @endif
                            <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                @if($canFeature)
                                    <span class="rounded-[8px] bg-white/95 dark:bg-black/80 p-1 shadow-xs inline-flex mr-0.5 transition-opacity"
                                          :class="selectedIds.includes({{ $project->id }}) ? 'opacity-100 ring-1 ring-primary' : 'sm:opacity-0 sm:group-hover:opacity-100 focus-within:opacity-100'">
                                        <x-ui.checkbox ::checked="selectedIds.includes({{ $project->id }})"
                                                       @change="toggleSelect({{ $project->id }})"
                                                       aria-label="Select {{ $project->title }}" />
                                    </span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full bg-white/95 dark:bg-[#0B0B0D]/95 text-[#1D1E2C] dark:text-[#F5F5F7] text-[11px] font-medium border border-[#E5E7F0] dark:border-[#26262C]">
                                    {{ $project->discipline }}
                                </span>
                                @if($project->is_featured)
                                    <span class="px-2.5 py-0.5 rounded-full bg-primary text-[var(--color-on-primary)] text-[11px] font-medium">Featured</span>
                                @endif
                            </div>
                            <div class="absolute top-3 right-3">
                                <x-ui.status-badge :status="$project->status" />
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 space-y-2">
                            @if($project->client_name)
                                <div class="text-[12px] font-medium text-primary dark:text-primary-dark-text">{{ $project->client_name }}</div>
                            @endif
                            <h2 class="text-[15.5px] font-semibold text-[#1D1E2C] dark:text-[#F5F5F7] leading-snug line-clamp-1">{{ $project->title }}</h2>
                            <p class="text-[12.5px] font-normal text-[#5D6078] dark:text-[#B0B0BA] line-clamp-2 leading-relaxed">{{ $project->summary }}</p>

                            @if($project->metrics_highlight || $project->deliverables)
                                <div class="pt-1 flex flex-wrap gap-1.5 text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7]">
                                    @if($project->metrics_highlight)
                                        <span class="px-2 py-0.5 rounded-[7px] bg-[#E8F8F1] dark:bg-[#0C3526] text-[#00865A] dark:text-[#34D399]">{{ $project->metrics_highlight }}</span>
                                    @endif
                                    @if($project->deliverables)
                                        <span class="px-2 py-0.5 rounded-[7px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#B0B0BA]">{{ \Illuminate\Support\Str::limit($project->deliverables, 28) }}</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-3 border-t border-[#F0EEF7] bg-[#F9F9FE] dark:bg-[#121216] flex items-center justify-between gap-2">
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#B0B0BA]">By {{ $project->author?->name ?? 'Studio' }}</span>
                        <div class="flex items-center gap-1.5">
                            @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']) || (int) $project->user_id === (int) auth()->id())
                                <button type="button" @click="openEdit(@js($projPayload))" class="btn-base btn-secondary btn-sm min-h-[36px] sm:min-h-[30px]">
                                    <x-ui.icon name="pencil" class="w-3.5 h-3.5" />
                                    <span>Edit</span>
                                </button>
                            @endif
                            @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin']))
                                <form action="{{ route('manage.portfolio.destroy', $project) }}" method="POST"
                                      data-confirm="Delete portfolio case study '{{ $project->title }}'?"
                                      data-confirm-title="Delete project">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon hover:text-[#D92D20] dark:hover:text-[#FB7185] hover:bg-[#FFF0F3] dark:hover:bg-[#31121A]" aria-label="Delete project">
                                        <x-ui.icon name="trash-2" class="w-4 h-4" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        @if($projects->hasPages())
            <div class="pt-1">{{ $projects->links() }}</div>
        @endif

        @if($canFeature)
            <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
                <form x-ref="portBulkForm" action="{{ route('manage.portfolio.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                    @csrf
                    <input type="hidden" name="action" x-ref="portBulkAction" value="publish">
                    <template x-for="id in selectedIds" :key="'pb-' + id">
                        <input type="hidden" name="project_ids[]" :value="id">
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

    <!-- Create Portfolio Modal -->
    <x-ui.modal show="createOpen" title="Add portfolio case study" description="Publish a visual showcase item to /work." size="lg">
        <form action="{{ route('manage.portfolio.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf
            <input type="hidden" name="_form_mode" value="create">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Project title <span class="text-[#D92D20] dark:text-[#FB7185]">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" class="form-input" required>
                    <x-ui.field-error field="title" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Client / Brand</label>
                    <input type="text" name="client_name" value="{{ old('client_name') }}" class="form-input" placeholder="e.g. Bharat Mobility">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Discipline <span class="text-[#D92D20] dark:text-[#FB7185]">*</span></label>
                    <x-ui.select name="discipline" :value="old('discipline', 'Brand Campaign')" :options="$disciplines" />
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Deliverables</label>
                    <input type="text" name="deliverables" value="{{ old('deliverables') }}" class="form-input" placeholder="Reels, Film, Print">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Impact highlight</label>
                    <input type="text" name="metrics_highlight" value="{{ old('metrics_highlight') }}" class="form-input" placeholder="e.g. 4.2M Reach">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Project summary <span class="text-[#D92D20] dark:text-[#FB7185]">*</span></label>
                <textarea name="summary" rows="3" class="form-input !h-auto py-2.5" required>{{ old('summary') }}</textarea>
            </div>

            <div class="p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C] space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Upload cover visual</label>
                        <input type="file" name="cover_file" accept="image/*" class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Or pick from Media Library</label>
                        <x-ui.select name="media_asset_id" :value="old('media_asset_id', '')" :options="$mediaOpts" placeholder="Pick library image..." />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Or external cover URL</label>
                        <input type="url" name="cover_url" value="{{ old('cover_url') }}" class="form-input font-mono text-[12px]" placeholder="https://...">
                    </div>
                    <div>
                        <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Linked social post (optional)</label>
                        <x-ui.select name="content_id" :value="old('content_id', '')" :options="$contentOpts" placeholder="Optional campaign link" />
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                <div class="w-48">
                    <x-ui.select name="status" :value="old('status', $canPublish ? 'published' : 'draft')" :options="$publishStatusOpts" />
                </div>
                @if($canFeature)
                    <label class="inline-flex items-center gap-2.5 text-[13px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] cursor-pointer">
                        <span class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" name="is_featured" value="1" {{ old('is_featured') ? 'checked' : '' }} class="peer sr-only">
                            <span class="w-9 h-5 rounded-full bg-[#D1D5DB] peer-checked:bg-primary transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4 after:h-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                        </span>
                        <span>Feature on homepage</span>
                    </label>
                @endif
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                <button type="button" @click="createOpen = false" class="btn-base btn-secondary btn-md">Cancel</button>
                <button type="submit" class="btn-base btn-primary btn-md">Save project</button>
            </div>
        </form>
    </x-ui.modal>

    <!-- Edit Portfolio Modal -->
    <x-ui.modal show="editOpen" title="Edit portfolio project" description="Update case study copy, cover imagery, or visibility." size="lg">
        <form :action="editAction" method="POST" enctype="multipart/form-data" class="space-y-4" data-single-submit>
            @csrf @method('PUT')
            <input type="hidden" name="_form_mode" value="edit">
            <input type="hidden" name="_edit_id" :value="editForm.id">
            <input type="hidden" name="_edit_action" :value="editAction">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Project title <span class="text-[#D92D20] dark:text-[#FB7185]">*</span></label>
                    <input type="text" name="title" x-model="editForm.title" class="form-input" required>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Client / Brand</label>
                    <input type="text" name="client_name" x-model="editForm.client_name" class="form-input">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Discipline</label>
                <input type="hidden" name="discipline" :value="editForm.discipline">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach($disciplines as $dVal => $dLbl)
                        <button type="button" @click="editForm.discipline = '{{ $dVal }}'"
                                class="min-h-[38px] px-2.5 rounded-[10px] border text-[12px] font-medium transition-all"
                                :class="editForm.discipline === '{{ $dVal }}' ? 'bg-primary-soft dark:bg-primary-soft border-primary text-primary dark:text-primary-dark-text' : 'bg-white dark:bg-[#0B0B0D] border-[#E5E7F0] dark:border-[#26262C] text-[#5D6078] dark:text-[#B0B0BA]'">
                            {{ $dLbl }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Deliverables</label>
                    <input type="text" name="deliverables" x-model="editForm.deliverables" class="form-input">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Impact highlight</label>
                    <input type="text" name="metrics_highlight" x-model="editForm.metrics_highlight" class="form-input">
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-[#1D1E2C] dark:text-[#F5F5F7] mb-1.5">Summary</label>
                <textarea name="summary" x-model="editForm.summary" rows="3" class="form-input !h-auto py-2.5" required></textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121216] border border-[#E5E7F0] dark:border-[#26262C]">
                <div>
                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Replace cover upload</label>
                    <input type="file" name="cover_file" accept="image/*" class="block w-full text-[12px] text-[#5D6078] dark:text-[#B0B0BA] file:mr-3 file:py-1.5 file:px-3 file:rounded-[8px] file:border file:border-primary-border file:bg-primary-soft file:text-primary file:font-medium">
                </div>
                <div>
                    <label class="block text-[11.5px] font-medium text-[#5D6078] dark:text-[#B0B0BA] mb-1">Or external cover URL</label>
                    <input type="url" name="cover_url" x-model="editForm.cover_url" class="form-input font-mono text-[12px]">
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
                <button type="submit" class="btn-base btn-primary btn-md">Update project</button>
            </div>
        </form>
    </x-ui.modal>
</div>
@endsection
