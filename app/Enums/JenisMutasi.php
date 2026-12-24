<?php

namespace App\Enums;

enum JenisMutasi: string
{
    case Masuk = 'MASUK';
    case Keluar = 'KELUAR';               // UC-21
    case Pengembalian = 'PENGEMBALIAN';   // UC-22
    case Koreksi = 'KOREKSI';
    case Transfer = 'TRANSFER';
}
