<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokBahan extends Model
{
    protected $table = 'stok_bahan';

    protected $fillable = ['bahan_id', 'lokasi_id', 'jumlah'];

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'bahan_id');
    }

    /** UML: cekDiBawahMinimum() — penanda bila stok <= stokMinimum. */
    public function cekDiBawahMinimum(): bool
    {
        return (float) $this->jumlah <= (float) $this->bahan->stok_minimum;
    }
}
