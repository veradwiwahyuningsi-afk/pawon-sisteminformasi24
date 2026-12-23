<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\LokasiPenyimpanan;
use App\Models\StokBahan;
use Illuminate\Database\Seeder;

/** Hanya nama bahan yang disebut narasumber. Takaran dan jumlah stok TIDAK diisi (tidak ada di sumber). */
class BahanWawancaraSeeder extends Seeder
{
    private const BELUM = 'belum dikonfirmasi';

    public function run(): void
    {
        $bahan = [
            // transkrip_wawancara_lengkap_umkm.pdf, pertanyaan komposisi pecel
            'Sayur-sayuran' => self::BELUM, 'Kacang' => self::BELUM, 'Gula Jawa' => self::BELUM,
            'Kencur' => self::BELUM, 'Lombok' => self::BELUM, 'Daun Jeruk' => self::BELUM,
            // Transkrip Perekaman_standar_20, bagian harga bahan pokok
            'Beras' => self::BELUM, 'Gula Pasir' => self::BELUM, 'Ayam Jawa' => 'ekor', 'Ayam Sayur' => 'kg',
        ];

        foreach ($bahan as $nama => $satuan) {
            $b = Bahan::withTrashed()->firstOrCreate(['nama' => $nama], ['satuan' => $satuan, 'stok_minimum' => 0]);

            foreach (LokasiPenyimpanan::all() as $lokasi) {
                StokBahan::firstOrCreate(['bahan_id' => $b->id, 'lokasi_id' => $lokasi->id], ['jumlah' => 0]);
            }
        }
    }
}
