@props([
    'tableId',
    'action' => null,
    'searchable' => false,
    'searchName' => 'search',
    'searchValue' => null,
    'searchLabel' => 'Cari',
    'searchPlaceholder' => 'Cari data',
    'filters' => false,
    'filterGroups' => [],
    'filterOptions' => [],
    'filterName' => 'status',
    'filterValue' => null,
    'filterLabel' => 'Filter',
    'filterMenuTitle' => 'Filter data',
    'showFilterCount' => true,
    'additionalFilterNames' => [],
    'columnToggle' => false,
    'refreshable' => false,
    'refreshUrl' => null,
    'refreshLabel' => 'Refresh',
    'exportable' => false,
    'exportUrl' => null,
    'exportLabel' => 'Ekspor',
    'creatable' => false,
    'createUrl' => null,
    'createLabel' => 'Tambah baru',
    'selectable' => false,
    'columns' => [],
])

@php
    $hasCustomColumnMenu = isset($columnMenu) && $columnMenu->isNotEmpty();
    $hasColumnsConfig = is_array($columns) && count($columns) > 0;
    $hasColumnMenu = $hasCustomColumnMenu || $hasColumnsConfig;
    $hasSearchControl = isset($searchControl) && $searchControl->isNotEmpty();

    $appliedFilterValues = is_array($filterValue ?? request($filterName))
        ? array_values(array_filter(
            (array) ($filterValue ?? request($filterName)),
            'filled'
        ))
        : array_values(array_filter(
            [($filterValue ?? request($filterName))],
            'filled'
        ));

    $resolvedFilterGroups = (is_array($filterGroups) && count($filterGroups) > 0)
        ? $filterGroups
        : ((is_array($filterOptions) && count($filterOptions) > 0)
            ? [[
                'name' => $filterName,
                'title' => $filterMenuTitle,
                'options' => $filterOptions,
                'selected' => $appliedFilterValues,
            ]]
            : []);

    $hasFilterDropdown = count($resolvedFilterGroups) > 0
        || (is_array($additionalFilterNames) && count($additionalFilterNames) > 0);
    $ignoredQueryKeys = array_values(array_unique(array_merge(
        [$searchName, 'page'],
        collect($resolvedFilterGroups)->pluck('name')->filter()->all(),
        is_array($additionalFilterNames) ? $additionalFilterNames : []
    )));

    $hasToolbarContent = $searchable
        || $hasSearchControl
        || ($filters && $slot->isNotEmpty())
        || $hasFilterDropdown
        || (isset($controls) && $controls->isNotEmpty())
        || (isset($actions) && $actions->isNotEmpty())
        || ($exportable && $exportUrl)
        || ($creatable && $createUrl)
        || ($columnToggle && $hasColumnMenu)
        || ($refreshable && $refreshUrl)
        || ($selectable && isset($bulk) && $bulk->isNotEmpty());
@endphp

@if ($hasToolbarContent)
    <div class="dt-toolbar">
        <form
            id="{{ $tableId }}-filter-form"
            @if ($action) action="{{ $action }}" @endif
            method="GET"
            class="dt-toolbar__form"
        >
            {{-- KIRI: SEARCH SAJA --}}
            <div class="dt-toolbar__fields">
                @if ($hasSearchControl)
                    {{ $searchControl }}
                @elseif ($searchable)
                    <div class="dt-toolbar__search">
                        <label
                            class="visually-hidden"
                            for="{{ $tableId }}-search"
                        >
                            {{ $searchLabel }}
                        </label>

                        <i
                            class="bi bi-search dt-toolbar__search-icon"
                            aria-hidden="true"
                        ></i>

                        <input
                            id="{{ $tableId }}-search"
                            type="search"
                            name="{{ $searchName }}"
                            class="form-control dt-toolbar__control"
                            placeholder="{{ $searchPlaceholder }}"
                            value="{{ $searchValue }}"
                            data-dt-global-search
                        >
                    </div>
                @endif
            </div>

            {{-- KANAN: SELURUH FILTER DAN AKSI --}}
            <div class="dt-toolbar__actions">

                {{-- Search state untuk mekanisme Enter --}}
                @if ($searchable && $hasFilterDropdown)
                    <input
                        type="hidden"
                        value="{{ $searchValue ?? request($searchName) }}"
                        data-dt-applied-search
                    >
                @endif

                {{-- Filter dropdown (single atau multi-group) --}}
                @if ($hasFilterDropdown)
                    <x-table.filter-dropdown
                        :groups="$resolvedFilterGroups"
                        :label="$filterLabel"
                        :show-count="$showFilterCount"
                    />
                @endif

                {{-- Filter atau kontrol tambahan dari slot --}}
                @if ($filters)
                    {{ $slot }}
                @endif

                @isset($controls)
                    {{ $controls }}
                @endisset

                {{-- Aksi tambahan --}}
                @isset($actions)
                    {{ $actions }}
                @endisset

                

                <x-table.column-controls
                    :table-id="$tableId"
                    :column-toggle="$columnToggle"
                    :refreshable="$refreshable"
                    :refresh-url="$refreshUrl"
                    :refresh-label="$refreshLabel"
                >
                    @if ($hasCustomColumnMenu)
                        <x-slot:columnMenu>
                            {{ $columnMenu }}
                        </x-slot:columnMenu>
                    @elseif ($hasColumnsConfig)
                        <x-slot:columnMenu>
                            <x-table.column-menu :columns="$columns" />
                        </x-slot:columnMenu>
                    @endif
                </x-table.column-controls>

                {{-- Export --}}
                @if ($exportable && $exportUrl)
                    <a
                        href="{{ $exportUrl }}"
                        class="btn btn-outline-secondary dt-toolbar__button"
                    >
                        <i class="bi bi-download" aria-hidden="true"></i>
                        {{ $exportLabel }}
                    </a>
                @endif

                @isset($afterColumnControls)
                    {{ $afterColumnControls }}
                @endisset

                {{-- Tambah --}}
                @if ($creatable && $createUrl)
                    <a
                        href="{{ $createUrl }}"
                        class="btn btn-primary dt-toolbar__button"
                    >
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        {{ $createLabel }}
                    </a>
                @endif

                {{-- Bulk action --}}
                @if ($selectable && isset($bulk))
                    {{ $bulk }}
                @endif

                {{-- Pertahankan parameter GET lainnya --}}
                @if ($hasFilterDropdown)
                    @foreach (request()->except($ignoredQueryKeys) as $key => $value)
                        @if (is_array($value))
                            @foreach ($value as $item)
                                <input
                                    type="hidden"
                                    name="{{ $key }}[]"
                                    value="{{ $item }}"
                                >
                            @endforeach
                        @elseif (!is_null($value))
                            <input
                                type="hidden"
                                name="{{ $key }}"
                                value="{{ $value }}"
                            >
                        @endif
                    @endforeach
                @endif

            </div>
        </form>
    </div>
@endif
