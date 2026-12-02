@extends('layouts.app')

@section('title', 'Manajemen Data Siswa')

@php
    use App\Support\TableQuery;

    $columns = [
        'select' => ['label' => '', 'width' => '2.75rem', 'locked' => true],
        'nis' => ['label' => 'NIS', 'width' => '7.5rem'],
        'name' => ['label' => 'Siswa', 'locked' => true],
        'nisn' => ['label' => 'NISN', 'width' => '8.5rem'],
        'class' => ['label' => 'Rombel', 'width' => '8rem'],
        'year' => ['label' => 'Angkatan', 'width' => '7.5rem'],
        'status' => ['label' => 'Status', 'width' => '8rem'],
        'action' => ['label' => 'Aksi', 'width' => '6.5rem'],
    ];

    $selectedClasses = TableQuery::selected('kelas');
    $selectedRombels = TableQuery::selected('rombel');
    $selectedAngkatans = TableQuery::selected('angkatan');
    $selectedStatuses = TableQuery::selected('status', ['aktif', 'nonaktif']);

    $chips = TableQuery::chips([
        ['name' => 'search', 'label' => 'Search', 'type' => 'search'],
        [
            'name' => 'kelas',
            'label' => 'Kelas',
            'labels' => $kelasGrup->mapWithKeys(fn ($item) => [
                (string) $item->id => 'Kelas ' . ($item->kelasMaster?->tingkat ?? ''),
            ])->all(),
        ],
        [
            'name' => 'rombel',
            'label' => 'Rombel',
            'labels' => $kelas->mapWithKeys(fn ($item) => [
                (string) $item->id => $item->nama_kelas_label,
            ])->all(),
        ],
        [
            'name' => 'angkatan',
            'label' => 'Angkatan',
            'labels' => $angkatan->mapWithKeys(fn ($item) => [
                (string) $item->id => (string) $item->tahun,
            ])->all(),
        ],
        [
            'name' => 'status',
            'label' => 'Status',
            'allowed' => ['aktif', 'nonaktif'],
            'labels' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'],
        ],
    ]);

    $hasActiveFilter = TableQuery::hasActive(['search', 'kelas', 'rombel', 'angkatan', 'status']);
    $filterGroups = [
        [
            'name' => 'kelas',
            'title' => 'Kelas',
            'selected' => $selectedClasses,
            'options' => $kelasGrup->map(fn ($item) => [
                'value' => $item->id,
                'label' => 'Kelas ' . ($item->kelasMaster?->tingkat ?? '-'),
            ])->all(),
        ],
        [
            'name' => 'rombel',
            'title' => 'Rombel',
            'selected' => $selectedRombels,
            'options' => $kelas->map(fn ($item) => [
                'value' => $item->id,
                'label' => $item->nama_kelas_label,
            ])->all(),
        ],
        [
            'name' => 'angkatan',
            'title' => 'Angkatan',
            'selected' => $selectedAngkatans,
            'options' => $angkatan->map(fn ($item) => [
                'value' => $item->id,
                'label' => $item->tahun,
            ])->all(),
        ],
    ];
    $statusFilterGroups = [[
        'name' => 'status',
        'title' => 'Status',
        'selected' => $selectedStatuses,
        'options' => [
            ['value' => 'aktif', 'label' => 'Aktif'],
            ['value' => 'nonaktif', 'label' => 'Nonaktif'],
        ],
    ]];
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Data Siswa'],
        ]"
    />

    <x-table.page-header
        title="Data Siswa"
        description="Telusuri data siswa, rombongan belajar, dan status keaktifan."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Siswa"
        subtitle="Informasi siswa dan penempatan aktif"
        :count="$siswa->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="tu-siswa-table"
                :action="route('operator.siswa.index')"
                :searchable="true"
                search-name="search"
                :search-value="request('search')"
                search-label="Cari nama atau NIS siswa"
                search-placeholder="Nama atau NIS"
                :filter-groups="$filterGroups"
                filter-label="Filter"
                :additional-filter-names="['status']"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                <x-slot:controls>
                    <x-table.filter-dropdown
                        :groups="$statusFilterGroups"
                        label="Status"
                    />
                </x-slot:controls>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$chips" />

        <div
            data-dt-bulk-scope
            data-dt-bulk-persist="true"
            data-dt-bulk-storage-key="sinergi-mj:bulk:tu-siswa"
            data-dt-bulk-clear-on-success="{{ session('bulk_action_success') ? 'true' : 'false' }}"
        >
            <form
                method="POST"
                action="{{ route('operator.siswa.bulk') }}"
                id="bulkForm"
                data-dt-bulk-form
            >
                @csrf
                <x-table.bulk-bar
                    item-label="siswa"
                    :selection-chips="true"
                    :reviewable="true"
                    review-modal-id="modalSelectedSiswa"
                    :options="[
                        ['value' => 'nonaktifkan', 'label' => 'Nonaktifkan'],
                        ['value' => 'aktifkan', 'label' => 'Aktifkan'],
                    ]"
                    placeholder="Pilih aksi massal"
                />
            </form>

            <x-table.container
                id="tu-siswa-table"
                label="Daftar seluruh siswa"
                caption="Daftar siswa beserta NIS, NISN, rombel, angkatan, status, dan menu aksi"
                :columns="$columns"
                :fixed="true"
                min-width="54rem"
            >
                <x-slot:head>
                    <tr>
                        <x-table.heading column="select" align="center">
                            <input
                                id="selectAll"
                                class="form-check-input"
                                type="checkbox"
                                aria-label="Pilih semua siswa pada halaman ini"
                                data-dt-select-all
                            >
                        </x-table.heading>
                        <x-table.heading column="nis">NIS</x-table.heading>
                        <x-table.heading column="name">Siswa</x-table.heading>
                        <x-table.heading column="nisn">NISN</x-table.heading>
                        <x-table.heading column="class">Rombel</x-table.heading>
                        <x-table.heading column="year">Angkatan</x-table.heading>
                        <x-table.heading column="status">Status</x-table.heading>
                        <x-table.heading column="action">Aksi</x-table.heading>
                    </tr>
                </x-slot:head>

                <tbody id="tableSiswa">
                    @forelse ($siswa as $row)
                        @php
                            $rowRombel = $row->penempatanAktif?->kelas?->nama_kelas_label ?? '-';
                            $rowAngkatan = $row->penempatanAktif?->kelas?->kelasGrup?->angkatan?->tahun ?? '-';
                            $rowStatus = $row->trashed() ? 'Nonaktif' : 'Aktif';
                        @endphp
                        <tr data-dt-row-id="{{ $row->id }}">
                            <td class="text-center" data-dt-column="select">
                                <input
                                    type="checkbox"
                                    value="{{ $row->id }}"
                                    class="form-check-input row-checkbox"
                                    aria-label="Pilih {{ $row->nama }}"
                                    data-dt-row-select
                                    data-dt-nis="{{ $row->nis }}"
                                    data-dt-nama="{{ $row->nama }}"
                                    data-dt-rombel="{{ $rowRombel }}"
                                    data-dt-angkatan="{{ $rowAngkatan }}"
                                    data-dt-status="{{ $rowStatus }}"
                                >
                            </td>
                            <td class="dt-cell-tabular dt-cell-nis" data-dt-column="nis">{{ $row->nis }}</td>
                            <th scope="row" data-dt-column="name">
                                <x-table.identity :name="$row->nama" />
                            </th>
                            <td class="dt-cell-tabular" data-dt-column="nisn">{{ $row->nisn ?? '-' }}</td>
                            <td class="dt-cell-emphasis" data-dt-column="class">{{ $rowRombel }}</td>
                            <td class="dt-cell-tabular" data-dt-column="year">{{ $rowAngkatan }}</td>
                            <td data-dt-column="status">
                                <x-table.status-badge
                                    :status="$row->trashed() ? 'nonaktif' : 'aktif'"
                                    :label="$rowStatus"
                                    :dot="true"
                                />
                            </td>
                            <td data-dt-column="action">
                                <x-table.actions label="Aksi {{ $row->nama }}">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.siswa.show', $row->id) }}">
                                            <i class="bi bi-eye me-2" aria-hidden="true"></i> Detail Siswa
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.siswa.edit', $row->id) }}">
                                            <i class="bi bi-pencil-square me-2" aria-hidden="true"></i> Edit Data
                                        </a>
                                    </li>
                                    @if ($row->penempatanAktif)
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a
                                                class="dropdown-item"
                                                href="{{ route('operator.penempatan-siswa.edit', $row->penempatanAktif->id) }}"
                                            >
                                                <i class="bi bi-arrow-left-right me-2" aria-hidden="true"></i>
                                                Penempatan / Mutasi Rombel
                                            </a>
                                        </li>
                                    @endif
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        @if ($row->trashed())
                                            <form
                                                method="POST"
                                                action="{{ route('operator.siswa.restore', $row->id) }}"
                                                data-dt-confirm
                                                data-dt-confirm-title="Aktifkan siswa?"
                                                data-dt-confirm-message="Siswa {{ $row->nama }} akan diaktifkan kembali."
                                            >
                                                @csrf
                                                <button type="submit" class="dropdown-item">
                                                    <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @else
                                            <form
                                                method="POST"
                                                action="{{ route('operator.siswa.destroy', $row->id) }}"
                                                data-dt-confirm
                                                data-dt-confirm-title="Nonaktifkan siswa?"
                                                data-dt-confirm-message="Siswa {{ $row->nama }} akan dinonaktifkan."
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger">
                                                    <i class="bi bi-person-x me-2" aria-hidden="true"></i>
                                                    Nonaktifkan
                                                </button>
                                            </form>
                                        @endif
                                    </li>
                                </x-table.actions>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="count($columns)"
                            :filtered="$hasActiveFilter"
                            title="Belum ada data siswa"
                            description="Data siswa belum tersedia."
                            no-results-title="Tidak ada siswa yang cocok"
                            no-results-description="Ubah filter atau kata kunci pencarian, lalu coba lagi."
                        />
                    @endforelse
                </tbody>
            </x-table.container>

            <div class="dt-pagination-wrap mt-3">
                <x-table.pagination :paginator="$siswa" :show-summary="true" />
            </div>
        </div>
    </x-table.card>

    <div
        class="modal fade"
        id="modalSelectedSiswa"
        tabindex="-1"
        aria-labelledby="modalSelectedSiswaLabel"
        aria-hidden="true"
        data-dt-selection-review
    >
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-5" id="modalSelectedSiswaLabel">Siswa yang Terpilih</h2>
                        <span class="badge bg-primary-subtle text-primary mt-1" data-dt-review-count>0 siswa</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label class="visually-hidden" for="selectedSiswaSearch">Cari nama atau NIS di daftar terpilih</label>
                    <input
                        id="selectedSiswaSearch"
                        type="search"
                        class="form-control mb-3"
                        placeholder="Cari nama atau NIS di daftar terpilih..."
                        data-dt-review-search
                    >
                    <div class="table-responsive">
                        <table class="table table-hover align-middle dt-review-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="text-center">Pilih</th>
                                    <th scope="col">NIS</th>
                                    <th scope="col">Nama Siswa</th>
                                    <th scope="col">Rombel</th>
                                    <th scope="col">Angkatan</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody data-dt-review-rows></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div
        class="modal fade"
        id="modalConfirmSiswaAction"
        tabindex="-1"
        aria-labelledby="modalConfirmSiswaActionLabel"
        aria-hidden="true"
        data-dt-confirm-modal
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="modalConfirmSiswaActionLabel" data-dt-confirm-title>
                        Konfirmasi tindakan
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" data-dt-confirm-message></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" data-dt-confirm-submit>Tetap lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
</x-table.page>
@endsection
