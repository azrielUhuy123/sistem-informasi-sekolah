@extends('layouts.public')

@section('title', 'Siswa Pindahan SDN Mekar Jaya')

@section('content')
<div class="hero-gradient text-white py-5">
    <div class="container text-center">
        <div class="mx-auto mt-5 mb-4" style="max-width: 720px;">
            <h1 class="display-4 fw-bold mb-3">
                Pendaftaran Siswa Pindahan
            </h1>
            <p class="lead mb-4">
                Penerimaan Peserta Didik Pindahan SDN Mekar Jaya
                Tahun Ajaran
                <strong>{{ $setting?->tahunAjaran?->tahun ?? '-' }}</strong>
                @if($setting?->semester)
                    (Semester {{ ucfirst($setting->semester) }})
                @endif
            </p>
        </div>

        <div class="d-grid gap-3 d-sm-flex justify-content-center">
            @if($setting?->status == 'dibuka')
                <a href="{{ route('ppdb.pindahan.alur') }}" class="btn btn-light btn-lg btn-hero">
                    Mulai Mendaftar
                </a>
            @else
                <button class="btn btn-secondary btn-lg btn-hero" disabled>
                    Pendaftaran Ditutup
                </button>
            @endif

            <a href="{{ route('ppdb.pindahan.status') }}" class="btn btn-outline-light btn-lg btn-hero">
                Cek Status
            </a>

            <a href="{{ route('ppdb.informasi') }}" class="btn btn-outline-light btn-lg btn-hero">
                Kembali
            </a>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row row-cols-1 row-cols-md-3 g-4 mb-5">
        <div class="col">
            <div class="card shadow-soft h-100 border-0 rounded-4">
                <div class="card-body text-center">
                    <h6 class="text-muted mb-2">Daya Tampung / Kuota</h6>
                    <h2 class="fw-bold text-primary">{{ $setting?->kuota ?? 0 }}</h2>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card shadow-soft h-100 border-0 rounded-4">
                <div class="card-body text-center">
                    <h6 class="text-muted mb-2">Tanggal Mulai</h6>
                    <h5 class="fw-bold">{{ $setting?->tanggal_mulai ?? '-' }}</h5>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card shadow-soft h-100 border-0 rounded-4">
                <div class="card-body text-center">
                    <h6 class="text-muted mb-2">Tanggal Selesai</h6>
                    <h5 class="fw-bold">{{ $setting?->tanggal_selesai ?? '-' }}</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-4">
        <h4 class="fw-bold mb-3">Persyaratan Administrasi Siswa Pindahan</h4>
        <ol class="mb-0">
            <li>Surat pindah dari sekolah asal</li>
            <li>Print out surat keluar dari Dapodik</li>
            <li>Print out NISN</li>
            <li>Raport</li>
            <li>FC Akte kelahiran</li>
            <li>FC Kartu Keluarga</li>
        </ol>
    </div>
</div>
@endsection
