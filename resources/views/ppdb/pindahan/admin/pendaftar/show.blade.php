@extends('layouts.app')

@section('title', 'Detail Pendaftar Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0">{{ $pendaftar->nama }} ({{ $pendaftar->no_pendaftaran }})</h4>
                <a href="{{ route('operator.pindahan.pendaftar.form-verifikasi', $pendaftar) }}" class="btn btn-primary btn-sm">
                    Lihat Berkas & Verifikasi
                </a>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><strong>Registrasi:</strong> {{ $pendaftar->jenis_registrasi_label }}</div>
                <div class="col-md-4"><strong>Kelas Tujuan:</strong> Kelas {{ $pendaftar->tingkat_tujuan }}</div>
                <div class="col-md-4"><strong>Status:</strong> {{ ucfirst($pendaftar->status) }}</div>
                <div class="col-md-4"><strong>NIK:</strong> {{ $pendaftar->nik }}</div>
                <div class="col-md-4"><strong>Sekolah Asal:</strong> {{ $pendaftar->nama_sekolah_asal }}</div>
                <div class="col-md-4"><strong>NISN:</strong> {{ $pendaftar->nisn_sekolah_asal }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
