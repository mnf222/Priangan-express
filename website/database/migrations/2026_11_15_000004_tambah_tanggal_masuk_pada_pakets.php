<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pakets', function (Blueprint $table) {
            // Tanggal masuk untuk laporan (butir 9). Data CSV: diisi dari kolom tanggal_terima.
            $table->date('tanggal_masuk')->nullable()->after('perlu_verifikasi')->index();
        });

        DB::statement('UPDATE pakets SET tanggal_masuk = DATE(created_at) WHERE tanggal_masuk IS NULL');
    }

    public function down(): void
    {
        Schema::table('pakets', function (Blueprint $table) {
            $table->dropIndex(['tanggal_masuk']);
            $table->dropColumn('tanggal_masuk');
        });
    }
};
