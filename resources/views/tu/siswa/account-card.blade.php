@extends('layouts.app')

@section('title', 'Kartu Aktivasi Akun Siswa')

@section('content')
    <div class="container py-4">
        <div class="account-card card shadow-sm mx-auto">
            <div class="card-body p-4">
                <h1 class="h4">Kartu Aktivasi Akun Siswa</h1>
                <p class="text-muted">
                    Berikan kartu ini kepada siswa atau orang tua secara langsung. Tautan berlaku
                    {{ config('auth.passwords.users.expire') }} menit dan hanya dapat digunakan sekali.
                </p>
                <dl class="row">
                    <dt class="col-sm-4">Nama</dt>
                    <dd class="col-sm-8">{{ $siswa->nama }}</dd>
                    <dt class="col-sm-4">Username / NIS</dt>
                    <dd class="col-sm-8">{{ $siswa->nis }}</dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8">{{ $user->email }}</dd>
                </dl>
                <p>Gunakan tautan berikut untuk membuat password dan mengaktifkan akun:</p>
                <p class="text-break"><a href="{{ $resetUrl }}" rel="noreferrer">{{ $resetUrl }}</a></p>
                <p class="small text-muted mb-0">
                    Jangan bagikan tautan ini kepada orang lain. Setelah password dibuat, login menggunakan NIS di atas.
                </p>
            </div>
        </div>
        <div class="text-center mt-3 no-print">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak Kartu
            </button>
        </div>
    </div>

    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            .account-card,
            .account-card * {
                visibility: visible;
            }

            .account-card {
                position: absolute;
                inset: 0;
                width: 100%;
                box-shadow: none !important;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
@endsection
