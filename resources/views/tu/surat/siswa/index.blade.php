@extends('layouts.app')

@section('title', 'Arsip Dokumen Siswa')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Arsip & Dokumen'],
            [
                'label' => 'Arsip Dokumen Sekolah',
                'url' => route('operator.dokumen.sekolah'),
            ],
            [
                'label' => 'Arsip Dokumen Siswa',
                'url' => route('operator.dokumen.siswa'),
            ],
        ]"
    />

    <x-table.page-header        
        title="Data Dokumen Siswa"
        description="Kelola template dokumen internal siswa."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <x-table.card
        title="Daftar Dokumen Siswa"
        subtitle="Seluruh dokumen siswa pada SDN Mekar Jaya."
        :count="$dokumen->total()"
        count-label="dokumen"
    >
        <x-slot:headerActions>
            @include('tu.surat.partials.navigation')
        </x-slot:headerActions>

        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tu-dokumen-siswa"
                :action="route('operator.dokumen.siswa')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari dokumen siswa"
                search-placeholder="Cari nama atau kategori dokumen..."
                :filters="false"
                :filter-options="$kategoriOptions"
                filter-name="kategori"
                :filter-value="$selectedKategori"
                filter-label="Filter"
                filter-menu-title="Kategori dokumen"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
                :creatable="true"
                :create-url="route('operator.dokumen.create', 'siswa')"
                create-label="Tambah Dokumen Siswa"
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
            <table id="dt-tu-dokumen-siswa" class="table table-hover align-middle dt-table">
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
                        <x-table.heading width="120px" column="preview">Preview</x-table.heading>
                        <x-table.heading width="90px" column="action">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dokumen as $row)
                        <tr>
                            <td data-dt-column="name" class="fw-semibold">{{ $row->nama_surat }}</td>
                            <td data-dt-column="category">
                                {{ $row->kategori_surat }}
                            </td>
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
                                <x-table.actions>
                                    <li>
                                        <a class="dropdown-item" href="{{ asset('uploads/dokumen/'.$row->file) }}" download>
                                            <i class="bi bi-download me-2"></i> Download
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.dokumen.edit', $row->id) }}">
                                            <i class="bi bi-pencil-square me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('operator.dokumen.destroy', $row->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="dropdown-item text-danger btn-confirm"
                                                data-title="HAPUS DOKUMEN INI?"
                                                data-message="Dokumen ini akan dihapus secara permanen"
                                                data-button="btn-danger"
                                            >
                                                <i class="bi bi-trash me-2"></i> Hapus
                                            </button>
                                        </form>
                                    </li>
                                </x-table.actions>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="4"
                            title="Tidak ada dokumen siswa yang sesuai dengan pencarian atau filter."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table.pagination :paginator="$dokumen" :show-summary="true"/>
    </x-table.card>
</x-table.page>
@endsection
