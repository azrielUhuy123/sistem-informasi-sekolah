@extends('layouts.app')

@section('title', 'Generate NIS Siswa Baru')

@section('content')

<div class="container-fluid">
    {{-- HEADER --}}
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="card-body p-4 p-lg-5 text-white" style="background: linear-gradient(135deg, #0f4c81 0%, #2563eb 100%);">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <h3 class="fw-bold mb-2">Generate NIS Siswa Baru</h3>
                    <p class="mb-0 opacity-75">
                        Generate NIS secara batch berdasarkan urutan rombel (A &rarr; B &rarr; C &rarr; D) lalu abjad nama siswa.
                    </p>
                </div>
                <div class="badge bg-white text-primary px-3 py-2 fs-6">
                    <i class="bi bi-key me-2"></i> Operator Sekolah
                </div>
            </div>
        </div>
    </div>

    {{-- ALERT --}}
    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />
    <x-alert.flash key="warning" type="warning" />

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FILTER TAHUN AJARAN --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <form method="GET" action="{{ route('tu.ppdb.generate-nis.index') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="tahun_ajaran_id" class="form-label fw-semibold">Tahun Ajaran</label>
                    <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach($semua as $item)
                            <option value="{{ $item->id }}" @selected($tahun && (int) $tahun->id === (int) $item->id)>
                                {{ $item->tahun }} ({{ ucfirst($item->status) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-search me-1"></i> Lihat Preview
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($tahun)
        {{-- PERINGATAN SISWA BELUM DITEMPATKAN --}}
        @if($belumDitempatkan > 0)
            <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-start gap-3 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-4 mt-1"></i>
                <div>
                    <h6 class="fw-bold mb-1">Peringatan Penempatan Kelas</h6>
                    <p class="mb-0">
                        <strong>{{ $belumDitempatkan }} siswa</strong> sudah dikonfirmasi daftar ulang namun belum ditempatkan ke kelas.
                        Siswa tersebut tidak akan mendapatkan NIS pada proses ini sampai ditempatkan ke rombel terlebih dahulu.
                    </p>
                </div>
            </div>
        @endif

        {{-- PREVIEW TABLE & GENERATE FORM --}}
        <x-table.card
            title="Preview NIS yang Akan Di-generate"
            subtitle="Tahun Ajaran {{ $tahun->tahun }} &mdash; Urutan berdasarkan rombel lalu abjad nama."
        >
            <x-slot:badge>
                <span class="badge bg-primary rounded-pill px-3 py-2">
                    {{ count($preview) }} <span class="text-badge">Siswa Siap Generate</span>
                </span>
            </x-slot:badge>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="80">#</th>
                            <th width="140">Rombel</th>
                            <th>Nama Siswa</th>
                            <th width="180">NIS Preview</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($preview as $index => $row)
                            <tr>
                                <td class="text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-2">
                                        {{ $row['rombel'] }}
                                    </span>
                                </td>
                                <td class="fw-semibold">{{ $row['nama'] }}</td>
                                <td>
                                    <span class="fw-bold font-monospace text-success">
                                        {{ $row['nis_preview'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    Tidak ada siswa yang menunggu generate NIS untuk tahun ajaran {{ $tahun->tahun }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(count($preview) > 0)
                <form method="POST" action="{{ route('tu.ppdb.generate-nis.store') }}" class="mt-4 pt-3 border-top">
                    @csrf
                    <input type="hidden" name="tahun_ajaran_id" value="{{ $tahun->id }}">

                    <div class="form-check mb-3">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="konfirmasi"
                            id="konfirmasi"
                            value="1"
                            required
                        >
                        <label class="form-check-label fw-semibold" for="konfirmasi">
                            Saya konfirmasi data penempatan kelas dan urutan NIS di atas sudah benar (NIS bersifat permanen setelah di-generate).
                        </label>
                    </div>

                    <button type="submit" class="btn btn-success px-4">
                        <i class="bi bi-key-fill me-2"></i> Generate NIS Sekarang ({{ count($preview) }} Siswa)
                    </button>
                </form>
            @endif
        </x-table.card>
    @endif
</div>

@endsection
