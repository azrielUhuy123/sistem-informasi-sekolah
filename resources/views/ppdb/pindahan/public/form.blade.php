@extends('layouts.ppdb-form')

@section('title', 'Form Pendaftaran Siswa Pindahan')

@section('content')
<style>
    .card.shadow {
        border: none;
        border-radius: 24px;
        overflow: hidden;
    }

    .card-header {
        border-bottom: none;
    }

    .card-body {
        padding: 1.5rem 1.25rem;
    }

    .wizard-steps {
        display: flex;
        align-items: flex-start;
        width: 100%;
        flex-wrap: nowrap;
        gap: 0;
        margin-bottom: 1rem;
        padding: 1.5rem 1.25rem;
    }

    .wizard-step-item {
        display: flex;
        flex: 1 1 0;
        min-width: 0;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .wizard-indicator {
        font-size: 0.75rem;
        line-height: 1;
        display: inline-block;
        color: #5b636e;
    }

    .wizard-step-label {
        display: block;
        margin-top: 0.35rem;
        color: #5b636e;
        font-size: 0.75rem;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .wizard-step-item[data-status="active"] .wizard-step-label {
        color: #5b636e;
        font-weight: 700;
    }

    .wizard-connector {
        height: 2px;
        flex: 1 1 0;
        min-width: 0;
        margin-top: 0.875rem;
        background: #d3d8df;
        opacity: 0.7;
    }

    .tittle-left {
        width: 45%;
        padding: 55px 50px;
    }

    .tittle-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px;
    }

    .tittle-logo {
        width: 60px;
    }

    .tittle-school {
        color: #0881c7;
        font-size: 14px;
        line-height: 1.2;
    }

    .tittle-school span {
        font-size: 26px;
        font-weight: 600;
        margin-bottom: 6px;
    }

    @media (max-width: 768px) {
        .tittle-left {
            width: 100%;
            padding: 36px 24px;
        }

        .tittle-logo {
            margin-bottom: 18px;
        }

        .tittle-school {
            font-size: 13px;
        }

        .tittle-school h2 {
            font-size: 24px;
        }
    }

    @media (max-width: 480px) {
        .tittle-left {
            padding: 28px 18px;
        }

        .tittle-school h2 {
            font-size: 22px;
        }

        .tittle-school {
            font-size: 12px;
        }
    }

    @media (max-width: 576px) {
        .card-body {
            padding: 1.25rem 0.75rem;
        }

        .wizard-steps {
            width: 100%;
        }

        .wizard-step-label {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .wizard-indicator {
            width: 1.625rem;
            height: 1.625rem;
            flex-basis: 1.625rem;
        }

        .wizard-connector {
            display: none;
        }
    }
</style>

<div class="container py-5">
    <div class="card shadow">
        <div class="card-header">
            <div class="tittle-header">
                <img src="{{ asset('assets/images/logo-kolaan.png') }}" class="tittle-logo" alt="Logo sekolah">
                <div class="tittle-school">
                    <span>Form Pendaftaran</span><br>
                    Siswa Pindahan<br>
                    Sekolah Dasar Negeri Mekar Jaya
                    <small class="d-block mt-1">Tahun Ajaran {{ $setting->tahunAjaran->tahun ?? '' }}</small>
                </div>
            </div>
        </div>

        <div class="card-body">
            <div id="validationSummary" class="alert alert-danger d-none mb-4" role="alert" aria-live="polite"></div>

            <div class="wizard-steps" role="list" aria-label="Tahapan pendaftaran siswa pindahan">
                <div class="wizard-step-item" data-wizard-step="1" data-status="active" role="listitem">
                    <span class="wizard-indicator bi bi-circle-fill" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep1">Data Pribadi Anak</span>
                </div>
                <span class="wizard-connector" data-wizard-connector="1" data-status="pending" aria-hidden="true"></span>
                <div class="wizard-step-item" data-wizard-step="2" data-status="pending" role="listitem">
                    <span class="wizard-indicator bi bi-circle" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep2">Alamat</span>
                </div>
                <span class="wizard-connector" data-wizard-connector="2" data-status="pending" aria-hidden="true"></span>
                <div class="wizard-step-item" data-wizard-step="3" data-status="pending" role="listitem">
                    <span class="wizard-indicator bi bi-circle" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep3">Data Ayah</span>
                </div>
                <span class="wizard-connector" data-wizard-connector="3" data-status="pending" aria-hidden="true"></span>
                <div class="wizard-step-item" data-wizard-step="4" data-status="pending" role="listitem">
                    <span class="wizard-indicator bi bi-circle" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep4">Data Ibu</span>
                </div>
                <span class="wizard-connector" data-wizard-connector="4" data-status="pending" aria-hidden="true"></span>
                <div class="wizard-step-item" data-wizard-step="5" data-status="pending" role="listitem">
                    <span class="wizard-indicator bi bi-circle" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep5">Kontak</span>
                </div>
                <span class="wizard-connector" data-wizard-connector="5" data-status="pending" aria-hidden="true"></span>
                <div class="wizard-step-item" data-wizard-step="6" data-status="pending" role="listitem">
                    <span class="wizard-indicator bi bi-circle" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep6">Data Periodik</span>
                </div>
                <span class="wizard-connector" data-wizard-connector="6" data-status="pending" aria-hidden="true"></span>
                <div class="wizard-step-item" data-wizard-step="7" data-status="pending" role="listitem">
                    <span class="wizard-indicator bi bi-circle" data-wizard-indicator aria-hidden="true"></span>
                    <span class="wizard-step-label" id="labelStep7">Registrasi & Administrasi</span>
                </div>
            </div>

            <form id="pindahanForm" method="POST" action="{{ route('ppdb.pindahan.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                @include('ppdb.pindahan.public.steps.step1')
                @include('ppdb.public.ppdb.steps.step2')
                @include('ppdb.public.ppdb.steps.step4', ['wizardNextStep' => 4, 'pindahanForm' => true])
                @include('ppdb.public.ppdb.steps.step5', ['pindahanForm' => true])
                @include('ppdb.public.ppdb.steps.step6')
                @include('ppdb.pindahan.public.steps.step6')
                @include('ppdb.pindahan.public.steps.step7')
            </form>
        </div>
    </div>
</div>

<script>
    const pindahanWizardSteps = [
        { labelId: 'labelStep1' },
        { labelId: 'labelStep2' },
        { labelId: 'labelStep3' },
        { labelId: 'labelStep4' },
        { labelId: 'labelStep5' },
        { labelId: 'labelStep6' },
        { labelId: 'labelStep7' },
    ];

    function updatePindahanWizard(activeStep) {
        pindahanWizardSteps.forEach(({ labelId }, index) => {
            const stepNumber = index + 1;
            const label = document.getElementById(labelId);
            const item = label?.closest('.wizard-step-item');
            const indicator = item?.querySelector('[data-wizard-indicator]');
            const status = stepNumber === activeStep ? 'active' : stepNumber < activeStep ? 'complete' : 'pending';

            if (item) item.dataset.status = status;
            if (label) {
                if (status === 'active') {
                    label.setAttribute('aria-current', 'step');
                } else {
                    label.removeAttribute('aria-current');
                }
            }

            if (indicator) {
                indicator.classList.remove('bi-check-circle-fill', 'bi-circle-fill', 'bi-circle');
                indicator.classList.add({
                    complete: 'bi-check-circle-fill',
                    active: 'bi-circle-fill',
                    pending: 'bi-circle',
                }[status]);
            }

            const connector = document.querySelector(`[data-wizard-connector="${stepNumber}"]`);
            if (connector) {
                connector.dataset.status = stepNumber < activeStep ? 'complete' : 'pending';
            }
        });
    }

    function showStep(stepNumber) {
        const activeStep = Math.max(1, Math.min(7, Number(stepNumber) || 1));
        document.querySelectorAll('.wizard-step').forEach(step => step.classList.add('d-none'));

        const target = document.getElementById(`step${activeStep}`);
        if (target) {
            target.classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        updatePindahanWizard(activeStep);
    }

    document.addEventListener('DOMContentLoaded', function () {
        updatePindahanWizard(1);

        const nisn = document.getElementById('nisn_sekolah_asal');
        nisn?.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 10);
        });

    });
</script>
@include('ppdb.pindahan.public.partials.validation-scripts')
@endsection
