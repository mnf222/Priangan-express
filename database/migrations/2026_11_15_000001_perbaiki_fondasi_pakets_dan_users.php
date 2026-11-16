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
            $table->foreignId('kurir_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('jumlah_gagal')->default(0)->after('status');
            $table->unsignedInteger('tarif_per_kg')->default(0)->after('berat_tagih'); // tarif terkunci saat paket dibuat (butir 2)
            $table->unsignedInteger('biaya_cod')->default(0)->after('nilai_cod');       // 2% dari nilai COD, dibayar pengirim (butir 8)
            $table->timestamp('cod_disetor_at')->nullable()->after('biaya_cod');          // penanda setoran COD (butir 8)
            $table->foreignId('cod_disetor_oleh')->nullable()->after('cod_disetor_at')->constrained('users')->nullOnDelete();
            $table->boolean('perlu_verifikasi')->default(false)->after('cod_disetor_oleh'); // untuk impor CSV (butir 10)

            $table->index('status');
            $table->index('kurir_id');
            $table->index('created_at');
        });

        Schema::table('pakets', function (Blueprint $table) {
            $table->string('status')->default('Diterima')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('aktif')->default(true)->after('peran');
            $table->boolean('wajib_ganti_password')->default(false)->change();
        });

        // Rapikan data lama
        DB::table('pakets')->where('status', 'Diterima Loket')->update(['status' => 'Diterima']);
        DB::table('paket_riwayats')->where('status', 'Diterima Loket')->update(['status' => 'Diterima']);

        // Isi tarif_per_kg paket lama dari ongkir yang sudah tersimpan
        DB::statement("UPDATE pakets
            SET tarif_per_kg = ROUND(IF(jenis_layanan = 'Express', total_ongkir / 1.5, total_ongkir) / berat_tagih)
            WHERE berat_tagih > 0");

        // Hanya kurir yang wajib ganti password di login pertama
        DB::table('users')->where('peran', '!=', 'kurir')->update(['wajib_ganti_password' => false]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('aktif');
            $table->boolean('wajib_ganti_password')->default(true)->change();
        });

        Schema::table('pakets', function (Blueprint $table) {
            $table->string('status')->default('Diterima Loket')->change();
            $table->dropForeign(['kurir_id']);
            $table->dropForeign(['cod_disetor_oleh']);
            $table->dropIndex(['status']);
            $table->dropIndex(['kurir_id']);
            $table->dropIndex(['created_at']);
            $table->dropColumn([
                'kurir_id', 'jumlah_gagal', 'tarif_per_kg', 'biaya_cod',
                'cod_disetor_at', 'cod_disetor_oleh', 'perlu_verifikasi',
            ]);
        });
    }
};
