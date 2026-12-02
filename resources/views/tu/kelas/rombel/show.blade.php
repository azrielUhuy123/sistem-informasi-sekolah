@extends('layouts.app')

@section('title', 'Detail Rombel')

@php
    use App\Support\TableQuery;

    $columns = [
        'number' => ['label' => 'Absen', 'width' => '4.5rem', 'align' => 'center', 'locked' => true],
        'nis' => ['label' => 'NIS', 'width' => '8rem'],
        'name' => ['label' => 'Nama Siswa', 'width' => '18rem', 'locked' => true],
        'nisn' => ['label' => 'NISN', 'width' => '9rem'],
        'gender' => ['label' => 'Jenis Kelamin', 'width' => '9rem'],
        'birth' => ['label' => 'Tanggal Lahir', 'width' => '10rem'],
        'guardian' => ['label' => 'Wali', 'width' => '16rem'],
        'action' => ['label' => 'Aksi', 'width' => '6rem', 'locked' => true],
    ];
    $selectedGenders = TableQuery::selected('gender', ['L', 'P']);
    $filterGroups = [[
        'name' => 'gender',
        'title' => 'Jenis Kelamin',
        'selected' => $selectedGenders,
        'options' => [
            ['value' => 'L', 'label' => 'Laki-laki'],
            ['value' => 'P', 'label' => 'Perempuan'],
        ],
    ]];
    $chips = TableQuery::chips([
        ['name' => 'search', 'label' => 'Search', 'type' => 'search'],
        [
            'name' => 'gender',
            'label' => 'Jenis Kelamin',
            'allowed' => ['L', 'P'],
            'labels' => ['L' => 'Laki-laki', 'P' => 'Perempuan'],
        ],
    ]);
    $hasActiveFilter = TableQuery::hasActive(['search', 'gender']);
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Manajemen Kelas', 'url' => route('operator.kelas.index')],
            ['label' => 'Manajemen Rombel', 'url' => route('operator.kelas.rombel.index', $rombel->kelas_grup_id)],
            ['label' => 'Kelas ' . $rombel->nama_kelas_label],
        ]"
    />

    <x-table.page-header        
        :title="'Kelas ' . $rombel->nama_kelas_label"
        :description="'Daftar siswa aktif - Angkatan ' . $rombel->kelasGrup->angkatan->tahun"
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Siswa"
        :subtitle="$totalLaki . ' laki-laki - ' . $totalPerempuan . ' perempuan'"
        :count="$siswa->total()"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="tableSiswaKelas"
                :action="route('operator.kelas.rombel.show', $rombel->id)"
                :searchable="true"
                search-name="search"
                :search-value="request('search')"
                search-label="Cari nama, NIS, atau NISN siswa"
                search-placeholder="Nama, NIS, atau NISN"
                filter-label="Filter"
                filter-menu-title="Filter jenis kelamin"
                :filter-groups="$filterGroups"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
                :exportable="$siswa->total() > 0"
                :export-url="route('operator.kelas.rombel.export', ['rombel' => $rombel->id] + request()->except('page'))"
                export-label="Export Excel"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$chips" />

        <x-table.container
            id="tableSiswaKelas"
            label="Daftar siswa pada rombel"
            caption="Daftar siswa, nomor induk, informasi wali, dan tindakan"
            :columns="$columns"
            :fixed="true"
            min-width="80rem"
        >
            <tbody>
                @forelse ($siswa as $index => $item)
                    <tr>
                        <td class="dt-cell-number" data-dt-column="number">
                            {{ $siswa->firstItem() + $index }}
                        </td>
                        <td class="dt-cell-number" data-dt-column="nis">
                            {{ $item->siswa?->nis ?? '-' }}
                        </td>
                        <th scope="row" data-dt-column="name">
                            <x-table.identity :name="$item->siswa?->nama ?? '-'" />
                        </th>
                        <td class="dt-cell-tabular" data-dt-column="nisn">
                            {{ $item->siswa?->nisn ?? '-' }}
                        </td>
                        <td data-dt-column="gender">
                            @if ($item->siswa?->jenis_kelamin === 'L')
                                <span class="badge bg-primary-subtle text-primary">
                                    <i class="bi bi-gender-male me-1" aria-hidden="true"></i>
                                    Laki-laki
                                </span>
                            @elseif ($item->siswa?->jenis_kelamin === 'P')
                                <span class="badge bg-danger-subtle text-danger">
                                    <i class="bi bi-gender-female me-1" aria-hidden="true"></i>
                                    Perempuan
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="birth">
                            @if ($item->siswa?->tanggal_lahir)
                                {{ \Carbon\Carbon::parse($item->siswa->tanggal_lahir)->format('d M Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td data-dt-column="guardian">
                            @if ($item->siswa)
                                <span class="fw-semibold">{{ $item->siswa->nama_wali ?? '-' }}</span>
                                <span class="d-block small text-muted">
                                    <i class="bi bi-telephone me-1" aria-hidden="true"></i>
                                    {{ $item->siswa->telepon_wali ?? '-' }}
                                </span>
                            @else
                                <span class="text-muted">Data siswa tidak tersedia</span>
                            @endif
                        </td>
                        <td data-dt-column="action">
                            @if ($item->siswa)
                                <x-table.actions
                                    :label="'Aksi untuk ' . $item->siswa->nama"
                                >
                                    <li>
                                        <a
                                            class="dropdown-item"
                                            href="{{ route('operator.siswa.show', $item->siswa->id) }}"
                                        >
                                            <i class="bi bi-eye me-1" aria-hidden="true"></i>
                                            Detail
                                        </a>
                                    </li>
                                    <li>
                                        <a
                                            class="dropdown-item"
                                            href="{{ route('operator.siswa.edit', $item->siswa->id) }}"
                                        >
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>
                                            Edit
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form
                                            action="{{ route('operator.penempatan-siswa.keluarkan', $item->id) }}"
                                            method="POST"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                class="dropdown-item text-danger btn-confirm"
                                                data-title="Keluarkan siswa?"
                                                data-message="Siswa akan dikeluarkan dari rombel ini."
                                                data-button="btn-danger"
                                            >
                                                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>
                                                Keluarkan
                                            </button>
                                        </form>
                                    </li>
                                </x-table.actions>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada siswa di rombel ini"
                        description="Belum ada siswa aktif pada rombongan belajar ini."
                        no-results-title="Tidak ada siswa yang cocok"
                        no-results-description="Ubah jenis kelamin atau kata kunci pencarian, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$siswa" :show-summary="true" />
        </div>

        <div class="d-flex justify-content-end mt-3">
            <a
                href="{{ route('operator.kelas.rombel.index', $rombel->kelas_grup_id) }}"
                class="btn btn-outline-secondary rounded-3"
            >
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Kembali ke Daftar Rombel
            </a>
        </div>
    </x-table.card>
</x-table.page>
@endsection
