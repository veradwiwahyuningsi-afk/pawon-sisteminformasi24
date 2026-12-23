<?php

namespace Tests\Feature;

use App\Livewire\KatalogMenuScreen;
use App\Models\AkunPengguna;
use App\Models\Cabang;
use App\Models\Menu;
use App\Models\MenuCabang;
use App\Services\KontrolAkses;
use App\Services\KontrolMenu;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * UC-01 Kelola Katalog Menu — dipetakan ke Black Box UML v26: BB-01 (Pemilik berhasil)
 * dan BB-02 (aktor tidak berwenang ditolak 403).
 *
 * CATATAN RAG: app/Services/KontrolAkses.php tidak ada di lampiran sesi ini, sehingga uji
 * "pemanggilan langsung KontrolMenu" di bawah TIDAK mengasumsikan kelas exception yang
 * dilempar pastikanHakAkses() — melainkan merender exception apa pun yang ditangkap lewat
 * ExceptionHandler bawaan Laravel dan memastikan status HTTP-nya 403. Ini menghindari menebak
 * nama kelas exception yang tidak bisa dipastikan dari berkas terlampir.
 */
class KatalogMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
    }

    private function akun(string $username): AkunPengguna
    {
        return AkunPengguna::cariAkun($username);
    }

    private function idCabang(string $label): int
    {
        return Cabang::query()->get()->firstWhere('label', $label)->id;
    }

    public function test_bb01_pemilik_mengelola_katalog_tambah_update_harga_dan_hapus(): void
    {
        $pemilik = $this->akun('pemilik');
        $utama = $this->idCabang('Cabang Utama');
        $klaten = $this->idCabang('Cabang Klaten');

        // 1. Pemilik berhasil membuka /menu.
        $this->actingAs($pemilik)->get('/menu')->assertOk();

        // 2. Menambah menu baru dengan harga per cabang berbeda.
        Livewire::actingAs($pemilik)->test(KatalogMenuScreen::class)
            ->set('nama', 'Es Teh Spesial')
            ->call('pilihKategori', 'Minuman')
            ->set('hargaCabang.'.$utama, '8000')
            ->set('hargaCabang.'.$klaten, '7000')
            ->call('simpan')
            ->assertHasNoErrors()
            ->assertSee('Katalog tersimpan');

        $menuId = Menu::where('nama', 'Es Teh Spesial')->value('id');
        $this->assertNotNull($menuId);
        $this->assertDatabaseHas(MenuCabang::class, ['menu_id' => $menuId, 'cabang_id' => $utama, 'harga' => 8000, 'tersedia' => true]);
        $this->assertDatabaseHas(MenuCabang::class, ['menu_id' => $menuId, 'cabang_id' => $klaten, 'harga' => 7000, 'tersedia' => true]);

        // 3. Memperbarui harga di Cabang Utama tanpa merusak harga di Cabang Klaten.
        Livewire::actingAs($pemilik)->test(KatalogMenuScreen::class)
            ->set("hargaEditInput.{$utama}_{$menuId}", '9000')
            ->call('ubahHarga', $utama, $menuId)
            ->assertSee('Katalog tersimpan');

        $this->assertDatabaseHas(MenuCabang::class, ['menu_id' => $menuId, 'cabang_id' => $utama, 'harga' => 9000]);
        $this->assertDatabaseHas(MenuCabang::class, ['menu_id' => $menuId, 'cabang_id' => $klaten, 'harga' => 7000]);

        // 4. Soft delete menu: riwayat (menu_cabang, item_pesanan lama bila ada) tetap utuh.
        Livewire::actingAs($pemilik)->test(KatalogMenuScreen::class)
            ->call('hapus', $menuId)
            ->assertSee('Katalog tersimpan');

        $this->assertSoftDeleted('menu', ['id' => $menuId]);
        $this->assertDatabaseHas(MenuCabang::class, ['menu_id' => $menuId, 'cabang_id' => $utama]);
    }

    public function test_bb02_aktor_tidak_berwenang_ditolak_403(): void
    {
        $pelayan = $this->akun('pelayan');
        $helper = $this->akun('helper');
        $koki = $this->akun('koki');
        $kasir = $this->akun('kasir');

        foreach (['pelayan' => $pelayan, 'helper' => $helper, 'koki' => $koki, 'kasir' => $kasir] as $peran => $akun) {
            $this->assertFalse(
                app(KontrolAkses::class)->verifikasiHakAkses($akun, 'UC-01'),
                "Peran {$peran} seharusnya TIDAK memiliki hak akses UC-01 (hanya Pemilik; Kasir masih [KONFIRMASI G-12])."
            );

            // a. Lewat rute HTTP /menu.
            $this->actingAs($akun)->get('/menu')->assertForbidden();

            // b. Lewat pemanggilan langsung komponen Livewire (defense in depth).
            Livewire::actingAs($akun)->test(KatalogMenuScreen::class)->assertForbidden();

            // c. Lewat pemanggilan langsung KontrolMenu (defense in depth di lapisan Control).
            try {
                app(KontrolMenu::class)->simpanMenu($akun, [
                    'nama' => 'Percobaan Tidak Sah',
                    'kategori' => 'Makanan',
                    'harga_cabang' => [$this->idCabang('Cabang Utama') => 5000],
                ]);
                $this->fail("Peran {$peran} semestinya ditolak saat memanggil KontrolMenu::simpanMenu secara langsung.");
            } catch (\Throwable $e) {
                $response = app(ExceptionHandler::class)->render(request(), $e);
                $this->assertSame(403, $response->getStatusCode(), "Peran {$peran}: exception yang dilempar seharusnya merender status 403.");
            }
        }

        $this->assertDatabaseMissing('menu', ['nama' => 'Percobaan Tidak Sah']);
    }

    public function test_validasi_nama_kosong_kategori_tidak_valid_dan_harga_tidak_positif(): void
    {
        $pemilik = $this->akun('pemilik');
        $utama = $this->idCabang('Cabang Utama');

        // Nama kosong ditolak.
        Livewire::actingAs($pemilik)->test(KatalogMenuScreen::class)
            ->set('nama', '')
            ->set('hargaCabang.'.$utama, '5000')
            ->call('simpan')
            ->assertHasErrors(['nama']);

        // Kategori tidak valid ditolak (di luar Makanan/Minuman/Tambahan).
        $this->expectException(ValidationException::class);
        app(KontrolMenu::class)->simpanMenu($pemilik, [
            'nama' => 'Menu Uji Kategori',
            'kategori' => 'Kategori Asal',
            'harga_cabang' => [$utama => 5000],
        ]);
    }

    public function test_validasi_harga_cabang_dan_update_harga_tidak_boleh_nol_atau_negatif(): void
    {
        $pemilik = $this->akun('pemilik');
        $utama = $this->idCabang('Cabang Utama');

        // Harga per cabang <= 0 saat menambah menu ditolak.
        try {
            app(KontrolMenu::class)->simpanMenu($pemilik, [
                'nama' => 'Menu Uji Harga',
                'kategori' => 'Makanan',
                'harga_cabang' => [$utama => 0],
            ]);
            $this->fail('Harga 0 semestinya ditolak validasi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('harga_cabang.'.$utama, $e->errors());
        }
        $this->assertDatabaseMissing('menu', ['nama' => 'Menu Uji Harga']);

        // Menu sudah ada untuk menguji updateHarga langsung.
        $menu = app(KontrolMenu::class)->simpanMenu($pemilik, [
            'nama' => 'Menu Uji Harga Update',
            'kategori' => 'Makanan',
            'harga_cabang' => [$utama => 10000],
        ]);

        // updateHarga dengan nilai <= 0 ditolak, harga lama tidak berubah.
        try {
            app(KontrolMenu::class)->updateHarga($pemilik, $utama, $menu->id, -500);
            $this->fail('Harga negatif semestinya ditolak validasi pada updateHarga.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('harga', $e->errors());
        }
        $this->assertDatabaseHas(MenuCabang::class, ['menu_id' => $menu->id, 'cabang_id' => $utama, 'harga' => 10000]);
    }
}
