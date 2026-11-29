@props([
    'id' => null,
    'label' => 'Daftar data',
    'caption' => null,
    'scrollHint' => 'Geser tabel ke samping untuk melihat kolom lainnya.',
    'fixed' => false,
    'minWidth' => null,
    'columns' => [],
])

@php
    $tableStyle = $minWidth ? '--dt-table-min-width: ' . $minWidth . ';' : null;
@endphp

@if (filled($scrollHint))
    <p class="dt-scroll-hint" aria-hidden="true">
        <i class="bi bi-arrow-left-right me-1"></i>
        {{ $scrollHint }}
    </p>
@endif

<div
    class="table-responsive dt-table-wrap"
    role="region"
    aria-label="{{ $label }}"
    tabindex="0"
>
    <table
        @if ($id) id="{{ $id }}" @endif
        @if ($tableStyle) style="{{ $tableStyle }}" @endif
        {{ $attributes->class([
            'table',
            'table-hover',
            'align-middle',
            'dt-table',
            'dt-table--fixed' => $fixed,
        ]) }}
    >
        @if (filled($caption))
            <caption class="visually-hidden">{{ $caption }}</caption>
        @endif

        @if (!empty($columns))
            <colgroup>
                @foreach ($columns as $key => $col)
                    @php
                        $columnKey = is_string($key) ? $key : ($col['key'] ?? '');
                        $colClass = is_array($col) ? ($col['class'] ?? null) : null;
                        $colWidth = is_array($col) ? ($col['width'] ?? null) : null;
                    @endphp
                    <col
                        @if ($columnKey !== '') data-dt-column="{{ $columnKey }}" @endif
                        @if ($colClass) class="{{ $colClass }}" @endif
                        @if ($colWidth) style="width: {{ $colWidth }};" @endif
                    >
                @endforeach
            </colgroup>
        @elseif (isset($colgroup))
            <colgroup>
                {{ $colgroup }}
            </colgroup>
        @endif

        @if (isset($head) && $head->isNotEmpty())
            <thead>
                {{ $head }}
            </thead>
        @elseif (!empty($columns))
            <thead>
                <tr>
                    @foreach ($columns as $key => $col)
                        @php
                            $columnKey = is_string($key) ? $key : ($col['key'] ?? '');
                            $colConfig = is_array($col) ? $col : ['label' => $col];
                            $headingLabel = $colConfig['label'] ?? $columnKey;
                        @endphp
                        <x-table.heading
                            :column="$columnKey !== '' ? $columnKey : null"
                            :sortable="$colConfig['sortable'] ?? false"
                            :sort-key="$colConfig['sortKey'] ?? ($columnKey !== '' ? $columnKey : null)"
                            :sort-param="$colConfig['sortParam'] ?? 'sort'"
                            :direction-param="$colConfig['directionParam'] ?? 'order'"
                            :align="$colConfig['align'] ?? null"
                            :sticky="$colConfig['sticky'] ?? false"
                            :class="$colConfig['headerClass'] ?? null"
                        >
                            {{ $headingLabel }}
                        </x-table.heading>
                    @endforeach
                </tr>
            </thead>
        @endif

        {{ $slot }}
    </table>
</div>
