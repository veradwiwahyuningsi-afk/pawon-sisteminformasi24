<?php
namespace App\Livewire;

use App\Models\Pesanan;

/** UC-04: hanya daftar siap antar; status setelah diantar belum diputuskan di UML (G-26). */
class AntarScreen extends Layar
{
    protected const UC = 'UC-04';

    public function render()
    {
        $this->izin(static::UC);

        return view('livewire.antar', ['daftar' => Pesanan::siapAntar()
            ->where('cabang_id', $this->cabangId)->with('item.menu')->orderBy('waktu_siap')->get()]);
    }
}
