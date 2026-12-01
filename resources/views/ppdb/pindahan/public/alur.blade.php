@extends('layouts.ppdb-form')

@section('title', 'Alur Pendaftaran Siswa Pindahan')

@section('content')
@include('ppdb.public.partials.flow-wizard-styles')

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow">
                <div class="card-header">
                    <div class="tittle-header">
                        <img src="{{ asset('assets/images/logo-kolaan.png') }}" class="tittle-logo" alt="Logo SDN Mekar Jaya">
                        <div class="tittle-school">
                            <span>Cara Pendaftaran</span><br>
                            Sekolah Dasar Negeri<br>Mekar Jaya
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="flow-wizard" data-ppdb-wizard aria-label="Wizard alur siswa pindahan">
                        <section class="flow-wizard-step" data-ppdb-wizard-step="1" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 1"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-preparation">
                                        <h2 class="h4 pt-4" data-ppdb-step-title>Siapkan Dokumen Persyaratan</h2>
                                        <p class="text-muted">Siapkan dokumen administrasi berikut sebelum mengisi formulir siswa pindahan.</p>
                                        <div class="preparation-list">
                                            <div class="preparation-item"><h5>Surat Pindah</h5></div>
                                            <div class="preparation-item"><h5>Print Out Surat Keluar Dapodik</h5></div>
                                            <div class="preparation-item"><h5>Print Out NISN</h5></div>
                                            <div class="preparation-item"><h5>Rapor</h5></div>
                                            <div class="preparation-item"><h5>Fotokopi Akta Kelahiran</h5></div>
                                            <div class="preparation-item"><h5>Fotokopi Kartu Keluarga</h5></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <a href="{{ route('ppdb.pindahan.informasi') }}" class="btn btn-outline-secondary">Kembali</a>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>

                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>
                        <section class="flow-wizard-step" data-ppdb-wizard-step="2" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 2"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" aria-hidden="true">
                                        <i class="bi bi-file-earmark-arrow-up fs-1 text-primary"></i>
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Isi Formulir dan Unggah Dokumen</h2>
                                        <p class="text-muted" data-ppdb-step-description>Lengkapi formulir pendaftaran siswa pindahan dengan data yang benar, lalu unggah keenam dokumen persyaratan dengan jelas dan dapat dibaca.</p>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>

                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>
                        <section class="flow-wizard-step" data-ppdb-wizard-step="3" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 3"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" aria-hidden="true">
                                        <i class="bi bi-clipboard-check fs-1 text-primary"></i>
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Simpan Nomor Pendaftaran</h2>
                                        <p class="text-muted" data-ppdb-step-description>Simpan nomor pendaftaran setelah formulir berhasil dikirim. Gunakan nomor tersebut untuk memantau status verifikasi melalui tautan email atau halaman Cek Status.</p>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>

                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>
                        <section class="flow-wizard-step" data-ppdb-wizard-step="4" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 4"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" aria-hidden="true">
                                        <i class="bi bi-envelope-check fs-1 text-primary"></i>
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Konfirmasi Daftar Ulang</h2>
                                        <p class="text-muted" data-ppdb-step-description>Jika dinyatakan diterima, buka tautan token yang dikirim ke email untuk mengonfirmasi daftar ulang. Pastikan email yang digunakan aktif dan dapat diakses.</p>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pindahanWarningModal">
                                        Mulai Pendaftaran
                                    </button>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div
    class="modal fade ppdb-warning-modal"
    id="pindahanWarningModal"
    data-flow-confirmation
    tabindex="-1"
    aria-labelledby="pindahanWarningModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0">
            <div class="modal-header px-4 px-md-5 pt-4 pb-3">
                <div>
                    <div class="text-primary mb-2">
                        <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                        Informasi Penting
                    </div>
                    <h2 class="modal-title fs-4 fw-bold" id="pindahanWarningModalLabel">
                        Perhatian Sebelum Mendaftar
                    </h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body px-4 px-md-5 py-4">
                <p class="text-muted mb-4">
                    Sebelum melanjutkan ke formulir, pastikan Anda memahami alur pendaftaran siswa pindahan SDN Mekar Jaya.
                </p>

                <h3 class="fs-6 fw-bold text-dark mb-3">Hal yang perlu diperhatikan</h3>
                <ul class="ppdb-warning-list text-muted mb-4">
                    <li>Siapkan keenam dokumen persyaratan dan pastikan hasil unggah dapat dibaca.</li>
                    <li>Isi data sesuai dokumen resmi dan periksa kembali sebelum mengirimkan formulir.</li>
                    <li>Simpan nomor pendaftaran untuk memantau status verifikasi.</li>
                    <li>Jika diterima, konfirmasi daftar ulang melalui tautan token yang dikirim ke email.</li>
                    <li class="fw-semibold text-primary">
                        <i class="bi bi-envelope-check me-2" aria-hidden="true"></i>
                        Pastikan alamat email aktif dan dapat diakses untuk menerima tautan status serta token daftar ulang.
                    </li>
                </ul>

                <div class="ppdb-email-note rounded-3 p-3 mb-4">
                    <p class="mb-0 fw-semibold">
                        <i class="bi bi-envelope me-2" aria-hidden="true"></i>
                        Pantau email yang digunakan saat mendaftar untuk informasi verifikasi dan konfirmasi daftar ulang.
                    </p>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="pindahanWarningAgreement" data-flow-confirmation-agreement>
                    <label class="form-check-label text-dark" for="pindahanWarningAgreement">
                        Saya telah membaca dan memahami informasi di atas serta siap melanjutkan ke formulir siswa pindahan.
                    </label>
                </div>
            </div>

            <div class="modal-footer px-4 px-md-5 pb-4 pt-0">
                <button type="button" class="btn btn-light px-4 mt-3" data-bs-dismiss="modal">Batal</button>
                <button
                    type="button"
                    class="btn btn-primary px-4 mt-3"
                    id="pindahanContinueButton"
                    data-flow-confirmation-continue
                    data-form-url="{{ route('ppdb.pindahan.create') }}"
                    disabled
                >
                    Lanjut ke Formulir Pindahan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('ppdb.public.partials.flow-wizard-scripts')
@endpush
