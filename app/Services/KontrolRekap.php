<?php

namespace App\Services;

use App\Models\ItemPesanan;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;

/** «control» UC-09/10/15/17. Sumber tunggal: transaksi dari pesanan Lunas. */
class KontrolRekap
{
    public function transaksi(int $cabangId, string $dari, string $sampai): Builder
    {
        return Transaksi::query()
            ->where('cabang_id', $cabangId)
            ->whereDate('waktu_bayar', '>=', $dari)
            ->whereDate('waktu_bayar', '<=', $sampai)
            ->whereHas('pesanan', fn ($q) => $q->where('status', 'Lunas'));
    }

    public function terlaris(int $cabangId, string $dari, string $sampai)
    {
        return ItemPesanan::query()
            ->whereIn('pesanan_id', $this->transaksi($cabangId, $dari, $sampai)->select('pesanan_id'))
            ->selectRaw('menu_id, SUM(jumlah) as porsi, SUM(subtotal) as pendapatan')
            ->groupBy('menu_id')->orderByDesc('porsi')->orderByDesc('pendapatan')
            ->with('menu')->get();
    }
}
