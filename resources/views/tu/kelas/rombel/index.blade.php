@extends('layouts.app')

@section('title', 'Manajemen Rombel')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Manajemen Kelas', 'url' => route('operator.kelas.index')],
            ['label' => 'Manajemen Rombel'],
        ]"
    />

    <x-table.page-header        
        title="Manajemen Rombel"
        :description="'Kelola rombel Kelas ' . $kelasGrup->kelasMaster->tingkat . ' Angkatan ' . $kelasGrup->angkatan->tahun . '.'"
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Rombel"
        :subtitle="'Kelas ' . $kelasGrup->kelasMaster->tingkat . ' - Angkatan ' . $kelasGrup->angkatan->tahun"
        :count="$rombels->count()"
        count-label="data"
    >
        <x-slot:headerActions>
            @if ($nextRombelOrdinal > 3)
                <button
                    type="button"
                    class="btn btn-primary rounded-3"
                    data-bs-toggle="modal"
                    data-bs-target="#modalExtraRombel"
                >
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                    Tambah Rombel {{ $nextRombelLabel }}
                </button>
            @else
                <form action="{{ route('operator.kelas.rombel.store', $kelasGrup->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="expected_name" value="{{ $nextRombelName }}">
                    <button type="submit" class="btn btn-primary rounded-3">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
                        Tambah Rombel {{ $nextRombelLabel }}
                    </button>
                </form>
            @endif
        </x-slot:headerActions>

        @if (session('import_report'))
            <div class="alert alert-info border-0 shadow-sm mb-4" role="status">
                <div class="fw-semibold mb-2">
                    <i class="bi bi-info-circle me-2" aria-hidden="true"></i>
                    Laporan Import
                </div>
                <div class="small">
                    Total diproses: {{ session('import_report.total') }}<br>
                    Penempatan baru: {{ session('import_report.created') }}<br>
                    Pindah kelas: {{ session('import_report.updated') }}
                </div>
            </div>
        @endif

        @php
            $columns = [                
                'rombel' => ['label' => 'Rombel', 'width' => '6rem'],
                'level' => ['label' => 'Tingkat', 'width' => '4rem'],
                'teacher' => ['label' => 'Wali Kelas'],
                'students' => ['label' => 'Jumlah Siswa', 'width' => '10rem'],
                'year' => ['label' => 'Angkatan', 'width' => '8rem'],
                'action' => ['label' => 'Aksi', 'width' => '12rem'],
            ];
        @endphp

        <x-table.container
            id="tu-rombel-table"
            label="Daftar rombel"
            caption="Daftar rombel, wali kelas, jumlah siswa, angkatan, dan tindakan"
            :columns="$columns"
            :fixed="true"
            min-width="59rem"
        >
            <tbody>
                @forelse ($rombels as $rombel)
                    <tr>                        
                        <th scope="row" data-dt-column="rombel">
                            <span class="fw-semibold">Kelas {{ $rombel->nama_kelas_label }}</span>
                        </th>
                        <td class="dt-cell-tabular" data-dt-column="level">
                            {{ $kelasGrup->kelasMaster->tingkat }}
                        </td>
                        <td data-dt-column="teacher">                            
                            {{ $rombel->waliKelas?->guru?->nama ?? 'Belum ditentukan' }}
                            
                            @if ($rombel->waliKelas?->guru?->nip)
                                <span class="d-block small text-muted">
                                    NIP: {{ $rombel->waliKelas->guru->nip }}
                                </span>
                            @endif
                        </td>
                        <td data-dt-column="students">
                            <x-table.status-badge
                                :status="$rombel->siswa_count > 0 ? 'aktif' : 'selesai'"
                                :label="$rombel->siswa_count . ' siswa'"
                            />
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="year">
                            {{ $kelasGrup->angkatan->tahun }}
                        </td>
                        <td data-dt-column="action">
                            <div class="d-flex flex-wrap gap-2">
                                <a
                                    href="{{ route('operator.kelas.rombel.show', $rombel->id) }}"
                                    class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                >
                                    Detail
                                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                </a>
                                <form
                                    action="{{ route('operator.kelas.rombel.destroy', $rombel->id) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('DELETE')
                                    @if ($rombel->siswa_count > 0)
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                            aria-label="Rombel {{ $rombel->nama_kelas_label }} tidak dapat dihapus karena masih memiliki siswa"
                                            title="Tidak dapat dihapus selama masih ada siswa"
                                            disabled
                                        >
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger dt-btn-detail btn-confirm"
                                            aria-label="Hapus rombel {{ $rombel->nama_kelas_label }}"
                                            data-title="Hapus Rombel"
                                            data-message="Rombel {{ $rombel->nama_kelas_label }} akan dihapus."
                                            data-button="btn-danger"
                                        >
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        title="Belum ada rombel"
                        description="Belum ada rombel untuk tingkat dan angkatan ini."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="d-flex justify-content-end mt-3">
            <a href="{{ route('operator.kelas.index') }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
                Kembali
            </a>
        </div>
    </x-table.card>

    @if ($nextRombelOrdinal > 3)
        <div
            class="modal fade"
            id="modalExtraRombel"
            tabindex="-1"
            aria-labelledby="modalExtraRombelLabel"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow rounded-4">
                    <div class="modal-header border-0 px-4 pt-4">
                        <h5 class="modal-title fw-bold" id="modalExtraRombelLabel">
                            Konfirmasi Rombel Tambahan
                        </h5>
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Tutup"
                        ></button>
                    </div>
                    <div class="modal-body px-4">
                        Rombel standar untuk tingkat ini adalah A sampai C.
                        Anda akan membuat rombel
                        <strong>{{ $nextRombelLabel }}</strong>.
                        Lanjutkan?
                    </div>
                    <div class="modal-footer border-0 px-4 pb-4">
                        <button
                            type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal"
                        >
                            Batal
                        </button>
                        <form action="{{ route('operator.kelas.rombel.store', $kelasGrup->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="expected_name" value="{{ $nextRombelName }}">
                            <input type="hidden" name="confirm_over_limit" value="1">
                            <button type="submit" class="btn btn-primary">
                                Buat Rombel {{ $nextRombelLabel }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</x-table.page>
@endsection
