<?php

namespace App\Models\Concerns;

use App\Enums\PeranPengguna;
use Illuminate\Support\Facades\DB;

/** Peran jamak (Kamus Aktor UML v26 hlm. 30), disimpan di pivot akun_peran. */
trait PunyaPeranJamak
{
    /** @return array<int, PeranPengguna> */
    public function daftarPeran(): array
    {
        $baris = DB::table('akun_peran')->where('akun_pengguna_id', $this->getKey())->pluck('peran')->all();

        // Fallback ke kolom lama agar seeder dan tes Tahap 1-3 tetap jalan.
        $baris = $baris ?: [$this->getRawOriginal('peran')];

        return array_values(array_filter(array_map(fn ($p) => PeranPengguna::tryFrom((string) $p), $baris)));
    }
}
