@props([
    'icon' => null,
    'eyebrow' => null,
    'title',
    'description' => null,
])

<header {{ $attributes->class(['dt-page-header']) }}>
    <div class="dt-page-header__copy">
        @if (filled($eyebrow))
            <p class="dt-page-eyebrow">
                @if (filled($icon))
                    <i class="bi {{ $icon }}" aria-hidden="true"></i>
                @endif
                <span>{{ $eyebrow }}</span>
            </p>
        @endif
        <h1 class="dt-page-title">{{ trim($title) }}</h1>
        @if (filled($description))
            <p class="dt-page-description">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="dt-page-header__actions">
            {{ $actions }}
        </div>
    @endisset
</header>
