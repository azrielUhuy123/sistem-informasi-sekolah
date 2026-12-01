<div id="step6" class="wizard-step d-none">
    <h4 class="mb-4">Data Periodik</h4>

    <div class="row g-3">
        <div class="col-md-4">
            <label for="tinggi_badan" class="form-label">Tinggi Badan <span class="text-danger">*</span></label>
            <input id="tinggi_badan" name="tinggi_badan" type="number" min="30" max="250" step="0.1" class="form-control" placeholder="cm" required>
            <div class="invalid-feedback"></div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const nisn = document.getElementById('nisn_sekolah_asal');
                nisn?.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 10);
                });
            });
        </script>

        <div class="col-md-4">
            <label for="berat_badan" class="form-label">Berat Badan <span class="text-danger">*</span></label>
            <input id="berat_badan" name="berat_badan" type="number" min="5" max="150" step="0.1" class="form-control" placeholder="kg" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-4">
            <label for="lingkar_kepala" class="form-label">Lingkar Kepala</label>
            <input id="lingkar_kepala" name="lingkar_kepala" type="number" min="20" max="100" step="0.1" class="form-control" placeholder="cm (opsional)">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="jarak_sekolah" class="form-label">Jarak Tempat Tinggal ke Sekolah <span class="text-danger">*</span></label>
            <select id="jarak_sekolah" name="jarak_sekolah" class="form-select" required>
                <option value="">Pilih Jarak</option>
                <option value="kurang_dari_1_km">Kurang dari 1 km</option>
                <option value="lebih_dari_1_km">Lebih dari 1 km</option>
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="jarak_km" class="form-label">Jarak dalam Kilometer <span class="text-danger">*</span></label>
            <input id="jarak_km" name="jarak_km" type="number" min="0" step="0.1" class="form-control" placeholder="Contoh: 1.5" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="jumlah_saudara" class="form-label">Jumlah Saudara Kandung <span class="text-danger">*</span></label>
            <input id="jumlah_saudara" name="jumlah_saudara" type="number" min="0" max="20" class="form-control" placeholder="Contoh: 2" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="anak_ke" class="form-label">Anak Ke <span class="text-danger">*</span></label>
            <input id="anak_ke" name="anak_ke" type="number" min="1" max="20" class="form-control" placeholder="Contoh: 1" required>
            <div class="invalid-feedback"></div>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(5)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="button" class="btn btn-primary btn-sm" onclick="showStep(7)">
            Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>

<div id="step7" class="wizard-step d-none">
    <h4 class="mb-4">Registrasi Peserta Didik</h4>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="jenis_pendidikan_asal" class="form-label">Pendidikan Asal <span class="text-danger">*</span></label>
            <select id="jenis_pendidikan_asal" name="jenis_pendidikan_asal" class="form-select" required>
                <option value="">Pilih Pendidikan Asal</option>
                <option value="TK">TK (Taman Kanak-Kanak)</option>
                <option value="RA">RA (Raudhatul Athfal)</option>
                <option value="SPS">SPS (Satuan PAUD Sejenis)</option>
                <option value="KB">KB (Kelompok Bermain)</option>
                <option value="TPA">TPA (Taman Penitipan Anak)</option>
                <option value="Lainnya">Lainnya</option>
                <option value="Belum Pernah Sekolah">Belum Pernah Sekolah</option>
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="nama_sekolah_asal" class="form-label">Nama Sekolah Asal <span class="text-danger">*</span></label>
            <input id="nama_sekolah_asal" name="nama_sekolah_asal" type="text" class="form-control" maxlength="150" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="nisn_sekolah_asal" class="form-label">NISN Asal <span class="text-danger">*</span></label>
            <input id="nisn_sekolah_asal" name="nisn_sekolah_asal" type="text" inputmode="numeric" maxlength="10" class="form-control" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="kartu_keluarga" class="form-label">Kartu Keluarga <span class="text-danger">*</span></label>
            <input id="kartu_keluarga" name="kartu_keluarga" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="ktp" class="form-label">KTP Orang Tua <span class="text-danger">*</span></label>
            <input id="ktp" name="ktp" type="file" class="form-control" accept=".pdf,.jpg,.jpeg" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="foto" class="form-label">Pas Foto <span class="text-danger">*</span></label>
            <input id="foto" name="foto" type="file" class="form-control" accept=".jpg,.jpeg,.png" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="ijazah" class="form-label">Ijazah</label>
            <input id="ijazah" name="ijazah" type="file" class="form-control" accept=".pdf,.jpg,.jpeg">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="akta_lahir" class="form-label">Akta</label>
            <input id="akta_lahir" name="akta_lahir" type="file" class="form-control" accept=".pdf,.jpg,.jpeg">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="kartu_kip" class="form-label">KIP</label>
            <input id="kartu_kip" name="kartu_kip" type="file" class="form-control" accept=".pdf,.jpg,.jpeg">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" value="1" id="declaration" name="declaration" required>
                <label class="form-check-label" for="declaration">
                    Saya menyatakan bahwa data yang saya berikan adalah benar dan siap mengikuti seluruh prosedur PPDB.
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
        <button type="submit" class="btn btn-success btn-sm" id="submitPpdbButton">
            Kirim Pendaftaran <i class="bi bi-send-check ms-1"></i>
        </button>
    </div>
</div>
