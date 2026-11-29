@extends('layouts.ppdb-form')

@section('title', 'Form Pendaftaran Siswa Pindahan')

@section('content')
<div class="container py-4">
    <div class="card shadow border-0 rounded-4">
        <div class="card-header bg-primary text-white p-4">
            <h4 class="mb-1 fw-bold">Formulir Pendaftaran Siswa Pindahan</h4>
            <p class="mb-0 small opacity-75">SDN Mekar Jaya — Tahun Ajaran {{ $setting->tahunAjaran->tahun ?? '' }}</p>
        </div>

        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="pindahanForm" method="POST" action="{{ route('ppdb.pindahan.store') }}" enctype="multipart/form-data">
                @csrf
                @include('ppdb.pindahan.public.steps.step1')
                @include('ppdb.public.ppdb.steps.step2')
                @include('ppdb.pindahan.public.steps.step3')
                @include('ppdb.public.ppdb.steps.step4')
                @include('ppdb.public.ppdb.steps.step5')
                @include('ppdb.pindahan.public.steps.step6')
            </form>
        </div>
    </div>
</div>

<script>
    function showStep(stepNumber) {
        document.querySelectorAll('.wizard-step').forEach(el => el.classList.add('d-none'));
        const target = document.getElementById('step' + stepNumber);
        if (target) {
            target.classList.remove('d-none');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const submitBtn = document.getElementById('submitPindahanButton');
        const form = document.getElementById('pindahanForm');
        if (submitBtn && form) {
            submitBtn.addEventListener('click', function () {
                form.submit();
            });
        }
    });
</script>
@endsection
