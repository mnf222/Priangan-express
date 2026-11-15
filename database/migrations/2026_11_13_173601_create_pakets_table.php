<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('pakets', function (Blueprint $table) {
        $table->id();
        $table->string('no_resi')->unique();
        $table->string('nama_pengirim');
        $table->string('telepon_pengirim');
        $table->string('nama_penerima');
        $table->string('telepon_penerima');
        $table->text('alamat_penerima');
        $table->string('zona_tujuan');
        $table->decimal('berat_kg', 8, 2);
        $table->integer('berat_tagih');
        $table->integer('total_ongkir');
        $table->enum('jenis_layanan', ['Reguler', 'Express']);
        $table->string('status')->default('Diterima Loket');
        $table->boolean('is_cod')->default(false);
        $table->integer('nilai_cod')->default(0);
        $table->foreignId('user_id')->constrained('users'); // Admin yg memproses
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pakets');
    }
};
