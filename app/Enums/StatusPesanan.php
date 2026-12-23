<?php

namespace App\Enums;

/** State Machine Pesanan: Menunggu -> Dimasak -> Siap Antar -> Lunas, atau Dibatalkan. */
enum StatusPesanan: string
{
    case Menunggu = 'Menunggu';
    case Dimasak = 'Dimasak';
    case SiapAntar = 'Siap Antar';
    case Lunas = 'Lunas';
    case Dibatalkan = 'Dibatalkan';

    public function transisiMasakBerikutnya(): ?self
    {
        return match ($this) {
            self::Menunggu => self::Dimasak,
            self::Dimasak => self::SiapAntar,
            default => null,
        };
    }

    // [ASUMSI - PERLU KONFIRMASI PEMILIK] Boleh bayar sebelum masakan siap/diantar.
    // Jika hanya boleh setelah siap: ganti isi menjadi `return $this === self::SiapAntar;`
    public function bisaDibayar(): bool
    {
        return $this !== self::Lunas && $this !== self::Dibatalkan;
    }

    // [ASUMSI - PERLU KONFIRMASI PEMILIK] Pesanan yang sudah dimasak/siap antar masih boleh dibatalkan.
    public function bisaDibatalkan(): bool
    {
        return $this !== self::Lunas && $this !== self::Dibatalkan;
    }
}
