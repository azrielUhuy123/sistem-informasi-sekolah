<div id="step3" class="wizard-step d-none">
    <h4 class="mb-4">Data Asal Sekolah</h4>

    <div class="row g-3">
        <div class="col-12">
            <label for="jenis_pendidikan_asal" class="form-label">Jenis Pendidikan Asal <span class="text-danger">*</span></label>
            <select id="jenis_pendidikan_asal" name="jenis_pendidikan_asal" class="form-select" required>
                <option value="">Pilih Jenis Pendidikan Asal</option>
                @foreach(['SD', 'MI', 'Paket A', 'Lainnya'] as $jenis)
                    <option value="{{ $jenis }}" {{ old('jenis_pendidikan_asal') == $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label for="nama_sekolah_asal" class="form-label">Nama Sekolah Asal <span class="text-danger">*</span></label>
            <input id="nama_sekolah_asal" name="nama_sekolah_asal" type="text" class="form-control" value="{{ old('nama_sekolah_asal') }}" maxlength="150" required>
        </div>

        <div class="col-md-6">
            <label for="nisn_sekolah_asal" class="form-label">NISN (10 Digit) <span class="text-danger">*</span></label>
            <input id="nisn_sekolah_asal" name="nisn_sekolah_asal" type="text" class="form-control" value="{{ old('nisn_sekolah_asal') }}" inputmode="numeric" maxlength="10" required>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(2)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="button" class="btn btn-primary btn-sm" onclick="showStep(4)">
            Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>
