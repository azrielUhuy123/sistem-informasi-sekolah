@extends('layouts.ppdb-form')

@section('title', 'Cek Status Siswa Pindahan')

@section('content')
<div class="container py-5">
    <div class="card shadow border-0 rounded-4 mx-auto" style="max-width: 640px;">
        <div class="card-body p-4 p-lg-5">
            <h3 class="fw-bold mb-3">Cek Status Pendaftaran Siswa Pindahan</h3>

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if(isset($data))
                <div class="bg-light rounded-4 p-4 mb-4">
                    <div class="mb-2"><strong>No. Pendaftaran:</strong> {{ $data->no_pendaftaran }}</div>
                    <div class="mb-2"><strong>Nama:</strong> {{ $data->nama }}</div>
                    <div class="mb-2"><strong>Kelas Tujuan:</strong> Kelas {{ $data->tingkat_tujuan }}</div>
                    <div><strong>Status:</strong> <span class="badge bg-primary">{{ strtoupper($data->status) }}</span></div>
                </div>
            @else
                <form method="POST" action="{{ route('ppdb.pindahan.status.cek') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Nomor Pendaftaran</label>
                        <input type="text" name="keyword" class="form-control" value="{{ old('keyword') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" class="form-control" value="{{ old('tanggal_lahir') }}" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Cek Status</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
