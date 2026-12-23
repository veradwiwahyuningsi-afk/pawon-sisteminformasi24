<?php
namespace Tests\Feature;

use App\Livewire\{BayarScreen, CatatPesananScreen, DapurScreen, KatalogScreen, OmzetScreen};
use App\Models\{AkunPengguna, Menu, Pesanan};
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AlurUtamaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
    }

    private function sebagai(string $u, string $layar)
    {
        return Livewire::actingAs(AkunPengguna::cariAkun($u))->test($layar);
    }

    public function test_pesan_masak_bayar_lalu_masuk_omzet(): void
    {
        $this->sebagai('pelayan', CatatPesananScreen::class)->set('nomorMeja', '3')
            ->call('tambahItem', Menu::where('nama', 'Soto')->value('id'))->call('kirimPesanan')->assertHasNoErrors();
        $id = Pesanan::value('id');
        $this->sebagai('koki', DapurScreen::class)->call('lanjut', $id)->call('lanjut', $id);
        $this->sebagai('kasir', BayarScreen::class)->set("diterima.$id", '1000')->call('bayar', $id, 'Tunai')->assertHasErrors('nominal_diterima');
        $this->sebagai('kasir', BayarScreen::class)->set("diterima.$id", '10000')->call('bayar', $id, 'Tunai')->assertSee('Kembalian '.\App\Support\Rupiah::format(5000));
        $this->sebagai('pemilik', OmzetScreen::class)->assertSee('1 transaksi hari ini')->assertSee(\App\Support\Rupiah::format(5000));
    }

    public function test_pemilik_menambah_menu_dan_validasi(): void
    {
        $this->sebagai('pemilik', KatalogScreen::class)->call('tambah')->assertHasErrors(['nama', 'harga'])
            ->set('nama', 'Menu Uji')->set('harga', '7000')->call('tambah')->assertSee('Menu Uji');
    }

    public function test_hak_akses_ditolak(): void
    {
        $this->sebagai('kasir', OmzetScreen::class)->assertForbidden();
        $this->sebagai('pelayan', BayarScreen::class)->assertForbidden();
        $this->sebagai('kasir', KatalogScreen::class)->assertForbidden();
    }

    public function test_semua_rute_terbuka_sesuai_peran(): void
    {
        foreach (['pemilik' => ['/menu', '/laporan/omzet'], 'pelayan' => ['/pesanan', '/antar'], 'kasir' => ['/pesanan', '/bayar'], 'koki' => ['/dapur']] as $u => $paths) {
            foreach ($paths as $p) {
                $this->actingAs(AkunPengguna::cariAkun($u))->get($p)->assertOk();
            }
        }
    }
}
