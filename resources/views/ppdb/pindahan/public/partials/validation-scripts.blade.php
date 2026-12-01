<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('pindahanForm');
        const summary = document.getElementById('validationSummary');
        if (!form || !summary) return;

        const groups = [
            { name: 'Data Pribadi', step: 1 },
            { name: 'Data Alamat', step: 2 },
            { name: 'Data Ayah', step: 3 },
            { name: 'Data Ibu', step: 4 },
            { name: 'Kontak', step: 5 },
            { name: 'Data Periodik', step: 6 },
            { name: 'Registrasi Peserta Didik', step: 7 },
        ];
        const groupByStep = Object.fromEntries(groups.map(({ name, step }) => [step, name]));
        const serverErrors = @json($errors->getMessages());
        const remainingServerErrors = { ...serverErrors };
        let validationAttempted = Object.keys(serverErrors).length > 0;

        const fieldRules = {
            nama: { group: 'Data Pribadi', label: 'Nama lengkap', required: true, pattern: /^[\p{L}\s'.-]+$/u, message: 'Nama hanya boleh berisi huruf.' },
            jenis_kelamin: { group: 'Data Pribadi', label: 'Jenis kelamin', required: true },
            nik: { group: 'Data Pribadi', label: 'NIK', required: true, pattern: /^\d{16}$/, message: 'NIK harus terdiri dari 16 digit angka.' },
            nomor_kk: { group: 'Data Pribadi', label: 'Nomor KK', required: true, pattern: /^\d{16}$/, message: 'Nomor KK harus terdiri dari 16 digit angka.' },
            tempat_lahir: { group: 'Data Pribadi', label: 'Tempat lahir', required: true },
            tanggal_lahir: {
                group: 'Data Pribadi',
                label: 'Tanggal lahir',
                required: true,
                custom: (value) => value && value > new Date().toLocaleDateString('en-CA')
                    ? 'Tanggal lahir tidak boleh melewati hari ini.'
                    : null,
            },
            nomor_akta: { group: 'Data Pribadi', label: 'Nomor akta', required: false, pattern: /^.{1,30}$/, message: 'Nomor akta maksimal 30 karakter.' },
            agama: { group: 'Data Pribadi', label: 'Agama', required: true },
            kewarganegaraan: { group: 'Data Pribadi', label: 'Kewarganegaraan', required: true },

            provinsi: { group: 'Data Alamat', label: 'Provinsi', required: true },
            kabupaten: { group: 'Data Alamat', label: 'Kabupaten/Kota', required: true },
            kecamatan: { group: 'Data Alamat', label: 'Kecamatan', required: true },
            desa: { group: 'Data Alamat', label: 'Kelurahan/Desa', required: true },
            alamat: { group: 'Data Alamat', label: 'Alamat Jalan', required: true },
            dusun: { group: 'Data Alamat', label: 'Nama Dusun', required: true },
            kode_pos: { group: 'Data Alamat', label: 'Kode Pos', required: true, pattern: /^\d{5}$/, message: 'Kode Pos harus terdiri dari 5 digit angka.' },
            rt: { group: 'Data Alamat', label: 'RT', required: true, pattern: /^\d{1,3}$/, message: 'RT harus berupa 1 sampai 3 digit angka.' },
            rw: { group: 'Data Alamat', label: 'RW', required: true, pattern: /^\d{1,3}$/, message: 'RW harus berupa 1 sampai 3 digit angka.' },

            nama_ayah: { group: 'Data Ayah', label: 'Nama Ayah kandung', required: true, pattern: /^[\p{L}\s'.-]+$/u, message: 'Nama Ayah hanya boleh berisi huruf.' },
            nik_ayah: { group: 'Data Ayah', label: 'NIK Ayah', required: false, pattern: /^\d{16}$/, message: 'NIK Ayah harus terdiri dari 16 digit angka.' },
            tahun_lahir_ayah: {
                group: 'Data Ayah',
                label: 'Tahun lahir Ayah',
                required: () => !document.getElementById('tanggal_lahir_ayah')?.value,
                pattern: /^\d{4}$/,
                message: 'Tahun lahir Ayah harus 4 digit angka.',
                custom: (value) => value && (Number(value) < 1900 || Number(value) > new Date().getFullYear())
                    ? 'Tahun lahir Ayah harus antara 1900 dan tahun ini.'
                    : null,
            },
            tempat_lahir_ayah: { group: 'Data Ayah', label: 'Tempat lahir Ayah', required: true },
            tanggal_lahir_ayah: { group: 'Data Ayah', label: 'Tanggal lahir Ayah', required: true },
            agama_ayah: { group: 'Data Ayah', label: 'Agama Ayah', required: true },
            pendidikan_ayah: { group: 'Data Ayah', label: 'Pendidikan Ayah', required: true },
            pekerjaan_ayah: { group: 'Data Ayah', label: 'Pekerjaan Ayah', required: true },
            penghasilan_ayah: { group: 'Data Ayah', label: 'Penghasilan Ayah', required: false },

            nama_ibu: { group: 'Data Ibu', label: 'Nama Ibu kandung', required: true, pattern: /^[\p{L}\s'.-]+$/u, message: 'Nama Ibu hanya boleh berisi huruf.' },
            nik_ibu: { group: 'Data Ibu', label: 'NIK Ibu', required: false, pattern: /^\d{16}$/, message: 'NIK Ibu harus terdiri dari 16 digit angka.' },
            tahun_lahir_ibu: {
                group: 'Data Ibu',
                label: 'Tahun lahir Ibu',
                required: () => !document.getElementById('tanggal_lahir_ibu')?.value,
                pattern: /^\d{4}$/,
                message: 'Tahun lahir Ibu harus 4 digit angka.',
                custom: (value) => value && (Number(value) < 1900 || Number(value) > new Date().getFullYear())
                    ? 'Tahun lahir Ibu harus antara 1900 dan tahun ini.'
                    : null,
            },
            tempat_lahir_ibu: { group: 'Data Ibu', label: 'Tempat lahir Ibu', required: true },
            tanggal_lahir_ibu: { group: 'Data Ibu', label: 'Tanggal lahir Ibu', required: true },
            agama_ibu: { group: 'Data Ibu', label: 'Agama Ibu', required: true },
            pendidikan_ibu: { group: 'Data Ibu', label: 'Pendidikan Ibu', required: true },
            pekerjaan_ibu: { group: 'Data Ibu', label: 'Pekerjaan Ibu', required: true },
            penghasilan_ibu: { group: 'Data Ibu', label: 'Penghasilan Ibu', required: false },

            nomor_hp: { group: 'Kontak', label: 'Nomor HP/WhatsApp', required: true, pattern: /^08\d{8,11}$/, message: 'Nomor HP/WhatsApp harus diawali 08 dan terdiri dari 10-13 digit.' },
            email: { group: 'Kontak', label: 'Email', required: true, pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/, message: 'Format email tidak valid.' },
            email_confirmation: {
                group: 'Kontak',
                label: 'Konfirmasi email',
                required: true,
                custom: (value) => value && document.getElementById('email')?.value.trim() !== value.trim()
                    ? 'Konfirmasi email tidak sama dengan email.'
                    : null,
            },

            anak_ke: { group: 'Data Periodik', label: 'Anak ke', required: true, min: 1, max: 20, integer: true },
            jumlah_saudara: { group: 'Data Periodik', label: 'Jumlah saudara', required: true, min: 0, max: 20, integer: true },
            tinggi_badan: { group: 'Data Periodik', label: 'Tinggi badan', required: true, min: 30, max: 250, decimal: true },
            berat_badan: { group: 'Data Periodik', label: 'Berat badan', required: true, min: 5, max: 150, decimal: true },

            tingkat_tujuan: { group: 'Registrasi Peserta Didik', label: 'Tingkat / Kelas Tujuan', required: true },
            jenis_pendidikan_asal: { group: 'Registrasi Peserta Didik', label: 'Jenis Pendidikan Asal', required: true },
            nama_sekolah_asal: { group: 'Registrasi Peserta Didik', label: 'Nama Sekolah Asal', required: true },
            nisn_sekolah_asal: { group: 'Registrasi Peserta Didik', label: 'NISN', required: true, pattern: /^\d{10}$/, message: 'NISN harus terdiri dari 10 digit angka.' },
            declaration: {
                group: 'Registrasi Peserta Didik',
                label: 'Pernyataan',
                required: true,
                custom: (_value, input) => input.checked ? null : 'Pernyataan wajib disetujui.',
            },
        };
        const fileRules = {
            surat_pindah: { group: 'Registrasi Peserta Didik', label: 'Surat pindah dari sekolah', required: true },
            surat_keluar_dapodik: { group: 'Registrasi Peserta Didik', label: 'Print out surat keluar dari Dapodik', required: true },
            raport: { group: 'Registrasi Peserta Didik', label: 'Raport', required: true },
            akta_lahir: { group: 'Registrasi Peserta Didik', label: 'FC Akte kelahiran', required: true },
            kartu_keluarga: { group: 'Registrasi Peserta Didik', label: 'FC Kartu keluarga', required: true },
        };
        const allowedExtensions = ['pdf', 'jpg', 'jpeg'];

        function emptyErrors() {
            return Object.fromEntries(groups.map(({ name }) => [name, []]));
        }

        function fieldKey(input) {
            return input.name || input.id;
        }

        function getFieldErrorContainer(input) {
            if (input.type === 'checkbox') {
                return input.closest('.form-check')?.querySelector('.invalid-feedback');
            }

            return input.closest('.mb-3, .col-md-2, .col-md-3, .col-md-4, .col-md-6, .col-md-12, .col-12')?.querySelector('.invalid-feedback');
        }

        function clearFieldError(input) {
            input.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
            const feedback = getFieldErrorContainer(input);
            if (feedback) feedback.textContent = '';
        }

        function setFieldError(input, message) {
            input.classList.add('is-invalid');
            input.setAttribute('aria-invalid', 'true');
            const feedback = getFieldErrorContainer(input);
            if (feedback) feedback.textContent = message;
        }

        function validateField(input, rule) {
            const rawValue = input.type === 'checkbox' ? input.checked : input.value;
            const value = typeof rawValue === 'string' ? rawValue.trim() : rawValue;
            const required = typeof rule.required === 'function' ? rule.required(input) : rule.required;

            if (required && !value) return `${rule.label} wajib diisi.`;
            if (rule.pattern && value && !rule.pattern.test(value)) return rule.message || `${rule.label} tidak valid.`;

            if (rule.min !== undefined && value) {
                const number = Number(value);
                const hasInvalidDecimal = rule.decimal && !Number.isInteger(number * 10);
                if (!Number.isFinite(number) || number < rule.min || number > rule.max || (rule.integer && !Number.isInteger(number)) || hasInvalidDecimal) {
                    return `${rule.label} harus ${rule.integer ? 'berupa bilangan bulat ' : ''}antara ${rule.min} sampai ${rule.max}${rule.decimal ? ' dengan maksimal 1 angka desimal' : ''}.`;
                }
            }

            if (rule.custom) return rule.custom(value, input) || null;
            return null;
        }

        function validateFile(input, rule) {
            const file = input.files?.[0];
            if (!file) return rule.required ? `${rule.label} wajib diunggah.` : null;
            if (file.size > 2 * 1024 * 1024) return `${rule.label} maksimal 2 MB.`;

            const extension = file.name.split('.').pop().toLowerCase();
            return allowedExtensions.includes(extension)
                ? null
                : `${rule.label} harus berformat PDF, JPG, atau JPEG.`;
        }

        function buildValidationSummary(errorsByGroup) {
            const entries = groups
                .filter(({ name }) => errorsByGroup[name]?.length)
                .map(({ name, step }) => ({ name, step, messages: errorsByGroup[name] }));

            summary.replaceChildren();
            if (!entries.length) {
                summary.classList.add('d-none');
                return;
            }

            const heading = document.createElement('div');
            heading.className = 'd-flex justify-content-between align-items-start mb-3';
            const title = document.createElement('div');
            title.className = 'fw-bold';
            title.textContent = 'Pendaftaran belum dapat dikirim. Silakan lengkapi data berikut:';
            const closeButton = document.createElement('button');
            closeButton.type = 'button';
            closeButton.className = 'btn-close ms-3';
            closeButton.setAttribute('aria-label', 'Tutup');
            closeButton.addEventListener('click', () => summary.classList.add('d-none'));
            heading.append(title, closeButton);
            summary.appendChild(heading);

            entries.forEach(({ name, step, messages }) => {
                const section = document.createElement('div');
                section.className = 'mb-3';
                const row = document.createElement('div');
                row.className = 'd-flex justify-content-between align-items-center flex-wrap gap-2 mb-1';
                const groupTitle = document.createElement('div');
                groupTitle.className = 'fw-semibold text-danger';
                groupTitle.textContent = name;
                const fixButton = document.createElement('button');
                fixButton.type = 'button';
                fixButton.className = 'btn btn-sm btn-outline-danger';
                fixButton.textContent = 'Perbaiki';
                fixButton.setAttribute('data-fix-step', String(step));
                fixButton.addEventListener('click', () => {
                    showStep(step);
                    const targetStep = document.getElementById(`step${step}`);
                    const firstInvalid = targetStep?.querySelector('.is-invalid');
                    firstInvalid?.focus();
                });
                row.append(groupTitle, fixButton);

                const details = document.createElement('div');
                details.className = 'ps-2 text-danger';
                messages.forEach((message) => {
                    const item = document.createElement('div');
                    item.className = 'mb-1';
                    item.textContent = message;
                    details.appendChild(item);
                });
                section.append(row, details);
                summary.appendChild(section);
            });

            summary.classList.remove('d-none');
        }

        function validateWholeForm() {
            const errorsByGroup = emptyErrors();
            const fieldMessages = new Map();

            Object.entries(fieldRules).forEach(([id, rule]) => {
                const input = document.getElementById(id);
                if (!input) return;
                const message = validateField(input, rule);
                if (message) fieldMessages.set(id, { input, message, group: rule.group });
            });
            Object.entries(fileRules).forEach(([id, rule]) => {
                const input = document.getElementById(id);
                if (!input) return;
                const message = validateFile(input, rule);
                if (message) fieldMessages.set(id, { input, message, group: rule.group });
            });
            Object.entries(remainingServerErrors).forEach(([id, messages]) => {
                const input = document.getElementById(id);
                const message = messages?.[0];
                if (!message || !input || fieldMessages.has(id)) return;
                const rule = fieldRules[id] || fileRules[id];
                const step = Number(input.closest('.wizard-step')?.id.replace('step', ''));
                fieldMessages.set(id, { input, message, group: rule?.group || groupByStep[step] || 'Registrasi Peserta Didik' });
            });

            form.querySelectorAll('.is-invalid').forEach(clearFieldError);
            fieldMessages.forEach(({ input, message, group }) => {
                setFieldError(input, message);
                errorsByGroup[group].push(message);
            });
            buildValidationSummary(errorsByGroup);
            return fieldMessages.size === 0;
        }

        function validateSingleField(input) {
            const id = fieldKey(input);
            const rule = fieldRules[id];
            const fileRule = fileRules[id];
            if (!rule && !fileRule) return;

            clearFieldError(input);
            const message = rule ? validateField(input, rule) : validateFile(input, fileRule);
            if (message) setFieldError(input, message);
        }

        form.querySelectorAll('input, select, textarea').forEach((input) => {
            const updateField = (clearServerError) => {
                const id = fieldKey(input);
                if (clearServerError && remainingServerErrors[id]) delete remainingServerErrors[id];

                if (validationAttempted) {
                    validateWholeForm();
                } else if (input.dataset.validationTouched === '1' || input.classList.contains('is-invalid')) {
                    validateSingleField(input);
                }
            };

            input.addEventListener('blur', () => {
                input.dataset.validationTouched = '1';
                updateField(false);
            });
            input.addEventListener('input', () => updateField(true));
            input.addEventListener('change', () => updateField(true));
        });

        form.addEventListener('submit', (event) => {
            validationAttempted = true;
            if (validateWholeForm()) return;

            event.preventDefault();
            const firstInvalid = form.querySelector('.is-invalid');
            const stepNumber = Number(firstInvalid?.closest('.wizard-step')?.id.replace('step', '')) || 1;
            showStep(stepNumber);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        if (validationAttempted) validateWholeForm();
    });
</script>
