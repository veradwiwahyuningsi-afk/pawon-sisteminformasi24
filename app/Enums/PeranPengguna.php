<?php

namespace App\Enums;

/** Lima aktor (UML v26). Satu-satunya acuan ejaan peran. */
enum PeranPengguna: string
{
    case Pemilik = 'Pemilik';
    case Kasir = 'Kasir';
    case Pelayan = 'Pelayan';
    case HelperDapur = 'Helper Dapur';
    case Koki = 'Koki';
}
