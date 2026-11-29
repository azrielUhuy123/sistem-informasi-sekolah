@extends('layouts.ppdb-form')

@section('title', 'Bukti Pendaftaran Siswa Pindahan')

@section('content')
<div class="container py-5">
    <div class="card shadow border-0 rounded-4 mx-auto" style="max-width: 680px;">
        <div class="card-body p-4 p-lg-5 text-center">
            <div class="mb-3 text-success fs-1"><i class="bi bi-check-circle-fill"></i></div>
            <h3 class="fw-bold mb-2">Pendaftaran Siswa Pindahan Berhasil</h3>
            <p class="text-muted mb-4">Simpan nomor pendaftaran Anda untuk mengecek status verifikasi.</p>

            <div class="bg-light rounded-4 p-4 mb-4 text-start">
                <div class="mb-2"><strong>No. Pendaftaran:</strong> {{ $data->no_pendaftaran }}</div>
                <div class="mb-2"><strong>Nama:</strong> {{ $data->nama }}</div>
                <div class="mb-2"><strong>Registrasi:</strong> {{ $data->jenis_registrasi_label }}</div>
                <div class="mb-2"><strong>Kelas Tujuan:</strong> Kelas {{ $data->tingkat_tujuan }}</div>
                <div><strong>Status:</strong> {{ ucfirst($data->status) }}</div>
            </div>

            <a href="{{ route('ppdb.pindahan.informasi') }}" class="btn btn-primary">Kembali ke Halaman Utama</a>
        </div>
    </div>
</div>
@endsection
