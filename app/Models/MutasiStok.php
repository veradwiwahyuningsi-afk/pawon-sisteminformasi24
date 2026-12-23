<?php

namespace App\Models;

use App\Enums\JenisMutasi;
use Illuminate\Database\Eloquent\Model;

/** «entity» jejak perubahan stok (dipakai mulai Tahap 3). */
class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $fillable = [
        'bahan_id', 'lokasi_asal_id', 'lokasi_tujuan_id', 'jenis', 'jumlah_perubahan',
        'stok_sebelum', 'stok_sesudah', 'catatan', 'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return ['jenis' => JenisMutasi::class];
    }
}
