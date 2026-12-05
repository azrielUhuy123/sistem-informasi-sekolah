@extends('layouts.app')

@section('title', 'Berkas & Verifikasi Siswa Pindahan')

@section('content')
@php
    $documents = [
        'surat_pindah' => 'Surat Pindah dari Sekolah',
        'surat_keluar_dapodik' => 'Print Out Surat Keluar dari Dapodik',
        'raport' => 'Raport',
        'akta_lahir' => 'Akta Kelahiran',
        'kartu_keluarga' => 'Kartu Keluarga',
    ];
@endphp

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => 'Siswa Pindahan'],
            ['label' => 'Data Pendaftar', 'url' => route('ppdb.pindahan.pendaftar.index')],
            ['label' => 'Verifikasi Berkas'],
        ]"
    />

    <x-table.page-header
        title="Verifikasi Berkas"
        description="Periksa kelengkapan dokumen pendaftaran {{ $pendaftar->nama }} ({{ $pendaftar->no_pendaftaran }})."
    >
        <x-slot:actions>
            <a href="{{ route('ppdb.pindahan.pendaftar.show', $pendaftar) }}" class="btn btn-outline-secondary dt-toolbar__button">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-table.page-header>

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>
    <x-alert.flash key="warning" type="warning"/>

    <x-table.card
        title="Berkas Persyaratan"
        subtitle="Pastikan seluruh berkas wajib tersedia sebelum menerima pendaftar."
    >
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Persyaratan</th>
                        <th scope="col">Status / Berkas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $field => $label)
                        <tr>
                            <th scope="row" class="fw-semibold">{{ $label }}</th>
                            <td>
                                @if ($pendaftar->{$field})
                                    <a
                                        href="{{ route('ppdb.pindahan.pendaftar.document', ['pendaftar' => $pendaftar, 'field' => $field]) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                    >
                                        <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>
                                        Lihat Berkas
                                    </a>
                                @else
                                    <span class="badge-status nonaktif">Belum ada</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="fw-semibold">NISN (10 Digit)</th>
                        <td>{{ $pendaftar->nisn_sekolah_asal ?: 'Belum ada' }}</td>
                    </tr>
                    @if ($pendaftar->printout_nisn)
                        <tr>
                            <th scope="row" class="fw-semibold">Lampiran Print Out NISN Lama</th>
                            <td>
                                <a
                                    href="{{ route('ppdb.pindahan.pendaftar.document', ['pendaftar' => $pendaftar, 'field' => 'printout_nisn']) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                >
                                    <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>
                                    Lihat Berkas
                                </a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if (in_array($pendaftar->status, ['pending', 'verifikasi'], true))
            <div class="d-flex flex-wrap gap-2 mt-4">
                <form method="POST" action="{{ route('ppdb.pindahan.pendaftar.terima', $pendaftar) }}">
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-primary dt-toolbar__button btn-confirm"
                        data-title="TERIMA PENDAFTAR?"
                        data-message="Pendaftar akan diterima jika seluruh dokumen, kuota, dan kapasitas kelas memenuhi ketentuan."
                        data-button="btn-primary"
                    >
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        Terima
                    </button>
                </form>
                <form method="POST" action="{{ route('ppdb.pindahan.pendaftar.tolak', $pendaftar) }}">
                    @csrf
                    <button
                        type="submit"
                        class="btn btn-outline-danger dt-toolbar__button btn-confirm"
                        data-title="TOLAK PENDAFTAR?"
                        data-message="Pendaftaran siswa pindahan ini akan ditolak."
                        data-button="btn-danger"
                    >
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                        Tolak
                    </button>
                </form>
            </div>
        @endif
    </x-table.card>
</x-table.page>
@endsection
