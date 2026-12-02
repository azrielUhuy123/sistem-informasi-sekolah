@extends('layouts.app')

@section('title', 'Data Diterima Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Data Siswa Pindahan Diterima</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama</th>
                            <th>Kelas Tujuan</th>
                            <th>Status Daftar Ulang</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $item)
                            <tr>
                                <td>{{ $item->no_pendaftaran }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>Kelas {{ $item->tingkat_tujuan }}</td>
                                <td>{{ ucfirst($item->status_daftar_ulang) }}</td>
                                <td><a href="{{ route('operator.pindahan.pendaftar.show', $item) }}" class="btn btn-sm btn-primary">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada data diterima.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $data->links() }}
        </div>
    </div>
</div>
@endsection
