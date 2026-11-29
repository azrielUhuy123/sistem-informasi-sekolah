<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pindahan_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->cascadeOnDelete();
            $table->enum('semester', ['ganjil', 'genap'])->default('ganjil');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->integer('kuota')->default(0);
            $table->enum('status', ['dibuka', 'ditutup'])->default('ditutup');
            $table->timestamps();

            $table->unique(['tahun_ajaran_id', 'semester'], 'pindahan_settings_tahun_semester_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindahan_settings');
    }
};
