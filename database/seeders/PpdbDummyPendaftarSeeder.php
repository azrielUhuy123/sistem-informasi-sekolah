<?php

namespace Database\Seeders;

use App\Models\PpdbPendaftar;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use RuntimeException;

class PpdbDummyPendaftarSeeder extends Seeder
{
    private const APPLICANTS = [
        ['nama' => 'Alya Nirmala Putri', 'jenis_kelamin' => 'P'],
        ['nama' => 'Bima Ardhana Putra', 'jenis_kelamin' => 'L'],
        ['nama' => 'Citra Maharani', 'jenis_kelamin' => 'P'],
        ['nama' => 'Daffa Pratama', 'jenis_kelamin' => 'L'],
        ['nama' => 'Eka Safitri', 'jenis_kelamin' => 'P'],
        ['nama' => 'Farhan Wicaksana', 'jenis_kelamin' => 'L'],
        ['nama' => 'Gita Permatasari', 'jenis_kelamin' => 'P'],
        ['nama' => 'Hafiz Ramadhan', 'jenis_kelamin' => 'L'],
        ['nama' => 'Intan Puspita', 'jenis_kelamin' => 'P'],
        ['nama' => 'Jovan Mahendra', 'jenis_kelamin' => 'L'],
    ];

    private const VERIFICATION_APPLICANTS = [
        ['nama' => 'Kirana Ayuningtyas', 'jenis_kelamin' => 'P'],
        ['nama' => 'Luthfi Adinata', 'jenis_kelamin' => 'L'],
        ['nama' => 'Maya Kusumawardani', 'jenis_kelamin' => 'P'],
        ['nama' => 'Naufal Prakoso', 'jenis_kelamin' => 'L'],
        ['nama' => 'Oline Rahmadani', 'jenis_kelamin' => 'P'],
        ['nama' => 'Pandu Wiratama', 'jenis_kelamin' => 'L'],
        ['nama' => 'Qanita Larasati', 'jenis_kelamin' => 'P'],
        ['nama' => 'Rafi Alamsyah', 'jenis_kelamin' => 'L'],
        ['nama' => 'Salsabila Pertiwi', 'jenis_kelamin' => 'P'],
        ['nama' => 'Tegar Baskara', 'jenis_kelamin' => 'L'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'PpdbDummyPendaftarSeeder hanya boleh dijalankan pada lingkungan local atau testing.'
            );
        }

        $tahunAjaran = TahunAjaran::query()
            ->where('status', 'aktif')
            ->orderByDesc('id')
            ->first();

        if (! $tahunAjaran) {
            throw new RuntimeException(
                'Tidak ada tahun ajaran aktif. Aktifkan tahun ajaran sebelum menjalankan seeder PPDB dummy.'
            );
        }

        $groups = [
            ['applicants' => self::APPLICANTS, 'status' => 'ditolak'],
            ['applicants' => self::VERIFICATION_APPLICANTS, 'status' => 'verifikasi'],
        ];

        $sequence = 0;
        foreach ($groups as $group) {
            foreach ($group['applicants'] as $applicant) {
                $sequence++;
                $identifier = sprintf('%04d', $sequence);

                PpdbPendaftar::query()->updateOrCreate(
                    ['no_pendaftaran' => "PPDB-DUMMY-{$tahunAjaran->id}-{$identifier}"],
                    [
                        'tanggal_pendaftaran' => now()->subDays($sequence)->toDateString(),
                        'status' => $group['status'],
                        'catatan_verifikasi' => $group['status'] === 'verifikasi'
                            ? 'Data simulasi; menunggu verifikasi berkas.'
                            : 'Data simulasi; pendaftar belum diterima.',
                        'tahun_ajaran_id' => $tahunAjaran->id,
                        'nama' => $applicant['nama'],
                        'jenis_kelamin' => $applicant['jenis_kelamin'],
                        'nomor_kk' => "999999999999{$identifier}",
                        'tempat_lahir' => 'Kota Contoh',
                        'tanggal_lahir' => sprintf('2018-%02d-%02d', ($sequence % 12) + 1, ($sequence % 27) + 1),
                        'agama' => 'Islam',
                        'kewarganegaraan' => 'Indonesia',
                        'nik' => "99999999{$identifier}0001",
                        'alamat' => 'Alamat fiktif untuk data simulasi PPDB.',
                        'desa' => 'Desa Contoh',
                        'kecamatan' => 'Kecamatan Contoh',
                        'kabupaten' => 'Kabupaten Contoh',
                        'provinsi' => 'Provinsi Contoh',
                        'email' => "ppdb-dummy-{$identifier}@example.test",
                        'nomor_hp' => sprintf('08000000%04d', $sequence),
                    ]
                );
            }
        }
    }
}
