@extends('layouts.app')

@section('title', 'Pengajuan Surat')

@section('content')

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Arsip & Dokumen'],
            ['label' => 'Pengajuan Surat'],            
        ]"
    />

    <x-table.page-header        
        title="Data Pengajuan Surat"
        description="Kelola pengajuan surat atau laporan untuk divalidasi kepala sekolah."
    />

    {{-- ALERT --}}
    <x-alert.flash key="success" type="success"/>

    <x-alert.flash key="error" type="danger"/>    

    {{-- TABLE --}}
    <x-table.card
        title="Daftar Pengajuan Surat"
        subtitle="Seluruh Pengajuan Surat pada SDN Mekar Jaya"
        :count="$pengajuan->total()"
        count-label="data"
    >
 
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tu-pengajuan-surat"
                :action="route('operator.pengajuan-surat.index')"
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
                :exportable="$pengajuan->total() > 0"
                :export-url="route('operator.pengajuan-surat.export', request()->except('page'))"
                export-label="Export Excel"
                :creatable="true"
                :create-url="route('operator.pengajuan-surat.create')"
                create-label="Tambah Dokumen"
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
            <table id="dt-tu-pengajuan-surat" class="table table-hover align-middle dt-table">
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
                        <x-table.heading width="150px" column="status">Status</x-table.heading>
                        <x-table.heading width="90px" column="action">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengajuan as $row)
                        <tr>
                            <td data-dt-column="document" class="fw-semibold">{{ $row->nama_surat }}</td>
                            <td data-dt-column="category">
                                
                                    {{ $row->kategori_surat }}
                                
                            </td>
                            <td data-dt-column="status">
                                @if(in_array($row->status, ['draft', 'pending'], true))                                    
                                    <i class="bi bi-clock"></i> Menunggu                                    
                                @elseif($row->status == 'disetujui')
                                    <span class="badge-status aktif">
                                        <i class="bi bi-check-circle-fill me-2"></i> Valid
                                    </span>
                                @else
                                    <span class="badge-status nonaktif">
                                        <i class="bi bi-x-circle-fill me-2"></i> Ditolak
                                    </span>
                                @endif
                            </td>
                            <td data-dt-column="action">
                                <x-table.actions>                                 
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.pengajuan-surat.show', $row->id) }}">
                                            <i class="bi bi-eye me-2"></i> Detail
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.pengajuan-surat.edit', $row->id) }}">
                                            <i class="bi bi-pencil-square me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('operator.pengajuan-surat.destroy', $row->id) }}"
                                            method="POST"
                                            >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                            class="dropdown-item text-danger btn-confirm"
                                            data-title="HAPUS PENGAJUAN SURAT?"
                                            data-message="Pengajuan Surat akan dihapus secara permanen"
                                            data-button="btn-danger">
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
                            title="Tidak ada pengajuan surat yang sesuai dengan pencarian atau filter."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table.pagination :paginator="$pengajuan" :show-summary="true"/>
    </x-table.card>

</x-table.page>
@endsection
