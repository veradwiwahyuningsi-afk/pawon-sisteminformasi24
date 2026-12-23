<?php
// Tempel ke routes/web.php, DI DALAM grup middleware auth yang sudah ada.
// Belum diuji: routes/web.php dan middleware `uc` tidak ada di unggahan.

use App\Livewire\LaporanScreen;
use App\Livewire\TandaiHabisScreen;
use Illuminate\Support\Facades\Route;

Route::get('/menu/habis', TandaiHabisScreen::class)->middleware('uc:UC-12')->name('menu.habis');

// omzet=UC-09, terlaris=UC-15, riwayat=UC-17, ekspor=UC-10, stok=UC-23 (dari LaporanScreen::UC)
foreach (LaporanScreen::UC as $jenis => $uc) {
    $uri = $jenis === 'stok' ? '/stok/laporan' : "/laporan/{$jenis}";

    Route::get($uri, LaporanScreen::class)
        ->defaults('jenis', $jenis)
        ->middleware("uc:{$uc}")
        ->name("laporan.{$jenis}");
}
