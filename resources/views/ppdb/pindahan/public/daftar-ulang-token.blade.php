@extends('layouts.ppdb-form')

@section('title', 'Konfirmasi Daftar Ulang Siswa Pindahan')

@section('content')
<div class="container py-5">
    <div class="card shadow border-0 rounded-4 mx-auto" style="max-width: 640px;">
        <div class="card-body p-4 p-lg-5">
            <h3 class="fw-bold mb-3">Konfirmasi Daftar Ulang</h3>
            <p>Konfirmasi daftar ulang untuk <strong>{{ $pendaftar->nama }}</strong> ({{ $pendaftar->no_pendaftaran }}).</p>

            <form method="POST" action="{{ route('ppdb.pindahan.daftar-ulang.token.simpan', ['token' => $token]) }}">
                @csrf
                <button type="submit" class="btn btn-success w-100">Konfirmasi Daftar Ulang</button>
            </form>
        </div>
    </div>
</div>
@endsection
