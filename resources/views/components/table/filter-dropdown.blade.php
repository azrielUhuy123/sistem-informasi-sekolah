@props([
    'groups' => [],
    'label' => 'Filter',
    'showCount' => true,
])

@php
    $resolvedGroups = collect($groups)
        ->filter(fn ($group) => is_array($group) && ! empty($group['name']) && ! empty($group['options']))
        ->map(function (array $group): array {
            $rawSelected = $group['selected'] ?? request($group['name'], []);
            $selected = is_array($rawSelected)
                ? array_values(array_filter(array_map('strval', $rawSelected), 'filled'))
                : (filled($rawSelected) ? [(string) $rawSelected] : []);

            $group['selected'] = $selected;
            return $group;
        })
        ->values();

    $activeCount = $resolvedGroups->sum(fn (array $group) => count($group['selected']));
    $isMultiGroup = $resolvedGroups->count() > 1;
@endphp

@if ($resolvedGroups->isNotEmpty())
    <div class="dt-toolbar__filter">
        <div class="dropdown" data-dt-filter-dropdown>
            <button
                type="button"
                class="btn btn-outline-secondary dt-toolbar__button dropdown-toggle"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
                aria-label="{{ $label }}"
            >
                <span class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>{{ $label }}</span>
                    @if ($showCount && $activeCount > 0)
                        <span class="badge bg-primary ms-1">{{ $activeCount }}</span>
                    @endif
                </span>
            </button>

            <div class="dropdown-menu dropdown-menu-end dt-column-menu dt-filter-menu {{ $isMultiGroup ? 'dt-filter-menu--multi' : '' }} p-3">
                @foreach ($resolvedGroups as $group)
                    <fieldset class="{{ ! $loop->last ? 'mb-3' : '' }}">
                        <legend class="dt-column-menu__title">
                            {{ $group['title'] ?? $group['name'] }}
                        </legend>

                        @foreach ($group['options'] as $option)
                            @php
                                $optionValue = is_array($option) ? ($option['value'] ?? '') : $option;
                                $optionLabel = is_array($option) ? ($option['label'] ?? $optionValue) : $option;
                            @endphp
                            <label class="dt-column-menu__option">
                                <input
                                    type="checkbox"
                                    value="{{ $optionValue }}"
                                    data-dt-filter-option
                                    data-dt-filter-name="{{ $group['name'] }}"
                                    @checked(in_array((string) $optionValue, $group['selected'], true))
                                >
                                <span>{{ $optionLabel }}</span>
                            </label>
                        @endforeach
                    </fieldset>

                    @if (! $loop->last)
                        <hr class="my-2">
                    @endif
                @endforeach

                <div class="dt-column-menu__actions">
                    <button
                        type="button"
                        class="btn btn-outline-secondary btn-sm"
                        data-dt-filter-reset
                    >
                        Reset
                    </button>

                    <button
                        type="button"
                        class="btn btn-primary btn-sm"
                        data-dt-filter-apply
                    >
                        Terapkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    @foreach ($resolvedGroups as $group)
        <span data-dt-filter-values="{{ $group['name'] }}" hidden>
            @foreach ($group['selected'] as $appliedValue)
                <input
                    type="hidden"
                    name="{{ $group['name'] }}[]"
                    value="{{ $appliedValue }}"
                >
            @endforeach
        </span>
    @endforeach
@endif
