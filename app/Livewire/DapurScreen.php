<?php
namespace App\Livewire;

use App\Models\Pesanan;
use App\Services\KontrolPesanan;

/** UC-03 Antrean Dapur (FIFO) dan UC-13 Status Masak. */
class DapurScreen extends Layar
{
    protected const UC = 'UC-03';

    public function lanjut(int $id): void
    {
        app(KontrolPesanan::class)->ubahStatusMasak(auth()->user(), $id);
    }

    public function render()
    {
        $this->izin(static::UC);

        return view('livewire.dapur', ['daftar' => Pesanan::antreanDapurFifo()
            ->where('cabang_id', $this->cabangId)->with('item.menu')->get()]);
    }
}
