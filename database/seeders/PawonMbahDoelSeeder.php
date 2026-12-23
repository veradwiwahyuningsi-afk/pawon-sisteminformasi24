<?php

namespace Database\Seeders;

use App\Enums\PeranPengguna;
use App\Models\AkunPengguna;
use App\Models\Cabang;
use App\Models\LokasiPenyimpanan;
use App\Models\Menu;
use App\Models\MenuCabang;
use Illuminate\Database\Seeder;

class PawonMbahDoelSeeder extends Seeder
{
    public function run(): void
    {
        $utama = Cabang::updateOrCreate(['kode' => 'UTAMA'], ['nama' => 'Utama']);
        // [ASUMSI - PERLU KONFIRMASI PEMILIK] nama cabang Klaten vs Kelantan
        $klaten = Cabang::updateOrCreate(['kode' => 'KLATEN'], ['nama' => 'Klaten']);

        LokasiPenyimpanan::updateOrCreate(['kode' => 'RUMAH_PUSAT'], ['nama' => 'Rumah Pusat (rumah pemilik)']);
        LokasiPenyimpanan::updateOrCreate(['kode' => 'CABANG_UTAMA'], ['nama' => 'Cabang Utama', 'cabang_id' => $utama->id]);
        LokasiPenyimpanan::updateOrCreate(['kode' => 'CABANG_KLATEN'], ['nama' => 'Cabang Klaten', 'cabang_id' => $klaten->id]);

        // 11 menu menurut berkas sumber. Pajak 0, biaya layanan 0.
        // ASUMSI: seluruh menu tersedia di kedua cabang dengan harga sama (v23 meminta konfirmasi penempatan).
        $menu = [
            ['Soto', 'Makanan', 5000, null, null, null],
            ['Pecel', 'Makanan', 5000, null, null, null],
            // [ASUMSI - PERLU KONFIRMASI PEMILIK] default Rp6.000 vs wawancara Rp8.000-Rp11.000
            ['Paha', 'Tambahan', 6000, null, 5000, 11000],          // harga dinamis 5.000–11.000, default 6.000
            ['Telur', 'Tambahan', 3000, null, null, null],
            // [ASUMSI - PERLU KONFIRMASI PEMILIK] Rp1.000 vs Rp2.000
            ['Gorengan', 'Tambahan', 1000, ['Tempe', 'Tahu'], null, null],
            ['Es Teh', 'Minuman', 3000, null, null, null],
            ['Jeruk Anget', 'Minuman', 4000, null, null, null],
            ['Es Jeruk', 'Minuman', 5000, null, null, null],
            ['Es Lemon', 'Minuman', 5000, null, null, null],
            ['Wedang Woh', 'Minuman', 6000, null, null, null],
            // [ASUMSI - PERLU KONFIRMASI PEMILIK] Rp5.000 vs Rp6.000
            ['Susu', 'Minuman', 5000, ['Cokelat', 'Putih'], null, null],
        ];

        foreach ($menu as [$nama, $kategori, $harga, $varian, $min, $maks]) {
            $m = Menu::updateOrCreate(['nama' => $nama], [
                'kategori' => $kategori, 'varian' => $varian, 'harga_min' => $min, 'harga_maks' => $maks,
            ]);
            foreach ([$utama, $klaten] as $cabang) {
                MenuCabang::updateOrCreate(
                    ['menu_id' => $m->id, 'cabang_id' => $cabang->id],
                    ['harga' => $harga, 'tersedia' => true]
                );
            }
        }

        // 5 peran. ASUMSI: selain Pemilik, akun ditempatkan di Cabang Utama.
        $akun = [
            ['Pemilik', 'pemilik', PeranPengguna::Pemilik, null],
            ['Kasir', 'kasir', PeranPengguna::Kasir, $utama->id],
            ['Pelayan', 'pelayan', PeranPengguna::Pelayan, $utama->id],
            ['Helper Dapur', 'helper', PeranPengguna::HelperDapur, $utama->id],
            ['Koki', 'koki', PeranPengguna::Koki, $utama->id],
        ];

        foreach ($akun as [$nama, $username, $peran, $cabangId]) {
            AkunPengguna::updateOrCreate(['username' => $username], [
                'nama' => $nama, 'pin' => config('pawon.pin_awal'), 'peran' => $peran, 'aktif' => true, 'cabang_id' => $cabangId,
            ]);
        }
    }
}
