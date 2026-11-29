@extends('layouts.app')

@section('title', 'Mata Pelajaran')

@section('content')
<div class="container-fluid dt-siswa-page">
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Master Data'],
            ['label' => 'Mata Pelajaran'],
        ]"
    />
    <x-table.page-header
        title="Mata Pelajaran"
        description="Daftar dan informasi mata pelajaran sekolah."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Mata Pelajaran"
        subtitle="Mata pelajaran yang terdata di sekolah"
        :count="$mata_pelajaran->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="tu-mapel-table"
                :action="route('tu.mapel.index')"
                :searchable="true"
                search-name="q"
                :search-value="request('q')"
                search-label="Cari mata pelajaran"
                search-placeholder="Cari nama atau kode mapel..."
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
                :creatable="true"
                :create-url="route('tu.mapel.create')"
                create-label="Tambah Mata Pelajaran"
            >
                <x-slot:columnMenu>
                    <label class="dt-column-menu__option">
                        <input type="checkbox" data-dt-column="code" checked>
                        <span>Kode</span>
                    </label>

                    <label class="dt-column-menu__option">
                        <input type="checkbox" data-dt-column="name" checked>
                        <span>Nama Mata Pelajaran</span>
                    </label>
                </x-slot:columnMenu>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips
            :criteria="[
                [
                    'name' => 'q',
                    'label' => 'Search',
                    'value' => request('q'),
                ],
            ]"
        />

        <div
            class="table-responsive dt-siswa-table-wrap"
            role="region"
            aria-label="Daftar mata pelajaran"
            tabindex="0"
        >
            <table
                id="tu-mapel-table"
                class="table table-hover align-middle dt-table"
            >
                <caption class="visually-hidden">Daftar mata pelajaran</caption>
                <colgroup>
                    <col data-dt-column="code">
                    <col data-dt-column="name">
                    <col>
                </colgroup>
                <thead>
                    <tr>
                        <x-table.heading column="code">Kode</x-table.heading>
                        <x-table.heading column="name">Nama Mata Pelajaran</x-table.heading>
                        <x-table.heading>Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mata_pelajaran as $row)
                        <tr>
                            <td class="text-nowrap" data-dt-column="code">
                                <span class="fw-semibold">
                                    {{ $row->kode_mapel ?? '-' }}
                                </span>
                            </td>
                            <td data-dt-column="name">
                                <span class="fw-semibold">{{ $row->nama_mapel }}</span>
                            </td>
                            <td>
                                <x-table.actions>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('tu.mapel.detail', $row->id) }}">
                                            <i class="bi bi-eye me-2"></i> Detail
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('tu.mapel.edit', $row->id) }}">
                                            <i class="bi bi-pencil-square me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('tu.mapel.destroy', $row->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="dropdown-item text-danger btn-confirm"
                                                data-title="Hapus Mata Pelajaran"
                                                data-message="Mata pelajaran akan dihapus dari sistem ini."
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
                        @if (request()->filled('q'))
                            <x-table.empty
                                :colspan="3"
                                state="no-results"
                                title="Tidak ada mata pelajaran yang cocok"
                                description="Ubah kata kunci pencarian, lalu coba lagi."
                            />
                        @else
                            <x-table.empty
                                :colspan="3"
                                state="empty"
                                title="Belum ada data mata pelajaran"
                                description="Data mata pelajaran belum tersedia."
                            />
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="dt-siswa-pagination">
            <x-table.pagination
                :paginator="$mata_pelajaran"
                :show-summary="true"
            />
        </div>
    </x-table.card>
</div>
@endsection