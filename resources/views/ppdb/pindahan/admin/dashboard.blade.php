@extends('layouts.app')

@section('title', 'Dashboard Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-body p-4 text-white" style="background: linear-gradient(135deg, #0f4c81 0%, #2563eb 100%);">
            <h3 class="fw-bold mb-1">Dashboard Siswa Pindahan</h3>
            <p class="mb-0 opacity-75">
                Status Pendaftaran: <strong>{{ strtoupper($statusPindahan ?? 'Belum Diatur') }}</strong>
                @if($setting?->semester)
                    (Semester {{ ucfirst($setting->semester) }})
                @endif
            </p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Total Pendaftar</div>
                <div class="fs-3 fw-bold">{{ $total }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Menunggu Verifikasi</div>
                <div class="fs-3 fw-bold text-warning">{{ $pending }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Diterima</div>
                <div class="fs-3 fw-bold text-success">{{ $diterima }} / {{ $kuota }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3">
                <div class="text-muted small">Ditolak</div>
                <div class="fs-3 fw-bold text-danger">{{ $ditolak }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
