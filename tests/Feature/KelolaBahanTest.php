<?php

namespace Tests\Feature;

use App\Livewire\KelolaBahanScreen;
use App\Models\AkunPengguna;
use App\Models\Bahan;
use App\Models\BahanMenu;
use App\Models\LokasiPenyimpanan;
use App\Models\Menu;
use App\Models\StokBahan;
use App\Services\KontrolBahan;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class KelolaBahanTest extends TestCase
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

    private function tambah(string $nama = 'Bahan Uji A'): Bahan
    {
        $this->actingAs($this->akun('pemilik'));

        return app(KontrolBahan::class)->simpanBahan($this->akun('pemilik'), ['nama' => $nama, 'satuan' => 'kg', 'stok_minimum' => 5]);
    }

    public function test_bb30_pemilik_menambah_dan_mengubah_bahan(): void
    {
        $layar = Livewire::actingAs($this->akun('pemilik'))->test(KelolaBahanScreen::class)
            ->set('nama', 'Bahan Uji A')->set('satuan', 'kg')->set('stokMinimum', '5')
            ->call('simpan')->assertHasNoErrors()->assertSee('Bahan Uji A');

        $bahan = Bahan::query()->where('nama', 'Bahan Uji A')->firstOrFail();
        $this->assertSame(LokasiPenyimpanan::count(), StokBahan::where('bahan_id', $bahan->id)->count());
        $this->assertGreaterThan(0, LokasiPenyimpanan::count());
        $this->assertEquals(0, StokBahan::where('bahan_id', $bahan->id)->sum('jumlah'));

        $layar->call('mulaiUbah', $bahan->id)->set('nama', 'Bahan Uji B')->set('stokMinimum', '7')
            ->call('simpan')->assertHasNoErrors();

        $this->assertSame('Bahan Uji B', $bahan->fresh()->nama);
        $this->assertEquals(7, $bahan->fresh()->stok_minimum);
    }

    public function test_bb31_validasi_nama_kosong_negatif_dan_duplikat(): void
    {
        $this->tambah();
        $jumlah = Bahan::count();
        $layar = Livewire::actingAs($this->akun('pemilik'))->test(KelolaBahanScreen::class);

        $layar->set('nama', '   ')->set('satuan', 'kg')->set('stokMinimum', '1')
            ->call('simpan')->assertHasErrors(['nama']);
        $layar->set('nama', 'Bahan Uji C')->set('stokMinimum', '-1')
            ->call('simpan')->assertHasErrors(['stok_minimum']);
        $layar->set('nama', '  BAHAN uji a ')->set('stokMinimum', '1')
            ->call('simpan')->assertHasErrors(['nama']);

        $this->assertSame($jumlah, Bahan::count());
    }

    public function test_bb31_non_pemilik_ditolak_403(): void
    {
        $kasir = $this->akun('kasir');
        $this->actingAs($kasir)->get('/bahan')->assertForbidden();
        Livewire::actingAs($kasir)->test(KelolaBahanScreen::class)->assertForbidden();

        try {
            app(KontrolBahan::class)->simpanBahan($kasir, ['nama' => 'X', 'satuan' => 'kg', 'stok_minimum' => 1]);
            $this->fail('Kasir seharusnya ditolak.');
        } catch (\Throwable $e) {
            $respons = app(ExceptionHandler::class)->render(request(), $e);
            $this->assertSame(403, $respons->getStatusCode());
        }
    }

    public function test_hapus_soft_delete_nama_tetap_terkunci_dan_laporan_stok_tetap_terbuka(): void
    {
        $bahan = $this->tambah();
        app(KontrolBahan::class)->hapusBahan($this->akun('pemilik'), $bahan->id);

        $this->assertSoftDeleted('bahan', ['id' => $bahan->id]);
        $this->assertTrue(app(KontrolBahan::class)->cekDuplikat('bahan uji a'));
        $this->actingAs($this->akun('pemilik'))->get('/stok/laporan')->assertOk();
    }

    public function test_komposisi_disimpan_diperbarui_unik_dan_dihitung(): void
    {
        // Angka di bawah adalah data uji, BUKAN takaran warung (G-21).
        $bahan = $this->tambah();
        $menuId = Menu::query()->value('id');
        $kontrol = app(KontrolBahan::class);

        $kontrol->aturKomposisiMenu($this->akun('pemilik'), $menuId, $bahan->id, 0.125);
        $kontrol->aturKomposisiMenu($this->akun('pemilik'), $menuId, $bahan->id, 0.250);

        $baris = BahanMenu::where('menu_id', $menuId)->where('bahan_id', $bahan->id)->get();
        $this->assertCount(1, $baris);
        $this->assertSame('1.000', $baris->first()->hitungKebutuhan(4));
    }

    public function test_bb31_takaran_nol_atau_negatif_ditolak(): void
    {
        $bahan = $this->tambah();
        $menuId = Menu::query()->value('id');

        foreach ([0.0, -1.0] as $takaran) {
            try {
                app(KontrolBahan::class)->aturKomposisiMenu($this->akun('pemilik'), $menuId, $bahan->id, $takaran);
                $this->fail('Takaran tidak valid seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('jumlah_per_porsi', $e->errors());
            }
        }

        $this->assertSame(0, BahanMenu::query()->where('bahan_id', $bahan->id)->count());
    }

    public function test_bb31_ubah_ke_nama_bahan_lain_ditolak(): void
    {
        $this->tambah('Bahan Uji A');
        $kedua = $this->tambah('Bahan Uji B');

        try {
            app(KontrolBahan::class)->ubahBahan($this->akun('pemilik'), $kedua->id, [
                'nama' => ' bahan UJI a ', 'satuan' => 'kg', 'stok_minimum' => 5,
            ]);
            $this->fail('Nama duplikat seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nama', $e->errors());
        }

        $this->assertSame('Bahan Uji B', $kedua->fresh()->nama);
    }
}
