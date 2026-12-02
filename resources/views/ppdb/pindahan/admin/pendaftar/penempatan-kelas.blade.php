@extends('layouts.app')

@section('title', 'Penempatan Kelas Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Penempatan Kelas Siswa Pindahan</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No. Pendaftaran</th>
                            <th>Nama</th>
                            <th>Kelas Tujuan</th>
                            <th>Penempatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data as $item)
                            <tr>
                                <td>{{ $item->no_pendaftaran }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>Kelas {{ $item->tingkat_tujuan }}</td>
                                <td>
                                    <form method="POST" action="{{ route('operator.pindahan.penempatan-kelas.simpan', $item) }}" class="d-flex gap-2">
                                        @csrf
                                        <select name="kelas_id" class="form-select form-select-sm" required>
                                            <option value="">Pilih Kelas</option>
                                            @foreach($kelas as $k)
                                                <option value="{{ $k->id }}">{{ $k->nama_kelas_label }} ({{ $k->jumlah_siswa }} Siswa)</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">Tempatkan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Semua siswa pindahan sudah ditempatkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $data->links() }}
        </div>
    </div>
</div>
@endsection
