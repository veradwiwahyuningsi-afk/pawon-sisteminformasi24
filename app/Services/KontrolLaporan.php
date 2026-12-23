<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Models\Transaksi;
use Carbon\CarbonInterface;

/** «control» KontrolLaporan (UML): rekapOmzetHarian(cabang, tanggal). Pesanan Dibatalkan tidak dihitung. */
class KontrolLaporan
{
    /** @return array{total: int, jumlah: int, pernah: bool} */
    public function rekapOmzetHarian(int $cabangId, ?CarbonInterface $hariDipilih = null): array
    {
        $hariDipilih ??= now();

        if (\Illuminate\Support\Facades\DB::getDriverName() === 'mysql') {
            $db = \Illuminate\Support\Facades\DB::connection();
            $tanggal = $hariDipilih->toDateString();
            $r = $db->select('CALL sp_rekap_omzet(?,?,?)', [$cabangId, $tanggal, $tanggal])[0] ?? null;

            return [
                'total' => (int) ($r->omzet ?? 0),
                'jumlah' => (int) ($r->jumlah_transaksi ?? 0),
                'pernah' => $db->table('v_rekap_omzet_harian')->where('cabang_id', $cabangId)->exists(),
            ];
        }

        $dasar = Transaksi::query()
            ->where('cabang_id', $cabangId)
            ->whereHas('pesanan', fn ($p) => $p->where('status', StatusPesanan::Lunas->value));

        $hari = (clone $dasar)->whereDate('waktu_bayar', $hariDipilih->toDateString());

        return [
            'total' => (int) (clone $hari)->sum('total_nett'),
            'jumlah' => (clone $hari)->count(),
            'pernah' => (clone $dasar)->exists(),   // false => "Belum tercatat" (Frame 17B)
        ];
    }
}
