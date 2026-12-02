@extends('layouts.app')

@section('title', 'Nomor Surat')

@section('content')

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Arsip & Dokumen'],
            [
                'label' => 'Nomor Surat',                
            ],            
        ]"
    />

    <x-table.page-header
        title="Data Nomor Surat"
        description="Kelola data nomor surat sekolah."
    />

    {{-- ALERT --}}
    <x-alert.flash key="success" type="success"/>

    <x-alert.flash key="error" type="danger"/>

    {{-- CARD --}}
    {{-- ================= TABLE ================= --}}
    <x-table.card
        title="Riwayat Nomor Surat"
        subtitle="Seluruh nomor surat yang pernah dibuat."
        :count="$nomorSurat->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tu-nomor-surat"
                :action="route('operator.nomor-surat.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari nomor surat"
                search-placeholder="Cari nomor surat..."
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                <x-slot:afterColumnControls>
                    <button
                        type="submit"
                        form="tu-generate-nomor-surat"
                        class="btn btn-primary dt-toolbar__button"
                    >
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        Generate Nomor
                    </button>
                </x-slot:afterColumnControls>
                <x-slot:columnMenu>
                    @foreach ([
                        'document' => 'Nomor surat',
                        'created' => 'Tanggal dibuat',
                        'status' => 'Status',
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
            ]"
        />
        <form id="tu-generate-nomor-surat" action="{{ route('operator.nomor-surat.generate') }}" method="POST">
            @csrf
        </form>
        <div class="table-responsive dt-siswa-table-wrap">
            <table id="dt-tu-nomor-surat" class="table table-hover align-middle dt-table">
                <caption class="visually-hidden">Riwayat nomor surat resmi, tanggal dibuat, dan status penggunaan</caption>
                <colgroup>
                    <col data-dt-column="document">
                    <col data-dt-column="created">
                    <col data-dt-column="status">
                </colgroup>
                <thead>
                    <tr>
                        <x-table.heading column="document">Nomor Surat</x-table.heading>
                        <x-table.heading width="220px" column="created">Tanggal Dibuat</x-table.heading>
                        <x-table.heading width="170px" column="status">Status</x-table.heading>
                    </tr>
                </thead>

                <tbody>
                    @forelse($nomorSurat as $item)
                    <tr>
                        <td data-dt-column="document">
                            <div class="d-flex align-items-center">                                
                                <div>
                                    <div class="fw-semibold">{{ $item->nomor_surat }}</div>
                                    <small class="text-muted">Nomor Surat Resmi</small>
                                </div>
                            </div>
                        </td>

                        <td data-dt-column="created">
                            <div>{{ $item->created_at->translatedFormat('d F Y') }}</div>
                            <small class="text-muted">{{ $item->created_at->format('H:i') }} WIB</small>
                        </td>

                        <td data-dt-column="status">
                            <span class="badge-status aktif">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                Digunakan
                            </span>
                        </td>
                    </tr>
 
                    @empty
                        <x-table.empty
                            :colspan="3"
                            title="Tidak ada nomor surat yang sesuai dengan pencarian."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-table.pagination :paginator="$nomorSurat" :show-summary="true"/>
    </x-table.card>
</x-table.page>

@endsection