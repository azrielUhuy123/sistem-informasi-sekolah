@props([
    'searchId',
    'searchable' => true,
    'searchLabel' => 'Cari data',
    'searchPlaceholder' => 'Cari data',
    'tableId' => null,
    'columnToggle' => false,
    'refreshable' => false,
    'refreshUrl' => null,
    'refreshLabel' => 'Refresh',
    'columns' => [],
])

@php
    $hasCustomColumnMenu = isset($columnMenu) && $columnMenu->isNotEmpty();
    $hasColumnsConfig = is_array($columns) && count($columns) > 0;
    $hasColumnMenu = $hasCustomColumnMenu || $hasColumnsConfig;
    $hasNavigation = isset($navigation) && $navigation->isNotEmpty();
    $hasActions = $slot->isNotEmpty()
        || ($columnToggle && $hasColumnMenu)
        || ($refreshable && $refreshUrl);
@endphp

<div class="dt-toolbar {{ $hasNavigation ? 'dt-toolbar--with-navigation' : '' }}" @if ($searchable) role="search" @else role="group" aria-label="Kontrol tabel" @endif>
    @if ($searchable)
        <div class="dt-toolbar__fields">
            <div class="dt-toolbar__search">
                <label class="visually-hidden" for="{{ $searchId }}">{{ $searchLabel }}</label>
                <i class="bi bi-search dt-toolbar__search-icon" aria-hidden="true"></i>
                <input
                    id="{{ $searchId }}"
                    type="text"
                    class="form-control dt-toolbar__control table-search"
                    placeholder="{{ $searchPlaceholder }}"
                    data-dt-local-search
                    @if ($tableId) data-dt-table-id="{{ $tableId }}" @endif
                >
            </div>
            @if ($hasNavigation)
                <nav class="dt-toolbar__navigation" aria-label="Navigasi tab kepegawaian">
                    {{ $navigation }}
                </nav>
            @endif
        </div>
    @endif
    @if ($hasActions)
        <div class="dt-toolbar__actions">
            {{ $slot }}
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
        </div>
    @endif
</div>
