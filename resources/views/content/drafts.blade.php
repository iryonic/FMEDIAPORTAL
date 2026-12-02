@extends('layouts.app')

@section('title', 'Drafts')
@section('page_title', 'Drafts')

@section('content')
<div class="space-y-6">
    <x-ui.page-header
        title="Unpublished drafts"
        description="In-progress posts not yet submitted or scheduled for publication">
        <x-slot:actions>
            <a href="{{ route('content.create') }}" class="btn-base btn-primary btn-mobile-touch w-full sm:w-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>New draft</span>
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    @if($drafts->isEmpty())
        <x-ui.empty-state
            icon="edit-3"
            title="No drafts found"
            description="Create a new post in Content Studio and save it as a draft whenever you are ready."
            :actionHref="route('content.create')"
            actionLabel="Start new draft" />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
            @foreach($drafts as $draft)
            <div class="hub-card hub-card-hover p-4 sm:p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <h3 class="text-[15px] font-semibold text-[#111114] line-clamp-1">{{ $draft->title }}</h3>
                        <span class="text-[11px] text-[#71717A] tabular-nums shrink-0">{{ $draft->updated_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-[13px] text-[#52525B] line-clamp-3 mt-1 leading-relaxed">
                        {{ $draft->default_caption ?: 'No caption written yet.' }}
                    </p>
                </div>

                <div class="pt-3.5 border-t border-[#E4E4E7] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1 flex-wrap min-w-0">
                        @foreach($draft->target_platforms ?? [] as $p)
                            <x-ui.platform-badge :platform="$p" />
                        @endforeach
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <form action="{{ route('content.destroy', $draft) }}" method="POST"
                              data-confirm="Delete this draft permanently?"
                              data-confirm-title="Delete draft">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-icon !w-9 !h-9 !text-[#DC2626] hover:!bg-[#FEF2F2]" aria-label="Delete draft" title="Delete draft">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                        <a href="{{ route('content.edit', $draft) }}" class="btn-base btn-primary btn-sm">
                            Edit
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($drafts->hasPages())
        <div>{{ $drafts->links() }}</div>
        @endif
    @endif
</div>
@endsection
