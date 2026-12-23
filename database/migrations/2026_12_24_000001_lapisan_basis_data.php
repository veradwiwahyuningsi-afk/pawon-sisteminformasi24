<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Constraint, index, view, function, procedure, dan trigger. Hanya MySQL/MariaDB. */
return new class extends Migration
{
    private const CEK = [
        'menu_cabang' => ['chk_menu_cabang_harga' => 'harga > 0'],
        'bahan' => ['chk_bahan_minimum' => 'stok_minimum >= 0'],
        'pesanan' => [
            'chk_pesanan_meja' => 'nomor_meja > 0',
            'chk_pesanan_posisi' => "posisi_meja IN ('Kanan','Kiri')",
        ],
        'item_pesanan' => [
            'chk_item_jumlah' => 'jumlah > 0',
            'chk_item_subtotal' => 'subtotal = harga_satuan * jumlah',
        ],
        'transaksi' => [
            'chk_transaksi_metode' => "metode_bayar IN ('Tunai','QRIS')",
            'chk_transaksi_kembalian' => 'nominal_diterima >= total_nett AND kembalian = nominal_diterima - total_nett',
        ],
    ];

    private const VIEW = [
        // JOIN tiga tabel
        'v_katalog_menu' => 'SELECT c.nama AS cabang, m.nama AS menu, m.kategori, mc.harga,
                IF(mc.tersedia = 1, "Tersedia", "Habis") AS status
            FROM menu_cabang mc JOIN menu m ON m.id = mc.menu_id JOIN cabang c ON c.id = mc.cabang_id
            WHERE m.deleted_at IS NULL',
        // Agregasi + fungsi tanggal dan matematika
        'v_rekap_omzet_harian' => "SELECT t.cabang_id, DATE(t.waktu_bayar) AS tanggal, COUNT(*) AS jumlah_transaksi,
                SUM(t.total_nett) AS omzet, ROUND(AVG(t.total_nett)) AS rata_rata,
                MIN(t.total_nett) AS terkecil, MAX(t.total_nett) AS terbesar
            FROM transaksi t JOIN pesanan p ON p.id = t.pesanan_id
            WHERE p.status = 'Lunas' GROUP BY t.cabang_id, DATE(t.waktu_bayar)",
        // Subquery + window function
        'v_menu_terlaris' => "SELECT x.cabang_id, x.menu, x.porsi, x.pendapatan,
                RANK() OVER (PARTITION BY x.cabang_id ORDER BY x.porsi DESC) AS peringkat
            FROM (SELECT p.cabang_id, m.nama AS menu, SUM(i.jumlah) AS porsi, SUM(i.subtotal) AS pendapatan
                  FROM item_pesanan i JOIN pesanan p ON p.id = i.pesanan_id JOIN menu m ON m.id = i.menu_id
                  WHERE p.status = 'Lunas' GROUP BY p.cabang_id, m.id, m.nama) x",
        // LEFT JOIN + fungsi logika (CASE, COALESCE)
        'v_status_stok' => "SELECT b.nama AS bahan, b.satuan, l.nama AS lokasi, COALESCE(s.jumlah, 0) AS jumlah, b.stok_minimum,
                CASE WHEN COALESCE(s.jumlah, 0) <= 0 THEN 'Kosong'
                     WHEN s.jumlah <= b.stok_minimum THEN 'Di bawah minimum'
                     ELSE 'Mencukupi' END AS status
            FROM bahan b CROSS JOIN lokasi_penyimpanan l
            LEFT JOIN stok_bahan s ON s.bahan_id = b.id AND s.lokasi_id = l.id
            WHERE b.deleted_at IS NULL",
    ];

    public function up(): void
    {
        if (! $this->mysql()) {
            return;
        }

        foreach (self::CEK as $tabel => $daftar) {
            foreach ($daftar as $nama => $syarat) {
                DB::statement("ALTER TABLE {$tabel} ADD CONSTRAINT {$nama} CHECK ({$syarat})");
            }
        }

        // Indeks dibiarkan saat rollback karena dipakai FOREIGN KEY.
        if (! Schema::hasIndex('pesanan', 'idx_pesanan_cabang_status')) {
            DB::statement('CREATE INDEX idx_pesanan_cabang_status ON pesanan (cabang_id, status)');
        }
        // Indeks dibiarkan saat rollback karena dipakai FOREIGN KEY.
        if (! Schema::hasIndex('mutasi_stok', 'idx_mutasi_bahan_waktu')) {
            DB::statement('CREATE INDEX idx_mutasi_bahan_waktu ON mutasi_stok (bahan_id, created_at)');
        }

        foreach (self::VIEW as $nama => $sql) {
            DB::statement("CREATE OR REPLACE VIEW {$nama} AS {$sql}");
        }

        DB::unprepared('DROP FUNCTION IF EXISTS fn_kembalian');
        DB::unprepared('CREATE FUNCTION fn_kembalian(total BIGINT, bayar BIGINT) RETURNS BIGINT DETERMINISTIC NO SQL
            RETURN IF(bayar >= total, bayar - total, NULL)');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_omzet');
        DB::unprepared('CREATE PROCEDURE sp_rekap_omzet(IN p_cabang BIGINT, IN p_dari DATE, IN p_sampai DATE)
            SELECT tanggal, jumlah_transaksi, omzet, rata_rata FROM v_rekap_omzet_harian
            WHERE cabang_id = p_cabang AND tanggal BETWEEN p_dari AND p_sampai ORDER BY tanggal');

        DB::unprepared('DROP TRIGGER IF EXISTS tr_mutasi_stok_konsisten');
        DB::unprepared("CREATE TRIGGER tr_mutasi_stok_konsisten BEFORE INSERT ON mutasi_stok FOR EACH ROW
            BEGIN
                IF ABS(NEW.stok_sebelum + IF(NEW.jenis = 'TRANSFER', -NEW.jumlah_perubahan, NEW.jumlah_perubahan) - NEW.stok_sesudah) > 0.001 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mutasi stok tidak konsisten';
                END IF;
            END");
    }

    public function down(): void
    {
        if (! $this->mysql()) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS tr_mutasi_stok_konsisten');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_omzet');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_kembalian');
        foreach (array_keys(self::VIEW) as $nama) {
            DB::statement("DROP VIEW IF EXISTS {$nama}");
        }
        foreach (self::CEK as $tabel => $daftar) {
            foreach (array_keys($daftar) as $nama) {
                DB::statement("ALTER TABLE {$tabel} DROP CONSTRAINT {$nama}");
            }
        }
    }

    private function mysql(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
};
