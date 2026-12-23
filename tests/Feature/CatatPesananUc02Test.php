<?php

namespace Tests\Feature;

use App\Livewire\CatatPesananScreen;
use App\Models\AkunPengguna;
use App\Models\Menu;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** UC-02: BB-03, BB-04, dan hak akses. */
class CatatPesananUc02Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
    }

    public function test_nomor_meja_kosong_menampilkan_galat_uml(): void
    {
        Livewire::actingAs(AkunPengguna::cariAkun('pelayan'))->test(CatatPesananScreen::class)
            ->call('tambahItem', Menu::where('nama', 'Pecel')->value('id'))
            ->call('kirimPesanan')
            ->assertHasErrors(['nomor_meja'])
            ->assertSee('Nomor meja wajib diisi')
            ->assertDontSee('dan harus lebih dari 0');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_pesanan_terkirim_menampilkan_rincian(): void
    {
        $pecel = Menu::where('nama', 'Pecel')->value('id');

        Livewire::actingAs(AkunPengguna::cariAkun('pelayan'))->test(CatatPesananScreen::class)
            ->set('nomorMeja', '5')
            ->call('tambahItem', $pecel)
            ->call('tambahItem', $pecel)
            ->call('kirimPesanan')
            ->assertHasNoErrors()
            ->assertSee('Pesanan terkirim ke dapur')
            ->assertSee('Pecel × 2')
            ->assertSee('Total (tanpa pajak dan biaya layanan)')
            ->assertSee('CATAT PESANAN BARU')
            ->assertDontSee('pajak 0%');

        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_koki_ditolak(): void
    {
        Livewire::actingAs(AkunPengguna::cariAkun('koki'))->test(CatatPesananScreen::class)
            ->assertForbidden();
    }
}
