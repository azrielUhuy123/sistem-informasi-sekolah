<?php

namespace Tests\Feature;

use App\Models\Angkatan;
use App\Models\Kelas;
use App\Models\KelasGrup;
use App\Models\KelasMaster;
use App\Models\PenempatanSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Database\Seeders\RombelSiswaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RombelSiswaDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_five_synthetic_students_per_existing_rombel_idempotently(): void
    {
        $tahunAktif = TahunAjaran::create([
            'tahun' => '2026/2027',
            'semester' => 'Ganjil',
            'status' => 'aktif',
        ]);
        $angkatan = Angkatan::create(['tahun' => 2026]);
        $kelasMaster = KelasMaster::create(['tingkat' => 'I']);
        $kelasGrup = KelasGrup::create([
            'angkatan_id' => $angkatan->id,
            'kelas_master_id' => $kelasMaster->id,
        ]);
        $rombels = collect(['IA', 'IB', 'IC'])->map(fn ($namaKelas) => Kelas::create([
            'kelas_grup_id' => $kelasGrup->id,
            'nama_kelas' => $namaKelas,
        ]));

        $this->seed(RombelSiswaDemoSeeder::class);
        $this->seed(RombelSiswaDemoSeeder::class);

        $this->assertSame(15, Siswa::count());
        $this->assertSame(15, PenempatanSiswa::where('tahun_ajaran_id', $tahunAktif->id)->count());

        foreach ($rombels as $rombel) {
            $students = PenempatanSiswa::query()
                ->where('kelas_id', $rombel->id)
                ->where('tahun_ajaran_id', $tahunAktif->id)
                ->whereNull('tanggal_keluar')
                ->with('siswa')
                ->get();

            $this->assertCount(5, $students);
            foreach ($students as $placement) {
                $this->assertStringStartsWith('Siswa Demo ', $placement->siswa->nama);
                $this->assertMatchesRegularExpression('/^\d+$/', $placement->siswa->nis);
            }
        }
    }
}
