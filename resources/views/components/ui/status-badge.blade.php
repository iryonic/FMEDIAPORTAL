@props([
    'status',
    'label' => null,
])

@php
    $normalized = strtolower((string) $status);

    [$textClass, $dotClass, $defaultLabel] = match ($normalized) {
        'draft' => ['text-[#52525B]', 'bg-[#71717A]', 'Draft'],
        'submitted', 'under_review', 'pending', 'pending_review' => ['text-[#A16207]', 'bg-[#EAB308]', 'Pending review'],
        'revision_requested' => ['text-[#A16207]', 'bg-[#F59E0B]', 'Changes requested'],
        'approved' => ['text-[#111114]', 'bg-[#FFD426]', 'Approved'],
        'scheduled' => ['text-[#111114]', 'bg-[#111114]', 'Scheduled'],
        'queued', 'processing', 'publishing' => ['text-[#A16207]', 'bg-[#EAB308]', ucfirst($normalized)],
        'published', 'connected', 'active' => ['text-[#15803D]', 'bg-[#15803D]', ucfirst($normalized)],
        'partially_published' => ['text-[#A16207]', 'bg-[#EAB308]', 'Partially published'],
        'expiring' => ['text-[#A16207]', 'bg-[#F59E0B]', 'Expiring soon'],
        'failed', 'rejected', 'error', 'disconnected', 'reauth', 'suspended', 'inactive' => ['text-[#DC2626]', 'bg-[#DC2626]', ucfirst(str_replace('_', ' ', $normalized))],
        'cancelled' => ['text-[#71717A]', 'bg-[#A1A1AA]', 'Cancelled'],
        default => ['text-[#52525B]', 'bg-[#71717A]', ucfirst(str_replace('_', ' ', $normalized))],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 text-[12px] font-medium leading-none whitespace-nowrap {$textClass}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}" aria-hidden="true"></span>
    <span>{{ $label ?? $defaultLabel }}</span>
</span>
