<?php

namespace App\Enums;

enum JenisMutasi: string
{
    case Masuk = 'MASUK';
    case Keluar = 'KELUAR';
    case Pengembalian = 'PENGEMBALIAN';
    case Koreksi = 'KOREKSI';
    case Transfer = 'TRANSFER';
}
