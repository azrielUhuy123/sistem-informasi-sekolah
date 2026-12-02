@extends('layouts.app')

@section('title', 'Verifikasi Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Verifikasi Pendaftar Siswa Pindahan</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama</th>
                            <th>Kelas Tujuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $item)
                            <tr>
                                <td>{{ $item->no_pendaftaran }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>Kelas {{ $item->tingkat_tujuan }}</td>
                                <td>
                                    <a href="{{ route('operator.pindahan.pendaftar.form-verifikasi', $item) }}" class="btn btn-sm btn-primary">Periksa Berkas</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Tidak ada pendaftar menunggu verifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $data->links() }}
        </div>
    </div>
</div>
@endsection
