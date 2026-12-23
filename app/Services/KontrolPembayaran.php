<?php

namespace App\Services;

use App\Enums\MetodeBayar;
use App\Enums\StatusPesanan;
use App\Models\AkunPengguna;
use App\Models\Pesanan;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** «control» UC-06 Hitung & Bayar. */
class KontrolPembayaran
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    public function catat(AkunPengguna $kasir, int $pesananId, MetodeBayar $metode, int $nominalDiterima): Transaksi
    {
        $this->akses->pastikanHakAkses($kasir, 'UC-06');

        return DB::transaction(function () use ($kasir, $pesananId, $metode, $nominalDiterima) {
            // Baca ulang di dalam transaksi: jangan percaya objek lama dari layar.
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesananId);
            $this->akses->pastikanCabang($kasir, $pesanan->cabang_id);

            if (! $pesanan->status->bisaDibayar()) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan berstatus {$pesanan->status->value} tidak dapat dibayar.",
                ]);
            }

            $total = $pesanan->total_harga;

            if ($total <= 0) {
                throw ValidationException::withMessages(['total_harga' => 'Total pesanan harus lebih dari 0.']);
            }

            if ($nominalDiterima < $total) {
                $kurang = number_format($total - $nominalDiterima, 0, ',', '.');

                throw ValidationException::withMessages([
                    'nominal_diterima' => "Kurang Rp{$kurang} dari Total Nett Rp" . number_format($pesanan->total_harga, 0, ',', '.') . ".",
                ]);
            }

            $pesanan->perbaruiJikaStatusTetap(['status' => StatusPesanan::Lunas->value]);

            return Transaksi::create([
                'pesanan_id' => $pesanan->id,
                'cabang_id' => $pesanan->cabang_id,
                'kasir_id' => $kasir->id,
                'metode_bayar' => $metode,
                'total_nett' => $total,
                'nominal_diterima' => $nominalDiterima,
                'kembalian' => $nominalDiterima - $total,
                'waktu_bayar' => now(),
            ]);
        });
    }
}
