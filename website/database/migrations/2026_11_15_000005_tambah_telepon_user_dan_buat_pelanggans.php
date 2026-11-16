<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor telepon kurir (soal: telepon pelanggan, penerima, dan kurir divalidasi)
        Schema::table('users', function (Blueprint $table) {
            $table->string('telepon')->nullable()->after('kode_user');
        });

        Schema::create('pelanggans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('telepon')->nullable()->unique(); // format lokal 08xx; kunci penggabungan data ganda
            $table->text('alamat')->nullable();
            $table->string('kota')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggans');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('telepon');
        });
    }
};
