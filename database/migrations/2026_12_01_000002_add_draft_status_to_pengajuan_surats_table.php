<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'pending',
                'disetujui',
                'ditolak',
            ])->default('pending')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengajuan_surats', 'status') &&
            DB::table('pengajuan_surats')->where('status', 'draft')->exists()) {
            throw new RuntimeException(
                'Cannot roll back pengajuan_surats.status while draft rows exist.'
            );
        }

        if (! Schema::hasColumn('pengajuan_surats', 'status')) {
            return;
        }

        Schema::table('pengajuan_surats', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'disetujui',
                'ditolak',
            ])->default('pending')->nullable(false)->change();
        });
    }
};
