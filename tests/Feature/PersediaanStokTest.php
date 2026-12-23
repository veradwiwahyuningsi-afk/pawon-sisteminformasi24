<?php

namespace Tests\Feature;

use App\Enums\{KondisiMasakanBatal, PosisiMeja, StatusPesanan};
use App\Models\{AkunPengguna, Bahan, LokasiPenyimpanan, Menu, MutasiStok, Pesanan, StokBahan};
use App\Services\{KontrolBahan, KontrolPesanan, KontrolStok};
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Semua takaran dan jumlah di sini data uji, BUKAN takaran warung (G-21). */
class PersediaanStokTest extends TestCase
{
    use RefreshDatabase;

    private Bahan $bahan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
        $this->actingAs($this->akun('pemilik'));
        $this->bahan = app(KontrolBahan::class)->simpanBahan($this->akun('pemilik'), ['nama' => 'Bahan Uji', 'satuan' => 'kg', 'stok_minimum' => 2]);
    }

    private function akun(string $u): AkunPengguna
    {
        return AkunPengguna::cariAkun($u);
    }

    private function pusat(): int
    {
        return LokasiPenyimpanan::whereNull('cabang_id')->orderBy('id')->value('id');
    }

    private function cabang(): int
    {
        return LokasiPenyimpanan::where('cabang_id', $this->akun('pelayan')->cabang_id)->value('id');
    }

    private function stok(int $lokasi): float
    {
        return (float) StokBahan::where('bahan_id', $this->bahan->id)->where('lokasi_id', $lokasi)->value('jumlah');
    }

    private function jenisTerakhir(): string
    {
        return strtoupper(MutasiStok::latest('id')->first()->getRawOriginal('jenis'));
    }

    private function ditolak(callable $aksi): void
    {
        $sebelum = MutasiStok::count();
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame($sebelum, MutasiStok::count());
        }
    }

    private function pesan(bool $denganResep = true): Pesanan
    {
        $menu = Menu::where('nama', 'Soto')->value('id');
        if ($denganResep) {
            app(KontrolBahan::class)->aturKomposisiMenu($this->akun('pemilik'), $menu, $this->bahan->id, 0.5);
        }
        $p = $this->akun('pelayan');

        return app(KontrolPesanan::class)->buatPesanan($p, $p->cabang_id, 4, PosisiMeja::Kiri, [['menu_id' => $menu, 'jumlah' => 2, 'varian' => null]]);
    }

    public function test_bb34_stok_masuk(): void
    {
        Livewire::actingAs($this->akun('pemilik'))->test(\App\Livewire\StokMasukScreen::class)
            ->set('bahanId', (string) $this->bahan->id)->set('jumlah', '10')->call('simpan')->assertHasNoErrors();

        $this->assertSame(10.0, $this->stok($this->pusat()));
        $this->assertSame('MASUK', $this->jenisTerakhir());
    }

    public function test_bb35_stok_masuk_ditolak(): void
    {
        foreach ([0, -1] as $n) {
            $this->ditolak(fn () => app(KontrolStok::class)->catatStokMasuk($this->akun('pemilik'), $this->bahan->id, $n));
        }
        foreach (['/stok/masuk', '/stok/koreksi', '/stok/transfer'] as $uri) {
            $this->actingAs($this->akun('kasir'))->get($uri)->assertForbidden();
        }
    }

    public function test_bb38_koreksi_mencatat_selisih(): void
    {
        $k = app(KontrolStok::class);
        $k->catatStokMasuk($this->akun('pemilik'), $this->bahan->id, 10);
        $k->simpanKoreksi($this->akun('pemilik'), $this->bahan->id, 7.5, 'Hitung fisik');

        $this->assertSame(7.5, $this->stok($this->pusat()));
        $this->assertSame(-2.5, (float) MutasiStok::latest('id')->first()->jumlah_perubahan);
        $this->assertSame('KOREKSI', $this->jenisTerakhir());
    }

    public function test_bb39_koreksi_ditolak(): void
    {
        $k = app(KontrolStok::class);
        $this->ditolak(fn () => $k->simpanKoreksi($this->akun('pemilik'), $this->bahan->id, 1, '   '));
        $this->ditolak(fn () => $k->simpanKoreksi($this->akun('pemilik'), $this->bahan->id, -1, 'x'));
        Livewire::actingAs($this->akun('kasir'))->test(\App\Livewire\KoreksiStokScreen::class)->assertForbidden();
    }

    public function test_transfer_stok(): void
    {
        $k = app(KontrolStok::class);
        $pemilik = $this->akun('pemilik');
        $k->catatStokMasuk($pemilik, $this->bahan->id, 5);
        $k->transferStok($pemilik, $this->bahan->id, $this->pusat(), $this->cabang(), 3);

        $this->assertSame(2.0, $this->stok($this->pusat()));
        $this->assertSame(3.0, $this->stok($this->cabang()));
        $this->assertSame('TRANSFER', $this->jenisTerakhir());
        $this->ditolak(fn () => $k->transferStok($pemilik, $this->bahan->id, $this->pusat(), $this->pusat(), 1));
        $this->ditolak(fn () => $k->transferStok($pemilik, $this->bahan->id, $this->pusat(), $this->cabang(), 99));
    }

    public function test_bb42_pesanan_mengurangi_stok(): void
    {
        app(KontrolStok::class)->catatStokMasuk($this->akun('pemilik'), $this->bahan->id, 10, null, $this->cabang());
        $this->pesan();

        $this->assertSame(9.0, $this->stok($this->cabang()));
        $this->assertSame('KELUAR', $this->jenisTerakhir());
    }

    public function test_bb43_stok_kurang_tidak_memblokir(): void
    {
        $pesanan = $this->pesan();

        $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id]);
        $this->assertSame(-1.0, $this->stok($this->cabang()));
        $this->assertNotEmpty(session('peringatan_stok'));
    }

    public function test_bb43_tanpa_resep_tetap_berhasil(): void
    {
        $pesanan = $this->pesan(false);

        $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id]);
        $this->assertSame(0, MutasiStok::count());
    }

    public function test_bb44_batal_menunggu_mengembalikan_stok(): void
    {
        $pesanan = $this->pesan();
        app(KontrolPesanan::class)->batalkan($this->akun('kasir'), $pesanan->id, 'Uji', KondisiMasakanBatal::Dibuang);

        $this->assertSame(0.0, $this->stok($this->cabang()));
        $this->assertSame('PENGEMBALIAN', $this->jenisTerakhir());
    }

    public function test_bb45_batal_dimasak_stok_tetap(): void
    {
        $pesanan = $this->pesan();
        $pesanan->forceFill(['status' => StatusPesanan::Dimasak])->save();
        app(KontrolPesanan::class)->batalkan($this->akun('kasir'), $pesanan->id, 'Uji', KondisiMasakanBatal::Dibuang);

        $this->assertSame(-1.0, $this->stok($this->cabang()));
        $this->assertSame('KELUAR', $this->jenisTerakhir());
    }
}
