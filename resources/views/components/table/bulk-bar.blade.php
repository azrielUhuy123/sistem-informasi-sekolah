@props([
    'itemLabel' => 'data',
    'submitLabel' => 'Terapkan',
    'submitClass' => 'btn btn-primary dt-toolbar__button',
    'selectName' => 'action',
    'options' => [],
    'placeholder' => 'Pilih Opsi',
    'selectionChips' => false,
    'selectionChipsMax' => 5,
    'reviewable' => false,
    'reviewModalId' => null,
])

@php
    $actionMenuId = 'dt-bulk-action-menu-' . \Illuminate\Support\Str::uuid();
@endphp

<div {{ $attributes->class(['dt-bulk-bar', 'mb-3']) }}>
    <div
        @class(['dt-bulk-bar__selection' => $selectionChips])
        @if ($selectionChips) data-dt-selection-panel hidden @endif
    >
        <div class="dt-bulk-bar__actions">
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                <input type="hidden" name="{{ $selectName }}" value="" data-dt-bulk-action>
                <div class="dropdown dt-bulk-action">
                    <button
                        type="button"
                        class="btn btn-outline-secondary dt-toolbar__button dropdown-toggle"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        aria-controls="{{ $actionMenuId }}"
                        data-dt-bulk-action-toggle
                    >
                        {{ $placeholder }}
                    </button>
                    <ul id="{{ $actionMenuId }}" class="dropdown-menu dt-column-menu p-2">
                        @foreach ($options as $option)
                            @php
                                $optionValue = is_array($option) ? ($option['value'] ?? '') : $option;
                                $optionLabel = is_array($option) ? ($option['label'] ?? $optionValue) : $option;
                            @endphp
                            <li>
                                <button
                                    type="button"
                                    class="dropdown-item rounded-2"
                                    data-dt-bulk-action-option="{{ $optionValue }}"
                                >
                                    {{ $optionLabel }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <button
                    type="submit"
                    class="{{ $submitClass }}"
                    data-dt-bulk-submit
                    disabled
                >
                    {{ $submitLabel }}
                </button>
            @endif
        </div>

        @if ($selectionChips)
            <span class="badge bg-primary-subtle text-primary rounded-pill">
                <span data-dt-selected-count>0</span> {{ $itemLabel }} dipilih
            </span>
            <span class="dt-bulk-bar__target-label">Target terpilih:</span>
            <div
                class="dt-selection-chips"
                data-dt-selection-chips
                data-dt-chips-max="{{ $selectionChipsMax }}"
                role="group"
                aria-label="{{ ucfirst($itemLabel) }} yang dipilih"
            ></div>
            @if ($reviewable && $reviewModalId)
                <button
                    type="button"
                    class="dt-selection-review"
                    data-dt-selection-review-trigger
                    data-bs-toggle="modal"
                    data-bs-target="#{{ $reviewModalId }}"
                >
                    Lihat semua
                </button>
            @endif
            <button type="button" class="dt-selection-chips__clear" data-dt-selection-clear>
                Kosongkan pilihan
            </button>
        @endif
    </div>
</div>
