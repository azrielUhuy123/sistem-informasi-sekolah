<?php

namespace Tests\Feature;

use Database\Seeders\MataPelajaranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MataPelajaranSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_repeatable_and_preserves_unmanaged_subjects(): void
    {
        DB::table('mata_pelajaran')->insert([
            'kode_mapel' => 'BIND',
            'nama_mapel' => 'Nama lama',
            'fase' => 'C',
            'kategori' => 'inti',
            'is_wajib' => true,
            'jp_per_minggu' => 1,
        ]);
        DB::table('mata_pelajaran')->insert([
            'kode_mapel' => 'CUSTOM',
            'nama_mapel' => 'Mata Pelajaran Khusus',
        ]);

        $this->seed(MataPelajaranSeeder::class);
        $this->seed(MataPelajaranSeeder::class);

        $this->assertDatabaseHas('mata_pelajaran', [
            'kode_mapel' => 'BIND',
            'nama_mapel' => 'Bahasa Indonesia',
            'fase' => 'A',
            'jp_per_minggu' => 6,
        ]);
        $this->assertDatabaseHas('mata_pelajaran', [
            'kode_mapel' => 'CUSTOM',
            'nama_mapel' => 'Mata Pelajaran Khusus',
        ]);
        $this->assertSame(
            10,
            DB::table('mata_pelajaran')->whereIn('kode_mapel', [
                'BIND', 'MTK', 'PABP', 'PKN', 'IPAS', 'PJOK', 'SENI', 'BING', 'KKAI', 'MULOK',
            ])->count()
        );
    }
}
