<div id="step1" class="wizard-step">
    <h4 class="mb-4">Registrasi & Data Pribadi Anak</h4>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <label for="jenis_registrasi" class="form-label">Registrasi Peserta Didik <span class="text-danger">*</span></label>
            <select id="jenis_registrasi" name="jenis_registrasi" class="form-select" required>
                <option value="01" {{ old('jenis_registrasi') == '01' ? 'selected' : '' }}>01) Siswa Baru</option>
                <option value="02" {{ old('jenis_registrasi', '02') == '02' ? 'selected' : '' }}>02) Pindahan</option>
                <option value="03" {{ old('jenis_registrasi') == '03' ? 'selected' : '' }}>03) Kembali Bersekolah</option>
            </select>
        </div>

        <div class="col-md-6">
            <label for="tingkat_tujuan" class="form-label">Tingkat / Kelas Tujuan <span class="text-danger">*</span></label>
            <select id="tingkat_tujuan" name="tingkat_tujuan" class="form-select" required>
                <option value="">Pilih Kelas Tujuan</option>
                @foreach(['I', 'II', 'III', 'IV', 'V', 'VI'] as $tingkat)
                    <option value="{{ $tingkat }}" {{ old('tingkat_tujuan') == $tingkat ? 'selected' : '' }}>Kelas {{ $tingkat }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="nama" class="form-label">Nama Lengkap Anak <span class="text-danger">*</span></label>
            <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama') }}" maxlength="100" required>
        </div>

        <div class="col-md-6">
            <label for="jenis_kelamin" class="form-label">Jenis Kelamin Anak <span class="text-danger">*</span></label>
            <select id="jenis_kelamin" name="jenis_kelamin" class="form-select" required>
                <option value="">Pilih Jenis Kelamin</option>
                <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
            </select>
        </div>

        <div class="col-md-6">
            <label for="nik" class="form-label">NIK Anak (16 Digit) <span class="text-danger">*</span></label>
            <input type="text" id="nik" name="nik" class="form-control" value="{{ old('nik') }}" maxlength="16" inputmode="numeric" required>
        </div>

        <div class="col-md-6">
            <label for="nomor_kk" class="form-label">Nomor KK (16 Digit) <span class="text-danger">*</span></label>
            <input type="text" id="nomor_kk" name="nomor_kk" class="form-control" value="{{ old('nomor_kk') }}" maxlength="16" inputmode="numeric" required>
        </div>

        <div class="col-md-6">
            <label for="tempat_lahir" class="form-label">Tempat Lahir <span class="text-danger">*</span></label>
            <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control" value="{{ old('tempat_lahir') }}" required>
        </div>

        <div class="col-md-6">
            <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
            <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" value="{{ old('tanggal_lahir') }}" max="{{ date('Y-m-d') }}" required>
        </div>

        <div class="col-md-6">
            <label for="nomor_akta" class="form-label">Nomor Akta Kelahiran</label>
            <input type="text" id="nomor_akta" name="nomor_akta" class="form-control" value="{{ old('nomor_akta') }}" maxlength="30">
        </div>

        <div class="col-md-6">
            <label for="agama" class="form-label">Agama <span class="text-danger">*</span></label>
            <select id="agama" name="agama" class="form-select" required>
                <option value="">Pilih Agama</option>
                @foreach(['Islam', 'Kristen Protestan', 'Kristen Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $agama)
                    <option value="{{ $agama }}" {{ old('agama') == $agama ? 'selected' : '' }}>{{ $agama }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label for="kewarganegaraan" class="form-label">Kewarganegaraan <span class="text-danger">*</span></label>
            <select id="kewarganegaraan" name="kewarganegaraan" class="form-select" required>
                <option value="Indonesia" {{ old('kewarganegaraan', 'Indonesia') == 'Indonesia' ? 'selected' : '' }}>Indonesia</option>
                <option value="WNA" {{ old('kewarganegaraan') == 'WNA' ? 'selected' : '' }}>Warga Negara Asing</option>
            </select>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <a href="{{ route('ppdb.pindahan.informasi') }}" class="btn btn-outline-secondary rounded-3 btn-sm">
            <i class="bi bi-chevron-left me-1"></i> Keluar
        </a>
        <button type="button" class="btn btn-primary btn-sm" onclick="showStep(2)">
            Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>
