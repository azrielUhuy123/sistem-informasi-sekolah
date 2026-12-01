<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $completedGanjilIds = DB::table('tahun_ajaran as ganjil')
            ->join('tahun_ajaran as genap', function ($join) {
                $join->on('genap.tahun', '=', 'ganjil.tahun')
                    ->where('genap.semester', '=', 'Genap')
                    ->where('genap.status', '=', 'aktif');
            })
            ->where('ganjil.semester', 'Ganjil')
            ->where('ganjil.status', 'aktif')
            ->whereNotNull('ganjil.tanggal_akhir')
            ->whereNotNull('genap.tanggal_mulai')
            ->whereColumn('genap.tanggal_mulai', '>=', 'ganjil.tanggal_akhir')
            ->pluck('ganjil.id');

        if ($completedGanjilIds->isNotEmpty()) {
            DB::table('tahun_ajaran')
                ->whereIn('id', $completedGanjilIds)
                ->update(['status' => 'selesai']);
        }
    }

    public function down(): void
    {
        // Keep the corrected lifecycle statuses when rolling back this data migration.
    }
};
