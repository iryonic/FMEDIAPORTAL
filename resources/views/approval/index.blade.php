@extends('layouts.app')

@section('title', 'Approvals')
@section('page_title', 'Approval Desk')

@section('content')
@php
    $isSuperAdmin = auth()->user()->hasRole('Super Admin');
    $deskItems = $submissions->getCollection()->map(function ($item) {
        $firstMedia = $item->media->first();
        return [
            'id' => $item->id,
            'title' => $item->title ?: 'Untitled submission',
            'caption' => $item->default_caption ?: '',
            'hashtags' => $item->default_hashtags ?: '',
            'notes' => $item->internal_notes ?: '',
            'status' => $item->status,
            'content_type' => ucfirst(str_replace('_', ' ', $item->content_type ?: 'post')),
            'author' => $item->author?->name ?? 'Creator',
            'avatar' => $item->author?->local_avatar_url ?? '',
            'initials' => $item->author?->initials ?? 'C',
            'submitted_human' => $item->updated_at->diffForHumans(),
            'submitted_exact' => $item->updated_at->format('M j, Y · h:i A'),
            'category' => $item->category?->name,
            'campaign' => $item->campaign?->name,
            'platforms' => $item->target_platforms ?? [],
            'thumb' => $firstMedia?->thumbnail_url,
            'media_url' => $firstMedia?->url,
            'is_video' => (bool) $firstMedia?->is_video,
            'media_count' => $item->media->count(),
            'show_url' => route('approvals.show', $item),
            'approve_url' => route('approvals.approve', $item),
            'edit_url' => route('content.edit', $item),
        ];
    })->values();

    $creatorOpts = ['' => 'All creators'];
    foreach ($creators as $cr) { $creatorOpts[(string) $cr->id] = $cr->name; }

    $campaignOpts = ['' => 'All campaigns'];
    foreach ($campaigns as $ca) { $campaignOpts[(string) $ca->id] = $ca->name; }
@endphp

<div class="space-y-5 pb-20 md:pb-8"
     x-data="{
        items: @js($deskItems),
        activeId: {{ $deskItems->first()['id'] ?? 'null' }},
        selectedIds: [],
        pageIds: @js($deskItems->pluck('id')->map(fn ($id) => (int) $id)->values()),
        get activeItem() {
            return this.items.find(i => i.id === this.activeId) || this.items[0] || null;
        },
        selectRow(id, showUrl) {
            if (window.innerWidth < 1280) {
                window.location.href = showUrl;
                return;
            }
            this.activeId = id;
        },
        toggleBulk(id) {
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
        }
     }">

    <x-ui.page-header
        title="Approval desk"
        description="Collaborate with creators, inspect media previews, and clear content into publishing.">
        <x-slot:actions>
            @if($submissions->total() > 0)
                <form action="{{ route('approvals.bulk-approve') }}" method="POST"
                      data-confirm="Approve and queue all {{ $submissions->total() }} pending submission(s)?"
                      data-confirm-title="Approve all submissions">
                    @csrf
                    <input type="hidden" name="approve_all" value="1">
                    @if(request('creator_id'))<input type="hidden" name="creator_id" value="{{ request('creator_id') }}">@endif
                    @if(request('campaign_id'))<input type="hidden" name="campaign_id" value="{{ request('campaign_id') }}">@endif
                    <button type="submit" class="btn-base btn-primary btn-sm">
                        <x-ui.icon name="check-check" class="w-4 h-4" />
                        <span>Approve all ({{ $submissions->total() }})</span>
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Governance Strip (Auto-Approve Toggle for Super Admin) -->
    <div class="hub-card px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $autoApproveEnabled ? 'border-[#00865A]/30 bg-[#E8F7F0]/50 dark:bg-emerald-500/10' : '' }}">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-9 h-9 rounded-[8px] flex items-center justify-center shrink-0 {{ $autoApproveEnabled ? 'bg-[#00865A] text-white' : 'bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text' }}">
                <x-ui.icon :name="$autoApproveEnabled ? 'zap' : 'shield-check'" class="w-4 h-4" />
            </span>
            <div class="min-w-0">
                <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block">
                    {{ $autoApproveEnabled ? 'Auto-Approve mode is active' : 'Editorial review gate is active' }}
                </span>
                <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] block leading-snug">
                    {{ $autoApproveEnabled ? 'Creator submissions publish directly without manual approval.' : 'Creators submit drafts here for editor sign-off before release.' }}
                </span>
            </div>
        </div>

        @if($isSuperAdmin)
            <form action="{{ route('approvals.toggle-auto-approve') }}" method="POST" class="shrink-0" data-single-submit>
                @csrf
                <input type="hidden" name="auto_approve_creator_content" value="{{ $autoApproveEnabled ? '0' : '1' }}">
                <button type="submit" class="btn-base btn-sm {{ $autoApproveEnabled ? 'btn-secondary' : 'btn-soft' }}">
                    {{ $autoApproveEnabled ? 'Require approval gate' : 'Enable auto-approve' }}
                </button>
            </form>
        @endif
    </div>

    <!-- Filters -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form action="{{ route('approvals.index') }}" method="GET" class="flex flex-wrap items-center gap-2 flex-1">
            <div class="w-44">
                <x-ui.select name="creator_id" size="sm" placeholder="All creators" :options="$creatorOpts" :value="request('creator_id', '')" :submitOnChange="true" />
            </div>
            <div class="w-44">
                <x-ui.select name="campaign_id" size="sm" placeholder="All campaigns" :options="$campaignOpts" :value="request('campaign_id', '')" :submitOnChange="true" />
            </div>
            @if(request()->filled('creator_id') || request()->filled('campaign_id'))
                <a href="{{ route('approvals.index') }}" class="btn-base btn-ghost btn-sm !text-primary dark:!text-primary-dark-text">Reset</a>
            @endif
        </form>
    </div>

    @if($submissions->isEmpty())
        <x-ui.empty-state
            icon="check-circle-2"
            title="Approval queue is clear"
            description="No pending submissions are waiting for review right now."
            :actionHref="route('content.index')"
            actionLabel="Browse content library" />
    @else
        <!-- 2-PANE COLLABORATION DESK (Desktop xl+) + CLEAN MOBILE LIST -->
        <div class="flex items-center justify-between gap-2 px-1">
            <x-ui.checkbox ::checked="isAllSelected()"
                           ::indeterminate.prop="isIndeterminate()"
                           @change="toggleSelectAllPage()"
                           label="Select all submissions on page" />
            <span class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] tabular-nums">{{ $submissions->total() }} pending</span>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
            <!-- Left Queue List -->
            <div class="xl:col-span-5 space-y-2.5">
                @foreach($submissions as $item)
                    @php
                        $firstMedia = $item->media->first();
                        $showUrl = route('approvals.show', $item);
                    @endphp
                    <div class="hub-card p-3.5 transition-colors cursor-pointer flex items-start gap-3"
                         :class="activeId === {{ $item->id }} ? 'xl:border-primary xl:bg-primary-soft/45 dark:xl:bg-primary/15 xl:ring-1 xl:ring-primary' : 'hover:border-primary-border dark:hover:border-primary/45'"
                         @click="selectRow({{ $item->id }}, '{{ $showUrl }}')">
                        <div class="pt-1 shrink-0" @click.stop>
                            <x-ui.checkbox ::checked="selectedIds.includes({{ $item->id }})"
                                           @change="toggleBulk({{ $item->id }})"
                                           aria-label="Select submission" />
                        </div>

                        <div class="w-11 h-11 rounded-[8px] border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] shrink-0 overflow-hidden">
                            @if($firstMedia)
                                <x-ui.media-thumb :media="$firstMedia" class="w-full h-full" />
                            @else
                                <div class="w-full h-full flex items-center justify-center text-primary-ink dark:text-primary-dark-text"><x-ui.icon name="file-text" class="w-4 h-4" /></div>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[13.5px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] truncate">{{ $item->title ?: 'Untitled submission' }}</span>
                                <span class="text-[11px] font-normal text-[#5D6078] dark:text-[#A1A1AA] shrink-0">{{ $item->updated_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-[12px] font-normal text-[#5D6078] dark:text-[#A1A1AA] line-clamp-1 mt-0.5">{{ $item->default_caption ?: 'No caption written' }}</p>
                            <div class="flex flex-wrap items-center gap-2 mt-1.5 text-[11px] font-medium">
                                <span class="px-2 py-0.5 rounded-[5px] bg-[#FEF4E6] dark:bg-amber-500/15 text-[#B45309] dark:text-amber-300">Pending</span>
                                <span class="text-[#5D6078] dark:text-[#A1A1AA]">{{ $item->author?->name ?? 'Creator' }}</span>
                                <span class="text-primary-ink dark:text-primary-dark-text">{{ count($item->target_platforms ?? []) }} channel(s)</span>
                            </div>
                        </div>

                        <a href="{{ $showUrl }}" @click.stop class="xl:hidden btn-base btn-soft btn-sm shrink-0">Review</a>
                    </div>
                @endforeach

                <div class="pt-2">{{ $submissions->links() }}</div>
            </div>

            <!-- Right Desktop Sticky Review Panel -->
            <aside class="hidden xl:block xl:col-span-7 sticky top-20">
                <template x-if="activeItem">
                    <div class="hub-card overflow-hidden">
                        <header class="px-5 py-4 border-b border-[#E5E7F0] dark:border-[#1E1E24] bg-[#F9F9FE] dark:bg-[#121215] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="activeItem.avatar">
                                    <img :src="activeItem.avatar" :alt="activeItem.author" class="w-9 h-9 rounded-[8px] border border-primary-border dark:border-[#2C2C36] object-cover shrink-0">
                                </template>
                                <template x-if="!activeItem.avatar">
                                    <span class="w-9 h-9 rounded-[8px] bg-primary-soft text-primary-ink dark:text-primary-dark-text border border-primary-border text-[12px] font-semibold inline-flex items-center justify-center shrink-0" x-text="activeItem.initials || 'C'"></span>
                                </template>
                                <div class="min-w-0">
                                    <span class="text-[14px] font-medium text-[#1D1E2C] dark:text-[#F4F4F6] block truncate" x-text="activeItem.author"></span>
                                    <span class="text-[11.5px] font-normal text-[#5D6078] dark:text-[#A1A1AA]" x-text="activeItem.content_type + ' · Submitted ' + activeItem.submitted_exact"></span>
                                </div>
                            </div>

                            <a :href="activeItem.show_url" class="btn-base btn-secondary btn-sm shrink-0">
                                <span>Full workbench</span>
                            </a>
                        </header>

                        <div class="p-5 space-y-4">
                            <div>
                                <h3 class="text-[17px] font-semibold text-[#1D1E2C] dark:text-[#F4F4F6]" x-text="activeItem.title"></h3>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <template x-for="p in (activeItem.platforms || [])" :key="'desk-p-' + p">
                                        <span class="px-2.5 py-0.5 rounded-[5px] bg-primary-soft dark:bg-primary/18 text-primary-ink dark:text-primary-dark-text text-[11.5px] font-medium capitalize" x-text="p"></span>
                                    </template>
                                    <span x-show="activeItem.category" class="px-2.5 py-0.5 rounded-[5px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] text-[#5D6078] dark:text-[#A1A1AA] text-[11.5px] font-medium" x-text="activeItem.category"></span>
                                </div>
                            </div>

                            <template x-if="activeItem.notes">
                                <div class="p-3 rounded-[8px] bg-[#FEF4E6] dark:bg-amber-500/15 border border-[#B45309]/25 text-[12.5px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6]">
                                    <span class="text-[#B45309] dark:text-amber-300 font-medium block text-[11px] uppercase mb-0.5">Creator note</span>
                                    <span x-text="activeItem.notes"></span>
                                </div>
                            </template>

                            <template x-if="activeItem.media_url">
                                <div class="rounded-[10px] overflow-hidden border border-[#E5E7F0] dark:border-[#1E1E24] bg-[#18181D] max-h-[300px] flex items-center justify-center relative">
                                    <video x-show="activeItem.is_video" :src="activeItem.media_url" :poster="activeItem.thumb || ''" controls playsinline class="w-full max-h-[300px] object-contain"></video>
                                    <img x-show="!activeItem.is_video" :src="activeItem.media_url" class="w-full max-h-[300px] object-contain">
                                    <span x-show="activeItem.media_count > 1" class="absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-[5px] bg-black/75 text-white text-[11px] font-medium" x-text="activeItem.media_count + ' assets attached'"></span>
                                </div>
                            </template>

                            <div class="p-4 rounded-[8px] bg-[#F9F9FE] dark:bg-[#121215] border border-[#E5E7F0] dark:border-[#1E1E24] space-y-2">
                                <span class="text-[11px] font-medium uppercase tracking-wider text-[#5D6078] dark:text-[#A1A1AA] block">Submitted caption</span>
                                <p class="text-[13.5px] font-normal text-[#1D1E2C] dark:text-[#F4F4F6] whitespace-pre-line leading-relaxed" x-text="activeItem.caption || 'No caption written.'"></p>
                                <p x-show="activeItem.hashtags" class="text-[12.5px] font-medium text-primary-ink dark:text-primary-dark-text" x-text="activeItem.hashtags"></p>
                            </div>
                        </div>

                        <footer class="px-5 py-4 bg-[#F9F9FE] dark:bg-[#121215] border-t border-[#E5E7F0] dark:border-[#1E1E24] flex flex-wrap items-center justify-between gap-2.5">
                            <a :href="activeItem.edit_url" class="btn-base btn-secondary btn-sm">Edit in Studio</a>
                            <div class="flex items-center gap-2">
                                <a :href="activeItem.show_url" class="btn-base btn-soft btn-sm">Request changes / Reject</a>
                                <form :action="activeItem.approve_url" method="POST" data-single-submit>
                                    @csrf
                                    <input type="hidden" name="schedule_type" value="now">
                                    <button type="submit" class="btn-base btn-primary btn-sm">
                                        <x-ui.icon name="check" class="w-4 h-4" />
                                        <span>Approve &amp; publish</span>
                                    </button>
                                </form>
                            </div>
                        </footer>
                    </div>
                </template>
            </aside>
        </div>

        <x-ui.bulk-bar select-all-expr="toggleSelectAllPage()" all-selected-expr="isAllSelected()">
            <form action="{{ route('approvals.bulk-approve') }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                @csrf
                <template x-for="id in selectedIds" :key="'ba-' + id">
                    <input type="hidden" name="content_ids[]" :value="id">
                </template>
                <button type="submit" class="px-3.5 py-1.5 rounded-[7px] bg-[#00865A] hover:opacity-90 text-[11.5px] font-medium inline-flex items-center gap-1.5 cursor-pointer">
                    <x-ui.icon name="check-check" class="w-3.5 h-3.5" />
                    <span>Approve &amp; queue</span>
                </button>
            </form>
        </x-ui.bulk-bar>
    @endif
</div>
@endsection
