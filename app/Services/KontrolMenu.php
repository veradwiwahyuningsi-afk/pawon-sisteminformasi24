<?php

namespace App\Services;

use App\Models\AkunPengguna;
use App\Models\MenuCabang;
use Illuminate\Support\Facades\DB;

/** «control» UC-12 Tandai Menu Habis. */
class KontrolMenu
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    /** Nilai tujuan dikirim eksplisit agar klik ganda tidak membalik status dua kali. */
    public function setKetersediaan(AkunPengguna $akun, int $cabangId, int $menuId, bool $tersedia): MenuCabang
    {
        $this->akses->pastikanHakAkses($akun, 'UC-12');
        $this->akses->pastikanCabang($akun, $cabangId);

        return DB::transaction(function () use ($cabangId, $menuId, $tersedia) {
            $baris = MenuCabang::query()
                ->where('cabang_id', $cabangId)
                ->where('menu_id', $menuId)
                ->lockForUpdate()
                ->firstOrFail();

            $baris->forceFill(['tersedia' => $tersedia])->save();

            return $baris;
        });
    }
}
