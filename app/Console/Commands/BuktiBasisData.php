<?php

namespace App\Console\Commands;

use App\Enums\{MetodeBayar, PosisiMeja};
use App\Models\{AkunPengguna, Menu};
use App\Services\{KontrolPembayaran, KontrolPesanan};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class BuktiBasisData extends Command
{
    protected $signature = 'pawon:bukti';

    protected $description = 'Menampilkan bukti penerapan basis data (MySQL). Data uji dibatalkan dengan ROLLBACK.';

    public function handle(): int
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Perintah ini hanya untuk MySQL/MariaDB.');

            return self::FAILURE;
        }

        $this->q('Versi server', 'SELECT VERSION() AS versi, DATABASE() AS basis_data');

        $this->info("\n== 10 data utama: jumlah baris tersimpan");
        $tabel = ['cabang', 'lokasi_penyimpanan', 'akun_pengguna', 'menu', 'menu_cabang', 'bahan', 'stok_bahan', 'pesanan', 'item_pesanan', 'transaksi'];
        $this->table(['Tabel', 'Baris'], array_map(fn ($t) => [$t, DB::table($t)->count()], $tabel));

        $this->q('Relasi (FOREIGN KEY)', 'SELECT TABLE_NAME AS tabel, COLUMN_NAME AS kolom, REFERENCED_TABLE_NAME AS rujukan
            FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY 1, 2');
        $this->q('CHECK constraint', "SELECT CONSTRAINT_NAME AS nama FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'CHECK' AND CONSTRAINT_NAME LIKE 'chk\\_%' ORDER BY 1");
        $this->q('View, function, procedure, trigger', "SELECT TABLE_NAME AS nama, 'VIEW' AS jenis FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()
            UNION SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()
            UNION SELECT TRIGGER_NAME, 'TRIGGER' FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()");

        $this->q('JOIN: katalog menu', 'SELECT * FROM v_katalog_menu ORDER BY cabang, kategori, menu LIMIT 11');
        $this->q('GROUP BY, HAVING, fungsi agregat', 'SELECT kategori, COUNT(DISTINCT m.id) AS jumlah_menu, MIN(mc.harga) AS termurah, MAX(mc.harga) AS termahal
            FROM menu m JOIN menu_cabang mc ON mc.menu_id = m.id GROUP BY kategori HAVING COUNT(DISTINCT m.id) > 1');
        $this->q('Subquery: menu di atas harga rata-rata', 'SELECT DISTINCT m.nama, mc.harga FROM menu m JOIN menu_cabang mc ON mc.menu_id = m.id
            WHERE mc.harga > (SELECT AVG(harga) FROM menu_cabang) ORDER BY mc.harga DESC');
        $this->q('Fungsi teks dan matematika', "SELECT UPPER(nama) AS menu, CHAR_LENGTH(nama) AS panjang, CONCAT('Rp', FORMAT(mc.harga, 0, 'id_ID')) AS rupiah,
            ROUND(mc.harga / 3) AS dibulatkan, CEIL(mc.harga / 3) AS ke_atas, FLOOR(mc.harga / 3) AS ke_bawah, MOD(mc.harga, 3000) AS sisa
            FROM menu m JOIN menu_cabang mc ON mc.menu_id = m.id WHERE mc.cabang_id = (SELECT MIN(id) FROM cabang) ORDER BY m.id LIMIT 4");
        $this->q('Fungsi logika (CASE): stok bahan dari wawancara', 'SELECT bahan, satuan, lokasi, jumlah, status FROM v_status_stok LIMIT 6');

        $this->transaksiUji();
        $this->ujiConstraint();

        $this->info("\nSelesai. Semua data uji sudah dibatalkan (ROLLBACK).");

        return self::SUCCESS;
    }

    /** Menjalankan UC-02 dan UC-06 dengan DATA UJI, lalu ROLLBACK. */
    private function transaksiUji(): void
    {
        $pelayan = AkunPengguna::cariAkun('pelayan');
        $kasir = AkunPengguna::cariAkun('kasir');
        $soto = Menu::where('nama', 'Soto')->value('id');

        DB::beginTransaction();
        try {
            $pesanan = app(KontrolPesanan::class)->buatPesanan($pelayan, $pelayan->cabang_id, 5, PosisiMeja::Kanan, [['menu_id' => $soto, 'jumlah' => 2]]);
            app(KontrolPembayaran::class)->catat($kasir, $pesanan->id, MetodeBayar::Tunai, 20000);

            $this->warn("\nDATA UJI (bukan data warung): 2 Soto, tunai Rp20.000");
            $this->q('VIEW rekap omzet (di dalam transaksi)', 'SELECT * FROM v_rekap_omzet_harian WHERE tanggal = CURDATE() OR tanggal = ?', [now()->toDateString()]);
            $this->q('Window function RANK', 'SELECT * FROM v_menu_terlaris');
            $this->q('Stored procedure', 'CALL sp_rekap_omzet(?, ?, ?)', [$pelayan->cabang_id, now()->subDay()->toDateString(), now()->addDay()->toDateString()]);
            $this->q('Stored function', 'SELECT fn_kembalian(10000, 20000) AS kembalian');
        } finally {
            DB::rollBack();
        }

        $this->q('ROLLBACK: baris setelah dibatalkan', 'SELECT (SELECT COUNT(*) FROM pesanan) AS pesanan, (SELECT COUNT(*) FROM transaksi) AS transaksi');
    }

    private function ujiConstraint(): void
    {
        $this->info("\n== Integritas data: perintah salah harus DITOLAK");
        $uji = [
            'CHECK harga 0' => 'UPDATE menu_cabang SET harga = 0 LIMIT 1',
            'FOREIGN KEY' => 'INSERT INTO menu_cabang (menu_id, cabang_id, harga) VALUES (999999, 999999, 1000)',
            'UNIQUE username' => "INSERT INTO akun_pengguna (nama, username, pin, peran) VALUES ('x', 'pemilik', 'x', 'Kasir')",
            'TRIGGER mutasi' => "INSERT INTO mutasi_stok (bahan_id, jenis, jumlah_perubahan, stok_sebelum, stok_sesudah, dicatat_oleh)
                SELECT b.id, 'MASUK', 5, 0, 99, a.id FROM bahan b, akun_pengguna a LIMIT 1",
        ];
        foreach ($uji as $nama => $sql) {
            DB::beginTransaction();
            try {
                DB::statement($sql);
                $this->error("{$nama}: DITERIMA (tidak sesuai harapan)");
            } catch (Throwable $e) {
                $this->line("{$nama}: DITOLAK -> ".mb_strimwidth($e->getPrevious()?->getMessage() ?? $e->getMessage(), 0, 110, '...'));
            } finally {
                DB::rollBack();
            }
        }
    }

    private function q(string $judul, string $sql, array $isi = []): void
    {
        $this->info("\n== {$judul}");
        $baris = array_map(fn ($r) => (array) $r, DB::select($sql, $isi));
        $baris ? $this->table(array_keys($baris[0]), $baris) : $this->line('(tidak ada baris)');
    }
}
