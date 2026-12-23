<?php
namespace App\Livewire;

use App\Models\Cabang;
use App\Models\Transaksi;
use App\Services\KontrolLaporan;

/** UC-09 Laporan omzet harian (hanya transaksi Lunas). */
class OmzetScreen extends Layar
{
    protected const UC = 'UC-09';

    public function render()
    {
        $this->izin(static::UC);

        return view('livewire.omzet', [
            'cabang' => Cabang::orderBy('id')->get(),
            'rekap' => app(KontrolLaporan::class)->rekapOmzetHarian($this->cabangId),
            'daftar' => Transaksi::where('cabang_id', $this->cabangId)
                ->whereDate('waktu_bayar', today())->with('pesanan')->latest('waktu_bayar')->get(),
        ]);
    }
}
