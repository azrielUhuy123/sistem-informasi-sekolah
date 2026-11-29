@props([
    'status',
    'label' => null,
    'dot' => false,
    'icon' => null,
])

@php
    $normalized = strtolower((string) $status);
    $variantClass = match ($normalized) {
        'aktif', 'approved', 'naik', 'active' => 'aktif',
        'nonaktif', 'rejected', 'tinggal', 'inactive' => 'nonaktif',
        'pending', 'menunggu' => 'pending',
        'verifikasi' => 'verifikasi',
        'selesai' => 'selesai',
        default => 'draft',
    };
    $displayLabel = $label ?? ucfirst($normalized);
@endphp

<span {{ $attributes->class(['badge-status', 'dt-status-badge', $variantClass]) }}>
    @if ($icon)
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @elseif ($dot)
        <i class="bi bi-circle-fill" aria-hidden="true"></i>
    @endif
    {{ $displayLabel }}
</span>
