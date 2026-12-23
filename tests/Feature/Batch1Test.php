<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\PosisiMeja;
use App\Enums\StatusPesanan;
use App\Livewire\BerandaScreen;
use App\Livewire\LoginScreen;
use App\Models\AkunPengguna;
use App\Models\Bahan;
use App\Models\Cabang;
use App\Models\LokasiPenyimpanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\StokBahan;
use App\Models\Transaksi;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Batch1Test extends TestCase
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

    public function test_seeder_memuat_11_menu_5_peran_dan_dua_cabang(): void
    {
        $this->assertSame(11, Menu::count());
        $this->assertSame(5, AkunPengguna::count());
        $this->assertEqualsCanonicalizing(['Cabang Utama', 'Cabang Klaten'], Cabang::all()->map->label->all());
        $this->assertSame(3, LokasiPenyimpanan::count());
        $this->assertSame([5000, 11000], [Menu::where('nama', 'Paha')->value('harga_min'), Menu::where('nama', 'Paha')->value('harga_maks')]);
    }

    public function test_halaman_login_memakai_label_pin_tanpa_info_demo(): void
    {
        $this->get('/masuk')->assertOk()
            ->assertSee('Pawon Mbah Doel')
            ->assertSee('PIN')
            ->assertDontSee('Kata sandi')
            ->assertDontSee('Ayam Goreng')
            ->assertDontSee('123456');
    }

    public function test_login_gagal_menampilkan_galat_pin(): void
    {
        Livewire::test(LoginScreen::class)
            ->set('username', 'pemilik')->set('pin', '000000')->call('masuk')
            ->assertSet('galat', 'Username atau PIN salah. Periksa kembali.')
            ->assertSee('Username atau PIN salah');
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->akun('kasir')->update(['aktif' => false]);

        Livewire::test(LoginScreen::class)
            ->set('username', 'kasir')->set('pin', config('pawon.pin_awal'))->call('masuk')
            ->assertSet('galat', 'Username atau PIN salah. Periksa kembali.');
    }

    public function test_login_berhasil_masuk_beranda(): void
    {
        Livewire::test(LoginScreen::class)
            ->set('username', 'pemilik')->set('pin', config('pawon.pin_awal'))->call('masuk')
            ->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($this->akun('pemilik'));
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_beranda_pemilik_memuat_omzet_stok_kritis_dan_transfer_stok(): void
    {
        $utama = Cabang::where('kode', 'UTAMA')->first();
        $pemilik = $this->akun('pemilik');

        $pesanan = Pesanan::create([
            'cabang_id' => $utama->id, 'nomor_meja' => 3, 'posisi_meja' => PosisiMeja::Kanan,
            'status' => StatusPesanan::Lunas, 'total_harga' => 42000,
            'waktu_pesan' => now(), 'dibuat_oleh' => $this->akun('pelayan')->id,
        ]);
        Transaksi::create([
            'pesanan_id' => $pesanan->id, 'cabang_id' => $utama->id, 'total_nett' => 42000,
            'kasir_id' => $this->akun('kasir')->id, 'metode_bayar' => MetodeBayar::Tunai,
            'nominal_diterima' => 50000, 'kembalian' => 8000, 'waktu_bayar' => now(),
        ]);

        $telur = Bahan::create(['nama' => 'Telur', 'satuan' => 'butir', 'stok_minimum' => 10]);
        StokBahan::create([
            'bahan_id' => $telur->id,
            'lokasi_id' => LokasiPenyimpanan::where('kode', 'CABANG_UTAMA')->value('id'),
            'jumlah' => 4,
        ]);

        $this->actingAs($pemilik)->get('/')->assertOk()
            ->assertSee('Rp 42.000')
            ->assertSee('Stok Kritis')
            ->assertSee('1 bahan di bawah stok minimum')
            ->assertSee('Transfer Stok')
            ->assertSee('href="/stok/transfer"', false);
    }

    public function test_omzet_cabang_klaten_belum_tercatat(): void
    {
        $klaten = Cabang::where('kode', 'KLATEN')->first();

        Livewire::actingAs($this->akun('pemilik'))->test(BerandaScreen::class)
            ->call('pilihCabang', $klaten->id)
            ->assertSee('Cabang Klaten')
            ->assertSee('Belum tercatat');
    }

    public function test_menu_beranda_dibatasi_per_peran(): void
    {
        $this->actingAs($this->akun('koki'))->get('/')->assertOk()
            ->assertSee('Antrean Dapur')->assertSee('Status Masak')
            ->assertDontSee('Transfer Stok')->assertDontSee('Omzet Harian')->assertDontSee('Stok Kritis');

        $this->actingAs($this->akun('pelayan'))->get('/')->assertOk()
            ->assertSee('Catat Pesanan')->assertSee('Antar Masakan')
            ->assertDontSee('Hitung &amp; Bayar', false)->assertDontSee('Transfer Stok');
    }

    public function test_akses_ditolak_403_untuk_peran_tanpa_hak(): void
    {
        $this->actingAs($this->akun('koki'))->get('/stok/transfer')->assertForbidden()
            ->assertSee('Akses Ditolak')->assertSee('Kembali ke Beranda');
        $this->actingAs($this->akun('kasir'))->get('/laporan/omzet')->assertForbidden();
        $this->actingAs($this->akun('pemilik'))->get('/stok/transfer')->assertOk();
    }
}
