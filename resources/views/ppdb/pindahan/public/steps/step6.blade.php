<div id="step6" class="wizard-step d-none">
    <h4 class="mb-4">Data Periodik</h4>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="anak_ke" class="form-label">Anak ke <span class="text-danger">*</span></label>
            <input id="anak_ke" name="anak_ke" type="number" min="1" max="20" class="form-control" value="{{ old('anak_ke') }}" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="jumlah_saudara" class="form-label">Jumlah Saudara <span class="text-danger">*</span></label>
            <input id="jumlah_saudara" name="jumlah_saudara" type="number" min="0" max="20" class="form-control" value="{{ old('jumlah_saudara') }}" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="tinggi_badan" class="form-label">Tinggi Badan (cm) <span class="text-danger">*</span></label>
            <input id="tinggi_badan" name="tinggi_badan" type="number" min="30" max="250" step="0.1" class="form-control" value="{{ old('tinggi_badan') }}" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="berat_badan" class="form-label">Berat Badan (kg) <span class="text-danger">*</span></label>
            <input id="berat_badan" name="berat_badan" type="number" min="5" max="150" step="0.1" class="form-control" value="{{ old('berat_badan') }}" required>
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
