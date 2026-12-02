@extends('layouts.app')

@section('title', 'Berkas & Verifikasi Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Berkas Persyaratan: {{ $pendaftar->nama }}</h4>

            @php
                $docs = [
                    'surat_pindah' => '1. Surat Pindah dari Sekolah',
                    'surat_keluar_dapodik' => '2. Print Out Surat Keluar dari Dapodik',
                    'raport' => '4. Raport',
                    'akta_lahir' => '5. FC Akte Kelahiran',
                    'kartu_keluarga' => '6. FC Kartu Keluarga',
                ];
            @endphp

            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                <span class="fw-semibold">3. NISN (10 Digit)</span>
                <span>{{ $pendaftar->nisn_sekolah_asal ?: 'Belum ada' }}</span>
            </div>

            @foreach($docs as $field => $label)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <span class="fw-semibold">{{ $label }}</span>
                    @if($pendaftar->{$field})
                        <a href="{{ route('operator.pindahan.pendaftar.document', ['pendaftar' => $pendaftar, 'field' => $field]) }}" target="_blank" class="btn btn-primary btn-sm">
                            Lihat Berkas
                        </a>
                    @else
                        <span class="badge bg-secondary">Belum ada</span>
                    @endif
                </div>
            @endforeach

            @if($pendaftar->printout_nisn)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <span class="fw-semibold">Lampiran Print Out NISN lama</span>
                    <a href="{{ route('operator.pindahan.pendaftar.document', ['pendaftar' => $pendaftar, 'field' => 'printout_nisn']) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                        Lihat Berkas
                    </a>
                </div>
            @endif

            @if(in_array($pendaftar->status, ['pending', 'verifikasi']))
                <div class="d-flex gap-2 mt-4">
                    <form method="POST" action="{{ route('operator.pindahan.pendaftar.terima', $pendaftar) }}">
                        @csrf
                        <button type="submit" class="btn btn-success">Terima</button>
                    </form>
                    <form method="POST" action="{{ route('operator.pindahan.pendaftar.tolak', $pendaftar) }}">
                        @csrf
                        <button type="submit" class="btn btn-danger">Tolak</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
