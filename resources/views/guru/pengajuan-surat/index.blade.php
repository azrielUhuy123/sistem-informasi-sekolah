@extends('layouts.app')

@section('title', 'Pengajuan Surat')

@php
    $assignmentRoutePrefix = request()->routeIs('walikelas.*') ? 'walikelas' : 'guru-bidang';
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Guru'],
            ['label' => 'Arsip & Dokumen'],
            ['label' => 'Pengajuan Surat'],
        ]"
    />

    <x-table.page-header
        title="Riwayat Pengajuan Surat"
        description="Lihat status pengajuan surat yang telah Anda kirim."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <x-table.card
        title="Daftar Pengajuan Surat"
        subtitle="Pengajuan surat yang tercatat untuk akun Anda."
        :count="$pengajuan->total()"
        count-label="pengajuan"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-pengajuan-surat"
                :action="route($assignmentRoutePrefix . '.pengajuan-surat.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari pengajuan surat"
                search-placeholder="Nama atau kategori surat..."
                :filter-groups="[
                    [
                        'name' => 'kategori',
                        'title' => 'Kategori',
                        'options' => $kategoriOptions,
                        'selected' => $selectedKategori,
                    ],
                    [
                        'name' => 'status',
                        'title' => 'Status',
                        'options' => $statusOptions,
                        'selected' => $selectedStatus,
                    ],
                ]"
                filter-label="Filter"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                <x-slot:columnMenu>
                    @foreach ([
                        'document' => 'Nama dokumen',
                        'category' => 'Kategori',
                        'status' => 'Status',
                        'action' => 'Aksi',
                    ] as $column => $label)
                        <label class="dt-column-menu__option">
                            <input type="checkbox" data-dt-column="{{ $column }}" checked>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </x-slot:columnMenu>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips
            :criteria="[
                ['name' => 'search', 'label' => 'Search', 'value' => $search],
                ['name' => 'kategori', 'label' => 'Kategori', 'value' => $selectedKategori],
                ['name' => 'status', 'label' => 'Status', 'value' => $selectedStatus],
            ]"
        />

        <div class="table-responsive dt-siswa-table-wrap">
            <table id="dt-guru-pengajuan-surat" class="table table-hover align-middle dt-table">
                <caption class="visually-hidden">Pengajuan surat, kategori, status, dan tautan detail</caption>
                <colgroup>
                    <col data-dt-column="document">
                    <col data-dt-column="category">
                    <col data-dt-column="status">
                    <col data-dt-column="action">
                </colgroup>
                <thead>
                    <tr>
                        <x-table.heading column="document">Nama Dokumen</x-table.heading>
                        <x-table.heading width="150px" column="category">Kategori</x-table.heading>
                        <x-table.heading width="170px" column="status">Status</x-table.heading>
                        <x-table.heading width="90px" column="action">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuan as $row)
                        <tr>
                            <td data-dt-column="document" class="fw-semibold">{{ $row->nama_surat }}</td>
                            <td data-dt-column="category">{{ $row->kategori_surat }}</td>
                            <td data-dt-column="status">
                                @if (in_array($row->status, ['draft', 'pending'], true))
                                    <span class="badge-status pending">
                                        <i class="bi bi-hourglass-split me-2" aria-hidden="true"></i> Menunggu Validasi
                                    </span>
                                @elseif ($row->status === 'disetujui')
                                    <span class="badge-status aktif">
                                        <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i> Valid
                                    </span>
                                @else
                                    <span class="badge-status nonaktif">
                                        <i class="bi bi-x-circle-fill me-2" aria-hidden="true"></i> Ditolak
                                    </span>
                                @endif
                            </td>
                            <td data-dt-column="action">
                                <x-table.actions label="Detail pengajuan {{ $row->nama_surat }}">
                                    <li>
                                        <a class="dropdown-item" href="{{ route($assignmentRoutePrefix . '.pengajuan-surat.show', $row->id) }}">
                                            <i class="bi bi-eye me-2" aria-hidden="true"></i> Detail
                                        </a>
                                    </li>
                                </x-table.actions>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="4"
                            :filtered="$search !== '' || $selectedKategori !== [] || $selectedStatus !== []"
                            title="Belum ada pengajuan surat."
                            no-results-title="Tidak ada pengajuan yang sesuai dengan pencarian atau filter."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table.pagination :paginator="$pengajuan" :show-summary="true"/>
    </x-table.card>
</x-table.page>
@endsection
