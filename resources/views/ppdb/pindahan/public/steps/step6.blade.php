<div id="step6" class="wizard-step d-none">
    <h4 class="mb-4">Data Periodik & Persyaratan Administrasi Siswa Pindahan</h4>

    <div class="row g-3">
        <div class="col-md-4">
            <label for="anak_ke" class="form-label">Anak ke <span class="text-danger">*</span></label>
            <input id="anak_ke" name="anak_ke" type="number" min="1" max="20" class="form-control" value="{{ old('anak_ke') }}" required>
        </div>
        <div class="col-md-4">
            <label for="jumlah_saudara" class="form-label">Jumlah Saudara <span class="text-danger">*</span></label>
            <input id="jumlah_saudara" name="jumlah_saudara" type="number" min="0" max="20" class="form-control" value="{{ old('jumlah_saudara') }}" required>
        </div>
        <div class="col-md-2">
            <label for="tinggi_badan" class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
            <input id="tinggi_badan" name="tinggi_badan" type="number" min="30" max="250" step="0.1" class="form-control" value="{{ old('tinggi_badan') }}" required>
        </div>
        <div class="col-md-2">
            <label for="berat_badan" class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
            <input id="berat_badan" name="berat_badan" type="number" min="5" max="150" step="0.1" class="form-control" value="{{ old('berat_badan') }}" required>
        </div>
    </div>

    <div class="row g-3 mt-2">
        <div class="col-md-6">
            <label for="surat_pindah" class="form-label">1. Surat Pindah dari Sekolah <span class="text-danger">*</span></label>
            <input id="surat_pindah" name="surat_pindah" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
        </div>

        <div class="col-md-6">
            <label for="surat_keluar_dapodik" class="form-label">2. Print Out Surat Keluar dari Dapodik <span class="text-danger">*</span></label>
            <input id="surat_keluar_dapodik" name="surat_keluar_dapodik" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
        </div>

        <div class="col-md-6">
            <label for="printout_nisn" class="form-label">3. Print Out NISN <span class="text-danger">*</span></label>
            <input id="printout_nisn" name="printout_nisn" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
        </div>

        <div class="col-md-6">
            <label for="raport" class="form-label">4. Raport <span class="text-danger">*</span></label>
            <input id="raport" name="raport" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
        </div>

        <div class="col-md-6">
            <label for="akta_lahir" class="form-label">5. FC Akte Kelahiran <span class="text-danger">*</span></label>
            <input id="akta_lahir" name="akta_lahir" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
        </div>

        <div class="col-md-6">
            <label for="kartu_keluarga" class="form-label">6. FC Kartu Keluarga <span class="text-danger">*</span></label>
            <input id="kartu_keluarga" name="kartu_keluarga" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <small class="text-muted">Format PDF, JPG, atau JPEG. Maksimal 2 MB.</small>
        </div>
    </div>

    <div class="row g-3 mt-3">
        <div class="col-md-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="declaration" name="declaration" required>
                <label class="form-check-label" for="declaration">
                    Saya menyatakan bahwa data yang saya berikan adalah benar dan siap mengikuti seluruh prosedur pendaftaran siswa pindahan.
                </label>
            </div>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(5)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="button" class="btn btn-success btn-sm" id="submitPindahanButton">
            Kirim Pendaftaran <i class="bi bi-send-check ms-1"></i>
        </button>
    </div>
</div>
