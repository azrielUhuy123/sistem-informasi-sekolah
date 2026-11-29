@props([
    'href' => null,
    'label' => 'Detail',
    'disabled' => false,
    'disabledTitle' => 'Detail tidak tersedia',
    'icon' => 'bi-arrow-up-right',
])

@if ($disabled || empty($href))
    <button
        type="button"
        {{ $attributes->class(['btn', 'btn-sm', 'btn-outline-secondary', 'dt-btn-detail']) }}
        disabled
        title="{{ $disabledTitle }}"
    >
        {{ $label }}
    </button>
@else
    <a
        href="{{ $href }}"
        {{ $attributes->class(['btn', 'btn-sm', 'btn-outline-primary', 'dt-btn-detail']) }}
    >
        {{ $label }}
        @if (filled($icon))
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
        @endif
    </a>
@endif
