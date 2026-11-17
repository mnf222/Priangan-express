<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal tidak meminta nomor telepon pengirim (hanya pelanggan, penerima, dan kurir),
 * jadi kolomnya dihapus dari tabel pakets.
 */
return new class extends Migration
{
    public function up(): void
{
    if (Schema::hasColumn('pakets', 'telepon_pengirim')) {
        Schema::table('pakets', function (Blueprint $table) {
            $table->dropColumn('telepon_pengirim');
        });
    }
}

public function down(): void
{
    if (! Schema::hasColumn('pakets', 'telepon_pengirim')) {
        Schema::table('pakets', function (Blueprint $table) {
            $table->string('telepon_pengirim')->nullable()->after('nama_pengirim');
        });
    }
}
};
