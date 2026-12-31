@extends('layouts.app')

@section('title', 'Drafts')
@section('page_title', 'Work in Progress')

@section('content')
@php
    $leadDraft = $drafts->first();
    $otherDrafts = $drafts->skip(1);
    $pageDraftIds = $drafts->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->values();
@endphp

<div class="space-y-6 pb-20 md:pb-8"
     x-data="{
        formatFilter: 'all',
        selectedIds: [],
        pageIds: @js($pageDraftIds),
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
            this.$refs.draftBulkAction.value = actionName;
            this.$refs.draftBulkForm.submit();
        }
     }">
    <x-ui.page-header
        title="Drafts to finish"
        description="Unfinished posts and ideas ready to pick back up in Content Studio.">
        <x-slot:actions>
            <a href="{{ route('content.index') }}" class="btn-base btn-secondary btn-sm">All content</a>
            @can('content.create')
                <a href="{{ route('content.create') }}" class="btn-base btn-primary">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    <span>New draft</span>
                </a>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @if($drafts->isEmpty())
        <x-ui.empty-state
            icon="file-edit"
            title="All drafts cleared"
            description="You have no saved work in progress right now. Start a new post whenever inspiration hits."
            :actionHref="auth()->user()->can('content.create') ? route('content.create') : null"
            actionLabel="Start fresh in Studio" />
    @else
        <!-- Selection Strip -->
        <div class="flex items-center justify-between gap-3 px-1">
            <x-ui.checkbox ::checked="isAllSelected()"
                           ::indeterminate.prop="isIndeterminate()"
                           @change="toggleSelectAllPage()"
                           label="Select all drafts on page" />
            <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">{{ $drafts->total() }} {{ Str::plural('draft', $drafts->total()) }}</span>
        </div>

        <!-- SPOTLIGHT RESUME BANNER FOR LATEST DRAFT -->
        @php
            $leadMedia = $leadDraft->media->first();
            $leadHasMedia = $leadDraft->media->isNotEmpty();
            $leadHasCopy = filled($leadDraft->default_caption);
            $leadHasChannels = !empty($leadDraft->target_platforms);
        @endphp
        <section class="hub-card p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center border-primary-border dark:border-primary/35">
            <div class="lg:col-span-5 aspect-[16/10] rounded-[10px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] overflow-hidden relative">
                @if($leadMedia)
                    <x-ui.media-thumb :media="$leadMedia" class="w-full h-full" />
                @else
                    <div class="w-full h-full flex flex-col items-center justify-center text-[#5D6078] dark:text-[#A1A1AA] gap-1.5">
                        <span class="w-10 h-10 rounded-[8px] bg-primary-soft dark:bg-primary/15 text-primary-ink dark:text-primary-dark-text flex items-center justify-center">
                            <x-ui.icon name="sparkles" class="w-5 h-5" />
                        </span>
                        <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Media not attached yet</span>
                    </div>
                @endif
                <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-[5px] bg-primary text-[var(--color-on-primary)] text-[11px] font-medium">
                    Latest draft
                </span>
                <div class="absolute top-2.5 right-2.5 z-10 rounded-[6px] bg-white/95 dark:bg-black/85 p-1">
                    <x-ui.checkbox ::checked="selectedIds.includes({{ $leadDraft->id }})"
                                   @change="toggleSelect({{ $leadDraft->id }})"
                                   aria-label="Select latest draft" />
                </div>
            </div>

            <div class="lg:col-span-7 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2 text-[12px] font-medium text-[#5D6078] dark:text-[#A1A1AA]">
                        <span class="px-2 py-0.5 rounded-[5px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text">
                            {{ ucfirst(str_replace('_', ' ', $leadDraft->content_type ?: 'post')) }}
                        </span>
                        <span>&middot;</span>
                        <span>Updated {{ $leadDraft->updated_at->diffForHumans() }}</span>
                        @if($leadDraft->author)
                            <span>&middot;</span>
                            <span>by {{ $leadDraft->author->name }}</span>
                        @endif
                    </div>

                    <h2 class="text-[19px] sm:text-[21px] font-semibold tracking-[-0.02em] text-[#1D1E2C] dark:text-[#F4F4F6] leading-snug">
                        {{ $leadDraft->title ?: 'Untitled draft #' . $leadDraft->id }}
                    </h2>

                    @if($leadDraft->default_caption)
                        <p class="text-[13px] font-normal text-[#5D6078] dark:text-[#A1A1AA] line-clamp-2 leading-relaxed">
                            {{ $leadDraft->default_caption }}
                        </p>
                    @endif

                    <!-- Draft Readiness Indicators -->
                    <div class="flex flex-wrap items-center gap-2 pt-1 text-[11.5px] font-medium">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] {{ $leadHasMedia ? 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400' : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]' }}">
                            <x-ui.icon :name="$leadHasMedia ? 'check' : 'circle'" class="w-3 h-3" />
                            <span>Media</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] {{ $leadHasCopy ? 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400' : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]' }}">
                            <x-ui.icon :name="$leadHasCopy ? 'check' : 'circle'" class="w-3 h-3" />
                            <span>Caption</span>
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[6px] {{ $leadHasChannels ? 'bg-[#E8F7F0] dark:bg-emerald-500/15 text-[#00865A] dark:text-emerald-400' : 'bg-[#F4F5FF] dark:bg-[#141418] text-[#5D6078] dark:text-[#A1A1AA]' }}">
                            <x-ui.icon :name="$leadHasChannels ? 'check' : 'circle'" class="w-3 h-3" />
                            <span>Destinations</span>
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-[#E5E7F0] dark:border-[#1E1E24]">
                    <div class="flex flex-wrap items-center gap-2">
                        @forelse(($leadDraft->target_platforms ?? []) as $p)
                            <x-ui.platform-badge :platform="$p" />
                        @empty
                            <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">Pick channels in Studio</span>
                        @endforelse
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('content.edit', $leadDraft) }}" class="btn-base btn-primary">
                            <x-ui.icon name="pen-square" class="w-4 h-4" />
                            <span>Continue editing</span>
                        </a>
                        @can('delete', $leadDraft)
                            <form action="{{ route('content.destroy', $leadDraft) }}" method="POST" data-confirm="Delete this draft permanently?" data-confirm-type="danger">
                                @csrf @method('DELETE')
                                <x-ui.icon-button type="submit" icon="trash-2" label="Delete draft" tone="danger" />
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </section>

        @if($otherDrafts->isNotEmpty())
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-[15px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]">Earlier saved drafts</h2>
                    <div class="inline-flex items-center gap-1 p-1 rounded-[8px] bg-[#F4F5FF] dark:bg-[#141418] border border-[#E5E7F0] dark:border-[#1E1E24]">
                        @foreach(['all' => 'All', 'image_post' => 'Image', 'video_post' => 'Video', 'story_status' => 'Story', 'carousel' => 'Carousel'] as $fKey => $fLbl)
                            <button type="button"
                                    @click="formatFilter = '{{ $fKey }}'"
                                    class="px-2.5 py-1 min-h-[28px] rounded-[6px] text-[12px] font-medium transition-colors cursor-pointer"
                                    :class="formatFilter === '{{ $fKey }}' ? 'bg-white dark:bg-[#0B0B0D] text-primary-ink dark:text-primary-dark-text border border-[#E5E7F0] dark:border-[#24242D]' : 'text-[#5D6078] dark:text-[#A1A1AA] hover:text-[#1D1E2C] dark:hover:text-white'">
                                {{ $fLbl }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-2.5">
                    @foreach($otherDrafts as $draft)
                        @php $dMedia = $draft->media->first(); @endphp
                        <div x-show="formatFilter === 'all' || formatFilter === '{{ $draft->content_type }}'"
                             class="hub-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-primary-border dark:hover:border-primary/45 transition-colors"
                             :class="selectedIds.includes({{ $draft->id }}) ? 'ring-2 ring-primary border-primary' : ''">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <x-ui.checkbox ::checked="selectedIds.includes({{ $draft->id }})"
                                               @change="toggleSelect({{ $draft->id }})"
                                               aria-label="Select draft {{ $draft->id }}"
                                               wrapperClass="shrink-0" />
                                <div class="w-14 h-11 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] shrink-0 overflow-hidden">
                                    @if($dMedia)
                                        <x-ui.media-thumb :media="$dMedia" class="w-full h-full" />
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-[#5D6078] dark:text-[#A1A1AA]"><x-ui.icon name="file-edit" class="w-4 h-4" /></div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('content.edit', $draft) }}" class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] hover:text-primary dark:hover:text-primary-dark-text inline-flex items-center min-h-[24px] truncate max-w-full">
                                        {{ $draft->title ?: Str::limit($draft->default_caption ?: 'Untitled draft #' . $draft->id, 55) }}
                                    </a>
                                    <div class="flex flex-wrap items-center gap-2 mt-1 text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]">
                                        <x-ui.status-badge status="draft" />
                                        <span>{{ ucfirst(str_replace('_', ' ', $draft->content_type)) }}</span>
                                        <span>&middot;</span>
                                        <span>Edited {{ $draft->updated_at->diffForHumans() }}</span>
                                        @foreach(($draft->target_platforms ?? []) as $p)
                                            <x-ui.platform-badge :platform="$p" />
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 justify-end">
                                @can('content.create')
                                    <x-ui.icon-button icon="copy" label="Duplicate draft" :href="route('content.create', ['duplicate_from' => $draft->id])" />
                                @endcan
                                <a href="{{ route('content.edit', $draft) }}" class="btn-base btn-soft btn-sm">
                                    <span>Resume</span>
                                </a>
                                @can('delete', $draft)
                                    <form action="{{ route('content.destroy', $draft) }}" method="POST" data-confirm="Delete this draft permanently?" data-confirm-type="danger">
                                        @csrf @method('DELETE')
                                        <x-ui.icon-button type="submit" icon="trash-2" label="Delete draft" tone="danger" />
                                    </form>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="pt-2">
            {{ $drafts->links() }}
        </div>

        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <form x-ref="draftBulkForm" action="{{ route('content.bulk') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                @csrf
                <input type="hidden" name="action" x-ref="draftBulkAction" value="submit">
                <template x-for="id in selectedIds" :key="'db-' + id">
                    <input type="hidden" name="content_ids[]" :value="id">
                </template>
                <button type="button" @click="submitBulk('submit')" class="px-3 py-1.5 rounded-[7px] bg-[#00865A] hover:opacity-90 text-[11.5px] font-medium cursor-pointer">
                    Submit / Queue
                </button>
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
</div>
@endsection
