<?php

namespace Tests\Feature;

use App\Enums\KondisiMasakanBatal;
use App\Enums\MetodeBayar;
use App\Enums\PosisiMeja;
use App\Enums\StatusPesanan;
use App\Livewire\AntarMasakanScreen;
use App\Livewire\AntreanDapurScreen;
use App\Livewire\BatalkanPesananScreen;
use App\Livewire\BerandaScreen;
use App\Livewire\CatatPesananScreen;
use App\Livewire\HitungBayarScreen;
use App\Livewire\StatusMasakScreen;
use App\Models\AkunPengguna;
use App\Models\Menu;
use App\Models\MenuCabang;
use App\Models\Pesanan;
use App\Services\KontrolPesanan;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AlurTransaksiEndToEndTest extends TestCase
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

    public function test_alur_penuh_lintas_peran_dari_pesanan_hingga_omzet_beranda(): void
    {
        $pelayan = $this->akun('pelayan');
        $helper = $this->akun('helper');
        $koki = $this->akun('koki');
        $kasir = $this->akun('kasir');
        $pemilik = $this->akun('pemilik');

        $pecelId = Menu::where('nama', 'Pecel')->value('id');
        $gorenganId = Menu::where('nama', 'Gorengan')->value('id');
        $pahaId = Menu::where('nama', 'Paha')->value('id');
        $susuId = Menu::where('nama', 'Susu')->value('id');

        // Pesanan lebih lama (Meja 2 Kiri) untuk memastikan urutan ketat FIFO.
        $pesananLama = app(KontrolPesanan::class)->buatPesanan(
            $pelayan,
            $pelayan->cabang_id,
            2,
            PosisiMeja::Kiri,
            [['menu_id' => $pecelId, 'jumlah' => 1, 'varian' => null]]
        );
        $pesananLama->forceFill([
            'created_at' => now()->subMinutes(10),
            'waktu_pesan' => now()->subMinutes(10),
        ])->save();

        // 1. Pelayan mencatat pesanan Meja 5 Kanan (UC-02):
        //    2 Pecel (10.000) + 1 Gorengan Tempe (1.000) + 1 Paha dinamis (8.000) + 1 Susu Cokelat (5.000) = 24.000.
        Livewire::actingAs($pelayan)->test(CatatPesananScreen::class)
            ->set('nomorMeja', '5')
            ->call('pilihPosisi', 'Kanan')
            ->call('tambahItem', $pecelId)
            ->call('tambahItem', $pecelId)
            ->call('tambahItem', $gorenganId, 'Tempe')
            ->set("hargaDinamis.{$pahaId}", '8000')
            ->call('tambahItem', $pahaId)
            ->call('tambahItem', $susuId, 'Cokelat')
            ->call('kirimPesanan')
            ->assertHasNoErrors()
            ->assertSee('Pesanan terkirim ke dapur');

        $pesanan5 = Pesanan::where('nomor_meja', 5)->firstOrFail();
        $this->assertSame(StatusPesanan::Menunggu, $pesanan5->status);
        $this->assertSame(24000, $pesanan5->total_harga);
        $this->assertSame(4, $pesanan5->item()->count());

        // 2. Helper Dapur melihat antrean FIFO (UC-03) tanpa tombol UC-13.
        Livewire::actingAs($helper)->test(AntreanDapurScreen::class)
            ->assertSeeInOrder(['Meja 02', 'Meja 05'])
            ->assertSee('Tempe')
            ->assertSee('Cokelat')
            ->assertDontSee('KELOLA STATUS');

        // 3. Koki memperbarui status masak berurutan (UC-13): Menunggu -> Dimasak -> Siap Antar.
        Livewire::actingAs($koki)->test(StatusMasakScreen::class)
            ->call('pilihPesanan', $pesanan5->id)
            ->call('mulaiMasak', $pesanan5->id)
            ->assertHasNoErrors()
            ->assertSee('Status: Dimasak');

        $this->assertSame(StatusPesanan::Dimasak, $pesanan5->fresh()->status);
        $this->assertNull($pesanan5->fresh()->waktu_siap);

        Livewire::actingAs($koki)->test(StatusMasakScreen::class)
            ->call('pilihPesanan', $pesanan5->id)
            ->call('selesaiDimasak', $pesanan5->id)
            ->assertHasNoErrors()
            ->assertSee('Status: Siap Antar')
            ->assertSee('Pelayan diberi tahu');

        $this->assertSame(StatusPesanan::SiapAntar, $pesanan5->fresh()->status);
        $this->assertNotNull($pesanan5->fresh()->waktu_siap);

        // 4. Pelayan melihat Meja 05 di Antar Masakan (UC-04), menandai terantar, lalu muncul empty state.
        Livewire::actingAs($pelayan)->test(AntarMasakanScreen::class)
            ->assertSee('Meja 05')
            ->call('tandaiTerantar', $pesanan5->id)
            ->assertSee('Semua masakan sudah terantar');

        // 5. Kasir melakukan pembayaran (UC-06): nominal kurang ditolak, nominal cukup Lunas + kembalian benar.
        Livewire::actingAs($kasir)->test(HitungBayarScreen::class)
            ->call('pilihPesanan', $pesanan5->id)
            ->call('pilihMetode', MetodeBayar::Tunai->value)
            ->set('nominalBayar', '20000')
            ->call('prosesBayar')
            ->assertHasErrors(['nominal_diterima'])
            ->assertSee('Kurang Rp4.000 dari Total Nett Rp24.000.');

        $this->assertSame(StatusPesanan::SiapAntar, $pesanan5->fresh()->status);
        $this->assertDatabaseCount('transaksi', 0);

        Livewire::actingAs($kasir)->test(HitungBayarScreen::class)
            ->call('pilihPesanan', $pesanan5->id)
            ->call('pilihMetode', MetodeBayar::Tunai->value)
            ->set('nominalBayar', '30000')
            ->call('prosesBayar')
            ->assertHasNoErrors()
            ->assertSee('Pembayaran Lunas')
            ->assertSee('Rp 6.000');

        $this->assertSame(StatusPesanan::Lunas, $pesanan5->fresh()->status);
        $this->assertDatabaseHas('transaksi', [
            'pesanan_id' => $pesanan5->id,
            'total_nett' => 24000,
            'nominal_diterima' => 30000,
            'kembalian' => 6000,
        ]);

        // 6. Pemilik melihat omzet bertambah di Beranda.
        Livewire::actingAs($pemilik)->test(BerandaScreen::class)
            ->assertSee('Rp 24.000');
    }

    public function test_validasi_meja_nol_menu_habis_dan_harga_paha_di_luar_rentang(): void
    {
        $pelayan = $this->akun('pelayan');
        $sotoId = Menu::where('nama', 'Soto')->value('id');
        $pahaId = Menu::where('nama', 'Paha')->value('id');

        MenuCabang::where('cabang_id', $pelayan->cabang_id)
            ->where('menu_id', $sotoId)
            ->update(['tersedia' => false]);

        Livewire::actingAs($pelayan)->test(CatatPesananScreen::class)
            ->call('tambahItem', $sotoId)
            ->assertHasErrors(['item'])
            ->assertSee('Habis')
            ->set('nomorMeja', '0')
            ->call('tambahItem', $pahaId)
            ->call('kirimPesanan')
            ->assertHasErrors(['nomor_meja'])
            ->set('nomorMeja', '4')
            ->set("hargaDinamis.{$pahaId}", '15000')
            ->call('kirimPesanan')
            ->assertHasErrors(['item']);

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_metode_qris_terisi_otomatis_pas_total_nett(): void
    {
        $pelayan = $this->akun('pelayan');
        $kasir = $this->akun('kasir');
        $sotoId = Menu::where('nama', 'Soto')->value('id');

        $pesanan = app(KontrolPesanan::class)->buatPesanan(
            $pelayan,
            $pelayan->cabang_id,
            3,
            PosisiMeja::Kiri,
            [['menu_id' => $sotoId, 'jumlah' => 2, 'varian' => null]]
        );

        Livewire::actingAs($kasir)->test(HitungBayarScreen::class)
            ->call('pilihPesanan', $pesanan->id)
            ->call('pilihMetode', MetodeBayar::Qris->value)
            ->assertSet('nominalBayar', '10000')
            ->call('prosesBayar')
            ->assertHasNoErrors()
            ->assertSee('Pembayaran Lunas');

        $this->assertDatabaseHas('transaksi', [
            'pesanan_id' => $pesanan->id,
            'metode_bayar' => 'QRIS',
            'total_nett' => 10000,
            'nominal_diterima' => 10000,
            'kembalian' => 0,
        ]);
    }

    public function test_koki_tidak_bisa_melompati_urutan_status_masak(): void
    {
        $pelayan = $this->akun('pelayan');
        $koki = $this->akun('koki');
        $sotoId = Menu::where('nama', 'Soto')->value('id');

        $pesanan = app(KontrolPesanan::class)->buatPesanan(
            $pelayan,
            $pelayan->cabang_id,
            1,
            PosisiMeja::Kanan,
            [['menu_id' => $sotoId, 'jumlah' => 1, 'varian' => null]]
        );

        Livewire::actingAs($koki)->test(StatusMasakScreen::class)
            ->call('pilihPesanan', $pesanan->id)
            ->call('selesaiDimasak', $pesanan->id)
            ->assertHasErrors(['status']);

        $this->assertSame(StatusPesanan::Menunggu, $pesanan->fresh()->status);
    }

    public function test_keamanan_403_route_middleware_dan_rute_uji_dihapus(): void
    {
        $pemilik = $this->akun('pemilik');
        $pelayan = $this->akun('pelayan');
        $helper = $this->akun('helper');
        $koki = $this->akun('koki');
        $kasir = $this->akun('kasir');

        // Rute /_uji/... tidak boleh ada.
        $this->actingAs($pemilik)->get('/_uji/transaksi')->assertNotFound();

        // Akses ditolak 403 di level Route Middleware.
        $this->actingAs($koki)->get('/pesanan')->assertForbidden()->assertSee('Akses Ditolak');
        $this->actingAs($pelayan)->get('/dapur')->assertForbidden();
        $this->actingAs($helper)->get('/dapur/status')->assertForbidden();
        $this->actingAs($kasir)->get('/antar')->assertForbidden();
        $this->actingAs($pelayan)->get('/bayar')->assertForbidden();
        $this->actingAs($pelayan)->get('/pesanan/batal')->assertForbidden();
        $this->actingAs($pemilik)->get('/bayar')->assertForbidden();

        // Akses yang sah mengembalikan HTTP 200.
        $this->actingAs($pelayan)->get('/pesanan')->assertOk();
        $this->actingAs($helper)->get('/dapur')->assertOk();
        $this->actingAs($koki)->get('/dapur/status')->assertOk();
        $this->actingAs($pelayan)->get('/antar')->assertOk();
        $this->actingAs($kasir)->get('/bayar')->assertOk();
        $this->actingAs($kasir)->get('/pesanan/batal')->assertOk();
    }

    public function test_defense_in_depth_403_pemanggilan_langsung_komponen_livewire(): void
    {
        Livewire::actingAs($this->akun('koki'))->test(CatatPesananScreen::class)->assertForbidden();
        Livewire::actingAs($this->akun('pelayan'))->test(AntreanDapurScreen::class)->assertForbidden();
        Livewire::actingAs($this->akun('helper'))->test(StatusMasakScreen::class)->assertForbidden();
        Livewire::actingAs($this->akun('kasir'))->test(AntarMasakanScreen::class)->assertForbidden();
        Livewire::actingAs($this->akun('pelayan'))->test(HitungBayarScreen::class)->assertForbidden();
        Livewire::actingAs($this->akun('pelayan'))->test(BatalkanPesananScreen::class)->assertForbidden();
    }

    public function test_pembatalan_uc07_validasi_alasan_pesanan_lunas_dan_omzet(): void
    {
        $pelayan = $this->akun('pelayan');
        $kasir = $this->akun('kasir');
        $pemilik = $this->akun('pemilik');
        $sotoId = Menu::where('nama', 'Soto')->value('id');

        $pesananA = app(KontrolPesanan::class)->buatPesanan(
            $pelayan,
            $pelayan->cabang_id,
            7,
            PosisiMeja::Kanan,
            [['menu_id' => $sotoId, 'jumlah' => 2, 'varian' => null]]
        );

        // 1. Alasan kosong ditolak.
        Livewire::actingAs($kasir)->test(BatalkanPesananScreen::class)
            ->call('pilihPesanan', $pesananA->id)
            ->set('alasanPembatalan', '   ')
            ->call('batalkanPesanan')
            ->assertHasErrors(['alasan_pembatalan'])
            ->assertSee('Alasan pembatalan wajib diisi');

        // 2. Pembatalan valid mengubah status menjadi Dibatalkan dan tidak masuk omzet.
        Livewire::actingAs($kasir)->test(BatalkanPesananScreen::class)
            ->call('pilihPesanan', $pesananA->id)
            ->set('alasanPembatalan', 'Pelanggan pulang mendadak')
            ->set('kondisiMasakanBatal', KondisiMasakanBatal::Dibungkus->value)
            ->call('batalkanPesanan')
            ->assertHasNoErrors();

        $this->assertSame(StatusPesanan::Dibatalkan, $pesananA->fresh()->status);
        $this->assertSame(KondisiMasakanBatal::Dibungkus, $pesananA->fresh()->kondisi_masakan_batal);

        Livewire::actingAs($pemilik)->test(BerandaScreen::class)
            ->assertSee('Belum tercatat');

        // 3. Pesanan Lunas ditolak saat dicoba dibatalkan.
        $pesananB = app(KontrolPesanan::class)->buatPesanan(
            $pelayan,
            $pelayan->cabang_id,
            8,
            PosisiMeja::Kiri,
            [['menu_id' => $sotoId, 'jumlah' => 1, 'varian' => null]]
        );

        Livewire::actingAs($kasir)->test(HitungBayarScreen::class)
            ->call('pilihPesanan', $pesananB->id)
            ->call('pilihMetode', MetodeBayar::Qris->value)
            ->call('prosesBayar')
            ->assertHasNoErrors();

        Livewire::actingAs($kasir)->test(BatalkanPesananScreen::class)
            ->set('pesananId', $pesananB->id)
            ->set('alasanPembatalan', 'Salah input')
            ->call('batalkanPesanan')
            ->assertHasErrors(['status']);

        $this->assertSame(StatusPesanan::Lunas, $pesananB->fresh()->status);
    }
}