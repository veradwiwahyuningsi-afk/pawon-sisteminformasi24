<?php

use App\Enums\PeranPengguna;

// Aturan usaha menurut UML v26.
return [
    'nama_usaha' => 'Pawon Mbah Doel',
    // PIN awal akun seed. WAJIB diganti lewat .env (PAWON_PIN_AWAL) sebelum dipakai sungguhan.
    'pin_awal' => env('PAWON_PIN_AWAL', '123456'),
    'pajak_persen' => 0,          // UML: hitungTotalNett (pajak=0)
    'biaya_layanan_persen' => 0,  // UML: service=0
    'peran' => array_column(PeranPengguna::cases(), 'value'),
];
