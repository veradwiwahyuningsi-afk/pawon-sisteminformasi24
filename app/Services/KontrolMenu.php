<?php

namespace App\Services;

use App\Models\AkunPengguna;
use App\Models\Menu;
use App\Models\MenuCabang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
- «control» UC-01 Kelola Katalog Menu, UC-12 Tandai Menu Habis.
 *
- CATATAN RAG (wajib dibaca sebelum mengubah file ini):
- - Kolom yang dipakai di sini TERBATAS pada yang disebut eksplisit di prompt sesi ini:
-   menu(id, nama, kategori, varian, harga_min, harga_maks, deleted_at)
-   menu_cabang(id, menu_id, cabang_id, harga, tersedia, unique menu_id+cabang_id).
- - Daftar kategori ('Makanan', 'Minuman', 'Tambahan') BUKAN enum resmi yang ditemukan di
-   migrasi/model (model Menu tidak ada di lampiran sesi ini). Nilai ini diambil dari
-   referensi UI yang sudah berjalan di resources/views/livewire/catat-pesanan-screen.blade.php
-   baris 48 (@foreach (['Semua', 'Makanan', 'Minuman', 'Tambahan'] as $kat)). Jika pemilik
-   menambah kategori baru di kemudian hari, daftar Rule::in di bawah ini wajib disesuaikan.
- - Hak akses UC-01 per Matriks Hak Akses UML v26: Pemilik = Ya; Kasir = [KONFIRMASI G-12]
-   belum diputuskan pemilik. Karena itu seluruh method di bawah HANYA memanggil
-   pastikanHakAkses($akun, 'UC-01') dan tidak menambah pengecualian apa pun untuk Kasir.
-   "Saya tidak tahu" apakah app/Services/KontrolAkses.php sudah memiliki entri UC-01 pada
-   matriksnya: berkas itu tidak ada pada lampiran sesi ini (lihat laporan akhir).
 */
class KontrolMenu
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    /**
- UC-01 langkah simpan (pesan 10 Seq UC-01): membuat Menu baru beserta baris MenuCabang
- (harga per cabang, tersedia=true) untuk setiap cabang yang dipilih pada formulir.
     *
- @param  array{nama: string, kategori: string, varian?: array<int, string>|null, harga_min?: int|null, harga_maks?: int|null, harga_cabang: array<int, int>}  $data
-         harga_cabang: peta [cabang_id => harga] untuk cabang-cabang yang dipilih pemilik.
-         "Saya tidak tahu" apakah Seq UC-01 asli memperbolehkan memilih sebagian cabang
-         saja atau mewajibkan kedua cabang sekaligus — dokumen Seq Diagram tidak ada di
-         lampiran, sehingga di sini kedua kemungkinan (1 cabang atau lebih) diizinkan.
     *
- @see https://laravel.com/docs/13.x/validation
- @see https://laravel.com/docs/13.x/eloquent-relationships
- @see https://laravel.com/docs/13.x/database#database-transactions
     */
    public function simpanMenu(AkunPengguna $akun, array $data): Menu
    {
        $this->akses->pastikanHakAkses($akun, 'UC-01');

        $data = $this->validasiMenu($data, menambahCabang: true);

        return DB::transaction(function () use ($akun, $data) {
            $menu = Menu::create([
                'nama' => $data['nama'],
                'kategori' => $data['kategori'],
                'varian' => $data['varian'] ?? [],
                'harga_min' => $data['harga_min'] ?? null,
                'harga_maks' => $data['harga_maks'] ?? null,
            ]);

            foreach ($data['harga_cabang'] as $cabangId => $harga) {
                // Verifikasi setiap cabang yang dipilih benar-benar cabang yang sah untuk akun ini.
                $this->akses->pastikanCabang($akun, (int) $cabangId);

                MenuCabang::create([
                    'menu_id' => $menu->id,
                    'cabang_id' => (int) $cabangId,
                    'harga' => (int) $harga,
                    'tersedia' => true,
                ]);
            }

            return $menu->fresh();
        });
    }

    /**
- UC-01: memperbarui harga pada satu baris menu_cabang. lockForUpdate() mencegah race
- condition bila dua sesi pemilik menyunting harga cabang yang sama secara bersamaan.
     *
- @see https://laravel.com/docs/13.x/database#database-transactions
     */
    public function updateHarga(AkunPengguna $akun, int $cabangId, int $menuId, int $harga): MenuCabang
    {
        $this->akses->pastikanHakAkses($akun, 'UC-01');
        $this->akses->pastikanCabang($akun, $cabangId);

        Validator::make(['harga' => $harga], [
            'harga' => ['required', 'integer', 'min:1'],
        ], [
            'harga.min' => 'Harga harus lebih besar dari Rp0.',
        ])->validate();

        return DB::transaction(function () use ($cabangId, $menuId, $harga) {
            $baris = MenuCabang::query()
                ->where('cabang_id', $cabangId)
                ->where('menu_id', $menuId)
                ->lockForUpdate()
                ->firstOrFail();

            $baris->forceFill(['harga' => $harga])->save();

            return $baris;
        });
    }

    /**
- UC-01: memperbarui nama, kategori, varian, serta rentang harga_min/harga_maks.
- Hanya kunci yang benar-benar dikirim ($data) yang diperbarui ("jika diisi").
     */
    public function ubahMenu(AkunPengguna $akun, int $menuId, array $data): Menu
    {
        $this->akses->pastikanHakAkses($akun, 'UC-01');

        $data = $this->validasiMenu($data, menambahCabang: false, parsial: true);

        return DB::transaction(function () use ($menuId, $data) {
            $menu = Menu::query()->lockForUpdate()->findOrFail($menuId);

            $menu->forceFill(array_intersect_key(
                $data,
                array_flip(['nama', 'kategori', 'varian', 'harga_min', 'harga_maks'])
            ))->save();

            return $menu->fresh();
        });
    }

    /**
- UC-01: soft delete Menu agar riwayat item_pesanan lama (relasi menu_id pada tabel
- item_pesanan, bila ada) tetap utuh — sesuai kolom deleted_at yang sudah ditambahkan
- pada migrasi 2026_12_23_000001_tambah_arsitektur_sesi0.php.
     */
    public function hapusMenu(AkunPengguna $akun, int $menuId): void
    {
        $this->akses->pastikanHakAkses($akun, 'UC-01');

        DB::transaction(function () use ($menuId) {
            Menu::query()->findOrFail($menuId)->delete();
        });
    }

    /** UC-12: menandai menu tersedia atau habis pada satu cabang. */
    public function setKetersediaan(AkunPengguna $akun, int $cabangId, int $menuId, bool $tersedia): MenuCabang
    {
        $this->akses->pastikanHakAkses($akun, 'UC-12');
        $this->akses->pastikanCabang($akun, $cabangId);

        return DB::transaction(function () use ($cabangId, $menuId, $tersedia) {
            $baris = MenuCabang::query()
                ->where('cabang_id', $cabangId)
                ->where('menu_id', $menuId)
                ->lockForUpdate()
                ->firstOrFail();

            $baris->forceFill(['tersedia' => $tersedia])->save();

            return $baris;
        });
    }

    /**
- Validasi bersama simpanMenu/ubahMenu. Pola: lempar ValidationException agar Boundary
- (Livewire) menangkapnya dan memetakan ke addError() per kolom — pola yang sama dipakai
- KontrolPesanan::batalkan() (lihat app/Livewire/BatalkanPesananScreen.php baris 54-86
- yang menangkap ValidationException dari service dan memanggil $this->addError()).
     *
- @see https://laravel.com/docs/13.x/validation
     */
    private function validasiMenu(array $data, bool $menambahCabang, bool $parsial = false): array
    {
        $wajib = $parsial ? 'sometimes' : 'required';

        $aturan = [
            'nama' => [$wajib, 'string', 'min:1'],
            'kategori' => [$wajib, 'string', Rule::in(['Makanan', 'Minuman', 'Tambahan'])],
            'varian' => ['nullable', 'array'],
            'varian.*' => ['string', 'min:1'],
            'harga_min' => ['nullable', 'integer', 'min:1'],
            'harga_maks' => ['nullable', 'integer', 'min:1', 'gte:harga_min'],
        ];

        $pesan = [
            'nama.required' => 'Nama menu wajib diisi.',
            'nama.min' => 'Nama menu wajib diisi.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'kategori.in' => 'Kategori tidak valid. Pilih salah satu: Makanan, Minuman, Tambahan.',
            'harga_maks.gte' => 'Harga maksimum tidak boleh lebih kecil dari harga minimum.',
        ];

        if ($menambahCabang) {
            $aturan['harga_cabang'] = ['required', 'array', 'min:1'];
            $aturan['harga_cabang.*'] = ['required', 'integer', 'min:1'];
            $pesan['harga_cabang.required'] = 'Pilih minimal satu cabang beserta harganya.';
            $pesan['harga_cabang.*.min'] = 'Harga harus lebih besar dari Rp0.';
        }

        return Validator::make($data, $aturan, $pesan)->validate();
    }
}