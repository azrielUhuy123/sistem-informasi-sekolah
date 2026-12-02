<?php

return [
    'features' => [
        'operator.ppdb' => [
            'label' => 'Operasional PPDB',
            'roles' => [],
        ],
        'operator.academic' => [
            'label' => 'Administrasi Akademik Operator',
            'roles' => [],
        ],
        'operator.documents' => [
            'label' => 'Dokumen dan Surat Operator',
            'roles' => [],
        ],
        'guru.academic' => [
            'label' => 'Pembelajaran dan Akademik Guru',
            'roles' => [],
        ],
        'guru.extracurricular' => [
            'label' => 'Ekstrakurikuler Guru',
            'roles' => [],
        ],
        'siswa.elearning' => [
            'label' => 'E-learning Siswa',
            'roles' => ['siswa'],
        ],
        'siswa.academic' => [
            'label' => 'Jadwal, Nilai, dan Absensi Siswa',
            'roles' => ['siswa'],
        ],
        'siswa.extracurricular' => [
            'label' => 'Ekstrakurikuler Siswa',
            'roles' => ['siswa'],
        ],
        'siswa.documents' => [
            'label' => 'Dokumen Siswa',
            'roles' => ['siswa'],
        ],
        'siswa.letter' => [
            'label' => 'Nomor Surat Siswa',
            'roles' => ['siswa'],
        ],
        'superadmin.assignment' => [
            'label' => 'Penugasan Akademik',
            'roles' => ['superadmin'],
        ],
        'superadmin.approval' => [
            'label' => 'Approval dan Validasi',
            'roles' => ['superadmin'],
        ],
    ],
];
