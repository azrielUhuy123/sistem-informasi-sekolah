<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MataPelajaranSeeder extends Seeder
{
    public function run(): void
    {
        $mataPelajaran = [

            [
                'kode_mapel' => 'BIND',
                'nama_mapel' => 'Bahasa Indonesia',
                'fase' => 'A',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 6,
            ],

            [
                'kode_mapel' => 'MTK',
                'nama_mapel' => 'Matematika',
                'fase' => 'A',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 5,
            ],

            [
                'kode_mapel' => 'PABP',
                'nama_mapel' => 'Pendidikan Agama dan Budi Pekerti',
                'fase' => 'A',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 3,
            ],

            [
                'kode_mapel' => 'PKN',
                'nama_mapel' => 'Pendidikan Pancasila',
                'fase' => 'A',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 3,
            ],

            [
                'kode_mapel' => 'IPAS',
                'nama_mapel' => 'Ilmu Pengetahuan Alam dan Sosial',
                'fase' => 'B',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 4,
            ],

            [
                'kode_mapel' => 'PJOK',
                'nama_mapel' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'fase' => 'A',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 2,
            ],

            [
                'kode_mapel' => 'SENI',
                'nama_mapel' => 'Seni dan Budaya',
                'fase' => 'A',
                'kategori' => 'inti',
                'is_wajib' => true,
                'jp_per_minggu' => 2,
            ],

            [
                'kode_mapel' => 'BING',
                'nama_mapel' => 'Bahasa Inggris',
                'fase' => 'C',
                'kategori' => 'tambahan',
                'is_wajib' => false,
                'jp_per_minggu' => 2,
            ],

            [
                'kode_mapel' => 'KKAI',
                'nama_mapel' => 'Koding dan Kecerdasan Artifisial',
                'fase' => 'C',
                'kategori' => 'tambahan',
                'is_wajib' => false,
                'jp_per_minggu' => 2,
            ],

            [
                'kode_mapel' => 'MULOK',
                'nama_mapel' => 'Muatan Lokal',
                'fase' => 'A',
                'kategori' => 'muatan_lokal',
                'is_wajib' => false,
                'jp_per_minggu' => 2,
            ],

        ];

        foreach ($mataPelajaran as $mapel) {
            $kodeMapel = $mapel['kode_mapel'];
            unset($mapel['kode_mapel']);

            DB::table('mata_pelajaran')->updateOrInsert(
                ['kode_mapel' => $kodeMapel],
                $mapel
            );
        }
    }
}