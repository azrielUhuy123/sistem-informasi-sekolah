@extends('layouts.app')

@section('title', 'Manajemen Data Siswa')

@php
    use App\Support\TableQuery;

    $columns = [
        'nis' => ['label' => 'NIS', 'width' => '7rem'],
        'name' => ['label' => 'Siswa', 'locked' => true],
        'nisn' => ['label' => 'NISN', 'width' => '8.5rem'],
        'class' => ['label' => 'Rombel', 'width' => '8rem'],
        'year' => ['label' => 'Angkatan', 'width' => '7.5rem'],
        'status' => ['label' => 'Status', 'width' => '8rem'],
        'action' => ['label' => 'Aksi', 'width' => '7.5rem'],
    ];

    $selectedStatuses = TableQuery::selected('status', ['aktif', 'nonaktif']);
    $chips = TableQuery::chips([
        ['name' => 'search', 'label' => 'Search', 'type' => 'search'],
        [
            'name' => 'status',
            'label' => 'Status',
            'allowed' => ['aktif', 'nonaktif'],
            'labels' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'],
        ],
    ]);
    $hasActiveFilter = TableQuery::hasActive(['search']) || $selectedStatuses !== [];
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Kepala Sekolah'],
            ['label' => 'Master Data'],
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
                table-id="dt-siswa-table"
                :action="route('superadmin.siswa.index')"
                :searchable="true"
                search-name="search"
                :search-value="request('search')"
                search-label="Cari nama atau NIS siswa"
                search-placeholder="Nama atau NIS"
                filter-name="status"
                :filter-value="$selectedStatuses"
                filter-label="Status"
                filter-menu-title="Filter status"
                :filter-options="[
                    ['value' => 'aktif', 'label' => 'Aktif'],
                    ['value' => 'nonaktif', 'label' => 'Nonaktif'],
                ]"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$chips" />

        <x-table.container
            id="dt-siswa-table"
            label="Daftar data siswa"
            caption="Data siswa, nomor induk, penempatan, status, dan tautan detail"
            :columns="$columns"
            :fixed="true"
            min-width="60rem"
        >
            <tbody id="tableSiswa">
                @forelse ($siswa as $row)
                    <tr>
                        <td class="dt-cell-number" data-dt-column="nis">
                            {{ $row->nis }}
                        </td>
                        <th scope="row" data-dt-column="name">
                            <x-table.identity :name="$row->nama" />
                        </th>
                        <td class="dt-cell-tabular" data-dt-column="nisn">
                            {{ $row->nisn ?? '-' }}
                        </td>
                        <td class="dt-cell-emphasis" data-dt-column="class">
                            {{ $row->penempatanAktif?->kelas?->nama_kelas_label ?? '-' }}
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="year">
                            {{ $row->penempatanAktif?->kelas?->kelasGrup?->angkatan?->tahun ?? '-' }}
                        </td>
                        <td data-dt-column="status">
                            @if ($row->trashed())
                                <x-table.status-badge status="nonaktif" label="Nonaktif" />
                            @else
                                <x-table.status-badge status="aktif" label="Aktif" />
                            @endif
                        </td>
                        <td data-dt-column="action">
                            <x-table.detail-link
                                :href="route('superadmin.siswa.show', $row)"
                                :disabled="$row->trashed()"
                                disabled-title="Detail tidak tersedia untuk siswa nonaktif"
                            />
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada data siswa"
                        description="Data siswa belum tersedia."
                        no-results-title="Tidak ada siswa yang cocok"
                        no-results-description="Ubah status atau kata kunci pencarian, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$siswa" :show-summary="true" />
        </div>
    </x-table.card>
</x-table.page>
@endsection
