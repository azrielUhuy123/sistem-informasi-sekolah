@extends('layouts.app')

@section('title', 'Pengaturan Siswa Pindahan')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => 'Siswa Pindahan'],
            ['label' => 'Pengaturan'],
        ]"
    />

    <x-table.page-header
        title="Pengaturan Siswa Pindahan"
        description="Atur periode, semester, kuota, dan status penerimaan siswa pindahan."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <x-table.card
        title="Jadwal dan Kuota Penerimaan"
        subtitle="Pengaturan ini menjadi dasar validasi penerimaan siswa pindahan."
    >
        <form method="POST" action="{{ route('ppdb.pindahan.pengaturan.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="pindahan-tahun-ajaran" class="form-label">Tahun Ajaran</label>
                    <select id="pindahan-tahun-ajaran" name="tahun_ajaran_id" class="form-select" required>
                        @foreach ($tahunAjaran as $ta)
                            <option value="{{ $ta->id }}" @selected(old('tahun_ajaran_id', $setting->tahun_ajaran_id) == $ta->id)>
                                {{ $ta->tahun }}
                            </option>
                        @endforeach
                    </select>
                    @error('tahun_ajaran_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="pindahan-semester" class="form-label">Semester</label>
                    <select id="pindahan-semester" name="semester" class="form-select" required>
                        <option value="ganjil" @selected(old('semester', $setting->semester ?? $semester) === 'ganjil')>Semester Ganjil</option>
                        <option value="genap" @selected(old('semester', $setting->semester ?? $semester) === 'genap')>Semester Genap</option>
                    </select>
                    @error('semester')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="pindahan-tanggal-mulai" class="form-label">Tanggal Mulai</label>
                    <input
                        id="pindahan-tanggal-mulai"
                        type="date"
                        name="tanggal_mulai"
                        class="form-control"
                        value="{{ old('tanggal_mulai', $setting->tanggal_mulai) }}"
                        required
                    >
                    @error('tanggal_mulai')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="pindahan-tanggal-selesai" class="form-label">Tanggal Selesai</label>
                    <input
                        id="pindahan-tanggal-selesai"
                        type="date"
                        name="tanggal_selesai"
                        class="form-control"
                        value="{{ old('tanggal_selesai', $setting->tanggal_selesai) }}"
                        required
                    >
                    @error('tanggal_selesai')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-2">
                    <label for="pindahan-kuota" class="form-label">Kuota</label>
                    <input
                        id="pindahan-kuota"
                        type="number"
                        name="kuota"
                        min="1"
                        class="form-control"
                        value="{{ old('kuota', $setting->kuota ?? 10) }}"
                        required
                    >
                    @error('kuota')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-2">
                    <label for="pindahan-status" class="form-label">Status</label>
                    <select id="pindahan-status" name="status" class="form-select" required>
                        <option value="dibuka" @selected(old('status', $setting->status) === 'dibuka')>Dibuka</option>
                        <option value="ditutup" @selected(old('status', $setting->status) === 'ditutup')>Ditutup</option>
                    </select>
                    @error('status')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary dt-toolbar__button">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </x-table.card>
</x-table.page>
@endsection
