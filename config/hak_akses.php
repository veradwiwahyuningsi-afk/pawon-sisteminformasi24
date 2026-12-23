<?php

use App\Enums\PeranPengguna as P;

/*
 * Matriks hak akses: kode UC => peran yang boleh (UML v26, "30 Kamus Aktor & Matriks Hak Akses").
 * Sel bertanda [KONFIRMASI] di UML yang belum diputuskan sengaja TIDAK diberi akses
 * (Kasir: UC-09, UC-20, UC-24; Pemilik: UC-07), kecuali yang tampil di desain Pemilik.
 * Tidak dipakai (deprecated v26): UC-05, UC-08, UC-14. Internal: UC-11, UC-21, UC-22.
 *
 * [ASUMSI - PERLU KONFIRMASI PEMILIK] siapa yang boleh membatalkan (UC-07) dan
 * fleksibilitas staf selo merangkap tugas peran lain.
 */
return [
    'UC-01' => [P::Pemilik->value],
    'UC-02' => [P::Kasir->value, P::Pelayan->value],
    'UC-03' => [P::HelperDapur->value, P::Koki->value],
    'UC-04' => [P::Pelayan->value],
    'UC-06' => [P::Kasir->value],
    'UC-07' => [P::Kasir->value],
    'UC-09' => [P::Pemilik->value],
    'UC-10' => [P::Pemilik->value],
    'UC-12' => [P::Pemilik->value],
    'UC-13' => [P::Koki->value],
    'UC-15' => [P::Pemilik->value],
    'UC-16' => [P::Pemilik->value, P::Kasir->value, P::Pelayan->value, P::HelperDapur->value, P::Koki->value],
    'UC-17' => [P::Pemilik->value],
    'UC-18' => [P::Pemilik->value],
    'UC-19' => [P::Pemilik->value],
    'UC-20' => [P::Pemilik->value],
    'UC-23' => [P::Pemilik->value],
    'UC-24' => [P::Pemilik->value],
    // [USULAN] belum bernomor UC di UML v26: transfer stok RUMAH_PUSAT -> cabang.
    'TRANSFER_STOK' => [P::Pemilik->value],
];
