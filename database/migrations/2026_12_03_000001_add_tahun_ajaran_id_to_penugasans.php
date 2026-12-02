<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penugasans', function (Blueprint $table) {
            $table->foreignId('tahun_ajaran_id')
                ->nullable()
                ->constrained('tahun_ajaran')
                ->nullOnDelete();
        });

        $activeYearIds = DB::table('tahun_ajaran')
            ->where('status', 'aktif')
            ->orderBy('id')
            ->pluck('id');

        if ($activeYearIds->count() === 1) {
            DB::table('penugasans')
                ->where('status', 'active')
                ->whereNull('tahun_ajaran_id')
                ->update(['tahun_ajaran_id' => $activeYearIds->first()]);
        }
    }

    public function down(): void
    {
        Schema::table('penugasans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tahun_ajaran_id');
        });
    }
};
