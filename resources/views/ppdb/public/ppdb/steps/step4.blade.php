<div id="step3" class="wizard-step d-none">
    <h4 class="mb-4">Data Ayah Kandung</h4>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="nama_ayah" class="form-label">Nama Ayah Kandung <span class="text-danger">*</span></label>
            <input id="nama_ayah" name="nama_ayah" type="text" class="form-control" maxlength="100" autocomplete="name" required>
            <div class="invalid-feedback"></div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                ['nama_ayah', 'tempat_lahir_ayah'].forEach((fieldName) => {
                    const field = document.getElementById(fieldName);
                    field?.addEventListener('blur', function () {
                        this.value = this.value.trim().replace(/\s+/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
                    });
                });

                ['nik_ayah', 'tahun_lahir_ayah'].forEach((fieldName) => {
                    const field = document.getElementById(fieldName);
                    field?.addEventListener('input', function () {
                        this.value = this.value.replace(/\D/g, '').slice(0, fieldName === 'nik_ayah' ? 16 : 4);
                    });
                });
            });
        </script>

        <div class="col-md-6">
            <label for="nik_ayah" class="form-label">NIK Ayah</label>
            <input id="nik_ayah" name="nik_ayah" type="text" inputmode="numeric" maxlength="16" class="form-control" placeholder="16 digit NIK (opsional)">
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tahun_lahir_ayah" class="form-label">Tahun Lahir <span class="text-danger">*</span></label>
            <input id="tahun_lahir_ayah" name="tahun_lahir_ayah" type="number" min="1900" max="{{ date('Y') }}" class="form-control" placeholder="Contoh: 1985" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tempat_lahir_ayah" class="form-label">Tempat Lahir Ayah <span class="text-danger">*</span></label>
            <input id="tempat_lahir_ayah" name="tempat_lahir_ayah" type="text" class="form-control" maxlength="100" autocomplete="address-level2" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tanggal_lahir_ayah" class="form-label">Tanggal Lahir Ayah <span class="text-danger">*</span></label>
            <input id="tanggal_lahir_ayah" name="tanggal_lahir_ayah" type="date" class="form-control" autocomplete="bday" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="agama_ayah" class="form-label">Agama <span class="text-danger">*</span></label>
            <select id="agama_ayah" name="agama_ayah" class="form-select" required>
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
            <label for="pendidikan_ayah" class="form-label">Pendidikan <span class="text-danger">*</span></label>
            <select id="pendidikan_ayah" name="pendidikan_ayah" class="form-select" required>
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
            <label for="pekerjaan_ayah" class="form-label">Pekerjaan @if(!empty($pindahanForm))<span class="text-danger">*</span>@endif</label>
            <select id="pekerjaan_ayah" name="pekerjaan_ayah" class="form-select" {{ !empty($pindahanForm) ? 'required' : '' }}>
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
            <label for="penghasilan_ayah" class="form-label">Penghasilan Ayah</label>
            <select id="penghasilan_ayah" name="penghasilan_ayah" class="form-select">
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
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(2)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="button" class="btn btn-primary btn-sm" onclick="showStep({{ $wizardNextStep ?? 5 }})">
            Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>
