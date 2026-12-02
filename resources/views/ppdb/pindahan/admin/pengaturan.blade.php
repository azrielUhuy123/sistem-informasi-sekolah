@extends('layouts.app')

@section('title', 'Pengaturan Siswa Pindahan')

@section('content')
<div class="container-fluid">
    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h4 class="fw-bold mb-3">Pengaturan Jadwal & Kuota Siswa Pindahan</h4>

            <form method="POST" action="{{ route('operator.pindahan.pengaturan.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Tahun Ajaran</label>
                        <select name="tahun_ajaran_id" class="form-select" required>
                            @foreach($tahunAjaran as $ta)
                                <option value="{{ $ta->id }}" {{ $setting->tahun_ajaran_id == $ta->id ? 'selected' : '' }}>
                                    {{ $ta->tahun }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="ganjil" {{ ($setting->semester ?? $semester) == 'ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                            <option value="genap" {{ ($setting->semester ?? $semester) == 'genap' ? 'selected' : '' }}>Semester Genap</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="{{ $setting->tanggal_mulai }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" class="form-control" value="{{ $setting->tanggal_selesai }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Kuota</label>
                        <input type="number" name="kuota" min="1" class="form-control" value="{{ $setting->kuota ?? 10 }}" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="dibuka" {{ $setting->status == 'dibuka' ? 'selected' : '' }}>Dibuka</option>
                            <option value="ditutup" {{ $setting->status == 'ditutup' ? 'selected' : '' }}>Ditutup</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">Simpan Pengaturan</button>
            </form>
        </div>
    </div>
</div>
@endsection
