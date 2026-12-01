<div id="step4" class="wizard-step d-none">
    <h4 class="mb-4">Data Ibu Kandung</h4>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="nama_ibu" class="form-label">Nama Ibu Kandung <span class="text-danger">*</span></label>
            <input id="nama_ibu" name="nama_ibu" type="text" class="form-control" maxlength="100" autocomplete="name" required>
            <div class="invalid-feedback"></div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                ['nama_ibu', 'tempat_lahir_ibu'].forEach((fieldName) => {
                    const field = document.getElementById(fieldName);
                    field?.addEventListener('blur', function () {
                        this.value = this.value.trim().replace(/\s+/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
                    });
                });

                ['nik_ibu', 'tahun_lahir_ibu'].forEach((fieldName) => {
                    const field = document.getElementById(fieldName);
                    field?.addEventListener('input', function () {
                        this.value = this.value.replace(/\D/g, '').slice(0, fieldName === 'nik_ibu' ? 16 : 4);
                    });
                });
            });
        </script>

        <div class="col-md-6">
            <label for="nik_ibu" class="form-label">NIK Ibu</label>
            <input id="nik_ibu" name="nik_ibu" type="text" inputmode="numeric" maxlength="16" class="form-control" placeholder="16 digit NIK (opsional)">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tahun_lahir_ibu" class="form-label">Tahun Lahir <span class="text-danger">*</span></label>
            <input id="tahun_lahir_ibu" name="tahun_lahir_ibu" type="number" min="1900" max="{{ date('Y') }}" class="form-control" placeholder="Contoh: 1987" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tempat_lahir_ibu" class="form-label">Tempat Lahir Ibu <span class="text-danger">*</span></label>
            <input id="tempat_lahir_ibu" name="tempat_lahir_ibu" type="text" class="form-control" maxlength="100" autocomplete="address-level2" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tanggal_lahir_ibu" class="form-label">Tanggal Lahir Ibu <span class="text-danger">*</span></label>
            <input id="tanggal_lahir_ibu" name="tanggal_lahir_ibu" type="date" class="form-control" autocomplete="bday" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="agama_ibu" class="form-label">Agama <span class="text-danger">*</span></label>
            <select id="agama_ibu" name="agama_ibu" class="form-select" required>
                <option value="">Pilih Agama</option>
                <option value="Islam">Islam</option>
                <option value="Kristen Protestan">Kristen Protestan</option>
                <option value="Kristen Katolik">Kristen Katolik</option>
                <option value="Hindu">Hindu</option>
                <option value="Buddha">Buddha</option>
                <option value="Konghucu">Konghucu</option>
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="pendidikan_ibu" class="form-label">Pendidikan <span class="text-danger">*</span></label>
            <select id="pendidikan_ibu" name="pendidikan_ibu" class="form-select" required>
                <option value="">Pilih Pendidikan Terakhir</option>
                <option>Tidak/Belum Sekolah</option>
                <option>SD</option>
                <option>SMP</option>
                <option>SMA/SMK</option>
                <option>Diploma I</option>
                <option>Diploma II</option>
                <option>Diploma III</option>
                <option>Diploma IV</option>
                <option>Sarjana (S1)</option>
                <option>Magister (S2)</option>
                <option>Doktor (S3)</option>
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="pekerjaan_ibu" class="form-label">Pekerjaan @if(!empty($pindahanForm))<span class="text-danger">*</span>@endif</label>
            <select id="pekerjaan_ibu" name="pekerjaan_ibu" class="form-select" {{ !empty($pindahanForm) ? 'required' : '' }}>
                <option value="">{{ !empty($pindahanForm) ? 'Pilih Pekerjaan' : 'Pilih Pekerjaan (opsional)' }}</option>
                <option>Tidak/Belum Bekerja</option>
                <option>Mengurus Rumah Tangga (IRT)</option>
                <option>Petani</option>
                <option>Nelayan</option>
                <option>Buruh</option>
                <option>Pedagang</option>
                <option>Wiraswasta</option>
                <option>Pegawai Swasta</option>
                <option>Pegawai BUMN</option>
                <option>PNS</option>
                <option>TNI</option>
                <option>POLRI</option>
                <option>Guru</option>
                <option>Dosen</option>
                <option>Tenaga Kesehatan</option>
                <option>Pengemudi/Ojek Online</option>
                <option>Pensiunan</option>
                <option>Lainnya</option>
            </select>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="penghasilan_ibu" class="form-label">Penghasilan Ibu</label>
            <select id="penghasilan_ibu" name="penghasilan_ibu" class="form-select">
                <option value="">Pilih Rentang Penghasilan (opsional)</option>
                <option value="<500.000">&lt; Rp500.000</option>
                <option value="500.000-999.999">Rp500.000 - Rp999.999</option>
                <option value="1.000.000-1.999.999">Rp1.000.000 - Rp1.999.999</option>
                <option value="2.000.000-4.999.999">Rp2.000.000 - Rp4.999.999</option>
                <option value=">5.000.000">&gt;Rp5.000.000</option>
            </select>
            <div class="invalid-feedback"></div>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(3)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="button" class="btn btn-primary btn-sm" onclick="showStep(5)">
            Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>
