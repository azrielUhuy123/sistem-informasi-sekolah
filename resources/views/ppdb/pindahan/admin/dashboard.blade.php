@extends('layouts.app')

@section('title', 'Dashboard Siswa Pindahan')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => 'Siswa Pindahan'],
            ['label' => 'Dashboard'],
        ]"
    />

    <x-table.page-header
        title="Dashboard Siswa Pindahan"
        description="Ringkasan proses pendaftaran siswa pindahan untuk tahun ajaran aktif."
    />

    <x-table.card
        title="Periode Pendaftaran"
        :subtitle="$setting?->semester
            ? 'Semester ' . ucfirst($setting->semester)
            : 'Periode dan semester belum diatur.'"
    >
        <div class="d-flex flex-wrap align-items-center gap-3">
            <span class="badge-status {{ ($statusPindahan ?? '') === 'dibuka' ? 'aktif' : 'nonaktif' }}">
                {{ strtoupper($statusPindahan ?? 'Belum Diatur') }}
            </span>
            @if ($setting?->tanggal_mulai && $setting?->tanggal_selesai)
                <span class="text-muted">
                    {{ \Illuminate\Support\Carbon::parse($setting->tanggal_mulai)->format('d/m/Y') }}
                    – {{ \Illuminate\Support\Carbon::parse($setting->tanggal_selesai)->format('d/m/Y') }}
                </span>
            @endif
            <span class="text-muted">Sisa kuota: {{ $sisaKuota }} dari {{ $kuota }}</span>
        </div>
    </x-table.card>

    <div class="row g-3 mt-1">
        <div class="col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="small text-muted">Total Pendaftar</div>
                    <div class="fs-3 fw-bold">{{ $total }}</div>
                </div>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="small text-muted">Menunggu Verifikasi</div>
                    <div class="fs-3 fw-bold text-warning">{{ $pending }}</div>
                </div>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="small text-muted">Diterima</div>
                    <div class="fs-3 fw-bold text-success">{{ $diterima }} / {{ $kuota }}</div>
                </div>
            </section>
        </div>
        <div class="col-sm-6 col-xl-3">
            <section class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="small text-muted">Ditolak</div>
                    <div class="fs-3 fw-bold text-danger">{{ $ditolak }}</div>
                </div>
            </section>
        </div>
    </div>
</x-table.page>
@endsection
