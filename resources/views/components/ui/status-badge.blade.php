@props([
    'status',
    'label' => null,
])

@php
    $normalized = strtolower((string) $status);

    [$bgClass, $textClass, $dotClass, $iconName, $defaultLabel] = match ($normalized) {
        'draft' => ['bg-[#F4F5FF] dark:bg-[#141418] border-[#E5E7F0] dark:border-[#24242D]', 'text-[#5D6078] dark:text-[#A1A1AA]', 'bg-[#8E92A6]', null, 'Draft'],
        'submitted', 'under_review', 'pending', 'pending_review', 'pending_approval' => ['bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 dark:border-amber-500/30', 'text-[#B45309] dark:text-amber-300', 'bg-[#D97706] dark:bg-amber-400', null, 'Pending approval'],
        'revision_requested' => ['bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 dark:border-amber-500/30', 'text-[#B45309] dark:text-amber-300', 'bg-[#D97706]', null, 'Changes requested'],
        'approved' => ['bg-[#E8F7F0] dark:bg-emerald-500/15 border-[#00865A]/25 dark:border-emerald-500/30', 'text-[#00865A] dark:text-emerald-400', 'bg-[#00865A] dark:bg-emerald-400', 'check', 'Approved'],
        'scheduled' => ['bg-[#EFF6FF] dark:bg-sky-500/15 border-[#1D4ED8]/25 dark:border-sky-500/30', 'text-[#1D4ED8] dark:text-sky-400', 'bg-[#1D4ED8] dark:bg-sky-400', null, 'Scheduled'],
        'queued', 'processing', 'publishing' => ['bg-primary-soft dark:bg-primary/20 border-primary-border dark:border-primary/35', 'text-primary-ink dark:text-primary-dark-text', 'bg-primary dark:bg-primary', null, ucfirst($normalized)],
        'published', 'connected', 'active' => ['bg-[#E8F7F0] dark:bg-emerald-500/15 border-[#00865A]/25 dark:border-emerald-500/30', 'text-[#00865A] dark:text-emerald-400', 'bg-[#00865A] dark:bg-emerald-400', 'check-circle-2', ucfirst($normalized)],
        'manual_action_required' => ['bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 dark:border-amber-500/30', 'text-[#B45309] dark:text-amber-300', 'bg-[#D97706] dark:bg-amber-400', 'alert-circle', 'Manual step'],
        'partially_published' => ['bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 dark:border-amber-500/30', 'text-[#B45309] dark:text-amber-300', 'bg-[#D97706]', null, 'Partial'],
        'expiring' => ['bg-[#FEF4E6] dark:bg-amber-500/15 border-[#B45309]/25 dark:border-amber-500/30', 'text-[#B45309] dark:text-amber-300', 'bg-[#D97706]', null, 'Expiring soon'],
        'failed', 'rejected', 'error', 'disconnected', 'reauth', 'suspended', 'inactive' => ['bg-[#FEF2F2] dark:bg-rose-500/15 border-[#D92D20]/25 dark:border-rose-500/30', 'text-[#D92D20] dark:text-rose-400', 'bg-[#D92D20] dark:bg-rose-400', 'alert-octagon', ucfirst(str_replace('_', ' ', $normalized))],
        'archived', 'cancelled' => ['bg-[#F4F5FF] dark:bg-[#141418] border-[#E5E7F0] dark:border-[#24242D]', 'text-[#5D6078] dark:text-[#A1A1AA]', 'bg-[#8E92A6]', null, ucfirst($normalized)],
        default => ['bg-[#F4F5FF] dark:bg-[#141418] border-[#E5E7F0] dark:border-[#24242D]', 'text-[#5D6078] dark:text-[#A1A1AA]', 'bg-[#8E92A6]', null, ucfirst(str_replace('_', ' ', $normalized))],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[6px] border text-[12px] font-medium leading-none whitespace-nowrap {$bgClass} {$textClass}"]) }}>
    @if($iconName)
        <x-ui.icon :name="$iconName" class="w-3 h-3 shrink-0" />
    @else
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}" aria-hidden="true"></span>
    @endif
    <span>{{ $label ?? $defaultLabel }}</span>
</span>
