<?php

use App\Http\Controllers\SegeraController;
use App\Livewire\BerandaScreen;
use App\Livewire\LoginScreen;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', LoginScreen::class)->name('login')->middleware('guest');

Route::middleware('auth')->group(function () {
    Route::get('/', BerandaScreen::class)->name('beranda');
    Route::get('/dapur/antrean', \App\Livewire\DapurScreen::class)->name('dapur.antrean')->middleware('uc:UC-03');

    // Layar yang sudah diimplementasikan
    $jadi = [
        '/pesanan' => [\App\Livewire\CatatPesananScreen::class, 'UC-02'],
        '/dapur' => [\App\Livewire\DapurScreen::class, 'UC-03'],
        '/dapur/status' => [\App\Livewire\DapurScreen::class, 'UC-13'],
        '/antar' => [\App\Livewire\AntarScreen::class, 'UC-04'],
        '/bayar' => [\App\Livewire\BayarScreen::class, 'UC-06'],
        '/laporan/omzet' => [\App\Livewire\OmzetScreen::class, 'UC-09'],
        '/menu' => [\App\Livewire\KatalogScreen::class, 'UC-01'],
        '/menu/habis' => [\App\Livewire\KatalogScreen::class, 'UC-12'],
    ];
    foreach ($jadi as $path => [$layar, $uc]) {
        Route::get($path, $layar)->middleware('uc:'.$uc);
    }

    // Layar batch berikutnya: halaman sementara, tetapi hak akses per UC sudah ditegakkan (403 bila ditolak).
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

    foreach (array_diff_key($halaman, $jadi) as $path => $h) {
        Route::get($path, SegeraController::class)
            ->defaults('judul', $h['label'])
            ->middleware('uc:'.$h['uc']);
    }
});
