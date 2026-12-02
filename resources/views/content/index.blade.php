@extends('layouts.app')

@section('title', 'All Posts')
@section('page_title', 'All Posts')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Content repository"
        description="Search, filter, and manage drafts, scheduled broadcasts, and published posts">
        <x-slot:actions>
            <a href="{{ route('content.create') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Create post</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <!-- Inline Filters Toolbar -->
    <form action="{{ route('content.index') }}" method="GET" class="hub-card p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <i data-lucide="search" class="w-4 h-4 text-[#71717A] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   aria-label="Search posts"
                   class="form-input pl-9"
                   placeholder="Search title, caption, or hashtags">
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5">
            <select name="status" onchange="this.form.submit()" aria-label="Filter by status" class="form-input sm:w-auto">
                <option value="">All statuses</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending review</option>
                <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Published</option>
                <option value="revision_requested" {{ request('status') === 'revision_requested' ? 'selected' : '' }}>Changes requested</option>
            </select>

            <select name="platform" onchange="this.form.submit()" aria-label="Filter by platform" class="form-input sm:w-auto">
                <option value="">All platforms</option>
                <option value="instagram" {{ request('platform') === 'instagram' ? 'selected' : '' }}>Instagram</option>
                <option value="facebook" {{ request('platform') === 'facebook' ? 'selected' : '' }}>Facebook</option>
                <option value="linkedin" {{ request('platform') === 'linkedin' ? 'selected' : '' }}>LinkedIn</option>
                <option value="youtube" {{ request('platform') === 'youtube' ? 'selected' : '' }}>YouTube</option>
                <option value="tiktok" {{ request('platform') === 'tiktok' ? 'selected' : '' }}>TikTok</option>
                <option value="twitter" {{ request('platform') === 'twitter' ? 'selected' : '' }}>X</option>
                <option value="threads" {{ request('platform') === 'threads' ? 'selected' : '' }}>Threads</option>
                <option value="whatsapp" {{ request('platform') === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
            </select>

            @if(request()->hasAny(['search', 'status', 'platform']))
                <a href="{{ route('content.index') }}" class="btn-base btn-ghost col-span-2 sm:col-span-1">Reset filters</a>
            @endif
        </div>
    </form>

    @if($contents->isEmpty())
        <x-ui.empty-state
            icon="inbox"
            title="No posts match your filters"
            description="Adjust your search criteria or start drafting a new social post."
            :actionHref="route('content.create')"
            actionLabel="Create post" />
    @else
        <!-- Desktop & Tablet Table -->
        <div class="hidden md:block hub-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E4E7] bg-[#F4F4F5] text-[#52525B] text-[12px] font-medium">
                            <th class="py-3 px-4">Post</th>
                            <th class="py-3 px-4">Author</th>
                            <th class="py-3 px-4">Destinations</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Schedule</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E4E7] text-[13px]">
                        @foreach($contents as $post)
                        <tr class="hover:bg-[#FFFBEB] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    @if($post->media->first())
                                        <x-ui.media-thumb :media="$post->media->first()" class="w-10 h-10 rounded-[8px] border border-[#E4E4E7] shrink-0" />
                                    @else
                                        <div class="w-10 h-10 rounded-[8px] bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] flex items-center justify-center shrink-0">
                                            <i data-lucide="file-text" class="w-4 h-4"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0 max-w-xs lg:max-w-md">
                                        <span class="font-semibold text-[#111114] block truncate">{{ $post->title }}</span>
                                        <span class="text-[#52525B] block truncate text-[12px] mt-0.5">{{ $post->default_caption }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <img src="{{ $post->author?->avatar_url }}" alt="" class="w-6 h-6 rounded-full object-cover">
                                    <span class="font-medium text-[#111114]">{{ $post->author?->name ?? 'Former Staff' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1 flex-wrap">
                                    @foreach($post->target_platforms ?? [] as $p)
                                        <x-ui.platform-badge :platform="$p" />
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <x-ui.status-badge :status="$post->status" />
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap tabular-nums text-[12px]">
                                @if($post->published_at)
                                    <span class="text-[#15803D] font-medium">{{ $post->published_at->format('M d, Y h:i A') }}</span>
                                @elseif($post->scheduled_at)
                                    <span class="text-[#A16207] font-semibold">{{ $post->scheduled_at->format('M d, Y h:i A') }}</span>
                                @else
                                    <span class="text-[#71717A]">&mdash;</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @can('update', $post)
                                    <a href="{{ route('content.edit', $post) }}"
                                       class="btn-icon !w-8 !h-8"
                                       aria-label="Edit {{ $post->title }}"
                                       title="Edit post">
                                        <i data-lucide="edit-2" class="w-4 h-4"></i>
                                    </a>
                                    @endcan

                                    @can('delete', $post)
                                    <form action="{{ route('content.destroy', $post) }}" method="POST" class="inline"
                                          data-confirm="Delete '{{ $post->title }}' permanently?"
                                          data-confirm-title="Delete content">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn-icon !w-8 !h-8 !text-[#DC2626] hover:!bg-[#FEF2F2] hover:!border-[#FECACA]"
                                                aria-label="Delete {{ $post->title }}"
                                                title="Delete post">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($contents->hasPages())
            <div class="p-4 border-t border-[#E4E4E7] bg-[#F4F4F5]">
                {{ $contents->links() }}
            </div>
            @endif
        </div>

        <!-- Mobile Stacked Card List (< md) -->
        <div class="md:hidden space-y-3">
            @foreach($contents as $post)
            <div class="hub-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        @if($post->media->first())
                            <x-ui.media-thumb :media="$post->media->first()" class="w-12 h-12 rounded-[10px] border border-[#E4E4E7] shrink-0" />
                        @else
                            <div class="w-12 h-12 rounded-[10px] bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] flex items-center justify-center shrink-0">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="text-[14px] font-semibold text-[#111114] line-clamp-1">{{ $post->title }}</h3>
                            <p class="text-[12px] text-[#52525B] line-clamp-2 mt-0.5">{{ $post->default_caption }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <x-ui.status-badge :status="$post->status" />
                    @foreach($post->target_platforms ?? [] as $p)
                        <x-ui.platform-badge :platform="$p" />
                    @endforeach
                </div>

                <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between gap-2 text-[12px] text-[#52525B]">
                    <div class="min-w-0">
                        <span class="block truncate font-medium text-[#111114]">{{ $post->author?->name ?? 'Former Staff' }}</span>
                        <span class="tabular-nums">
                            @if($post->published_at)
                                {{ $post->published_at->format('M d, h:i A') }}
                            @elseif($post->scheduled_at)
                                {{ $post->scheduled_at->format('M d, h:i A') }}
                            @else
                                Unscheduled
                            @endif
                        </span>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @can('delete', $post)
                        <form action="{{ route('content.destroy', $post) }}" method="POST"
                              data-confirm="Delete '{{ $post->title }}' permanently?"
                              data-confirm-title="Delete content">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon" aria-label="Delete {{ $post->title }}">
                                <i data-lucide="trash-2" class="w-4 h-4 text-[#DC2626]"></i>
                            </button>
                        </form>
                        @endcan
                        @can('update', $post)
                        <a href="{{ route('content.edit', $post) }}" class="btn-base btn-secondary btn-mobile-touch">
                            Edit
                        </a>
                        @endcan
                    </div>
                </div>
            </div>
            @endforeach

            @if($contents->hasPages())
            <div class="pt-2">
                {{ $contents->links() }}
            </div>
            @endif
        </div>
    @endif
</div>
@endsection
