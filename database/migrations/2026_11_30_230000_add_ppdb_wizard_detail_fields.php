<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppdb_pendaftar', function (Blueprint $table) {
            if (!Schema::hasColumn('ppdb_pendaftar', 'dusun')) {
                $table->string('dusun', 100)->nullable();
            }
            if (!Schema::hasColumn('ppdb_pendaftar', 'kode_pos')) {
                $table->string('kode_pos', 5)->nullable();
            }
            if (!Schema::hasColumn('ppdb_pendaftar', 'lingkar_kepala')) {
                $table->decimal('lingkar_kepala', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('ppdb_pendaftar', 'jarak_sekolah')) {
                $table->string('jarak_sekolah', 30)->nullable();
            }
            if (!Schema::hasColumn('ppdb_pendaftar', 'jarak_km')) {
                $table->decimal('jarak_km', 6, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ppdb_pendaftar', function (Blueprint $table) {
            $columns = ['dusun', 'kode_pos', 'lingkar_kepala', 'jarak_sekolah', 'jarak_km'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('ppdb_pendaftar', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
