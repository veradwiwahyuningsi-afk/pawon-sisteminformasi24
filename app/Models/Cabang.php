<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Entity «Cabang»: Utama | Klaten. */
class Cabang extends Model
{
    protected $table = 'cabang';

    protected $fillable = ['kode', 'nama'];

    public function getLabelAttribute(): string
    {
        return 'Cabang '.$this->nama;
    }

    public function lokasi(): HasOne
    {
        return $this->hasOne(LokasiPenyimpanan::class, 'cabang_id');
    }
}
