<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cabang', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();   // UTAMA | KLATEN  [ASUMSI - PERLU KONFIRMASI PEMILIK] ejaan Klaten vs Kelantan
            $t->string('nama');             // Utama | Klaten (UML: namaCabang)
            $t->timestamps();
        });

        // UML v26 (K-04): stok terpusat di rumah pemilik + dua cabang.
        Schema::create('lokasi_penyimpanan', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();   // RUMAH_PUSAT | CABANG_UTAMA | CABANG_KLATEN
            $t->string('nama');
            $t->string('alamat')->nullable();
            $t->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('akun_pengguna', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('username')->unique();
            $t->string('pin');              // hash (cast 'hashed')
            $t->string('peran');            // Pemilik | Kasir | Pelayan | Helper Dapur | Koki
            $t->boolean('aktif')->default(true);
            $t->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('menu', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('kategori');         // Makanan | Minuman | Tambahan
            $t->json('varian')->nullable(); // Gorengan: Tempe/Tahu; Susu: Cokelat/Putih
            $t->unsignedInteger('harga_min')->nullable();  // harga dinamis (Paha)
            $t->unsignedInteger('harga_maks')->nullable();
            $t->timestamps();
        });

        Schema::create('menu_cabang', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
            $t->foreignId('cabang_id')->constrained('cabang')->cascadeOnDelete();
            $t->unsignedInteger('harga');
            $t->boolean('tersedia')->default(true);
            $t->timestamps();
            $t->unique(['menu_id', 'cabang_id']);
        });

        Schema::create('bahan', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('satuan');
            $t->decimal('stok_minimum', 12, 3)->default(0);
            $t->timestamps();
        });

        Schema::create('stok_bahan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
            $t->foreignId('lokasi_id')->constrained('lokasi_penyimpanan')->cascadeOnDelete();
            $t->decimal('jumlah', 12, 3)->default(0);
            $t->timestamps();
            $t->unique(['bahan_id', 'lokasi_id']);
        });

        // Nilai status/peran/metode disimpan sebagai string; acuannya Backed Enum di app/Enums.
        Schema::create('pesanan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cabang_id')->constrained('cabang');
            $t->foreignId('dibuat_oleh')->constrained('akun_pengguna');
            $t->unsignedInteger('nomor_meja');
            $t->string('posisi_meja');
            $t->string('status')->default('Menunggu');
            $t->unsignedBigInteger('total_harga')->default(0);
            $t->dateTime('waktu_pesan')->useCurrent();
            $t->dateTime('waktu_siap')->nullable();
            $t->text('alasan_pembatalan')->nullable();
            $t->string('kondisi_masakan_batal')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']); // antrean dapur FIFO (UC-03)
        });

        Schema::create('item_pesanan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $t->foreignId('menu_id')->constrained('menu');
            $t->string('varian')->nullable();
            $t->unsignedInteger('jumlah');
            $t->unsignedInteger('harga_satuan'); // harga saat dipesan (snapshot)
            $t->unsignedBigInteger('subtotal');
            $t->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
            $t->foreignId('cabang_id')->constrained('cabang');
            $t->foreignId('kasir_id')->constrained('akun_pengguna');
            $t->string('metode_bayar');
            $t->unsignedBigInteger('total_nett'); // pajak 0, biaya layanan 0
            $t->unsignedBigInteger('nominal_diterima');
            $t->unsignedBigInteger('kembalian')->default(0);
            $t->dateTime('waktu_bayar')->useCurrent();
            $t->timestamps();
            $t->index(['cabang_id', 'waktu_bayar']);
        });

        // Fondasi Tahap 3 (belum dipakai service).
        Schema::create('mutasi_stok', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bahan_id')->constrained('bahan');
            $t->foreignId('lokasi_asal_id')->nullable()->constrained('lokasi_penyimpanan');
            $t->foreignId('lokasi_tujuan_id')->nullable()->constrained('lokasi_penyimpanan');
            $t->string('jenis');
            $t->decimal('jumlah_perubahan', 12, 3);
            $t->decimal('stok_sebelum', 12, 3);
            $t->decimal('stok_sesudah', 12, 3);
            $t->text('catatan')->nullable();
            $t->foreignId('dicatat_oleh')->constrained('akun_pengguna');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['mutasi_stok', 'transaksi', 'item_pesanan', 'pesanan', 'stok_bahan', 'bahan', 'menu_cabang', 'menu', 'akun_pengguna', 'lokasi_penyimpanan', 'cabang'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
