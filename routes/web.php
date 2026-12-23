<?php

use App\Http\Controllers\SegeraController;
use App\Livewire\AntarMasakanScreen;
use App\Livewire\AntreanDapurScreen;
use App\Livewire\BatalkanPesananScreen;
use App\Livewire\BerandaScreen;
use App\Livewire\CatatPesananScreen;
use App\Livewire\HitungBayarScreen;
use App\Livewire\KelolaAkunScreen;
use App\Livewire\KatalogMenuScreen;
use App\Livewire\KelolaBahanScreen;
use App\Livewire\KoreksiStokScreen;
use App\Livewire\StokMasukScreen;
use App\Livewire\TransferStokScreen;
use App\Livewire\LaporanScreen;
use App\Livewire\LoginScreen;
use App\Livewire\StatusMasakScreen;
use App\Livewire\TandaiHabisScreen;
use Illuminate\Support\Facades\Route;

Route::livewire('/masuk', LoginScreen::class)->name('login')->middleware('guest');

Route::middleware('auth')->group(function () {
    Route::livewire('/', BerandaScreen::class)->name('beranda');

    // === TAHAP 2: Alur Transaksi & Dapur (UC-02, UC-03, UC-13, UC-04, UC-06, UC-07) ===
    Route::livewire('/pesanan', CatatPesananScreen::class)
        ->name('pesanan.catat')
        ->middleware('uc:UC-02');

    Route::livewire('/dapur', AntreanDapurScreen::class)
        ->name('dapur.antrean')
        ->middleware('uc:UC-03');

    Route::livewire('/dapur/status', StatusMasakScreen::class)
        ->name('dapur.status')
        ->middleware('uc:UC-13');

    Route::livewire('/antar', AntarMasakanScreen::class)
        ->name('pesanan.antar')
        ->middleware('uc:UC-04');

    Route::livewire('/bayar', HitungBayarScreen::class)
        ->name('pesanan.bayar')
        ->middleware('uc:UC-06');

    Route::livewire('/pesanan/batal', BatalkanPesananScreen::class)
        ->name('pesanan.batal')
        ->middleware('uc:UC-07');

    // === TAHAP 3-4 (UC-12, UC-09, UC-10, UC-15, UC-17, UC-23) ===
    Route::livewire('/menu/habis', TandaiHabisScreen::class)
        ->middleware('uc:UC-12');

    // === SESI UC-01: Kelola Katalog Menu (khusus Pemilik) ===
    Route::livewire('/menu', KatalogMenuScreen::class)
        ->name('menu.katalog')
        ->middleware('uc:UC-01');

    // === SESI 2: UC-18 Kelola Data Bahan (khusus Pemilik) ===
    Route::livewire('/bahan', KelolaBahanScreen::class)
        ->name('bahan.kelola')
        ->middleware('uc:UC-18');

    // === SESI 3: Persediaan ===
    Route::livewire('/stok/masuk', StokMasukScreen::class)->name('stok.masuk')->middleware('uc:UC-20');
    Route::livewire('/stok/koreksi', KoreksiStokScreen::class)->name('stok.koreksi')->middleware('uc:UC-24');
    Route::livewire('/stok/transfer', TransferStokScreen::class)->name('stok.transfer')->middleware('uc:TRANSFER_STOK');

    // === SESI 4: UC-19 ===
    Route::livewire('/akun', KelolaAkunScreen::class)->name('akun.kelola')->middleware('uc:UC-19');

    $ruteLaporan = [];
    foreach (LaporanScreen::UC as $jenis => $uc) {
        $uri = $jenis === 'stok' ? '/stok/laporan' : "/laporan/{$jenis}";
        $ruteLaporan[] = $uri;

        Route::livewire($uri, LaporanScreen::class)
            ->defaults('jenis', $jenis)
            ->middleware("uc:{$uc}");
    }

    // Layar batch berikutnya (Tahap 3+): rute sementara, hak akses tetap ditegakkan (403 bila ditolak).
    $sudahDiimplementasi = [
        '/pesanan',
        '/dapur',
        '/dapur/status',
        '/antar',
        '/bayar',
        '/pesanan/batal',
        '/menu/habis',
        '/menu',
        '/bahan',
        '/akun',
        '/stok/masuk',
        '/stok/koreksi',
        '/stok/transfer',
        ...$ruteLaporan,
    ];

    $halaman = [];
    foreach (config('menu_beranda.grup') as $grup) {
        foreach ($grup['tile'] as $tile) {
            $halaman[$tile['path']] = $tile;
        }
    }
    foreach (config('menu_beranda.nav') as $nav) {
        if ($nav['uc'] !== null) {
            $halaman[$nav['path']] ??= $nav;
        }
    }
    foreach (config('menu_beranda.kartu') as $kartu) {
        $halaman[$kartu['path']] ??= $kartu + ['label' => 'Omzet Harian'];
    }

    foreach ($halaman as $path => $h) {
        if (in_array($path, $sudahDiimplementasi, true)) {
            continue;
        }

        Route::get($path, SegeraController::class)
            ->defaults('judul', $h['label'])
            ->middleware('uc:'.$h['uc']);
    }
});
