<?php

namespace Tests\Feature;

use App\Enums\KondisiMasakanBatal;
use App\Enums\MetodeBayar;
use App\Enums\PosisiMeja;
use App\Enums\StatusPesanan;
use App\Livewire\BerandaScreen;
use App\Models\AkunPengguna;
use App\Models\Cabang;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\KontrolLaporan;
use App\Services\KontrolPembayaran;
use App\Services\KontrolPesanan;
use Closure;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TransaksiKeamananServiceTest extends TestCase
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

    private function baris(string $nama, int $jumlah = 1, array $tambahan = []): array
    {
        return ['menu_id' => Menu::where('nama', $nama)->value('id'), 'jumlah' => $jumlah] + $tambahan;
    }

    /** 2 Soto x 5.000 = 10.000 */
    private function pesanan(): Pesanan
    {
        $pelayan = $this->akun('pelayan');

        return app(KontrolPesanan::class)->buatPesanan($pelayan, $pelayan->cabang_id, 5, PosisiMeja::Kanan, [$this->baris('Soto', 2)]);
    }

    private function harusDitolak403(Closure $aksi): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException $e) {
            $respons = app(ExceptionHandler::class)->render(request(), $e);
            $this->assertSame(403, $respons->getStatusCode());
            $this->assertStringContainsString('Akses Ditolak', $respons->getContent());
        }
    }

    private function harusGalatValidasi(Closure $aksi, string $kunci): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya gagal validasi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }
    }

    public function test_guard_service_menolak_peran_tanpa_hak_dan_data_tidak_berubah(): void
    {
        $pesanan = $this->pesanan();
        $koki = $this->akun('koki');
        $pelayan = $this->akun('pelayan');

        $this->harusDitolak403(fn () => app(KontrolPesanan::class)->buatPesanan($koki, $koki->cabang_id, 1, PosisiMeja::Kiri, [$this->baris('Soto')]));
        $this->harusDitolak403(fn () => app(KontrolPesanan::class)->ubahStatusMasak($pelayan, $pesanan->id));
        $this->harusDitolak403(fn () => app(KontrolPesanan::class)->batalkan($pelayan, $pesanan->id, 'batal'));
        $this->harusDitolak403(fn () => app(KontrolPembayaran::class)->catat($pelayan, $pesanan->id, MetodeBayar::Tunai, 10000));

        $this->assertSame(1, Pesanan::count());
        $this->assertSame(StatusPesanan::Menunggu, $pesanan->fresh()->status);
        $this->assertDatabaseCount('transaksi', 0);
    }

    public function test_kasir_tidak_bisa_membayar_pesanan_cabang_lain(): void
    {
        $pesanan = $this->pesanan();
        $kasir = $this->akun('kasir');
        $kasir->update(['cabang_id' => Cabang::where('kode', 'KLATEN')->value('id')]);

        $this->harusDitolak403(fn () => app(KontrolPembayaran::class)->catat($kasir, $pesanan->id, MetodeBayar::Tunai, 10000));
    }

    public function test_total_dihitung_dari_database_dan_gagal_berarti_rollback(): void
    {
        $this->assertSame(10000, $this->pesanan()->total_harga);

        $pelayan = $this->akun('pelayan');
        $this->harusGalatValidasi(fn () => app(KontrolPesanan::class)->buatPesanan($pelayan, $pelayan->cabang_id, 2, PosisiMeja::Kiri, [
            $this->baris('Soto'),
            $this->baris('Paha', 1, ['harga' => 20000]),
        ]), 'item');

        $this->assertDatabaseCount('pesanan', 1);
        $this->assertDatabaseCount('item_pesanan', 1);
    }

    public function test_antrean_dapur_fifo(): void
    {
        $baru = $this->pesanan();
        $lama = $this->pesanan();
        $siap = $this->pesanan();
        $lama->forceFill(['created_at' => now()->subMinutes(5)])->save();
        $siap->forceFill(['status' => StatusPesanan::SiapAntar])->save();

        $this->assertSame([$lama->id, $baru->id], Pesanan::antreanDapurFifo()->pluck('id')->all());
    }

    public function test_status_masak_berurutan_ketat(): void
    {
        $pesanan = $this->pesanan();
        $koki = $this->akun('koki');
        $kontrol = app(KontrolPesanan::class);

        $this->assertSame(StatusPesanan::Dimasak, $kontrol->ubahStatusMasak($koki, $pesanan->id)->status);
        $this->assertNull($pesanan->fresh()->waktu_siap);
        $this->assertSame(StatusPesanan::SiapAntar, $kontrol->ubahStatusMasak($koki, $pesanan->id)->status);
        $this->assertNotNull($pesanan->fresh()->waktu_siap);
        $this->harusGalatValidasi(fn () => $kontrol->ubahStatusMasak($koki, $pesanan->id), 'status');
    }

    public function test_bayar_menghitung_kembalian_dan_menolak_bayar_ganda(): void
    {
        $pesanan = $this->pesanan();
        $kasir = $this->akun('kasir');
        $kontrol = app(KontrolPembayaran::class);

        $transaksi = $kontrol->catat($kasir, $pesanan->id, MetodeBayar::Tunai, 15000);

        $this->assertSame(5000, $transaksi->kembalian);
        $this->assertSame(StatusPesanan::Lunas, $pesanan->fresh()->status);
        $this->harusGalatValidasi(fn () => $kontrol->catat($kasir, $pesanan->id, MetodeBayar::Qris, 10000), 'status');
        $this->assertDatabaseCount('transaksi', 1);

        Livewire::actingAs($this->akun('pemilik'))->test(BerandaScreen::class)->assertSee('Rp 10.000');
    }

    public function test_data_usang_tidak_boleh_menimpa_status_terbaru(): void
    {
        $usang = $this->pesanan();
        app(KontrolPembayaran::class)->catat($this->akun('kasir'), $usang->id, MetodeBayar::Tunai, 10000);

        // $usang masih mengira statusnya Menunggu.
        $this->harusGalatValidasi(fn () => $usang->perbaruiJikaStatusTetap(['status' => StatusPesanan::Dimasak->value]), 'status');
        $this->assertSame(StatusPesanan::Lunas, $usang->fresh()->status);
    }

    public function test_nominal_kurang_ditolak(): void
    {
        $pesanan = $this->pesanan();

        $this->harusGalatValidasi(fn () => app(KontrolPembayaran::class)->catat($this->akun('kasir'), $pesanan->id, MetodeBayar::Tunai, 9000), 'nominal_diterima');
        $this->assertDatabaseCount('transaksi', 0);
        $this->assertSame(StatusPesanan::Menunggu, $pesanan->fresh()->status);
    }

    public function test_pembatalan_wajib_alasan_dan_lunas_tidak_bisa_dibatalkan(): void
    {
        $pesanan = $this->pesanan();
        $kasir = $this->akun('kasir');
        $kontrol = app(KontrolPesanan::class);

        $this->harusGalatValidasi(fn () => $kontrol->batalkan($kasir, $pesanan->id, '   '), 'alasan_pembatalan');

        app(KontrolPembayaran::class)->catat($kasir, $pesanan->id, MetodeBayar::Tunai, 10000);
        $this->harusGalatValidasi(fn () => $kontrol->batalkan($kasir, $pesanan->id, 'salah meja'), 'status');

        $lain = $kontrol->batalkan($kasir, $this->pesanan()->id, 'salah meja', KondisiMasakanBatal::Dibungkus);
        $this->assertSame(StatusPesanan::Dibatalkan, $lain->status);
        $this->assertSame(KondisiMasakanBatal::Dibungkus, $lain->kondisi_masakan_batal);
    }

    public function test_omzet_tidak_menghitung_pesanan_dibatalkan(): void
    {
        $pesanan = $this->pesanan();
        app(KontrolPembayaran::class)->catat($this->akun('kasir'), $pesanan->id, MetodeBayar::Tunai, 10000);
        // Simulasi data tidak konsisten: transaksi ada, pesanan berstatus Dibatalkan.
        $pesanan->forceFill(['status' => StatusPesanan::Dibatalkan])->save();

        $this->assertSame(0, app(KontrolLaporan::class)->rekapOmzetHarian($pesanan->cabang_id)['total']);
    }
}
