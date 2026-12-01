@extends('layouts.public')

@section('title','Registrasi Peserta Didik SDN Mekar Jaya')

@section('content')

<style>

.btn-hero {
    min-width: 170px;
}
.card.shadow-soft {
    border: none;
    border-radius: 24px;
}
.feature-icon {
    width: 64px;
    height: 64px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 18px;
    background: rgba(23,65,110,.12);
    color: #17416e;
    font-size: 1.6rem;
    margin-bottom: 1rem;
}
@media (max-width: 576px) {
    .hero-gradient {
        padding-top: 3rem;
        padding-bottom: 3rem;
    }
    .btn-hero {
        width: 100%;
    }
}
</style>

<div class="hero-gradient text-white py-5">
    <div class="container text-center">
        <div class="mx-auto mt-5 mb-4" style="max-width: 720px;">
            <h1 class="display-4 fw-bold mb-3">
                Registrasi Peserta Didik SDN Mekar Jaya
            </h1>
            <p class="lead mb-4">
                Tahun Ajaran
                <strong>{{ $tahunAjaran?->tahun ?? 'Belum ditetapkan' }}</strong>
                @if($tahunAjaran?->semester)
                    (Semester {{ ucfirst($tahunAjaran->semester) }})
                @endif

                <br>Pilih Jenis Pendaftaran yang sesuai dengan kebutuhan anda.
            </p>
        </div>

        <div class="d-grid gap-3 d-sm-flex justify-content-center">
            @if($setting?->status == 'dibuka')
                <a href="{{ route('ppdb.alur') }}" class="btn btn-light btn-lg btn-hero">
                    Daftar PPDB
                </a>
            @elseif($setting)
                <button class="btn btn-secondary btn-lg btn-hero" disabled>
                    PPDB Ditutup
                </button>
            @else
                <button class="btn btn-secondary btn-lg btn-hero" disabled>
                    PPDB Belum Diatur
                </button>
            @endif

            @if($pindahanSetting?->status === 'dibuka')
                <a href="{{ route('ppdb.pindahan.alur') }}" class="btn btn-light btn-lg btn-hero">
                    Daftar Siswa Pindahan
                </a>
            @elseif($pindahanSetting)
                <button class="btn btn-secondary btn-lg btn-hero" disabled>
                    Pendaftaran Pindahan Ditutup
                </button>
            @else
                <button class="btn btn-secondary btn-lg btn-hero" disabled>
                    Pindahan Belum Diatur
                </button>
            @endif

            <a href="{{ route('gateway') }}" class="btn btn-outline-light btn-lg btn-hero">
                Kembali
            </a>

        </div>
    </div>
    
</div>


<div class="container py-5">
    <div class="row g-4 mb-5">
        <div class="col-lg-6">
            <section class="card shadow-soft h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <h2 class="h4 fw-bold mb-0">Penerimaan Murid Baru (PPDB)</h2>
                        @if($setting)
                            <span class="badge rounded-pill {{ $setting->status === 'dibuka' ? 'bg-success' : 'bg-secondary' }}">
                                {{ $setting->status === 'dibuka' ? 'Dibuka' : 'Ditutup' }}
                            </span>
                        @else
                            <span class="badge rounded-pill bg-secondary">Belum diatur</span>
                        @endif
                    </div>

                    <p class="text-muted">Informasi pendaftaran murid baru untuk Tahun Ajaran {{ $tahunAjaran?->tahun ?? 'yang akan ditetapkan' }}.</p>

                    <dl class="row mb-0">
                        <dt class="col-sm-5">Kuota</dt>
                        <dd class="col-sm-7">{{ $setting ? number_format((int) $setting->kuota) . ' murid' : 'Belum diatur' }}</dd>

                        <dt class="col-sm-5">Tanggal mulai</dt>
                        <dd class="col-sm-7">
                            {{ $setting?->tanggal_mulai ? \Illuminate\Support\Carbon::parse($setting->tanggal_mulai)->format('d/m/Y') : 'Belum ditentukan' }}
                        </dd>

                        <dt class="col-sm-5">Tanggal selesai</dt>
                        <dd class="col-sm-7">
                            {{ $setting?->tanggal_selesai ? \Illuminate\Support\Carbon::parse($setting->tanggal_selesai)->format('d/m/Y') : 'Belum ditentukan' }}
                        </dd>
                    </dl>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card shadow-soft h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <h2 class="h4 fw-bold mb-0">Penerimaan Murid Pindahan</h2>
                        @if($pindahanSetting)
                            <span class="badge rounded-pill {{ $pindahanSetting->status === 'dibuka' ? 'bg-success' : 'bg-secondary' }}">
                                {{ $pindahanSetting->status === 'dibuka' ? 'Dibuka' : 'Ditutup' }}
                            </span>
                        @else
                            <span class="badge rounded-pill bg-secondary">Belum diatur</span>
                        @endif
                    </div>

                    <p class="text-muted">
                        Tahun Ajaran {{ $tahunAjaran?->tahun ?? 'yang akan ditetapkan' }}
                        @if($pindahanSetting?->semester)
                            — Semester {{ ucfirst($pindahanSetting->semester) }}
                        @endif
                    </p>

                    <dl class="row mb-0">
                        <dt class="col-sm-5">Kuota</dt>
                        <dd class="col-sm-7">{{ $pindahanSetting ? number_format((int) $pindahanSetting->kuota) . ' murid' : 'Belum diatur' }}</dd>

                        <dt class="col-sm-5">Tanggal mulai</dt>
                        <dd class="col-sm-7">
                            {{ $pindahanSetting?->tanggal_mulai ? \Illuminate\Support\Carbon::parse($pindahanSetting->tanggal_mulai)->format('d/m/Y') : 'Belum ditentukan' }}
                        </dd>

                        <dt class="col-sm-5">Tanggal selesai</dt>
                        <dd class="col-sm-7">
                            {{ $pindahanSetting?->tanggal_selesai ? \Illuminate\Support\Carbon::parse($pindahanSetting->tanggal_selesai)->format('d/m/Y') : 'Belum ditentukan' }}
                        </dd>
                    </dl>

                    @if($pindahanSetting?->semester === 'genap')
                        <p class="alert alert-info mt-3 mb-0">
                            Penerimaan pindahan ke kelas VI tidak tersedia pada Semester Genap.
                        </p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="text-center mb-4">
        <h2 class="fw-bold">Alur Pendaftaran</h2>
        <p class="text-muted mb-0">Pilih jalur pendaftaran yang sesuai, karena persyaratannya berbeda.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <section class="card shadow-soft h-100">
                <div class="card-body p-4">
                    <h3 class="h5 fw-bold mb-3">Murid Baru (PPDB)</h3>
                    <ol class="mb-0">
                        <li class="mb-2">Isi formulir PPDB dan unggah dokumen yang diminta.</li>
                        <li class="mb-2">Simpan bukti dan nomor pendaftaran.</li>
                        <li class="mb-2">Pantau hasil melalui email atau menu <strong>Cek Status &gt; PPDB</strong>.</li>
                        <li>Jika diterima, lakukan daftar ulang melalui menu <strong>Daftar Ulang &gt; PPDB</strong>.</li>
                    </ol>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card shadow-soft h-100">
                <div class="card-body p-4">
                    <h3 class="h5 fw-bold mb-3">Murid Pindahan</h3>
                    <ol class="mb-3">
                        <li class="mb-2">Siapkan surat pindah, surat keluar Dapodik, printout NISN, rapor, akta kelahiran, dan kartu keluarga.</li>
                        <li class="mb-2">Isi formulir pindahan dan unggah seluruh dokumen persyaratan.</li>
                        <li class="mb-2">Simpan nomor pendaftaran dan pantau verifikasi melalui email atau menu <strong>Cek Status &gt; Pindahan</strong>.</li>
                        <li>Jika diterima, konfirmasi daftar ulang melalui tautan token yang dikirim ke email.</li>
                    </ol>
                    <p class="small text-muted mb-0">Penempatan kelas/rombel ditentukan sekolah setelah verifikasi dokumen dan daftar ulang.</p>
                </div>
            </section>
        </div>
    </div>
</div>

@endsection
