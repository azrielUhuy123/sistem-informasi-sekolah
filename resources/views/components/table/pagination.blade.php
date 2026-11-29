@props([
    'paginator',
    'showSummary' => false,
    'pageSizeOptions' => null,
    'pageSizeParam' => 'per_page',
    'pageSize' => null,
    'onEachSide' => 1,
])

@php
    $pageElements = [];
    if ($paginator->hasPages()) {
        $lastPage = $paginator->lastPage();
        $currentPage = $paginator->currentPage();
        $side = max(0, (int) $onEachSide);
        $windowStart = max(1, $currentPage - $side);
        $windowEnd = min($lastPage, $currentPage + $side);

        if ($windowStart <= 3) {
            $windowStart = 1;
        }
        if ($windowEnd >= $lastPage - 2) {
            $windowEnd = $lastPage;
        }

        if ($windowStart > 1) {
            $pageElements[] = 1;
            $pageElements[] = '...';
        }
        for ($page = $windowStart; $page <= $windowEnd; $page++) {
            $pageElements[] = $page;
        }
        if ($windowEnd < $lastPage) {
            $pageElements[] = '...';
            $pageElements[] = $lastPage;
        }
    }
@endphp

@if ($paginator->hasPages() || $showSummary || (is_array($pageSizeOptions) && count($pageSizeOptions)))

    <div class="table-pagination-wrapper dt-pagination">

        {{-- Information --}}
        @if ($showSummary || $paginator->hasPages())
            <div class="table-pagination-info">
                Menampilkan
                <strong>{{ $paginator->firstItem() ?? 0 }}</strong>
                –
                <strong>{{ $paginator->lastItem() ?? 0 }}</strong>
                dari
                <strong>{{ $paginator->total() }}</strong>
                data
            </div>
        @endif


        {{-- Pagination --}}
        @if ($paginator->hasPages())
            <nav
                class="table-pagination"
                aria-label="Navigasi halaman"
            >

            {{-- Previous --}}
            @if ($paginator->onFirstPage())

                <span
                    class="table-pagination-btn disabled"
                    aria-disabled="true"
                    aria-label="Halaman sebelumnya"
                >
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </span>

            @else

                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    class="table-pagination-btn"
                    aria-label="Halaman sebelumnya"
                    title="Halaman sebelumnya"
                >
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </a>

            @endif


            {{-- Page Numbers (Windowed) --}}
            @foreach ($pageElements as $element)
                @if ($element === '...')
                    <span class="table-pagination-ellipsis" aria-hidden="true">&hellip;</span>
                @elseif ($element === $paginator->currentPage())
                    <span
                        class="table-pagination-btn active"
                        aria-current="page"
                    >
                        {{ $element }}
                    </span>
                @else
                    <a
                        href="{{ $paginator->url($element) }}"
                        class="table-pagination-btn"
                        aria-label="Halaman {{ $element }}"
                    >
                        {{ $element }}
                    </a>
                @endif
            @endforeach


            {{-- Next --}}
            @if ($paginator->hasMorePages())

                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    class="table-pagination-btn"
                    aria-label="Halaman berikutnya"
                    title="Halaman berikutnya"
                >
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </a>

            @else

                <span
                    class="table-pagination-btn disabled"
                    aria-disabled="true"
                    aria-label="Halaman berikutnya"
                >
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </span>

            @endif

            </nav>
        @endif

        @if (is_array($pageSizeOptions) && count($pageSizeOptions))
            <form
                action="{{ request()->url() }}"
                method="GET"
                class="dt-pagination-size"
                aria-label="Jumlah baris per halaman"
            >
                @foreach (request()->except([$pageSizeParam, 'page']) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $item)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                    @elseif (!is_null($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="{{ $pageSizeParam }}-{{ \Illuminate\Support\Str::slug(request()->url()) }}">Baris</label>
                <select
                    id="{{ $pageSizeParam }}-{{ \Illuminate\Support\Str::slug(request()->url()) }}"
                    name="{{ $pageSizeParam }}"
                    class="form-select form-select-sm"
                    onchange="this.form.submit()"
                >
                    @foreach ($pageSizeOptions as $option)
                        <option value="{{ $option }}" @selected((int) ($pageSize ?? request($pageSizeParam, $paginator->perPage())) === (int) $option)>
                            {{ $option }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

    </div>

@endif
