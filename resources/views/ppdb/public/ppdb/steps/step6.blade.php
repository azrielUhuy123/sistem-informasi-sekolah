<div id="step5" class="wizard-step d-none">
    <h4 class="mb-4">Kontak</h4>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="nomor_hp" class="form-label">Nomor HP <span class="text-danger">*</span></label>
            <input id="nomor_hp" name="nomor_hp" type="text" class="form-control" maxlength="13" inputmode="numeric" autocomplete="tel-national" placeholder="Contoh: 081234567890" required>
            <div class="invalid-feedback"></div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const phone = document.getElementById('nomor_hp');
                phone?.addEventListener('input', function () {
                    this.value = this.value.replace(/\D/g, '').slice(0, 13);
                });
                phone?.addEventListener('blur', function () {
                    this.value = this.value.trim();
                });
            });
        </script>

        <div class="col-md-6">
            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
            <input id="email" name="email" type="email" class="form-control" maxlength="255" autocomplete="email" placeholder="contoh@email.com" required>
            <div class="invalid-feedback"></div>
        </div>

        <div class="col-md-6">
            <label for="email_confirmation" class="form-label">Konfirmasi Email <span class="text-danger">*</span></label>
            <input id="email_confirmation" name="email_confirmation" type="email" class="form-control" maxlength="255" autocomplete="email" placeholder="Masukkan kembali email" required>
            <div class="invalid-feedback"></div>
        </div>
    </div>

    <hr class="my-4">

    <div class="d-flex justify-content-between align-items-center mt-4">
        <button type="button" class="btn btn-outline-secondary rounded-3 btn-sm" onclick="showStep(4)">
            <i class="bi bi-arrow-left me-1"></i> Sebelumnya
        </button>
        <button type="button" class="btn btn-primary btn-sm" onclick="showStep(6)">
            Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</div>
