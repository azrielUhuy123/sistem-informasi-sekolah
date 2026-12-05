@extends('layouts.app')

@section('title', 'Nomor Surat')

@php
    $assignmentRoutePrefix = request()->routeIs('walikelas.*') ? 'walikelas' : 'guru-bidang';
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Guru'],
            ['label' => 'Arsip & Dokumen'],
            ['label' => 'Nomor Surat'],
        ]"
    />

    <x-table.page-header
        title="Data Nomor Surat"
        description="Lihat nomor surat yang tercatat untuk akun Anda."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <x-table.card
        title="Riwayat Nomor Surat"
        subtitle="Nomor surat yang pernah tercatat pada akun Anda."
        :count="$nomorSurat->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-nomor-surat"
                :action="route($assignmentRoutePrefix . '.nomor-surat.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari nomor surat"
                search-placeholder="Cari nomor surat..."
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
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

        <div class="table-responsive dt-siswa-table-wrap">
            <table id="dt-guru-nomor-surat" class="table table-hover align-middle dt-table">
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
                    @forelse ($nomorSurat as $item)
                        <tr>
                            <td data-dt-column="document">
                                <div class="fw-semibold">{{ $item->nomor_surat }}</div>
                                <small class="text-muted">Nomor Surat Resmi</small>
                            </td>
                            <td data-dt-column="created">
                                <div>{{ $item->created_at->translatedFormat('d F Y') }}</div>
                                <small class="text-muted">{{ $item->created_at->format('H:i') }} WIB</small>
                            </td>
                            <td data-dt-column="status">
                                <span class="badge-status aktif">
                                    <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
                                    Digunakan
                                </span>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="3"
                            :filtered="$search !== ''"
                            title="Belum ada nomor surat."
                            no-results-title="Tidak ada nomor surat yang sesuai dengan pencarian."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table.pagination :paginator="$nomorSurat" :show-summary="true"/>
    </x-table.card>
</x-table.page>
@endsection
