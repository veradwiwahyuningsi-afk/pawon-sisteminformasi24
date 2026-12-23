<?php
namespace App\Livewire;

use App\Enums\MetodeBayar;
use App\Models\Pesanan;
use App\Services\KontrolPembayaran;
use App\Support\Rupiah;

/** UC-06 Hitung & Bayar. */
class BayarScreen extends Layar
{
    protected const UC = 'UC-06';

    public array $diterima = [];
    public ?string $pesan = null;

    public function bayar(int $id, string $metode): void
    {
        $this->pesan = null;
        $p = Pesanan::where('cabang_id', $this->cabangId)->findOrFail($id);
        $m = MetodeBayar::from($metode);
        $nominal = $m === MetodeBayar::Qris ? $p->total_harga : (int) preg_replace('/\D/', '', $this->diterima[$id] ?? '');
        $t = app(KontrolPembayaran::class)->catat(auth()->user(), $id, $m, $nominal);
        $this->pesan = 'Lunas. Kembalian '.Rupiah::format($t->kembalian);
    }

    public function render()
    {
        $this->izin(static::UC);

        return view('livewire.bayar', ['daftar' => Pesanan::where('cabang_id', $this->cabangId)
            ->whereNotIn('status', ['Lunas', 'Dibatalkan'])->with('item.menu')->orderBy('id')->get()]);
    }
}
