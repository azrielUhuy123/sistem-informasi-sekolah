@extends('layouts.app')

@section('title', 'Manajemen Kelas')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Manajemen Kelas'],
        ]"
    />

    <x-table.page-header
        title="Manajemen Kelas"
        description="Kelola grup kelas berdasarkan tingkat dan angkatan."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Grup Kelas"
        subtitle="Grup kelas berdasarkan tingkat dan angkatan"
        :count="$grupKelas->count()"
        count-label="data"
    >
        @php
            $columns = [
                'number' => ['label' => 'No', 'width' => '3rem', 'align' => 'center'],
                'level' => ['label' => 'Tingkat', 'width' => '15rem'],
                'year' => ['label' => 'Angkatan', 'width' => '8rem'],
                'rombel' => ['label' => 'Jumlah Rombel', 'width' => '10rem'],
                'action' => ['label' => 'Aksi', 'width' => '12rem'],
            ];
        @endphp

        <x-table.container
            id="tu-kelas-table"
            label="Daftar grup kelas"
            caption="Grup kelas berdasarkan tingkat dan angkatan, jumlah rombel, dan tautan tindakan"
            :columns="$columns"
            :fixed="true"
            min-width="59rem"
        >
            <tbody>
                @forelse ($grupKelas as $grup)
                    <tr>
                        <td class="dt-cell-number" data-dt-column="number">
                            {{ $loop->iteration }}
                        </td>
                        <th scope="row" data-dt-column="level">
                            <span class="fw-semibold">Kelas {{ $grup->kelasMaster->tingkat }}</span>
                        </th>
                        <td class="dt-cell-tabular" data-dt-column="year">
                            {{ $grup->angkatan->tahun }}
                            @if (filled($grup->angkatan->keterangan))
                                <span class="text-muted">({{ $grup->angkatan->keterangan }})</span>
                            @endif
                        </td>
                        <td data-dt-column="rombel">
                            <x-table.status-badge
                                :status="$grup->jumlah_kelas > 0 ? 'aktif' : 'selesai'"
                                :label="$grup->jumlah_kelas . ' rombel'"
                            />
                        </td>
                        <td data-dt-column="action">
                            <div class="d-flex flex-wrap gap-2">
                                <a
                                    class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                    href="{{ route('operator.kelas.rombel.index', $grup->id) }}"
                                >
                                    Rombel
                                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                </a>
                                <a
                                    class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                    href="{{ route('operator.kelas.export', $grup) }}"
                                >
                                    <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                                    Export Excel
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        title="Belum ada grup kelas"
                        description="Data grup kelas belum tersedia."
                    />
                @endforelse
            </tbody>
        </x-table.container>
    </x-table.card>
</x-table.page>
@endsection
