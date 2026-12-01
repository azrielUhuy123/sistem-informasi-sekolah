<div id="step7" class="wizard-step d-none">
    <h4 class="mb-4">Registrasi & Persyaratan Administrasi Siswa Pindahan</h4>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="tingkat_tujuan" class="form-label">Tingkat / Kelas Tujuan <span class="text-danger">*</span></label>
            <select id="tingkat_tujuan" name="tingkat_tujuan" class="form-select" required>
                <option value="">Pilih Kelas Tujuan</option>
                @foreach(['I', 'II', 'III', 'IV', 'V', 'VI'] as $tingkat)
                    <option value="{{ $tingkat }}" {{ old('tingkat_tujuan') == $tingkat ? 'selected' : '' }}>Kelas {{ $tingkat }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="jenis_pendidikan_asal" class="form-label">Jenis Pendidikan Asal <span class="text-danger">*</span></label>
            <select id="jenis_pendidikan_asal" name="jenis_pendidikan_asal" class="form-select" required>
                <option value="">Pilih Jenis Pendidikan Asal</option>
                @foreach(['SD', 'MI', 'Paket A', 'Lainnya'] as $jenis)
                    <option value="{{ $jenis }}" {{ old('jenis_pendidikan_asal') == $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                @endforeach
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="nama_sekolah_asal" class="form-label">Nama Sekolah Asal <span class="text-danger">*</span></label>
            <input id="nama_sekolah_asal" name="nama_sekolah_asal" type="text" class="form-control" value="{{ old('nama_sekolah_asal') }}" maxlength="150" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="nisn_sekolah_asal" class="form-label">3. NISN (10 Digit) <span class="text-danger">*</span></label>
            <input
                id="nisn_sekolah_asal"
                name="nisn_sekolah_asal"
                type="text"
                class="form-control{{ $errors->has('nisn_sekolah_asal') ? ' is-invalid' : '' }}"
                value="{{ old('nisn_sekolah_asal') }}"
                inputmode="numeric"
                autocomplete="off"
                maxlength="10"
                pattern="[0-9]{10}"
                required
            >
            <small class="text-muted">Masukkan 10 digit angka; tidak perlu mengunggah print out NISN.</small>
            <div class="invalid-feedback">@error('nisn_sekolah_asal'){{ $message }}@enderror</div>
        </div>
    </div>

    <hr class="my-4">

    <h5 class="mb-3">Persyaratan Administrasi</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <label for="surat_pindah" class="form-label">1. Surat Pindah dari Sekolah <span class="text-danger">*</span></label>
            <input id="surat_pindah" name="surat_pindah" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="surat_keluar_dapodik" class="form-label">2. Print Out Surat Keluar dari Dapodik <span class="text-danger">*</span></label>
            <input id="surat_keluar_dapodik" name="surat_keluar_dapodik" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="raport" class="form-label">4. Raport <span class="text-danger">*</span></label>
            <input id="raport" name="raport" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="akta_lahir" class="form-label">5. FC Akte Kelahiran <span class="text-danger">*</span></label>
            <input id="akta_lahir" name="akta_lahir" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="kartu_keluarga" class="form-label">6. FC Kartu Keluarga <span class="text-danger">*</span></label>
            <input id="kartu_keluarga" name="kartu_keluarga" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
            <div class="invalid-feedback"></div>
        </div>
    </div>

    <div class="row g-3 mt-3">
        <div class="col-md-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="declaration" name="declaration" required>
                <label class="form-check-label" for="declaration">
                    Saya menyatakan bahwa data yang saya berikan adalah benar dan siap mengikuti seluruh prosedur pendaftaran siswa pindahan.
                </label>
                <div class="invalid-feedback d-block"></div>
            </div>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(6)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="submit" class="btn btn-success btn-sm" id="submitPindahanButton">
            Kirim Pendaftaran <i class="bi bi-send-check ms-1"></i>
        </button>
    </div>
</div>
