<?php

namespace App\Enums;

enum MetodeBayar: string
{
    case Tunai = 'Tunai';
    case Qris = 'QRIS';
}
