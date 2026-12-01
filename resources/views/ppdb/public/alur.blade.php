@extends('layouts.ppdb-form')

@section('title', 'Cara Pendaftaran')

@section('content')
@include('ppdb.public.partials.flow-wizard-styles')

<div class="container py-5">    

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow">
                <div class="card-header">                
                    <div class="tittle-header">
                        <img src="{{ asset('assets/images/logo-kolaan.png') }}" class="tittle-logo">
                        <div class="tittle-school">
                            <span>Cara Pendaftaran</span><br>
                            Sekolah Dasar Negeri<br>Mekar Jaya
                        </div>
                    </div>
                </div>      
                <div class="card-body">
                    <div class="flow-wizard" data-ppdb-wizard aria-label="Wizard alur PPDB">
                        <section class="flow-wizard-step" data-ppdb-wizard-step="1" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 2"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">   
                                                                                                                                 
                                    <div class="flow-wizard-preparation">
                                        <h2 class="h4 pt-4" data-ppdb-step-title>
                                            Data yang Perlu Disiapkan
                                        </h2>
                                        <div class="preparation-list">
                                            <div class="preparation-item">
                                                <h5>Data Pribadi Anak</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Nama sesuai akta, jenis kelamin, NIK anak (16 digit),
                                                    nomor KK (16 digit), tempat dan tanggal lahir, agama,
                                                    serta kewarganegaraan.
                                                    <br>
                                                    <span>Opsional:</span>
                                                    Nomor akta kelahiran.
                                                </p>
                                            </div>
                                            <div class="preparation-item">
                                                <h5>Data Alamat</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Provinsi, kabupaten/kota, kecamatan, kelurahan/desa,
                                                    nama dusun, alamat jalan, RT, RW, dan kode pos.
                                                </p>
                                            </div>
                                            <div class="preparation-item">
                                                <h5>Data Asal Sekolah</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Jenis pendidikan asal. Jika pernah bersekolah,
                                                    siapkan nama sekolah asal dan NISN (10 digit).
                                                    Jika belum pernah sekolah, nama sekolah dan NISN
                                                    tidak perlu diisi.
                                                </p>
                                            </div>
                                            <div class="preparation-item">
                                                <h5>Data Ayah dan Ibu</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Nama, tahun lahir, tempat dan tanggal lahir,
                                                    agama, serta pendidikan ayah dan ibu.
                                                    <br>
                                                    <span>Opsional:</span>
                                                    NIK, pekerjaan, dan penghasilan ayah dan ibu.
                                                </p>
                                            </div>
                                            <div class="preparation-item">
                                                <h5>Data Kontak</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Nomor HP/WhatsApp, alamat email, dan konfirmasi email.
                                                </p>
                                            </div>
                                            <div class="preparation-item">
                                                <h5>Data Periodik</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Tinggi dan berat badan, jarak rumah ke sekolah
                                                    (kategori dan kilometer), jumlah saudara kandung,
                                                    serta anak ke berapa.
                                                    <br>
                                                    <span>Opsional:</span>
                                                    Lingkar kepala.
                                                </p>
                                            </div>
                                            <div class="preparation-item">
                                                <h5>Dokumen Pendaftaran</h5>
                                                <p>
                                                    <span class="text-danger">Wajib:</span>
                                                    Kartu Keluarga (PDF/JPG/JPEG), KTP orang tua
                                                    (PDF/JPG/JPEG), dan pas foto (JPG/JPEG/PNG).
                                                    <br>
                                                    <span>Opsional:</span>
                                                    Ijazah, akta kelahiran, dan KIP (PDF/JPG/JPEG).
                                                    Setiap file maksimal 2 MB.
                                                    <br>
                                                    Sebelum mengirim, setujui pernyataan bahwa data yang
                                                    diberikan benar dan siap mengikuti prosedur PPDB.
                                                </p>
                                            </div>
                                        </div> 
                                    </div>                                
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <a href="{{ route('ppdb.informasi') }}" class="btn btn-outline-secondary
                                    ">Kembali</a>                                    
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>
                        
                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>
                        <section class="flow-wizard-step" data-ppdb-wizard-step="2" data-status="active" aria-current="step">
                            <span class="flow-wizard-indicator bi bi-check-circle-fill" data-ppdb-step-indicator aria-label="Langkah 1"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" data-ppdb-image-placeholder>
                                        <img src="{{ asset('assets/images/alur/Screenshot (2836).png') }}">
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Isi Formulir Pendaftaran</h2>
                                        <p class="text-muted" data-ppdb-step-description>Lengkapi data calon peserta didik sesuai dengan dokumen resmi yang dimiliki.</p>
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
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 5"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" data-ppdb-image-placeholder>
                                        <img src="{{ asset('assets/images/alur/Screenshot (2829).png') }}">
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Perhatikan Tanda *</h2>
                                        <p class="text-muted" data-ppdb-step-description>Kolom bertanda * wajib diisi. Kolom tanpa tanda * bersifat opsional.</p>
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
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 2"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" data-ppdb-image-placeholder>
                                        <img src="{{ asset('assets/images/alur/Screenshot (2826).png') }}">
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Pastikan Kontak Aktif</h2>
                                        <p class="text-muted" data-ppdb-step-description>Pastikan nomor HP/WhatsApp Anda aktif dan alamat email dapat diakses. Informasi dan pemberitahuan terkait proses pendaftaran akan dikirim melalui email tersebut.</p>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>
                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>

                        <section class="flow-wizard-step" data-ppdb-wizard-step="5" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 3"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" data-ppdb-image-placeholder>
                                        <img src="{{ asset('assets/images/alur/Screenshot (2828).png') }}">
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Perhatikan Ukuran Berkas</h2>
                                        <p class="text-muted" data-ppdb-step-description>Setiap berkas yang diunggah harus berukuran di bawah 2 MB. Jika lebih besar, kompres berkas terlebih dahulu.</p>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>
                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>

                        <section class="flow-wizard-step" data-ppdb-wizard-step="6" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 4"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-video" data-ppdb-video-placeholder>
                                        <video src="{{ asset('assets/alur.mp4') }}" controls></video>
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Cara Mengurangi Ukuran Berkas</h2>
                                        <p class="text-muted" data-ppdb-step-description>Ikuti panduan pada video untuk mengurangi ukuran foto atau PDF agar memenuhi batas ukuran berkas.</p>
                                    </div>
                                </div>
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>
                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>                        

                        <section class="flow-wizard-step" data-ppdb-wizard-step="7" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 5"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" data-ppdb-image-placeholder>
                                        <img src="{{ asset('assets/images/alur/Screenshot (2819).png') }}">
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Simpan Bukti Pendaftaran</h2>
                                        <p class="text-muted" data-ppdb-step-description>Setelah pendaftaran berhasil, simpan atau cetak bukti pendaftaran dan catat nomor pendaftaran untuk mengecek status pendaftaran.</p>
                                    </div>
                                </div>
                                
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button type="button" class="btn btn-primary" data-ppdb-wizard-next>Selanjutnya</button>
                                </div>
                            </div>
                        </section>
                        <span class="flow-wizard-connector" data-ppdb-wizard-connector data-status="pending" aria-hidden="true"></span>

                        <section class="flow-wizard-step" data-ppdb-wizard-step="8" data-status="pending">
                            <span class="flow-wizard-indicator bi bi-circle" data-ppdb-step-indicator aria-label="Langkah 5"></span>
                            <div class="flow-wizard-step-content" data-ppdb-step-content hidden>
                                <div class="flow-wizard-panel">
                                    <div class="flow-wizard-image" data-ppdb-image-placeholder>
                                        <img src="{{ asset('assets/images/alur/Screenshot (2840).png') }}">
                                    </div>
                                    <div>
                                        <h2 class="h4" data-ppdb-step-title>Periksa Email anda</h2>
                                        <p class="text-muted" data-ppdb-step-description>Periksa email yang Anda gunakan saat mendaftar. Informasi atau pemberitahuan terkait proses pendaftaran akan dikirim melalui email tersebut.</p>
                                    </div>
                                </div>
                                
                                <div class="flow-wizard-navigation" data-ppdb-step-navigation>
                                    <button type="button" class="btn btn-outline-secondary" data-ppdb-wizard-previous>Kembali</button>
                                    <button
                                        type="button"
                                        class="btn btn-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#ppdbWarningModal"
                                    >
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
    id="ppdbWarningModal"
    data-flow-confirmation
    tabindex="-1"
    aria-labelledby="ppdbWarningModalLabel"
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
                    <h2 class="modal-title fs-4 fw-bold" id="ppdbWarningModalLabel">
                        Perhatian Sebelum Mendaftar
                    </h2>
                </div>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Tutup"
                ></button>
            </div>

            <div class="modal-body px-4 px-md-5 py-4">
                <p class="text-muted mb-4">
                    Sebelum melanjutkan ke formulir pendaftaran, pastikan Anda telah membaca dan memahami informasi serta alur PPDB SDN Mekar Jaya.
                </p>

                <h3 class="fs-6 fw-bold text-dark mb-3">Hal yang perlu diperhatikan</h3>
                <ul class="ppdb-warning-list text-muted mb-4">
                    <li>Pastikan seluruh data yang diisi sesuai dengan dokumen resmi.</li>
                    <li>Pastikan persyaratan pendaftaran telah dipersiapkan.</li>
                    <li>Periksa kembali seluruh data sebelum mengirimkan formulir.</li>
                    <li>Data yang diberikan harus benar dan dapat dipertanggungjawabkan.</li>
                    <li class="fw-semibold text-primary">
                        <i class="bi bi-envelope-check me-2" aria-hidden="true"></i>
                        Perhatikan alamat email yang digunakan. Pastikan email aktif, benar, dan dapat diakses karena feedback, informasi, atau pemberitahuan terkait proses pendaftaran akan disampaikan melalui email tersebut.
                    </li>
                </ul>

                <div class="ppdb-email-note rounded-3 p-3 mb-4">
                    <p class="mb-0 fw-semibold">
                        <i class="bi bi-envelope me-2" aria-hidden="true"></i>
                        Pastikan alamat email yang Anda masukkan aktif dan dapat diakses. Seluruh feedback atau pemberitahuan terkait pendaftaran akan disampaikan melalui email tersebut.
                    </p>
                </div>

                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="ppdbWarningAgreement" data-flow-confirmation-agreement>
                    <label class="form-check-label text-dark" for="ppdbWarningAgreement">
                        Saya telah membaca dan memahami informasi di atas serta siap melanjutkan ke formulir pendaftaran.
                    </label>
                </div>
            </div>

            <div class="modal-footer px-4 px-md-5 pb-4 pt-0">
                <button type="button" class="btn btn-light px-4 mt-3" data-bs-dismiss="modal">Batal</button>
                <button
                    type="button"
                    class="btn btn-primary px-4 mt-3"
                    id="ppdbContinueButton"
                    data-flow-confirmation-continue
                    data-form-url="{{ route('ppdb.create') }}"
                    disabled
                >
                    Lanjut ke Formulir Pendaftaran 
                </button>
            </div>
        </div>
    </div>
    
</div>
@endsection

@push('scripts')
@include('ppdb.public.partials.flow-wizard-scripts')
@endpush