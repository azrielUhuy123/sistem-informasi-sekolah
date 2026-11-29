@extends('layouts.ppdb-form')

@section('title', 'Daftar Ulang Siswa Pindahan')

@section('content')
<div class="container py-5">
    <div class="card shadow border-0 rounded-4 mx-auto" style="max-width: 640px;">
        <div class="card-body p-4 p-lg-5">
            <h3 class="fw-bold mb-3">Daftar Ulang Siswa Pindahan</h3>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('ppdb.pindahan.daftar-ulang.simpan') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Nomor Pendaftaran</label>
                    <input type="text" name="no_pendaftaran" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email Terdaftar</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Kirim Tautan Daftar Ulang</button>
            </form>
        </div>
    </div>
</div>
@endsection
