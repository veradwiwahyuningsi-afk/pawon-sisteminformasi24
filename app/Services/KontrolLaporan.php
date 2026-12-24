<?php

namespace App\Services;

use App\Enums\StatusPesanan;
use App\Models\Transaksi;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** «control» KontrolLaporan (UML): rekapOmzetHarian(cabang, tanggal) & omzetPeriode(). Pesanan Dibatalkan tidak dihitung. */
class KontrolLaporan
{
    /** UC-09: total omzet satu periode. MySQL/MariaDB lewat sp_rekap_omzet -> v_rekap_omzet_harian. */
    public function omzetPeriode(int $cabangId, string $dari, string $sampai): int
    {
        if ($this->pakaiMySql()) {
            $baris = DB::select('CALL sp_rekap_omzet(?,?,?)', [$cabangId, $dari, $sampai]);

            return (int) array_sum(array_column($baris, 'omzet'));
        }

        return (int) app(KontrolRekap::class)->transaksi($cabangId, $dari, $sampai)->sum('total_nett');
    }

    /** @return array{total: int, jumlah: int, pernah: bool} */
    public function rekapOmzetHarian(int $cabangId, ?CarbonInterface $hariDipilih = null): array
    {
        $hariDipilih ??= now();

        if ($this->pakaiMySql()) {
            $db = DB::connection();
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
            'jumlah' => (int) (clone $hari)->count(),
            'pernah' => (clone $dasar)->exists(),   // false => "Belum tercatat" (Frame 17B)
        ];
    }

    private function pakaiMySql(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
}
