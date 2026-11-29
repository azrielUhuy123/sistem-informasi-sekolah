<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pindahan_pendaftar', function (Blueprint $table) {
            $table->id();

            // Administrasi
            $table->string('no_pendaftaran')->unique();
            $table->date('tanggal_pendaftaran');
            $table->enum('status', ['pending', 'verifikasi', 'diterima', 'ditolak'])->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->cascadeOnDelete();

            // Registrasi Peserta Didik & Kelas Tujuan
            $table->enum('jenis_registrasi', ['01', '02', '03'])->default('02');
            $table->enum('tingkat_tujuan', ['I', 'II', 'III', 'IV', 'V', 'VI']);

            // Data Pribadi
            $table->string('nama');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('nomor_kk', 20);
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('nomor_akta')->nullable();
            $table->string('agama');
            $table->string('kewarganegaraan')->default('Indonesia');
            $table->string('nik', 20)->unique();

            // Alamat
            $table->text('alamat');
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('desa');
            $table->string('kecamatan');
            $table->string('kabupaten');
            $table->string('provinsi');

            // Data Asal Sekolah
            $table->string('jenis_pendidikan_asal', 50)->nullable();
            $table->string('nama_sekolah_asal', 150)->nullable();
            $table->string('nisn_sekolah_asal', 10)->nullable();

            // Kontak
            $table->string('nomor_hp', 20)->nullable();
            $table->string('email')->nullable();

            // Data Periodik
            $table->decimal('tinggi_badan', 5, 2)->nullable();
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->integer('anak_ke')->nullable();
            $table->integer('jumlah_saudara')->nullable();

            // Persyaratan Administrasi Siswa Pindahan (6 Dokumen)
            $table->string('surat_pindah')->nullable();
            $table->string('surat_keluar_dapodik')->nullable();
            $table->string('printout_nisn')->nullable();
            $table->string('raport')->nullable();
            $table->string('akta_lahir')->nullable();
            $table->string('kartu_keluarga')->nullable();

            // Daftar Ulang & Token
            $table->enum('status_daftar_ulang', ['belum', 'sudah'])->default('belum');
            $table->timestamp('tanggal_daftar_ulang')->nullable();
            $table->string('daftar_ulang_token_hash', 64)->nullable();
            $table->timestamp('daftar_ulang_token_expires_at')->nullable();
            $table->timestamp('daftar_ulang_token_used_at')->nullable();

            // Integrasi Akademik
            $table->foreignId('siswa_id')
                ->nullable()
                ->constrained('siswa')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindahan_pendaftar');
    }
};
