<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RombelSiswaDemoSeeder extends Seeder
{
    private const STUDENTS_PER_ROMBEL = 5;

    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'RombelSiswaDemoSeeder hanya boleh dijalankan pada environment local atau testing.'
            );
        }

        $tahunAktif = TahunAjaran::current();
        if (!$tahunAktif) {
            throw new RuntimeException(
                'Tidak dapat membuat dataset siswa karena belum ada tahun ajaran aktif.'
            );
        }

        $rombels = Kelas::query()
            ->with(['kelasGrup.angkatan', 'kelasGrup.kelasMaster'])
            ->orderBy('id')
            ->get();

        if ($rombels->isEmpty()) {
            throw new RuntimeException(
                'Tidak ada rombel aktif untuk diisi dataset siswa.'
            );
        }

        DB::transaction(function () use ($rombels, $tahunAktif): void {
            foreach ($rombels as $rombel) {
                $kelasGrup = $rombel->kelasGrup;
                $angkatanId = $kelasGrup?->angkatan_id;
                if (!$kelasGrup || !$angkatanId || !$kelasGrup->kelasMaster) {
                    throw new RuntimeException(
                        "Rombel {$rombel->id} belum memiliki grup kelas, tingkat, atau angkatan yang valid."
                    );
                }

                for ($number = 1; $number <= self::STUDENTS_PER_ROMBEL; $number++) {
                    $name = sprintf(
                        'Siswa Demo Rombel %d %02d',
                        $rombel->id,
                        $number
                    );
                    $siswa = Siswa::withTrashed()
                        ->where('nama', $name)
                        ->first();

                    if ($siswa?->trashed()) {
                        throw new RuntimeException(
                            "Data demo {$name} sudah digunakan oleh siswa yang dinonaktifkan."
                        );
                    }

                    if (!$siswa) {
                        $siswa = Siswa::create([
                            'nama' => $name,
                            'jenis_kelamin' => $number % 2 === 0 ? 'P' : 'L',
                            'angkatan_id' => $angkatanId,
                        ]);
                    }

                    $activePlacement = PenempatanSiswa::query()
                        ->where('siswa_id', $siswa->id)
                        ->where('tahun_ajaran_id', $tahunAktif->id)
                        ->whereNull('tanggal_keluar')
                        ->first();

                    if (
                        $activePlacement
                        && (int) $activePlacement->kelas_id !== (int) $rombel->id
                    ) {
                        throw new RuntimeException(
                            "Siswa demo {$name} sudah ditempatkan pada rombel lain di tahun ajaran aktif."
                        );
                    }

                    if (!$activePlacement) {
                        PenempatanSiswa::create([
                            'siswa_id' => $siswa->id,
                            'kelas_id' => $rombel->id,
                            'tahun_ajaran_id' => $tahunAktif->id,
                            'tanggal_masuk' => now()->toDateString(),
                        ]);
                    }
                }
            }
        });
    }
}
