<?php

namespace App\Models;

use App\Enums\MetodeBayar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** «entity» bukti transaksi digital. Pajak 0, biaya layanan 0. */
class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $fillable = [
        'pesanan_id', 'cabang_id', 'kasir_id', 'metode_bayar',
        'total_nett', 'nominal_diterima', 'kembalian', 'waktu_bayar',
    ];

    protected function casts(): array
    {
        return [
            'metode_bayar' => MetodeBayar::class,
            'total_nett' => 'integer',
            'nominal_diterima' => 'integer',
            'kembalian' => 'integer',
            'waktu_bayar' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'kasir_id');
    }
}
