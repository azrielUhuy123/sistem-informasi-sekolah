@extends('layouts.app')

@section('title', 'Daftar Ulang Peserta Didik Baru')

@section('content')
@php
    $statusLabels = collect($statusOptions)->pluck('label', 'value')->all();
    $filterCriteria = [
        ['name' => 'search', 'label' => 'Search', 'value' => $search],
    ];

    foreach ($selectedStatuses as $status) {
        $filterCriteria[] = [
            'name' => 'status',
            'label' => 'Status',
            'value' => $status,
            'display' => $statusLabels[$status],
        ];
    }
@endphp

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => 'Daftar Ulang Peserta Didik Baru'],
        ]"
    />

    <x-table.page-header
        title="Daftar Ulang Peserta Didik Baru"
        description="Pantau status daftar ulang dan konfirmasikan pendaftar yang telah menyelesaikan prosesnya."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>
    <x-alert.flash key="warning" type="warning"/>

    <x-table.card
        title="Daftar Ulang Peserta Didik Baru"
        subtitle="Pendaftar yang telah diterima, termasuk status daftar ulang dan konfirmasi operator."
        :count="$data->total()"
        count-label="pendaftar"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-ppdb-daftar-ulang"
                :action="route('ppdb.daftar-ulang.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari pendaftar daftar ulang"
                search-placeholder="Cari nama, nomor pendaftaran, atau tanggal lahir..."
                :columns="$columns"
                :filter-options="$statusOptions"
                filter-name="status"
                :filter-value="$selectedStatuses"
                filter-label="Filter"
                filter-menu-title="Status Daftar Ulang"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips
            :criteria="$filterCriteria"
        />

        <x-table.container
            id="dt-ppdb-daftar-ulang"
            label="Daftar ulang pendaftar PPDB"
            caption="Status daftar ulang pendaftar yang diterima"
            :columns="$columns"
            :fixed="true"
            min-width="62rem"
        >
            <tbody>
                @forelse ($data as $item)
                    <tr>
                        <td data-dt-column="registration">
                            {{ $item->no_pendaftaran }}
                        </td>
                        <th scope="row" data-dt-column="name">
                            <span class="fw-semibold">{{ $item->nama }}</span>
                        </th>
                        <td data-dt-column="birth_date">{{ $item->tanggal_lahir }}</td>
                        <td data-dt-column="status">
                            @if ($item->status_daftar_ulang !== 'sudah')
                                <i class="bi bi-clock"></i> Belum Daftar Ulang                                                                   
                            @elseif ($item->siswa_id)
                                <i class="bi bi-check-lg"></i> Disetujui
                            @else
                                Sudah Daftar Ulang
                            @endif
                        </td>
                        <td data-dt-column="action">
                            @if ($item->status_daftar_ulang === 'sudah' && !$item->siswa_id)
                                <form
                                    action="{{ route('ppdb.daftar-ulang.konfirmasi', $item) }}"
                                    method="POST"
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="btn btn-sm btn-primary dt-btn-detail btn-confirm"
                                        data-title="KONFIRMASI DAFTAR ULANG?"
                                        data-message="Daftar ulang peserta didik baru akan dikonfirmasi."
                                        data-button="btn-primary"
                                    >
                                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                                        Konfirmasi
                                    </button>
                                </form>
                            @else                                                                    
                                {{ $item->siswa_id ? 'Sudah' : 'Belum Daftar Ulang' }}                                                                    
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$search !== '' || $selectedStatuses !== []"
                        :title="$search !== '' || $selectedStatuses !== []
                            ? 'Tidak ada pendaftar yang sesuai dengan pencarian atau filter status.'
                            : 'Belum ada pendaftar yang perlu diproses untuk daftar ulang.'"
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <x-table.pagination :paginator="$data" :show-summary="true"/>
    </x-table.card>
</x-table.page>
@endsection
