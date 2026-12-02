@extends('layouts.app')

@section('title', 'Daftar Ulang Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Daftar Ulang Siswa Pindahan</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama</th>
                            <th>Status Daftar Ulang</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $item)
                            <tr>
                                <td>{{ $item->no_pendaftaran }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>{{ ucfirst($item->status_daftar_ulang) }}</td>
                                <td>
                                    @if($item->status_daftar_ulang === 'sudah' && !$item->siswa_id)
                                        <form method="POST" action="{{ route('operator.pindahan.daftar-ulang.konfirmasi', $item) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">Konfirmasi & Buat Akun</button>
                                        </form>
                                    @elseif($item->siswa_id)
                                        <span class="badge bg-success">Akun Sudah Dibuat</span>
                                    @else
                                        <span class="text-muted small">Menunggu konfirmasi orang tua</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Belum ada data daftar ulang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $data->links() }}
        </div>
    </div>
</div>
@endsection
