@extends('layouts.app')

@section('title', 'Penempatan Kelas')

@section('content')
@php
    $sourceLabels = collect($sourceOptions)->pluck('label', 'value')->all();
    $filterCriteria = [
        ['name' => 'search', 'label' => 'Search', 'value' => $search],
    ];

    foreach ($selectedSources as $source) {
        $filterCriteria[] = [
            'name' => 'source',
            'label' => 'Asal',
            'value' => $source,
            'display' => $sourceLabels[$source],
        ];
    }
@endphp

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB & Pindahan'],
            ['label' => 'Penempatan Kelas'],
        ]"
    />

    <x-table.page-header
        title="Penempatan Kelas"
        description="Tempatkan siswa baru PPDB dan siswa pindahan yang belum memiliki kelas pada tahun ajaran aktif."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>
    <x-alert.flash key="warning" type="warning"/>

    <x-table.card
        title="Daftar Siswa Belum Ditempatkan"
        subtitle="Pilihan kelas menyesuaikan asal pendaftar, tingkat tujuan, dan angkatan."
        :count="$data->total()"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-ppdb-penempatan-kelas"
                :action="route('ppdb.penempatan-kelas.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari siswa"
                search-placeholder="Cari nama atau nomor pendaftaran..."
                :columns="$columns"
                :filter-options="$sourceOptions"
                filter-name="source"
                :filter-value="$selectedSources"
                filter-label="Asal"
                filter-menu-title="Asal Pendaftar"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips
            :criteria="$filterCriteria"
        />

        <x-table.container
            id="dt-ppdb-penempatan-kelas"
            label="Penempatan kelas PPDB dan pindahan"
            caption="Siswa PPDB dan pindahan yang belum ditempatkan"
            :columns="$columns"
            :fixed="true"
            min-width="60rem"
        >
            <tbody>
                @forelse ($data as $item)
                    @php
                        $kelasSesuai = $kelas->filter(function ($kelasItem) use ($item) {
                            $tingkat = $kelasItem->kelasGrup?->kelasMaster?->tingkat;

                            if ($tingkat !== $item->tingkat_tujuan) {
                                return false;
                            }

                            return $item->source !== 'ppdb'
                                || (int) $kelasItem->kelasGrup->angkatan_id === (int) $item->siswa->angkatan_id;
                        });
                    @endphp
                    <tr>
                        <td data-dt-column="source">                            
                            {{ $item->source_label }}                            
                        </td>
                        <td data-dt-column="registration">{{ $item->no_pendaftaran }}</td>
                        <th scope="row" data-dt-column="name">
                            <span class="fw-semibold">{{ $item->nama }}</span>
                        </th>
                        <td data-dt-column="target_grade">Kelas {{ $item->tingkat_tujuan }}</td>
                        <td data-dt-column="placement">
                            @if ($kelasSesuai->isNotEmpty())
                                <form method="POST" action="{{ $item->store_url }}" class="d-flex gap-2">
                                    @csrf
                                    <select name="kelas_id" class="dt-toolbar__control" required>
                                        <option value="">Pilih kelas</option>
                                        @foreach ($kelasSesuai as $kelasItem)
                                            <option value="{{ $kelasItem->id }}">
                                                {{ $kelasItem->nama_kelas_label }}
                                                ({{ $kelasItem->jumlah_siswa }} siswa)
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary dt-btn-detail btn-confirm"
                                        data-title="Tempatkan {{ $item->nama }} ke kelas yang dipilih?"
                                        data-message="Pastikan kelas yang dipilih sesuai dengan tingkat tujuan dan angkatan siswa."
                                        data-button="btn-primary"
                                    >
                                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                                        Konfirmasi
                                    </button>
                                </form>
                            @else
                                <span class="text-muted small">
                                    Kelas tingkat {{ $item->tingkat_tujuan }} yang sesuai belum tersedia.
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$search !== '' || $selectedSources !== []"
                        :title="$search !== '' || $selectedSources !== []
                            ? 'Tidak ada siswa yang sesuai dengan pencarian atau filter asal.'
                            : 'Semua siswa yang berhak sudah memiliki penempatan kelas.'"
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <x-table.pagination :paginator="$data" :show-summary="true"/>
    </x-table.card>
</x-table.page>
@endsection
