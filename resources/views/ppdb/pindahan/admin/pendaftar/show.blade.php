@extends('layouts.app')

@section('title', 'Detail Pendaftar Siswa Pindahan')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => 'Siswa Pindahan'],
            ['label' => 'Data Pendaftar', 'url' => route('ppdb.pindahan.pendaftar.index')],
            ['label' => 'Detail Pendaftar'],
        ]"
    />

    <x-table.page-header
        title="{{ $pendaftar->nama }}"
        description="Detail pendaftaran nomor {{ $pendaftar->no_pendaftaran }}."
    >
        <x-slot:actions>
            <a href="{{ route('ppdb.pindahan.pendaftar.index') }}" class="btn btn-outline-secondary dt-toolbar__button">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                Kembali
            </a>
            <a href="{{ route('ppdb.pindahan.pendaftar.form-verifikasi', $pendaftar) }}" class="btn btn-primary dt-toolbar__button">
                <i class="bi bi-folder2-open" aria-hidden="true"></i>
                Lihat Berkas & Verifikasi
            </a>
        </x-slot:actions>
    </x-table.page-header>

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>
    <x-alert.flash key="warning" type="warning"/>

    <x-table.card
        title="Informasi Pendaftar"
        subtitle="Ringkasan data yang dikirim saat pendaftaran siswa pindahan."
    >
        <div class="row g-3">
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Nomor Pendaftaran</div>
                <div class="fw-semibold">{{ $pendaftar->no_pendaftaran }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Jenis Registrasi</div>
                <div class="fw-semibold">{{ $pendaftar->jenis_registrasi_label }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Kelas Tujuan</div>
                <div class="fw-semibold">Kelas {{ $pendaftar->tingkat_tujuan }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Status Pendaftaran</div>
                <div class="fw-semibold">{{ ucfirst($pendaftar->status) }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">NIK</div>
                <div class="fw-semibold">{{ $pendaftar->nik ?: '-' }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">NISN dari Sekolah Asal</div>
                <div class="fw-semibold">{{ $pendaftar->nisn_sekolah_asal ?: '-' }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Sekolah Asal</div>
                <div class="fw-semibold">{{ $pendaftar->nama_sekolah_asal ?: '-' }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Email</div>
                <div class="fw-semibold">{{ $pendaftar->email ?: '-' }}</div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="small text-muted">Status Daftar Ulang</div>
                <div class="fw-semibold">{{ $pendaftar->status_daftar_ulang === 'sudah' ? 'Sudah' : 'Belum' }}</div>
            </div>
        </div>
    </x-table.card>
</x-table.page>
@endsection
