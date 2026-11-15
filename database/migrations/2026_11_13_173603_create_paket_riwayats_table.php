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
    Schema::create('paket_riwayats', function (Blueprint $table) {
        $table->id();
        $table->foreignId('paket_id')->constrained('pakets')->onDelete('cascade');
        $table->string('status');
        $table->text('keterangan')->nullable();
        $table->foreignId('user_id')->constrained('users'); // Siapa yg update
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paket_riwayats');
    }
};
