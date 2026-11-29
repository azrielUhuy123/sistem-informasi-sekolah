@extends('layouts.ppdb-form')

@section('title', 'Alur Pendaftaran Siswa Pindahan')

@section('content')
<div class="container py-4">
    <div class="card shadow border-0 rounded-4">
        <div class="card-body p-4 p-lg-5">
            <h3 class="fw-bold mb-3">Alur Pendaftaran Siswa Pindahan</h3>
            <p class="text-muted mb-4">Ikuti tahapan berikut untuk mendaftar sebagai peserta didik pindahan di SDN Mekar Jaya:</p>

            <ol class="list-group list-group-numbered mb-4">
                <li class="list-group-item">Menyiapkan seluruh dokumen persyaratan administrasi siswa pindahan (Surat Pindah, Print Out Surat Keluar Dapodik, Print Out NISN, Raport, FC Akta Kelahiran, FC Kartu Keluarga).</li>
                <li class="list-group-item">Mengisi formulir pendaftaran siswa pindahan secara lengkap dan mengunggah 6 dokumen persyaratan.</li>
                <li class="list-group-item">Menyimpan Nomor Pendaftaran dan memantau status verifikasi melalui tautan email atau halaman Cek Status.</li>
                <li class="list-group-item">Melakukan konfirmasi Daftar Ulang melalui tautan token email jika dinyatakan Diterima.</li>
            </ol>

            <div class="d-flex justify-content-between">
                <a href="{{ route('ppdb.pindahan.informasi') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
                <a href="{{ route('ppdb.pindahan.create') }}" class="btn btn-primary">
                    Lanjut ke Formulir <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
