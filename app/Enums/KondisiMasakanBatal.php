<?php

namespace App\Enums;

/** Pilihan "Kondisi masakan" pada prototipe UC-07. */
enum KondisiMasakanBatal: string
{
    case DimakanSendiri = 'Dimakan Sendiri';
    case Dibuang = 'Dibuang';
    case Dibungkus = 'Dibungkus';
}
