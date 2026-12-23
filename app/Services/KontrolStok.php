<?php

namespace App\Services;

use App\Models\LokasiPenyimpanan;
use App\Models\StokBahan;
use Illuminate\Support\Collection;

/** «control» KontrolStok (UML): cekStokMinimum / laporanStok (UC-23). */
class KontrolStok
{
    /** Bahan di lokasi cabang yang stoknya <= stok minimum. @return Collection<int, StokBahan> */
    public function daftarStokKritis(int $cabangId): Collection
    {
        $lokasiId = LokasiPenyimpanan::query()->where('cabang_id', $cabangId)->value('id');

        if ($lokasiId === null) {
            return collect();
        }

        return StokBahan::query()
            ->with('bahan')
            ->where('lokasi_id', $lokasiId)
            ->get()
            ->filter(fn (StokBahan $s) => $s->cekDiBawahMinimum())
            ->sortBy(fn (StokBahan $s) => (float) $s->jumlah)
            ->values();
    }

    /** @return array{jumlah: int, ringkas: string} */
    public function ringkasStokKritis(int $cabangId): array
    {
        $kritis = $this->daftarStokKritis($cabangId);
        $n = $kritis->count();

        if ($n === 0) {
            return ['jumlah' => 0, 'ringkas' => 'Semua bahan di atas stok minimum'];
        }

        return ['jumlah' => $n, 'ringkas' => $n.' bahan di bawah stok minimum'];
    }
}
