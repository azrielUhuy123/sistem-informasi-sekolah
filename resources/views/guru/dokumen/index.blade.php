@extends('layouts.app')

@section('title', 'Arsip Dokumen Sekolah')

@php
    $assignmentRoutePrefix = request()->routeIs('walikelas.*') ? 'walikelas' : 'guru-bidang';
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Guru'],
            ['label' => 'Arsip & Dokumen'],
            ['label' => 'Arsip Dokumen Sekolah'],
        ]"
    />

    <x-table.page-header
        title="Arsip Dokumen Sekolah"
        description="Lihat dan unduh dokumen resmi sekolah yang tersedia."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <x-table.card
        title="Daftar Dokumen Sekolah"
        subtitle="Dokumen sekolah yang tersedia untuk akun Anda."
        :count="$dokumen->total()"
        count-label="dokumen"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-dokumen-sekolah"
                :action="route($assignmentRoutePrefix . '.dokumen.surat')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari dokumen sekolah"
                search-placeholder="Cari nama atau kategori dokumen..."
                :filter-options="$kategoriOptions"
                filter-name="kategori"
                :filter-value="$selectedKategori"
                filter-label="Filter"
                filter-menu-title="Kategori dokumen"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                <x-slot:columnMenu>
                    @foreach ([
                        'name' => 'Nama dokumen',
                        'category' => 'Kategori',
                        'preview' => 'Preview',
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
            ]"
        />

        <div class="table-responsive dt-siswa-table-wrap">
            <table id="dt-guru-dokumen-sekolah" class="table table-hover align-middle dt-table">
                <caption class="visually-hidden">Dokumen sekolah, kategori, preview, dan aksi unduh</caption>
                <colgroup>
                    <col data-dt-column="name">
                    <col data-dt-column="category">
                    <col data-dt-column="preview">
                    <col data-dt-column="action">
                </colgroup>
                <thead>
                    <tr>
                        <x-table.heading column="name">Nama Dokumen</x-table.heading>
                        <x-table.heading width="180px" column="category">Kategori</x-table.heading>
                        <x-table.heading width="150px" column="preview">Preview</x-table.heading>
                        <x-table.heading width="90px" column="action">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dokumen as $row)
                        <tr>
                            <td data-dt-column="name" class="fw-semibold">{{ $row->nama_surat }}</td>
                            <td data-dt-column="category">{{ $row->kategori_surat }}</td>
                            <td data-dt-column="preview">
                                @if (strtolower(pathinfo($row->file, PATHINFO_EXTENSION)) === 'pdf')
                                    <a
                                        href="{{ asset('uploads/dokumen/'.$row->file) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="btn btn-outline-secondary dt-btn-detail"
                                        aria-label="Preview {{ $row->nama_surat }}"
                                    >
                                        Lihat File <i class="bi bi-file-earmark-text-fill" aria-hidden="true"></i>
                                    </a>
                                @else
                                    <span class="text-muted small">Preview hanya untuk PDF</span>
                                @endif
                            </td>
                            <td data-dt-column="action">
                                <x-table.actions label="Aksi dokumen {{ $row->nama_surat }}">
                                    <li>
                                        <a class="dropdown-item" href="{{ asset('uploads/dokumen/'.$row->file) }}" download>
                                            <i class="bi bi-download me-2" aria-hidden="true"></i> Download
                                        </a>
                                    </li>
                                </x-table.actions>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="4"
                            :filtered="$search !== '' || $selectedKategori !== []"
                            title="Belum ada dokumen sekolah."
                            no-results-title="Tidak ada dokumen yang sesuai dengan pencarian atau filter."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table.pagination :paginator="$dokumen" :show-summary="true"/>
    </x-table.card>
</x-table.page>
@endsection
