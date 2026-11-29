@props([
    'name',
    'meta' => null,
    'icon' => 'bi-person-fill',
    'avatar' => true,
])

<div {{ $attributes->class(['dt-identity']) }}>
    @if ($avatar)
        <span class="dt-avatar" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
    @endif
    <div class="dt-identity__copy">
        <span class="dt-identity__name">{{ $name }}</span>
        @if (filled($meta))
            <span class="dt-identity__meta">{{ $meta }}</span>
        @endif
    </div>
</div>
