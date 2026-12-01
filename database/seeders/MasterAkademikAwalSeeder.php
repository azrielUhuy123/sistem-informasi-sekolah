<?php

namespace Database\Seeders;

use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class MasterAkademikAwalSeeder extends Seeder
{
    public function run(): void
    {
        TahunAjaran::updateOrCreate(
            [
                'tahun' => '2026/2027',
                'semester' => 'Ganjil',
            ],
            [
                'status' => 'aktif',
            ]
        );

        $this->call(KelasMasterSeeder::class);

        foreach (['I', 'II', 'III', 'IV', 'V', 'VI'] as $index => $tingkat) {
            $angkatan = Angkatan::firstOrCreate([
                'tahun' => 2026 - $index,
            ]);
            $kelasMaster = KelasMaster::where('tingkat', $tingkat)->firstOrFail();

            $kelasGrup = KelasGrup::firstOrCreate([
                'angkatan_id' => $angkatan->id,
                'kelas_master_id' => $kelasMaster->id,
            ]);

            foreach (['A', 'B', 'C', 'D'] as $kodeRombel) {
                Kelas::withTrashed()->firstOrCreate([
                    'kelas_grup_id' => $kelasGrup->id,
                    'nama_kelas' => $tingkat . $kodeRombel,
                ]);
            }
        }
    }
}