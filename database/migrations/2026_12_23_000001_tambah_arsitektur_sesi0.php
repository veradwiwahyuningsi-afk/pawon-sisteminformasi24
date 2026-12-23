<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keputusan desain basis data relasional (normalisasi many-to-many) untuk mewujudkan
        // aturan peran jamak di halaman 30 Kamus Aktor UML v26.
        // Tabel ini BUKAN tabel eksplisit di Class Diagram. Kolom akun_pengguna.peran dipertahankan.
        Schema::create('akun_peran', function (Blueprint $table) {
            $table->foreignId('akun_pengguna_id')->constrained('akun_pengguna');
            $table->string('peran');
            $table->primary(['akun_pengguna_id', 'peran']);
        });

        // Takaran resep sengaja tidak di-seed: G-21 belum dikonfirmasi pemilik.
        Schema::create('bahan_menu', function (Blueprint $table) {
            $table->foreignId('menu_id')->constrained('menu');
            $table->foreignId('bahan_id')->constrained('bahan');
            $table->decimal('jumlah_per_porsi', 12, 3);
            $table->unique(['menu_id', 'bahan_id']);
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dateTime('diantar_pada')->nullable();
            $table->foreignId('diantar_oleh')->nullable()->constrained('akun_pengguna');
        });

        Schema::table('bahan', function (Blueprint $table) {
            $table->unique('nama');
        });

        foreach (['menu', 'bahan', 'akun_pengguna'] as $nama) {
            Schema::table($nama, function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (['menu', 'bahan', 'akun_pengguna'] as $nama) {
            Schema::table($nama, function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        Schema::table('bahan', function (Blueprint $table) {
            $table->dropUnique(['nama']);
        });

        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diantar_oleh');
            $table->dropColumn('diantar_pada');
        });

        Schema::dropIfExists('bahan_menu');
        Schema::dropIfExists('akun_peran');
    }
};
