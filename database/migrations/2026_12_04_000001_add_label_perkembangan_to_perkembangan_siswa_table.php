<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perkembangan_siswa', function (Blueprint $table) {
            $table->string('label_perkembangan', 32)->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('perkembangan_siswa', function (Blueprint $table) {
            $table->dropColumn('label_perkembangan');
        });
    }
};
