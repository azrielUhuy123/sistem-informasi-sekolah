<?php

namespace Database\Seeders;

use App\Models\PpdbPendaftar;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use RuntimeException;

class PpdbDummyDaftarUlangMenungguKonfirmasiSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'PpdbDummyDaftarUlangMenungguKonfirmasiSeeder hanya boleh dijalankan pada lingkungan local atau testing.'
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

        $identifier = str_pad((string) $tahunAjaran->id, 4, '0', STR_PAD_LEFT);

        $noPendaftaran = "PPDB-DUMMY-UL-{$tahunAjaran->id}-001";
        $existing = PpdbPendaftar::query()
            ->where('no_pendaftaran', $noPendaftaran)
            ->first();
        $nik = $existing?->nik;

        if (! $nik) {
            do {
                $nik = (string) random_int(9000000000000000, 9999999999999999);
            } while (PpdbPendaftar::query()->where('nik', $nik)->exists());
        }

        PpdbPendaftar::query()->updateOrCreate(
            ['no_pendaftaran' => $noPendaftaran],
            [
                'tanggal_pendaftaran' => now()->toDateString(),
                'status' => 'diterima',
                'tahun_ajaran_id' => $tahunAjaran->id,
                'nama' => 'Nara Sekar Wulandari',
                'jenis_kelamin' => 'P',
                'nomor_kk' => "999999999999{$identifier}",
                'tempat_lahir' => 'Kota Contoh',
                'tanggal_lahir' => '2017-05-14',
                'agama' => 'Islam',
                'kewarganegaraan' => 'Indonesia',
                'nik' => $nik,
                'alamat' => 'Alamat fiktif untuk simulasi daftar ulang PPDB.',
                'desa' => 'Desa Contoh',
                'kecamatan' => 'Kecamatan Contoh',
                'kabupaten' => 'Kabupaten Contoh',
                'provinsi' => 'Provinsi Contoh',
                'email' => "ppdb-dummy-daftar-ulang-{$tahunAjaran->id}@example.test",
                'nomor_hp' => '080000000001',
                'status_daftar_ulang' => 'sudah',
                'tanggal_daftar_ulang' => now()->toDateString(),
                'siswa_id' => null,
            ]
        );

        $this->command?->info(
            "Data dummy daftar ulang menunggu konfirmasi dibuat untuk tahun ajaran {$tahunAjaran->tahun}."
        );
    }
}
