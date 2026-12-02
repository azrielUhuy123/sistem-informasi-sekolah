@extends('layouts.app')

@section('title', 'Guru & Wali Kelas')

@php
    use App\Support\TableQuery;

    $columns = [
        'nip' => ['label' => 'NIP', 'width' => '9rem'],
        'teacher' => ['label' => 'Nama Guru', 'locked' => true],
        'academic_status' => ['label' => 'Status Akademik', 'width' => '9.5rem'],
        'subjects' => ['label' => 'Mata Pelajaran', 'width' => '8.5rem'],
        'classes' => ['label' => 'Total Kelas', 'width' => '8rem'],
        'action' => ['label' => 'Aksi', 'width' => '7.5rem'],
    ];

    $statusOptions = ['Wali Kelas', 'Guru Bidang'];
    $mapelOptions = ['0 Mapel', '1 Mapel', '2 Mapel', '3 Mapel', '4+ Mapel'];
    $classOptions = ['0 Kelas', '1–4 Kelas', '5–7 Kelas', '8–14 Kelas', '15+ Kelas'];

    $filterGroups = [
        [
            'name' => 'status',
            'title' => 'Status Akademik',
            'options' => $statusOptions,
            'selected' => TableQuery::selected('status', $statusOptions),
        ],
        [
            'name' => 'mapel_count',
            'title' => 'Mata Pelajaran',
            'options' => $mapelOptions,
            'selected' => TableQuery::selected('mapel_count', $mapelOptions),
        ],
        [
            'name' => 'class_count',
            'title' => 'Total Kelas',
            'options' => $classOptions,
            'selected' => TableQuery::selected('class_count', $classOptions),
        ],
    ];

    $chips = TableQuery::chips([
        ['name' => 'q', 'label' => 'Pencarian', 'type' => 'search'],
        ['name' => 'status', 'label' => 'Status', 'allowed' => $statusOptions],
        ['name' => 'mapel_count', 'label' => 'Mata Pelajaran', 'allowed' => $mapelOptions],
        ['name' => 'class_count', 'label' => 'Total Kelas', 'allowed' => $classOptions],
    ]);

    $hasActiveFilter = TableQuery::hasActive(['q', 'status', 'mapel_count', 'class_count']);
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Guru & Wali Kelas'],
        ]"
    />

    <x-table.page-header
        title="Guru & Wali Kelas"
        description="Kelola data guru dan wali kelas sekolah."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Guru"
        subtitle="Daftar seluruh guru pada SDN Mekar Jaya"
        :count="$gurus->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tu-guru"
                :action="route('operator.guru.index')"
                :searchable="true"
                search-name="q"
                :search-value="request('q')"
                search-label="Cari guru"
                search-placeholder="Cari nama atau NIP guru..."
                :filter-groups="$filterGroups"
                filter-label="Filter"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$chips" />

        <x-table.container
            id="dt-tu-guru"
            label="Daftar guru"
            caption="Daftar seluruh guru"
            :columns="$columns"
            :fixed="true"
            min-width="58rem"
        >
            <tbody id="tableGuru">
                @forelse ($gurus as $guru)
                    <tr>
                        <td class="dt-cell-tabular text-nowrap" data-dt-column="nip">
                            {{ $guru->pegawai?->nip ?? $guru->nip ?? '-' }}
                        </td>
                        <th scope="row" data-dt-column="teacher">
                            <x-table.identity :name="$guru->pegawai?->nama ?? $guru->nama ?? '-'" />
                        </th>
                        <td data-dt-column="academic_status">
                            @if ($guru->filter_status === 'Wali Kelas')
                                Wali Kelas
                            @elseif ($guru->filter_status === 'Guru Bidang')
                                Guru Bidang
                            @else
                                -
                            @endif
                        </td>
                        <td data-dt-column="subjects">
                            {{ $guru->jumlah_mapel }} Mapel
                        </td>
                        <td data-dt-column="classes">
                            @if ($guru->jumlah_kelas === 0)
                                <x-table.status-badge status="selesai" label="0 kelas" />
                            @elseif ($guru->jumlah_kelas >= 15)
                                <x-table.status-badge status="nonaktif" :label="$guru->jumlah_kelas . ' Kelas'" />
                            @elseif ($guru->jumlah_kelas >= 8)
                                <x-table.status-badge status="pending" :label="$guru->jumlah_kelas . ' Kelas'" />
                            @else
                                <x-table.status-badge status="aktif" :label="$guru->jumlah_kelas . ' Kelas'" />
                            @endif
                        </td>
                        <td data-dt-column="action">
                            <a
                                class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                href="{{ route('operator.guru.show', $guru) }}"
                            >
                                Detail
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </a>                            
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada data guru"
                        description="Data guru belum tersedia."
                        no-results-title="Tidak ada guru yang cocok"
                        no-results-description="Ubah kata kunci atau kriteria filter, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$gurus" :show-summary="true" />
        </div>
    </x-table.card>
</x-table.page>
@endsection
