@extends('layouts.app')

@section('title', 'Status Validasi Jadwal')

@php
    $statusLabels = collect($statusOptions)->pluck('label', 'value')->all();
    $filterCriteria = [
        ['name' => 'search', 'label' => 'Pencarian', 'value' => $search],
    ];

    foreach ($selectedStatuses as $status) {
        $filterCriteria[] = [
            'name' => 'status',
            'label' => 'Status',
            'value' => $status,
            'display' => $statusLabels[$status],
        ];
    }

    $hasActiveFilter = $search !== '' || $selectedStatuses !== [];
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Wali Kelas'],
            ['label' => 'Jadwal'],
            ['label' => 'Status Validasi Jadwal'],
        ]"
    />

    <x-table.page-header        
        title="Status Validasi Jadwal"
        description="Pantau proses validasi jadwal pelajaran yang telah diajukan kepada Kepala Sekolah."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>
    <x-alert.flash key="warning" type="warning"/>

    <x-table.card
        title="Riwayat Validasi Jadwal"
        subtitle="Status persetujuan jadwal pelajaran pada tahun ajaran aktif."
        :count="$jadwals->total()"
        count-label="jadwal"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-status-validasi"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari jadwal"
                search-placeholder="Cari kelas, hari, mata pelajaran, atau catatan..."
                :filter-options="$statusOptions"
                filter-name="status"
                :filter-value="$selectedStatuses"
                filter-label="Filter"
                filter-menu-title="Status Validasi"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria"/>

        <x-table.container
            id="dt-guru-status-validasi"
            label="Riwayat validasi jadwal"
            caption="Status persetujuan jadwal pelajaran"
            :columns="$columns"
            :fixed="true"
            min-width="68rem"
        >
            <tbody>
                @forelse ($jadwals as $item)
                    <tr>    
                        <td data-dt-column="day">{{ $item->hari?->nama ?? '-' }}</td>
                        <td data-dt-column="period">
                            @if ($item->jamPelajaran)
                                <span class="me-1">Jam {{ $item->jamPelajaran->jam_ke }}</span>
                                <span class="small text-muted">
                                    ({{ substr($item->jamPelajaran->mulai, 0, 5) }}
                                    - {{ substr($item->jamPelajaran->selesai, 0, 5) }})
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        <td data-dt-column="subject">{{ $item->mapel?->nama_mapel ?? '-' }}</td>
                        <td data-dt-column="class">
                            <span class="fw-semibold">{{ $item->kelas?->nama_kelas_label ?? '-' }}</span>
                        </td>                                                                        
                        <td data-dt-column="status">
                            @switch($item->status)
                                @case('submitted')
                                    <i class="bi bi-clock"></i> Menunggu
                                    @break
                                @case('approved')
                                    <i class="bi bi-check-lg"></i> Disetujui
                                    @break
                                @case('rejected')
                                    <i class="bi bi-x-lg"></i> Ditolak
                                    @break
                                @case('published')
                                    Terpublikasi
                                    @break
                                @default
                                    Belum Mengajukan
                            @endswitch
                        </td>
                        <td data-dt-column="note">
                            {{ filled($item->catatan) ? $item->catatan : '-' }}
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada data validasi jadwal"
                        description="Jadwal yang diajukan akan tampil di sini."
                        no-results-title="Tidak ada jadwal yang cocok"
                        no-results-description="Ubah kata kunci atau filter status, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$jadwals" :show-summary="true"/>
        </div>
    </x-table.card>
</x-table.page>
@endsection
