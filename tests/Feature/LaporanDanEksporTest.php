<?php

namespace Tests\Feature;

use App\Enums\{KondisiMasakanBatal, MetodeBayar, PosisiMeja};
use App\Livewire\LaporanScreen;
use App\Models\{AkunPengguna, Menu};
use App\Services\{KontrolPembayaran, KontrolPesanan, KontrolRekap};
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanDanEksporTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
    }

    public function test_hanya_pesanan_lunas_yang_dihitung(): void
    {
        $pelayan = AkunPengguna::cariAkun('pelayan');
        $kasir = AkunPengguna::cariAkun('kasir');
        $item = [['menu_id' => Menu::where('nama', 'Soto')->value('id'), 'jumlah' => 2, 'varian' => null]];
        $pesan = fn (int $meja) => app(KontrolPesanan::class)->buatPesanan($pelayan, $pelayan->cabang_id, $meja, PosisiMeja::Kanan, $item);

        app(KontrolPembayaran::class)->catat($kasir, $pesan(1)->id, MetodeBayar::Tunai, 10000);
        app(KontrolPesanan::class)->batalkan($kasir, $pesan(2)->id, 'Uji batal', KondisiMasakanBatal::Dibuang);

        $rekap = app(KontrolRekap::class);
        $hari = now()->toDateString();
        $this->assertSame(10000, (int) $rekap->transaksi($pelayan->cabang_id, $hari, $hari)->sum('total_nett'));
        $this->assertSame(2, (int) $rekap->terlaris($pelayan->cabang_id, $hari, $hari)->first()->porsi);
    }

    public function test_pemilik_bisa_membuka_dan_pelayan_ditolak(): void
    {
        foreach (array_keys(LaporanScreen::UC) as $jenis) {
            Livewire::actingAs(AkunPengguna::cariAkun('pemilik'))->test(LaporanScreen::class, ['jenis' => $jenis])->assertOk();
            Livewire::actingAs(AkunPengguna::cariAkun('pelayan'))->test(LaporanScreen::class, ['jenis' => $jenis])->assertForbidden();
        }
    }

    public function test_tanggal_tidak_valid_tidak_menyebabkan_galat(): void
    {
        Livewire::actingAs(AkunPengguna::cariAkun('pemilik'))
            ->test(LaporanScreen::class, ['jenis' => 'omzet'])
            ->set('dari', 'bukan-tanggal')
            ->assertOk()
            ->assertSee('Tanggal tidak valid');
    }

    public function test_tanggal_terbalik_ditukar(): void
    {
        Livewire::actingAs(AkunPengguna::cariAkun('pemilik'))
            ->test(LaporanScreen::class, ['jenis' => 'omzet'])
            ->set('dari', '2026-12-31')->set('sampai', '2026-12-01')
            ->assertSee('Urutan ditukar')
            ->assertSet('dari', '2026-12-01');
    }

    public function test_belum_ada_transaksi_menampilkan_keadaan_kosong(): void
    {
        Livewire::actingAs(AkunPengguna::cariAkun('pemilik'))
            ->test(LaporanScreen::class, ['jenis' => 'riwayat'])
            ->assertSee('Belum ada transaksi');
    }
}
